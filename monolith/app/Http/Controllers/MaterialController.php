<?php

namespace App\Http\Controllers;

use App\Enums\ActiveFilter;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Exceptions\MaterialRuleException;
use App\Http\Requests\Materials\StoreMaterialRequest;
use App\Http\Requests\Materials\StoreStockMovementRequest;
use App\Http\Requests\Materials\UpdateMaterialRequest;
use App\Models\Material;
use App\Models\StockMovement;
use App\Services\MaterialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MaterialController extends Controller
{
    public function index(Request $request, MaterialService $service): InertiaResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_size' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
            'category' => ['sometimes', 'nullable', 'string', 'max:80'],
            'stock_status' => ['sometimes', 'nullable', Rule::enum(StockStatus::class)],
            'low_stock' => ['sometimes', 'nullable', 'boolean'],
            'active' => ['sometimes', 'nullable', Rule::enum(ActiveFilter::class)],
        ]);

        $active = $validated['active'] ?? null;
        $active = $active === null || $active === ''
            ? ActiveFilter::Aktif
            : ActiveFilter::from((string) $active);
        $stockStatus = $validated['stock_status'] ?? null;
        $stockStatus = $stockStatus === null || $stockStatus === ''
            ? null
            : StockStatus::from((string) $stockStatus);

        $materials = $service->listMaterials(
            $active,
            $validated['search'] ?? null,
            $validated['category'] ?? null,
            $stockStatus,
            (bool) ($validated['low_stock'] ?? false),
            (int) ($validated['page'] ?? 1),
            (int) ($validated['page_size'] ?? 10),
        );

        $materials->through(fn (Material $material): array => [
            ...$service->summaryPayload($material),
            'movement_count' => (int) ($material->movements_count ?? 0),
        ]);

        return Inertia::render('Materials/Index', [
            'materials' => [
                'items' => $materials->items(),
                'total' => $materials->total(),
                'page' => $materials->currentPage(),
                'page_size' => $materials->perPage(),
                'total_pages' => $materials->lastPage(),
                'summary' => $service->inventorySummary(),
            ],
            'filters' => [
                'search' => $validated['search'] ?? '',
                'active' => $active->value,
                'category' => $validated['category'] ?? null,
                'stock_status' => $stockStatus?->value,
                'low_stock' => (bool) ($validated['low_stock'] ?? false),
                'page' => $materials->currentPage(),
                'page_size' => $materials->perPage(),
            ],
        ]);
    }

    public function store(
        StoreMaterialRequest $request,
        MaterialService $service,
    ): RedirectResponse|JsonResponse {
        try {
            $material = $service->createMaterial(
                $request->validated(),
                $request->user(),
            );
        } catch (MaterialRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        if ($request->expectsJson()) {
            return response()->json($service->detailPayload($material), 201);
        }

        return redirect()
            ->route('materials.index')
            ->with('success', 'Bahan ditambahkan')
            ->with('toast', [
                'title' => 'Bahan ditambahkan',
                'description' => "{$material->sku} tersimpan dengan stok "
                    ."{$material->stock_qty} {$material->unit}.",
                'variant' => 'success',
            ]);
    }

    public function show(
        Request $request,
        Material $material,
        MaterialService $service,
    ): InertiaResponse {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_size' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'movement_type' => [
                'sometimes',
                'nullable',
                Rule::enum(StockMovementType::class),
            ],
        ]);

        $movementType = $validated['movement_type'] ?? null;
        $movementType = $movementType === null || $movementType === ''
            ? null
            : StockMovementType::from((string) $movementType);

        $movements = $service->listMovements(
            $material,
            $movementType,
            (int) ($validated['page'] ?? 1),
            (int) ($validated['page_size'] ?? 8),
        );

        return Inertia::render('Materials/Show', [
            'material' => $service->detailPayload($material),
            'movements' => [
                'items' => array_map(
                    fn (StockMovement $movement): array => $service->movementPayload($movement),
                    $movements->items(),
                ),
                'total' => $movements->total(),
                'page' => $movements->currentPage(),
                'page_size' => $movements->perPage(),
                'total_pages' => $movements->lastPage(),
            ],
            'filters' => [
                'movement_type' => $movementType?->value,
                'page' => $movements->currentPage(),
                'page_size' => $movements->perPage(),
            ],
        ]);
    }

    public function update(
        UpdateMaterialRequest $request,
        Material $material,
        MaterialService $service,
    ): RedirectResponse|JsonResponse {
        $data = $request->validated();
        $wasActive = $material->is_active;
        $onlyActive = array_keys($data) === ['is_active'];

        try {
            $saved = $service->updateMaterial($material, $data);
        } catch (MaterialRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        if ($request->expectsJson()) {
            return response()->json($service->detailPayload($saved));
        }

        $activating = $onlyActive && (bool) $data['is_active'];

        if ($onlyActive && $activating !== $wasActive) {
            return redirect()
                ->back()
                ->with('success', $activating ? 'Bahan diaktifkan' : 'Bahan dinonaktifkan')
                ->with('toast', [
                    'title' => $activating ? 'Bahan diaktifkan' : 'Bahan dinonaktifkan',
                    'description' => $activating
                        ? "{$saved->sku} dapat menerima mutasi stok kembali."
                        : "{$saved->sku} tidak dapat menerima mutasi sampai diaktifkan kembali.",
                    'variant' => 'success',
                ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Bahan diperbarui')
            ->with('toast', [
                'title' => 'Bahan diperbarui',
                'description' => "{$saved->sku} berhasil disimpan.",
                'variant' => 'success',
            ]);
    }

    public function storeMovement(
        StoreStockMovementRequest $request,
        Material $material,
        MaterialService $service,
    ): RedirectResponse|JsonResponse {
        try {
            $movement = $service->recordMovement(
                $material,
                $request->validated(),
                $request->user(),
            );
        } catch (MaterialRuleException $exception) {
            return $this->ruleFailure($request, $exception);
        }

        if ($request->expectsJson()) {
            return response()->json($service->movementPayload($movement), 201);
        }

        $type = $movement->movement_type;

        return redirect()
            ->back()
            ->with('success', 'Mutasi stok tercatat')
            ->with('toast', [
                'title' => 'Mutasi stok tercatat',
                'description' => $this->movementLabel($type).' '
                    .$this->quantityLabel($movement->quantity)
                    ." {$material->unit} · saldo "
                    .$this->quantityLabel($movement->stock_after)
                    ." {$material->unit}.",
                'variant' => 'success',
            ]);
    }

    private function ruleFailure(
        Request $request,
        MaterialRuleException $exception,
    ): JsonResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'detail' => $exception->getMessage(),
                'message' => $exception->getMessage(),
                'errors' => [
                    $exception->field => [$exception->getMessage()],
                ],
            ], $exception->status);
        }

        throw ValidationException::withMessages([
            $exception->field => $exception->getMessage(),
        ]);
    }

    private function movementLabel(StockMovementType $type): string
    {
        return match ($type) {
            StockMovementType::Masuk => 'Stok Masuk',
            StockMovementType::Keluar => 'Stok Keluar',
            StockMovementType::Penyesuaian => 'Penyesuaian',
        };
    }

    private function quantityLabel(float|int|string|null $value): string
    {
        $formatted = number_format((float) ($value ?? 0), 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
