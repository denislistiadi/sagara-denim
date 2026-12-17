<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private const START = '2026-10-01';

    private const END = '2026-10-31';

    /**
     * @var list<string>
     */
    private const CSV_HEADER = [
        'Tanggal Log',
        'Kode Order',
        'Pelanggan',
        'Tahap',
        'Output',
        'Reject',
        'Scrap',
        'Rasio Reject (%)',
        'Rasio Scrap (%)',
        'Status Order',
        'Order Diarsipkan',
        'Catatan',
        'Dicatat Oleh',
        'Waktu Input (WIB)',
    ];

    private User $admin;

    private User $operator;

    private User $qc;

    private Customer $customer;

    private Customer $secondCustomer;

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
    }

    public function test_report_summary_and_ratio(): void
    {
        $first = $this->seedOrder('PRD-001', $this->customer->id);
        $second = $this->seedOrder('PRD-002', $this->secondCustomer->id);

        $this->seedLog($first, OrderStatus::Cutting, '2026-10-01', 100, 0, 5, null, $this->operator->id);
        $this->seedLog($first, OrderStatus::Jahit, '2026-10-02', 80, 0, 2, null, $this->operator->id);
        $this->seedLog($second, OrderStatus::Finishing, '2026-10-02', 50, 0, 1, null, $this->qc->id);
        $this->seedLog($second, OrderStatus::Qc, '2026-10-03', 40, 2, 3, null, $this->qc->id);

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $this->assertSame([
            'total_output' => 270,
            'total_reject' => 2,
            'total_scrap' => 11,
            'reject_ratio' => 0.71,
            'scrap_ratio' => 3.89,
            'orders_logged' => 2,
            'logs_count' => 4,
            'days_count' => 3,
        ], $response->json('summary'));
    }

    public function test_report_date_range_is_inclusive(): void
    {
        $order = $this->seedOrder('PRD-001');

        foreach ([
            ['2026-09-30', 10],
            ['2026-10-01', 20],
            ['2026-10-31', 30],
            ['2026-11-01', 40],
        ] as [$date, $output]) {
            $this->seedLog($order, OrderStatus::Cutting, $date, $output);
        }

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $this->assertSame(50, $response->json('summary.total_output'));
        $this->assertSame(2, $response->json('summary.logs_count'));
        $this->assertSame(
            ['2026-10-01', '2026-10-31'],
            array_column($response->json('daily'), 'date'),
        );
        $this->assertSame(
            [20, 30],
            array_column($response->json('daily'), 'output_qty'),
        );
    }

    public function test_report_stage_filter(): void
    {
        $order = $this->seedOrder('PRD-001');

        foreach ([
            [OrderStatus::Cutting, 100, 0, 5],
            [OrderStatus::Jahit, 80, 0, 2],
            [OrderStatus::Finishing, 50, 0, 1],
            [OrderStatus::Qc, 40, 2, 3],
        ] as [$stage, $output, $reject, $scrap]) {
            $this->seedLog($order, $stage, '2026-10-01', $output, $reject, $scrap);
        }

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams(stage: 'jahit')));

        $response->assertOk();
        $this->assertSame([
            'total_output' => 80,
            'total_reject' => 0,
            'total_scrap' => 2,
            'reject_ratio' => 0.0,
            'scrap_ratio' => 2.44,
            'orders_logged' => 1,
            'logs_count' => 1,
            'days_count' => 1,
        ], $response->json('summary'));
        $this->assertSame([[
            'date' => '2026-10-01',
            'output_qty' => 80,
            'reject_qty' => 0,
            'scrap_qty' => 2,
            'reject_ratio' => 0.0,
            'scrap_ratio' => 2.44,
            'logs_count' => 1,
        ]], $response->json('daily'));

        $stages = array_column($response->json('stages'), null, 'stage');
        $this->assertSame(80, $stages['jahit']['output_qty']);
        $this->assertSame(1, $stages['jahit']['logs_count']);
        $this->assertSame(0, $stages['cutting']['output_qty']);
        $this->assertSame(0, $stages['finishing']['output_qty']);
        $this->assertSame(0, $stages['qc']['output_qty']);
        $this->assertSame(
            ['jahit'],
            array_column($response->json('logs.items'), 'stage'),
        );
    }

    public function test_report_order_filter(): void
    {
        $first = $this->seedOrder('PRD-001');
        $second = $this->seedOrder('PRD-002');

        $this->seedLog($first, OrderStatus::Cutting, '2026-10-01', 100, 0, 5);
        $this->seedLog($second, OrderStatus::Jahit, '2026-10-02', 80, 0, 2);

        $response = $this->actingAs($this->admin)->getJson(
            '/laporan?'.http_build_query(
                $this->reportParams(orderId: $first->id),
            ),
        );

        $response->assertOk();
        $this->assertSame($first->id, $response->json('filters.order_id'));
        $this->assertSame(100, $response->json('summary.total_output'));
        $this->assertSame(1, $response->json('summary.logs_count'));
        $this->assertSame(
            ['PRD-001'],
            array_column($response->json('logs.items'), 'order_code'),
        );
        $this->assertSame(
            ['cutting'],
            array_values(array_unique(
                array_column($response->json('logs.items'), 'stage'),
            )),
        );
    }

    public function test_report_daily_breakdown(): void
    {
        $order = $this->seedOrder('PRD-001');

        $this->seedLog($order, OrderStatus::Qc, '2026-10-03', 30, 3);
        $this->seedLog($order, OrderStatus::Jahit, '2026-10-01', 10, 0, 1);
        $this->seedLog($order, OrderStatus::Jahit, '2026-10-01', 20, 0, 1);

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $daily = $response->json('daily');
        $this->assertSame(
            ['2026-10-01', '2026-10-03'],
            array_column($daily, 'date'),
        );
        $this->assertSame([
            'date' => '2026-10-01',
            'output_qty' => 30,
            'reject_qty' => 0,
            'scrap_qty' => 2,
            'reject_ratio' => 0.0,
            'scrap_ratio' => 6.25,
            'logs_count' => 2,
        ], $daily[0]);
        $this->assertSame([
            'date' => '2026-10-03',
            'output_qty' => 30,
            'reject_qty' => 3,
            'scrap_qty' => 0,
            'reject_ratio' => 9.09,
            'scrap_ratio' => 0.0,
            'logs_count' => 1,
        ], $daily[1]);
    }

    public function test_report_stage_breakdown_zero_fill(): void
    {
        $order = $this->seedOrder('PRD-001');

        $this->seedLog($order, OrderStatus::Cutting, '2026-10-01', 50, 0, 1);
        $this->seedLog($order, OrderStatus::Qc, '2026-10-02', 40, 2);

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $stages = $response->json('stages');
        $this->assertSame(
            ['cutting', 'jahit', 'finishing', 'qc'],
            array_column($stages, 'stage'),
        );
        $this->assertSame(50, $stages[0]['output_qty']);
        $this->assertSame([
            'stage' => 'jahit',
            'output_qty' => 0,
            'reject_qty' => 0,
            'scrap_qty' => 0,
            'reject_ratio' => 0.0,
            'scrap_ratio' => 0.0,
            'logs_count' => 0,
        ], $stages[1]);
        $this->assertSame(0, $stages[2]['output_qty']);
        $this->assertSame(40, $stages[3]['output_qty']);
    }

    public function test_report_pagination_and_ordering(): void
    {
        $order = $this->seedOrder('PRD-001');

        for ($index = 0; $index < 25; $index++) {
            $this->seedLog(
                $order,
                OrderStatus::Cutting,
                Carbon::parse('2026-10-01', 'Asia/Jakarta')
                    ->addDays($index)
                    ->toDateString(),
                $index + 1,
                createdAt: Carbon::parse('2026-10-01 08:00:00', 'Asia/Jakarta')
                    ->addMinutes($index),
            );
        }

        $firstPage = $this->actingAs($this->admin)->getJson(
            '/laporan?'.http_build_query($this->reportParams(page: 1, pageSize: 20)),
        );
        $secondPage = $this->actingAs($this->admin)->getJson(
            '/laporan?'.http_build_query($this->reportParams(page: 2, pageSize: 20)),
        );

        $firstPage->assertOk();
        $secondPage->assertOk();

        $this->assertSame(25, $firstPage->json('logs.total'));
        $this->assertSame(2, $firstPage->json('logs.total_pages'));
        $this->assertCount(20, $firstPage->json('logs.items'));
        $this->assertCount(5, $secondPage->json('logs.items'));

        $firstItems = $firstPage->json('logs.items');
        $this->assertSame('2026-10-25', $firstItems[0]['log_date']);
        $this->assertSame('2026-10-06', $firstItems[19]['log_date']);
        $this->assertSame(
            ['2026-10-05', '2026-10-04', '2026-10-03', '2026-10-02', '2026-10-01'],
            array_column($secondPage->json('logs.items'), 'log_date'),
        );
    }

    public function test_report_includes_archived_order(): void
    {
        $order = $this->seedOrder('PRD-001', $this->customer->id);
        $this->seedLog($order, OrderStatus::Cutting, '2026-10-01', 25, 0, 1);
        $order->delete();

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $item = $response->json('logs.items')[0];
        $this->assertTrue($item['order_archived']);
        $this->assertSame('PRD-001', $item['order_code']);

        $export = $this->actingAs($this->admin)->get(
            '/laporan/export?'.http_build_query($this->exportParams()),
        );
        $rows = $this->parseCsv($export->streamedContent());
        $this->assertSame('Ya', $rows[1][10]);
    }

    public function test_report_includes_cancelled_order(): void
    {
        $order = $this->seedOrder('PRD-001', status: OrderStatus::Dibatalkan);
        $this->seedLog($order, OrderStatus::Cutting, '2026-10-01', 15);

        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $item = $response->json('logs.items')[0];
        $this->assertSame('dibatalkan', $item['order_status']);
        $this->assertFalse($item['order_archived']);
    }

    public function test_report_empty_range(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson('/laporan?'.http_build_query($this->reportParams()));

        $response->assertOk();
        $this->assertSame([
            'total_output' => 0,
            'total_reject' => 0,
            'total_scrap' => 0,
            'reject_ratio' => 0.0,
            'scrap_ratio' => 0.0,
            'orders_logged' => 0,
            'logs_count' => 0,
            'days_count' => 0,
        ], $response->json('summary'));
        $this->assertSame([], $response->json('daily'));
        $this->assertCount(4, $response->json('stages'));
        $this->assertSame(
            array_fill(0, 4, 0),
            array_column($response->json('stages'), 'output_qty'),
        );
        $this->assertSame([], $response->json('logs.items'));
        $this->assertSame(0, $response->json('logs.total'));
        $this->assertSame(0, $response->json('logs.total_pages'));
    }

    public function test_report_default_range_uses_wib_seven_days(): void
    {
        $today = Carbon::now('Asia/Jakarta');
        $order = $this->seedOrder('PRD-001');

        $this->seedLog(
            $order,
            OrderStatus::Cutting,
            $today->toDateString(),
            10,
        );
        $this->seedLog(
            $order,
            OrderStatus::Cutting,
            $today->copy()->subDays(7)->toDateString(),
            20,
        );

        $response = $this->actingAs($this->admin)->getJson('/laporan');

        $response->assertOk();
        $this->assertSame(10, $response->json('summary.total_output'));
        $this->assertSame(1, $response->json('summary.logs_count'));
        $this->assertSame(
            $today->copy()->subDays(6)->toDateString(),
            $response->json('filters.start_date'),
        );
        $this->assertSame(
            $today->toDateString(),
            $response->json('filters.end_date'),
        );
    }

    public function test_report_rejects_invalid_range(): void
    {
        $response = $this->actingAs($this->admin)->getJson(
            '/laporan?'.http_build_query($this->reportParams(
                start: '2026-10-31',
                end: '2026-10-01',
            )),
        );

        $response->assertStatus(422);
        $this->assertSame(
            'Tanggal awal tidak boleh melebihi tanggal akhir.',
            $response->json('detail'),
        );
    }

    public function test_report_rejects_invalid_stage(): void
    {
        $response = $this->actingAs($this->admin)->getJson(
            '/laporan?'.http_build_query($this->reportParams(stage: 'menunggu')),
        );

        $response->assertStatus(422);
    }

    /**
     * @return array<string, array{array<string, int>}>
     */
    public static function invalidPaginationProvider(): array
    {
        return [
            'page zero' => [['page' => 0]],
            'page size above max' => [['page_size' => 101]],
        ];
    }

    /**
     * @param  array<string, int>  $pagination
     */
    #[DataProvider('invalidPaginationProvider')]
    public function test_report_rejects_invalid_pagination(array $pagination): void
    {
        $response = $this->actingAs($this->admin)->getJson(
            '/laporan?'.http_build_query(
                $this->reportParams(params: $pagination),
            ),
        );

        $response->assertStatus(422);
    }

    public function test_report_requires_auth(): void
    {
        $this->getJson('/laporan?'.http_build_query($this->reportParams()))
            ->assertUnauthorized();
    }

    public function test_report_all_roles_can_read(): void
    {
        foreach ([$this->admin, $this->operator, $this->qc] as $user) {
            $this->actingAs($user)
                ->getJson('/laporan?'.http_build_query($this->reportParams()))
                ->assertOk();
        }
    }

    public function test_export_csv_headers_and_rows(): void
    {
        $order = $this->seedOrder('PRD-001', $this->customer->id);

        $this->seedLog(
            $order,
            OrderStatus::Cutting,
            '2026-10-02',
            100,
            0,
            5,
            'Potong kain.',
            $this->operator->id,
        );
        $this->seedLog(
            $order,
            OrderStatus::Jahit,
            '2026-10-01',
            80,
            0,
            2,
            'Jahit badan.',
            $this->operator->id,
        );

        $response = $this->actingAs($this->admin)->get(
            '/laporan/export?'.http_build_query($this->exportParams()),
        );

        $response->assertOk();
        $this->assertStringStartsWith(
            'text/csv',
            $response->headers->get('content-type'),
        );
        $this->assertSame(
            'attachment; filename="laporan-produksi-2026-10-01_2026-10-31.csv"',
            $response->headers->get('content-disposition'),
        );

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $rows = $this->parseCsv($content);
        $this->assertSame(self::CSV_HEADER, $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame([14, 14, 14], array_map('count', $rows));
        $this->assertSame('2026-10-02', $rows[1][0]);
        $this->assertSame('PRD-001', $rows[1][1]);
        $this->assertSame('Toko Denim Jaya', $rows[1][2]);
        $this->assertSame('Cutting', $rows[1][3]);
        $this->assertSame('100', $rows[1][4]);
        $this->assertSame('0', $rows[1][5]);
        $this->assertSame('5', $rows[1][6]);
        $this->assertSame('0,00', $rows[1][7]);
        $this->assertSame('4,76', $rows[1][8]);
        $this->assertSame('Menunggu', $rows[1][9]);
        $this->assertSame('Tidak', $rows[1][10]);
        $this->assertSame('Potong kain.', $rows[1][11]);
        $this->assertSame('Raka Pratama', $rows[1][12]);
        $this->assertSame('2026-10-01', $rows[2][0]);
    }

    public function test_export_csv_respects_filters(): void
    {
        $order = $this->seedOrder('PRD-001');

        for ($index = 0; $index < 25; $index++) {
            $this->seedLog(
                $order,
                $index < 15 ? OrderStatus::Cutting : OrderStatus::Jahit,
                Carbon::parse('2026-10-01', 'Asia/Jakarta')
                    ->addDays($index)
                    ->toDateString(),
                10,
                0,
                1,
            );
        }

        $all = $this->parseCsv(
            $this->actingAs($this->admin)
                ->get('/laporan/export?'.http_build_query($this->exportParams()))
                ->streamedContent(),
        );
        $cutting = $this->parseCsv(
            $this->actingAs($this->admin)
                ->get('/laporan/export?'.http_build_query(
                    $this->exportParams(stage: 'cutting'),
                ))
                ->streamedContent(),
        );

        $this->assertCount(26, $all);
        $this->assertCount(16, $cutting);
        $this->assertSame(
            ['Cutting'],
            array_values(array_unique(array_column(
                array_slice($cutting, 1),
                3,
            ))),
        );
    }

    public function test_export_csv_order_filter(): void
    {
        $first = $this->seedOrder('PRD-001');
        $second = $this->seedOrder('PRD-002');

        $this->seedLog($first, OrderStatus::Cutting, '2026-10-01', 100, 0, 5);
        $this->seedLog($second, OrderStatus::Jahit, '2026-10-02', 80, 0, 2);

        $response = $this->actingAs($this->admin)->get(
            '/laporan/export?'.http_build_query(
                $this->exportParams(orderId: $first->id),
            ),
        );

        $response->assertOk();
        $rows = $this->parseCsv($response->streamedContent());
        $this->assertCount(2, $rows);
        $this->assertSame(
            ['PRD-001'],
            array_values(array_unique(array_column(
                array_slice($rows, 1),
                1,
            ))),
        );
    }

    public function test_export_csv_escapes_and_sanitizes(): void
    {
        $order = $this->seedOrder('PRD-001');
        $note = '=SUM(A1;A2)'."\n".'"kutip";lanjutan';

        $this->seedLog($order, OrderStatus::Cutting, '2026-10-01', 10, 0, 1, $note);

        $response = $this->actingAs($this->admin)->get(
            '/laporan/export?'.http_build_query($this->exportParams()),
        );

        $response->assertOk();
        $content = $response->streamedContent();
        $text = substr($content, 3);
        $this->assertStringContainsString('"\'=SUM(A1;A2)', $text);
        $this->assertStringContainsString('""kutip""', $text);

        $rows = $this->parseCsv($content);
        $this->assertCount(2, $rows);
        $this->assertSame("'".$note, $rows[1][11]);
    }

    public function test_export_csv_empty(): void
    {
        $response = $this->actingAs($this->admin)->get(
            '/laporan/export?'.http_build_query($this->exportParams()),
        );

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertSame([self::CSV_HEADER], $this->parseCsv($content));
    }

    public function test_export_csv_all_roles(): void
    {
        foreach ([$this->admin, $this->operator, $this->qc] as $user) {
            $response = $this->actingAs($user)->get(
                '/laporan/export?'.http_build_query($this->exportParams()),
            );

            $response->assertOk();
            $this->assertStringStartsWith(
                'text/csv',
                $response->headers->get('content-type'),
            );
        }
    }

    public function test_export_csv_requires_auth(): void
    {
        $this->getJson('/laporan/export?'.http_build_query($this->exportParams()))
            ->assertUnauthorized();
    }

    /**
     * @param  array<string, int>  $params
     * @return array<string, string|int>
     */
    private function reportParams(
        string $start = self::START,
        string $end = self::END,
        ?string $stage = null,
        ?string $orderId = null,
        ?int $page = null,
        ?int $pageSize = null,
        array $params = [],
    ): array {
        $result = [
            'start_date' => $start,
            'end_date' => $end,
            ...$params,
        ];

        if ($stage !== null) {
            $result['stage'] = $stage;
        }

        if ($orderId !== null) {
            $result['order_id'] = $orderId;
        }

        if ($page !== null) {
            $result['page'] = $page;
        }

        if ($pageSize !== null) {
            $result['page_size'] = $pageSize;
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function exportParams(
        string $start = self::START,
        string $end = self::END,
        ?string $stage = null,
        ?string $orderId = null,
    ): array {
        $params = [
            'start_date' => $start,
            'end_date' => $end,
        ];

        if ($stage !== null) {
            $params['stage'] = $stage;
        }

        if ($orderId !== null) {
            $params['order_id'] = $orderId;
        }

        return $params;
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsv(string $content): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return [];
        }

        fwrite($stream, $text);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }

    private function seedOrder(
        string $code,
        ?string $customerId = null,
        OrderStatus $status = OrderStatus::Menunggu,
    ): ProductionOrder {
        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $customerId,
            'status' => $status,
            'deadline' => '2026-11-12',
            'total_quantity' => 10,
        ]);

        ProductionOrderItem::create([
            'production_order_id' => $order->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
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
        ?string $notes = null,
        ?string $createdById = null,
        ?Carbon $createdAt = null,
    ): ProductionLog {
        $attributes = [
            'production_order_id' => $order->id,
            'stage' => $stage,
            'log_date' => $logDate,
            'output_qty' => $outputQty,
            'reject_qty' => $rejectQty,
            'scrap_qty' => $scrapQty,
            'notes' => $notes,
            'created_by_id' => $createdById,
        ];

        if ($createdAt !== null) {
            $attributes['created_at'] = $createdAt;
        }

        return ProductionLog::create($attributes);
    }
}
