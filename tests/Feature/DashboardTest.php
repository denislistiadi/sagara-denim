<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $qc;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Produksi',
            'role' => UserRole::Admin,
        ]);
        $this->operator = User::factory()->create([
            'name' => 'Raka Pratama',
            'role' => UserRole::Operator,
        ]);
        $this->qc = User::factory()->create([
            'name' => 'Sari QC',
            'role' => UserRole::Qc,
        ]);

        $this->customer = Customer::create([
            'code' => 'CUST-DENIM',
            'name' => 'Toko Denim Jaya',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'code' => 'MDL-SLIM-32',
            'name' => 'Jeans Slim Fit',
            'size' => '32',
            'color' => 'Indigo',
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_dashboard_requires_auth(): void
    {
        $this->getJson('/')->assertUnauthorized();
    }

    public function test_dashboard_all_roles_can_read(): void
    {
        foreach ([$this->admin, $this->operator, $this->qc] as $user) {
            $response = $this->actingAs($user)->get('/');

            $response->assertOk();
            $response->assertInertia(
                fn (Assert $page) => $page
                    ->component('Dashboard/Index')
                    ->has('dashboard'),
            );
        }
    }

    public function test_root_template_uses_indonesian_document_and_brand_title(): void
    {
        $response = $this->actingAs($this->admin)->get('/');

        $response->assertSee('<html lang="id">', false);
        $response->assertSee('<title>Sagara Denim</title>', false);
        $response->assertSee('id="app"', false);
        $response->assertSee('favicon.svg', false);
    }

    public function test_dashboard_empty_state(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/');

        $response->assertOk();
        $response->assertJsonPath(
            'business_date',
            now('Asia/Jakarta')->toDateString(),
        );
        $this->assertSame([
            'active_orders' => 0,
            'new_orders_today' => 0,
            'today_output' => 0,
            'yesterday_output' => 0,
            'today_reject' => 0,
            'today_reject_ratio' => 0.0,
            'today_scrap' => 0,
            'today_scrap_ratio' => 0.0,
            'on_time_delivery_ratio' => null,
            'completed_orders_30d' => 0,
            'on_time_orders_30d' => 0,
        ], $response->json('kpis'));

        $daily = $response->json('daily_output');
        $this->assertCount(7, $daily);
        $this->assertSame(
            array_fill(0, 7, 0),
            array_column($daily, 'output_qty'),
        );

        $this->assertSame(
            ['cutting', 'jahit', 'finishing', 'qc'],
            array_column($response->json('reject_breakdown'), 'stage'),
        );
        $this->assertSame(
            array_fill(0, 4, 0),
            array_column($response->json('reject_breakdown'), 'reject_qty'),
        );
        $this->assertSame(
            array_fill(0, 4, 0),
            array_column($response->json('reject_breakdown'), 'scrap_qty'),
        );

        $this->assertSame(
            ['menunggu', 'cutting', 'jahit', 'finishing', 'qc'],
            array_column($response->json('pipeline'), 'status'),
        );
        $this->assertSame(
            array_fill(0, 5, 0),
            array_column($response->json('pipeline'), 'order_count'),
        );
        $this->assertSame([], $response->json('upcoming_deadlines'));
        $this->assertSame([], $response->json('critical_stock'));
    }

    public function test_dashboard_order_and_pipeline_metrics(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $statuses = [
            [OrderStatus::Menunggu, 10],
            [OrderStatus::Cutting, 20],
            [OrderStatus::Jahit, 30],
            [OrderStatus::Finishing, 40],
            [OrderStatus::Qc, 50],
        ];

        foreach ($statuses as $index => [$status, $quantity]) {
            $this->seedOrder(
                code: "DSH-{$index}",
                status: $status,
                quantity: $quantity,
            );
        }

        $this->seedOrder(
            code: 'DSH-SELESAI',
            status: OrderStatus::Selesai,
            quantity: 60,
        );
        $this->seedOrder(
            code: 'DSH-BATAL',
            status: OrderStatus::Dibatalkan,
            quantity: 70,
        );
        $archived = $this->seedOrder(
            code: 'DSH-ARSIP',
            status: OrderStatus::Menunggu,
            quantity: 80,
        );
        $archived->delete();

        $dashboard = app(DashboardService::class)->build($now);

        $this->assertSame(5, $dashboard['kpis']['active_orders']);
        $this->assertSame(7, $dashboard['kpis']['new_orders_today']);
        $this->assertSame(
            [1, 1, 1, 1, 1],
            array_column($dashboard['pipeline'], 'order_count'),
        );
        $this->assertSame(
            [10, 20, 30, 40, 50],
            array_column($dashboard['pipeline'], 'total_quantity'),
        );
    }

    public function test_dashboard_daily_output_and_reject(): void
    {
        $now = $this->fixedNow();
        $today = '2026-11-05';

        $order = $this->seedOrder(
            code: 'DSH-LOG',
            status: OrderStatus::Cutting,
        );
        $archived = $this->seedOrder(
            code: 'DSH-LOG-ARSIP',
            status: OrderStatus::Cutting,
        );
        $archived->delete();

        $this->seedLog($order, OrderStatus::Cutting, $today, 10, 2, 3);
        $this->seedLog($order, OrderStatus::Jahit, '2026-11-04', 20, 1, 4);
        $this->seedLog($order, OrderStatus::Finishing, '2026-10-30', 5, 3, 5);
        $this->seedLog($order, OrderStatus::Qc, '2026-10-29', 100, 50);
        $this->seedLog($archived, OrderStatus::Cutting, $today, 1000, 1000);

        $dashboard = app(DashboardService::class)->build($now);

        $this->assertSame(
            [
                '2026-10-30',
                '2026-10-31',
                '2026-11-01',
                '2026-11-02',
                '2026-11-03',
                '2026-11-04',
                '2026-11-05',
            ],
            array_column($dashboard['daily_output'], 'date'),
        );
        $this->assertSame(
            [5, 0, 0, 0, 0, 20, 10],
            array_column($dashboard['daily_output'], 'output_qty'),
        );
        $this->assertSame(10, $dashboard['kpis']['today_output']);
        $this->assertSame(20, $dashboard['kpis']['yesterday_output']);
        $this->assertSame(2, $dashboard['kpis']['today_reject']);
        $this->assertSame(13.33, $dashboard['kpis']['today_reject_ratio']);
        $this->assertSame(3, $dashboard['kpis']['today_scrap']);
        $this->assertSame(20.0, $dashboard['kpis']['today_scrap_ratio']);
        $this->assertSame(
            [2, 1, 3, 0],
            array_column($dashboard['reject_breakdown'], 'reject_qty'),
        );
        $this->assertSame(
            [3, 4, 5, 0],
            array_column($dashboard['reject_breakdown'], 'scrap_qty'),
        );
    }

    public function test_dashboard_deadlines_are_sorted_limited_and_filtered(): void
    {
        $now = $this->fixedNow();

        $deadlines = [
            ['2026-11-01', 'DSH-D1'],
            ['2026-11-02', 'DSH-D2'],
            ['2026-11-03', 'DSH-D3'],
            ['2026-11-04', 'DSH-D4'],
            ['2026-11-05', 'DSH-D5'],
            ['2026-11-06', 'DSH-D6'],
        ];

        foreach ($deadlines as [$deadline, $code]) {
            $this->seedOrder(
                code: $code,
                deadline: $deadline,
                customerId: $this->customer->id,
            );
        }

        $this->seedOrder(
            code: 'DSH-D-SELESAI',
            status: OrderStatus::Selesai,
            deadline: '2026-10-26',
        );
        $this->seedOrder(
            code: 'DSH-D-BATAL',
            status: OrderStatus::Dibatalkan,
            deadline: '2026-10-26',
        );
        $archived = $this->seedOrder(
            code: 'DSH-D-ARSIP',
            deadline: '2026-10-26',
        );
        $archived->delete();
        $this->seedOrder(code: 'DSH-D-TANPA', deadline: null);

        $dashboard = app(DashboardService::class)->build($now);
        $items = $dashboard['upcoming_deadlines'];

        $this->assertCount(5, $items);
        $this->assertSame(
            ['DSH-D1', 'DSH-D2', 'DSH-D3', 'DSH-D4', 'DSH-D5'],
            array_column($items, 'code'),
        );
        $this->assertSame(
            [true, true, true, true, false],
            array_column($items, 'is_overdue'),
        );
        $this->assertSame('Toko Denim Jaya', $items[0]['customer_name']);
        $this->assertSame('Jeans Slim Fit', $items[0]['model_summary']);
    }

    public function test_dashboard_deadline_priority_breaks_ties(): void
    {
        $this->seedOrder(
            code: 'DSH-P-RENDAH',
            deadline: '2026-11-07',
            priority: Priority::Rendah,
        );
        $this->seedOrder(
            code: 'DSH-P-TINGGI',
            deadline: '2026-11-07',
            priority: Priority::Tinggi,
        );

        $dashboard = app(DashboardService::class)->build($this->fixedNow());

        $this->assertSame(
            ['DSH-P-TINGGI', 'DSH-P-RENDAH'],
            array_column($dashboard['upcoming_deadlines'], 'code'),
        );
    }

    public function test_dashboard_critical_stock_is_limited_and_sorted(): void
    {
        $this->seedMaterial('DSH-HABIS', '0', '10');
        $this->seedMaterial('DSH-KRITIS-2', '2', '10');
        $this->seedMaterial('DSH-KRITIS-4', '4', '10');
        $this->seedMaterial('DSH-MENIPIS-7', '7', '10');
        $this->seedMaterial('DSH-MENIPIS-8', '8', '10');
        $this->seedMaterial('DSH-MENIPIS-9', '9', '10');
        $this->seedMaterial('DSH-AMAN', '10', '10');
        $this->seedMaterial('DSH-NONAKTIF', '0', '10', false);

        $dashboard = app(DashboardService::class)->build($this->fixedNow());
        $items = $dashboard['critical_stock'];

        $this->assertSame(
            [
                'DSH-HABIS',
                'DSH-KRITIS-2',
                'DSH-KRITIS-4',
                'DSH-MENIPIS-7',
                'DSH-MENIPIS-8',
            ],
            array_column($items, 'sku'),
        );
        $this->assertSame(
            ['habis', 'kritis', 'kritis', 'menipis', 'menipis'],
            array_column($items, 'status'),
        );
        $this->assertSame(
            [0, 20, 40, 70, 80],
            array_column($items, 'percent'),
        );
    }

    public function test_dashboard_on_time_delivery(): void
    {
        $now = $this->fixedNow();

        $onTime = $this->seedOrder(
            code: 'DSH-OTD-TEPAT',
            status: OrderStatus::Selesai,
            deadline: '2026-11-02',
        );
        $onTime->update(['completed_at' => '2026-11-01 00:00:00']);

        $late = $this->seedOrder(
            code: 'DSH-OTD-TELAT',
            status: OrderStatus::Selesai,
            deadline: '2026-11-02',
        );
        $late->update(['completed_at' => '2026-11-03 00:00:00']);

        $noDeadline = $this->seedOrder(
            code: 'DSH-OTD-TANPA',
            status: OrderStatus::Selesai,
            deadline: null,
        );
        $noDeadline->update(['completed_at' => '2026-11-04 00:00:00']);

        $old = $this->seedOrder(
            code: 'DSH-OTD-LAMA',
            status: OrderStatus::Selesai,
            deadline: '2026-09-26',
        );
        $old->update(['completed_at' => '2026-10-01 00:00:00']);

        $this->seedOrder(
            code: 'DSH-OTD-BATAL',
            status: OrderStatus::Dibatalkan,
            deadline: '2026-11-02',
        );

        $archived = $this->seedOrder(
            code: 'DSH-OTD-ARSIP',
            status: OrderStatus::Selesai,
            deadline: '2026-11-02',
        );
        $archived->update(['completed_at' => '2026-11-01 00:00:00']);
        $archived->delete();

        $dashboard = app(DashboardService::class)->build($now);

        $this->assertSame(2, $dashboard['kpis']['completed_orders_30d']);
        $this->assertSame(1, $dashboard['kpis']['on_time_orders_30d']);
        $this->assertSame(
            50.0,
            $dashboard['kpis']['on_time_delivery_ratio'],
        );
    }

    public function test_dashboard_on_time_delivery_without_completed_orders(): void
    {
        $dashboard = app(DashboardService::class)->build($this->fixedNow());

        $this->assertSame(0, $dashboard['kpis']['completed_orders_30d']);
        $this->assertSame(0, $dashboard['kpis']['on_time_orders_30d']);
        $this->assertNull($dashboard['kpis']['on_time_delivery_ratio']);
    }

    public function test_dashboard_wib_boundary(): void
    {
        $now = $this->fixedNow();

        $todayOrder = $this->seedOrder(code: 'DSH-WIB-HARI');
        $todayOrder->update(['created_at' => '2026-11-05 00:30:00']);

        $yesterdayOrder = $this->seedOrder(code: 'DSH-WIB-KEMARIN');
        $yesterdayOrder->update(['created_at' => '2026-11-04 23:30:00']);

        $onTime = $this->seedOrder(
            code: 'DSH-WIB-OTD-TEPAT',
            status: OrderStatus::Selesai,
            deadline: '2026-11-04',
        );
        $onTime->update([
            'created_at' => '2026-11-01 10:00:00',
            'completed_at' => '2026-11-04 23:30:00',
        ]);

        $late = $this->seedOrder(
            code: 'DSH-WIB-OTD-TELAT',
            status: OrderStatus::Selesai,
            deadline: '2026-11-04',
        );
        $late->update([
            'created_at' => '2026-11-01 10:00:00',
            'completed_at' => '2026-11-05 00:30:00',
        ]);

        $dashboard = app(DashboardService::class)->build($now);

        $this->assertSame(2, $dashboard['kpis']['active_orders']);
        $this->assertSame(1, $dashboard['kpis']['new_orders_today']);
        $this->assertSame(2, $dashboard['kpis']['completed_orders_30d']);
        $this->assertSame(1, $dashboard['kpis']['on_time_orders_30d']);
        $this->assertSame(
            50.0,
            $dashboard['kpis']['on_time_delivery_ratio'],
        );
    }

    public function test_dashboard_on_time_delivery_wib_window_boundaries(): void
    {
        $now = $this->fixedNow();

        $startBoundary = $this->seedOrder(
            code: 'DSH-OTD-START',
            status: OrderStatus::Selesai,
            deadline: '2026-10-07',
        );
        $startBoundary->update([
            'completed_at' => '2026-10-07 00:00:00',
        ]);

        $beforeStart = $this->seedOrder(
            code: 'DSH-OTD-BEFORE',
            status: OrderStatus::Selesai,
            deadline: '2026-10-07',
        );
        $beforeStart->update([
            'completed_at' => '2026-10-06 23:59:59',
        ]);

        $todayBoundary = $this->seedOrder(
            code: 'DSH-OTD-TODAY',
            status: OrderStatus::Selesai,
            deadline: '2026-11-05',
        );
        $todayBoundary->update([
            'completed_at' => '2026-11-05 23:59:59',
        ]);

        $endBoundary = $this->seedOrder(
            code: 'DSH-OTD-END',
            status: OrderStatus::Selesai,
            deadline: '2026-11-05',
        );
        $endBoundary->update([
            'completed_at' => '2026-11-06 00:00:00',
        ]);

        $deadlineEqual = $this->seedOrder(
            code: 'DSH-OTD-EQUAL',
            status: OrderStatus::Selesai,
            deadline: '2026-11-04',
        );
        $deadlineEqual->update([
            'completed_at' => '2026-11-04 12:00:00',
        ]);

        $withoutCompleted = $this->seedOrder(
            code: 'DSH-OTD-NULL',
            status: OrderStatus::Selesai,
            deadline: '2026-11-04',
        );
        $withoutCompleted->update(['completed_at' => null]);

        $dashboard = app(DashboardService::class)->build($now);

        $this->assertSame(3, $dashboard['kpis']['completed_orders_30d']);
        $this->assertSame(3, $dashboard['kpis']['on_time_orders_30d']);
        $this->assertSame(
            100.0,
            $dashboard['kpis']['on_time_delivery_ratio'],
        );
    }

    public function test_dashboard_critical_stock_name_order_matches_python(): void
    {
        $this->seedMaterial('DSH-NAME-Z', '1', '10', true, 'Zebra');
        $this->seedMaterial('DSH-NAME-A', '1', '10', true, 'apple');

        $dashboard = app(DashboardService::class)->build($this->fixedNow());

        $this->assertSame(
            ['Zebra', 'apple'],
            array_column($dashboard['critical_stock'], 'name'),
        );
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function stockPercentProvider(): array
    {
        return [
            '1 of 8' => ['1', '8', 12],
            '3 of 8' => ['3', '8', 38],
            '5 of 8' => ['5', '8', 62],
            '7 of 8' => ['7', '8', 88],
            '1 of 40' => ['1', '40', 2],
            '3 of 40' => ['3', '40', 8],
            '1 of 16' => ['1', '16', 6],
            '1 of 80' => ['1', '80', 1],
            '1 of 200' => ['1', '200', 0],
            '1 of 400' => ['1', '400', 0],
            '2 of 10' => ['2', '10', 20],
            '9 of 10' => ['9', '10', 90],
            '10 of 10' => ['10', '10', 100],
            '20 of 10' => ['20', '10', 100],
            '0 of 10' => ['0', '10', 0],
            '0 of 0' => ['0', '0', 0],
            '5 of 0' => ['5', '0', 100],
        ];
    }

    #[DataProvider('stockPercentProvider')]
    public function test_stock_percent_matches_python_rounding(
        string $stockQty,
        string $minimumStock,
        int $expected,
    ): void {
        $this->assertSame(
            $expected,
            app(DashboardService::class)->stockPercent($stockQty, $minimumStock),
        );
    }

    private function fixedNow(): Carbon
    {
        return Carbon::parse('2026-11-05 10:00:00', 'UTC');
    }

    private function seedOrder(
        string $code,
        OrderStatus $status = OrderStatus::Menunggu,
        Priority $priority = Priority::Normal,
        ?string $deadline = null,
        ?string $customerId = null,
        ?string $productId = null,
        int $quantity = 10,
    ): ProductionOrder {
        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $customerId,
            'status' => $status,
            'priority' => $priority,
            'deadline' => $deadline,
            'total_quantity' => $quantity,
            'completed_at' => $status === OrderStatus::Selesai
                ? now('Asia/Jakarta')
                : null,
        ]);

        ProductionOrderItem::create([
            'production_order_id' => $order->id,
            'product_id' => $productId ?? $this->product->id,
            'quantity' => $quantity,
        ]);

        return $order;
    }

    private function seedLog(
        ProductionOrder $order,
        OrderStatus $stage,
        string $logDate,
        int $outputQty,
        int $rejectQty = 0,
        int $scrapQty = 0,
    ): ProductionLog {
        return ProductionLog::create([
            'production_order_id' => $order->id,
            'stage' => $stage,
            'log_date' => $logDate,
            'output_qty' => $outputQty,
            'reject_qty' => $rejectQty,
            'scrap_qty' => $scrapQty,
        ]);
    }

    private function seedMaterial(
        string $sku,
        string $stockQty,
        string $minimumStock,
        bool $active = true,
        ?string $name = null,
    ): Material {
        return Material::create([
            'sku' => $sku,
            'name' => $name ?? "Bahan {$sku}",
            'category' => 'Kain',
            'unit' => 'meter',
            'stock_qty' => $stockQty,
            'minimum_stock' => $minimumStock,
            'is_active' => $active,
        ]);
    }
}
