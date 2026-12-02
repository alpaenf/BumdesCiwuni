<?php

namespace App\Services\Executive;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KetahananPanganSummaryService
{
    /**
     * Agregasi read-only indikator Unit Ketahanan Pangan (Hewani & Nabati).
     * Dilarang memanggil syncAndRecalculate() karena bersifat write.
     */
    public function getSummary(Carbon $startDate, Carbon $endDate): array
    {
        $hasHewaniTables = Schema::hasTable('kp_egg_productions')
            && Schema::hasTable('kp_egg_sales')
            && Schema::hasTable('kp_expenses')
            && Schema::hasTable('kp_cash_flows');

        $hasNabatiTables = Schema::hasTable('kp_plant_commodities')
            && Schema::hasTable('kp_plant_productions')
            && Schema::hasTable('kp_plant_sales');

        if (!$hasHewaniTables && !$hasNabatiTables) {
            return [
                'data_available' => false,
                'unavailable_reason' => 'Tabel operasional Ketahanan Pangan belum tersedia pada database.',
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

        // === HEWANI ===
        $pelangganHewani = Schema::hasTable('kp_customers')
            ? (int) $this->activeQuery('kp_customers')->count()
            : 0;

        $stokTelurKg = Schema::hasTable('kp_products')
            ? (float) DB::table('kp_products')->where('kode', 'TELUR-BGS')->value('stok_tersedia')
            : 0.0;

        $stokPakanKg = Schema::hasTable('kp_feed_stocks')
            ? (float) DB::table('kp_feed_stocks')->sum('stok_tersedia_kg')
            : 0.0;

        $produksiTelurKg = $hasHewaniTables
            ? (float) $this->activeQuery('kp_egg_productions')->whereBetween('tanggal', [$startStr, $endStr])->sum('produksi_kg')
            : 0.0;

        $penjualanTelurKg = $hasHewaniTables
            ? (float) $this->activeQuery('kp_egg_sales')->whereBetween('tanggal', [$startStr, $endStr])->sum('jumlah_kg')
            : 0.0;

        $penjualanTelurRp = $hasHewaniTables
            ? (float) $this->activeQuery('kp_egg_sales')->whereBetween('tanggal', [$startStr, $endStr])->sum('total_harga')
            : 0.0;

        $jumlahTransaksiTelur = $hasHewaniTables
            ? (int) $this->activeQuery('kp_egg_sales')->whereBetween('tanggal', [$startStr, $endStr])->count()
            : 0;

        $pendapatanLainHewani = Schema::hasTable('kp_other_incomes')
            ? (float) $this->activeQuery('kp_other_incomes')
                ->where('unit_kategori', 'hewani')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->sum('nominal')
            : 0.0;

        $pengeluaranHewani = $hasHewaniTables
            ? (float) $this->activeQuery('kp_expenses')
                ->where('unit_kategori', 'hewani')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->sum('nominal')
            : 0.0;

        $beliRekananKg = Schema::hasTable('kp_partner_purchases')
            ? (float) $this->activeQuery('kp_partner_purchases')->whereBetween('tanggal', [$startStr, $endStr])->sum('jumlah_kg')
            : 0.0;

        // Hitung posisi saldo kas secara read-only (modal awal setting + mutasi debit - kredit)
        $modalAwalHewani = 0.0;
        if (Schema::hasTable('landing_page_settings')) {
            $rawModal = DB::table('landing_page_settings')->where('key', 'kp_hewani_modal_awal')->value('value');
            $modalAwalHewani = is_numeric($rawModal) ? (float) $rawModal : 0.0;
        }
        $kasDebitHewani = $hasHewaniTables
            ? (float) $this->activeQuery('kp_cash_flows')->where('unit_kategori', 'hewani')->sum('debit')
            : 0.0;
        $kasKreditHewani = $hasHewaniTables
            ? (float) $this->activeQuery('kp_cash_flows')->where('unit_kategori', 'hewani')->sum('kredit')
            : 0.0;
        $saldoKasHewani = $modalAwalHewani + $kasDebitHewani - $kasKreditHewani;

        // === NABATI ===
        $jumlahKomoditas = $hasNabatiTables
            ? (int) $this->activeQuery('kp_plant_commodities')->count()
            : 0;

        $stokNabatiKg = $hasNabatiTables
            ? (float) $this->activeQuery('kp_plant_commodities')->sum('stok_tersedia')
            : 0.0;

        $produksiPanenKg = $hasNabatiTables
            ? (float) $this->activeQuery('kp_plant_productions')->whereBetween('tanggal', [$startStr, $endStr])->sum('jumlah_panen')
            : 0.0;

        $penjualanNabatiRp = $hasNabatiTables
            ? (float) $this->activeQuery('kp_plant_sales')->whereBetween('tanggal', [$startStr, $endStr])->sum('total_harga')
            : 0.0;

        $jumlahTransaksiNabati = $hasNabatiTables
            ? (int) $this->activeQuery('kp_plant_sales')->whereBetween('tanggal', [$startStr, $endStr])->count()
            : 0;

        $pengeluaranNabati = Schema::hasTable('kp_expenses')
            ? (float) $this->activeQuery('kp_expenses')
                ->where('unit_kategori', 'nabati')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->sum('nominal')
            : 0.0;

        $pendapatanLainNabati = Schema::hasTable('kp_other_incomes')
            ? (float) $this->activeQuery('kp_other_incomes')
                ->where('unit_kategori', 'nabati')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->sum('nominal')
            : 0.0;

        $kasDebitNabati = Schema::hasTable('kp_cash_flows')
            ? (float) $this->activeQuery('kp_cash_flows')->where('unit_kategori', 'nabati')->sum('debit')
            : 0.0;
        $kasKreditNabati = Schema::hasTable('kp_cash_flows')
            ? (float) $this->activeQuery('kp_cash_flows')->where('unit_kategori', 'nabati')->sum('kredit')
            : 0.0;
        $saldoKasNabati = $kasDebitNabati - $kasKreditNabati;

        // Kas masuk & keluar pada periode (sumber: kp_cash_flows, bukan duplikasi kp_expenses)
        $kasMasukPeriode = $hasHewaniTables
            ? (float) $this->activeQuery('kp_cash_flows')->whereBetween('tanggal', [$startStr, $endStr])->sum('debit')
            : 0.0;
        $kasKeluarPeriode = $hasHewaniTables
            ? (float) $this->activeQuery('kp_cash_flows')->whereBetween('tanggal', [$startStr, $endStr])->sum('kredit')
            : 0.0;

        // Piutang Usaha KP: penjualan telur / nabati yang belum Lunas
        $piutangTelur = $hasHewaniTables
            ? (float) $this->activeQuery('kp_egg_sales')
                ->where('status_pembayaran', '!=', 'Lunas')
                ->selectRaw('COALESCE(SUM(GREATEST(total_harga - COALESCE(jumlah_pembayaran, 0), 0)), 0) as total')
                ->value('total')
            : 0.0;
        $piutangNabati = $hasNabatiTables
            ? (float) $this->activeQuery('kp_plant_sales')
                ->where('status_pembayaran', '!=', 'Lunas')
                ->selectRaw('COALESCE(SUM(GREATEST(total_harga - COALESCE(jumlah_pembayaran, 0), 0)), 0) as total')
                ->value('total')
            : 0.0;
        $totalPiutangKp = $piutangTelur + $piutangNabati;

        // Utang Usaha KP: pembelian rekanan yang belum Lunas
        $totalUtangKp = Schema::hasTable('kp_partner_purchases')
            ? (float) $this->activeQuery('kp_partner_purchases')
                ->where('status_pembayaran', '!=', 'Lunas')
                ->sum('total_biaya')
            : 0.0;

        // Breakdown pengeluaran periode berdasarkan kategori biaya (hanya dari kp_expenses agar tidak double-count dg kp_feed_purchases)
        $expenseBreakdown = [];
        if (Schema::hasTable('kp_expenses')) {
            $expenseBreakdown = $this->activeQuery('kp_expenses')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->select('kategori_biaya', 'jenis_biaya', DB::raw('SUM(nominal) as total'))
                ->groupBy('kategori_biaya', 'jenis_biaya')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'kategori' => $row->kategori_biaya . ' (' . ucfirst((string) $row->jenis_biaya) . ')',
                    'total' => round((float) $row->total, 2),
                ])
                ->all();
        }

        // Agregat Gabungan Hewani + Nabati
        $totalPendapatan = $penjualanTelurRp + $pendapatanLainHewani + $penjualanNabatiRp + $pendapatanLainNabati;
        $totalPengeluaran = $pengeluaranHewani + $pengeluaranNabati;
        $labaRugi = $totalPendapatan - $totalPengeluaran;
        $totalSaldoKas = $saldoKasHewani + $saldoKasNabati;

        $monthlySeries = $this->buildMonthlySeries($endDate, $hasHewaniTables, $hasNabatiTables);

        return [
            'data_available' => true,
            'unavailable_reason' => null,
            'pendapatan_periode' => round($totalPendapatan, 2),
            'pengeluaran_periode' => round($totalPengeluaran, 2),
            'laba_rugi_periode' => round($labaRugi, 2),
            'saldo_kas' => round($totalSaldoKas, 2),
            'accounting_note' => 'Gabungan sub-unit Hewani (penjualan telur & pendapatan lain) dan sub-unit Nabati (penjualan hasil panen) dikurangi pengeluaran kp_expenses (pembelian pakan & rekanan lunas sudah masuk otomatis ke kp_expenses).',
            'metrics' => [
                'pelanggan_hewani' => $pelangganHewani,
                'stok_telur_kg' => round($stokTelurKg, 2),
                'stok_pakan_kg' => round($stokPakanKg, 2),
                'produksi_telur_kg_periode' => round($produksiTelurKg, 2),
                'penjualan_telur_kg_periode' => round($penjualanTelurKg, 2),
                'penjualan_telur_rp_periode' => round($penjualanTelurRp + $pendapatanLainHewani, 2),
                'pendapatan_lain_hewani' => round($pendapatanLainHewani, 2),
                'beli_rekanan_kg_periode' => round($beliRekananKg, 2),
                'pengeluaran_hewani_periode' => round($pengeluaranHewani, 2),
                'saldo_kas_hewani' => round($saldoKasHewani, 2),
                'jumlah_komoditas_nabati' => $jumlahKomoditas,
                'stok_nabati_kg' => round($stokNabatiKg, 2),
                'produksi_panen_kg_periode' => round($produksiPanenKg, 2),
                'penjualan_nabati_rp_periode' => round($penjualanNabatiRp + $pendapatanLainNabati, 2),
                'pendapatan_lain_nabati' => round($pendapatanLainNabati, 2),
                'pengeluaran_nabati_periode' => round($pengeluaranNabati, 2),
                'saldo_kas_nabati' => round($saldoKasNabati, 2),
                'total_transaksi_periode' => $jumlahTransaksiTelur + $jumlahTransaksiNabati,
                'kas_masuk_periode' => round($kasMasukPeriode, 2),
                'kas_keluar_periode' => round($kasKeluarPeriode, 2),
                'piutang_usaha' => round($totalPiutangKp, 2),
                'utang_usaha' => round($totalUtangKp, 2),
                'expense_breakdown' => $expenseBreakdown,
                'income_breakdown' => [
                    ['kategori' => 'Penjualan Telur (Hewani)', 'total' => round($penjualanTelurRp, 2)],
                    ['kategori' => 'Pendapatan Lain Hewani', 'total' => round($pendapatanLainHewani, 2)],
                    ['kategori' => 'Penjualan Hasil Panen (Nabati)', 'total' => round($penjualanNabatiRp, 2)],
                    ['kategori' => 'Pendapatan Lain Nabati', 'total' => round($pendapatanLainNabati, 2)],
                ],
            ],
            'monthly_series' => $monthlySeries,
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

    private function buildMonthlySeries(Carbon $anchorDate, bool $hasHewaniTables, bool $hasNabatiTables): array
    {
        $series = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $anchorDate->copy()->startOfMonth()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();

            $penjualanTelur = $hasHewaniTables
                ? (float) $this->activeQuery('kp_egg_sales')->whereBetween('tanggal', [$start, $end])->sum('total_harga')
                : 0.0;
            $pendLain = Schema::hasTable('kp_other_incomes')
                ? (float) $this->activeQuery('kp_other_incomes')->whereBetween('tanggal', [$start, $end])->sum('nominal')
                : 0.0;
            $penjualanNabati = $hasNabatiTables
                ? (float) $this->activeQuery('kp_plant_sales')->whereBetween('tanggal', [$start, $end])->sum('total_harga')
                : 0.0;
            $pengeluaran = Schema::hasTable('kp_expenses')
                ? (float) $this->activeQuery('kp_expenses')->whereBetween('tanggal', [$start, $end])->sum('nominal')
                : 0.0;
            $kasMasuk = $hasHewaniTables
                ? (float) $this->activeQuery('kp_cash_flows')->whereBetween('tanggal', [$start, $end])->sum('debit')
                : 0.0;
            $kasKeluar = $hasHewaniTables
                ? (float) $this->activeQuery('kp_cash_flows')->whereBetween('tanggal', [$start, $end])->sum('kredit')
                : 0.0;
            $produksiKg = $hasHewaniTables
                ? (float) $this->activeQuery('kp_egg_productions')->whereBetween('tanggal', [$start, $end])->sum('produksi_kg')
                : 0.0;

            $series[] = [
                'key' => $m->format('Y-m'),
                'bulan' => $m->translatedFormat('M Y'),
                'pendapatan' => round($penjualanTelur + $pendLain + $penjualanNabati, 2),
                'pengeluaran' => round($pengeluaran, 2),
                'kas_masuk' => round($kasMasuk, 2),
                'kas_keluar' => round($kasKeluar, 2),
                'produksi_telur_kg' => round($produksiKg, 2),
            ];
        }

        return $series;
    }
}
