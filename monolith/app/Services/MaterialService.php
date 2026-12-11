<?php

namespace App\Services;

use App\Enums\ActiveFilter;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Enums\UserRole;
use App\Exceptions\MaterialRuleException;
use App\Models\Material;
use App\Models\ProductionOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logika bisnis bahan, aksesoris, dan mutasi stok.
 *
 * Aturan mengikuti backend: status stok dihitung dari saldo dan minimum,
 * SKU serta satuan terkunci setelah ada mutasi, dan setiap perubahan saldo
 * selalu meninggalkan baris riwayat.
 */
class MaterialService
{
    public const MAX_STOCK = 9999999999.99;

    /**
     * @return LengthAwarePaginator<int, Material>
     */
    public function listMaterials(
        ActiveFilter $active,
        ?string $search,
        ?string $category,
        ?StockStatus $stockStatus,
        bool $lowStock,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        $query = Material::query()->withCount('movements');
        $statusExpression = $this->stockStatusExpression();

        $this->applyActiveFilter($query, $active)
            ->when($this->searchTerm($search), function (Builder $query, string $term): void {
                $pattern = '%'.Str::lower($term).'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw('LOWER(sku) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(category) LIKE ?', [$pattern]);
                });
            })
            ->when($this->searchTerm($category), function (Builder $query, string $category): void {
                $query->where('category', $category);
            })
            ->when(
                $stockStatus !== null,
                fn (Builder $query) => $query->whereRaw(
                    "{$statusExpression} = ?",
                    [$stockStatus->value],
                ),
            )
            ->when(
                $lowStock,
                fn (Builder $query) => $query->whereRaw(
                    "{$statusExpression} <> ?",
                    [StockStatus::Aman->value],
                ),
            )
            ->orderBy('name')
            ->orderBy('sku')
            ->orderBy('id');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @return array{total_active: int, out_of_stock: int, below_minimum: int, categories: array<int, string>}
     */
    public function inventorySummary(): array
    {
        $statusExpression = $this->stockStatusExpression();
        $rows = Material::query()
            ->where('is_active', true)
            ->selectRaw("{$statusExpression} AS status_value, COUNT(*) AS total")
            ->groupByRaw($statusExpression)
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->status_value] = (int) $row->total;
        }

        return [
            'total_active' => array_sum($counts),
            'out_of_stock' => $counts[StockStatus::Habis->value] ?? 0,
            'below_minimum' => ($counts[StockStatus::Kritis->value] ?? 0)
                + ($counts[StockStatus::Menipis->value] ?? 0),
            'categories' => Material::query()
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summaryPayload(Material $material): array
    {
        return [
            'id' => $material->id,
            'sku' => $material->sku,
            'name' => $material->name,
            'category' => $material->category,
            'unit' => $material->unit,
            'stock_qty' => (string) $material->stock_qty,
            'minimum_stock' => (string) $material->minimum_stock,
            'status' => StockStatus::fromStock(
                $material->stock_qty,
                $material->minimum_stock,
            )->value,
            'is_active' => $material->is_active,
            'updated_at' => $material->updated_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(Material $material): array
    {
        return [
            ...$this->summaryPayload($material),
            'movement_count' => isset($material->movements_count)
                ? (int) $material->movements_count
                : $this->movementCount($material),
            'created_at' => $material->created_at?->toISOString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMaterial(array $data, User $actor): Material
    {
        return DB::transaction(function () use ($data, $actor): Material {
            $sku = (string) $data['sku'];

            if ($this->skuExists($sku)) {
                throw new MaterialRuleException('SKU bahan sudah digunakan.', 409, 'sku');
            }

            $initialStock = (float) ($data['initial_stock'] ?? 0);

            $material = Material::create([
                'sku' => $sku,
                'name' => (string) $data['name'],
                'category' => (string) $data['category'],
                'unit' => (string) $data['unit'],
                'stock_qty' => $this->decimal($initialStock),
                'minimum_stock' => $this->decimal($data['minimum_stock'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if ($initialStock > 0) {
                StockMovement::create([
                    'material_id' => $material->id,
                    'movement_type' => StockMovementType::Masuk,
                    'quantity' => $this->decimal($initialStock),
                    'stock_before' => $this->decimal(0),
                    'stock_after' => $this->decimal($initialStock),
                    'note' => 'Stok awal',
                    'created_by_id' => $actor->id,
                ]);
            }

            return $material->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMaterial(Material $material, array $data): Material
    {
        return DB::transaction(function () use ($material, $data): Material {
            $skuChanged = array_key_exists('sku', $data)
                && (string) $data['sku'] !== $material->sku;
            $unitChanged = array_key_exists('unit', $data)
                && (string) $data['unit'] !== $material->unit;

            if (($skuChanged || $unitChanged) && $this->movementCount($material) > 0) {
                throw new MaterialRuleException(
                    'SKU dan satuan tidak dapat diubah setelah ada mutasi stok.',
                    409,
                    $skuChanged ? 'sku' : 'unit',
                );
            }

            if ($skuChanged && $this->skuExists((string) $data['sku'], $material->id)) {
                throw new MaterialRuleException('SKU bahan sudah digunakan.', 409, 'sku');
            }

            foreach (['sku', 'name', 'category', 'unit', 'minimum_stock', 'is_active'] as $field) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }

                $value = $data[$field];

                if ($field === 'minimum_stock') {
                    $value = $this->decimal($value);
                } elseif ($field === 'is_active') {
                    $value = (bool) $value;
                }

                $material->{$field} = $value;
            }

            $material->save();

            return $material->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordMovement(Material $material, array $data, User $actor): StockMovement
    {
        $type = StockMovementType::from((string) $data['movement_type']);

        return DB::transaction(function () use ($material, $data, $actor, $type): StockMovement {
            if ($type === StockMovementType::Penyesuaian && $actor->role !== UserRole::Admin) {
                throw new MaterialRuleException(
                    'Anda tidak memiliki akses ke sumber daya ini.',
                    403,
                    'movement_type',
                );
            }

            $locked = Material::query()
                ->whereKey($material->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_active) {
                throw new MaterialRuleException(
                    'Bahan nonaktif tidak dapat menerima mutasi stok.',
                    409,
                    'movement_type',
                );
            }

            $productionOrder = null;

            if (! empty($data['production_order_id'])) {
                $productionOrder = ProductionOrder::withTrashed()
                    ->whereKey($data['production_order_id'])
                    ->first();

                if ($productionOrder === null || $productionOrder->trashed()) {
                    throw new MaterialRuleException(
                        'Perintah produksi tidak ditemukan atau sudah diarsipkan.',
                        422,
                        'production_order_id',
                    );
                }
            }

            $before = (float) $locked->stock_qty;

            if ($type === StockMovementType::Masuk) {
                $quantity = (float) ($data['quantity'] ?? 0);
                $after = round($before + $quantity, 2);
            } elseif ($type === StockMovementType::Keluar) {
                $quantity = (float) ($data['quantity'] ?? 0);

                if ($quantity > $before) {
                    throw new MaterialRuleException(
                        'Stok tidak cukup. Sisa stok '
                            .self::formatQuantity($before)
                            ." {$locked->unit}.",
                        422,
                        'quantity',
                    );
                }

                $after = round($before - $quantity, 2);
            } else {
                $after = round((float) ($data['target_stock'] ?? 0), 2);

                if (abs($after - $before) < 0.000001) {
                    throw new MaterialRuleException(
                        'Stok tidak berubah.',
                        422,
                        'target_stock',
                    );
                }

                $quantity = round(abs($after - $before), 2);
            }

            if ($after > self::MAX_STOCK) {
                throw new MaterialRuleException(
                    'Saldo stok melebihi batas yang didukung.',
                    422,
                    $type === StockMovementType::Penyesuaian
                        ? 'target_stock'
                        : 'quantity',
                );
            }

            $note = isset($data['note']) && is_string($data['note'])
                ? trim($data['note'])
                : null;

            $locked->stock_qty = $this->decimal($after);
            $locked->save();

            $movement = StockMovement::create([
                'material_id' => $locked->id,
                'movement_type' => $type,
                'quantity' => $this->decimal($quantity),
                'stock_before' => $this->decimal($before),
                'stock_after' => $this->decimal($after),
                'note' => $note === '' ? null : $note,
                'production_order_id' => $productionOrder?->id,
                'created_by_id' => $actor->id,
            ]);

            return $movement->load([
                'productionOrder:id,code',
                'createdBy:id,name,role',
            ]);
        });
    }

    /**
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function listMovements(
        Material $material,
        ?StockMovementType $movementType,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        return StockMovement::query()
            ->where('material_id', $material->id)
            ->when(
                $movementType !== null,
                fn (Builder $query) => $query->where(
                    'movement_type',
                    $movementType->value,
                ),
            )
            ->with([
                'productionOrder:id,code',
                'createdBy:id,name,role',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @return array<string, mixed>
     */
    public function movementPayload(StockMovement $movement): array
    {
        return [
            'id' => $movement->id,
            'material_id' => $movement->material_id,
            'movement_type' => $movement->movement_type->value,
            'quantity' => (string) $movement->quantity,
            'stock_before' => $movement->stock_before === null
                ? null
                : (string) $movement->stock_before,
            'stock_after' => $movement->stock_after === null
                ? null
                : (string) $movement->stock_after,
            'note' => $movement->note,
            'production_order' => $movement->productionOrder === null
                ? null
                : [
                    'id' => $movement->productionOrder->id,
                    'code' => $movement->productionOrder->code,
                ],
            'created_by' => $movement->createdBy === null
                ? null
                : [
                    'id' => $movement->createdBy->id,
                    'name' => $movement->createdBy->name,
                    'role' => $movement->createdBy->role->value,
                ],
            'created_at' => $movement->created_at?->toISOString(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function productionOrderOptions(?string $search): array
    {
        $term = $this->searchTerm($search);

        return ProductionOrder::query()
            ->with([
                'customer:id,code,name',
                'items.product:id,name',
            ])
            ->when($term !== null, function (Builder $query) use ($term): void {
                $pattern = '%'.Str::lower($term).'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw('LOWER(code) LIKE ?', [$pattern])
                        ->orWhereHas('customer', function (Builder $customer) use ($pattern): void {
                            $customer->whereRaw('LOWER(name) LIKE ?', [$pattern]);
                        })
                        ->orWhereHas('items.product', function (Builder $product) use ($pattern): void {
                            $product->whereRaw('LOWER(name) LIKE ?', [$pattern]);
                        });
                });
            })
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->orderByDesc('created_at')
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->map(function (ProductionOrder $order): array {
                $itemCount = $order->items->count();
                $firstName = $order->items->first()?->product?->name;

                return [
                    'id' => $order->id,
                    'code' => $order->code,
                    'status' => $order->status->value,
                    'customer' => $order->customer === null
                        ? null
                        : [
                            'id' => $order->customer->id,
                            'name' => $order->customer->name,
                        ],
                    'model_summary' => $firstName === null
                        ? 'Belum ada model'
                        : ($itemCount === 1
                            ? $firstName
                            : "{$firstName} +".($itemCount - 1).' model'),
                ];
            })
            ->all();
    }

    /**
     * Format angka seperti backend: tanpa nol di belakang koma.
     */
    public static function formatQuantity(float|int|string|null $value): string
    {
        $formatted = number_format((float) ($value ?? 0), 2, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }

    private function applyActiveFilter(Builder $query, ActiveFilter $active): Builder
    {
        return match ($active) {
            ActiveFilter::Aktif => $query->where('is_active', true),
            ActiveFilter::Nonaktif => $query->where('is_active', false),
            ActiveFilter::Semua => $query,
        };
    }

    private function searchTerm(?string $search): ?string
    {
        $term = $search !== null ? trim($search) : '';

        return $term === '' ? null : $term;
    }

    private function movementCount(Material $material): int
    {
        return StockMovement::query()
            ->where('material_id', $material->id)
            ->count();
    }

    private function skuExists(string $sku, ?string $ignoreId = null): bool
    {
        return Material::query()
            ->whereRaw('LOWER(sku) = ?', [Str::lower($sku)])
            ->when(
                $ignoreId !== null,
                fn (Builder $query) => $query->whereKeyNot($ignoreId),
            )
            ->exists();
    }

    private function stockStatusExpression(): string
    {
        return "CASE
            WHEN stock_qty <= 0 THEN 'habis'
            WHEN minimum_stock > 0 AND stock_qty <= minimum_stock * 0.5 THEN 'kritis'
            WHEN stock_qty < minimum_stock THEN 'menipis'
            ELSE 'aman'
        END";
    }

    private function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
