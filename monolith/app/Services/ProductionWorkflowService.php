<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\ProductionOrderRuleException;
use App\Models\OrderStatusHistory;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mesin status produksi: matriks transisi, otorisasi peran, dan log tahap.
 *
 * Seluruh penulisan dilakukan di dalam transaksi dengan baris order dikunci
 * agar dua permintaan bersamaan tidak dapat melompati tahap yang sama.
 */
class ProductionWorkflowService
{
    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'cutting' => 'Cutting',
        'jahit' => 'Jahit',
        'finishing' => 'Finishing',
        'qc' => 'QC',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * @var list<UserRole>
     */
    private const FORWARD_ROLES = [UserRole::Admin, UserRole::Operator];

    /**
     * @var list<UserRole>
     */
    private const QC_ROLES = [UserRole::Admin, UserRole::Qc];

    /**
     * @var list<UserRole>
     */
    private const ADMIN_ONLY = [UserRole::Admin];

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        'menunggu' => ['cutting', 'dibatalkan'],
        'cutting' => ['jahit', 'dibatalkan'],
        'jahit' => ['finishing', 'dibatalkan'],
        'finishing' => ['qc', 'dibatalkan'],
        'qc' => ['selesai', 'jahit', 'finishing', 'dibatalkan'],
        'selesai' => [],
        'dibatalkan' => [],
    ];

    /**
     * @var array<string, list<UserRole>>
     */
    private const TRANSITION_ROLES = [
        'menunggu:cutting' => self::FORWARD_ROLES,
        'menunggu:dibatalkan' => self::FORWARD_ROLES,
        'cutting:jahit' => self::FORWARD_ROLES,
        'cutting:dibatalkan' => self::ADMIN_ONLY,
        'jahit:finishing' => self::FORWARD_ROLES,
        'jahit:dibatalkan' => self::ADMIN_ONLY,
        'finishing:qc' => self::FORWARD_ROLES,
        'finishing:dibatalkan' => self::ADMIN_ONLY,
        'qc:selesai' => self::QC_ROLES,
        'qc:jahit' => self::QC_ROLES,
        'qc:finishing' => self::QC_ROLES,
        'qc:dibatalkan' => self::ADMIN_ONLY,
    ];

    /**
     * @var list<string>
     */
    private const NOTES_REQUIRED = [
        'menunggu:dibatalkan',
        'cutting:dibatalkan',
        'jahit:dibatalkan',
        'finishing:dibatalkan',
        'qc:dibatalkan',
        'qc:jahit',
        'qc:finishing',
    ];

    /**
     * @var array<string, list<UserRole>>
     */
    private const LOG_ROLES = [
        'cutting' => self::FORWARD_ROLES,
        'jahit' => self::FORWARD_ROLES,
        'finishing' => self::FORWARD_ROLES,
        'qc' => self::QC_ROLES,
    ];

    public function __construct(
        private readonly ProductionOrderService $orders,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function transitionOrder(string $orderId, array $data, User $actor): ProductionOrder
    {
        return DB::transaction(function () use ($orderId, $data, $actor): ProductionOrder {
            $order = $this->orders->findActiveOrder($orderId, lock: true);

            $fromStatus = $order->status;
            $toStatus = OrderStatus::from((string) $data['to_status']);
            $expected = OrderStatus::from((string) $data['expected_status']);
            $notes = $this->normalizeNotes($data['notes'] ?? null);

            if ($fromStatus->isTerminal()) {
                throw $this->conflict(
                    'Perintah yang sudah selesai atau dibatalkan tidak dapat diubah.',
                );
            }

            if ($expected !== $fromStatus) {
                throw $this->conflict('Status perintah sudah berubah. Muat ulang data.');
            }

            $allowedTargets = self::ALLOWED_TRANSITIONS[$fromStatus->value] ?? [];

            if (! in_array($toStatus->value, $allowedTargets, true)) {
                throw $this->conflict(
                    'Transisi dari '
                    .self::STATUS_LABELS[$fromStatus->value]
                    .' ke '
                    .self::STATUS_LABELS[$toStatus->value]
                    .' tidak diizinkan.',
                );
            }

            $allowedRoles = self::TRANSITION_ROLES["{$fromStatus->value}:{$toStatus->value}"] ?? [];

            if (! in_array($actor->role, $allowedRoles, true)) {
                throw $this->forbidden();
            }

            if (
                in_array("{$fromStatus->value}:{$toStatus->value}", self::NOTES_REQUIRED, true)
                && $notes === null
            ) {
                throw new ProductionOrderRuleException(
                    $toStatus === OrderStatus::Dibatalkan
                        ? 'Alasan wajib diisi untuk membatalkan perintah.'
                        : 'Alasan wajib diisi untuk mengembalikan order.',
                    422,
                    'notes',
                );
            }

            if (
                $toStatus !== OrderStatus::Dibatalkan
                && in_array($fromStatus, ProductionMetrics::loggableStatuses(), true)
            ) {
                $accounting = ProductionMetrics::currentStageAccounting($order);

                if ($accounting['input_qty'] > 0 && ! $accounting['has_log']) {
                    throw $this->conflict(
                        'Catat minimal satu log tahap '
                        .self::STATUS_LABELS[$fromStatus->value]
                        .' sebelum melanjutkan.',
                    );
                }

                if ($accounting['input_qty'] > 0 && ! $accounting['is_complete']) {
                    throw $this->conflict(
                        'Akuntansi tahap '
                        .self::STATUS_LABELS[$fromStatus->value]
                        .' belum lengkap: output + reject + scrap baru '
                        .$accounting['accounted_qty']
                        .' dari '
                        .$accounting['input_qty']
                        .' pcs.',
                    );
                }

                if (
                    $fromStatus === OrderStatus::Qc
                    && in_array($toStatus, ProductionMetrics::reworkTargets(), true)
                    && $accounting['reject_qty'] <= 0
                ) {
                    throw $this->conflict(
                        'Rework hanya dapat dilakukan bila ada reject QC yang dapat diperbaiki.',
                    );
                }
            }

            if ($toStatus === OrderStatus::Selesai) {
                $outputQty = ProductionMetrics::finalOutputQty($order);

                if ($outputQty <= 0) {
                    throw $this->conflict(
                        'Output final masih nol. Selesaikan produksi atau batalkan perintah.',
                    );
                }

                $lossQty = ProductionMetrics::completionLossQty($order);

                if ($lossQty > 0 && $notes === null) {
                    throw new ProductionOrderRuleException(
                        "Alasan wajib diisi karena ada kehilangan {$lossQty} pcs dari total order.",
                        422,
                        'notes',
                    );
                }
            }

            $now = Carbon::now();
            $order->status = $toStatus;

            if ($toStatus === OrderStatus::Cutting && $order->started_at === null) {
                $order->started_at = $now;
            }

            if ($toStatus === OrderStatus::Selesai) {
                $order->completed_at = $now;
            }

            $order->save();

            OrderStatusHistory::query()->create([
                'production_order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by_id' => $actor->id,
                'notes' => $notes ?? 'Status diubah menjadi '.self::STATUS_LABELS[$toStatus->value].'.',
            ]);

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addProductionLog(string $orderId, array $data, User $actor): ProductionOrder
    {
        return DB::transaction(function () use ($orderId, $data, $actor): ProductionOrder {
            $order = $this->orders->findActiveOrder($orderId, lock: true);
            $currentStatus = $order->status;

            if (! in_array($currentStatus, ProductionMetrics::loggableStatuses(), true)) {
                throw $this->conflict(
                    'Log produksi hanya dapat dicatat saat order berada di tahap produksi aktif.',
                );
            }

            $allowedRoles = self::LOG_ROLES[$currentStatus->value] ?? [];

            if (! in_array($actor->role, $allowedRoles, true)) {
                throw $this->forbidden();
            }

            $today = Carbon::now()->toDateString();
            $logDate = $data['log_date'] ?? null;
            $logDate = is_string($logDate) && $logDate !== '' ? $logDate : $today;

            if ($logDate > $today) {
                throw new ProductionOrderRuleException(
                    'Tanggal log tidak boleh melewati hari ini.',
                    422,
                    'log_date',
                );
            }

            $outputQty = (int) ($data['output_qty'] ?? 0);
            $rejectQty = (int) ($data['reject_qty'] ?? 0);
            $scrapQty = (int) ($data['scrap_qty'] ?? 0);
            $quantity = $outputQty + $rejectQty + $scrapQty;

            if ($quantity <= 0) {
                throw new ProductionOrderRuleException(
                    'Output, reject, dan scrap tidak boleh sama-sama nol.',
                    422,
                    'output_qty',
                );
            }

            if ($rejectQty > 0 && $currentStatus !== OrderStatus::Qc) {
                throw new ProductionOrderRuleException(
                    'Reject hanya dapat dicatat pada tahap QC. '
                    .'Gunakan scrap untuk material yang tidak dapat diperbaiki.',
                    422,
                    'reject_qty',
                );
            }

            $inputQty = ProductionMetrics::currentStageInput($order);

            if ($inputQty <= 0) {
                throw $this->conflict(
                    'Tahap ini tidak memiliki input. Lanjutkan ke tahap berikutnya.',
                );
            }

            $totals = ProductionMetrics::currentStageTotals($order);
            $accounted = $totals['output'] + $totals['reject'] + $totals['scrap'];
            $remaining = max(0, $inputQty - $accounted);

            if ($quantity > $remaining) {
                throw new ProductionOrderRuleException(
                    'Jumlah output, reject, dan scrap melebihi sisa input tahap ini '
                    ."({$remaining} pcs).",
                    422,
                    'output_qty',
                );
            }

            ProductionLog::query()->create([
                'production_order_id' => $order->id,
                'stage' => $currentStatus,
                'log_date' => $logDate,
                'output_qty' => $outputQty,
                'reject_qty' => $rejectQty,
                'scrap_qty' => $scrapQty,
                'notes' => $this->normalizeNotes($data['notes'] ?? null),
                'created_by_id' => $actor->id,
            ]);

            return $order;
        });
    }

    public function statusLabel(OrderStatus $status): string
    {
        return self::STATUS_LABELS[$status->value];
    }

    private function conflict(string $message): ProductionOrderRuleException
    {
        return new ProductionOrderRuleException($message, 409, 'status');
    }

    private function forbidden(): ProductionOrderRuleException
    {
        return new ProductionOrderRuleException(
            'Anda tidak memiliki akses untuk aksi ini.',
            403,
            'status',
        );
    }

    private function normalizeNotes(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : $normalized;
    }
}
