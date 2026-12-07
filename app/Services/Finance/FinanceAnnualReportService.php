<?php

namespace App\Services\Finance;

use App\Models\Finance\AccAccount;
use App\Models\Finance\AccInventory;
use App\Models\Finance\AccOpeningBalance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceAnnualReportService
{
    public function __construct(
        private AccountingSetupService $setupService,
        private FinanceLedgerService $ledgerService,
    ) {}

    /**
     * Susun Paket Laporan Tahunan Terpadu (Rekap Kas Jan-Des, Laba Rugi Tahunan,
     * Arus Kas Tahunan, Perubahan Ekuitas, Neraca, Rekonsiliasi Historis & Temuan).
     */
    public function buildAnnualSuite(int $tahun, bool $onlyVerified = false): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $months = [];
        $pendapatanItems = [];
        $pendapatanLainItems = [];
        $operasionalItems = [];
        $perlengkapanItems = [];
        $peralatanItems = [];
        $pajakAdminItems = [];

        $annualUnitTotals = [
            'simpan-pinjam' => 0.0,
            'wifi' => 0.0,
            'ketahanan-pangan' => 0.0,
            'perdagangan-besar' => 0.0,
            'lainnya' => 0.0,
        ];

        $annualIncomeOther = 0.0;
        $annualTitipan = 0.0;
        $annualModal = 0.0;
        $annualOps = 0.0;
        $annualPerlengkapan = 0.0;
        $annualPeralatan = 0.0;
        $annualPajak = 0.0;
        $annualAset = 0.0;
        $annualUtang = 0.0;
        $annualPadSetor = 0.0;
        $annualEkuitasKeluar = 0.0;
        $annualPadAlokasi = 0.0;
        $anyPadNegativeWarning = false;
        $anyPadFloored = false;
        $totalUnverifiedInYear = 0;

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        for ($m = 1; $m <= 12; $m++) {
            $mReq = Request::create('/portal/pembukuan/laporan-tahunan', 'GET', [
                'tahun' => $tahun,
                'bulan' => $m,
                'only_verified' => $onlyVerified ? 1 : 0,
            ]);
            $rep = $this->ledgerService->buildMonthlyReport($mReq);

            $lr = $rep['labaRugi'];
            $ak = $rep['arusKas'];
            $totalUnverifiedInYear += (int) $rep['unverifiedCount'];

            $unitMapMonth = [];
            foreach ($ak['aktivitas_pendapatan_unit'] as $u) {
                if (str_contains($u['label'], 'Simpan Pinjam')) {
                    $unitMapMonth['simpan-pinjam'] = (float) $u['total'];
                } elseif (str_contains($u['label'], 'WiFi')) {
                    $unitMapMonth['wifi'] = (float) $u['total'];
                } elseif (str_contains($u['label'], 'Ketahanan Pangan')) {
                    $unitMapMonth['ketahanan-pangan'] = (float) $u['total'];
                } elseif (str_contains($u['label'], 'Perdagangan Besar')) {
                    $unitMapMonth['perdagangan-besar'] = (float) $u['total'];
                } else {
                    $unitMapMonth['lainnya'] = ($unitMapMonth['lainnya'] ?? 0.0) + (float) $u['total'];
                }
            }

            foreach ($annualUnitTotals as $k => $v) {
                $annualUnitTotals[$k] += $unitMapMonth[$k] ?? 0.0;
            }

            $annualIncomeOther += $lr['total_pendapatan_lain'];
            $annualTitipan += $ak['penerimaan_titipan'];
            $annualModal += $ak['penyertaan_modal'];
            $annualOps += $lr['total_operasional'];
            $annualPerlengkapan += $lr['total_perlengkapan'];
            $annualPeralatan += $lr['total_peralatan'];
            $annualPajak += $lr['total_pajak_admin'];
            $annualAset += $ak['pembelian_aset_tetap'];
            $annualUtang += $ak['pembayaran_utang'];
            $annualPadSetor += $ak['penyetoran_pad_aktual'];
            $annualEkuitasKeluar += $ak['penarikan_ekuitas'] ?? 0.0;
            $annualPadAlokasi += $lr['alokasi_pad'];

            if ($lr['pad_negative_warning']) {
                $anyPadNegativeWarning = true;
            }
            if ($lr['pad_floored_to_zero']) {
                $anyPadFloored = true;
            }

            $this->mergeLineItems($pendapatanItems, $lr['pendapatan_items']);
            $this->mergeLineItems($pendapatanLainItems, $lr['pendapatan_lain_items']);
            $this->mergeLineItems($operasionalItems, $lr['operasional_items']);
            $this->mergeLineItems($perlengkapanItems, $lr['perlengkapan_items']);
            $this->mergeLineItems($peralatanItems, $lr['peralatan_items']);
            $this->mergeLineItems($pajakAdminItems, $lr['pajak_admin_items']);

            $months[] = [
                'bulan' => $m,
                'bulan_nama' => $monthNames[$m],
                'saldo_awal' => $ak['saldo_awal_total'],
                'unit_simpan_pinjam' => round($unitMapMonth['simpan-pinjam'] ?? 0.0, 2),
                'unit_wifi' => round($unitMapMonth['wifi'] ?? 0.0, 2),
                'unit_ketahanan_pangan' => round($unitMapMonth['ketahanan-pangan'] ?? 0.0, 2),
                'unit_perdagangan_besar' => round($unitMapMonth['perdagangan-besar'] ?? 0.0, 2),
                'unit_lainnya' => round($unitMapMonth['lainnya'] ?? 0.0, 2),
                'total_pendapatan_usaha' => $lr['total_pendapatan_usaha'],
                'pendapatan_lain' => $lr['total_pendapatan_lain'],
                'pengeluaran_operasional' => $lr['total_operasional'],
                'pengeluaran_perlengkapan' => $lr['total_perlengkapan'],
                'pengeluaran_peralatan' => $lr['total_peralatan'],
                'pengeluaran_pajak_admin' => $lr['total_pajak_admin'],
                'total_pengeluaran_usaha' => $lr['total_pengeluaran_usaha'],
                'laba_kotor' => $lr['laba_kotor'],
                'laba_bersih_sebelum_pad' => $lr['laba_bersih_sebelum_pad'],
                'alokasi_pad' => $lr['alokasi_pad'],
                'laba_bersih_ditahan' => $lr['laba_bersih_ditahan'],
                'penerimaan_titipan' => $ak['penerimaan_titipan'],
                'penyertaan_modal' => $ak['penyertaan_modal'],
                'pembelian_aset_tetap' => $ak['pembelian_aset_tetap'],
                'pembayaran_utang' => $ak['pembayaran_utang'],
                'penyetoran_pad_aktual' => $ak['penyetoran_pad_aktual'],
                'penarikan_ekuitas' => $ak['penarikan_ekuitas'] ?? 0.0,
                'saldo_akhir_kas' => $ak['saldo_akhir_kas'],
                'unverified_count' => $rep['unverifiedCount'],
            ];
        }

        // BKU & Buku Besar setahun penuh (Jan 1 - Dec 31) sebagai sumber resmi akun Neraca & Ekuitas
        $yearStart = Carbon::create($tahun, 1, 1)->toDateString();
        $yearEnd = Carbon::create($tahun, 12, 31)->toDateString();

        $bkuYear = $this->ledgerService->buildGeneralCashBook(Request::create('/annual-bku', 'GET', [
            'tahun' => $tahun,
            'start_date' => $yearStart,
            'end_date' => $yearEnd,
            'only_verified' => $onlyVerified ? 1 : 0,
        ]));

        $ledgerYear = $this->ledgerService->buildGeneralLedger(Request::create('/annual-ledger', 'GET', [
            'tahun' => $tahun,
            'start_date' => $yearStart,
            'end_date' => $yearEnd,
            'only_verified' => $onlyVerified ? 1 : 0,
        ]));

        $totalPendapatanUsaha = array_sum($annualUnitTotals);
        $totalPengeluaranUsaha = $annualOps + $annualPerlengkapan + $annualPeralatan;
        $labaKotorTahunan = $totalPendapatanUsaha - $totalPengeluaranUsaha;
        $labaBersihSebelumPadTahunan = $labaKotorTahunan + $annualIncomeOther - $annualPajak;
        $labaDitahanTahunan = $labaBersihSebelumPadTahunan - $annualPadAlokasi;
        $selisihPadBelumDisetor = $annualPadAlokasi - $annualPadSetor;

        $totalCashInOperasional = $totalPendapatanUsaha + $annualIncomeOther;
        $totalCashInNonUsaha = $annualTitipan + $annualModal;
        $totalCashOutOperasional = $totalPengeluaranUsaha + $annualPajak;
        $totalCashOutNonOperasional = $annualAset + $annualUtang + $annualPadSetor + $annualEkuitasKeluar;

        $saldoAwalTahunKas = $months[0]['saldo_awal'];
        $saldoAkhirTahunKas = $saldoAwalTahunKas + ($totalCashInOperasional + $totalCashInNonUsaha) - ($totalCashOutOperasional + $totalCashOutNonOperasional);

        // Pemetaan akun Buku Besar Tahunan ke Laporan Perubahan Ekuitas & Neraca
        $ledgerMap = collect($ledgerYear['accounts'])->keyBy('kode_akun');

        // 1. LAPORAN PERUBAHAN EKUITAS
        $acc3101 = $ledgerMap->get('3101');
        $acc3102 = $ledgerMap->get('3102');
        $acc3201 = $ledgerMap->get('3201');

        $modalDisetorAwal = ($acc3101['saldo_awal'] ?? 0.0) + ($acc3102['saldo_awal'] ?? 0.0);
        $tambahanModalTahun = (($acc3101['total_kredit'] ?? 0.0) - ($acc3101['total_debit'] ?? 0.0))
            + (($acc3102['total_kredit'] ?? 0.0) - ($acc3102['total_debit'] ?? 0.0));

        $surplusDitahanAwal = $acc3201['saldo_awal'] ?? 0.0;
        $mutasiSurplusDitahanLain = ($acc3201['total_kredit'] ?? 0.0) - ($acc3201['total_debit'] ?? 0.0);

        // Tangkap akun ekuitas kustom selain 3101, 3102, 3201 bila ada
        $ekuitasLainAwal = 0.0;
        $ekuitasLainMutasi = 0.0;
        foreach ($ledgerYear['accounts'] as $acc) {
            if ($acc['kelompok_besar'] === 'ekuitas' && !in_array($acc['kode_akun'], ['3101', '3102', '3201'], true)) {
                $sign = $acc['normal_saldo'] === 'kredit' ? 1 : -1;
                $ekuitasLainAwal += $sign * $acc['saldo_awal'];
                $ekuitasLainMutasi += $sign * ($acc['total_kredit'] - $acc['total_debit']);
            }
        }

        $ekuitasAwalTotal = $modalDisetorAwal + $surplusDitahanAwal + $ekuitasLainAwal;
        $perubahanEkuitasLainnya = $mutasiSurplusDitahanLain + $ekuitasLainMutasi;
        $ekuitasAkhirTotal = $ekuitasAwalTotal + $tambahanModalTahun + $labaDitahanTahunan + $perubahanEkuitasLainnya;

        $perubahanEkuitas = [
            'modal_disetor_awal' => round($modalDisetorAwal, 2),
            'surplus_ditahan_awal' => round($surplusDitahanAwal + $ekuitasLainAwal, 2),
            'ekuitas_awal_total' => round($ekuitasAwalTotal, 2),
            'tambahan_modal' => round($tambahanModalTahun, 2),
            'laba_rugi_sebelum_pad' => round($labaBersihSebelumPadTahunan, 2),
            'alokasi_pad_desa' => round($annualPadAlokasi, 2),
            'pad_disetorkan_aktual' => round($annualPadSetor, 2),
            'selisih_pad_belum_disetor' => round($selisihPadBelumDisetor, 2),
            'laba_bersih_ditahan' => round($labaDitahanTahunan, 2),
            'perubahan_ekuitas_lainnya' => round($perubahanEkuitasLainnya, 2),
            'ekuitas_akhir_total' => round($ekuitasAkhirTotal, 2),
        ];

        // 2. NERACA (AKTIVA vs KEWAJIBAN + EKUITAS, tanpa angka penyeimbang fiktif)
        $assetGroups = [
            'kas' => ['label' => '1.1 Kas Tunai', 'items' => [], 'total' => 0.0],
            'bank' => ['label' => '1.2 Rekening Bank', 'items' => [], 'total' => 0.0],
            'piutang' => ['label' => '1.3 Piutang Usaha & Kas Bon', 'items' => [], 'total' => 0.0],
            'persediaan' => ['label' => '1.4 Persediaan Barang & Pakan', 'items' => [], 'total' => 0.0],
            'biaya_dimuka' => ['label' => '1.5 Biaya Dibayar Dimuka', 'items' => [], 'total' => 0.0],
            'aktiva_tetap' => ['label' => '1.6 Inventaris & Aktiva Tetap (Neto)', 'items' => [], 'total' => 0.0],
            'aktiva_lainnya' => ['label' => '1.7 Aktiva Lain-lain / Saldo Historis', 'items' => [], 'total' => 0.0],
        ];
        $liabilityItems = [];
        $totalKewajibanAkun = 0.0;

        foreach ($ledgerYear['accounts'] as $acc) {
            if ($acc['kelompok_besar'] === 'aktiva') {
                $val = $acc['normal_saldo'] === 'kredit' ? -$acc['saldo_akhir'] : $acc['saldo_akhir'];
                $gKey = array_key_exists($acc['sub_kelompok'], $assetGroups) ? $acc['sub_kelompok'] : 'aktiva_lainnya';
                $assetGroups[$gKey]['items'][] = [
                    'kode_akun' => $acc['kode_akun'],
                    'nama_akun' => $acc['nama_akun'],
                    'nominal' => round($val, 2),
                ];
                $assetGroups[$gKey]['total'] = round($assetGroups[$gKey]['total'] + $val, 2);
            } elseif ($acc['kelompok_besar'] === 'kewajiban') {
                $val = $acc['normal_saldo'] === 'kredit' ? $acc['saldo_akhir'] : -$acc['saldo_akhir'];
                $liabilityItems[] = [
                    'kode_akun' => $acc['kode_akun'],
                    'nama_akun' => $acc['nama_akun'],
                    'nominal' => round($val, 2),
                ];
                $totalKewajibanAkun = round($totalKewajibanAkun + $val, 2);
            }
        }

        $totalAktiva = round(array_sum(array_column($assetGroups, 'total')), 2);
        $totalKewajiban = round($totalKewajibanAkun + $selisihPadBelumDisetor, 2);

        $modalDisetorAkhir = round(($acc3101['saldo_akhir'] ?? 0.0) + ($acc3102['saldo_akhir'] ?? 0.0), 2);
        $surplusDitahanLainAkhir = round($surplusDitahanAwal + $ekuitasLainAwal + $perubahanEkuitasLainnya, 2);

        $totalEkuitasNeraca = round($modalDisetorAkhir + $surplusDitahanLainAkhir + $labaDitahanTahunan, 2);
        $totalPasiva = round($totalKewajiban + $totalEkuitasNeraca, 2);
        $selisihNeraca = round($totalAktiva - $totalPasiva, 2);
        $isSeimbang = abs($selisihNeraca) < 0.01;

        // 3. TEMUAN & REKONSILIASI HISTORIS / INVENTARIS
        $openingBalances = AccOpeningBalance::with('account')
            ->where('tahun', $tahun)
            ->orderBy('account_id')
            ->orderBy('id')
            ->get();

        $unverifiedOpeningItems = $openingBalances->filter(function ($ob) {
            return $ob->status_verifikasi === 'perlu_verifikasi' || $ob->klasifikasi_rekonsiliasi === 'belum_terverifikasi';
        });

        $inventoryAktivaTetap = (float) AccInventory::where('status_aktif', true)
            ->where('jenis_inventaris', 'aset_tetap')
            ->where('is_recognized_asset', true)
            ->sum('total_nilai');

        $inventoryPerlengkapan = (float) AccInventory::where('status_aktif', true)
            ->where('jenis_inventaris', 'perlengkapan')
            ->sum('total_nilai');

        $inventoryPersediaan = (float) AccInventory::where('status_aktif', true)
            ->where('jenis_inventaris', 'persediaan')
            ->sum('total_nilai');

        $neracaAktivaTetapBruto = 0.0;
        foreach ($assetGroups['aktiva_tetap']['items'] as $ai) {
            if ($ai['kode_akun'] !== '1599') {
                $neracaAktivaTetapBruto += $ai['nominal'];
            }
        }

        $findings = [];
        if (!$isSeimbang) {
            $findings[] = [
                'tingkat' => 'kritis',
                'judul' => 'Neraca Tidak Seimbang (Aktiva vs Pasiva)',
                'pesan' => sprintf(
                    'Total Aktiva (%s) berbeda dengan Total Kewajiban & Ekuitas (%s) dengan selisih %s. Sistem tidak membuat angka penyeimbang otomatis; periksa keseimbangan debit/kredit pada Saldo Awal Akun & komponen historis.',
                    $this->fmtIdr($totalAktiva),
                    $this->fmtIdr($totalPasiva),
                    $this->fmtIdr($selisihNeraca)
                ),
            ];
        }

        if ($unverifiedOpeningItems->isNotEmpty()) {
            $totalUnverifiedOpening = (float) $unverifiedOpeningItems->sum(fn ($x) => max($x->nominal_debit, $x->nominal_kredit));
            $findings[] = [
                'tingkat' => 'peringatan',
                'judul' => 'Saldo Awal / Akumulasi Historis Belum Terverifikasi',
                'pesan' => sprintf(
                    'Terdapat %d entri saldo awal/historis senilai %s yang berstatus "Perlu Verifikasi" atau "Belum Terverifikasi" (termasuk komponen Aktiva Lain-lain bila belum direklasifikasi dengan dokumen pendukung).',
                    $unverifiedOpeningItems->count(),
                    $this->fmtIdr($totalUnverifiedOpening)
                ),
            ];
        }

        $selisihInventarisVsNeraca = round($neracaAktivaTetapBruto - $inventoryAktivaTetap, 2);
        if (abs($selisihInventarisVsNeraca) >= 1) {
            $findings[] = [
                'tingkat' => 'info',
                'judul' => 'Rekonsiliasi Register Inventaris vs Akun Aktiva Tetap Neraca',
                'pesan' => sprintf(
                    'Saldo bruto Aktiva Tetap di Neraca (%s) berbeda %s terhadap total Aset Tetap aktif di Modul Inventaris (%s). Pastikan pembelian aset tetap lama maupun baru sudah dicatat pada daftar inventaris.',
                    $this->fmtIdr($neracaAktivaTetapBruto),
                    $this->fmtIdr($selisihInventarisVsNeraca),
                    $this->fmtIdr($inventoryAktivaTetap)
                ),
            ];
        }

        if ($anyPadNegativeWarning) {
            $findings[] = [
                'tingkat' => 'peringatan',
                'judul' => 'Alokasi PAD Negatif Memerlukan Verifikasi Pengurus',
                'pesan' => 'Terdapat bulan dengan dasar perhitungan PAD bernilai negatif saat batas minimum nol dinonaktifkan. Mohon verifikasi penetapan PAD tahunan bersama pengurus.',
            ];
        }

        if (!$onlyVerified && $totalUnverifiedInYear > 0) {
            $findings[] = [
                'tingkat' => 'peringatan',
                'judul' => 'Laporan Memuat Transaksi Belum Diverifikasi',
                'pesan' => "Terdapat {$totalUnverifiedInYear} transaksi berstatus Tercatat sepanjang tahun {$tahun}. Aktifkan mode Hanya Diverifikasi untuk laporan final resmi.",
            ];
        }

        // 4. REKONSILIASI LINTAS LAPORAN (BKU = Buku Besar = Arus Kas = Rekap Kas = Ekuitas = Neraca)
        $decSaldoAkhir = $months[11]['saldo_akhir_kas'];
        $reconciliation = [
            'rekap_kas_saldo_akhir' => round($saldoAkhirTahunKas, 2),
            'desember_saldo_akhir' => round($decSaldoAkhir, 2),
            'bku_tahunan_saldo_akhir' => $bkuYear['summary']['saldo_akhir'],
            'buku_besar_kas_bank_akhir' => $ledgerYear['summary']['saldo_kas_bank_akhir'],
            'ekuitas_akhir_perubahan' => $perubahanEkuitas['ekuitas_akhir_total'],
            'ekuitas_akhir_neraca' => $totalEkuitasNeraca,
            'is_kas_tahunan_konsisten' => abs($saldoAkhirTahunKas - $bkuYear['summary']['saldo_akhir']) < 0.01
                && abs($saldoAkhirTahunKas - $decSaldoAkhir) < 0.01
                && abs($saldoAkhirTahunKas - $ledgerYear['summary']['saldo_kas_bank_akhir']) < 0.01,
            'is_ekuitas_konsisten' => abs($perubahanEkuitas['ekuitas_akhir_total'] - $totalEkuitasNeraca) < 0.01,
            'is_buku_besar_seimbang' => $ledgerYear['summary']['is_balanced'],
            'is_neraca_seimbang' => $isSeimbang,
        ];

        $openingCheckSumDebit = (float) $openingBalances->whereNull('bulan')->sum('nominal_debit');
        $openingCheckSumKredit = (float) $openingBalances->whereNull('bulan')->sum('nominal_kredit');

        return [
            'tahun' => $tahun,
            'onlyVerified' => $onlyVerified,
            'unverifiedCount' => $totalUnverifiedInYear,
            'reportStatusLabel' => $onlyVerified
                ? 'FINAL (Hanya Transaksi Diverifikasi)'
                : ($totalUnverifiedInYear > 0
                    ? 'SEMENTARA (Memuat Transaksi Belum Diverifikasi)'
                    : 'FINAL (Seluruh Transaksi Sudah Diverifikasi)'),
            'printedAt' => now()->translatedFormat('d M Y H:i') . ' WIB',
            'rekapKas' => [
                'months' => $months,
                'totals' => [
                    'saldo_awal' => round($saldoAwalTahunKas, 2),
                    'unit_simpan_pinjam' => round($annualUnitTotals['simpan-pinjam'], 2),
                    'unit_wifi' => round($annualUnitTotals['wifi'], 2),
                    'unit_ketahanan_pangan' => round($annualUnitTotals['ketahanan-pangan'], 2),
                    'unit_perdagangan_besar' => round($annualUnitTotals['perdagangan-besar'], 2),
                    'unit_lainnya' => round($annualUnitTotals['lainnya'], 2),
                    'total_pendapatan_usaha' => round($totalPendapatanUsaha, 2),
                    'pendapatan_lain' => round($annualIncomeOther, 2),
                    'pengeluaran_operasional' => round($annualOps, 2),
                    'pengeluaran_perlengkapan' => round($annualPerlengkapan, 2),
                    'pengeluaran_peralatan' => round($annualPeralatan, 2),
                    'pengeluaran_pajak_admin' => round($annualPajak, 2),
                    'total_pengeluaran_usaha' => round($totalPengeluaranUsaha, 2),
                    'laba_kotor' => round($labaKotorTahunan, 2),
                    'laba_bersih_sebelum_pad' => round($labaBersihSebelumPadTahunan, 2),
                    'alokasi_pad' => round($annualPadAlokasi, 2),
                    'laba_bersih_ditahan' => round($labaDitahanTahunan, 2),
                    'penerimaan_titipan' => round($annualTitipan, 2),
                    'penyertaan_modal' => round($annualModal, 2),
                    'pembelian_aset_tetap' => round($annualAset, 2),
                    'pembayaran_utang' => round($annualUtang, 2),
                    'penyetoran_pad_aktual' => round($annualPadSetor, 2),
                    'penarikan_ekuitas' => round($annualEkuitasKeluar, 2),
                    'saldo_akhir_kas' => round($saldoAkhirTahunKas, 2),
                ],
            ],
            'labaRugiTahunan' => [
                'pendapatan_items' => array_values($pendapatanItems),
                'pendapatan_lain_items' => array_values($pendapatanLainItems),
                'operasional_items' => array_values($operasionalItems),
                'perlengkapan_items' => array_values($perlengkapanItems),
                'peralatan_items' => array_values($peralatanItems),
                'pajak_admin_items' => array_values($pajakAdminItems),
                'total_pendapatan_usaha' => round($totalPendapatanUsaha, 2),
                'total_pendapatan_lain' => round($annualIncomeOther, 2),
                'total_pengeluaran_usaha' => round($totalPengeluaranUsaha, 2),
                'total_operasional' => round($annualOps, 2),
                'total_perlengkapan' => round($annualPerlengkapan, 2),
                'total_peralatan' => round($annualPeralatan, 2),
                'total_pajak_admin' => round($annualPajak, 2),
                'laba_kotor' => round($labaKotorTahunan, 2),
                'laba_bersih_sebelum_pad' => round($labaBersihSebelumPadTahunan, 2),
                'alokasi_pad' => round($annualPadAlokasi, 2),
                'pad_disetorkan_aktual' => round($annualPadSetor, 2),
                'selisih_pad_belum_disetor' => round($selisihPadBelumDisetor, 2),
                'laba_bersih_ditahan' => round($labaDitahanTahunan, 2),
                'pad_negative_warning' => $anyPadNegativeWarning,
                'pad_floored_to_zero' => $anyPadFloored,
            ],
            'arusKasTahunan' => [
                'saldo_awal_kas' => round($saldoAwalTahunKas, 2),
                'unit_simpan_pinjam' => round($annualUnitTotals['simpan-pinjam'], 2),
                'unit_wifi' => round($annualUnitTotals['wifi'], 2),
                'unit_ketahanan_pangan' => round($annualUnitTotals['ketahanan-pangan'], 2),
                'unit_perdagangan_besar' => round($annualUnitTotals['perdagangan-besar'], 2),
                'unit_lainnya' => round($annualUnitTotals['lainnya'], 2),
                'pendapatan_lain' => round($annualIncomeOther, 2),
                'penerimaan_titipan' => round($annualTitipan, 2),
                'penyertaan_modal' => round($annualModal, 2),
                'total_kas_masuk' => round($totalCashInOperasional + $totalCashInNonUsaha, 2),
                'pengeluaran_operasional' => round($annualOps, 2),
                'pengeluaran_perlengkapan' => round($annualPerlengkapan, 2),
                'pengeluaran_peralatan' => round($annualPeralatan, 2),
                'pengeluaran_pajak_admin' => round($annualPajak, 2),
                'pembelian_aset_tetap' => round($annualAset, 2),
                'pembayaran_utang' => round($annualUtang, 2),
                'penyetoran_pad_aktual' => round($annualPadSetor, 2),
                'penarikan_ekuitas' => round($annualEkuitasKeluar, 2),
                'total_kas_keluar' => round($totalCashOutOperasional + $totalCashOutNonOperasional, 2),
                'saldo_akhir_kas' => round($saldoAkhirTahunKas, 2),
            ],
            'perubahanEkuitas' => $perubahanEkuitas,
            'neraca' => [
                'aktiva_groups' => $assetGroups,
                'total_aktiva' => $totalAktiva,
                'kewajiban_items' => $liabilityItems,
                'kewajiban_pad_belum_disetor' => round($selisihPadBelumDisetor, 2),
                'total_kewajiban' => $totalKewajiban,
                'ekuitas' => [
                    'modal_disetor_akhir' => $modalDisetorAkhir,
                    'surplus_ditahan_dan_lainnya' => $surplusDitahanLainAkhir,
                    'surplus_defisit_tahun_berjalan' => round($labaDitahanTahunan, 2),
                    'total_ekuitas' => $totalEkuitasNeraca,
                ],
                'total_pasiva' => $totalPasiva,
                'selisih_neraca' => $selisihNeraca,
                'is_seimbang' => $isSeimbang,
            ],
            'openingAudit' => [
                'total_debit' => round($openingCheckSumDebit, 2),
                'total_kredit' => round($openingCheckSumKredit, 2),
                'selisih_saldo_awal' => round($openingCheckSumDebit - $openingCheckSumKredit, 2),
                'unverified_count' => $unverifiedOpeningItems->count(),
                'items' => $openingBalances->values(),
            ],
            'inventoryReconciliation' => [
                'neraca_aktiva_tetap_bruto' => round($neracaAktivaTetapBruto, 2),
                'inventaris_aset_tetap' => round($inventoryAktivaTetap, 2),
                'selisih_aset_tetap' => $selisihInventarisVsNeraca,
                'inventaris_perlengkapan' => round($inventoryPerlengkapan, 2),
                'inventaris_persediaan' => round($inventoryPersediaan, 2),
            ],
            'findings' => $findings,
            'reconciliation' => $reconciliation,
            'historicalReference' => $this->getHistoricalExcelReference(),
        ];
    }

    /**
     * Referensi migrasi data historis dari file Excel BUMDes (tidak otomatis menjadi transaksi berjalan).
     */
    public function getHistoricalExcelReference(): array
    {
        return [
            'sumber' => 'REKAP KEUANGAN PENDAPATAN.xlsx (Sheet LAPORAN NERACA & REKAP KAS)',
            'ringkasan' => [
                'saldo_awal_kas_januari' => 2463120.0,
                'modal_desa_2018_2025' => 428239600.0,
                'piutang_modal_pamsimas' => 15000000.0,
                'aktiva_tetap_excel' => 70003500.0,
                'aktiva_lain_lain_2018_2026' => 350148612.0,
                'defisit_surplus_ditahan' => 58592732.0,
                'total_aktiva_excel' => 491584152.0,
                'total_pasiva_excel' => 489121032.0,
                'selisih_neraca_excel' => 2463120.0,
            ],
            'komponen' => [
                ['kode_akun' => '1101', 'komponen' => 'Saldo Awal Kas Januari (Excel Rekap Kas C6)', 'debit' => 2463120.0, 'kredit' => 0.0, 'klasifikasi' => 'terverifikasi', 'status' => 'terverifikasi'],
                ['kode_akun' => '1102', 'komponen' => 'Saldo Bank Unit Ketahanan Pangan (Excel Neraca 1.2.1)', 'debit' => 51680220.0, 'kredit' => 0.0, 'klasifikasi' => 'perlu_verifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1201', 'komponen' => 'Piutang Modal Pamsimas (Excel Neraca 1.3.2)', 'debit' => 15000000.0, 'kredit' => 0.0, 'klasifikasi' => 'perlu_verifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1501', 'komponen' => 'Inventaris & Peralatan Kantor/Usaha (17 item Excel Neraca)', 'debit' => 55003500.0, 'kredit' => 0.0, 'klasifikasi' => 'aset_tetap', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1502', 'komponen' => 'Tanah (Excel Neraca R54)', 'debit' => 15000000.0, 'kredit' => 0.0, 'klasifikasi' => 'aset_tetap', 'status' => 'perlu_verifikasi'],
                // 15 rincian komponen Aktiva Lain-lain Rp350.148.612 sesuai sheet LAPORAN NERACA R59-R73
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2018 (Historis)', 'debit' => 24551300.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2019 (Historis)', 'debit' => 18824300.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2020 (Historis)', 'debit' => 31929610.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2021 (Historis)', 'debit' => 21538000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2022 (Historis)', 'debit' => 22899500.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2023 (Historis)', 'debit' => 19611000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2024 (Historis)', 'debit' => 22640902.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Th 2025 (Historis)', 'debit' => 10992400.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Perlengkapan 2026 (Historis)', 'debit' => 3028500.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Peralatan 2026 (Historis)', 'debit' => 100800000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Biaya Pakan 2026 (Historis)', 'debit' => 40985000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Tenaga Kerja 2026 (Historis)', 'debit' => 4800000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional 2026 (Historis)', 'debit' => 20952000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Biaya Kesehatan 2026 (Historis)', 'debit' => 1457000.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '1601', 'komponen' => 'Aktiva Lain-lain: Operasional Warung 2026 (Historis)', 'debit' => 5139100.0, 'kredit' => 0.0, 'klasifikasi' => 'belum_terverifikasi', 'status' => 'perlu_verifikasi'],
                // Sisi Pasiva Historis Excel
                ['kode_akun' => '3101', 'komponen' => 'Modal dari Desa Th 2018-2025 (Excel Neraca 3.1)', 'debit' => 0.0, 'kredit' => 428239600.0, 'klasifikasi' => 'terverifikasi', 'status' => 'perlu_verifikasi'],
                ['kode_akun' => '3201', 'komponen' => 'Defisit/Surplus Ditahan Historis (Excel Neraca 3.6)', 'debit' => 0.0, 'kredit' => 58592732.0, 'klasifikasi' => 'penyesuaian_ekuitas', 'status' => 'perlu_verifikasi'],
            ],
        ];
    }

    /**
     * Impor opsional data referensi historis Excel ke tabel acc_opening_balances secara idempoten
     * (HANYA dipicu manual oleh pengelola; TIDAK memasukkan transaksi ke acc_transactions).
     */
    public function importHistoricalExcelDraft(int $tahun, ?int $userId): int
    {
        $this->setupService->ensureDefaultsInitialized($userId);

        $ref = $this->getHistoricalExcelReference();
        $accounts = AccAccount::pluck('id', 'kode_akun');
        $kasTunaiId = DB::table('acc_cash_accounts')->where('kode', 'KAS-UTAMA')->value('id');
        $bankUtamaId = DB::table('acc_cash_accounts')->where('kode', 'BANK-UTAMA')->value('id');
        $tanggalSaldo = Carbon::create($tahun, 1, 1)->toDateString();

        return DB::transaction(function () use ($ref, $accounts, $kasTunaiId, $bankUtamaId, $tahun, $tanggalSaldo, $userId) {
            $inserted = 0;
            foreach ($ref['komponen'] as $row) {
                $accId = $accounts[$row['kode_akun']] ?? null;
                if (!$accId) {
                    continue;
                }

                $exists = AccOpeningBalance::where('tahun', $tahun)
                    ->whereNull('bulan')
                    ->where('account_id', $accId)
                    ->where('komponen', $row['komponen'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $klasifikasi = $row['klasifikasi'] === 'perlu_verifikasi' ? 'belum_terverifikasi' : $row['klasifikasi'];

                AccOpeningBalance::create([
                    'tahun' => $tahun,
                    'bulan' => null,
                    'tanggal_saldo' => $tanggalSaldo,
                    'account_id' => $accId,
                    'cash_account_id' => match ($row['kode_akun']) {
                        '1101' => $kasTunaiId,
                        '1102' => $bankUtamaId,
                        default => null,
                    },
                    'komponen' => $row['komponen'],
                    'klasifikasi_rekonsiliasi' => $klasifikasi,
                    'nominal_debit' => $row['debit'],
                    'nominal_kredit' => $row['kredit'],
                    'sumber_dokumen' => 'REKAP KEUANGAN PENDAPATAN.xlsx (Migrasi Terpandu)',
                    'status_verifikasi' => $row['status'],
                    'catatan' => 'Dimigrasi sebagai saldo awal historis untuk diverifikasi tanpa mengubah transaksi operasional.',
                    'created_by' => $userId,
                    'verified_by' => $row['status'] === 'terverifikasi' ? $userId : null,
                ]);
                $inserted++;
            }

            return $inserted;
        });
    }

    private function mergeLineItems(array &$bucket, array $items): void
    {
        foreach ($items as $it) {
            $key = $it['kode_akun'];
            if (!isset($bucket[$key])) {
                $bucket[$key] = [
                    'kode_akun' => $key,
                    'nama_akun' => $it['nama_akun'],
                    'total' => 0.0,
                ];
            }
            $bucket[$key]['total'] = round($bucket[$key]['total'] + (float) $it['total'], 2);
        }
    }

    private function fmtIdr(float $n): string
    {
        return ($n < 0 ? '-Rp' : 'Rp') . number_format(abs($n), 0, ',', '.');
    }
}
