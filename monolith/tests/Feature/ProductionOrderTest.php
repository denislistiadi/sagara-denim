<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $qc;

    private Customer $customer;

    private Customer $secondCustomer;

    private Customer $inactiveCustomer;

    private Product $product;

    private Product $secondProduct;

    private Product $inactiveProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser('Admin Produksi', 'admin@sagara.test', UserRole::Admin);
        $this->operator = $this->makeUser('Raka Pratama', 'operator@sagara.test', UserRole::Operator);
        $this->qc = $this->makeUser('QC Produksi', 'qc@sagara.test', UserRole::Qc);

        $this->customer = Customer::create([
            'code' => 'CUST-DENIM',
            'name' => 'Toko Denim Jaya',
            'is_active' => true,
        ]);
        $this->secondCustomer = Customer::create([
            'code' => 'CUST-KEDUA',
            'name' => 'Denim Store Bandung',
            'is_active' => true,
        ]);
        $this->inactiveCustomer = Customer::create([
            'code' => 'CUST-OFF',
            'name' => 'Toko Nonaktif',
            'is_active' => false,
        ]);

        $this->product = Product::create([
            'code' => 'MDL-SLIM-32',
            'name' => 'Jeans Slim Fit',
            'size' => '32',
            'color' => 'Indigo',
            'is_active' => true,
        ]);
        $this->secondProduct = Product::create([
            'code' => 'MDL-STRAIGHT-34',
            'name' => 'Jeans Straight',
            'size' => '34',
            'color' => 'Blue',
            'is_active' => true,
        ]);
        $this->inactiveProduct = Product::create([
            'code' => 'MDL-OFF',
            'name' => 'Model Nonaktif',
            'is_active' => false,
        ]);
    }

    public function test_create_order_without_customer_and_multiple_items(): void
    {
        $response = $this->actingAs($this->operator)
            ->postJson('/perintah-produksi', $this->createPayload(
                customer_id: null,
                pic_id: $this->operator->id,
                priority: 'tinggi',
                notes: '  Produksi stok internal  ',
                items: [
                    [
                        'product_id' => $this->product->id,
                        'quantity' => 80,
                        'notes' => ' Panel depan ',
                    ],
                    [
                        'product_id' => $this->secondProduct->id,
                        'quantity' => 40,
                    ],
                ],
            ));

        $response->assertCreated();

        $body = $response->json();
        $this->assertStringStartsWith('PRD-', $body['code']);
        $this->assertNull($body['customer']);
        $this->assertSame($this->operator->id, $body['pic']['id']);
        $this->assertSame('menunggu', $body['status']);
        $this->assertSame('tinggi', $body['priority']);
        $this->assertSame(120, $body['total_quantity']);
        $this->assertSame(2, $body['item_count']);
        $this->assertSame('Jeans Slim Fit +1 model', $body['model_summary']);
        $this->assertSame('Produksi stok internal', $body['notes']);
        $this->assertCount(2, $body['items']);
        $this->assertSame('Panel depan', $body['items'][0]['notes']);
        $this->assertCount(1, $body['status_history']);
        $this->assertNull($body['status_history'][0]['from_status']);
        $this->assertSame('menunggu', $body['status_history'][0]['to_status']);
        $this->assertSame($this->operator->id, $body['status_history'][0]['changed_by']['id']);
    }

    public function test_create_order_rejects_invalid_items(): void
    {
        $baseItem = [
            'product_id' => $this->product->id,
            'quantity' => 10,
        ];

        $cases = [
            $this->createPayload(items: []),
            $this->createPayload(items: [[...$baseItem, 'quantity' => 0]]),
            $this->createPayload(items: [[
                ...$baseItem,
                'product_id' => $this->inactiveProduct->id,
            ]]),
            $this->createPayload(items: [$baseItem, $baseItem]),
        ];

        foreach ($cases as $payload) {
            $this->actingAs($this->admin)
                ->postJson('/perintah-produksi', $payload)
                ->assertStatus(422);
        }

        $missingProduct = $this->actingAs($this->admin)
            ->postJson('/perintah-produksi', $this->createPayload(items: [[
                'product_id' => (string) Str::uuid(),
                'quantity' => 5,
            ]]));

        $missingProduct->assertStatus(422);
        $this->assertSame(
            'Salah satu model produk tidak ditemukan atau tidak aktif.',
            $missingProduct->json('detail'),
        );
    }

    public function test_list_orders_supports_pagination_search_and_filters(): void
    {
        $statuses = [
            OrderStatus::Menunggu,
            OrderStatus::Cutting,
            OrderStatus::Jahit,
            OrderStatus::Finishing,
            OrderStatus::Qc,
            OrderStatus::Selesai,
            OrderStatus::Dibatalkan,
            OrderStatus::Menunggu,
        ];

        foreach ($statuses as $index => $status) {
            $number = $index + 1;

            $this->seedOrder(
                code: sprintf('PRD-2611-%03d', $number),
                status: $status,
                priority: $number % 2 === 0 ? Priority::Tinggi : Priority::Normal,
                deadline: sprintf('2026-11-%02d', $number),
                customerId: $number <= 4 ? $this->customer->id : null,
                productId: $number % 2 === 0 ? $this->secondProduct->id : $this->product->id,
                quantity: $number * 10,
                notes: $number === 8 ? 'Pesanan khusus' : null,
            );
        }

        $firstPage = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?page=1&page_size=3');

        $firstPage->assertOk();
        $this->assertSame(8, $firstPage->json('total'));
        $this->assertSame(3, $firstPage->json('total_pages'));
        $this->assertCount(3, $firstPage->json('items'));
        $this->assertSame('2026-11-01', $firstPage->json('items.0.deadline'));

        $thirdPage = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?page=3&page_size=3');
        $this->assertCount(2, $thirdPage->json('items'));

        $byCustomer = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?search=toko denim');
        $this->assertSame(4, $byCustomer->json('total'));

        $byModel = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?search=straight');
        $this->assertSame(4, $byModel->json('total'));

        $byCode = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?search=PRD-2611-005');
        $this->assertSame(1, $byCode->json('total'));
        $this->assertSame('PRD-2611-005', $byCode->json('items.0.code'));

        $byNotes = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?search=khusus');
        $this->assertSame(1, $byNotes->json('total'));

        $byStatus = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?status=cutting');
        $this->assertSame(1, $byStatus->json('total'));
        $this->assertSame('cutting', $byStatus->json('items.0.status'));

        $byPriority = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?priority=normal');
        $this->assertSame(4, $byPriority->json('total'));

        $byCustomerId = $this->actingAs($this->qc)
            ->getJson('/perintah-produksi?customer_id='.$this->customer->id);
        $this->assertSame(4, $byCustomerId->json('total'));
    }

    public function test_detail_includes_items_timeline_and_logs(): void
    {
        $created = $this->actingAs($this->operator)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertCreated();

        $orderId = $created->json('id');

        ProductionLog::create([
            'production_order_id' => $orderId,
            'stage' => OrderStatus::Cutting,
            'log_date' => '2026-11-01',
            'output_qty' => 30,
            'reject_qty' => 1,
            'notes' => 'Cutting pagi.',
            'created_by_id' => $this->operator->id,
        ]);

        OrderStatusHistory::create([
            'production_order_id' => $orderId,
            'from_status' => OrderStatus::Menunggu,
            'to_status' => OrderStatus::Cutting,
            'changed_by_id' => $this->operator->id,
            'notes' => 'Mulai cutting.',
        ]);

        $detail = $this->actingAs($this->operator)
            ->getJson("/perintah-produksi/{$orderId}");

        $detail->assertOk();
        $this->assertSame($orderId, $detail->json('id'));
        $this->assertSame($this->operator->id, $detail->json('created_by.id'));
        $this->assertCount(1, $detail->json('items'));
        $this->assertSame('MDL-SLIM-32', $detail->json('items.0.product.code'));
        $this->assertSame(80, $detail->json('items.0.quantity'));
        $this->assertSame(
            ['menunggu', 'cutting'],
            array_column($detail->json('status_history'), 'to_status'),
        );
        $this->assertSame('cutting', $detail->json('production_logs.0.stage'));
        $this->assertSame(30, $detail->json('production_logs.0.output_qty'));
        $this->assertSame('Raka Pratama', $detail->json('production_logs.0.created_by.name'));
    }

    public function test_update_header_and_replace_items(): void
    {
        $created = $this->actingAs($this->operator)
            ->postJson('/perintah-produksi', $this->createPayload(priority: 'tinggi'))
            ->assertCreated();

        $orderId = $created->json('id');

        $updated = $this->actingAs($this->operator)
            ->patchJson("/perintah-produksi/{$orderId}", [
                'priority' => 'rendah',
                'deadline' => '2026-11-15',
                'notes' => '  Revisi pelanggan  ',
                'items' => [
                    [
                        'product_id' => $this->secondProduct->id,
                        'quantity' => 25,
                        'notes' => 'Ganti model',
                    ],
                ],
            ]);

        $updated->assertOk();
        $this->assertSame('rendah', $updated->json('priority'));
        $this->assertSame('2026-11-15', $updated->json('deadline'));
        $this->assertSame('Revisi pelanggan', $updated->json('notes'));
        $this->assertSame(25, $updated->json('total_quantity'));
        $this->assertSame(1, $updated->json('item_count'));
        $this->assertSame('MDL-STRAIGHT-34', $updated->json('items.0.product.code'));
        $this->assertSame(25, $updated->json('items.0.quantity'));

        $cleared = $this->actingAs($this->operator)
            ->patchJson("/perintah-produksi/{$orderId}", [
                'customer_id' => null,
                'pic_id' => null,
            ]);

        $cleared->assertOk();
        $this->assertNull($cleared->json('customer'));
        $this->assertNull($cleared->json('pic'));

        $this->actingAs($this->operator)
            ->patchJson("/perintah-produksi/{$orderId}", [])
            ->assertStatus(422);
    }

    public function test_archive_hides_order_but_keeps_record(): void
    {
        $created = $this->actingAs($this->admin)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertCreated();

        $orderId = $created->json('id');
        $code = $created->json('code');

        $this->actingAs($this->admin)
            ->patchJson("/perintah-produksi/{$orderId}/status", [
                'expected_status' => 'menunggu',
                'to_status' => 'dibatalkan',
                'notes' => 'Pengujian arsip.',
            ])
            ->assertOk();

        $archived = $this->actingAs($this->admin)
            ->deleteJson("/perintah-produksi/{$orderId}");

        $archived->assertOk();
        $this->assertSame(
            'Perintah produksi berhasil diarsipkan.',
            $archived->json('message'),
        );

        $this->actingAs($this->admin)
            ->getJson('/perintah-produksi')
            ->assertJsonPath('total', 0);

        $detail = $this->actingAs($this->admin)
            ->getJson("/perintah-produksi/{$orderId}");
        $detail->assertNotFound();
        $this->assertSame(
            'Perintah produksi tidak ditemukan.',
            $detail->json('detail'),
        );

        $this->actingAs($this->admin)
            ->deleteJson("/perintah-produksi/{$orderId}")
            ->assertNotFound();

        $this->assertSoftDeleted('production_orders', ['id' => $orderId]);

        $replacement = $this->actingAs($this->admin)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertCreated();

        $this->assertNotSame($code, $replacement->json('code'));
    }

    public function test_codes_are_sequential(): void
    {
        $first = $this->actingAs($this->admin)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertCreated();

        $second = $this->actingAs($this->admin)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertCreated();

        $firstCode = $first->json('code');
        $secondCode = $second->json('code');

        $firstParts = explode('-', $firstCode);
        $secondParts = explode('-', $secondCode);

        $this->assertSame(
            implode('-', array_slice($firstParts, 0, 2)),
            implode('-', array_slice($secondParts, 0, 2)),
        );
        $this->assertSame(
            (int) end($firstParts) + 1,
            (int) end($secondParts),
        );
    }

    public function test_role_matrix_for_writes(): void
    {
        $this->actingAs($this->qc)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertForbidden();

        $created = $this->actingAs($this->operator)
            ->postJson('/perintah-produksi', $this->createPayload())
            ->assertCreated();

        $orderId = $created->json('id');

        $this->actingAs($this->operator)
            ->deleteJson("/perintah-produksi/{$orderId}")
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->patchJson("/perintah-produksi/{$orderId}", ['priority' => 'tinggi'])
            ->assertOk();

        $this->actingAs($this->qc)
            ->patchJson("/perintah-produksi/{$orderId}", ['priority' => 'rendah'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->patchJson("/perintah-produksi/{$orderId}/status", [
                'expected_status' => 'menunggu',
                'to_status' => 'dibatalkan',
                'notes' => 'Pengujian role.',
            ])
            ->assertOk();

        $this->actingAs($this->admin)
            ->deleteJson("/perintah-produksi/{$orderId}")
            ->assertOk();
    }

    public function test_authentication_is_required(): void
    {
        $this->getJson('/perintah-produksi')->assertUnauthorized();

        $this->postJson('/perintah-produksi', $this->createPayload())
            ->assertUnauthorized();
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $items
     * @return array<string, mixed>
     */
    private function createPayload(
        mixed $customer_id = 'default',
        mixed $pic_id = null,
        string $priority = 'normal',
        ?string $deadline = '2026-11-12',
        ?string $notes = null,
        ?array $items = null,
    ): array {
        return [
            'customer_id' => $customer_id === 'default'
                ? $this->customer->id
                : $customer_id,
            'pic_id' => $pic_id,
            'priority' => $priority,
            'deadline' => $deadline,
            'notes' => $notes,
            'items' => $items ?? [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 80,
                    'notes' => null,
                ],
            ],
        ];
    }

    private function seedOrder(
        string $code,
        OrderStatus $status = OrderStatus::Menunggu,
        Priority $priority = Priority::Normal,
        ?string $deadline = null,
        ?string $customerId = null,
        ?string $productId = null,
        int $quantity = 10,
        ?string $notes = null,
    ): ProductionOrder {
        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $customerId,
            'status' => $status,
            'priority' => $priority,
            'deadline' => $deadline,
            'total_quantity' => $quantity,
            'notes' => $notes,
        ]);

        ProductionOrderItem::create([
            'production_order_id' => $order->id,
            'product_id' => $productId ?? $this->product->id,
            'quantity' => $quantity,
        ]);

        return $order;
    }

    private function makeUser(string $name, string $email, UserRole $role): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'is_active' => true,
            'password' => 'KataSandi#2026',
        ]);
    }
}
