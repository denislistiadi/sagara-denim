<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'KataSandi#2026';

    public function test_guest_cannot_access_catalog_pages_options_or_writes(): void
    {
        $catalog = $this->seedCatalog();

        foreach (['/pelanggan', '/produk'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }

        $this->getJson('/options/customers')->assertUnauthorized();
        $this->getJson('/options/products')->assertUnauthorized();

        $this->post('/pelanggan', $this->customerPayload())->assertRedirect('/login');
        $this->patch("/pelanggan/{$catalog['customer']->id}", ['name' => 'Baru'])
            ->assertRedirect('/login');
        $this->delete("/pelanggan/{$catalog['customer']->id}")->assertRedirect('/login');

        $this->post('/produk', $this->productPayload())->assertRedirect('/login');
        $this->patch("/produk/{$catalog['product']->id}", ['name' => 'Baru'])
            ->assertRedirect('/login');
        $this->delete("/produk/{$catalog['product']->id}")->assertRedirect('/login');
    }

    public function test_catalog_reads_are_allowed_for_all_roles(): void
    {
        $catalog = $this->seedCatalog();

        foreach ([UserRole::Admin, UserRole::Operator, UserRole::Qc] as $role) {
            $user = $this->makeUser(role: $role, email: "{$role->value}@sagara.test");

            $this->actingAs($user)
                ->get('/pelanggan')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Customers/Index')
                    ->has('customers.items', 2)
                    ->where('customers.total', 2));

            $this->actingAs($user)
                ->get('/produk')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Products/Index')
                    ->has('products.items', 2)
                    ->where('products.total', 2));

            $this->actingAs($user)->getJson('/options/customers')->assertOk();
            $this->actingAs($user)->getJson('/options/products')->assertOk();
        }

        $this->assertTrue($catalog['customer']->refresh()->is_active);
    }

    public function test_catalog_writes_are_forbidden_for_non_admin(): void
    {
        $catalog = $this->seedCatalog();

        foreach ([UserRole::Operator, UserRole::Qc] as $role) {
            $user = $this->makeUser(role: $role, email: "{$role->value}@sagara.test");

            $this->actingAs($user)
                ->post('/pelanggan', $this->customerPayload())
                ->assertForbidden();
            $this->actingAs($user)
                ->patch("/pelanggan/{$catalog['customer']->id}", ['name' => 'Diubah'])
                ->assertForbidden();
            $this->actingAs($user)
                ->delete("/pelanggan/{$catalog['customer']->id}")
                ->assertForbidden();

            $this->actingAs($user)
                ->post('/produk', $this->productPayload())
                ->assertForbidden();
            $this->actingAs($user)
                ->patch("/produk/{$catalog['product']->id}", ['name' => 'Diubah'])
                ->assertForbidden();
            $this->actingAs($user)
                ->delete("/produk/{$catalog['product']->id}")
                ->assertForbidden();
        }

        $this->assertSame('Toko Denim Jaya', $catalog['customer']->refresh()->name);
        $this->assertSame('Jeans Slim Fit', $catalog['product']->refresh()->name);
        $this->assertDatabaseCount('customers', 3);
        $this->assertDatabaseCount('products', 3);
    }

    public function test_customer_list_defaults_to_active_and_supports_status_filters(): void
    {
        $catalog = $this->seedCatalog();
        $operator = $this->makeUser(role: UserRole::Operator);

        $this->actingAs($operator)
            ->get('/pelanggan?page_size=100')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 2)
                ->where('customers.page', 1)
                ->where('customers.page_size', 100)
                ->where('customers.total_pages', 1)
                ->where('customers.items.0.name', 'Butik Rasa')
                ->where('customers.items.1.name', 'Toko Denim Jaya')
                ->where('customers.items.0.is_active', true)
                ->where('customers.items.1.is_active', true)
                ->where('filters.active', 'aktif')
                ->where('filters.search', ''));

        $this->actingAs($operator)
            ->get('/pelanggan?active=nonaktif')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 1)
                ->where('customers.items.0.code', 'CUST-003'));

        $this->actingAs($operator)
            ->get('/pelanggan?active=semua&page_size=100')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 3)
                ->has('customers.items', 3));

        $this->assertFalse($catalog['inactiveCustomer']->is_active);
    }

    public function test_customer_list_search_is_case_insensitive_and_paginates(): void
    {
        $catalog = $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);

        $this->actingAs($admin)
            ->get('/pelanggan?search=TOKO&page_size=100')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 1)
                ->where('customers.items.0.code', 'CUST-001')
                ->where('filters.search', 'TOKO'));

        $this->actingAs($admin)
            ->get('/pelanggan?page_size=1')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 2)
                ->where('customers.total_pages', 2)
                ->has('customers.items', 1)
                // Urutan name ASC: Butik Rasa lebih dulu.
                ->where('customers.items.0.id', $catalog['secondCustomer']->id));

        $this->actingAs($admin)
            ->get('/pelanggan?page_size=1&page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.page', 2)
                ->has('customers.items', 1)
                ->where('customers.items.0.id', $catalog['customer']->id));
    }

    public function test_create_customer_normalizes_code_name_and_blank_optionals(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);

        $response = $this->actingAs($admin)->post('/pelanggan', $this->customerPayload([
            'code' => '  cust-100  ',
            'name' => '  Pelanggan Baru  ',
            'phone' => '  ',
            'email' => '',
            'address' => '   ',
        ]));

        $response->assertRedirect('/pelanggan');
        $response->assertSessionHas('success', 'Pelanggan ditambahkan');

        $customer = Customer::query()->where('code', 'CUST-100')->firstOrFail();

        $this->assertSame('Pelanggan Baru', $customer->name);
        $this->assertNull($customer->phone);
        $this->assertNull($customer->email);
        $this->assertNull($customer->address);
        $this->assertTrue($customer->is_active);
        $this->assertNotNull($customer->created_at);
        $this->assertNotNull($customer->updated_at);
    }

    public function test_create_customer_rejects_duplicate_code_case_insensitively(): void
    {
        $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);

        $this->actingAs($admin)
            ->post('/pelanggan', $this->customerPayload(['code' => 'cust-001']))
            ->assertSessionHasErrors([
                'code' => 'Kode pelanggan sudah digunakan.',
            ]);

        $this->assertSame(
            1,
            Customer::query()->whereRaw('LOWER(code) = ?', ['cust-001'])->count(),
        );
    }

    public function test_update_customer_normalizes_and_clears_optional_fields(): void
    {
        $catalog = $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);

        $response = $this->actingAs($admin)->patch(
            "/pelanggan/{$catalog['customer']->id}",
            [
                'code' => 'cust-001-baru',
                'name' => 'Toko Denim Baru',
                'phone' => null,
                'email' => null,
                'address' => null,
            ],
        );

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Pelanggan diperbarui');

        $customer = $catalog['customer']->refresh();

        $this->assertSame('CUST-001-BARU', $customer->code);
        $this->assertSame('Toko Denim Baru', $customer->name);
        $this->assertNull($customer->phone);
        $this->assertNull($customer->email);
        $this->assertNull($customer->address);
    }

    public function test_update_customer_rejects_duplicates_empty_payload_and_missing_records(): void
    {
        $catalog = $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);
        $missingId = '00000000-0000-0000-0000-000000000000';

        $this->actingAs($admin)
            ->patch("/pelanggan/{$catalog['customer']->id}", ['code' => 'cust-002'])
            ->assertSessionHasErrors([
                'code' => 'Kode pelanggan sudah digunakan.',
            ]);

        $this->actingAs($admin)
            ->patch("/pelanggan/{$catalog['customer']->id}", [])
            ->assertSessionHasErrors([
                'name' => 'Minimal satu field harus diisi.',
            ]);

        $this->actingAs($admin)
            ->patch("/pelanggan/{$catalog['customer']->id}", ['name' => null])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->patch("/pelanggan/{$missingId}", ['name' => 'Tidak Ada'])
            ->assertNotFound();

        $this->assertSame('Toko Denim Jaya', $catalog['customer']->refresh()->name);
    }

    public function test_deactivate_customer_is_an_idempotent_soft_delete_and_can_be_reactivated(): void
    {
        $catalog = $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);
        $customer = $catalog['customer'];

        $this->actingAs($admin)
            ->delete("/pelanggan/{$customer->id}")
            ->assertRedirect()
            ->assertSessionHas('success', 'Pelanggan dinonaktifkan');

        $this->assertFalse($customer->refresh()->is_active);
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get('/pelanggan?page_size=100')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 1)
                ->where('customers.items.0.code', 'CUST-002'));

        $this->actingAs($admin)
            ->get('/pelanggan?active=nonaktif&page_size=100')
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 2)
                ->where('customers.items.0.code', 'CUST-003')
                ->where('customers.items.1.code', 'CUST-001'));

        // Menonaktifkan ulang tetap berhasil dan tidak menghapus data.
        $this->actingAs($admin)
            ->delete("/pelanggan/{$customer->id}")
            ->assertRedirect();

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);

        $this->actingAs($admin)
            ->patch("/pelanggan/{$customer->id}", ['is_active' => true])
            ->assertRedirect()
            ->assertSessionHas('success', 'Pelanggan diaktifkan');

        $this->assertTrue($customer->refresh()->is_active);
    }

    public function test_customer_validation_rejects_invalid_email_blank_code_and_unknown_fields(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);

        $this->actingAs($admin)
            ->post('/pelanggan', $this->customerPayload(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->post('/pelanggan', $this->customerPayload(['code' => '   ']))
            ->assertSessionHasErrors('code');

        $this->actingAs($admin)
            ->post('/pelanggan', $this->customerPayload(['unknown' => 'x']))
            ->assertSessionHasErrors('unknown');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_product_list_filters_search_and_orders_by_name(): void
    {
        $catalog = $this->seedCatalog();
        $qc = $this->makeUser(role: UserRole::Qc);

        $this->actingAs($qc)
            ->get('/produk?page_size=100')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.total', 2)
                ->where('products.items.0.name', 'Jeans Slim Fit')
                ->where('products.items.1.name', 'Jeans Straight')
                ->where('products.items.0.is_active', true)
                ->where('products.items.1.is_active', true)
                ->where('filters.active', 'aktif'));

        $this->actingAs($qc)
            ->get('/produk?active=nonaktif')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.total', 1)
                ->where('products.items.0.code', 'MDL-ARCHIVE-40'));

        $this->actingAs($qc)
            ->get('/produk?active=semua&page_size=100')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.total', 3)
                ->has('products.items', 3));

        $this->actingAs($qc)
            ->get('/produk?search=STRAIGHT')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.total', 1)
                ->where('products.items.0.code', 'MDL-STRAIGHT-34'));

        $this->assertFalse($catalog['inactiveProduct']->is_active);
    }

    public function test_create_update_deactivate_product(): void
    {
        $catalog = $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);

        $created = $this->actingAs($admin)->post('/produk', $this->productPayload([
            'code' => '  mdl-100  ',
            'color' => '  ',
        ]));

        $created->assertRedirect('/produk');
        $created->assertSessionHas('success', 'Produk ditambahkan');

        $product = Product::query()->where('code', 'MDL-100')->firstOrFail();

        $this->assertSame('Jeans Baru', $product->name);
        $this->assertSame('32', $product->size);
        $this->assertNull($product->color);
        $this->assertSame('Model uji', $product->description);
        $this->assertTrue($product->is_active);

        $this->actingAs($admin)
            ->post('/produk', $this->productPayload(['code' => 'mdl-slim-32']))
            ->assertSessionHasErrors([
                'code' => 'Kode produk sudah digunakan.',
            ]);

        $this->actingAs($admin)
            ->patch("/produk/{$product->id}", [
                'code' => 'mdl-101',
                'name' => 'Jeans Baru Diubah',
                'size' => null,
                'description' => null,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Produk diperbarui');

        $product->refresh();
        $this->assertSame('MDL-101', $product->code);
        $this->assertSame('Jeans Baru Diubah', $product->name);
        $this->assertNull($product->size);
        $this->assertNull($product->description);

        $this->actingAs($admin)
            ->patch("/produk/{$product->id}", ['code' => 'mdl-straight-34'])
            ->assertSessionHasErrors([
                'code' => 'Kode produk sudah digunakan.',
            ]);

        $this->actingAs($admin)
            ->patch("/produk/{$product->id}", [])
            ->assertSessionHasErrors([
                'name' => 'Minimal satu field harus diisi.',
            ]);

        $this->actingAs($admin)
            ->delete("/produk/{$product->id}")
            ->assertRedirect()
            ->assertSessionHas('success', 'Produk dinonaktifkan');

        $this->assertFalse($product->refresh()->is_active);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertSame('Jeans Slim Fit', $catalog['product']->refresh()->name);

        // Produk nonaktif dapat diaktifkan lagi tanpa membuat ulang data.
        $this->actingAs($admin)
            ->patch("/produk/{$product->id}", ['is_active' => true])
            ->assertRedirect()
            ->assertSessionHas('success', 'Produk diaktifkan');

        $this->assertTrue($product->refresh()->is_active);
    }

    public function test_product_validation_and_missing_records(): void
    {
        $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);
        $missingId = '00000000-0000-0000-0000-000000000000';

        $this->actingAs($admin)
            ->post('/produk', $this->productPayload(['code' => '   ']))
            ->assertSessionHasErrors('code');

        $this->actingAs($admin)
            ->post('/produk', $this->productPayload(['unknown' => 'x']))
            ->assertSessionHasErrors('unknown');

        $this->actingAs($admin)
            ->patch("/produk/{$missingId}", ['name' => 'Tidak Ada'])
            ->assertNotFound();
        $this->actingAs($admin)
            ->delete("/produk/{$missingId}")
            ->assertNotFound();
    }

    public function test_customer_options_are_active_only_named_and_searchable(): void
    {
        $this->seedCatalog();
        $operator = $this->makeUser(role: UserRole::Operator);

        $response = $this->actingAs($operator)->getJson('/options/customers');

        $response->assertOk();
        $this->assertSame(2, $response->json('total'));
        $this->assertSame(
            ['Butik Rasa', 'Toko Denim Jaya'],
            array_column($response->json('items'), 'name'),
        );

        foreach ($response->json('items') as $item) {
            $this->assertSame(['id', 'code', 'name'], array_keys($item));
            $this->assertArrayNotHasKey('email', $item);
        }

        $filtered = $this->actingAs($operator)
            ->getJson('/options/customers?search=TOKO');

        $filtered->assertOk();
        $this->assertSame(1, $filtered->json('total'));
        $this->assertSame('CUST-001', $filtered->json('items.0.code'));
    }

    public function test_product_options_are_active_only_named_and_searchable(): void
    {
        $this->seedCatalog();
        $qc = $this->makeUser(role: UserRole::Qc);

        $response = $this->actingAs($qc)->getJson('/options/products');

        $response->assertOk();
        $this->assertSame(2, $response->json('total'));
        $this->assertSame(
            ['Jeans Slim Fit', 'Jeans Straight'],
            array_column($response->json('items'), 'name'),
        );
        $this->assertSame('32', $response->json('items.0.size'));
        $this->assertSame('Indigo', $response->json('items.0.color'));
        $this->assertSame(
            ['id', 'code', 'name', 'size', 'color'],
            array_keys($response->json('items.0')),
        );

        $filtered = $this->actingAs($qc)
            ->getJson('/options/products?search=straight');

        $filtered->assertOk();
        $this->assertSame(1, $filtered->json('total'));
        $this->assertSame('MDL-STRAIGHT-34', $filtered->json('items.0.code'));
    }

    public function test_invalid_active_filter_is_rejected(): void
    {
        $this->seedCatalog();
        $admin = $this->makeUser(role: UserRole::Admin);

        $this->actingAs($admin)
            ->get('/pelanggan?active=tidak-valid')
            ->assertSessionHasErrors('active');

        $this->actingAs($admin)
            ->getJson('/produk?active=tidak-valid')
            ->assertStatus(422)
            ->assertJsonValidationErrors('active');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function customerPayload(array $overrides = []): array
    {
        return [
            'code' => 'cust-100',
            'name' => 'Pelanggan Baru',
            'phone' => '0812-0000-0001',
            'email' => 'pelanggan@example.com',
            'address' => 'Bandung',
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function productPayload(array $overrides = []): array
    {
        return [
            'code' => 'mdl-100',
            'name' => 'Jeans Baru',
            'size' => '32',
            'color' => 'Indigo',
            'description' => 'Model uji',
            ...$overrides,
        ];
    }

    /**
     * @return array<string, Customer|Product>
     */
    private function seedCatalog(): array
    {
        $customer = Customer::create([
            'code' => 'CUST-001',
            'name' => 'Toko Denim Jaya',
            'phone' => '0812-1111-2201',
            'address' => 'Bandung',
        ]);
        $secondCustomer = Customer::create([
            'code' => 'CUST-002',
            'name' => 'Butik Rasa',
            'phone' => '0812-1111-2202',
            'address' => 'Jakarta',
        ]);
        $inactiveCustomer = Customer::create([
            'code' => 'CUST-003',
            'name' => 'Pelanggan Lama',
            'is_active' => false,
        ]);
        $product = Product::create([
            'code' => 'MDL-SLIM-32',
            'name' => 'Jeans Slim Fit',
            'size' => '32',
            'color' => 'Indigo',
        ]);
        $secondProduct = Product::create([
            'code' => 'MDL-STRAIGHT-34',
            'name' => 'Jeans Straight',
            'size' => '34',
            'color' => 'Indigo',
        ]);
        $inactiveProduct = Product::create([
            'code' => 'MDL-ARCHIVE-40',
            'name' => 'Jeans Arsip',
            'size' => '40',
            'color' => 'Black',
            'is_active' => false,
        ]);

        return compact(
            'customer',
            'secondCustomer',
            'inactiveCustomer',
            'product',
            'secondProduct',
            'inactiveProduct',
        );
    }

    private function makeUser(
        string $name = 'Pengguna Uji',
        string $email = 'pengguna@sagara.test',
        UserRole $role = UserRole::Operator,
        bool $active = true,
    ): User {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'is_active' => $active,
            'password' => self::PASSWORD,
        ]);
    }
}
