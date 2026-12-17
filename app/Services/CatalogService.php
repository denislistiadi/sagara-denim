<?php

namespace App\Services;

use App\Enums\ActiveFilter;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logika bisnis data master pelanggan dan produk.
 */
class CatalogService
{
    public function listCustomers(
        ActiveFilter $active,
        ?string $search,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        $query = Customer::query();

        $this->applyActiveFilter($query, $active)
            ->when($this->searchTerm($search), function (Builder $query, string $term): void {
                $this->applySearch($query, $term, ['code', 'name']);
            })
            ->orderBy('name')
            ->orderBy('code')
            ->orderBy('id');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function createCustomer(array $data): Customer
    {
        $this->ensureUniqueCustomerCode((string) $data['code']);

        return Customer::create($data);
    }

    public function updateCustomer(Customer $customer, array $data): Customer
    {
        if (array_key_exists('code', $data)) {
            $this->ensureUniqueCustomerCode((string) $data['code'], $customer->id);
        }

        $customer->fill($data)->save();

        return $customer->refresh();
    }

    public function deactivateCustomer(Customer $customer): Customer
    {
        if ($customer->is_active) {
            $customer->forceFill(['is_active' => false])->save();
        }

        return $customer->refresh();
    }

    public function listProducts(
        ActiveFilter $active,
        ?string $search,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        $query = Product::query();

        $this->applyActiveFilter($query, $active)
            ->when($this->searchTerm($search), function (Builder $query, string $term): void {
                $this->applySearch($query, $term, ['code', 'name']);
            })
            ->orderBy('name')
            ->orderBy('code')
            ->orderBy('id');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function createProduct(array $data): Product
    {
        $this->ensureUniqueProductCode((string) $data['code']);

        return Product::create($data);
    }

    public function updateProduct(Product $product, array $data): Product
    {
        if (array_key_exists('code', $data)) {
            $this->ensureUniqueProductCode((string) $data['code'], $product->id);
        }

        $product->fill($data)->save();

        return $product->refresh();
    }

    public function deactivateProduct(Product $product): Product
    {
        if ($product->is_active) {
            $product->forceFill(['is_active' => false])->save();
        }

        return $product->refresh();
    }

    /**
     * @return array<int, array{id: string, code: string, name: string}>
     */
    public function customerOptions(?string $search): array
    {
        return Customer::query()
            ->where('is_active', true)
            ->when($this->searchTerm($search), function (Builder $query, string $term): void {
                $this->applySearch($query, $term, ['code', 'name']);
            })
            ->orderBy('name')
            ->orderBy('code')
            ->orderBy('id')
            ->get(['id', 'code', 'name'])
            ->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->name,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: string, code: string, name: string, size: string|null, color: string|null}>
     */
    public function productOptions(?string $search): array
    {
        return Product::query()
            ->where('is_active', true)
            ->when($this->searchTerm($search), function (Builder $query, string $term): void {
                $this->applySearch($query, $term, ['code', 'name']);
            })
            ->orderBy('name')
            ->orderBy('code')
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'size', 'color'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'size' => $product->size,
                'color' => $product->color,
            ])
            ->all();
    }

    private function applyActiveFilter(Builder $query, ActiveFilter $active): Builder
    {
        return match ($active) {
            ActiveFilter::Aktif => $query->where('is_active', true),
            ActiveFilter::Nonaktif => $query->where('is_active', false),
            ActiveFilter::Semua => $query,
        };
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function applySearch(Builder $query, string $term, array $columns): void
    {
        $pattern = '%'.Str::lower($term).'%';

        $query->where(function (Builder $query) use ($columns, $pattern): void {
            foreach ($columns as $index => $column) {
                $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                $query->{$method}("LOWER({$column}) LIKE ?", [$pattern]);
            }
        });
    }

    private function searchTerm(?string $search): ?string
    {
        $term = $search !== null ? trim($search) : '';

        return $term === '' ? null : $term;
    }

    private function ensureUniqueCustomerCode(string $code, ?string $ignoreId = null): void
    {
        $query = Customer::query()->whereRaw('LOWER(code) = ?', [Str::lower($code)]);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'code' => 'Kode pelanggan sudah digunakan.',
            ]);
        }
    }

    private function ensureUniqueProductCode(string $code, ?string $ignoreId = null): void
    {
        $query = Product::query()->whereRaw('LOWER(code) = ?', [Str::lower($code)]);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'code' => 'Kode produk sudah digunakan.',
            ]);
        }
    }
}
