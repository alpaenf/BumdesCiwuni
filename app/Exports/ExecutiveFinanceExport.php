<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExecutiveFinanceExport implements FromView, ShouldAutoSize, WithDrawings, WithTitle
{
    use WithLogo;

    public function __construct(
        private array $reportData
    ) {}

    public function title(): string
    {
        return 'Rekap Keuangan BUMDes';
    }

    public function view(): View
    {
        return view('exports.executive.laporan-keuangan', array_merge($this->reportData, [
            'isExcel' => true,
        ]));
    }
}
