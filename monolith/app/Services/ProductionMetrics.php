<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use Carbon\CarbonInterface;

/**
 * Metrik siklus tahap produksi.
 *
 * Kelas ini hanya membaca relationship yang sudah dimuat. Tidak ada query
 * database di sini agar dapat dipakai bersama oleh service order dan workflow.
 *
 * Aturan kuantitas:
 *
 * - Input tahap pertama adalah total kuantitas order.
 * - Transisi normal hanya meneruskan output tahap sebelumnya.
 * - Rework dari QC memakai reject QC sebagai input tahap tujuan.
 * - Sebelum keluar tahap, output + reject + scrap = input.
 * - Hanya QC yang boleh mencatat reject; scrap berlaku di semua tahap.
 */
class ProductionMetrics
{
    /**
     * @return array<int, OrderStatus>
     */
    public static function activeStatuses(): array
    {
        return [
            OrderStatus::Menunggu,
            OrderStatus::Cutting,
            OrderStatus::Jahit,
            OrderStatus::Finishing,
            OrderStatus::Qc,
        ];
    }

    /**
     * @return array<int, OrderStatus>
     */
    public static function loggableStatuses(): array
    {
        return OrderStatus::activeStages();
    }

    /**
     * @return array<int, OrderStatus>
     */
    public static function reworkTargets(): array
    {
        return [OrderStatus::Jahit, OrderStatus::Finishing];
    }

    /**
     * History terakhir yang masuk ke status sekarang.
     *
     * Siklus dimulai dari peristiwa ini; jika tidak tersedia, fallback ke
     * waktu pembuatan order.
     */
    public static function currentCycleEntry(ProductionOrder $order): ?OrderStatusHistory
    {
        foreach ($order->statusHistory->reverse() as $history) {
            if ($history->to_status === $order->status) {
                return $history;
            }
        }

        return null;
    }

    /**
     * Waktu mulai siklus tahap saat ini.
     */
    public static function currentCycleStartedAt(ProductionOrder $order): ?CarbonInterface
    {
        return self::currentCycleEntry($order)?->created_at ?? $order->created_at;
    }

    /**
     * Ambil history terakhir yang masuk ke status tertentu.
     *
     * Batas `$before` memakai pasangan waktu + id. Kolom timestamp MySQL dan
     * SQLite tidak menyimpan mikrodetik, sehingga id UUIDv7 dipakai sebagai
     * pemecah seri agar dua peristiwa dalam detik yang sama tetap terurut.
     */
    public static function lastHistoryTo(
        ProductionOrder $order,
        OrderStatus $status,
        ?CarbonInterface $before = null,
        ?string $beforeId = null,
    ): ?OrderStatusHistory {
        foreach ($order->statusHistory->reverse() as $history) {
            if ($history->to_status !== $status) {
                continue;
            }

            if ($before !== null) {
                if ($history->created_at->gt($before)) {
                    continue;
                }

                if (
                    $beforeId !== null
                    && $history->created_at->equalTo($before)
                    && strcmp((string) $history->id, $beforeId) > 0
                ) {
                    continue;
                }
            }

            return $history;
        }

        return null;
    }

    /**
     * Ambil log satu tahap pada rentang siklus tertentu.
     *
     * Rentang memakai pasangan waktu + id agar peristiwa dalam detik yang
     * sama tidak bocor ke siklus berikutnya.
     *
     * @return array<int, ProductionLog>
     */
    public static function cycleLogs(
        ProductionOrder $order,
        OrderStatus $status,
        ?CarbonInterface $startedAt,
        ?string $startedId = null,
        ?CarbonInterface $endedAt = null,
        ?string $endedId = null,
    ): array {
        $logs = [];

        foreach ($order->productionLogs as $log) {
            if ($log->stage !== $status) {
                continue;
            }

            if ($startedAt !== null) {
                if ($log->created_at->lt($startedAt)) {
                    continue;
                }

                if (
                    $startedId !== null
                    && $log->created_at->equalTo($startedAt)
                    && strcmp((string) $log->id, $startedId) < 0
                ) {
                    continue;
                }
            }

            if ($endedAt !== null) {
                if ($log->created_at->gt($endedAt)) {
                    continue;
                }

                if (
                    $endedId !== null
                    && $log->created_at->equalTo($endedAt)
                    && strcmp((string) $log->id, $endedId) > 0
                ) {
                    continue;
                }
            }

            $logs[] = $log;
        }

        return $logs;
    }

    /**
     * @return array<int, ProductionLog>
     */
    public static function currentStageLogs(ProductionOrder $order): array
    {
        $entry = self::currentCycleEntry($order);

        return self::cycleLogs(
            $order,
            $order->status,
            $entry?->created_at ?? $order->created_at,
            $entry?->id,
        );
    }

