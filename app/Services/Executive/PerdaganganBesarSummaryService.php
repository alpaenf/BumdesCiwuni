<?php

namespace App\Services\Executive;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PerdaganganBesarSummaryService
{
    /**
     * Agregasi read-only indikator Unit Perdagangan Besar (Laku Pandai, Samsat, PBB, PPOB, Kas, Biaya).
     * Khusus transaksi perantara/PPOB hanya menghitung pendapatan komisi/jasa/admin BUMDes.
     */
    public function getSummary(Carbon $startDate, Carbon $endDate): array
    {
        $hasAnyPbTable = Schema::hasTable('pb_transaksi_laku_pandai')
            || Schema::hasTable('pb_transaksi_samsat')
            || Schema::hasTable('pb_transaksi_pbb')
            || Schema::hasTable('pb_transaksi_umum');

        if (!$hasAnyPbTable) {
            return [
                'data_available' => false,
                'unavailable_reason' => 'Tabel operasional Perdagangan Besar belum dimigrasi pada database aktif.',
                'pendapatan_periode' => null,
                'pengeluaran_periode' => null,
                'laba_rugi_periode' => null,
                'saldo_kas' => null,
                'metrics' => [],
                'monthly_series' => [],
            ];
        }

        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        // 1. Laku Pandai
        $lpCount = 0;
        $lpVolume = 0.0;
        $lpJasa = 0.0;
        $saldoCashLp = 0.0;
        $saldoRekeningLp = 0.0;
        if (Schema::hasTable('pb_transaksi_laku_pandai')) {
            $lpQ = $this->activeQuery('pb_transaksi_laku_pandai')->whereBetween('tanggal', [$startStr, $endStr]);
            $lpCount = (int) (clone $lpQ)->count();
            $lpJasa = (float) (clone $lpQ)->sum('pendapatan_jasa_cash') + (float) (clone $lpQ)->sum('pendapatan_jasa_rekening');
            $lpVolume = (float) (clone $lpQ)->sum('cash_masuk') + (float) (clone $lpQ)->sum('rekening_masuk');

            $latestLp = $this->activeQuery('pb_transaksi_laku_pandai')->orderByDesc('tanggal')->orderByDesc('id')->first();
            if ($latestLp) {
                $saldoCashLp = (float) ($latestLp->saldo_cash ?? 0);
                $saldoRekeningLp = (float) ($latestLp->saldo_rekening ?? 0);
            }
        }

        // 2. Samsat Budiman
        $samsatCount = 0;
        $samsatVolume = 0.0;
        $samsatJasa = 0.0;
        if (Schema::hasTable('pb_transaksi_samsat')) {
            $smQ = $this->activeQuery('pb_transaksi_samsat')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->where('status_transaksi', 'SUCCES');
            $samsatCount = (int) (clone $smQ)->count();
            $samsatJasa = (float) (clone $smQ)->sum('biaya_jasa_bumdes');
            $samsatVolume = (float) (clone $smQ)->sum('total_pembayaran');
        }

        // 3. PBB
        $pbbCount = 0;
        $pbbVolume = 0.0;
        $pbbJasa = 0.0;
        if (Schema::hasTable('pb_transaksi_pbb')) {
            $pbbQ = $this->activeQuery('pb_transaksi_pbb')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->where('status', 'SUCCES');
            $pbbCount = (int) (clone $pbbQ)->count();
            $pbbJasa = (float) (clone $pbbQ)->sum('biaya_admin');
            $pbbVolume = (float) (clone $pbbQ)->sum('total_bayar');
        }

        // 4. Transaksi Umum / PPOB
        $umumCount = 0;
        $umumVolume = 0.0;
        $umumJasa = 0.0;
        if (Schema::hasTable('pb_transaksi_umum')) {
            $umQ = $this->activeQuery('pb_transaksi_umum')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->where('status', 'SUCCES');
            $umumCount = (int) (clone $umQ)->count();
            $umumJasa = (float) (clone $umQ)->sum('biaya_jasa_agen');
            $umumVolume = (float) (clone $umQ)->sum('total_bayar');
        }

        // 5. Kas & Biaya Operasional
        $biayaOperasional = Schema::hasTable('pb_biaya_operasional')
            ? (float) $this->activeQuery('pb_biaya_operasional')->whereBetween('tanggal', [$startStr, $endStr])->sum('nominal')
            : 0.0;

        $expenseBreakdown = [];
        if (Schema::hasTable('pb_biaya_operasional')) {
            $expenseBreakdown = $this->activeQuery('pb_biaya_operasional')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->select('kategori_biaya', DB::raw('SUM(nominal) as total'))
                ->groupBy('kategori_biaya')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'kategori' => (string) $row->kategori_biaya,
                    'total' => round((float) $row->total, 2),
                ])
                ->all();
        }

        $saldoKasTunai = null;
        $saldoKasBank = null;
        $saldoKasUnit = null;
        $kasMasukPeriode = 0.0;
        $kasKeluarPeriode = 0.0;

        if (Schema::hasTable('pb_kas')) {
            $kasMasukTunai = (float) $this->activeQuery('pb_kas')->where('tipe_kas', 'Tunai')->where('jenis', 'masuk')->sum('nominal');
            $kasKeluarTunai = (float) $this->activeQuery('pb_kas')->where('tipe_kas', 'Tunai')->where('jenis', 'keluar')->sum('nominal');
            $saldoKasTunai = $kasMasukTunai - $kasKeluarTunai;

            $kasMasukBank = (float) $this->activeQuery('pb_kas')->where('tipe_kas', 'Rekening')->where('jenis', 'masuk')->sum('nominal');
            $kasKeluarBank = (float) $this->activeQuery('pb_kas')->where('tipe_kas', 'Rekening')->where('jenis', 'keluar')->sum('nominal');
            $saldoKasBank = $kasMasukBank - $kasKeluarBank;

            $saldoKasUnit = $saldoKasTunai + $saldoKasBank;

            $kasMasukPeriode = (float) $this->activeQuery('pb_kas')->whereBetween('tanggal', [$startStr, $endStr])->where('jenis', 'masuk')->sum('nominal');
            $kasKeluarPeriode = (float) $this->activeQuery('pb_kas')->whereBetween('tanggal', [$startStr, $endStr])->where('jenis', 'keluar')->sum('nominal');
        }

        // Piutang transaksi Laku Pandai (status_pembayaran = Hutang)
        $piutangLakuPandai = Schema::hasTable('pb_transaksi_laku_pandai')
            ? (float) $this->activeQuery('pb_transaksi_laku_pandai')
                ->where('status_pembayaran', 'Hutang')
                ->selectRaw('COALESCE(SUM(CASE WHEN harga_konsumen > 0 THEN harga_konsumen ELSE (rekening_keluar + cash_keluar) END), 0) as total')
                ->value('total')
            : 0.0;

        $totalPendapatanJasa = $lpJasa + $samsatJasa + $pbbJasa + $umumJasa;
        $totalVolumeTransaksi = $lpVolume + $samsatVolume + $pbbVolume + $umumVolume;
        $labaBersih = $totalPendapatanJasa - $biayaOperasional;

        $nasabahTerdaftar = Schema::hasTable('pb_nasabah_laku_pandai')
            ? (int) $this->activeQuery('pb_nasabah_laku_pandai')->count()
            : 0;

        return [
            'data_available' => true,
            'unavailable_reason' => null,
            'pendapatan_periode' => round($totalPendapatanJasa, 2),
            'pengeluaran_periode' => round($biayaOperasional, 2),
            'laba_rugi_periode' => round($labaBersih, 2),
            'saldo_kas' => $saldoKasUnit !== null ? round($saldoKasUnit, 2) : round($saldoCashLp + $saldoRekeningLp, 2),
            'accounting_note' => 'Pendapatan unit hanya menghitung jasa/komisi/admin BUMDes (tidak termasuk perputaran uang titipan/PPOB nasabah). Saldo kas dipisahkan Tunai dan Rekening Bank pada pb_kas.',
            'metrics' => [
                'total_transaksi' => $lpCount + $samsatCount + $pbbCount + $umumCount,
                'volume_perputaran' => round($totalVolumeTransaksi, 2),
                'pendapatan_jasa' => round($totalPendapatanJasa, 2),
                'biaya_operasional' => round($biayaOperasional, 2),
                'saldo_kas_tunai' => $saldoKasTunai !== null ? round($saldoKasTunai, 2) : null,
                'saldo_kas_bank' => $saldoKasBank !== null ? round($saldoKasBank, 2) : null,
                'saldo_cash_lp' => round($saldoCashLp, 2),
                'saldo_rekening_lp' => round($saldoRekeningLp, 2),
                'kas_masuk_periode' => round($kasMasukPeriode, 2),
                'kas_keluar_periode' => round($kasKeluarPeriode, 2),
                'piutang_usaha' => round($piutangLakuPandai, 2),
                'utang_usaha' => null,
                'nasabah_terdaftar' => $nasabahTerdaftar,
                'expense_breakdown' => $expenseBreakdown,
                'income_breakdown' => [
                    ['kategori' => 'Jasa Agen Laku Pandai', 'total' => round($lpJasa, 2)],
                    ['kategori' => 'Biaya Jasa Samsat Budiman', 'total' => round($samsatJasa, 2)],
                    ['kategori' => 'Biaya Admin PBB', 'total' => round($pbbJasa, 2)],
                    ['kategori' => 'Jasa Transaksi Umum & PPOB', 'total' => round($umumJasa, 2)],
                ],
                'layanan_breakdown' => [
                    'laku_pandai' => ['count' => $lpCount, 'pendapatan' => round($lpJasa, 2), 'volume' => round($lpVolume, 2)],
                    'samsat' => ['count' => $samsatCount, 'pendapatan' => round($samsatJasa, 2), 'volume' => round($samsatVolume, 2)],
                    'pbb' => ['count' => $pbbCount, 'pendapatan' => round($pbbJasa, 2), 'volume' => round($pbbVolume, 2)],
                    'umum' => ['count' => $umumCount, 'pendapatan' => round($umumJasa, 2), 'volume' => round($umumVolume, 2)],
                ],
            ],
            'monthly_series' => $this->buildMonthlySeries($endDate),
        ];
    }

    private function activeQuery(string $table)
    {
        $query = DB::table($table);
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        return $query;
    }

    private function buildMonthlySeries(Carbon $anchorDate): array
    {
        $series = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $anchorDate->copy()->startOfMonth()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();

            $jasa = 0.0;
            if (Schema::hasTable('pb_transaksi_laku_pandai')) {
                $q = $this->activeQuery('pb_transaksi_laku_pandai')->whereBetween('tanggal', [$start, $end]);
                $jasa += (float) (clone $q)->sum('pendapatan_jasa_cash') + (float) (clone $q)->sum('pendapatan_jasa_rekening');
            }
            if (Schema::hasTable('pb_transaksi_samsat')) {
                $jasa += (float) $this->activeQuery('pb_transaksi_samsat')
                    ->whereBetween('tanggal', [$start, $end])
                    ->where('status_transaksi', 'SUCCES')
                    ->sum('biaya_jasa_bumdes');
            }
            if (Schema::hasTable('pb_transaksi_pbb')) {
                $jasa += (float) $this->activeQuery('pb_transaksi_pbb')
                    ->whereBetween('tanggal', [$start, $end])
                    ->where('status', 'SUCCES')
                    ->sum('biaya_admin');
            }
            if (Schema::hasTable('pb_transaksi_umum')) {
                $jasa += (float) $this->activeQuery('pb_transaksi_umum')
                    ->whereBetween('tanggal', [$start, $end])
                    ->where('status', 'SUCCES')
                    ->sum('biaya_jasa_agen');
            }

            $biaya = Schema::hasTable('pb_biaya_operasional')
                ? (float) $this->activeQuery('pb_biaya_operasional')->whereBetween('tanggal', [$start, $end])->sum('nominal')
                : 0.0;

            $kasMasuk = Schema::hasTable('pb_kas')
                ? (float) $this->activeQuery('pb_kas')->whereBetween('tanggal', [$start, $end])->where('jenis', 'masuk')->sum('nominal')
                : 0.0;
            $kasKeluar = Schema::hasTable('pb_kas')
                ? (float) $this->activeQuery('pb_kas')->whereBetween('tanggal', [$start, $end])->where('jenis', 'keluar')->sum('nominal')
                : 0.0;

            $series[] = [
                'key' => $m->format('Y-m'),
                'bulan' => $m->translatedFormat('M Y'),
                'pendapatan' => round($jasa, 2),
                'pengeluaran' => round($biaya, 2),
                'kas_masuk' => round($kasMasuk, 2),
                'kas_keluar' => round($kasKeluar, 2),
            ];
        }

        return $series;
    }
}
