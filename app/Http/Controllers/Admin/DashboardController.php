<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardMetricsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AdminDashboardMetricsService $metrics): View
    {
        $data = $metrics->getMetrics();

        return view('admin.dashboard', [
            'kpis' => $data['kpis'],
            'statusDistribution' => $data['status_distribution'],
            'upcomingReservations' => $data['upcoming_reservations'],
        ]);
    }
}