    /**
     * Hitung input siklus tahap saat ini sesuai asal transisinya.
     */
    public static function currentStageInput(ProductionOrder $order): int
    {
        if (! in_array($order->status, self::loggableStatuses(), true)) {
            return 0;
        }

        $entry = self::lastHistoryTo($order, $order->status);
        if ($entry === null || $entry->from_status === null || $entry->from_status === OrderStatus::Menunggu) {
            // Tahap pertama selalu memakai total kuantitas order.
            return $order->total_quantity;
        }

        if (
            in_array($order->status, self::reworkTargets(), true)
            && $entry->from_status === OrderStatus::Qc
        ) {
            $qcEntry = self::lastHistoryTo(
                $order,
                OrderStatus::Qc,
                $entry->created_at,
                $entry->id,
            );
            $qcLogs = self::cycleLogs(
                $order,
                OrderStatus::Qc,
                $qcEntry?->created_at ?? $order->created_at,
                $qcEntry?->id,
                $entry->created_at,
                $entry->id,
            );

            return array_sum(array_map(
                fn (ProductionLog $log): int => $log->reject_qty,
                $qcLogs,
            ));
        }

        $sourceEntry = self::lastHistoryTo(
            $order,
            $entry->from_status,
            $entry->created_at,
            $entry->id,
        );
        if ($sourceEntry === null) {
            // Fallback untuk data lama tanpa history sumber yang lengkap.
            return $order->total_quantity;
        }

        $sourceLogs = self::cycleLogs(
            $order,
            $entry->from_status,
            $sourceEntry->created_at,
            $sourceEntry->id,
            $entry->created_at,
            $entry->id,
        );

        return array_sum(array_map(
            fn (ProductionLog $log): int => $log->output_qty,
            $sourceLogs,
        ));
    }

    /**
     * @return array{output: int, reject: int, scrap: int}
     */
    public static function currentStageTotals(ProductionOrder $order): array
    {
        $output = 0;
        $reject = 0;
        $scrap = 0;

        foreach (self::currentStageLogs($order) as $log) {
            $output += $log->output_qty;
            $reject += $log->reject_qty;
            $scrap += $log->scrap_qty;
        }

        return [
            'output' => $output,
            'reject' => $reject,
            'scrap' => $scrap,
        ];
    }

    /**
     * @return array{
     *     input_qty: int,
     *     output_qty: int,
     *     reject_qty: int,
     *     scrap_qty: int,
     *     accounted_qty: int,
     *     remaining_qty: int,
     *     has_log: bool,
     *     is_complete: bool,
     *     progress: int
     * }
     */
    public static function currentStageAccounting(ProductionOrder $order): array
    {
        $input = self::currentStageInput($order);
        $totals = self::currentStageTotals($order);
        $accounted = $totals['output'] + $totals['reject'] + $totals['scrap'];

        return [
            'input_qty' => $input,
            'output_qty' => $totals['output'],
            'reject_qty' => $totals['reject'],
            'scrap_qty' => $totals['scrap'],
            'accounted_qty' => $accounted,
            'remaining_qty' => max(0, $input - $accounted),
            'has_log' => $accounted > 0,
            'is_complete' => $input > 0 && $accounted === $input,
            'progress' => self::progress($input, $totals['output']),
        ];
    }

    /**
     * Hitung progress tahap berjalan, bukan progress seluruh order.
     */
    public static function stageProgress(ProductionOrder $order): int
    {
        if ($order->status === OrderStatus::Selesai) {
            return 100;
        }

        if ($order->status === OrderStatus::Menunggu || $order->status === OrderStatus::Dibatalkan) {
            return 0;
        }

        return self::currentStageAccounting($order)['progress'];
    }

    /**
     * Total output final dari seluruh siklus QC.
     */
    public static function finalOutputQty(ProductionOrder $order): int
    {
        $total = 0;

        foreach ($order->productionLogs as $log) {
            if ($log->stage === OrderStatus::Qc) {
                $total += $log->output_qty;
            }
        }

        return $total;
    }

    /**
     * Selisih total order dengan output final yang sudah diterima QC.
     */
    public static function completionLossQty(ProductionOrder $order): int
    {
        return max(0, $order->total_quantity - self::finalOutputQty($order));
    }

    /**
     * Progress output terhadap input dengan pembulatan setengah ke bilangan
     * genap agar sama dengan Python `round()`.
     */
    private static function progress(int $input, int $output): int
    {
        if ($input <= 0) {
            return 0;
        }

        $value = $output * 100 / $input;
        $floor = floor($value);
        $fraction = $value - $floor;

        if ($fraction > 0.5) {
            $rounded = (int) $floor + 1;
        } elseif ($fraction < 0.5) {
            $rounded = (int) $floor;
        } else {
            $rounded = ((int) $floor % 2 === 0)
                ? (int) $floor
                : (int) $floor + 1;
        }

        return min(100, $rounded);
    }
}
