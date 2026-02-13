<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

/**
 * Serves the Quitor queue observability dashboard.
 * Statistics are provided by DashboardService for Blade rendering.
 */
class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    /**
     * Display the dashboard with queue statistics.
     */
    public function index(): View
    {
        $stats = $this->dashboardService->getStats();

        // Pass chart-ready payload to the blade for immediate rendering
        return view('dashboard.index', compact('stats'));
    }
}
