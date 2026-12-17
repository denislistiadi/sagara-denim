<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        DashboardService $service,
    ): InertiaResponse|JsonResponse {
        $dashboard = $service->build();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($dashboard, options: JSON_PRESERVE_ZERO_FRACTION);
        }

        return Inertia::render('Dashboard/Index', [
            'dashboard' => $dashboard,
        ]);
    }
}
