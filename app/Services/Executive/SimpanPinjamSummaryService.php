<?php

namespace App\Services\Executive;

use App\Models\Pinjaman;
use App\Services\PinjamanStatusService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SimpanPinjamSummaryService
{
    public function __construct(
        private PinjamanStatusService $statusService
    ) {}

    /**
     * Agregasi read-only indikator Unit Simpan Pinjam pada periode tertentu.
     */
    public function getSummary(Carbon $startDate, Carbon $endDate): array
    {
        $requiredTables = ['nasabah', 'tabungan', 'transaksi_tabungan', 'pinjaman', 'angsuran'];
        foreach ($requiredTables as $table) {
            if (!Schema::hasTable($table)) {
                return [
                    'data_available' => false,
                    'unavailable_reason' => "Tabel operasional ({$table}) belum tersedia pada database.",
                    'pendapatan_periode' => null,
                    'pengeluaran_periode' => null,
                    'laba_rugi_periode' => null,
                    'saldo_kas' => null,
                    'metrics' => [],
                    'loan_stats' => ['aktif' => 0, 'lunas' => 0, 'menunggak' => 0, 'kredit_macet' => 0],
                    'monthly_series' => [],
                ];
            }
        }

        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $totalNasabah = (int) DB::table('nasabah')->count();
        $totalTabunganReguler = (float) DB::table('tabungan')->where('jenis_tabungan', 'reguler')->sum('saldo');
        $totalTabunganSembako = (float) DB::table('tabungan')->where('jenis_tabungan', 'sembako')->sum('saldo');
        $totalTabungan = $totalTabunganReguler + $totalTabunganSembako;

        $totalPiutang = (float) DB::table('pinjaman')->where('status', 'aktif')->sum('sisa_pinjaman');
        $pinjamanDisalurkanPeriode = (float) DB::table('pinjaman')
            ->whereBetween('tanggal_akad', [$startStr, $endStr])
            ->sum('pinjaman_pokok');
        $jumlahAkadPeriode = (int) DB::table('pinjaman')
            ->whereBetween('tanggal_akad', [$startStr, $endStr])
            ->count();

        // Eager load angsuran agar bebas N+1 dan tetap murni read-only
        $pinjamanAktif = Pinjaman::with('angsuran')->where('status', 'aktif')->get();
        $loanStats = [
            'aktif' => 0,
            'lunas' => (int) DB::table('pinjaman')->where('status', 'lunas')->count(),
            'menunggak' => 0,
            'kredit_macet' => 0,
        ];

        $totalPiutangPokok = 0.0;
        foreach ($pinjamanAktif as $pinjaman) {
            if ((float) $pinjaman->total_tagihan > 0) {
                $totalPiutangPokok += ((float) $pinjaman->pinjaman_pokok / (float) $pinjaman->total_tagihan) * (float) $pinjaman->sisa_pinjaman;
            }

            $status = $this->statusService->status($pinjaman);
            if ($status === 'kredit-macet') {
                $loanStats['kredit_macet']++;
            } elseif ($status === 'menunggak') {
                $loanStats['menunggak']++;
            } else {
                $loanStats['aktif']++;
            }
        }

        // Transaksi pada periode filter
        $totalSetorPeriode = (float) DB::table('transaksi_tabungan')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->where('jenis_transaksi', 'setor')
            ->sum('nominal');

        $totalTarikPeriode = (float) DB::table('transaksi_tabungan')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->whereIn('jenis_transaksi', ['tarik', 'tarik_tunai', 'tarik_sembako', 'tutup_periode'])
            ->sum('nominal');

        $jumlahTransaksiTabunganPeriode = (int) DB::table('transaksi_tabungan')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->count();

        $totalAngsuranPeriode = (float) DB::table('angsuran')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->sum('jumlah_bayar');

        $jumlahAngsuranPeriode = (int) DB::table('angsuran')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->count();

        // Pendapatan BUMDes: proporsi bunga angsuran + biaya administrasi tabungan
        // (bukan total nominal setor/tarik atau piutang)
        $pendapatanBungaPeriode = (float) DB::table('angsuran')
            ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
            ->whereBetween('angsuran.tanggal', [$startStr, $endStr])
            ->sum(DB::raw('((pinjaman.pinjaman_pokok * pinjaman.bunga / 100) / GREATEST(pinjaman.total_tagihan, 1)) * angsuran.jumlah_bayar'));

        $pendapatanAdminTabunganPeriode = (float) DB::table('transaksi_tabungan')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->sum('administrasi');

        $pendapatanPeriode = round($pendapatanBungaPeriode + $pendapatanAdminTabunganPeriode, 2);

        // Tren 6 bulan terakhir berdasarkan bulan akhir periode
        $monthlySeries = $this->buildMonthlySeries($endDate);

        return [
            'data_available' => true,
            'unavailable_reason' => null,
            'pendapatan_periode' => $pendapatanPeriode,
            'pengeluaran_periode' => null, // Belum ada tabel pengeluaran operasional di Simpan Pinjam
            'laba_rugi_periode' => null,
            'saldo_kas' => null, // Tabungan merupakan dana nasabah, bukan kas bersih unit
            'accounting_note' => 'Pendapatan berasal dari estimasi proporsi bunga angsuran & admin tabungan. Pencatatan beban operasional Simpan Pinjam belum tersedia di database.',
            'metrics' => [
                'nasabah' => $totalNasabah,
                'total_tabungan' => round($totalTabungan, 2),
                'tabungan_reguler' => round($totalTabunganReguler, 2),
                'tabungan_sembako' => round($totalTabunganSembako, 2),
                'total_piutang' => round($totalPiutang, 2),
                'piutang_pokok' => round($totalPiutangPokok, 2),
                'pinjaman_disalurkan_periode' => round($pinjamanDisalurkanPeriode, 2),
                'jumlah_akad_periode' => $jumlahAkadPeriode,
                'pinjaman_aktif' => $loanStats['aktif'],
                'pinjaman_lunas' => $loanStats['lunas'],
                'tunggakan' => $loanStats['menunggak'],
                'kredit_macet' => $loanStats['kredit_macet'],
                'angsuran_periode' => round($totalAngsuranPeriode, 2),
                'jumlah_angsuran_periode' => $jumlahAngsuranPeriode,
                'setor_periode' => round($totalSetorPeriode, 2),
                'tarik_periode' => round($totalTarikPeriode, 2),
                'transaksi_periode' => $jumlahTransaksiTabunganPeriode + $jumlahAngsuranPeriode,
                'pendapatan_bunga' => round($pendapatanBungaPeriode, 2),
                'pendapatan_admin' => round($pendapatanAdminTabunganPeriode, 2),
            ],
            'loan_stats' => $loanStats,
            'monthly_series' => $monthlySeries,
        ];
    }

    private function buildMonthlySeries(Carbon $anchorDate): array
    {
        $series = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $anchorDate->copy()->startOfMonth()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();

            $setor = (float) DB::table('transaksi_tabungan')
                ->whereBetween('tanggal', [$start, $end])
                ->where('jenis_transaksi', 'setor')
                ->sum('nominal');

            $tarik = (float) DB::table('transaksi_tabungan')
                ->whereBetween('tanggal', [$start, $end])
                ->whereIn('jenis_transaksi', ['tarik', 'tarik_tunai', 'tarik_sembako', 'tutup_periode'])
                ->sum('nominal');

            $angsuran = (float) DB::table('angsuran')
                ->whereBetween('tanggal', [$start, $end])
                ->sum('jumlah_bayar');

            $bunga = (float) DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->whereBetween('angsuran.tanggal', [$start, $end])
                ->sum(DB::raw('((pinjaman.pinjaman_pokok * pinjaman.bunga / 100) / GREATEST(pinjaman.total_tagihan, 1)) * angsuran.jumlah_bayar'));

            $admin = (float) DB::table('transaksi_tabungan')
                ->whereBetween('tanggal', [$start, $end])
                ->sum('administrasi');

            $series[] = [
                'key' => $m->format('Y-m'),
                'bulan' => $m->translatedFormat('M Y'),
                'setor' => round($setor, 2),
                'tarik' => round($tarik, 2),
                'angsuran' => round($angsuran, 2),
                'pendapatan' => round($bunga + $admin, 2),
            ];
        }

        return $series;
    }
}
