<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Executive\ExecutiveDashboardService;
use App\Services\Executive\ExecutiveUnitDashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExecDashboardController extends Controller
{
    public function index(Request $request, ExecutiveDashboardService $dashboardService): Response
    {
        return Inertia::render('Portal/ExecDashboard', $dashboardService->build($request));
    }

    public function unitDashboard(Request $request, string $slug, ExecutiveUnitDashboardService $unitDashboardService): Response
    {
        return Inertia::render('Portal/UnitDashboard', $unitDashboardService->build($request, $slug));
    }
}
