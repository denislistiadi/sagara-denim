<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Exceptions\ProductionOrderRuleException;
use App\Http\Requests\Orders\StoreProductionLogRequest;
use App\Http\Requests\Orders\StoreProductionOrderRequest;
use App\Http\Requests\Orders\UpdateProductionOrderRequest;
use App\Http\Requests\Orders\UpdateProductionOrderStatusRequest;
use App\Models\ProductionOrder;
use App\Services\ProductionOrderService;
use App\Services\ProductionWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductionOrderController extends Controller
{
    public function index(Request $request, ProductionOrderService $service): InertiaResponse|JsonResponse
    {
        $validated = $this->validateListFilters($request);
        $status = $this->orderStatus($validated['status'] ?? null);
        $priority = $this->priority($validated['priority'] ?? null);

        // Halaman web selalu memakai 6 baris seperti sumber React; API tetap
        // memakai default 10 agar kontrak backend tidak berubah.
        $isApi = $request->expectsJson() && ! $request->header('X-Inertia');
        $defaultPageSize = $isApi ? 10 : 6;

        $orders = $service->listOrders(
            $validated['search'] ?? null,
            $status,
            $priority,
            $validated['customer_id'] ?? null,
            (int) ($validated['page'] ?? 1),
            (int) ($validated['page_size'] ?? $defaultPageSize),
        );

        $payload = [
            'items' => array_map(
                fn (ProductionOrder $order): array => $service->listItemPayload($order),
                $orders->items(),
            ),
            'total' => $orders->total(),
            'page' => $orders->currentPage(),
            'page_size' => $orders->perPage(),
            'total_pages' => $orders->lastPage(),
        ];

        $filters = [
            'search' => $validated['search'] ?? '',
            'status' => $status?->value,
            'priority' => $priority?->value,
            'customer_id' => $validated['customer_id'] ?? null,
            'page' => $orders->currentPage(),
            'page_size' => $orders->perPage(),
        ];

        if ($isApi) {
            return response()->json([
                ...$payload,
                'filters' => $filters,
            ]);
        }

        return Inertia::render('Orders/Index', [
            'orders' => $payload,
            'filters' => $filters,
        ]);
    }

    public function queue(Request $request, ProductionOrderService $service): InertiaResponse|JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
            'priority' => ['sometimes', 'nullable', Rule::enum(Priority::class)],
            'limit_per_stage' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        $priority = $this->priority($validated['priority'] ?? null);
        $limitPerStage = (int) ($validated['limit_per_stage'] ?? 6);

        $payload = $service->queuePayload(
            $validated['search'] ?? null,
            $priority,
            $limitPerStage,
        );

        $filters = [
            'search' => $validated['search'] ?? '',
            'priority' => $priority?->value,
            'limit_per_stage' => $limitPerStage,
        ];

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                ...$payload,
                'filters' => $filters,
            ]);
        }

        return Inertia::render('Queue/Index', [
            'queue' => $payload,
            'filters' => $filters,
        ]);
    }

    public function store(
        StoreProductionOrderRequest $request,
        ProductionOrderService $service,
    ): RedirectResponse|JsonResponse {
        try {
            $order = $service->createOrder($request->validated(), $request->user());
        } catch (ProductionOrderRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        $detail = $service->detailPayloadById($order->id);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($detail, 201);
        }

        return redirect()
            ->back()
            ->with('success', 'Perintah produksi dibuat')
            ->with('toast', [
                'title' => 'Perintah produksi dibuat',
                'description' => "{$detail['code']} tersimpan dengan {$detail['item_count']} model.",
                'variant' => 'success',
            ]);
    }

    public function show(
        Request $request,
        string $order,
        ProductionOrderService $service,
    ): InertiaResponse|JsonResponse {
        try {
            $detail = $service->detailPayloadById($order);
        } catch (ProductionOrderRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($detail);
        }

        return Inertia::render('Orders/Show', [
            'order' => $detail,
        ]);
    }

    public function update(
        UpdateProductionOrderRequest $request,
        string $order,
        ProductionOrderService $service,
    ): RedirectResponse|JsonResponse {
        try {
            $saved = $service->updateOrder($order, $request->validated());
        } catch (ProductionOrderRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        $detail = $service->detailPayloadById($saved->id);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($detail);
        }

        return redirect()
            ->back()
            ->with('success', 'Perintah produksi diperbarui')
            ->with('toast', [
                'title' => 'Perintah produksi diperbarui',
                'description' => "{$detail['code']} berhasil disimpan.",
                'variant' => 'success',
            ]);
    }

    public function updateStatus(
        UpdateProductionOrderStatusRequest $request,
        string $order,
        ProductionOrderService $service,
        ProductionWorkflowService $workflow,
    ): RedirectResponse|JsonResponse {
        try {
            $updated = $workflow->transitionOrder(
                $order,
                $request->validated(),
                $request->user(),
            );
        } catch (ProductionOrderRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        $detail = $service->detailPayloadById($updated->id);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($detail);
        }

        $label = $workflow->statusLabel($updated->status);

        return redirect()
            ->back()
            ->with('success', 'Status produksi diperbarui')
            ->with('toast', [
                'title' => 'Status produksi diperbarui',
                'description' => "{$detail['code']} sekarang berada di tahap {$label}.",
                'variant' => 'success',
            ]);
    }

    public function storeLog(
        StoreProductionLogRequest $request,
        string $order,
        ProductionOrderService $service,
        ProductionWorkflowService $workflow,
    ): RedirectResponse|JsonResponse {
        try {
            $updated = $workflow->addProductionLog(
                $order,
                $request->validated(),
                $request->user(),
            );
        } catch (ProductionOrderRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        $detail = $service->detailPayloadById($updated->id);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($detail, 201);
        }

        return redirect()
            ->back()
            ->with('success', 'Log produksi dicatat')
            ->with('toast', [
                'title' => 'Log produksi dicatat',
                'description' => "{$detail['code']} berhasil diperbarui.",
                'variant' => 'success',
            ]);
    }

    public function destroy(
        Request $request,
        string $order,
        ProductionOrderService $service,
    ): RedirectResponse|JsonResponse {
        try {
            $archived = $service->archiveOrder($order);
        } catch (ProductionOrderRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Perintah produksi berhasil diarsipkan.',
            ]);
        }

        // Dari daftar, kirim URL daftar saat ini agar filter dan halaman tidak
        // hilang. Dari halaman detail, komponen mengirim tujuan daftar.
        $redirectTo = $request->input('redirect_to');
        $target = is_string($redirectTo)
            && str_starts_with($redirectTo, '/')
            && ! str_starts_with($redirectTo, '//')
                ? $redirectTo
                : route('orders.index');

        return redirect($target)
            ->with('success', 'Perintah produksi diarsipkan')
            ->with('toast', [
                'title' => 'Perintah produksi diarsipkan',
                'description' => "{$archived->code} tidak lagi tampil di daftar aktif.",
                'variant' => 'success',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateListFilters(Request $request): array
    {
        return $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_size' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
            'status' => ['sometimes', 'nullable', Rule::enum(OrderStatus::class)],
            'priority' => ['sometimes', 'nullable', Rule::enum(Priority::class)],
            'customer_id' => ['sometimes', 'nullable', 'uuid'],
        ]);
    }

    private function orderStatus(mixed $value): ?OrderStatus
    {
        return is_string($value) && $value !== ''
            ? OrderStatus::from($value)
            : null;
    }

    private function priority(mixed $value): ?Priority
    {
        return is_string($value) && $value !== ''
            ? Priority::from($value)
            : null;
    }

    private function ruleFailure(
        Request $request,
        ProductionOrderRuleException $exception,
    ): JsonResponse {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'detail' => $exception->getMessage(),
                'message' => $exception->getMessage(),
                'errors' => [
                    $exception->field => [$exception->getMessage()],
                ],
            ], $exception->status);
        }

        if ($exception->status === 404) {
            abort(404, $exception->getMessage());
        }

        $errors = [$exception->field => $exception->getMessage()];

        if ($exception->status === 409) {
            // Penanda konflik agar dialog dapat menutup diri dan menampilkan
            // toast "Data sudah berubah" seperti sumber React.
            $errors['conflict'] = $exception->getMessage();
        }

        throw ValidationException::withMessages($errors);
    }
}
