<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaterialTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'KataSandi#2026';

    public function test_list_default_shows_active_materials_and_global_summary(): void
    {
        $materials = $this->seedMaterials();
        $user = $this->makeUser(role: UserRole::Operator);

        $this->actingAs($user)
            ->get('/bahan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Index')
                ->where('materials.total', 4)
                ->where('materials.page', 1)
                ->where('materials.page_size', 10)
                ->where('materials.total_pages', 1)
                ->where('materials.summary', [
                    'total_active' => 4,
                    'out_of_stock' => 1,
                    'below_minimum' => 2,
                    'categories' => ['Aksesoris', 'Benang', 'Kain'],
                ])
                ->has('materials.items', 4)
                ->where('materials.items.0.sku', 'MAT-AMAN')
                ->where('materials.items.0.status', 'aman')
                ->where('materials.items.1.sku', 'MAT-HABIS')
                ->where('materials.items.1.status', 'habis')
                ->where('materials.items.2.sku', 'MAT-KRITIS')
                ->where('materials.items.2.status', 'kritis')
                ->where('materials.items.2.stock_qty', '4.00')
                ->where('materials.items.2.minimum_stock', '10.00')
                ->where('materials.items.3.sku', 'MAT-MENIPIS')
                ->where('materials.items.3.status', 'menipis')
                ->where('filters.active', 'aktif'));

        $this->assertFalse($materials['nonaktif']->is_active);
    }

    public function test_active_filter_can_show_inactive_or_all(): void
    {
        $materials = $this->seedMaterials();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/bahan?active=nonaktif')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 1)
                ->where('materials.items.0.sku', 'MAT-NONAKTIF')
                ->where('materials.summary.total_active', 4)
                ->where('filters.active', 'nonaktif'));

        $this->actingAs($user)
            ->get('/bahan?active=semua')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 5)
                ->has('materials.items', 5));

        $this->assertSame('MAT-NONAKTIF', $materials['nonaktif']->sku);
    }

    public function test_search_category_and_status_filters(): void
    {
        $this->seedMaterials();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/bahan?search=MAT-KRITIS')
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 1)
                ->where('materials.items.0.sku', 'MAT-KRITIS'));

        $this->actingAs($user)
            ->get('/bahan?search=bahan+habis')
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 1)
                ->where('materials.items.0.sku', 'MAT-HABIS'));

        $this->actingAs($user)
            ->get('/bahan?search=Benang')
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 1)
                ->where('materials.items.0.sku', 'MAT-KRITIS'));

        $this->actingAs($user)
            ->get('/bahan?category=Kain')
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 3)
                ->where('filters.category', 'Kain'));

        foreach ([
            'habis' => 'MAT-HABIS',
            'kritis' => 'MAT-KRITIS',
            'menipis' => 'MAT-MENIPIS',
            'aman' => 'MAT-AMAN',
        ] as $status => $expectedSku) {
            $this->actingAs($user)
                ->get("/bahan?stock_status={$status}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('materials.total', 1)
                    ->where('materials.items.0.sku', $expectedSku)
                    ->where('filters.stock_status', $status));
        }

        $this->actingAs($user)
            ->get('/bahan?low_stock=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 3)
                ->where('materials.summary.total_active', 4)
                ->where('filters.low_stock', true));
    }

    public function test_pagination_uses_server_side_order(): void
    {
        $this->seedMaterials();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/bahan?page=2&page_size=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 4)
                ->where('materials.total_pages', 2)
                ->where('materials.page', 2)
                ->has('materials.items', 2)
                ->where('materials.items.0.sku', 'MAT-KRITIS')
                ->where('materials.items.1.sku', 'MAT-MENIPIS'));
    }

    public function test_detail_status_minimum_zero_and_not_found(): void
    {
        $user = $this->makeUser();
        $empty = $this->seedMaterial(
            sku: 'MAT-MIN-NOL-HABIS',
            stockQty: '0',
            minimumStock: '0',
        );
        $enough = $this->seedMaterial(
            sku: 'MAT-MIN-NOL-AMAN',
            stockQty: '5',
            minimumStock: '0',
        );

        $this->actingAs($user)
            ->get("/bahan/{$empty->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Materials/Show')
                ->where('material.status', 'habis')
                ->where('material.movement_count', 0));

        $this->actingAs($user)
            ->get("/bahan/{$enough->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('material.status', 'aman'));

        $this->actingAs($user)
            ->get('/bahan/'.Str::uuid())
            ->assertNotFound();
    }

    public function test_movement_history_order_filter_pagination_and_nulls(): void
    {
        $user = $this->makeUser();
        $material = $this->seedMaterial(
            sku: 'MAT-RIWAYAT',
            stockQty: '20',
        );

        StockMovement::create([
            'material_id' => $material->id,
            'movement_type' => 'masuk',
            'quantity' => '10.00',
            'stock_before' => null,
            'stock_after' => null,
            'note' => 'Mutasi lama',
            'created_at' => Carbon::now()->subDay(),
        ]);
        StockMovement::create([
            'material_id' => $material->id,
            'movement_type' => 'keluar',
            'quantity' => '5.00',
            'stock_before' => '20.00',
            'stock_after' => '15.00',
            'note' => 'Mutasi baru',
            'created_at' => Carbon::now(),
        ]);

        $this->actingAs($user)
            ->get("/bahan/{$material->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('movements.total', 2)
                ->where('movements.total_pages', 1)
                ->where('movements.items.0.movement_type', 'keluar')
                ->where('movements.items.0.stock_before', '20.00')
                ->where('movements.items.0.stock_after', '15.00')
                ->where('movements.items.1.movement_type', 'masuk')
                ->where('movements.items.1.stock_before', null)
                ->where('movements.items.1.stock_after', null));

        $this->actingAs($user)
            ->get("/bahan/{$material->id}?movement_type=masuk")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('movements.total', 1)
                ->where('movements.items.0.note', 'Mutasi lama')
                ->where('filters.movement_type', 'masuk'));

        $this->actingAs($user)
            ->get("/bahan/{$material->id}?page=2&page_size=1")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('movements.total_pages', 2)
                ->where('movements.items.0.note', 'Mutasi lama'));

        $this->actingAs($user)
            ->get('/bahan/'.Str::uuid())
            ->assertNotFound();
    }

    public function test_admin_create_without_initial_stock(): void
    {
        $admin = $this->makeUser(
            name: 'Admin Produksi',
            email: 'admin@sagara.test',
            role: UserRole::Admin,
        );

        $response = $this->actingAs($admin)->postJson('/bahan', $this->materialPayload(
            sku: ' mat-baru ',
            name: ' Bahan Baru ',
        ));

        $response->assertCreated();
        $data = $response->json();
        $this->assertSame('MAT-BARU', $data['sku']);
        $this->assertSame('Bahan Baru', $data['name']);
        $this->assertSame('0.00', $data['stock_qty']);
        $this->assertSame(0, $data['movement_count']);

        $this->actingAs($admin)
            ->get("/bahan/{$data['id']}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('movements.total', 0));
    }

    public function test_admin_create_with_initial_stock_records_movement(): void
    {
        $admin = $this->makeUser(
            name: 'Admin Produksi',
            email: 'admin@sagara.test',
            role: UserRole::Admin,
        );

        $response = $this->actingAs($admin)->postJson('/bahan', $this->materialPayload(
            sku: 'MAT-AWAL',
            initial_stock: '20.00',
            minimum_stock: '8.00',
        ));

        $response->assertCreated();
        $data = $response->json();
        $this->assertSame('20.00', $data['stock_qty']);
        $this->assertSame(1, $data['movement_count']);

        $this->actingAs($admin)
            ->get("/bahan/{$data['id']}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('movements.items.0.movement_type', 'masuk')
                ->where('movements.items.0.quantity', '20.00')
                ->where('movements.items.0.stock_before', '0.00')
                ->where('movements.items.0.stock_after', '20.00')
                ->where('movements.items.0.note', 'Stok awal')
                ->where('movements.items.0.created_by.name', 'Admin Produksi'));
    }

    public function test_create_rejects_duplicate_sku_and_stock_qty(): void
    {
        $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);

        $duplicate = $this->actingAs($admin)->postJson(
            '/bahan',
            $this->materialPayload(sku: 'mat-habis'),
        );
        $duplicate->assertStatus(409);
        $this->assertSame('SKU bahan sudah digunakan.', $duplicate->json('detail'));

        $forbiddenField = $this->actingAs($admin)->postJson(
            '/bahan',
            $this->materialPayload(sku: 'MAT-STOK-LANGSUNG', stock_qty: '5'),
        );
        $forbiddenField->assertStatus(422);
    }

    public function test_create_forbidden_for_operator_and_qc(): void
    {
        foreach ([UserRole::Operator, UserRole::Qc] as $role) {
            $user = $this->makeUser(
                email: "{$role->value}@sagara.test",
                role: $role,
            );

            $this->actingAs($user)
                ->postJson('/bahan', $this->materialPayload())
                ->assertForbidden();
        }
    }

    public function test_admin_update_master_without_changing_stock(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);

        $response = $this->actingAs($admin)->patchJson(
            "/bahan/{$materials['habis']->id}",
            [
                'name' => ' Bahan Habis Baru ',
                'category' => 'Benang',
                'minimum_stock' => '12.50',
                'is_active' => false,
            ],
        );

        $response->assertOk();
        $data = $response->json();
        $this->assertSame('Bahan Habis Baru', $data['name']);
        $this->assertSame('Benang', $data['category']);
        $this->assertSame('12.50', $data['minimum_stock']);
        $this->assertSame('0.00', $data['stock_qty']);
        $this->assertFalse($data['is_active']);
    }

    public function test_update_sku_and_unit_before_movement(): void
    {
        $material = $this->seedMaterial(sku: 'MAT-UBAH', stockQty: '5');
        $admin = $this->makeUser(role: UserRole::Admin);

        $response = $this->actingAs($admin)->patchJson(
            "/bahan/{$material->id}",
            ['sku' => ' mat-ubah-baru ', 'unit' => 'roll'],
        );

        $response->assertOk();
        $this->assertSame('MAT-UBAH-BARU', $response->json('sku'));
        $this->assertSame('roll', $response->json('unit'));
    }

    public function test_sku_and_unit_locked_after_movement(): void
    {
        $admin = $this->makeUser(role: UserRole::Admin);
        $created = $this->actingAs($admin)->postJson('/bahan', $this->materialPayload(
            sku: 'MAT-TERKUNCI',
            initial_stock: '10',
        ));

        $created->assertCreated();
        $materialId = $created->json('id');

        $skuResponse = $this->actingAs($admin)->patchJson(
            "/bahan/{$materialId}",
            ['sku' => 'MAT-TERKUNCI-BARU'],
        );
        $skuResponse->assertStatus(409);
        $this->assertSame(
            'SKU dan satuan tidak dapat diubah setelah ada mutasi stok.',
            $skuResponse->json('detail'),
        );

        $this->actingAs($admin)
            ->patchJson("/bahan/{$materialId}", ['unit' => 'pcs'])
            ->assertStatus(409);

        $this->actingAs($admin)
            ->patchJson("/bahan/{$materialId}", ['name' => 'Nama Tetap Boleh'])
            ->assertOk();
    }

    public function test_update_rejects_stock_qty_empty_payload_and_null(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);
        $materialId = $materials['aman']->id;

        $this->actingAs($admin)
            ->patchJson("/bahan/{$materialId}", ['stock_qty' => '99.00'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->patchJson("/bahan/{$materialId}", [])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->patchJson("/bahan/{$materialId}", ['minimum_stock' => null])
            ->assertStatus(422);
    }

    public function test_update_forbidden_for_operator_and_qc(): void
    {
        $materials = $this->seedMaterials();

        foreach ([UserRole::Operator, UserRole::Qc] as $role) {
            $user = $this->makeUser(
                email: "{$role->value}@sagara.test",
                role: $role,
            );

            $this->actingAs($user)
                ->patchJson(
                    "/bahan/{$materials['aman']->id}",
                    ['name' => 'Tidak Boleh'],
                )
                ->assertForbidden();
        }
    }

    public function test_admin_deactivate_and_reactivate_material(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);
        $materialId = $materials['aman']->id;

        $deactivate = $this->actingAs($admin)->patchJson(
            "/bahan/{$materialId}",
            ['is_active' => false],
        );
        $deactivate->assertOk();
        $this->assertFalse($deactivate->json('is_active'));
        $this->assertSame('20.00', $deactivate->json('stock_qty'));

        $this->actingAs($admin)
            ->get('/bahan')
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 3)
                ->where('filters.active', 'aktif'));

        $this->actingAs($admin)
            ->get('/bahan?active=nonaktif')
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials.total', 2));

        $reactivate = $this->actingAs($admin)->patchJson(
            "/bahan/{$materialId}",
            ['is_active' => true],
        );
        $reactivate->assertOk();
        $this->assertTrue($reactivate->json('is_active'));
    }

    public function test_operator_cannot_deactivate_material(): void
    {
        $materials = $this->seedMaterials();
        $operator = $this->makeUser(role: UserRole::Operator);

        $this->actingAs($operator)
            ->patchJson(
                "/bahan/{$materials['aman']->id}",
                ['is_active' => false],
            )
            ->assertForbidden();
    }

    public function test_stock_in_for_admin_and_operator(): void
    {
        $materials = $this->seedMaterials();
        $material = $materials['aman'];
        $admin = $this->makeUser(
            email: 'admin@sagara.test',
            role: UserRole::Admin,
        );
        $operator = $this->makeUser(
            email: 'operator@sagara.test',
            role: UserRole::Operator,
        );

        $adminResponse = $this->actingAs($admin)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('masuk', quantity: '5.00', note: 'Terima supplier'),
        );
        $adminResponse->assertCreated();
        $this->assertSame('20.00', $adminResponse->json('stock_before'));
        $this->assertSame('25.00', $adminResponse->json('stock_after'));

        $operatorResponse = $this->actingAs($operator)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('masuk', quantity: '2.50'),
        );
        $operatorResponse->assertCreated();
        $this->assertSame('25.00', $operatorResponse->json('stock_before'));
        $this->assertSame('27.50', $operatorResponse->json('stock_after'));

        $this->actingAs($admin)
            ->get("/bahan/{$material->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('material.stock_qty', '27.50')
                ->where('material.movement_count', 2));
    }

    public function test_qc_cannot_record_stock(): void
    {
        $materials = $this->seedMaterials();
        $qc = $this->makeUser(role: UserRole::Qc);

        $this->actingAs($qc)
            ->postJson(
                "/bahan/{$materials['aman']->id}/movements",
                $this->movementPayload('masuk'),
            )
            ->assertForbidden();
    }

    public function test_stock_out_valid_and_insufficient(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);
        $material = $materials['aman'];

        $success = $this->actingAs($admin)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('keluar', quantity: '5.00'),
        );
        $success->assertCreated();
        $this->assertSame('20.00', $success->json('stock_before'));
        $this->assertSame('15.00', $success->json('stock_after'));

        $insufficient = $this->actingAs($admin)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('keluar', quantity: '100.00'),
        );
        $insufficient->assertStatus(422);
        $this->assertSame(
            'Stok tidak cukup. Sisa stok 15 meter.',
            $insufficient->json('detail'),
        );

        $this->actingAs($admin)
            ->get("/bahan/{$material->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('material.stock_qty', '15.00'));
    }

    public function test_adjustment_admin_only_and_no_change_rejected(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);
        $material = $materials['aman'];

        $higher = $this->actingAs($admin)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('penyesuaian', target_stock: '30', note: 'Stock opname'),
        );
        $higher->assertCreated();
        $this->assertSame('10.00', $higher->json('quantity'));
        $this->assertSame('20.00', $higher->json('stock_before'));
        $this->assertSame('30.00', $higher->json('stock_after'));

        $lower = $this->actingAs($admin)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('penyesuaian', target_stock: '12', note: 'Koreksi'),
        );
        $lower->assertCreated();
        $this->assertSame('18.00', $lower->json('quantity'));
        $this->assertSame('12.00', $lower->json('stock_after'));

        $unchanged = $this->actingAs($admin)->postJson(
            "/bahan/{$material->id}/movements",
            $this->movementPayload('penyesuaian', target_stock: '12', note: 'Koreksi'),
        );
        $unchanged->assertStatus(422);
        $this->assertSame('Stok tidak berubah.', $unchanged->json('detail'));

        $this->actingAs($admin)
            ->get("/bahan/{$material->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('material.stock_qty', '12.00'));
    }

    public function test_adjustment_forbidden_for_operator_and_qc(): void
    {
        $materials = $this->seedMaterials();

        foreach ([UserRole::Operator, UserRole::Qc] as $role) {
            $user = $this->makeUser(
                email: "{$role->value}@sagara.test",
                role: $role,
            );

            $this->actingAs($user)
                ->postJson(
                    "/bahan/{$materials['aman']->id}/movements",
                    $this->movementPayload('penyesuaian'),
                )
                ->assertForbidden();
        }
    }

    public function test_movement_on_inactive_material_rejected(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);

        $response = $this->actingAs($admin)->postJson(
            "/bahan/{$materials['nonaktif']->id}/movements",
            $this->movementPayload('masuk'),
        );

        $response->assertStatus(409);
        $this->assertSame(
            'Bahan nonaktif tidak dapat menerima mutasi stok.',
            $response->json('detail'),
        );
    }

    public function test_invalid_movement_payloads(): void
    {
        $materials = $this->seedMaterials();
        $admin = $this->makeUser(role: UserRole::Admin);
        $material = $materials['aman'];

        $invalidPayloads = [
            $this->movementPayload('masuk', quantity: '0'),
            $this->movementPayload('masuk', quantity: '-1'),
            $this->movementPayload('masuk', quantity: '1.234'),
            ['movement_type' => 'masuk'],
            [
                'movement_type' => 'masuk',
                'quantity' => '5',
                'target_stock' => '8',
            ],
            $this->movementPayload('penyesuaian', target_stock: '-1'),
            ['movement_type' => 'penyesuaian', 'target_stock' => '8'],
            [
                'movement_type' => 'penyesuaian',
                'target_stock' => '8',
                'note' => 'ab',
            ],
        ];

        foreach ($invalidPayloads as $payload) {
            $this->actingAs($admin)
                ->postJson("/bahan/{$material->id}/movements", $payload)
                ->assertStatus(422);
        }
    }

    public function test_stock_out_can_link_production_order(): void
    {
        $materials = $this->seedMaterials();
        $order = $this->seedOrder('PRD-UJI-001');
        $operator = $this->makeUser(role: UserRole::Operator);

        $response = $this->actingAs($operator)->postJson(
            "/bahan/{$materials['aman']->id}/movements",
            $this->movementPayload(
                'keluar',
                quantity: '5.00',
                production_order_id: $order->id,
            ),
        );

        $response->assertCreated();
        $this->assertSame(
            ['id' => $order->id, 'code' => 'PRD-UJI-001'],
            $response->json('production_order'),
        );

        $this->actingAs($operator)
            ->get("/bahan/{$materials['aman']->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('movements.items.0.production_order.code', 'PRD-UJI-001'));
    }

    public function test_production_order_link_only_for_stock_out(): void
    {
        $materials = $this->seedMaterials();
        $order = $this->seedOrder('PRD-UJI-002');
        $admin = $this->makeUser(role: UserRole::Admin);
        $materialId = $materials['aman']->id;

        foreach ([
            $this->movementPayload('masuk', production_order_id: $order->id),
            $this->movementPayload('penyesuaian', production_order_id: $order->id),
        ] as $payload) {
            $this->actingAs($admin)
                ->postJson("/bahan/{$materialId}/movements", $payload)
                ->assertStatus(422);
        }

        $missingOrder = $this->actingAs($admin)->postJson(
            "/bahan/{$materialId}/movements",
            $this->movementPayload('keluar', production_order_id: Str::uuid()),
        );
        $missingOrder->assertStatus(422);
        $this->assertSame(
            'Perintah produksi tidak ditemukan atau sudah diarsipkan.',
            $missingOrder->json('detail'),
        );

        $order->delete();

        $this->actingAs($admin)
            ->postJson(
                "/bahan/{$materialId}/movements",
                $this->movementPayload('keluar', production_order_id: $order->id),
            )
            ->assertStatus(422);
    }

    public function test_read_endpoints_available_to_all_roles(): void
    {
        $materials = $this->seedMaterials();
        $materialId = $materials['kritis']->id;

        foreach ([UserRole::Admin, UserRole::Operator, UserRole::Qc] as $role) {
            $user = $this->makeUser(
                email: "{$role->value}@sagara.test",
                role: $role,
            );

            $this->actingAs($user)
                ->get('/bahan')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Materials/Index'));

            $this->actingAs($user)
                ->get("/bahan/{$materialId}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Materials/Show'));

            $this->actingAs($user)
                ->get("/bahan/{$materialId}?movement_type=masuk")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('filters.movement_type', 'masuk'));

            $this->actingAs($user)
                ->get('/bahan?active=nonaktif')
                ->assertOk();
        }
    }

    public function test_production_order_options_endpoint(): void
    {
        $users = [
            UserRole::Admin->value => $this->makeUser(
                email: 'admin@sagara.test',
                role: UserRole::Admin,
            ),
            UserRole::Operator->value => $this->makeUser(
                email: 'operator@sagara.test',
                role: UserRole::Operator,
            ),
            UserRole::Qc->value => $this->makeUser(
                email: 'qc@sagara.test',
                role: UserRole::Qc,
            ),
        ];

        $order = $this->seedOrder('PRD-OPSI-001', deadline: '2026-12-20');
        $this->seedOrder('PRD-OPSI-002', deadline: null);
        $archived = $this->seedOrder('PRD-OPSI-003');
        $archived->delete();

        foreach ($users as $user) {
            $this->actingAs($user)
                ->getJson('/options/production-orders')
                ->assertOk()
                ->assertJsonCount(2, 'items')
                ->assertJsonPath('items.0.code', 'PRD-OPSI-001')
                ->assertJsonPath('items.0.customer.name', 'Toko Denim Jaya')
                ->assertJsonPath('items.0.status', 'menunggu')
                ->assertJsonPath('items.0.model_summary', 'Jeans Slim Fit')
                ->assertJsonPath('items.1.code', 'PRD-OPSI-002');
        }

        $this->actingAs($users[UserRole::Qc->value])
            ->getJson('/options/production-orders?search=PRD-OPSI-002')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.code', 'PRD-OPSI-002');

        $this->assertSame($order->code, 'PRD-OPSI-001');
    }

    public function test_invalid_list_and_history_filters_are_rejected(): void
    {
        $materials = $this->seedMaterials();
        $user = $this->makeUser();

        foreach ([
            '/bahan?active=invalid',
            '/bahan?stock_status=invalid',
            '/bahan?low_stock=bukan',
            '/bahan?page=0',
            '/bahan?page_size=51',
        ] as $url) {
            $this->actingAs($user)
                ->getJson($url)
                ->assertStatus(422);
        }

        $this->actingAs($user)
            ->getJson("/bahan/{$materials['aman']->id}?movement_type=invalid")
            ->assertStatus(422);

        $this->actingAs($user)
            ->getJson("/bahan/{$materials['aman']->id}?page_size=51")
            ->assertStatus(422);

        $this->actingAs($user)
            ->getJson('/bahan?page_size=50')
            ->assertOk();
    }

    /**
     * @return array<string, Material>
     */
    private function seedMaterials(): array
    {
        return [
            'habis' => $this->seedMaterial(
                sku: 'MAT-HABIS',
                name: 'Bahan Habis',
                category: 'Kain',
                stockQty: '0',
                minimumStock: '10',
            ),
            'kritis' => $this->seedMaterial(
                sku: 'MAT-KRITIS',
                name: 'Bahan Kritis',
                category: 'Benang',
                stockQty: '4',
                minimumStock: '10',
            ),
            'menipis' => $this->seedMaterial(
                sku: 'MAT-MENIPIS',
                name: 'Bahan Menipis',
                category: 'Kain',
                stockQty: '8',
                minimumStock: '10',
            ),
            'aman' => $this->seedMaterial(
                sku: 'MAT-AMAN',
                name: 'Bahan Aman',
                category: 'Kain',
                stockQty: '20',
                minimumStock: '10',
            ),
            'nonaktif' => $this->seedMaterial(
                sku: 'MAT-NONAKTIF',
                name: 'Bahan Nonaktif',
                category: 'Aksesoris',
                stockQty: '5',
                minimumStock: '10',
                active: false,
            ),
        ];
    }

    private function seedMaterial(
        string $sku,
        ?string $name = null,
        string $category = 'Kain',
        string $unit = 'meter',
        string $stockQty = '0',
        string $minimumStock = '10',
        bool $active = true,
    ): Material {
        return Material::create([
            'sku' => $sku,
            'name' => $name ?? "Bahan {$sku}",
            'category' => $category,
            'unit' => $unit,
            'stock_qty' => $stockQty,
            'minimum_stock' => $minimumStock,
            'is_active' => $active,
        ]);
    }

    private function seedOrder(
        string $code,
        ?string $deadline = null,
    ): ProductionOrder {
        $customer = Customer::create([
            'code' => 'CUST-'.Str::upper(Str::random(6)),
            'name' => 'Toko Denim Jaya',
        ]);
        $product = Product::firstOrCreate(
            ['code' => 'MDL-UJI-MUTASI'],
            [
                'name' => 'Jeans Slim Fit',
                'size' => '32',
                'color' => 'Indigo',
            ],
        );

        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $customer->id,
            'status' => OrderStatus::Menunggu,
            'priority' => Priority::Normal,
            'deadline' => $deadline,
            'total_quantity' => 10,
        ]);

        ProductionOrderItem::create([
            'production_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        return $order;
    }

    /**
     * @return array<string, mixed>
     */
    private function materialPayload(
        string $sku = 'MAT-UJI-01',
        string $name = 'Bahan Uji',
        ?string $stock_qty = null,
        string $initial_stock = '0.00',
        string $minimum_stock = '10.00',
    ): array {
        $payload = [
            'sku' => $sku,
            'name' => $name,
            'category' => 'Kain',
            'unit' => 'meter',
            'minimum_stock' => $minimum_stock,
            'initial_stock' => $initial_stock,
        ];

        if ($stock_qty !== null) {
            $payload['stock_qty'] = $stock_qty;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function movementPayload(
        string $movementType = 'masuk',
        ?string $quantity = null,
        ?string $target_stock = null,
        ?string $note = null,
        ?string $production_order_id = null,
    ): array {
        $payload = ['movement_type' => $movementType];

        if ($movementType === 'penyesuaian') {
            $payload['target_stock'] = $target_stock ?? '10.00';
            $payload['note'] = $note ?? 'Hasil stock opname';
        } else {
            $payload['quantity'] = $quantity ?? '5.00';
        }

        if ($note !== null && $movementType !== 'penyesuaian') {
            $payload['note'] = $note;
        }

        if ($production_order_id !== null) {
            $payload['production_order_id'] = $production_order_id;
        }

        return $payload;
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
