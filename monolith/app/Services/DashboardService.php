<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\StockStatus;
use App\Models\Material;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ringkasan dashboard produksi.
 *
 * Aturan mengikuti backend: seluruh batas hari memakai WIB, order yang sudah
 * diarsipkan tidak ikut dihitung, dan reject memakai rumus rasio yang sama
 * dengan laporan produksi.
 */
class DashboardService
{
    public const DAILY_WINDOW_DAYS = 7;

    public const ON_TIME_WINDOW_DAYS = 30;

    public const DEADLINE_LIMIT = 5;

    public const STOCK_LIMIT = 5;

    /**
     * @var array<int, OrderStatus>
     */
    private const ACTIVE_STATUSES = [
        OrderStatus::Menunggu,
        OrderStatus::Cutting,
        OrderStatus::Jahit,
        OrderStatus::Finishing,
        OrderStatus::Qc,
    ];

    /**
     * @var array<int, OrderStatus>
     */
    private const STAGE_ORDER = [
        OrderStatus::Cutting,
        OrderStatus::Jahit,
        OrderStatus::Finishing,
        OrderStatus::Qc,
    ];

    public function __construct(
        private readonly ProductionOrderService $orders,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?CarbonInterface $now = null): array
    {
        $current = $now === null
            ? now('Asia/Jakarta')
            : Carbon::instance($now)->timezone('Asia/Jakarta');

        $today = $current->copy()->startOfDay();
        $startDate = $today->copy()->subDays(self::DAILY_WINDOW_DAYS - 1);

        [$activeOrders, $newOrdersToday] = $this->orderKpis($today);
        [$dailyOutput, $todayOutput, $yesterdayOutput, $todayReject, $todayScrap] = $this->dailyOutput(
            $startDate,
            $today,
        );

        $rejectBreakdown = $this->rejectBreakdown($startDate, $today);
        $pipeline = $this->pipeline();
        $deadlines = $this->deadlines($today);
        $criticalStock = $this->criticalStock();
        [$onTimeRatio, $completedOrders, $onTimeOrders] = $this->onTimeDelivery($today);

        return [
            'business_date' => $today->toDateString(),
            'generated_at' => $current->toIso8601String(),
            'kpis' => [
                'active_orders' => $activeOrders,
                'new_orders_today' => $newOrdersToday,
                'today_output' => $todayOutput,
                'yesterday_output' => $yesterdayOutput,
                'today_reject' => $todayReject,
                'today_reject_ratio' => $this->ratio($todayReject, $todayOutput + $todayReject + $todayScrap),
                'today_scrap' => $todayScrap,
                'today_scrap_ratio' => $this->ratio($todayScrap, $todayOutput + $todayReject + $todayScrap),
                'on_time_delivery_ratio' => $onTimeRatio,
                'completed_orders_30d' => $completedOrders,
                'on_time_orders_30d' => $onTimeOrders,
            ],
            'daily_output' => $dailyOutput,
            'reject_breakdown' => $rejectBreakdown,
            'pipeline' => $pipeline,
            'upcoming_deadlines' => $deadlines,
            'critical_stock' => $criticalStock,
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function orderKpis(Carbon $today): array
    {
        $start = $today->copy();
        $end = $today->copy()->addDay();

        $activeOrders = ProductionOrder::query()
            ->whereIn('status', $this->activeStatusValues())
            ->count();

        $newOrdersToday = ProductionOrder::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->count();

        return [(int) $activeOrders, (int) $newOrdersToday];
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: int, 2: int, 3: int, 4: int}
     */
    private function dailyOutput(Carbon $startDate, Carbon $today): array
    {
        $rows = ProductionLog::query()
            ->join('production_orders', 'production_orders.id', '=', 'production_logs.production_order_id')
            ->whereNull('production_orders.deleted_at')
            ->whereBetween('production_logs.log_date', [
                $startDate->toDateString(),
                $today->toDateString(),
            ])
            ->selectRaw('production_logs.log_date as log_date')
            ->selectRaw('COALESCE(SUM(production_logs.output_qty), 0) as output_qty')
            ->selectRaw('COALESCE(SUM(production_logs.reject_qty), 0) as reject_qty')
            ->selectRaw('COALESCE(SUM(production_logs.scrap_qty), 0) as scrap_qty')
            ->groupBy('production_logs.log_date')
            ->get();

        $stats = [];

        foreach ($rows as $row) {
            $stats[$this->dateKey($row->log_date)] = [
                (int) $row->output_qty,
                (int) $row->reject_qty,
                (int) $row->scrap_qty,
            ];
        }

        $daily = [];

        for ($date = $startDate->copy(); $date->lte($today); $date->addDay()) {
            $key = $date->toDateString();
            $daily[] = [
                'date' => $key,
                'output_qty' => $stats[$key][0] ?? 0,
            ];
        }

        $todayStats = $stats[$today->toDateString()] ?? [0, 0, 0];
        $yesterdayOutput = $stats[$today->copy()->subDay()->toDateString()][0] ?? 0;

        return [
            $daily,
            $todayStats[0],
            $yesterdayOutput,
            $todayStats[1],
            $todayStats[2],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rejectBreakdown(Carbon $startDate, Carbon $today): array
    {
        $rows = ProductionLog::query()
            ->join('production_orders', 'production_orders.id', '=', 'production_logs.production_order_id')
            ->whereNull('production_orders.deleted_at')
            ->whereBetween('production_logs.log_date', [
                $startDate->toDateString(),
                $today->toDateString(),
            ])
            ->selectRaw('production_logs.stage as stage')
            ->selectRaw('COALESCE(SUM(production_logs.reject_qty), 0) as reject_qty')
            ->selectRaw('COALESCE(SUM(production_logs.scrap_qty), 0) as scrap_qty')
            ->groupBy('production_logs.stage')
            ->get();

        $stats = [];

        foreach ($rows as $row) {
            $stats[$this->statusValue($row->stage)] = [
                (int) $row->reject_qty,
                (int) $row->scrap_qty,
            ];
        }

        return array_map(
            fn (OrderStatus $stage): array => [
                'stage' => $stage->value,
                'reject_qty' => $stats[$stage->value][0] ?? 0,
                'scrap_qty' => $stats[$stage->value][1] ?? 0,
            ],
            self::STAGE_ORDER,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function pipeline(): array
    {
        $rows = ProductionOrder::query()
            ->whereIn('status', $this->activeStatusValues())
            ->selectRaw('status')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_quantity), 0) as total_quantity')
            ->groupBy('status')
            ->get();

        $stats = [];

        foreach ($rows as $row) {
            $stats[$this->statusValue($row->status)] = [
                (int) $row->order_count,
                (int) $row->total_quantity,
            ];
        }

        return array_map(
            fn (OrderStatus $status): array => [
                'status' => $status->value,
                'order_count' => $stats[$status->value][0] ?? 0,
                'total_quantity' => $stats[$status->value][1] ?? 0,
            ],
            self::ACTIVE_STATUSES,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function deadlines(Carbon $today): array
    {
        $orders = ProductionOrder::query()
            ->with([
                'customer:id,code,name',
                'items.product:id,name',
            ])
            ->whereIn('status', $this->activeStatusValues())
            ->whereNotNull('deadline')
            ->orderBy('deadline')
            ->orderByRaw(
                'CASE WHEN priority = ? THEN 0 WHEN priority = ? THEN 1 ELSE 2 END',
                [Priority::Tinggi->value, Priority::Normal->value],
            )
            ->orderBy('code')
            ->limit(self::DEADLINE_LIMIT)
            ->get();

        return $orders->map(function (ProductionOrder $order) use ($today): array {
            $deadline = $order->deadline;

            return [
                'id' => $order->id,
                'code' => $order->code,
                'model_summary' => $this->orders->modelSummary($order),
                'customer_name' => $order->customer?->name,
                'deadline' => $deadline?->toDateString(),
                'priority' => $order->priority->value,
                'status' => $order->status->value,
                'is_overdue' => $deadline !== null
                    && $deadline->toDateString() < $today->toDateString(),
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function criticalStock(): array
    {
        $materials = Material::query()
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->where('stock_qty', '<=', 0)
                    ->orWhere(function (Builder $query): void {
                        $query->where('minimum_stock', '>', 0)
                            ->whereColumn('stock_qty', '<', 'minimum_stock');
                    });
            })
            ->get();

        $items = $materials->map(function (Material $material): array {
            $status = StockStatus::fromStock($material->stock_qty, $material->minimum_stock);

            return [
                'id' => $material->id,
                'sku' => $material->sku,
                'name' => $material->name,
                'category' => $material->category,
                'unit' => $material->unit,
                'stock_qty' => (string) $material->stock_qty,
                'minimum_stock' => (string) $material->minimum_stock,
                'status' => $status,
                'percent' => $this->stockPercent($material->stock_qty, $material->minimum_stock),
            ];
        });

        $items = $items
            ->sort($this->compareStockItems(...))
            ->take(self::STOCK_LIMIT)
            ->values();

        return $items->map(fn (array $item): array => [
            ...$item,
            'status' => $item['status']->value,
        ])->all();
    }

    /**
     * Urutkan stok seperti backend: keparahan, persentase, nama case-sensitive,
     * lalu id.
     */
    private function compareStockItems(array $left, array $right): int
    {
        $severity = [
            'habis' => 0,
            'kritis' => 1,
            'menipis' => 2,
        ];

        $leftSeverity = $severity[$left['status']->value] ?? 3;
        $rightSeverity = $severity[$right['status']->value] ?? 3;

        if ($leftSeverity !== $rightSeverity) {
            return $leftSeverity <=> $rightSeverity;
        }

        if ($left['percent'] !== $right['percent']) {
            return $left['percent'] <=> $right['percent'];
        }

        $name = strcmp($left['name'], $right['name']);

        return $name !== 0 ? $name : strcmp($left['id'], $right['id']);
    }

    /**
     * @return array{0: float|null, 1: int, 2: int}
     */
    private function onTimeDelivery(Carbon $today): array
    {
        $start = $today->copy()->subDays(self::ON_TIME_WINDOW_DAYS - 1);
        $end = $today->copy()->addDay();

        $orders = ProductionOrder::query()
            ->where('status', OrderStatus::Selesai->value)
            ->whereNotNull('deadline')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $start)
            ->where('completed_at', '<', $end)
            ->get(['deadline', 'completed_at']);

        $completed = 0;
        $onTime = 0;

        foreach ($orders as $order) {
            $completedAt = $order->completed_at;
            $deadline = $order->deadline;

            if ($completedAt === null || $deadline === null) {
                continue;
            }

            $completed++;

            if ($completedAt->timezone('Asia/Jakarta')->toDateString() <= $deadline->toDateString()) {
                $onTime++;
            }
        }

        $ratio = $completed > 0
            ? $this->ratioHalfEven($onTime, $completed)
            : null;

        return [$ratio, $completed, $onTime];
    }

    /**
     * Rasio persen dua desimal dengan pembulatan setengah ke atas.
     */
    private function ratio(int $part, int $total): float
    {
        if ($total === 0) {
            return 0.0;
        }

        $scaled = $part * 10000;
        $quotient = intdiv($scaled, $total);
        $remainder = $scaled % $total;

        if ($remainder * 2 >= $total) {
            $quotient++;
        }

        return $quotient / 100;
    }

    /**
     * Rasio persen dua desimal dengan pembulatan setengah ke genap seperti
     * `round()` Python yang dipakai backend untuk on-time delivery.
     */
    private function ratioHalfEven(int $part, int $total): float
    {
        if ($total === 0) {
            return 0.0;
        }

        $scaled = $part * 10000;
        $quotient = intdiv($scaled, $total);
        $remainder = $scaled % $total;
        $twiceRemainder = $remainder * 2;

        if ($twiceRemainder > $total || ($twiceRemainder === $total && $quotient % 2 === 1)) {
            $quotient++;
        }

        return $quotient / 100;
    }

    /**
     * Persentase stok terhadap minimum dengan pembulatan Python (half-even).
     */
    public function stockPercent(int|float|string $stockQty, int|float|string $minimumStock): int
    {
        $stock = (float) $stockQty;
        $minimum = (float) $minimumStock;

        if ($minimum <= 0) {
            return $stock > 0 ? 100 : 0;
        }

        $percent = (int) round($stock * 100 / $minimum, 0, PHP_ROUND_HALF_EVEN);

        return max(0, min(100, $percent));
    }

    /**
     * @return array<int, string>
     */
    private function activeStatusValues(): array
    {
        return array_map(
            static fn (OrderStatus $status): string => $status->value,
            self::ACTIVE_STATUSES,
        );
    }

    private function dateKey(mixed $value): string
    {
        return substr((string) $value, 0, 10);
    }

    private function statusValue(mixed $value): string
    {
        return $value instanceof OrderStatus ? $value->value : (string) $value;
    }
}
