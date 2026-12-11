<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesListFilters;
use App\Http\Requests\Catalog\StoreCustomerRequest;
use App\Http\Requests\Catalog\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CustomerController extends Controller
{
    use ValidatesListFilters;

    public function index(Request $request, CatalogService $service): InertiaResponse
    {
        $filters = $this->listFilters($request);
        $customers = $service->listCustomers(
            $filters['active'],
            $filters['search'],
            $filters['page'],
            $filters['page_size'],
        );

        $customers->through(fn (Customer $customer): array => [
            'id' => $customer->id,
            'code' => $customer->code,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'is_active' => $customer->is_active,
            'created_at' => $customer->created_at?->toISOString(),
            'updated_at' => $customer->updated_at?->toISOString(),
        ]);

        return Inertia::render('Customers/Index', [
            'customers' => [
                'items' => $customers->items(),
                'total' => $customers->total(),
                'page' => $customers->currentPage(),
                'page_size' => $customers->perPage(),
                'total_pages' => $customers->lastPage(),
            ],
            'filters' => [
                'search' => $filters['search'] ?? '',
                'active' => $filters['active']->value,
                'page' => $customers->currentPage(),
                'page_size' => $customers->perPage(),
            ],
        ]);
    }

    public function store(StoreCustomerRequest $request, CatalogService $service): RedirectResponse
    {
        $customer = $service->createCustomer($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'Pelanggan ditambahkan')
            ->with('toast', [
                'title' => 'Pelanggan ditambahkan',
                'description' => "{$customer->code} tersimpan dan siap dipakai pada order baru.",
                'variant' => 'success',
            ]);
    }

    public function update(
        UpdateCustomerRequest $request,
        Customer $customer,
        CatalogService $service,
    ): RedirectResponse {
        $data = $request->validated();
        $wasActive = $customer->is_active;
        $saved = $service->updateCustomer($customer, $data);
        $activating = array_keys($data) === ['is_active'] && (bool) $data['is_active'];

        if ($activating && ! $wasActive) {
            return redirect()
                ->back()
                ->with('success', 'Pelanggan diaktifkan')
                ->with('toast', [
                    'title' => 'Pelanggan diaktifkan',
                    'description' => "{$saved->code} kembali muncul di pilihan order baru.",
                    'variant' => 'success',
                ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Pelanggan diperbarui')
            ->with('toast', [
                'title' => 'Pelanggan diperbarui',
                'description' => "{$saved->code} berhasil disimpan.",
                'variant' => 'success',
            ]);
    }

    public function destroy(Customer $customer, CatalogService $service): RedirectResponse
    {
        $saved = $service->deactivateCustomer($customer);

        return redirect()
            ->back()
            ->with('success', 'Pelanggan dinonaktifkan')
            ->with('toast', [
                'title' => 'Pelanggan dinonaktifkan',
                'description' => "{$saved->code} tidak muncul di pilihan order baru, tetapi riwayatnya tetap tersimpan.",
                'variant' => 'success',
            ]);
    }
}
