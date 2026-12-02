<?php

namespace App\Http\Controllers\Portal;

use App\Exports\ExecutiveFinanceExport;
use App\Http\Controllers\Controller;
use App\Services\Executive\ExecutiveFinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class ExecFinanceController extends Controller
{
    public function __construct(
        private ExecutiveFinanceService $financeService
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Portal/FinanceReport', $this->financeService->build($request));
    }

    public function exportPdf(Request $request)
    {
        $data = $this->financeService->build($request);
        $slugLabel = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label'] ?? now()->format('Y-m')));

        $pdf = Pdf::loadView('exports.executive.laporan-keuangan', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download("laporan-keuangan-bumdes-{$slugLabel}.pdf");
    }

    public function exportExcel(Request $request)
    {
        $data = $this->financeService->build($request);
        $slugLabel = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label'] ?? now()->format('Y-m')));

        return Excel::download(
            new ExecutiveFinanceExport($data),
            "laporan-keuangan-bumdes-{$slugLabel}.xlsx"
        );
    }
}
