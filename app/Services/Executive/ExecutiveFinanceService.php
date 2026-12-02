<?php

namespace App\Services\Executive;

use Carbon\Carbon;
use Illuminate\Http\Request;

class ExecutiveFinanceService
{
    public function __construct(
        private SimpanPinjamSummaryService $spService,
        private WifiSummaryService $wifiService,
        private KetahananPanganSummaryService $kpService,
        private PerdaganganBesarSummaryService $pbService,
    ) {}

    /**
     * Resolusi periode filter standar seluruh modul Dashboard Eksekutif & Keuangan.
     */
    public function resolvePeriod(Request $request): array
    {
        $type = $request->input('period_type', 'monthly');
        $now = now();

        if ($type === 'quarterly') {
            $year = (int) $request->input('year', $now->year);
            $quarter = max(1, min(4, (int) $request->input('quarter', $now->quarter)));
            $startMonth = (($quarter - 1) * 3) + 1;
            $startDate = Carbon::create($year, $startMonth, 1)->startOfMonth();
            $endDate = $startDate->copy()->addMonths(2)->endOfMonth();

            $prevStart = $startDate->copy()->subMonths(3)->startOfMonth();
            $prevEnd = $prevStart->copy()->addMonths(2)->endOfMonth();
            $label = "Triwulan {$quarter} {$year}";
            $prevLabel = "Triwulan {$prevStart->quarter} {$prevStart->year}";
        } elseif ($type === 'yearly') {
            $year = (int) $request->input('year', $now->year);
            $startDate = Carbon::create($year, 1, 1)->startOfYear();
            $endDate = $startDate->copy()->endOfYear();

            $prevStart = $startDate->copy()->subYear()->startOfYear();
            $prevEnd = $prevStart->copy()->endOfYear();
            $label = "Tahun {$year}";
            $prevLabel = "Tahun {$prevStart->year}";
        } elseif ($type === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
            $endDate = Carbon::parse($request->input('end_date'))->endOfDay();
            if ($endDate->lt($startDate)) {
                [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
            }
            $days = max(1, $startDate->diffInDays($endDate) + 1);
            $prevEnd = $startDate->copy()->subDay()->endOfDay();
            $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();
            $label = $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');
            $prevLabel = $prevStart->translatedFormat('d M Y') . ' - ' . $prevEnd->translatedFormat('d M Y');
        } else {
            $type = 'monthly';
            $monthParam = $request->input('month', $now->format('Y-m'));
            if (!preg_match('/^\d{4}-\d{2}$/', (string) $monthParam)) {
                $monthParam = $now->format('Y-m');
            }
            $startDate = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
            $endDate = $startDate->copy()->endOfMonth();

            $prevStart = $startDate->copy()->subMonth()->startOfMonth();
            $prevEnd = $prevStart->copy()->endOfMonth();
            $label = $startDate->translatedFormat('F Y');
            $prevLabel = $prevStart->translatedFormat('F Y');
        }

        return [
            [
                'period_type' => $type,
                'month' => $startDate->format('Y-m'),
                'quarter' => $startDate->quarter,
                'year' => $startDate->year,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'label' => $label,
                'prev_label' => $prevLabel,
            ],
            $startDate,
            $endDate,
            $prevStart,
            $prevEnd,
        ];
    }

    /**
     * Susun laporan konsolidasi keuangan lengkap untuk halaman /portal/keuangan & ekspor.
     */
    public function build(Request $request): array
    {
        [$periodMeta, $startDate, $endDate] = $this->resolvePeriod($request);

        $sp = $this->spService->getSummary($startDate, $endDate);
        $wifi = $this->wifiService->getSummary($startDate, $endDate);
        $kp = $this->kpService->getSummary($startDate, $endDate);
        $pb = $this->pbService->getSummary($startDate, $endDate);

        return $this->buildFromUnitSummaries($periodMeta, $sp, $wifi, $kp, $pb);
    }

    /**
     * Hitung konsolidasi dari hasil agregasi unit yang sudah diambil (mencegah query ganda).
     */
    public function buildFromUnitSummaries(
        array $periodMeta,
        array $sp,
        array $wifi,
        array $kp,
        array $pb
    ): array {
        $rows = [
            $this->mapUnitFinancialRow('Unit Simpan Pinjam', 'simpan-pinjam', $sp, route('dashboard')),
            $this->mapUnitFinancialRow('Unit WiFi', 'wifi', $wifi, route('unit.dashboard', ['slug' => 'wifi'])),
            $this->mapUnitFinancialRow('Unit Ketahanan Pangan', 'ketahanan-pangan', $kp, route('kp.hewani.dashboard')),
            $this->mapUnitFinancialRow('Unit Perdagangan Besar', 'perdagangan-besar', $pb, route('pb.dashboard')),
        ];

        $totalPendapatan = 0.0;
        $totalPengeluaran = 0.0;
        $hasAnyPengeluaran = false;
        $saldoKasTunai = 0.0;
        $hasKasTunai = false;
        $saldoBank = 0.0;
        $hasBank = false;
        $saldoKasGabungan = 0.0;
        $hasKasGabungan = false;
        $totalPiutang = 0.0;
        $totalUtang = 0.0;
        $kasMasukPeriode = 0.0;
        $kasKeluarPeriode = 0.0;
        $hasCashflow = false;
        $unitDenganBeban = 0;
        $unitDenganBukuKas = 0;

        foreach ($rows as $row) {
            if (!$row['data_available']) {
                continue;
            }
            $totalPendapatan += (float) ($row['pendapatan'] ?? 0);

            if ($row['pengeluaran'] !== null) {
                $totalPengeluaran += (float) $row['pengeluaran'];
                $hasAnyPengeluaran = true;
                $unitDenganBeban++;
            }
            if ($row['saldo_kas_tunai'] !== null) {
                $saldoKasTunai += (float) $row['saldo_kas_tunai'];
                $hasKasTunai = true;
            }
            if ($row['saldo_bank'] !== null) {
                $saldoBank += (float) $row['saldo_bank'];
                $hasBank = true;
            }
            if ($row['saldo_kas_gabungan'] !== null) {
                $saldoKasGabungan += (float) $row['saldo_kas_gabungan'];
                $hasKasGabungan = true;
            }
            if ($row['has_cash_ledger']) {
                $unitDenganBukuKas++;
            }
            if ($row['piutang_usaha'] !== null) {
                $totalPiutang += (float) $row['piutang_usaha'];
            }
            if ($row['utang_usaha'] !== null) {
                $totalUtang += (float) $row['utang_usaha'];
            }
            if ($row['kas_masuk_periode'] !== null || $row['kas_keluar_periode'] !== null) {
                $kasMasukPeriode += (float) ($row['kas_masuk_periode'] ?? 0);
                $kasKeluarPeriode += (float) ($row['kas_keluar_periode'] ?? 0);
                $hasCashflow = true;
            }
        }

        $totalKasDanBankTercatat = ($hasKasTunai || $hasBank || $hasKasGabungan)
            ? round($saldoKasTunai + $saldoBank + $saldoKasGabungan, 2)
            : null;

        $labaRugiKonsolidasi = $hasAnyPengeluaran
            ? round($totalPendapatan - $totalPengeluaran, 2)
            : null;

        $totalRow = [
            'nama' => 'Total Konsolidasi BUMDes (Data Tercatat)',
            'slug' => 'total',
            'data_available' => true,
            'pendapatan' => round($totalPendapatan, 2),
            'pengeluaran' => $hasAnyPengeluaran ? round($totalPengeluaran, 2) : null,
            'laba_rugi' => $labaRugiKonsolidasi,
            'saldo_kas_tunai' => $hasKasTunai ? round($saldoKasTunai, 2) : null,
            'saldo_bank' => $hasBank ? round($saldoBank, 2) : null,
            'saldo_kas_gabungan' => $hasKasGabungan ? round($saldoKasGabungan, 2) : null,
            'saldo_kas' => $totalKasDanBankTercatat,
            'piutang_usaha' => round($totalPiutang, 2),
            'utang_usaha' => round($totalUtang, 2),
            'kas_masuk_periode' => $hasCashflow ? round($kasMasukPeriode, 2) : null,
            'kas_keluar_periode' => $hasCashflow ? round($kasKeluarPeriode, 2) : null,
            'has_expense_ledger' => $unitDenganBeban === 4,
            'has_cash_ledger' => $unitDenganBukuKas === 4,
            'catatan' => $unitDenganBeban < 4
                ? "Beban & buku kas baru tercatat pada {$unitDenganBeban} dari 4 unit usaha (KP & PB); Simpan Pinjam & WiFi belum memiliki tabel biaya/kas tersendiri."
                : 'Seluruh unit telah mencatat pendapatan dan beban.',
        ];

        $monthlyTrend = $this->buildMonthlyTrend($sp, $wifi, $kp, $pb);

        $revenueShare = [
            [
                'nama' => 'Simpan Pinjam',
                'slug' => 'simpan-pinjam',
                'pendapatan' => (float) ($sp['pendapatan_periode'] ?? 0),
            ],
            [
                'nama' => 'WiFi',
                'slug' => 'wifi',
                'pendapatan' => (float) ($wifi['pendapatan_periode'] ?? 0),
            ],
            [
                'nama' => 'Ketahanan Pangan',
                'slug' => 'ketahanan-pangan',
                'pendapatan' => (float) ($kp['pendapatan_periode'] ?? 0),
            ],
            [
                'nama' => 'Perdagangan Besar',
                'slug' => 'perdagangan-besar',
                'pendapatan' => (float) ($pb['pendapatan_periode'] ?? 0),
            ],
        ];

        return [
            'period' => $periodMeta,
            'lastUpdated' => now()->translatedFormat('d M Y H:i') . ' WIB',
            'consolidatedSummary' => [
                'totalPendapatan' => round($totalPendapatan, 2),
                'totalPengeluaran' => $hasAnyPengeluaran ? round($totalPengeluaran, 2) : null,
                'labaRugiTercatat' => $labaRugiKonsolidasi,
                'saldoKasTunai' => $hasKasTunai ? round($saldoKasTunai, 2) : null,
                'saldoBank' => $hasBank ? round($saldoBank, 2) : null,
                'saldoKasGabungan' => $hasKasGabungan ? round($saldoKasGabungan, 2) : null,
                'totalKasDanBankTercatat' => $totalKasDanBankTercatat,
                'totalPiutangUsaha' => round($totalPiutang, 2),
                'totalUtangDanKewajiban' => round($totalUtang, 2),
                'kasMasukPeriode' => $hasCashflow ? round($kasMasukPeriode, 2) : null,
                'kasKeluarPeriode' => $hasCashflow ? round($kasKeluarPeriode, 2) : null,
                'arusKasBersihPeriode' => $hasCashflow ? round($kasMasukPeriode - $kasKeluarPeriode, 2) : null,
                'unitDenganBeban' => $unitDenganBeban,
                'unitDenganBukuKas' => $unitDenganBukuKas,
                'totalUnit' => 4,
                'isPartialConsolidation' => $unitDenganBeban < 4 || $unitDenganBukuKas < 4,
            ],
            'unitRecap' => $rows,
            'totalRow' => $totalRow,
            'monthlyTrend' => $monthlyTrend,
            'revenueShare' => $revenueShare,
            'accountingAuditMatrix' => $this->buildAccountingAuditMatrix($sp, $wifi, $kp, $pb),
            'developmentNeeds' => $this->buildDevelopmentNeeds($pb['data_available'] ?? false),
        ];
    }

    private function mapUnitFinancialRow(string $nama, string $slug, array $summary, string $detailUrl): array
    {
        $m = $summary['metrics'] ?? [];

        $pendapatanItems = [];
        $pengeluaranItems = [];
        $saldoKasTunai = null;
        $saldoBank = null;
        $saldoKasGabungan = null;
        $piutangUsaha = null;
        $utangUsaha = null;
        $kasMasuk = null;
        $kasKeluar = null;
        $hasExpenseLedger = false;
        $hasCashLedger = false;

        if ($summary['data_available'] ?? false) {
            if ($slug === 'simpan-pinjam') {
                $pendapatanItems = [
                    ['kategori' => 'Estimasi Bunga Angsuran', 'total' => (float) ($m['pendapatan_bunga'] ?? 0)],
                    ['kategori' => 'Biaya Administrasi Tabungan', 'total' => (float) ($m['pendapatan_admin'] ?? 0)],
                ];
                $piutangUsaha = (float) ($m['total_piutang'] ?? 0);
                $utangUsaha = (float) ($m['total_tabungan'] ?? 0);
            } elseif ($slug === 'wifi') {
                $pendapatanItems = [
                    ['kategori' => 'Bagi Hasil / Admin BUMDes', 'total' => (float) ($m['pendapatan_bumdes_periode'] ?? 0)],
                ];
                $piutangUsaha = (float) ($m['estimasi_tagihan_belum_bayar'] ?? 0);
                $utangUsaha = (float) ($m['hak_provider_periode'] ?? 0);
            } elseif ($slug === 'ketahanan-pangan') {
                $pendapatanItems = $m['income_breakdown'] ?? [];
                $pengeluaranItems = $m['expense_breakdown'] ?? [];
                $saldoKasGabungan = $summary['saldo_kas'] !== null ? (float) $summary['saldo_kas'] : null;
                $piutangUsaha = (float) ($m['piutang_usaha'] ?? 0);
                $utangUsaha = (float) ($m['utang_usaha'] ?? 0);
                $kasMasuk = (float) ($m['kas_masuk_periode'] ?? 0);
                $kasKeluar = (float) ($m['kas_keluar_periode'] ?? 0);
                $hasExpenseLedger = true;
                $hasCashLedger = true;
            } elseif ($slug === 'perdagangan-besar') {
                $pendapatanItems = $m['income_breakdown'] ?? [];
                $pengeluaranItems = $m['expense_breakdown'] ?? [];
                $saldoKasTunai = $m['saldo_kas_tunai'] ?? null;
                $saldoBank = $m['saldo_kas_bank'] ?? null;
                $piutangUsaha = (float) ($m['piutang_usaha'] ?? 0);
                $utangUsaha = null;
                $kasMasuk = (float) ($m['kas_masuk_periode'] ?? 0);
                $kasKeluar = (float) ($m['kas_keluar_periode'] ?? 0);
                $hasExpenseLedger = true;
                $hasCashLedger = true;
            }
        }

        return [
            'nama' => $nama,
            'slug' => $slug,
            'detail_url' => $detailUrl,
            'data_available' => (bool) ($summary['data_available'] ?? false),
            'unavailable_reason' => $summary['unavailable_reason'] ?? null,
            'pendapatan' => $summary['pendapatan_periode'] ?? null,
            'pengeluaran' => $summary['pengeluaran_periode'] ?? null,
            'laba_rugi' => $summary['laba_rugi_periode'] ?? null,
            'saldo_kas_tunai' => $saldoKasTunai,
            'saldo_bank' => $saldoBank,
            'saldo_kas_gabungan' => $saldoKasGabungan,
            'saldo_kas' => $summary['saldo_kas'] ?? null,
            'piutang_usaha' => $piutangUsaha,
            'utang_usaha' => $utangUsaha,
            'kas_masuk_periode' => $kasMasuk,
            'kas_keluar_periode' => $kasKeluar,
            'has_expense_ledger' => $hasExpenseLedger,
            'has_cash_ledger' => $hasCashLedger,
            'pendapatan_items' => $pendapatanItems,
            'pengeluaran_items' => $pengeluaranItems,
            'catatan' => $summary['accounting_note'] ?? null,
        ];
    }

    private function buildMonthlyTrend(array $sp, array $wifi, array $kp, array $pb): array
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

            $bulan = $spRow['bulan'] ?? $wfRow['bulan'] ?? $kpRow['bulan'] ?? $pbRow['bulan'] ?? $key;

            $pSp = (float) ($spRow['pendapatan'] ?? 0);
            $pWf = (float) ($wfRow['pendapatan'] ?? 0);
            $pKp = (float) ($kpRow['pendapatan'] ?? 0);
            $pPb = (float) ($pbRow['pendapatan'] ?? 0);
            $totalPendapatan = $pSp + $pWf + $pKp + $pPb;

            $eKp = (float) ($kpRow['pengeluaran'] ?? 0);
            $ePb = (float) ($pbRow['pengeluaran'] ?? 0);
            $totalPengeluaran = $eKp + $ePb;

            $kasMasuk = (float) ($kpRow['kas_masuk'] ?? 0) + (float) ($pbRow['kas_masuk'] ?? 0);
            $kasKeluar = (float) ($kpRow['kas_keluar'] ?? 0) + (float) ($pbRow['kas_keluar'] ?? 0);

            return [
                'key' => $key,
                'bulan' => $bulan,
                'pendapatan_sp' => round($pSp, 2),
                'pendapatan_wifi' => round($pWf, 2),
                'pendapatan_kp' => round($pKp, 2),
                'pendapatan_pb' => round($pPb, 2),
                'total_pendapatan' => round($totalPendapatan, 2),
                'total_pengeluaran' => round($totalPengeluaran, 2),
                'laba_rugi_tercatat' => round($totalPendapatan - $totalPengeluaran, 2),
                'kas_masuk' => round($kasMasuk, 2),
                'kas_keluar' => round($kasKeluar, 2),
                'arus_kas_bersih' => round($kasMasuk - $kasKeluar, 2),
            ];
        })->all();
    }

    private function buildAccountingAuditMatrix(array $sp, array $wifi, array $kp, array $pb): array
    {
        return [
            [
                'unit' => 'Unit Simpan Pinjam',
                'status_kelengkapan' => 'Parsial (Pendapatan & Piutang/Tabungan Tersedia; Beban & Kas Unit Belum Tersedia)',
                'status_level' => 'parsial',
                'sumber_transaksi' => 'transaksi_tabungan, pinjaman, angsuran',
                'klasifikasi_pendapatan' => 'Proporsi bunga angsuran pinjaman dan biaya administrasi tabungan',
                'klasifikasi_biaya' => 'Belum tersedia tabel pencatatan beban operasional Simpan Pinjam',
                'aset_piutang' => 'Piutang pinjaman aktif (Rp ' . number_format((float) ($sp['metrics']['total_piutang'] ?? 0), 0, ',', '.') . '); buku kas/bank unit belum tercatat',
                'kewajiban_utang' => 'Dana simpanan/tabungan nasabah reguler & sembako (Rp ' . number_format((float) ($sp['metrics']['total_tabungan'] ?? 0), 0, ',', '.') . ')',
                'modal' => 'Belum tercatat dalam tabel ekuitas/modal terpisah',
                'metode_pencatatan' => 'Sub-ledger transaksional kas operasional (setor/tarik/angsuran) tanpa jurnal umum',
                'anti_double_counting' => 'Setoran tabungan & pokok angsuran dikecualikan dari pendapatan usaha',
            ],
            [
                'unit' => 'Unit WiFi',
                'status_kelengkapan' => 'Parsial (Pendapatan Split & Tagihan Tersedia; Beban & Kas Unit Belum Tersedia)',
                'status_level' => 'parsial',
                'sumber_transaksi' => 'pembayaran_wifi, pelanggan_wifi, provider_wifi',
                'klasifikasi_pendapatan' => 'Porsi bagi hasil/admin hak BUMDes per pembayaran pelanggan',
                'klasifikasi_biaya' => 'Belum tersedia tabel beban operasional/maintenance khusus Unit WiFi',
                'aset_piutang' => 'Estimasi tagihan pelanggan bulan acuan belum lunas (Rp ' . number_format((float) ($wifi['metrics']['estimasi_tagihan_belum_bayar'] ?? 0), 0, ',', '.') . ')',
                'kewajiban_utang' => 'Hak bagi hasil milik provider ISP pada periode berjalan (Rp ' . number_format((float) ($wifi['metrics']['hak_provider_periode'] ?? 0), 0, ',', '.') . ')',
                'modal' => 'Belum tercatat dalam tabel ekuitas/modal terpisah',
                'metode_pencatatan' => 'Sub-ledger tagihan pelanggan bulanan dengan pemisahan porsi provider',
                'anti_double_counting' => 'Pembayaran bruto pelanggan dipecah agar hak provider tidak dihitung sebagai pendapatan BUMDes',
            ],
            [
                'unit' => 'Unit Ketahanan Pangan',
                'status_kelengkapan' => 'Lengkap (Pendapatan, Beban, Kas Berjalan, Piutang & Utang Rekanan Tersedia)',
                'status_level' => 'lengkap',
                'sumber_transaksi' => 'kp_egg_sales, kp_plant_sales, kp_other_incomes, kp_expenses, kp_cash_flows, kp_partner_purchases',
                'klasifikasi_pendapatan' => 'Penjualan telur, penjualan panen nabati, dan pendapatan lain-lain',
                'klasifikasi_biaya' => 'kp_expenses (tetap & variabel, mencakup pembelian pakan dan pembelian telur rekanan lunas)',
                'aset_piutang' => 'Buku kas kp_cash_flows (belum pisah kolom tunai vs bank) & piutang penjualan belum lunas',
                'kewajiban_utang' => 'Pembelian rekanan berstatus belum lunas pada kp_partner_purchases',
                'modal' => 'Modal awal sub-unit Hewani tercatat di landing_page_settings (kp_hewani_modal_awal)',
                'metode_pencatatan' => 'Single-entry terstruktur per sub-unit (Hewani & Nabati) dengan sinkronisasi arus kas',
                'anti_double_counting' => 'Pengeluaran hanya membaca kp_expenses agar kp_feed_purchases tidak terhitung ganda',
            ],
            [
                'unit' => 'Unit Perdagangan Besar',
                'status_kelengkapan' => $pb['data_available'] ? 'Lengkap (Jasa Agen, Biaya Operasional, Kas Tunai vs Bank & Piutang Tersedia)' : 'Tabel Belum Dimigrasi',
                'status_level' => $pb['data_available'] ? 'lengkap' : 'belum',
                'sumber_transaksi' => 'pb_transaksi_laku_pandai, pb_transaksi_samsat, pb_transaksi_pbb, pb_transaksi_umum, pb_biaya_operasional, pb_kas',
                'klasifikasi_pendapatan' => 'Komisi agen Laku Pandai, jasa Samsat, biaya admin PBB, dan jasa transaksi umum/PPOB',
                'klasifikasi_biaya' => 'pb_biaya_operasional berdasarkan kategori biaya operasional',
                'aset_piutang' => 'Saldo pb_kas (terpisah Tunai & Rekening Bank) serta piutang Laku Pandai berstatus Hutang',
                'kewajiban_utang' => 'Belum tersedia tabel pencatatan utang usaha supplier terpisah',
                'modal' => 'Belum tercatat sebagai akun ekuitas formal di neraca',
                'metode_pencatatan' => 'Sub-ledger per layanan ditambah buku kas unit (Tunai/Rekening) & buku biaya operasional',
                'anti_double_counting' => 'Perputaran dana titipan/PPOB dipisahkan dari pendapatan komisi BUMDes; biaya operasional tidak dijumlah ganda dengan kas keluar',
            ],
        ];
    }

    private function buildDevelopmentNeeds(bool $pbAvailable): array
    {
        $items = [
            [
                'kode' => 'BKU-01',
                'judul' => 'Buku Kas & Beban Operasional Simpan Pinjam serta Unit WiFi',
                'prioritas' => 'Tinggi',
                'deskripsi' => 'Menambahkan modul pencatatan biaya operasional & buku kas/bank pada Unit Simpan Pinjam dan Unit WiFi agar laba bersih konsolidasi maupun saldo kas BUMDes dapat terhitung final 100%.',
            ],
            [
                'kode' => 'BKU-02',
                'judul' => 'Pemisahan Kas Tunai vs Rekening Bank pada Ketahanan Pangan',
                'prioritas' => 'Sedang',
                'deskripsi' => 'Tabel kp_cash_flows saat ini menggabungkan saldo tunai dan bank dalam satu saldo berjalan. Diperlukan atribut tipe_kas (Tunai/Bank) agar posisi kas dan bank konsolidasi seragam dengan Perdagangan Besar.',
            ],
            [
                'kode' => 'NERACA-01',
                'judul' => 'Buku Modal, Aset Tetap, & Jurnal Akuntansi BUMDes (SAK EMKM/Desa)',
                'prioritas' => 'Sedang',
                'deskripsi' => 'Penyusunan Neraca penuh, Laporan Perubahan Ekuitas, dan Pembagian Hasil Usaha membutuhkan bagan akun (COA), pencatatan penyertaan modal desa, aset tetap/penyusutan, dan utang supplier terpadu di tahap administrasi & pembukuan pusat.',
            ],
        ];

        if (!$pbAvailable) {
            array_unshift($items, [
                'kode' => 'MIG-PB',
                'judul' => 'Migrasi Tabel Operasional Unit Perdagangan Besar',
                'prioritas' => 'Tinggi',
                'deskripsi' => 'Tabel pb_* belum aktif pada database saat ini sehingga kontribusi Perdagangan Besar belum dapat diagregasi.',
            ]);
        }

        return $items;
    }
}
