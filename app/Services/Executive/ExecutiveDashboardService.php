<?php

namespace App\Services\Executive;

use App\Models\Unit;
use App\Services\Finance\AccountingDashboardSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExecutiveDashboardService
{
    public function __construct(
        private SimpanPinjamSummaryService $spService,
        private WifiSummaryService $wifiService,
        private KetahananPanganSummaryService $kpService,
        private PerdaganganBesarSummaryService $pbService,
        private ExecutiveFinanceService $financeService,
        private AdministrationInstrumentService $adminService,
        private ExecutiveEvaluationService $evaluationService,
        private AccountingDashboardSyncService $accountingSyncService,
    ) {}

    /**
     * Susun data terintegrasi untuk Dashboard Eksekutif secara murni read-only.
     */
    public function build(Request $request): array
    {
        [$periodMeta, $startDate, $endDate, $prevStart, $prevEnd] = $this->financeService->resolvePeriod($request);

        $units = Unit::orderBy('urutan')->get();
        $allowedSlugs = ['simpan-pinjam', 'wifi', 'ketahanan-pangan', 'perdagangan-besar'];
        $activeUnits = $units->whereIn('slug', $allowedSlugs)->values();
        $unitAktifCount = $activeUnits->where('status', 'aktif')->count();
        $unitEksternalCount = $units->where('tipe', 'external')->where('status', 'aktif')->count();

        // Hitung ringkasan periode aktif untuk 4 unit usaha
        $sp = $this->spService->getSummary($startDate, $endDate);
        $wifi = $this->wifiService->getSummary($startDate, $endDate);
        $kp = $this->kpService->getSummary($startDate, $endDate);
        $pb = $this->pbService->getSummary($startDate, $endDate);

        // Hitung perbandingan periode sebelumnya
        $spPrev = $this->spService->getSummary($prevStart, $prevEnd);
        $wifiPrev = $this->wifiService->getSummary($prevStart, $prevEnd);
        $kpPrev = $this->kpService->getSummary($prevStart, $prevEnd);
        $pbPrev = $this->pbService->getSummary($prevStart, $prevEnd);

        $unitResults = [
            'simpan-pinjam' => $sp,
            'wifi' => $wifi,
            'ketahanan-pangan' => $kp,
            'perdagangan-besar' => $pb,
        ];

        $prevResults = [
            'simpan-pinjam' => $spPrev,
            'wifi' => $wifiPrev,
            'ketahanan-pangan' => $kpPrev,
            'perdagangan-besar' => $pbPrev,
        ];

        $totalPendapatan = 0.0;
        $totalPengeluaran = 0.0;
        $totalSaldoKasTercatat = 0.0;
        $hasAnyPengeluaran = false;
        $hasAnySaldoKas = false;

        foreach ($unitResults as $res) {
            if ($res['data_available']) {
                $totalPendapatan += (float) ($res['pendapatan_periode'] ?? 0);
                if ($res['pengeluaran_periode'] !== null) {
                    $totalPengeluaran += (float) $res['pengeluaran_periode'];
                    $hasAnyPengeluaran = true;
                }
                if ($res['saldo_kas'] !== null) {
                    $totalSaldoKasTercatat += (float) $res['saldo_kas'];
                    $hasAnySaldoKas = true;
                }
            }
        }

        $prevPendapatan = 0.0;
        foreach ($prevResults as $res) {
            if ($res['data_available']) {
                $prevPendapatan += (float) ($res['pendapatan_periode'] ?? 0);
            }
        }

        $pendapatanDeltaPct = $prevPendapatan > 0
            ? round((($totalPendapatan - $prevPendapatan) / $prevPendapatan) * 100, 1)
            : null;

        // Rekapitulasi Keuangan per Unit (Bagian 4.C)
        $financialTable = [
            $this->formatFinancialRow('Unit Simpan Pinjam', 'simpan-pinjam', $sp),
            $this->formatFinancialRow('Unit WiFi', 'wifi', $wifi),
            $this->formatFinancialRow('Unit Ketahanan Pangan', 'ketahanan-pangan', $kp),
            $this->formatFinancialRow('Unit Perdagangan Besar', 'perdagangan-besar', $pb),
        ];

        // Susun array ringkasan unit sesuai tabel `units` (4 unit utama + status aktual)
        $unitCards = $activeUnits->map(function (Unit $unit) use ($unitResults) {
            $res = $unitResults[$unit->slug] ?? [
                'data_available' => false,
                'unavailable_reason' => 'Unit belum terintegrasi.',
                'pendapatan_periode' => null,
                'pengeluaran_periode' => null,
                'laba_rugi_periode' => null,
                'saldo_kas' => null,
                'metrics' => [],
            ];

            return [
                'id' => $unit->id,
                'nama' => $unit->nama_unit,
                'slug' => $unit->slug,
                'icon' => $unit->icon,
                'status' => $unit->status,
                'tipe' => $unit->tipe,
                'data_available' => $res['data_available'],
                'unavailable_reason' => $res['unavailable_reason'] ?? null,
                'pendapatan_periode' => $res['pendapatan_periode'] ?? null,
                'pengeluaran_periode' => $res['pengeluaran_periode'] ?? null,
                'laba_rugi_periode' => $res['laba_rugi_periode'] ?? null,
                'saldo_kas' => $res['saldo_kas'] ?? null,
                'accounting_note' => $res['accounting_note'] ?? null,
                'metrics' => $res['metrics'] ?? [],
                'dashboard_url' => $this->resolveUnitDashboardUrl($unit->slug),
            ];
        })->values();

        // Konsolidasi keuangan, administrasi, dan evaluasi monitoring (semua murni read-only)
        $finance = $this->financeService->buildFromUnitSummaries($periodMeta, $sp, $wifi, $kp, $pb);
        $adminSummary = $this->adminService->getExecutiveSummary();
        $evaluation = $this->evaluationService->buildFromDashboardData(
            $periodMeta,
            $sp,
            $wifi,
            $kp,
            $pb,
            $finance,
            $adminSummary
        );
        $accountingIntegration = $this->accountingSyncService->buildForDashboard(
            $periodMeta,
            $finance['unitRecap'],
            $finance['consolidatedSummary']
        );

        return [
            'period' => $periodMeta,
            'lastUpdated' => now()->translatedFormat('d M Y H:i') . ' WIB',
            'ringkasan' => [
                'unitAktif' => $unitAktifCount,
                'unitTerintegrasi' => collect($unitResults)->where('data_available', true)->count(),
                'unitEksternalCms' => $unitEksternalCount,
                'totalPendapatan' => round($totalPendapatan, 2),
                'prevPendapatan' => round($prevPendapatan, 2),
                'pendapatanDeltaPct' => $pendapatanDeltaPct,
                'totalPengeluaran' => $hasAnyPengeluaran ? round($totalPengeluaran, 2) : null,
                'labaRugiTercatat' => $hasAnyPengeluaran ? round($totalPendapatan - $totalPengeluaran, 2) : null,
                'saldoKasTercatat' => $hasAnySaldoKas ? round($totalSaldoKasTercatat, 2) : null,
                'kelengkapanAdministrasi' => $adminSummary['kelengkapan_persen'] ?? null,
            ],
            'administrationSummary' => $adminSummary,
            'evaluation' => $evaluation,
            'accountingIntegration' => $accountingIntegration,
            'financeSummary' => $finance['consolidatedSummary'],
            'unitRecap' => $finance['unitRecap'],
            'totalRow' => $finance['totalRow'],
            'accountingAuditMatrix' => $finance['accountingAuditMatrix'],
            'developmentNeeds' => $finance['developmentNeeds'],
            'unitCards' => $unitCards,
            'loanStats' => $sp['loan_stats'] ?? ['aktif' => 0, 'lunas' => 0, 'menunggak' => 0, 'kredit_macet' => 0],
            'monthlyData' => $sp['monthly_series'] ?? [],
            'consolidatedMonthly' => $finance['monthlyTrend'],
            'unitSeries' => [
                'simpan_pinjam' => $sp['monthly_series'] ?? [],
                'wifi' => $wifi['monthly_series'] ?? [],
                'ketahanan_pangan' => $kp['monthly_series'] ?? [],
                'perdagangan_besar' => $pb['monthly_series'] ?? [],
            ],
            'financialTable' => $financialTable,
            'accountingStatus' => [
                'sp_expense_missing' => true,
                'wifi_expense_missing' => true,
                'pb_tables_available' => $pb['data_available'],
            ],
        ];
    }

    private function formatFinancialRow(string $namaUnit, string $slug, array $summary): array
    {
        return [
            'nama' => $namaUnit,
            'slug' => $slug,
            'data_available' => $summary['data_available'],
            'unavailable_reason' => $summary['unavailable_reason'] ?? null,
            'pendapatan' => $summary['pendapatan_periode'],
            'pengeluaran' => $summary['pengeluaran_periode'],
            'laba_rugi' => $summary['laba_rugi_periode'],
            'saldo_kas' => $summary['saldo_kas'],
            'catatan' => $summary['accounting_note'] ?? null,
        ];
    }

    private function buildConsolidatedMonthly(array $sp, array $wifi, array $kp, array $pb): array
    {
        $spSeries = collect($sp['monthly_series'] ?? [])->keyBy('key');
        $wifiSeries = collect($wifi['monthly_series'] ?? [])->keyBy('key');
        $kpSeries = collect($kp['monthly_series'] ?? [])->keyBy('key');
        $pbSeries = collect($pb['monthly_series'] ?? [])->keyBy('key');

        $keys = $spSeries->keys()
            ->merge($wifiSeries->keys())
            ->merge($kpSeries->keys())
            ->merge($pbSeries->keys())
            ->unique()
            ->sort()
            ->values();

        return $keys->map(function ($key) use ($spSeries, $wifiSeries, $kpSeries, $pbSeries) {
            $spRow = $spSeries->get($key, []);
            $wfRow = $wifiSeries->get($key, []);
            $kpRow = $kpSeries->get($key, []);
            $pbRow = $pbSeries->get($key, []);

            $label = $spRow['bulan'] ?? $wfRow['bulan'] ?? $kpRow['bulan'] ?? $pbRow['bulan'] ?? $key;

            $pSp = (float) ($spRow['pendapatan'] ?? 0);
            $pWf = (float) ($wfRow['pendapatan'] ?? 0);
            $pKp = (float) ($kpRow['pendapatan'] ?? 0);
            $pPb = (float) ($pbRow['pendapatan'] ?? 0);

            $eKp = (float) ($kpRow['pengeluaran'] ?? 0);
            $ePb = (float) ($pbRow['pengeluaran'] ?? 0);

            return [
                'key' => $key,
                'bulan' => $label,
                'pendapatan_sp' => round($pSp, 2),
                'pendapatan_wifi' => round($pWf, 2),
                'pendapatan_kp' => round($pKp, 2),
                'pendapatan_pb' => round($pPb, 2),
                'total_pendapatan' => round($pSp + $pWf + $pKp + $pPb, 2),
                'total_pengeluaran' => round($eKp + $ePb, 2),
            ];
        })->all();
    }

    private function resolveUnitDashboardUrl(string $slug): string
    {
        return match ($slug) {
            'simpan-pinjam' => route('dashboard'),
            'ketahanan-pangan' => route('kp.hewani.dashboard'),
            'perdagangan-besar' => route('pb.dashboard'),
            default => route('unit.dashboard', ['slug' => $slug]),
        };
    }
}
