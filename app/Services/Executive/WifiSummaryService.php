<?php

namespace App\Services\Executive;

use App\Traits\ComputesWifiStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WifiSummaryService
{
    use ComputesWifiStatus;

    /**
     * Agregasi read-only indikator Unit WiFi pada periode tertentu.
     */
    public function getSummary(Carbon $startDate, Carbon $endDate): array
    {
        if (!Schema::hasTable('pelanggan_wifi') || !Schema::hasTable('pembayaran_wifi')) {
            return [
                'data_available' => false,
                'unavailable_reason' => 'Tabel operasional Unit WiFi belum tersedia pada database.',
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
        $hasDeletedAt = Schema::hasColumn('pembayaran_wifi', 'deleted_at');
        $hasProvidersTable = Schema::hasTable('provider_wifi');

        $pelangganList = DB::table('pelanggan_wifi')->get();
        $providers = $hasProvidersTable
            ? DB::table('provider_wifi')->get()->keyBy('id')
            : collect();

        $totalPelanggan = $pelangganList->count();
        $pemasanganBaruPeriode = DB::table('pelanggan_wifi')
            ->whereBetween('tanggal_daftar', [$startStr, $endStr])
            ->count();

        // Evaluasi status pelanggan aktif vs isolir pada bulan acuan (akhir periode, dibatasi maks bulan berjalan)
        $refDate = $endDate->greaterThan(now()) ? now() : $endDate->copy();
        $evalBulan = (int) $refDate->month;
        $evalTahun = (int) $refDate->year;

        $evalPaymentQuery = DB::table('pembayaran_wifi')
            ->where('periode_bulan', $evalBulan)
            ->where('periode_tahun', $evalTahun)
            ->whereIn('status', ['LUNAS', 'AKTIF']);
        if ($hasDeletedAt) {
            $evalPaymentQuery->whereNull('deleted_at');
        }
        $evalPayments = $evalPaymentQuery->get()->keyBy('pelanggan_wifi_id');

        $pelangganAktif = 0;
        $pelangganIsolir = 0;
        $estimasiPiutangBulan = 0.0;

        foreach ($pelangganList as $p) {
            $pay = $evalPayments->get($p->id);
            $status = $this->computeCurrentStatus($p, $pay, $refDate);
            if ($status === 'ISOLIR') {
                $pelangganIsolir++;
                $estimasiPiutangBulan += (float) ($p->total_tarikan ?? 0);
            } else {
                $pelangganAktif++;
                if (!$pay) {
                    $estimasiPiutangBulan += (float) ($p->total_tarikan ?? 0);
                }
            }
        }

        // Ambil pembayaran pada rentang tanggal periode
        $paymentsQuery = DB::table('pembayaran_wifi')
            ->where('jumlah_bayar', '>', 0)
            ->where(function ($q) use ($startStr, $endStr, $startDate, $endDate) {
                $q->whereBetween('tanggal_bayar', [$startStr, $endStr])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->whereNull('tanggal_bayar')
                            ->whereRaw('(periode_tahun * 100 + periode_bulan) BETWEEN ? AND ?', [
                                ($startDate->year * 100) + $startDate->month,
                                ($endDate->year * 100) + $endDate->month,
                            ]);
                    });
            });
        if ($hasDeletedAt) {
            $paymentsQuery->whereNull('deleted_at');
        }
        $periodPayments = $paymentsQuery->get();

        $pelangganMap = $pelangganList->keyBy('id');
        [$totalBruto, $pendapatanBumdes, $hakProvider] = $this->splitRevenue($periodPayments, $pelangganMap, $providers);

        $monthlySeries = $this->buildMonthlySeries($endDate, $pelangganMap, $providers, $hasDeletedAt);

        return [
            'data_available' => true,
            'unavailable_reason' => null,
            'pendapatan_periode' => round($pendapatanBumdes, 2),
            'pengeluaran_periode' => null, // Belum ada tabel pengeluaran operasional khusus WiFi
            'laba_rugi_periode' => null,
            'saldo_kas' => null,
            'accounting_note' => 'Pendapatan BUMDes hanya menghitung porsi bagi hasil/admin WiFi (memisahkan hak penyedia layanan). Tabel beban operasional khusus WiFi belum tersedia.',
            'metrics' => [
                'total_pelanggan' => $totalPelanggan,
                'pelanggan_aktif' => $pelangganAktif,
                'pelanggan_isolir' => $pelangganIsolir,
                'pemasangan_baru_periode' => $pemasanganBaruPeriode,
                'jumlah_pembayaran_periode' => $periodPayments->count(),
                'pembayaran_bruto_periode' => round($totalBruto, 2),
                'pendapatan_bumdes_periode' => round($pendapatanBumdes, 2),
                'hak_provider_periode' => round($hakProvider, 2),
                'estimasi_tagihan_belum_bayar' => round($estimasiPiutangBulan, 2),
                'jumlah_provider' => $providers->count(),
            ],
            'monthly_series' => $monthlySeries,
        ];
    }

    /**
     * Memisahkan penerimaan bruto pelanggan dari pendapatan bersih hak BUMDes dan hak provider.
     */
    private function splitRevenue($payments, $pelangganMap, $providers): array
    {
        $totalBruto = 0.0;
        $pendapatanBumdes = 0.0;
        $hakProvider = 0.0;

        foreach ($payments as $pay) {
            $bayar = (float) ($pay->jumlah_bayar ?? 0);
            $totalBruto += $bayar;

            $pelanggan = $pelangganMap->get($pay->pelanggan_wifi_id);
            $provider = $pelanggan && isset($pelanggan->provider_wifi_id)
                ? $providers->get($pelanggan->provider_wifi_id)
                : null;

            if ($provider && ($provider->tipe_bagi_hasil ?? '') === 'FLAT_ADMIN') {
                $adminFee = (float) (($provider->nilai_bagi_hasil ?? 0) > 0
                    ? $provider->nilai_bagi_hasil
                    : ($pelanggan->hasil_bumdes ?? 5000));
                $bumdesPart = min($adminFee, $bayar);
                $providerPart = max(0.0, $bayar - $bumdesPart);
            } else {
                $pct = (float) (($pelanggan->bagi_hasil_bumdes ?? 0) > 0
                    ? $pelanggan->bagi_hasil_bumdes
                    : ($provider->nilai_bagi_hasil ?? 9.0));
                if ($pct <= 0) {
                    $pct = 9.0;
                }
                $dasar = (float) (($pelanggan->total_provider ?? 0) > 0 ? $pelanggan->total_provider : $bayar);
                $bumdesPart = round($dasar * ($pct / 100));
                if ($bumdesPart > $bayar) {
                    $bumdesPart = $bayar;
                }
                $providerPart = max(0.0, $bayar - $bumdesPart);
            }

            $pendapatanBumdes += $bumdesPart;
            $hakProvider += $providerPart;
        }

        return [$totalBruto, $pendapatanBumdes, $hakProvider];
    }

    private function buildMonthlySeries(Carbon $anchorDate, $pelangganMap, $providers, bool $hasDeletedAt): array
    {
        $series = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $anchorDate->copy()->startOfMonth()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end = $m->copy()->endOfMonth()->toDateString();

            $q = DB::table('pembayaran_wifi')
                ->where('jumlah_bayar', '>', 0)
                ->where(function ($sub) use ($start, $end, $m) {
                    $sub->whereBetween('tanggal_bayar', [$start, $end])
                        ->orWhere(function ($s2) use ($m) {
                            $s2->whereNull('tanggal_bayar')
                                ->where('periode_tahun', $m->year)
                                ->where('periode_bulan', $m->month);
                        });
                });
            if ($hasDeletedAt) {
                $q->whereNull('deleted_at');
            }
            $rows = $q->get();

            [$bruto, $bumdes, $provider] = $this->splitRevenue($rows, $pelangganMap, $providers);

            $series[] = [
                'key' => $m->format('Y-m'),
                'bulan' => $m->translatedFormat('M Y'),
                'bruto' => round($bruto, 2),
                'pendapatan' => round($bumdes, 2),
                'hak_provider' => round($provider, 2),
            ];
        }

        return $series;
    }
}
