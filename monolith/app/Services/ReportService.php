<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ProductionLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Laporan produksi dan export CSV.
 *
 * Sumber kebenaran tetap backend: log dari order yang sudah diarsipkan tetap
 * ikut tampil dan ditandai, sedangkan filter hanya membatasi tanggal log,
 * tahap, dan perintah produksi.
 */
class ReportService
{
    public const DEFAULT_PAGE_SIZE = 20;

    public const MAX_PAGE_SIZE = 100;

    /**
     * @var array<int, OrderStatus>
     */
    private const STAGE_ORDER = [
        OrderStatus::Cutting,
        OrderStatus::Jahit,
        OrderStatus::Finishing,
        OrderStatus::Qc,
    ];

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

    /**
     * @return array<string, mixed>
     */
    public function build(
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?string $stage,
        ?string $orderId,
        int $page,
        int $pageSize,
    ): array {
        $base = $this->baseQuery($startDate, $endDate, $stage, $orderId);

        $summary = $this->summary($base);
        $daily = $this->daily($base);
        $stages = $this->stages($base);
        $logs = $this->logs($base, $page, $pageSize);

        return [
            'filters' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'stage' => $stage,
                'order_id' => $orderId,
            ],
            'summary' => $summary,
            'daily' => $daily,
            'stages' => $stages,
            'logs' => $logs,
        ];
    }

    public function csvFilename(
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?string $stage,
    ): string {
        $suffix = $stage === null ? '' : "-{$stage}";

        return "laporan-produksi-{$startDate->toDateString()}_{$endDate->toDateString()}{$suffix}.csv";
    }

    /**
     * Tulis CSV langsung ke stream agar tidak menampung seluruh baris.
     *
     * @param  resource  $output
     */
    public function writeCsv(
        mixed $output,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?string $stage,
        ?string $orderId,
    ): void {
        fwrite($output, "\xEF\xBB\xBF");
        fwrite($output, $this->csvLine(self::CSV_HEADER));

        $this->baseQuery($startDate, $endDate, $stage, $orderId)
            ->with([
                'order' => fn ($query) => $query->withTrashed()->with('customer:id,code,name'),
                'createdBy:id,name,role',
            ])
            ->orderByDesc('log_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->chunk(500, function ($logs) use ($output): void {
                foreach ($logs as $log) {
                    fwrite($output, $this->csvLine($this->csvRow($log)));
                }
            });
    }

    /**
     * @param  Builder<ProductionLog>  $base
     * @return array<string, mixed>
     */
    private function summary(Builder $base): array
    {
        $row = (clone $base)
            ->selectRaw('COALESCE(SUM(output_qty), 0) as total_output')
            ->selectRaw('COALESCE(SUM(reject_qty), 0) as total_reject')
            ->selectRaw('COALESCE(SUM(scrap_qty), 0) as total_scrap')
            ->selectRaw('COUNT(DISTINCT production_order_id) as orders_logged')
            ->selectRaw('COUNT(*) as logs_count')
            ->selectRaw('COUNT(DISTINCT log_date) as days_count')
            ->first();

        $output = (int) ($row->total_output ?? 0);
        $reject = (int) ($row->total_reject ?? 0);
        $scrap = (int) ($row->total_scrap ?? 0);

        return [
            'total_output' => $output,
            'total_reject' => $reject,
            'total_scrap' => $scrap,
            'reject_ratio' => $this->ratio($reject, $output + $reject + $scrap),
            'scrap_ratio' => $this->ratio($scrap, $output + $reject + $scrap),
            'orders_logged' => (int) ($row->orders_logged ?? 0),
            'logs_count' => (int) ($row->logs_count ?? 0),
            'days_count' => (int) ($row->days_count ?? 0),
        ];
    }

    /**
     * @param  Builder<ProductionLog>  $base
     * @return array<int, array<string, mixed>>
     */
    private function daily(Builder $base): array
    {
        $rows = (clone $base)
            ->selectRaw('log_date')
            ->selectRaw('COALESCE(SUM(output_qty), 0) as output_qty')
            ->selectRaw('COALESCE(SUM(reject_qty), 0) as reject_qty')
            ->selectRaw('COALESCE(SUM(scrap_qty), 0) as scrap_qty')
            ->selectRaw('COUNT(*) as logs_count')
            ->groupBy('log_date')
            ->orderBy('log_date')
            ->get();

        return $rows->map(function ($row): array {
            $output = (int) $row->output_qty;
            $reject = (int) $row->reject_qty;
            $scrap = (int) $row->scrap_qty;

            return [
                'date' => substr((string) $row->log_date, 0, 10),
                'output_qty' => $output,
                'reject_qty' => $reject,
                'scrap_qty' => $scrap,
                'reject_ratio' => $this->ratio($reject, $output + $reject + $scrap),
                'scrap_ratio' => $this->ratio($scrap, $output + $reject + $scrap),
                'logs_count' => (int) $row->logs_count,
            ];
        })->all();
    }

    /**
     * @param  Builder<ProductionLog>  $base
     * @return array<int, array<string, mixed>>
     */
    private function stages(Builder $base): array
    {
        $rows = (clone $base)
            ->selectRaw('stage')
            ->selectRaw('COALESCE(SUM(output_qty), 0) as output_qty')
            ->selectRaw('COALESCE(SUM(reject_qty), 0) as reject_qty')
            ->selectRaw('COALESCE(SUM(scrap_qty), 0) as scrap_qty')
            ->selectRaw('COUNT(*) as logs_count')
            ->groupBy('stage')
            ->get();

        $stats = [];

        foreach ($rows as $row) {
            $stats[$this->statusValue($row->stage)] = [
                (int) $row->output_qty,
                (int) $row->reject_qty,
                (int) $row->scrap_qty,
                (int) $row->logs_count,
            ];
        }

        return array_map(function (OrderStatus $stage) use ($stats): array {
            [$output, $reject, $scrap, $logs] = $stats[$stage->value] ?? [0, 0, 0, 0];
            $accounted = $output + $reject + $scrap;

            return [
                'stage' => $stage->value,
                'output_qty' => $output,
                'reject_qty' => $reject,
                'scrap_qty' => $scrap,
                'reject_ratio' => $this->ratio($reject, $accounted),
                'scrap_ratio' => $this->ratio($scrap, $accounted),
                'logs_count' => $logs,
            ];
        }, self::STAGE_ORDER);
    }

    /**
     * @param  Builder<ProductionLog>  $base
     * @return array<string, mixed>
     */
    private function logs(Builder $base, int $page, int $pageSize): array
    {
        $total = (clone $base)->count();

        $logs = (clone $base)
            ->with([
                'order' => fn ($query) => $query->withTrashed()->with('customer:id,code,name'),
                'createdBy:id,name,role',
            ])
            ->orderByDesc('log_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'items' => $logs->map(fn (ProductionLog $log): array => $this->logItem($log))->all(),
            'total' => (int) $total,
            'page' => $page,
            'page_size' => $pageSize,
            'total_pages' => $total > 0 ? intdiv($total + $pageSize - 1, $pageSize) : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function logItem(ProductionLog $log): array
    {
        $order = $log->order;
        $customer = $order?->customer;
        $output = $log->output_qty;
        $reject = $log->reject_qty;
        $scrap = $log->scrap_qty;
        $accounted = $output + $reject + $scrap;

        return [
            'id' => $log->id,
            'order_id' => $order?->id,
            'order_code' => $order?->code,
            'customer' => $customer === null
                ? null
                : [
                    'id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                ],
            'stage' => $log->stage->value,
            'log_date' => $log->log_date->toDateString(),
            'output_qty' => $output,
            'reject_qty' => $reject,
            'scrap_qty' => $scrap,
            'reject_ratio' => $this->ratio($reject, $accounted),
            'scrap_ratio' => $this->ratio($scrap, $accounted),
            'notes' => $log->notes,
            'created_by' => $log->createdBy === null
                ? null
                : [
                    'id' => $log->createdBy->id,
                    'name' => $log->createdBy->name,
                    'role' => $log->createdBy->role->value,
                ],
            'created_at' => $log->created_at?->toIso8601String(),
            'order_status' => $order?->status->value,
            'order_archived' => $order?->trashed() ?? false,
        ];
    }

    /**
     * @return array<int, string|int>
     */
    private function csvRow(ProductionLog $log): array
    {
        $order = $log->order;
        $customer = $order?->customer;
        $output = $log->output_qty;
        $reject = $log->reject_qty;
        $scrap = $log->scrap_qty;
        $accounted = $output + $reject + $scrap;

        return [
            $log->log_date->toDateString(),
            $this->csvText($order?->code),
            $this->csvText($customer?->name ?? '-'),
            $this->csvText($this->stageLabel($log->stage)),
            $output,
            $reject,
            $scrap,
            $this->formatRatio($this->ratio($reject, $accounted)),
            $this->formatRatio($this->ratio($scrap, $accounted)),
            $this->csvText($order === null ? '-' : $this->statusLabel($order->status)),
            $order?->trashed() ? 'Ya' : 'Tidak',
            $this->csvText($log->notes),
            $this->csvText($log->createdBy?->name ?? '-'),
            $log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '',
        ];
    }

    /**
     * @return Builder<ProductionLog>
     */
    private function baseQuery(
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?string $stage,
        ?string $orderId,
    ): Builder {
        return ProductionLog::query()
            ->whereBetween('log_date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->when(
                $stage !== null,
                fn (Builder $query) => $query->where('stage', $stage),
            )
            ->when(
                $orderId !== null && $orderId !== '',
                fn (Builder $query) => $query->where('production_order_id', $orderId),
            );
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

    private function formatRatio(float $value): string
    {
        return number_format($value, 2, ',', '');
    }

    private function csvText(?string $value): string
    {
        $text = $value ?? '';

        if ($text !== '' && strpbrk($text[0], "=+-@\t\r") !== false) {
            return "'{$text}";
        }

        return $text;
    }

    /**
     * @param  array<int, string|int>  $fields
     */
    private function csvLine(array $fields): string
    {
        $cells = array_map(function (string|int $field): string {
            $text = (string) $field;

            if (strpbrk($text, ";\"\r\n") !== false) {
                return '"'.str_replace('"', '""', $text).'"';
            }

            return $text;
        }, $fields);

        return implode(';', $cells)."\r\n";
    }

    private function stageLabel(OrderStatus $stage): string
    {
        return match ($stage) {
            OrderStatus::Cutting => 'Cutting',
            OrderStatus::Jahit => 'Jahit',
            OrderStatus::Finishing => 'Finishing',
            OrderStatus::Qc => 'QC',
            default => $stage->value,
        };
    }

    private function statusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Menunggu => 'Menunggu',
            OrderStatus::Cutting => 'Cutting',
            OrderStatus::Jahit => 'Jahit',
            OrderStatus::Finishing => 'Finishing',
            OrderStatus::Qc => 'QC',
            OrderStatus::Selesai => 'Selesai',
            OrderStatus::Dibatalkan => 'Dibatalkan',
        };
    }

    private function statusValue(mixed $value): string
    {
        return $value instanceof OrderStatus ? $value->value : (string) $value;
    }
}
