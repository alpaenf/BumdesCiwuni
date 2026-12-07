<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithTitle;

class AccountingReportExport implements FromView, ShouldAutoSize, WithDrawings, WithTitle
{
    use WithLogo;

    public function __construct(
        private string $viewName,
        private string $sheetTitle,
        private array $reportData
    ) {}

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }

    public function view(): View
    {
        return view($this->viewName, array_merge($this->reportData, [
            'isExcel' => true,
        ]));
    }
}
