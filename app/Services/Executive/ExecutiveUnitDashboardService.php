<?php

namespace App\Services\Executive;

use App\Traits\ComputesWifiStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExecutiveUnitDashboardService
{
    use ComputesWifiStatus;
    public const VALID_SLUGS = [
        'simpan-pinjam',
        'wifi',
        'ketahanan-pangan',
        'perdagangan-besar',
    ];

    public function __construct(
        private SimpanPinjamSummaryService $spService,
        private WifiSummaryService $wifiService,
        private KetahananPanganSummaryService $kpService,
        private PerdaganganBesarSummaryService $pbService,
        private ExecutiveFinanceService $financeService,
    ) {}

    public function build(Request $request, string $slug): array
    {
        if (!in_array($slug, self::VALID_SLUGS, true)) {
            abort(404, 'Unit usaha tidak ditemukan.');
        }

        [$periodMeta, $startDate, $endDate] = $this->financeService->resolvePeriod($request);

        return match ($slug) {
            'simpan-pinjam' => $this->buildSimpanPinjam($periodMeta, $startDate, $endDate),
            'wifi' => $this->buildWifi($periodMeta, $startDate, $endDate),
            'ketahanan-pangan' => $this->buildKetahananPangan($periodMeta, $startDate, $endDate),
            'perdagangan-besar' => $this->buildPerdaganganBesar($periodMeta, $startDate, $endDate),
        };
    }

    private function buildSimpanPinjam(array $periodMeta, Carbon $startDate, Carbon $endDate): array
    {
        $summary = $this->spService->getSummary($startDate, $endDate);
        $m = $summary['metrics'] ?? [];
        $loan = $summary['loan_stats'] ?? ['aktif' => 0, 'lunas' => 0, 'menunggak' => 0, 'kredit_macet' => 0];

        $totalPinjaman = max(0, (int) ($loan['aktif'] ?? 0) + (int) ($loan['lunas'] ?? 0) + (int) ($loan['menunggak'] ?? 0) + (int) ($loan['kredit_macet'] ?? 0));
        $sehatCount = (int) ($loan['aktif'] ?? 0) + (int) ($loan['lunas'] ?? 0);
        $bermasalahCount = (int) ($loan['menunggak'] ?? 0) + (int) ($loan['kredit_macet'] ?? 0);
        $sehatPct = $totalPinjaman > 0 ? round(($sehatCount / $totalPinjaman) * 100, 1) : 100;

        $recent = [];
        if (Schema::hasTable('angsuran') && Schema::hasTable('pinjaman') && Schema::hasTable('nasabah')) {
            $angsuranRows = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->join('nasabah', 'pinjaman.nasabah_id', '=', 'nasabah.id')
                ->orderByDesc('angsuran.tanggal')
                ->orderByDesc('angsuran.id')
                ->limit(6)
                ->get(['angsuran.id', 'angsuran.tanggal', 'angsuran.jumlah_bayar', 'nasabah.nama', 'nasabah.nomor_rekening']);

            foreach ($angsuranRows as $r) {
                $recent[] = [
                    'id' => 'ANG-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama ?? '-',
                    'sub_detail' => 'Rek: ' . ($r->nomor_rekening ?? '-'),
                    'uraian' => 'Pembayaran Angsuran Pinjaman',
                    'status' => 'Angsuran',
                    'status_tone' => 'emerald',
                    'nominal' => (float) ($r->jumlah_bayar ?? 0),
                ];
            }
        }
        if (Schema::hasTable('transaksi_tabungan') && Schema::hasTable('tabungan') && Schema::hasTable('nasabah')) {
            $tabRows = DB::table('transaksi_tabungan')
                ->join('tabungan', 'transaksi_tabungan.tabungan_id', '=', 'tabungan.id')
                ->join('nasabah', 'tabungan.nasabah_id', '=', 'nasabah.id')
                ->orderByDesc('transaksi_tabungan.tanggal')
                ->orderByDesc('transaksi_tabungan.id')
                ->limit(6)
                ->get(['transaksi_tabungan.id', 'transaksi_tabungan.tanggal', 'transaksi_tabungan.jenis_transaksi', 'transaksi_tabungan.nominal', 'tabungan.jenis_tabungan', 'nasabah.nama', 'nasabah.nomor_rekening']);

            foreach ($tabRows as $r) {
                $isSetor = ($r->jenis_transaksi ?? '') === 'setor';
                $recent[] = [
                    'id' => 'TAB-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama ?? '-',
                    'sub_detail' => 'Tabungan ' . ucfirst((string) ($r->jenis_tabungan ?? 'reguler')),
                    'uraian' => $isSetor ? 'Setoran Tabungan' : 'Penarikan / Mutasi Tabungan',
                    'status' => $isSetor ? 'Setor' : 'Tarik',
                    'status_tone' => $isSetor ? 'blue' : 'amber',
                    'nominal' => (float) ($r->nominal ?? 0),
                ];
            }
        }
        usort($recent, fn ($a, $b) => strcmp($b['sort_date'], $a['sort_date']));
        $recent = array_slice($recent, 0, 10);

        $series = $summary['monthly_series'] ?? [];
        $totalSimpanan = (float) ($m['total_tabungan'] ?? 0);

        return [
            'unit' => [
                'slug' => 'simpan-pinjam',
                'nama' => 'Unit Simpan Pinjam',
                'subtitle' => 'Keuangan Mikro, Tabungan Reguler/Sembako & Pinjaman',
                'icon' => 'savings',
                'operational_url' => route('dashboard'),
                'report_url' => route('laporan.kas'),
            ],
            'period' => $periodMeta,
            'lastUpdated' => now('Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB',
            'dataAvailable' => (bool) ($summary['data_available'] ?? false),
            'unavailableReason' => $summary['unavailable_reason'] ?? null,
            'accountingNote' => $summary['accounting_note'] ?? null,
            'quickActions' => [
                [
                    'title' => 'Buka Aplikasi Simpan Pinjam',
                    'subtitle' => 'Masuk ke dashboard operasional unit',
                    'href' => route('dashboard'),
                    'icon' => 'dashboard',
                    'tone' => 'emerald',
                ],
                [
                    'title' => 'Data Nasabah',
                    'subtitle' => 'Kelola rekening & profil nasabah',
                    'href' => route('nasabah.index'),
                    'icon' => 'groups',
                    'tone' => 'blue',
                ],
                [
                    'title' => 'Laporan Kas Unit',
                    'subtitle' => 'Lihat laporan kas & cetak PDF',
                    'href' => route('laporan.kas'),
                    'icon' => 'summarize',
                    'tone' => 'indigo',
                ],
            ],
            'kpiCards' => [
                ['label' => 'Total Nasabah', 'value' => (int) ($m['nasabah'] ?? 0), 'format' => 'number', 'suffix' => 'Org', 'icon' => 'groups', 'tone' => 'blue'],
                ['label' => 'Total Simpanan', 'value' => (float) ($m['total_tabungan'] ?? 0), 'format' => 'currency', 'icon' => 'account_balance_wallet', 'tone' => 'emerald'],
                ['label' => 'Piutang Berjalan', 'value' => (float) ($m['total_piutang'] ?? 0), 'format' => 'currency', 'icon' => 'payments', 'tone' => 'amber'],
                ['label' => 'Pendapatan Bunga & Admin', 'value' => (float) ($summary['pendapatan_periode'] ?? 0), 'format' => 'currency', 'icon' => 'trending_up', 'tone' => 'indigo'],
            ],
            'progressPanel' => [
                'title' => 'Aktivitas & Pendapatan Periode',
                'rows' => [
                    ['label' => 'Angsuran Diterima', 'value' => (float) ($m['angsuran_periode'] ?? 0), 'format' => 'currency'],
                    ['label' => 'Pinjaman Disalurkan', 'value' => (float) ($m['pinjaman_disalurkan_periode'] ?? 0), 'format' => 'currency'],
                    ['label' => 'Pendapatan Bunga & Admin', 'value' => (float) ($summary['pendapatan_periode'] ?? 0), 'format' => 'currency', 'highlight' => true],
                ],
                'progressLabel' => 'Rasio Pinjaman Sehat (Aktif & Lunas)',
                'progressPct' => $sehatPct,
                'progressMeta' => "{$sehatCount} dari {$totalPinjaman} total pinjaman dalam kondisi sehat/lunas",
                'boxes' => [
                    ['label' => 'Pinjaman Aktif / Lunas', 'value' => $sehatCount, 'sub' => 'rekening', 'tone' => 'blue'],
                    ['label' => 'Menunggak / Macet', 'value' => $bermasalahCount, 'sub' => 'perlu penagihan', 'tone' => 'rose'],
                ],
            ],
            'statusRing' => [
                'title' => 'Kesehatan Portofolio Pinjaman',
                'percentage' => $sehatPct,
                'centerLabel' => 'Sehat',
                'primaryLabel' => 'Aktif & Lunas',
                'primaryValue' => $sehatCount,
                'secondaryLabel' => 'Menunggak / Macet',
                'secondaryValue' => $bermasalahCount,
            ],
            'monthlyChart' => [
                'title' => 'Grafik Keuangan Bulanan Simpan Pinjam (6 Bulan)',
                'labels' => array_column($series, 'bulan'),
                'seriesA' => ['label' => 'Setoran Tabungan', 'data' => array_map(fn ($r) => (float) ($r['setor'] ?? 0), $series), 'color' => 'rgb(37, 99, 235)'],
                'seriesB' => ['label' => 'Penarikan Tabungan', 'data' => array_map(fn ($r) => (float) ($r['tarik'] ?? 0), $series), 'color' => 'rgb(220, 38, 38)'],
            ],
            'recentTransactions' => $recent,
            'distributionPanels' => [
                [
                    'title' => 'Komposisi Dana Tabungan Nasabah',
                    'items' => [
                        [
                            'label' => 'Tabungan Reguler',
                            'value' => (float) ($m['tabungan_reguler'] ?? 0),
                            'format' => 'currency',
                            'pct' => $totalSimpanan > 0 ? round(((float) ($m['tabungan_reguler'] ?? 0) / $totalSimpanan) * 100, 1) : 0,
                        ],
                        [
                            'label' => 'Tabungan Sembako',
                            'value' => (float) ($m['tabungan_sembako'] ?? 0),
                            'format' => 'currency',
                            'pct' => $totalSimpanan > 0 ? round(((float) ($m['tabungan_sembako'] ?? 0) / $totalSimpanan) * 100, 1) : 0,
                        ],
                    ],
                ],
                [
                    'title' => 'Rincian Status Pinjaman',
                    'items' => [
                        ['label' => 'Pinjaman Aktif (Lancar)', 'value' => (int) ($loan['aktif'] ?? 0), 'format' => 'number', 'pct' => $totalPinjaman > 0 ? round(((int) ($loan['aktif'] ?? 0) / $totalPinjaman) * 100, 1) : 0],
                        ['label' => 'Pinjaman Lunas', 'value' => (int) ($loan['lunas'] ?? 0), 'format' => 'number', 'pct' => $totalPinjaman > 0 ? round(((int) ($loan['lunas'] ?? 0) / $totalPinjaman) * 100, 1) : 0],
                        ['label' => 'Menunggak', 'value' => (int) ($loan['menunggak'] ?? 0), 'format' => 'number', 'pct' => $totalPinjaman > 0 ? round(((int) ($loan['menunggak'] ?? 0) / $totalPinjaman) * 100, 1) : 0],
                        ['label' => 'Kredit Macet', 'value' => (int) ($loan['kredit_macet'] ?? 0), 'format' => 'number', 'pct' => $totalPinjaman > 0 ? round(((int) ($loan['kredit_macet'] ?? 0) / $totalPinjaman) * 100, 1) : 0],
                    ],
                ],
            ],
            'financeCards' => [
                ['label' => 'Pendapatan Bunga (Periode)', 'value' => (float) ($m['pendapatan_bunga'] ?? 0), 'sub' => 'Estimasi proporsi bunga angsuran', 'tone' => 'blue'],
                ['label' => 'Pendapatan Admin Tabungan', 'value' => (float) ($m['pendapatan_admin'] ?? 0), 'sub' => 'Biaya administrasi periode', 'tone' => 'emerald'],
                ['label' => 'Setoran Tabungan (Periode)', 'value' => (float) ($m['setor_periode'] ?? 0), 'sub' => 'Dana nasabah masuk', 'tone' => 'indigo'],
                ['label' => 'Penarikan Tabungan (Periode)', 'value' => (float) ($m['tarik_periode'] ?? 0), 'sub' => 'Dana nasabah keluar', 'tone' => 'amber'],
            ],
        ];
    }

    private function buildWifi(array $periodMeta, Carbon $startDate, Carbon $endDate): array
    {
        $summary = $this->wifiService->getSummary($startDate, $endDate);
        $m = $summary['metrics'] ?? [];

        $totalPelanggan = (int) ($m['total_pelanggan'] ?? 0);
        $aktif = (int) ($m['pelanggan_aktif'] ?? 0);
        $isolir = (int) ($m['pelanggan_isolir'] ?? 0);
        $aktifPct = $totalPelanggan > 0 ? round(($aktif / $totalPelanggan) * 100, 1) : 0;

        $sudahBayar = (int) ($m['jumlah_pembayaran_periode'] ?? 0);
        $bayarPct = $aktif > 0 ? min(100, round(($sudahBayar / $aktif) * 100, 1)) : 0;

        $recent = [];
        if (Schema::hasTable('pembayaran_wifi') && Schema::hasTable('pelanggan_wifi')) {
            $q = DB::table('pembayaran_wifi')
                ->leftJoin('pelanggan_wifi', 'pembayaran_wifi.pelanggan_wifi_id', '=', 'pelanggan_wifi.id')
                ->orderByDesc('pembayaran_wifi.tanggal_bayar')
                ->orderByDesc('pembayaran_wifi.id')
                ->limit(10);
            if (Schema::hasColumn('pembayaran_wifi', 'deleted_at')) {
                $q->whereNull('pembayaran_wifi.deleted_at');
            }
            foreach ($q->get([
                'pembayaran_wifi.id',
                'pembayaran_wifi.no_transaksi',
                'pembayaran_wifi.tanggal_bayar',
                'pembayaran_wifi.periode_bulan',
                'pembayaran_wifi.periode_tahun',
                'pembayaran_wifi.jumlah_bayar',
                'pembayaran_wifi.status',
                'pelanggan_wifi.nama',
                'pelanggan_wifi.no_id_pel',
                'pelanggan_wifi.paket',
            ]) as $r) {
                $statusStr = strtoupper((string) ($r->status ?? 'LUNAS'));
                $subParts = array_filter([$r->no_id_pel ?? null, $r->paket ?? null]);
                $recent[] = [
                    'id' => 'WF-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal_bayar),
                    'subjek' => $r->nama ?? 'Pelanggan WiFi',
                    'sub_detail' => !empty($subParts) ? implode(' • ', $subParts) : ($r->no_transaksi ?? '-'),
                    'uraian' => sprintf('Tagihan Periode %02d/%s', (int) ($r->periode_bulan ?? 0), (string) ($r->periode_tahun ?? '-')),
                    'status' => ucfirst(strtolower($statusStr)),
                    'status_tone' => $statusStr === 'ISOLIR' ? 'rose' : 'emerald',
                    'nominal' => (float) ($r->jumlah_bayar ?? 0),
                ];
            }
        }

        // Distribusi per Provider (konsisten dengan ComputesWifiStatus di WifiSummaryService)
        $providerItems = [];
        if (Schema::hasTable('pelanggan_wifi') && Schema::hasTable('provider_wifi')) {
            $providersMap = DB::table('provider_wifi')->pluck('nama_provider', 'id');
            $refDate = $endDate->greaterThan(now()) ? now() : $endDate->copy();
            $evalPaymentQuery = DB::table('pembayaran_wifi')
                ->where('periode_bulan', (int) $refDate->month)
                ->where('periode_tahun', (int) $refDate->year)
                ->whereIn('status', ['LUNAS', 'AKTIF']);
            if (Schema::hasColumn('pembayaran_wifi', 'deleted_at')) {
                $evalPaymentQuery->whereNull('deleted_at');
            }
            $evalPayments = $evalPaymentQuery->get()->keyBy('pelanggan_wifi_id');

            $grouped = [];
            foreach (DB::table('pelanggan_wifi')->get() as $pel) {
                $pName = $providersMap[$pel->provider_wifi_id ?? 0] ?? 'Tanpa Provider';
                if (!isset($grouped[$pName])) {
                    $grouped[$pName] = ['total' => 0, 'aktif' => 0, 'isolir' => 0];
                }
                $grouped[$pName]['total']++;
                $st = $this->computeCurrentStatus($pel, $evalPayments->get($pel->id), $refDate);
                if ($st === 'ISOLIR') {
                    $grouped[$pName]['isolir']++;
                } else {
                    $grouped[$pName]['aktif']++;
                }
            }
            uasort($grouped, fn ($a, $b) => $b['total'] <=> $a['total']);

            foreach ($grouped as $pName => $counts) {
                $cnt = $counts['total'];
                $providerItems[] = [
                    'label' => "{$pName} ({$counts['aktif']} aktif / {$counts['isolir']} isolir)",
                    'value' => $cnt,
                    'format' => 'number',
                    'pct' => $totalPelanggan > 0 ? round(($cnt / $totalPelanggan) * 100, 1) : 0,
                ];
            }
        }

        $series = $summary['monthly_series'] ?? [];

        return [
            'unit' => [
                'slug' => 'wifi',
                'nama' => 'Unit WiFi / Internet Desa',
                'subtitle' => 'Layanan Internet Warga & Kemitraan Provider',
                'icon' => 'wifi',
                'operational_url' => route('unit.dashboard', ['slug' => 'wifi']),
                'report_url' => route('wifi.laporan.index'),
            ],
            'period' => $periodMeta,
            'lastUpdated' => now('Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB',
            'dataAvailable' => (bool) ($summary['data_available'] ?? false),
            'unavailableReason' => $summary['unavailable_reason'] ?? null,
            'accountingNote' => $summary['accounting_note'] ?? null,
            'quickActions' => [
                [
                    'title' => 'Buka Aplikasi Unit WiFi',
                    'subtitle' => 'Kelola tagihan & dashboard operasional WiFi',
                    'href' => route('unit.dashboard', ['slug' => 'wifi']),
                    'icon' => 'wifi',
                    'tone' => 'emerald',
                ],
                [
                    'title' => 'Data Pelanggan WiFi',
                    'subtitle' => 'Cek pelanggan aktif, isolir & paket',
                    'href' => route('wifi.pelanggan.index'),
                    'icon' => 'groups',
                    'tone' => 'blue',
                ],
                [
                    'title' => 'Laporan Pembayaran WiFi',
                    'subtitle' => 'Lihat rekap lunas, isolir & cetak PDF',
                    'href' => route('wifi.laporan.index'),
                    'icon' => 'summarize',
                    'tone' => 'indigo',
                ],
            ],
            'kpiCards' => [
                ['label' => 'Total Pelanggan', 'value' => $totalPelanggan, 'format' => 'number', 'suffix' => 'Plg', 'icon' => 'groups', 'tone' => 'blue'],
                ['label' => 'Pelanggan Aktif', 'value' => $aktif, 'format' => 'number', 'suffix' => 'Plg', 'icon' => 'check_circle', 'tone' => 'emerald'],
                ['label' => 'Status Isolir', 'value' => $isolir, 'format' => 'number', 'suffix' => 'Plg', 'icon' => 'block', 'tone' => 'rose'],
                ['label' => 'Pendapatan Hak BUMDes', 'value' => (float) ($summary['pendapatan_periode'] ?? 0), 'format' => 'currency', 'icon' => 'payments', 'tone' => 'indigo'],
            ],
            'progressPanel' => [
                'title' => 'Pembayaran & Bagi Hasil Periode',
                'rows' => [
                    ['label' => 'Pembayaran Bruto Pelanggan', 'value' => (float) ($m['pembayaran_bruto_periode'] ?? 0), 'format' => 'currency'],
                    ['label' => 'Hak Penyedia / Provider', 'value' => (float) ($m['hak_provider_periode'] ?? 0), 'format' => 'currency'],
                    ['label' => 'Total Pendapatan Hak BUMDes', 'value' => (float) ($summary['pendapatan_periode'] ?? 0), 'format' => 'currency', 'highlight' => true],
                ],
                'progressLabel' => 'Progress Pembayaran Pelanggan Aktif',
                'progressPct' => $bayarPct,
                'progressMeta' => "{$sudahBayar} transaksi pembayaran tercatat dari {$aktif} pelanggan aktif",
                'boxes' => [
                    ['label' => 'Transaksi Lunas', 'value' => $sudahBayar, 'sub' => 'pembayaran periode', 'tone' => 'blue'],
                    ['label' => 'Pelanggan Isolir', 'value' => $isolir, 'sub' => 'perlu tindak lanjut', 'tone' => 'rose'],
                ],
            ],
            'statusRing' => [
                'title' => 'Status Pelanggan WiFi',
                'percentage' => $aktifPct,
                'centerLabel' => 'Aktif',
                'primaryLabel' => 'Aktif',
                'primaryValue' => $aktif,
                'secondaryLabel' => 'Isolir / Nonaktif',
                'secondaryValue' => max(0, $totalPelanggan - $aktif),
            ],
            'monthlyChart' => [
                'title' => 'Grafik Keuangan Bulanan Unit WiFi (6 Bulan)',
                'labels' => array_column($series, 'bulan'),
                'seriesA' => ['label' => 'Pembayaran Bruto', 'data' => array_map(fn ($r) => (float) ($r['bruto'] ?? 0), $series), 'color' => 'rgb(37, 99, 235)'],
                'seriesB' => ['label' => 'Hak Provider', 'data' => array_map(fn ($r) => (float) ($r['hak_provider'] ?? 0), $series), 'color' => 'rgb(220, 38, 38)'],
            ],
            'recentTransactions' => $recent,
            'distributionPanels' => [
                [
                    'title' => 'Distribusi Pelanggan per Provider',
                    'items' => $providerItems,
                ],
                [
                    'title' => 'Komposisi Pembayaran Periode',
                    'items' => [
                        [
                            'label' => 'Hak BUMDes (Bersih)',
                            'value' => (float) ($summary['pendapatan_periode'] ?? 0),
                            'format' => 'currency',
                            'pct' => (float) ($m['pembayaran_bruto_periode'] ?? 0) > 0
                                ? round(((float) ($summary['pendapatan_periode'] ?? 0) / (float) $m['pembayaran_bruto_periode']) * 100, 1)
                                : 0,
                        ],
                        [
                            'label' => 'Hak Penyedia / Provider',
                            'value' => (float) ($m['hak_provider_periode'] ?? 0),
                            'format' => 'currency',
                            'pct' => (float) ($m['pembayaran_bruto_periode'] ?? 0) > 0
                                ? round(((float) ($m['hak_provider_periode'] ?? 0) / (float) $m['pembayaran_bruto_periode']) * 100, 1)
                                : 0,
                        ],
                    ],
                ],
            ],
            'financeCards' => [
                ['label' => 'Pembayaran Bruto', 'value' => (float) ($m['pembayaran_bruto_periode'] ?? 0), 'sub' => 'Total diterima dari pelanggan', 'tone' => 'blue'],
                ['label' => 'Pendapatan Hak BUMDes', 'value' => (float) ($summary['pendapatan_periode'] ?? 0), 'sub' => 'Pendapatan bersih unit WiFi', 'tone' => 'emerald'],
                ['label' => 'Hak Penyedia / Provider', 'value' => (float) ($m['hak_provider_periode'] ?? 0), 'sub' => 'Kewajiban setor ke mitra ISP', 'tone' => 'indigo'],
                ['label' => 'Estimasi Tunggakan', 'value' => (float) ($m['estimasi_tagihan_belum_bayar'] ?? 0), 'sub' => 'Tagihan belum terbayar periode ini', 'tone' => 'rose'],
            ],
        ];
    }

    private function buildKetahananPangan(array $periodMeta, Carbon $startDate, Carbon $endDate): array
    {
        $summary = $this->kpService->getSummary($startDate, $endDate);
        $m = $summary['metrics'] ?? [];

        $pendapatan = (float) ($summary['pendapatan_periode'] ?? 0);
        $pengeluaran = (float) ($summary['pengeluaran_periode'] ?? 0);
        $laba = (float) ($summary['laba_rugi_periode'] ?? 0);
        $hewaniRp = (float) ($m['penjualan_telur_rp_periode'] ?? 0);
        $nabatiRp = (float) ($m['penjualan_nabati_rp_periode'] ?? 0);
        $hewaniPct = $pendapatan > 0 ? round(($hewaniRp / $pendapatan) * 100, 1) : 0;
        $coverPct = $pengeluaran > 0 ? min(100, round(($pendapatan / $pengeluaran) * 100, 1)) : ($pendapatan > 0 ? 100 : 0);

        $recent = [];
        if (Schema::hasTable('kp_egg_sales')) {
            $q = DB::table('kp_egg_sales')->orderByDesc('tanggal')->orderByDesc('id')->limit(6);
            if (Schema::hasColumn('kp_egg_sales', 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            foreach ($q->get() as $r) {
                $recent[] = [
                    'id' => 'KP-H-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama_pelanggan ?? 'Pelanggan Telur',
                    'sub_detail' => ($r->nomor_transaksi ?? '-') . ' • ' . number_format((float) ($r->jumlah_kg ?? 0), 1, ',', '.') . ' kg',
                    'uraian' => 'Penjualan Telur (Hewani)',
                    'status' => $r->status_pembayaran ?? 'Lunas',
                    'status_tone' => strtolower((string) ($r->status_pembayaran ?? 'lunas')) === 'lunas' ? 'emerald' : 'amber',
                    'nominal' => (float) ($r->total_harga ?? 0),
                ];
            }
        }
        if (Schema::hasTable('kp_plant_sales')) {
            $q = DB::table('kp_plant_sales')->orderByDesc('tanggal')->orderByDesc('id')->limit(4);
            if (Schema::hasColumn('kp_plant_sales', 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            foreach ($q->get() as $r) {
                $recent[] = [
                    'id' => 'KP-N-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama_pelanggan ?? 'Pelanggan Nabati',
                    'sub_detail' => $r->nomor_transaksi ?? '-',
                    'uraian' => 'Penjualan Hasil Panen (Nabati)',
                    'status' => $r->status_pembayaran ?? 'Lunas',
                    'status_tone' => strtolower((string) ($r->status_pembayaran ?? 'lunas')) === 'lunas' ? 'emerald' : 'amber',
                    'nominal' => (float) ($r->total_harga ?? 0),
                ];
            }
        }
        usort($recent, fn ($a, $b) => strcmp($b['sort_date'], $a['sort_date']));
        $recent = array_slice($recent, 0, 10);

        $series = $summary['monthly_series'] ?? [];
        $expenseItems = array_map(fn ($row) => [
            'label' => $row['kategori'],
            'value' => (float) $row['total'],
            'format' => 'currency',
            'pct' => $pengeluaran > 0 ? round(((float) $row['total'] / $pengeluaran) * 100, 1) : 0,
        ], $m['expense_breakdown'] ?? []);

        $incomeItems = array_map(fn ($row) => [
            'label' => $row['kategori'],
            'value' => (float) $row['total'],
            'format' => 'currency',
            'pct' => $pendapatan > 0 ? round(((float) $row['total'] / $pendapatan) * 100, 1) : 0,
        ], $m['income_breakdown'] ?? []);

        return [
            'unit' => [
                'slug' => 'ketahanan-pangan',
                'nama' => 'Unit Ketahanan Pangan',
                'subtitle' => 'Sub-unit Hewani (Ayam Petelur) & Sub-unit Nabati (Pertanian)',
                'icon' => 'agriculture',
                'operational_url' => route('kp.hewani.dashboard'),
                'report_url' => route('kp.report.laba-rugi'),
            ],
            'period' => $periodMeta,
            'lastUpdated' => now('Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB',
            'dataAvailable' => (bool) ($summary['data_available'] ?? false),
            'unavailableReason' => $summary['unavailable_reason'] ?? null,
            'accountingNote' => $summary['accounting_note'] ?? null,
            'quickActions' => [
                [
                    'title' => 'Buka Dashboard Ketahanan Pangan',
                    'subtitle' => 'Monitoring kandang, stok pakan & telur',
                    'href' => route('kp.hewani.dashboard'),
                    'icon' => 'agriculture',
                    'tone' => 'emerald',
                ],
                [
                    'title' => 'Produksi Telur Harian',
                    'subtitle' => 'Catat panen telur & cetak PDF',
                    'href' => route('kp.production.index'),
                    'icon' => 'egg',
                    'tone' => 'blue',
                ],
                [
                    'title' => 'Laporan Laba Rugi Unit',
                    'subtitle' => 'Rekap pendapatan, biaya tetap & variabel',
                    'href' => route('kp.report.laba-rugi'),
                    'icon' => 'assessment',
                    'tone' => 'indigo',
                ],
            ],
            'kpiCards' => [
                ['label' => 'Produksi Telur (Periode)', 'value' => (float) ($m['produksi_telur_kg_periode'] ?? 0), 'format' => 'kg', 'icon' => 'egg', 'tone' => 'emerald'],
                ['label' => 'Stok Pakan Layer', 'value' => (float) ($m['stok_pakan_kg'] ?? 0), 'format' => 'kg', 'icon' => 'inventory_2', 'tone' => 'indigo'],
                ['label' => 'Total Pendapatan', 'value' => $pendapatan, 'format' => 'currency', 'icon' => 'trending_up', 'tone' => 'blue'],
                ['label' => 'Total Pengeluaran', 'value' => $pengeluaran, 'format' => 'currency', 'icon' => 'trending_down', 'tone' => 'rose'],
            ],
            'progressPanel' => [
                'title' => 'Ringkasan Keuangan Periode',
                'rows' => [
                    ['label' => 'Pendapatan Hewani (Telur & Lain)', 'value' => $hewaniRp, 'format' => 'currency'],
                    ['label' => 'Pendapatan Nabati (Panen Tani)', 'value' => $nabatiRp, 'format' => 'currency'],
                    ['label' => 'Laba / Rugi Bersih Periode', 'value' => $laba, 'format' => 'currency', 'highlight' => true],
                ],
                'progressLabel' => 'Rasio Tutup Biaya (Pendapatan vs Pengeluaran)',
                'progressPct' => $coverPct,
                'progressMeta' => 'Stok Telur siap jual: ' . number_format((float) ($m['stok_telur_kg'] ?? 0), 1, ',', '.') . ' kg • Penjualan: ' . number_format((float) ($m['penjualan_telur_kg_periode'] ?? 0), 1, ',', '.') . ' kg',
                'boxes' => [
                    ['label' => 'Transaksi Penjualan', 'value' => (int) ($m['total_transaksi_periode'] ?? 0), 'sub' => 'transaksi periode', 'tone' => 'blue'],
                    ['label' => 'Pelanggan Hewani', 'value' => (int) ($m['pelanggan_hewani'] ?? 0), 'sub' => 'terdaftar aktif', 'tone' => 'emerald'],
                ],
            ],
            'statusRing' => [
                'title' => 'Kontribusi Sub-Unit (Hewani vs Nabati)',
                'percentage' => $hewaniPct,
                'centerLabel' => 'Hewani',
                'primaryLabel' => 'Sub-Unit Hewani',
                'primaryValue' => 'Rp ' . number_format($hewaniRp, 0, ',', '.'),
                'secondaryLabel' => 'Sub-Unit Nabati',
                'secondaryValue' => 'Rp ' . number_format($nabatiRp, 0, ',', '.'),
            ],
            'monthlyChart' => [
                'title' => 'Grafik Keuangan Bulanan Ketahanan Pangan (6 Bulan)',
                'labels' => array_column($series, 'bulan'),
                'seriesA' => ['label' => 'Pendapatan', 'data' => array_map(fn ($r) => (float) ($r['pendapatan'] ?? 0), $series), 'color' => 'rgb(37, 99, 235)'],
                'seriesB' => ['label' => 'Pengeluaran', 'data' => array_map(fn ($r) => (float) ($r['pengeluaran'] ?? 0), $series), 'color' => 'rgb(220, 38, 38)'],
            ],
            'recentTransactions' => $recent,
            'distributionPanels' => [
                [
                    'title' => 'Rincian Pendapatan per Sumber',
                    'items' => $incomeItems,
                ],
                [
                    'title' => 'Rincian Pengeluaran per Kategori Biaya',
                    'items' => $expenseItems,
                ],
            ],
            'financeCards' => [
                ['label' => 'Saldo Kas Gabungan', 'value' => (float) ($summary['saldo_kas'] ?? 0), 'sub' => 'Hewani + Nabati (Arus Kas)', 'tone' => 'blue'],
                ['label' => 'Kas Masuk Periode', 'value' => (float) ($m['kas_masuk_periode'] ?? 0), 'sub' => 'Total debit arus kas', 'tone' => 'emerald'],
                ['label' => 'Kas Keluar Periode', 'value' => (float) ($m['kas_keluar_periode'] ?? 0), 'sub' => 'Total kredit arus kas', 'tone' => 'rose'],
                ['label' => 'Piutang / Utang Usaha', 'value' => (float) ($m['piutang_usaha'] ?? 0), 'sub' => 'Utang rekanan: Rp ' . number_format((float) ($m['utang_usaha'] ?? 0), 0, ',', '.'), 'tone' => 'amber'],
            ],
        ];
    }

    private function buildPerdaganganBesar(array $periodMeta, Carbon $startDate, Carbon $endDate): array
    {
        $summary = $this->pbService->getSummary($startDate, $endDate);
        $m = $summary['metrics'] ?? [];

        $pendapatanJasa = (float) ($summary['pendapatan_periode'] ?? 0);
        $biayaOps = (float) ($summary['pengeluaran_periode'] ?? 0);
        $labaBersih = (float) ($summary['laba_rugi_periode'] ?? 0);
        $marginPct = $pendapatanJasa > 0 ? max(0, min(100, round(($labaBersih / $pendapatanJasa) * 100, 1))) : 0;

        $recent = [];
        if (Schema::hasTable('pb_transaksi_laku_pandai')) {
            $q = DB::table('pb_transaksi_laku_pandai')->orderByDesc('tanggal')->orderByDesc('id')->limit(4);
            if (Schema::hasColumn('pb_transaksi_laku_pandai', 'deleted_at')) $q->whereNull('deleted_at');
            foreach ($q->get() as $r) {
                $recent[] = [
                    'id' => 'LP-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama_nasabah ?? '-',
                    'sub_detail' => ($r->nomor_transaksi ?? '-') . ' • Laku Pandai',
                    'uraian' => $r->jenis_transaksi ?? 'Layanan Laku Pandai',
                    'status' => $r->status_pembayaran ?? 'Lunas',
                    'status_tone' => ($r->status_pembayaran ?? '') === 'Hutang' ? 'amber' : 'emerald',
                    'nominal' => (float) ($r->pendapatan_jasa_cash ?? 0) + (float) ($r->pendapatan_jasa_rekening ?? 0),
                ];
            }
        }
        if (Schema::hasTable('pb_transaksi_samsat')) {
            $q = DB::table('pb_transaksi_samsat')->orderByDesc('tanggal')->orderByDesc('id')->limit(3);
            if (Schema::hasColumn('pb_transaksi_samsat', 'deleted_at')) $q->whereNull('deleted_at');
            foreach ($q->get() as $r) {
                $recent[] = [
                    'id' => 'SM-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama_wajib_pajak ?? '-',
                    'sub_detail' => ($r->nomor_transaksi ?? '-') . ' • Samsat',
                    'uraian' => 'Pajak Kendaraan (' . ($r->nomor_polisi ?? '-') . ')',
                    'status' => $r->status_transaksi ?? 'SUCCES',
                    'status_tone' => ($r->status_transaksi ?? '') === 'SUCCES' ? 'emerald' : 'amber',
                    'nominal' => (float) ($r->biaya_jasa_bumdes ?? 0),
                ];
            }
        }
        if (Schema::hasTable('pb_transaksi_pbb')) {
            $q = DB::table('pb_transaksi_pbb')->orderByDesc('tanggal')->orderByDesc('id')->limit(3);
            if (Schema::hasColumn('pb_transaksi_pbb', 'deleted_at')) $q->whereNull('deleted_at');
            foreach ($q->get() as $r) {
                $recent[] = [
                    'id' => 'PBB-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama_wajib_pajak ?? '-',
                    'sub_detail' => ($r->nomor_transaksi ?? '-') . ' • PBB',
                    'uraian' => 'Pajak PBB Thn ' . ($r->tahun_pajak ?? '-'),
                    'status' => $r->status ?? 'SUCCES',
                    'status_tone' => ($r->status ?? '') === 'SUCCES' ? 'emerald' : 'amber',
                    'nominal' => (float) ($r->biaya_admin ?? 0),
                ];
            }
        }
        if (Schema::hasTable('pb_transaksi_umum')) {
            $q = DB::table('pb_transaksi_umum')->orderByDesc('tanggal')->orderByDesc('id')->limit(3);
            if (Schema::hasColumn('pb_transaksi_umum', 'deleted_at')) $q->whereNull('deleted_at');
            foreach ($q->get() as $r) {
                $recent[] = [
                    'id' => 'UM-' . $r->id,
                    'tanggal' => $this->formatDate($r->tanggal),
                    'sort_date' => (string) $r->tanggal,
                    'subjek' => $r->nama_pelanggan ?? '-',
                    'sub_detail' => ($r->nomor_transaksi ?? '-') . ' • Umum/PPOB',
                    'uraian' => $r->jenis_transaksi ?? 'Transaksi Umum',
                    'status' => $r->status ?? 'SUCCES',
                    'status_tone' => ($r->status ?? '') === 'SUCCES' ? 'emerald' : 'amber',
                    'nominal' => (float) ($r->biaya_jasa_agen ?? 0),
                ];
            }
        }
        usort($recent, fn ($a, $b) => strcmp($b['sort_date'], $a['sort_date']));
        $recent = array_slice($recent, 0, 10);

        $series = $summary['monthly_series'] ?? [];
        $layanan = $m['layanan_breakdown'] ?? [];
        $totalTrx = max(0, (int) ($m['total_transaksi'] ?? 0));

        $layananItems = [
            ['label' => 'Laku Pandai (' . ($layanan['laku_pandai']['count'] ?? 0) . ' trx)', 'value' => (float) ($layanan['laku_pandai']['pendapatan'] ?? 0), 'format' => 'currency', 'pct' => $pendapatanJasa > 0 ? round(((float) ($layanan['laku_pandai']['pendapatan'] ?? 0) / $pendapatanJasa) * 100, 1) : 0],
            ['label' => 'Samsat Budiman (' . ($layanan['samsat']['count'] ?? 0) . ' trx)', 'value' => (float) ($layanan['samsat']['pendapatan'] ?? 0), 'format' => 'currency', 'pct' => $pendapatanJasa > 0 ? round(((float) ($layanan['samsat']['pendapatan'] ?? 0) / $pendapatanJasa) * 100, 1) : 0],
            ['label' => 'Pajak PBB (' . ($layanan['pbb']['count'] ?? 0) . ' trx)', 'value' => (float) ($layanan['pbb']['pendapatan'] ?? 0), 'format' => 'currency', 'pct' => $pendapatanJasa > 0 ? round(((float) ($layanan['pbb']['pendapatan'] ?? 0) / $pendapatanJasa) * 100, 1) : 0],
            ['label' => 'Transaksi Umum / PPOB (' . ($layanan['umum']['count'] ?? 0) . ' trx)', 'value' => (float) ($layanan['umum']['pendapatan'] ?? 0), 'format' => 'currency', 'pct' => $pendapatanJasa > 0 ? round(((float) ($layanan['umum']['pendapatan'] ?? 0) / $pendapatanJasa) * 100, 1) : 0],
        ];

        $expenseItems = array_map(fn ($row) => [
            'label' => $row['kategori'],
            'value' => (float) $row['total'],
            'format' => 'currency',
            'pct' => $biayaOps > 0 ? round(((float) $row['total'] / $biayaOps) * 100, 1) : 0,
        ], $m['expense_breakdown'] ?? []);

        return [
            'unit' => [
                'slug' => 'perdagangan-besar',
                'nama' => 'Unit Perdagangan Besar',
                'subtitle' => 'Laku Pandai, Samsat Budiman, PBB & Layanan PPOB',
                'icon' => 'local_shipping',
                'operational_url' => route('pb.dashboard'),
                'report_url' => route('pb.laporan.index'),
            ],
            'period' => $periodMeta,
            'lastUpdated' => now('Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB',
            'dataAvailable' => (bool) ($summary['data_available'] ?? false),
            'unavailableReason' => $summary['unavailable_reason'] ?? null,
            'accountingNote' => $summary['accounting_note'] ?? null,
            'quickActions' => [
                [
                    'title' => 'Buka Dashboard Perdagangan Besar',
                    'subtitle' => 'Masuk ke panel operasional semua layanan',
                    'href' => route('pb.dashboard'),
                    'icon' => 'storefront',
                    'tone' => 'emerald',
                ],
                [
                    'title' => 'Transaksi Laku Pandai',
                    'subtitle' => 'Input layanan perbankan & cetak struk',
                    'href' => route('pb.laku-pandai.index'),
                    'icon' => 'point_of_sale',
                    'tone' => 'blue',
                ],
                [
                    'title' => 'Laporan & Rekap Unit',
                    'subtitle' => 'Lihat laporan pendapatan jasa & PDF',
                    'href' => route('pb.laporan.index'),
                    'icon' => 'summarize',
                    'tone' => 'indigo',
                ],
            ],
            'kpiCards' => [
                ['label' => 'Total Transaksi', 'value' => $totalTrx, 'format' => 'number', 'suffix' => 'Trx', 'icon' => 'receipt_long', 'tone' => 'blue'],
                ['label' => 'Volume Perputaran', 'value' => (float) ($m['volume_perputaran'] ?? 0), 'format' => 'currency', 'icon' => 'sync_alt', 'tone' => 'indigo'],
                ['label' => 'Pendapatan Jasa BUMDes', 'value' => $pendapatanJasa, 'format' => 'currency', 'icon' => 'trending_up', 'tone' => 'emerald'],
                ['label' => 'Laba Bersih Unit', 'value' => $labaBersih, 'format' => 'currency', 'icon' => 'account_balance', 'tone' => $labaBersih >= 0 ? 'blue' : 'rose'],
            ],
            'progressPanel' => [
                'title' => 'Pendapatan Jasa & Laba Bersih Periode',
                'rows' => [
                    ['label' => 'Total Pendapatan Jasa (4 Layanan)', 'value' => $pendapatanJasa, 'format' => 'currency'],
                    ['label' => 'Biaya Operasional Unit', 'value' => $biayaOps, 'format' => 'currency'],
                    ['label' => 'Laba Bersih Operasional', 'value' => $labaBersih, 'format' => 'currency', 'highlight' => true],
                ],
                'progressLabel' => 'Margin Laba Bersih terhadap Pendapatan Jasa',
                'progressPct' => $marginPct,
                'progressMeta' => "{$totalTrx} transaksi tercatat pada 4 layanan • Nasabah terdaftar: " . (int) ($m['nasabah_terdaftar'] ?? 0),
                'boxes' => [
                    ['label' => 'Kas Tunai (Fisik)', 'value' => 'Rp ' . number_format((float) ($m['saldo_kas_tunai'] ?? $m['saldo_cash_lp'] ?? 0), 0, ',', '.'), 'sub' => 'posisi kas tunai', 'tone' => 'blue'],
                    ['label' => 'Kas Bank (Rekening)', 'value' => 'Rp ' . number_format((float) ($m['saldo_kas_bank'] ?? $m['saldo_rekening_lp'] ?? 0), 0, ',', '.'), 'sub' => 'posisi rekening', 'tone' => 'emerald'],
                ],
            ],
            'statusRing' => [
                'title' => 'Efisiensi Margin Laba Unit',
                'percentage' => $marginPct,
                'centerLabel' => 'Margin',
                'primaryLabel' => 'Laba Bersih',
                'primaryValue' => 'Rp ' . number_format($labaBersih, 0, ',', '.'),
                'secondaryLabel' => 'Biaya Ops',
                'secondaryValue' => 'Rp ' . number_format($biayaOps, 0, ',', '.'),
            ],
            'monthlyChart' => [
                'title' => 'Grafik Keuangan Bulanan Perdagangan Besar (6 Bulan)',
                'labels' => array_column($series, 'bulan'),
                'seriesA' => ['label' => 'Pendapatan Jasa', 'data' => array_map(fn ($r) => (float) ($r['pendapatan'] ?? 0), $series), 'color' => 'rgb(37, 99, 235)'],
                'seriesB' => ['label' => 'Biaya Operasional', 'data' => array_map(fn ($r) => (float) ($r['pengeluaran'] ?? 0), $series), 'color' => 'rgb(220, 38, 38)'],
            ],
            'recentTransactions' => $recent,
            'distributionPanels' => [
                [
                    'title' => 'Pendapatan Jasa per Layanan',
                    'items' => $layananItems,
                ],
                [
                    'title' => 'Rincian Biaya Operasional',
                    'items' => $expenseItems,
                ],
            ],
            'financeCards' => [
                ['label' => 'Saldo Kas Total Unit', 'value' => (float) ($summary['saldo_kas'] ?? 0), 'sub' => 'Gabungan Tunai & Rekening Bank', 'tone' => 'blue'],
                ['label' => 'Kas Masuk Periode', 'value' => (float) ($m['kas_masuk_periode'] ?? 0), 'sub' => 'Mutasi kas masuk pb_kas', 'tone' => 'emerald'],
                ['label' => 'Kas Keluar Periode', 'value' => (float) ($m['kas_keluar_periode'] ?? 0), 'sub' => 'Mutasi kas keluar pb_kas', 'tone' => 'rose'],
                ['label' => 'Piutang Laku Pandai', 'value' => (float) ($m['piutang_usaha'] ?? 0), 'sub' => 'Transaksi berstatus Hutang', 'tone' => 'amber'],
            ],
        ];
    }

    private function formatDate($value): string
    {
        if (!$value) {
            return '-';
        }
        try {
            return Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
