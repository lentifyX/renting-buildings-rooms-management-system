<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardMetricsService;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __invoke(AdminDashboardMetricsService $metrics): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Dashboard metrics retrieved.',
            'data' => $metrics->getMetrics(),
        ]);
    }
}
