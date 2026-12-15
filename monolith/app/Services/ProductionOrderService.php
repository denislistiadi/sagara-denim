<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Exceptions\ProductionOrderRuleException;
use App\Models\Customer;
use App\Models\OrderCodeSequence;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kueri dan perintah perintah produksi.
 *
 * Aturan mengikuti backend: kode berurutan per bulan WIB dibuat atomik,
 * pencarian mencakup kode/pelanggan/catatan/model, dan antrean dikelompokkan
 * ke lima tahap aktif dengan urutan prioritas lalu deadline.
 */
class ProductionOrderService
{
    public const QUEUE_STAGES = [
        OrderStatus::Menunggu,
        OrderStatus::Cutting,
        OrderStatus::Jahit,
        OrderStatus::Finishing,
        OrderStatus::Qc,
    ];

    private const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'cutting' => 'Cutting',
        'jahit' => 'Jahit',
        'finishing' => 'Finishing',
        'qc' => 'QC',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * @return LengthAwarePaginator<int, ProductionOrder>
     */
    public function listOrders(
        ?string $search,
        ?OrderStatus $status,
        ?Priority $priority,
        ?string $customerId,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        return $this->applyFilters(
            ProductionOrder::query(),
            $search,
            $status,
            $priority,
            $customerId,
        )
            ->with([
                'items.product',
                'productionLogs',
                'statusHistory',
                'customer',
                'pic',
            ])
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->orderByDesc('created_at')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayloadById(string $orderId): array
    {
        $order = $this->findActiveOrder($orderId, lock: false);

        return $this->detailPayload($order);
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(ProductionOrder $order): array
    {
        $this->loadFull($order);

        $payload = $this->listItemPayload($order);

        $payload['notes'] = $order->notes;
        $payload['started_at'] = $order->started_at?->toISOString();
        $payload['completed_at'] = $order->completed_at?->toISOString();
        $payload['created_by'] = $this->userSummary($order->createdBy);
        $payload['items'] = $order->items
            ->map(fn (ProductionOrderItem $item): array => [
                'id' => $item->id,
                'product' => $this->productSummary($item->product),
                'quantity' => (int) $item->quantity,
                'notes' => $item->notes,
            ])
            ->values()
            ->all();
        $payload['status_history'] = $order->statusHistory
            ->map(fn (OrderStatusHistory $history): array => [
                'id' => $history->id,
                'from_status' => $history->from_status?->value,
                'to_status' => $history->to_status->value,
                'changed_by' => $this->userSummary($history->changedBy),
                'notes' => $history->notes,
                'created_at' => $history->created_at?->toISOString(),
            ])
            ->values()
            ->all();
        $payload['production_logs'] = $order->productionLogs
            ->map(fn (ProductionLog $log): array => [
                'id' => $log->id,
                'stage' => $log->stage->value,
                'log_date' => $log->log_date?->format('Y-m-d'),
                'output_qty' => (int) $log->output_qty,
                'reject_qty' => (int) $log->reject_qty,
                'scrap_qty' => (int) $log->scrap_qty,
                'notes' => $log->notes,
                'created_by' => $this->userSummary($log->createdBy),
                'created_at' => $log->created_at?->toISOString(),
            ])
            ->values()
            ->all();
        $payload['workflow_summary'] = $this->workflowSummary($order);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function listItemPayload(ProductionOrder $order): array
    {
        $itemCount = $order->items->count();

        return [
            'id' => $order->id,
            'code' => $order->code,
            'customer' => $order->customer === null ? null : [
                'id' => $order->customer->id,
                'code' => $order->customer->code,
                'name' => $order->customer->name,
            ],
            'pic' => $this->userSummary($order->pic),
            'status' => $order->status->value,
            'priority' => $order->priority->value,
            'deadline' => $order->deadline?->format('Y-m-d'),
            'total_quantity' => (int) $order->total_quantity,
            'item_count' => $itemCount,
            'model_summary' => $this->modelSummary($order),
            'progress' => ProductionMetrics::stageProgress($order),
            'created_at' => $order->created_at?->toISOString(),
            'updated_at' => $order->updated_at?->toISOString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOrder(array $data, User $actor): ProductionOrder
    {
        return DB::transaction(function () use ($data, $actor): ProductionOrder {
            $customer = $this->resolveCustomer($data['customer_id'] ?? null);
            $pic = $this->resolvePic($data['pic_id'] ?? null);
            $items = $this->validatedItems($data['items'] ?? []);
            $products = $this->resolveProducts($items);
            $code = $this->nextCode();

            $order = ProductionOrder::create([
                'code' => $code,
                'customer_id' => $customer?->id,
                'pic_id' => $pic?->id,
                'created_by_id' => $actor->id,
                'status' => OrderStatus::Menunggu,
                'priority' => $this->priorityValue($data['priority'] ?? null),
                'deadline' => $data['deadline'] ?? null,
                'total_quantity' => array_sum(array_map(
                    fn (array $item): int => (int) $item['quantity'],
                    $items,
                )),
                'notes' => $this->normalizeText($data['notes'] ?? null),
            ]);

            foreach ($items as $item) {
                ProductionOrderItem::create([
                    'production_order_id' => $order->id,
                    'product_id' => $products[(string) $item['product_id']]->id,
                    'quantity' => (int) $item['quantity'],
                    'notes' => $this->normalizeText($item['notes'] ?? null),
                ]);
            }

            OrderStatusHistory::create([
                'production_order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Menunggu,
                'changed_by_id' => $actor->id,
                'notes' => 'Perintah produksi dibuat.',
            ]);

            return $order->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateOrder(string $orderId, array $data): ProductionOrder
    {
        return DB::transaction(function () use ($orderId, $data): ProductionOrder {
            $order = $this->findActiveOrder($orderId, lock: true);

            if ($order->status->isTerminal()) {
                throw new ProductionOrderRuleException(
                    'Perintah yang sudah selesai atau dibatalkan tidak dapat diubah.',
                    409,
                    'order',
                );
            }

            $hasItems = array_key_exists('items', $data) && $data['items'] !== null;

            if ($hasItems && $order->status !== OrderStatus::Menunggu) {
                throw new ProductionOrderRuleException(
                    'Item perintah hanya dapat diubah saat status Menunggu.',
                    409,
                    'items',
                );
            }

            if (array_key_exists('customer_id', $data)) {
                $customer = $this->resolveCustomer($data['customer_id']);
                $order->customer_id = $customer?->id;
            }

            if (array_key_exists('pic_id', $data)) {
                $pic = $this->resolvePic($data['pic_id']);
                $order->pic_id = $pic?->id;
            }

            if (array_key_exists('priority', $data) && $data['priority'] !== null) {
                $order->priority = $this->priorityValue($data['priority']);
            }

            if (array_key_exists('deadline', $data)) {
                $order->deadline = $data['deadline'];
            }

            if (array_key_exists('notes', $data)) {
                $order->notes = $this->normalizeText($data['notes']);
            }

            if ($hasItems) {
                $items = $this->validatedItems($data['items']);
                $products = $this->resolveProducts($items);

                $order->items()->delete();

                foreach ($items as $item) {
                    ProductionOrderItem::create([
                        'production_order_id' => $order->id,
                        'product_id' => $products[(string) $item['product_id']]->id,
                        'quantity' => (int) $item['quantity'],
                        'notes' => $this->normalizeText($item['notes'] ?? null),
                    ]);
                }

                $order->total_quantity = array_sum(array_map(
                    fn (array $item): int => (int) $item['quantity'],
                    $items,
                ));
            }

            $order->save();

            return $order->refresh();
        });
    }

    public function archiveOrder(string $orderId): ProductionOrder
    {
        return DB::transaction(function () use ($orderId): ProductionOrder {
            $order = ProductionOrder::withTrashed()
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if ($order === null || $order->trashed()) {
                throw new ProductionOrderRuleException(
                    'Perintah produksi tidak ditemukan.',
                    404,
                    'order',
                );
            }

            if (! $order->status->isTerminal()) {
                throw new ProductionOrderRuleException(
                    'Hanya perintah yang sudah selesai atau dibatalkan yang dapat diarsipkan.',
                    409,
                    'order',
                );
            }

            $order->delete();

            return $order;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function queuePayload(
        ?string $search,
        ?Priority $priority,
        int $limitPerStage,
    ): array {
        $base = $this->applyFilters(
            ProductionOrder::query(),
            $search,
            null,
            $priority,
            null,
        )->whereIn('status', array_map(
            fn (OrderStatus $status): string => $status->value,
            ProductionMetrics::activeStatuses(),
        ));

        $aggregates = (clone $base)
            ->selectRaw('status, COUNT(*) AS order_count, COALESCE(SUM(total_quantity), 0) AS total_quantity')
            ->groupBy('status')
            ->get();

        $stats = [];

        foreach ($aggregates as $row) {
            $status = $row->status instanceof OrderStatus
                ? $row->status->value
                : (string) $row->status;

            $stats[$status] = [
                'order_count' => (int) $row->order_count,
                'total_quantity' => (int) $row->total_quantity,
            ];
        }

        $totalOrders = 0;
        $totalQuantity = 0;
        $stages = [];

        foreach (self::QUEUE_STAGES as $stage) {
            $stat = $stats[$stage->value] ?? [
                'order_count' => 0,
                'total_quantity' => 0,
            ];

            $totalOrders += $stat['order_count'];
            $totalQuantity += $stat['total_quantity'];

            $orders = (clone $base)
                ->where('status', $stage->value)
                ->with([
                    'items.product',
                    'productionLogs',
                    'statusHistory',
                    'customer',
                    'pic',
                ])
                ->orderByRaw(
                    'CASE WHEN priority = ? THEN 0 WHEN priority = ? THEN 1 ELSE 2 END',
                    [Priority::Tinggi->value, Priority::Normal->value],
                )
                ->orderByRaw('deadline IS NULL')
                ->orderBy('deadline')
                ->orderBy('created_at')
                ->orderBy('id')
                ->limit($limitPerStage)
                ->get();

            $stages[] = [
                'status' => $stage->value,
                'order_count' => $stat['order_count'],
                'total_quantity' => $stat['total_quantity'],
                'orders' => $orders
                    ->map(fn (ProductionOrder $order): array => $this->listItemPayload($order))
                    ->values()
                    ->all(),
            ];
        }

        return [
            'stages' => $stages,
            'total_orders' => $totalOrders,
            'total_quantity' => $totalQuantity,
        ];
    }

    /**
     * Temukan order aktif atau lempar error 404 yang seragam.
     */
    public function findActiveOrder(string $orderId, bool $lock = false): ProductionOrder
    {
        $query = ProductionOrder::query()
            ->whereKey($orderId)
            ->with([
                'items.product',
                'statusHistory.changedBy',
                'productionLogs.createdBy',
                'customer',
                'pic',
                'createdBy',
            ]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $order = $query->first();

        if ($order === null) {
            throw new ProductionOrderRuleException(
                'Perintah produksi tidak ditemukan.',
                404,
                'order',
            );
        }

        return $order;
    }

    /**
     * Format ringkasan model seperti backend.
     */
    public function modelSummary(ProductionOrder $order): string
    {
        $items = $order->items;

        if ($items->isEmpty()) {
            return 'Belum ada model';
        }

        $first = $items->first()->product?->name ?? 'Belum ada model';

        return $items->count() === 1
            ? $first
            : "{$first} +".($items->count() - 1).' model';
    }

    /**
     * @return array<string, mixed>
     */
    public function workflowSummary(ProductionOrder $order): array
    {
        $accounting = ProductionMetrics::currentStageAccounting($order);

        return [
            'stage_input' => $accounting['input_qty'],
            'stage_output' => $accounting['output_qty'],
            'stage_reject' => $accounting['reject_qty'],
            'stage_scrap' => $accounting['scrap_qty'],
            'stage_accounted' => $accounting['accounted_qty'],
            'stage_remaining' => $accounting['remaining_qty'],
            'stage_progress' => $accounting['progress'],
            'stage_complete' => $accounting['is_complete'],
            'final_output' => ProductionMetrics::finalOutputQty($order),
            'final_loss' => ProductionMetrics::completionLossQty($order),
        ];
    }

    public function statusLabel(OrderStatus $status): string
    {
        return self::STATUS_LABELS[$status->value];
    }

    private function loadFull(ProductionOrder $order): void
    {
        $order->loadMissing([
            'items.product',
            'statusHistory.changedBy',
            'productionLogs.createdBy',
            'customer',
            'pic',
            'createdBy',
        ]);
    }

    private function applyFilters(
        Builder $query,
        ?string $search,
        ?OrderStatus $status,
        ?Priority $priority,
        ?string $customerId,
    ): Builder {
        return $query
            ->when($this->searchTerm($search), function (Builder $query, string $term): void {
                $pattern = '%'.Str::lower($term).'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw('LOWER(production_orders.code) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(production_orders.notes) LIKE ?', [$pattern])
                        ->orWhereHas('customer', function (Builder $customer) use ($pattern): void {
                            $customer->whereRaw('LOWER(name) LIKE ?', [$pattern]);
                        })
                        ->orWhereHas('items.product', function (Builder $product) use ($pattern): void {
                            $product->whereRaw('LOWER(name) LIKE ?', [$pattern])
                                ->orWhereRaw('LOWER(code) LIKE ?', [$pattern]);
                        });
                });
            })
            ->when(
                $status !== null,
                fn (Builder $query) => $query->where('status', $status->value),
            )
            ->when(
                $priority !== null,
                fn (Builder $query) => $query->where('priority', $priority->value),
            )
            ->when(
                $customerId !== null && $customerId !== '',
                fn (Builder $query) => $query->where('customer_id', $customerId),
            );
    }

    private function resolveCustomer(mixed $customerId): ?Customer
    {
        if ($customerId === null || $customerId === '') {
            return null;
        }

        $customer = Customer::query()->whereKey($customerId)->first();

        if ($customer === null || ! $customer->is_active) {
            throw new ProductionOrderRuleException(
                'Pelanggan tidak ditemukan atau tidak aktif.',
                422,
                'customer_id',
            );
        }

        return $customer;
    }

    private function resolvePic(mixed $picId): ?User
    {
        if ($picId === null || $picId === '') {
            return null;
        }

        $user = User::query()->whereKey($picId)->first();

        if ($user === null || ! $user->is_active) {
            throw new ProductionOrderRuleException(
                'PIC tidak ditemukan atau tidak aktif.',
                422,
                'pic_id',
            );
        }

        return $user;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function validatedItems(array $items): array
    {
        if ($items === []) {
            throw new ProductionOrderRuleException(
                'Tambahkan minimal satu item model.',
                422,
                'items',
            );
        }

        $productIds = array_map(
            fn (array $item): string => (string) $item['product_id'],
            $items,
        );

        if (count($productIds) !== count(array_unique($productIds))) {
            throw new ProductionOrderRuleException(
                'Model produk tidak boleh duplikat dalam satu order.',
                422,
                'items',
            );
        }

        return array_values($items);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, Product>
     */
    private function resolveProducts(array $items): array
    {
        $productIds = array_map(
            fn (array $item): string => (string) $item['product_id'],
            $items,
        );

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        foreach ($productIds as $productId) {
            if (! $products->has($productId)) {
                throw new ProductionOrderRuleException(
                    'Salah satu model produk tidak ditemukan atau tidak aktif.',
                    422,
                    'items',
                );
            }
        }

        return $products->all();
    }

    /**
     * Buat kode order berurutan per bulan WIB.
     *
     * Dipanggil di dalam transaksi pembuatan order. Baris periode dikunci
     * dengan `lockForUpdate()` lalu disinkronkan dengan suffix tertinggi yang
     * pernah dipakai, termasuk order yang sudah diarsipkan.
     */
    public function nextCode(): string
    {
        $now = now();
        $period = $now->format('ym');
        $prefix = "PRD-{$period}-";

        OrderCodeSequence::query()->insertOrIgnore([
            'period' => $period,
            'last_number' => 0,
            'updated_at' => $now,
        ]);

        $sequence = OrderCodeSequence::query()
            ->whereKey($period)
            ->lockForUpdate()
            ->firstOrFail();

        $maxExisting = 0;

        ProductionOrder::withTrashed()
            ->where('code', 'like', $prefix.'%')
            ->pluck('code')
            ->each(function (string $code) use ($prefix, &$maxExisting): void {
                $suffix = Str::after($code, $prefix);

                if ($suffix !== '' && ctype_digit($suffix)) {
                    $maxExisting = max($maxExisting, (int) $suffix);
                }
            });

        $next = max((int) $sequence->last_number, $maxExisting) + 1;

        $sequence->last_number = $next;
        $sequence->save();

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{id: string, name: string, role: string}|null
     */
    private function userSummary(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role->value,
        ];
    }

    /**
     * @return array{id: string, code: string, name: string, size: string|null, color: string|null}
     */
    private function productSummary(Product $product): array
    {
        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'size' => $product->size,
            'color' => $product->color,
        ];
    }

    private function priorityValue(mixed $priority): Priority
    {
        if ($priority instanceof Priority) {
            return $priority;
        }

        if (is_string($priority) && $priority !== '') {
            return Priority::from($priority);
        }

        return Priority::Normal;
    }

    private function normalizeText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : $normalized;
    }

    private function searchTerm(?string $search): ?string
    {
        $term = $search !== null ? trim($search) : '';

        return $term === '' ? null : $term;
    }
}
