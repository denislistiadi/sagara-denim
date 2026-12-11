<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesListFilters;
use App\Http\Requests\Catalog\StoreProductRequest;
use App\Http\Requests\Catalog\UpdateProductRequest;
use App\Models\Product;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductController extends Controller
{
    use ValidatesListFilters;

    public function index(Request $request, CatalogService $service): InertiaResponse
    {
        $filters = $this->listFilters($request);
        $products = $service->listProducts(
            $filters['active'],
            $filters['search'],
            $filters['page'],
            $filters['page_size'],
        );

        $products->through(fn (Product $product): array => [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'size' => $product->size,
            'color' => $product->color,
            'description' => $product->description,
            'is_active' => $product->is_active,
            'created_at' => $product->created_at?->toISOString(),
            'updated_at' => $product->updated_at?->toISOString(),
        ]);

        return Inertia::render('Products/Index', [
            'products' => [
                'items' => $products->items(),
                'total' => $products->total(),
                'page' => $products->currentPage(),
                'page_size' => $products->perPage(),
                'total_pages' => $products->lastPage(),
            ],
            'filters' => [
                'search' => $filters['search'] ?? '',
                'active' => $filters['active']->value,
                'page' => $products->currentPage(),
                'page_size' => $products->perPage(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request, CatalogService $service): RedirectResponse
    {
        $product = $service->createProduct($request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk ditambahkan')
            ->with('toast', [
                'title' => 'Produk ditambahkan',
                'description' => "{$product->code} tersimpan dan siap dipakai pada item order baru.",
                'variant' => 'success',
            ]);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        CatalogService $service,
    ): RedirectResponse {
        $data = $request->validated();
        $wasActive = $product->is_active;
        $saved = $service->updateProduct($product, $data);
        $activating = array_keys($data) === ['is_active'] && (bool) $data['is_active'];

        if ($activating && ! $wasActive) {
            return redirect()
                ->back()
                ->with('success', 'Produk diaktifkan')
                ->with('toast', [
                    'title' => 'Produk diaktifkan',
                    'description' => "{$saved->code} kembali muncul di pilihan item baru.",
                    'variant' => 'success',
                ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Produk diperbarui')
            ->with('toast', [
                'title' => 'Produk diperbarui',
                'description' => "{$saved->code} berhasil disimpan.",
                'variant' => 'success',
            ]);
    }

    public function destroy(Product $product, CatalogService $service): RedirectResponse
    {
        $saved = $service->deactivateProduct($product);

        return redirect()
            ->back()
            ->with('success', 'Produk dinonaktifkan')
            ->with('toast', [
                'title' => 'Produk dinonaktifkan',
                'description' => "{$saved->code} tidak muncul di pilihan item baru, tetapi riwayatnya tetap tersimpan.",
                'variant' => 'success',
            ]);
    }
}
