<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Executive\ExecutiveDashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExecEvaluationController extends Controller
{
    public function index(Request $request, ExecutiveDashboardService $dashboardService): Response
    {
        return Inertia::render('Portal/EvaluationIndex', $dashboardService->build($request));
    }
}
