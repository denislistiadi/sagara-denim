<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use App\Services\MaterialService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OptionController extends Controller
{
    public function users(Request $request, UserService $service): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);

        $items = $service->userOptions($validated['search'] ?? null);

        return response()->json([
            'items' => $items,
            'total' => count($items),
        ]);
    }

    public function customers(Request $request, CatalogService $service): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);

        $items = $service->customerOptions($validated['search'] ?? null);

        return response()->json([
            'items' => $items,
            'total' => count($items),
        ]);
    }

    public function products(Request $request, CatalogService $service): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);

        $items = $service->productOptions($validated['search'] ?? null);

        return response()->json([
            'items' => $items,
            'total' => count($items),
        ]);
    }

    public function productionOrders(
        Request $request,
        MaterialService $service,
    ): JsonResponse {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
        ]);

        $items = $service->productionOrderOptions($validated['search'] ?? null);

        return response()->json([
            'items' => $items,
            'total' => count($items),
        ]);
    }
}
