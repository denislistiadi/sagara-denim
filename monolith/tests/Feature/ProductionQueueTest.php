<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private Customer $customer;

    private Customer $secondCustomer;

    private Product $product;

    private Product $secondProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Produksi',
            'email' => 'admin@sagara.test',
            'role' => UserRole::Admin,
            'is_active' => true,
            'password' => 'KataSandi#2026',
        ]);
        $this->operator = User::factory()->create([
            'name' => 'Raka Pratama',
            'email' => 'operator@sagara.test',
            'role' => UserRole::Operator,
            'is_active' => true,
            'password' => 'KataSandi#2026',
        ]);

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
    }

    public function test_queue_returns_active_stages_and_excludes_terminal(): void
    {
        $this->seedOrder(
            code: 'PRD-2612-001',
            status: OrderStatus::Menunggu,
            priority: Priority::Rendah,
            deadline: '2026-12-10',
            quantity: 10,
            customerId: $this->customer->id,
            picId: $this->operator->id,
        );
        $this->seedOrder(
            code: 'PRD-2612-002',
            status: OrderStatus::Cutting,
            priority: Priority::Tinggi,
            deadline: '2026-12-05',
            quantity: 20,
            customerId: $this->secondCustomer->id,
            picId: $this->operator->id,
            logs: [[OrderStatus::Cutting, 10, 0, 0]],
        );
        $this->seedOrder(
            code: 'PRD-2612-003',
            status: OrderStatus::Cutting,
            priority: Priority::Normal,
            deadline: '2026-12-03',
            quantity: 30,
            productId: $this->secondProduct->id,
        );
        $this->seedOrder(
            code: 'PRD-2612-004',
            status: OrderStatus::Cutting,
            priority: Priority::Tinggi,
            deadline: '2026-12-01',
            quantity: 40,
        );
        $this->seedOrder(
            code: 'PRD-2612-005',
            status: OrderStatus::Jahit,
            priority: Priority::Normal,
            deadline: null,
            quantity: 50,
        );
        $this->seedOrder(
            code: 'PRD-2612-006',
            status: OrderStatus::Finishing,
            quantity: 60,
        );
        $this->seedOrder(
            code: 'PRD-2612-007',
            status: OrderStatus::Qc,
            quantity: 70,
        );
        $finished = $this->seedOrder(
            code: 'PRD-2612-008',
            status: OrderStatus::Selesai,
            quantity: 80,
        );
        $this->seedOrder(
            code: 'PRD-2612-009',
            status: OrderStatus::Dibatalkan,
            quantity: 90,
        );

        $this->actingAs($this->admin)
            ->deleteJson("/perintah-produksi/{$finished->id}")
            ->assertOk();

        $response = $this->actingAs($this->admin)
            ->getJson('/antrean-produksi');

        $response->assertOk();
        $body = $response->json();

        $this->assertSame(
            ['menunggu', 'cutting', 'jahit', 'finishing', 'qc'],
            array_column($body['stages'], 'status'),
        );
        $this->assertSame(7, $body['total_orders']);
        $this->assertSame(280, $body['total_quantity']);

        $byStage = collect($body['stages'])->keyBy('status');

        $this->assertSame(1, $byStage['menunggu']['order_count']);
        $this->assertSame(3, $byStage['cutting']['order_count']);
        $this->assertSame(90, $byStage['cutting']['total_quantity']);
        $this->assertSame(1, $byStage['jahit']['order_count']);
        $this->assertSame(1, $byStage['finishing']['order_count']);
        $this->assertSame(1, $byStage['qc']['order_count']);

        $this->assertSame(
            ['PRD-2612-004', 'PRD-2612-002', 'PRD-2612-003'],
            array_column($byStage['cutting']['orders'], 'code'),
        );

        $cuttingProgress = collect($byStage['cutting']['orders'])
            ->pluck('progress', 'code');

        $this->assertSame(50, $cuttingProgress['PRD-2612-002']);
        $this->assertSame(0, $cuttingProgress['PRD-2612-003']);
    }

    public function test_queue_search_and_priority_filter(): void
    {
        $this->seedOrder(
            code: 'PRD-2612-101',
            status: OrderStatus::Cutting,
            priority: Priority::Tinggi,
            customerId: $this->customer->id,
            quantity: 20,
        );
        $this->seedOrder(
            code: 'PRD-2612-102',
            status: OrderStatus::Cutting,
            priority: Priority::Rendah,
            customerId: $this->secondCustomer->id,
            productId: $this->secondProduct->id,
            quantity: 30,
            notes: 'Pesanan khusus',
        );
        $this->seedOrder(
            code: 'PRD-2612-103',
            status: OrderStatus::Menunggu,
            priority: Priority::Tinggi,
            customerId: $this->customer->id,
            quantity: 40,
        );

        $this->actingAs($this->admin);

        $byCustomer = $this->getJson('/antrean-produksi?search=Toko Denim');
        $byCustomer->assertOk();
        $this->assertSame(2, $byCustomer->json('total_orders'));

        $byModel = $this->getJson('/antrean-produksi?search=Straight');
        $byModel->assertOk();
        $this->assertSame(1, $byModel->json('total_orders'));

        $byNotes = $this->getJson('/antrean-produksi?search=khusus');
        $this->assertSame(1, $byNotes->json('total_orders'));

        $byPriority = $this->getJson('/antrean-produksi?priority=tinggi');
        $byPriority->assertOk();
        $this->assertSame(2, $byPriority->json('total_orders'));

        foreach ($byPriority->json('stages') as $stage) {
            foreach ($stage['orders'] as $order) {
                $this->assertSame('tinggi', $order['priority']);
            }
        }
    }

    public function test_queue_limit_per_stage(): void
    {
        for ($index = 0; $index < 5; $index++) {
            $this->seedOrder(
                code: 'PRD-2612-20'.$index,
                status: OrderStatus::Menunggu,
                deadline: '2026-12-'.(20 + $index),
                quantity: 10 + $index,
            );
        }

        $this->actingAs($this->admin);

        $response = $this->getJson('/antrean-produksi?limit_per_stage=2');
        $response->assertOk();

        $menunggu = collect($response->json('stages'))
            ->firstWhere('status', 'menunggu');

        $this->assertSame(5, $menunggu['order_count']);
        $this->assertCount(2, $menunggu['orders']);

        $this->getJson('/antrean-produksi?limit_per_stage=21')
            ->assertStatus(422);
    }

    public function test_queue_requires_authentication(): void
    {
        $this->getJson('/antrean-produksi')->assertUnauthorized();
    }

    /**
     * @param  array<int, array{0: OrderStatus, 1: int, 2: int, 3: int}>  $logs
     */
    private function seedOrder(
        string $code,
        OrderStatus $status = OrderStatus::Menunggu,
        Priority $priority = Priority::Normal,
        ?string $deadline = null,
        int $quantity = 10,
        ?string $customerId = null,
        ?string $productId = null,
        ?string $picId = null,
        ?string $notes = null,
        array $logs = [],
    ): ProductionOrder {
        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $customerId,
            'pic_id' => $picId,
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

        foreach ($logs as [$stage, $output, $reject, $scrap]) {
            ProductionLog::create([
                'production_order_id' => $order->id,
                'stage' => $stage,
                'log_date' => '2026-12-01',
                'output_qty' => $output,
                'reject_qty' => $reject,
                'scrap_qty' => $scrap,
                'created_by_id' => $this->operator->id,
            ]);
        }

        return $order;
    }
}
