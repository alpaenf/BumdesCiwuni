<?php

namespace App\Services\Finance;

use App\Models\Finance\AccInventory;
use App\Models\Finance\AccOpeningBalance;
use App\Models\Finance\AccTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AccountingDashboardSyncService
{
    public function __construct(
        private FinanceLedgerService $ledgerService,
        private FinanceAnnualReportService $annualService,
        private UnitAccountingIntegrationService $integrationService,
    ) {}

    /**
     * Sediakan ringkasan Modul Akuntansi, Posisi Kas, Neraca, Inventaris, dan
     * Rekonsiliasi Unit untuk ditampilkan pada Dashboard Eksekutif secara konsisten.
     */
    public function buildForDashboard(array $periodMeta, array $unitFinancialRows, array $consolidatedSummary): array
    {
        $startDate = $periodMeta['start_date'];
        $endDate = $periodMeta['end_date'];
        $tahun = (int) $periodMeta['year'];

        $requiredTables = [
            'acc_accounts',
            'acc_categories',
            'acc_cash_accounts',
            'acc_transactions',
            'acc_pad_policies',
            'acc_opening_balances',
            'acc_inventories',
        ];
        foreach ($requiredTables as $tbl) {
            if (!Schema::hasTable($tbl)) {
                return $this->emptyFallback($periodMeta, $unitFinancialRows, $consolidatedSummary, $tbl);
            }
        }

        $bku = $this->ledgerService->buildGeneralCashBook(Request::create('/exec-bku', 'GET', [
            'tahun' => $tahun,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $monthlyReport = $this->ledgerService->buildMonthlyReport(Request::create('/exec-lr', 'GET', [
            'tahun' => $tahun,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $annualSuite = $this->annualService->buildAnnualSuite($tahun, false);
        $syncPreview = $this->integrationService->previewSync($startDate, $endDate);

        // Agregasi transaksi akuntansi periode aktif per unit dari acc_transactions (status tercatat + diverifikasi)
        $unitAccTotals = [
            'simpan-pinjam' => ['pendapatan' => 0.0, 'pengeluaran' => 0.0],
            'wifi' => ['pendapatan' => 0.0, 'pengeluaran' => 0.0],
            'ketahanan-pangan' => ['pendapatan' => 0.0, 'pengeluaran' => 0.0],
            'perdagangan-besar' => ['pendapatan' => 0.0, 'pengeluaran' => 0.0],
            'pusat' => ['pendapatan' => 0.0, 'pengeluaran' => 0.0],
        ];

        $periodTrx = AccTransaction::with(['account', 'category'])
            ->whereBetween('tanggal_transaksi', [$startDate, $endDate])
            ->whereIn('status', ['tercatat', 'diverifikasi'])
            ->get();

        foreach ($periodTrx as $trx) {
            $uKey = array_key_exists($trx->unit_slug, $unitAccTotals) ? $trx->unit_slug : 'pusat';
            if ($trx->jenis_transaksi === 'pendapatan') {
                $unitAccTotals[$uKey]['pendapatan'] += (float) $trx->nominal;
            } elseif ($trx->jenis_transaksi === 'pengeluaran' && $trx->category?->perlakuan_laporan === 'laba_rugi_usaha') {
                $unitAccTotals[$uKey]['pengeluaran'] += (float) $trx->nominal;
            }
        }

        $unitSyncMap = collect($syncPreview['per_unit'])->keyBy(function ($item) {
            return match ($item['unit']) {
                'Simpan Pinjam' => 'simpan-pinjam',
                'WiFi / Internet' => 'wifi',
                'Ketahanan Pangan' => 'ketahanan-pangan',
                'Perdagangan Besar' => 'perdagangan-besar',
                default => 'pusat',
            };
        });

        $unitReconciliation = [];
        foreach ($unitFinancialRows as $uRow) {
            $slug = $uRow['slug'];
            $opPendapatan = (float) ($uRow['pendapatan'] ?? 0.0);
            $opPengeluaran = $uRow['pengeluaran'] !== null ? (float) $uRow['pengeluaran'] : null;
            $accPendapatan = round($unitAccTotals[$slug]['pendapatan'] ?? 0.0, 2);
            $accPengeluaran = round($unitAccTotals[$slug]['pengeluaran'] ?? 0.0, 2);
            $syncInfo = $unitSyncMap->get($slug, ['belum_tersinkron' => 0, 'sudah_tersinkron' => 0]);

            $unitReconciliation[] = [
                'nama' => $uRow['nama'],
                'slug' => $slug,
                'operasional_pendapatan' => round($opPendapatan, 2),
                'akuntansi_pendapatan' => $accPendapatan,
                'selisih_pendapatan' => round($opPendapatan - $accPendapatan, 2),
                'operasional_pengeluaran' => $opPengeluaran !== null ? round($opPengeluaran, 2) : null,
                'akuntansi_pengeluaran' => $accPengeluaran,
                'selisih_pengeluaran' => $opPengeluaran !== null ? round($opPengeluaran - $accPengeluaran, 2) : null,
                'belum_tersinkron' => $syncInfo['belum_tersinkron'] ?? 0,
                'sudah_tersinkron' => $syncInfo['sudah_tersinkron'] ?? 0,
            ];
        }

        // Ringkasan Inventaris & Aset (Memisahkan Aset Tetap, Perlengkapan, Persediaan)
        $invAsetTetap = (float) AccInventory::where('status_aktif', true)->where('jenis_inventaris', 'aset_tetap')->where('is_recognized_asset', true)->sum('total_nilai');
        $invPerlengkapan = (float) AccInventory::where('status_aktif', true)->where('jenis_inventaris', 'perlengkapan')->sum('total_nilai');
        $invPersediaan = (float) AccInventory::where('status_aktif', true)->where('jenis_inventaris', 'persediaan')->sum('total_nilai');
        $invCount = (int) AccInventory::where('status_aktif', true)->count();

        // Peringatan & Temuan Akuntansi + Ketentuan D Historis Excel (tidak pernah mengoreksi otomatis)
        $warnings = [];
        if (($monthlyReport['unverifiedCount'] ?? 0) > 0) {
            $warnings[] = [
                'tingkat' => 'peringatan',
                'judul' => 'Transaksi Pembukuan Belum Diverifikasi',
                'pesan' => "Terdapat {$monthlyReport['unverifiedCount']} transaksi berstatus Tercatat pada periode {$periodMeta['label']} di Modul Pembukuan.",
            ];
        }
        if (($syncPreview['belum_tersinkron'] ?? 0) > 0) {
            $warnings[] = [
                'tingkat' => 'info',
                'judul' => 'Data Operasional Unit Belum Disinkronkan ke Pembukuan',
                'pesan' => "Terdapat {$syncPreview['belum_tersinkron']} transaksi dari 4 unit usaha pada periode ini yang belum disinkronkan ke Buku Kas Umum.",
            ];
        }
        if (($syncPreview['source_missing_count'] ?? 0) > 0 || ($syncPreview['nominal_mismatch_count'] ?? 0) > 0) {
            $warnings[] = [
                'tingkat' => 'peringatan',
                'judul' => 'Perubahan / Pembatalan Sumber Unit Pasca-Sinkronisasi',
                'pesan' => sprintf(
                    'Terdeteksi %d transaksi pembukuan yang sumbernya dihapus/dibatalkan di unit dan %d perbedaan nominal pasca-sinkronisasi. Lakukan koreksi manual resmi bila diperlukan (data tidak diubah otomatis).',
                    (int) ($syncPreview['source_missing_count'] ?? 0),
                    (int) ($syncPreview['nominal_mismatch_count'] ?? 0)
                ),
            ];
        }

        foreach ($annualSuite['findings'] as $f) {
            $warnings[] = $f;
        }

        // Ketentuan D: Pastikan selisih Neraca historis Rp2.463.120 dan 21 komponen Perlu Verifikasi tetap tampil
        $openingCount = AccOpeningBalance::where('tahun', $tahun)->count();
        $unverifiedOpeningCount = AccOpeningBalance::where('tahun', $tahun)
            ->where(function ($q) {
                $q->where('status_verifikasi', 'perlu_verifikasi')
                    ->orWhere('klasifikasi_rekonsiliasi', 'belum_terverifikasi');
            })
            ->count();

        if ($openingCount === 0) {
            $warnings[] = [
                'tingkat' => 'peringatan',
                'judul' => 'Data Saldo Awal & Rekonsiliasi Historis Excel Belum Dimuat',
                'pesan' => 'Referensi Excel menunjukkan selisih Neraca historis Rp2.463.120 serta 21 komponen (termasuk Rp350.148.612 Aktiva Lain-lain) yang berstatus Perlu Verifikasi apabila diimpor.',
            ];
        }

        $neraca = $annualSuite['neraca'];

        return [
            'period_label' => $periodMeta['label'],
            'bku' => [
                'saldo_awal' => $bku['summary']['saldo_awal'],
                'pemasukan' => $bku['summary']['total_pemasukan'],
                'pengeluaran' => $bku['summary']['total_pengeluaran'],
                'saldo_akhir' => $bku['summary']['saldo_akhir'],
                'kas_tunai_awal' => $bku['opening']['kas_tunai'],
                'bank_awal' => $bku['opening']['bank'],
            ],
            'laba_rugi_periode' => [
                'pendapatan_usaha' => $monthlyReport['labaRugi']['total_pendapatan_usaha'],
                'pengeluaran_usaha' => $monthlyReport['labaRugi']['total_pengeluaran_usaha'],
                'laba_kotor' => $monthlyReport['labaRugi']['laba_kotor'],
                'alokasi_pad' => $monthlyReport['labaRugi']['alokasi_pad'],
                'laba_bersih_ditahan' => $monthlyReport['labaRugi']['laba_bersih_ditahan'],
            ],
            'posisi_keuangan_tahun' => [
                'tahun' => $tahun,
                'kas_tunai' => $neraca['aktiva_groups']['kas']['total'] ?? 0,
                'rekening_bank' => $neraca['aktiva_groups']['bank']['total'] ?? 0,
                'piutang_akuntansi' => $neraca['aktiva_groups']['piutang']['total'] ?? 0,
                'total_kewajiban' => $neraca['total_kewajiban'],
                'kewajiban_pad_belum_disetor' => $neraca['kewajiban_pad_belum_disetor'],
                'total_aktiva' => $neraca['total_aktiva'],
                'total_ekuitas' => $neraca['ekuitas']['total_ekuitas'],
                'selisih_neraca' => $neraca['selisih_neraca'],
                'is_seimbang' => $neraca['is_seimbang'],
            ],
            'piutang_kewajiban_operasional' => [
                'piutang_unit' => $consolidatedSummary['totalPiutangUsaha'] ?? 0,
                'kewajiban_unit' => $consolidatedSummary['totalUtangDanKewajiban'] ?? 0,
                'saldo_kas_unit_kp_pb' => $consolidatedSummary['totalKasDanBankTercatat'] ?? null,
            ],
            'inventaris' => [
                'aset_tetap_nilai' => round($invAsetTetap, 2),
                'perlengkapan_nilai' => round($invPerlengkapan, 2),
                'persediaan_nilai' => round($invPersediaan, 2),
                'total_item_aktif' => $invCount,
            ],
            'sync_preview' => $syncPreview,
            'unit_reconciliation' => $unitReconciliation,
            'opening_unverified_count' => $unverifiedOpeningCount,
            'warnings' => $warnings,
        ];
    }

    private function emptyFallback(array $periodMeta, array $unitFinancialRows, array $consolidatedSummary, string $missingTable): array
    {
        $tahun = (int) $periodMeta['year'];
        $unitReconciliation = [];
        foreach ($unitFinancialRows as $uRow) {
            $opPendapatan = (float) ($uRow['pendapatan'] ?? 0.0);
            $opPengeluaran = $uRow['pengeluaran'] !== null ? (float) $uRow['pengeluaran'] : null;
            $unitReconciliation[] = [
                'nama' => $uRow['nama'],
                'slug' => $uRow['slug'],
                'operasional_pendapatan' => round($opPendapatan, 2),
                'akuntansi_pendapatan' => 0.0,
                'selisih_pendapatan' => round($opPendapatan, 2),
                'operasional_pengeluaran' => $opPengeluaran !== null ? round($opPengeluaran, 2) : null,
                'akuntansi_pengeluaran' => 0.0,
                'selisih_pengeluaran' => $opPengeluaran !== null ? round($opPengeluaran, 2) : null,
                'belum_tersinkron' => 0,
                'sudah_tersinkron' => 0,
            ];
        }

        return [
            'period_label' => $periodMeta['label'],
            'bku' => [
                'saldo_awal' => 0.0,
                'pemasukan' => 0.0,
                'pengeluaran' => 0.0,
                'saldo_akhir' => 0.0,
                'kas_tunai_awal' => 0.0,
                'bank_awal' => 0.0,
            ],
            'laba_rugi_periode' => [
                'pendapatan_usaha' => 0.0,
                'pengeluaran_usaha' => 0.0,
                'laba_kotor' => 0.0,
                'alokasi_pad' => 0.0,
                'laba_bersih_ditahan' => 0.0,
            ],
            'posisi_keuangan_tahun' => [
                'tahun' => $tahun,
                'kas_tunai' => 0.0,
                'rekening_bank' => 0.0,
                'piutang_akuntansi' => 0.0,
                'total_kewajiban' => 0.0,
                'kewajiban_pad_belum_disetor' => 0.0,
                'total_aktiva' => 0.0,
                'total_ekuitas' => 0.0,
                'selisih_neraca' => 0.0,
                'is_seimbang' => true,
            ],
            'piutang_kewajiban_operasional' => [
                'piutang_unit' => $consolidatedSummary['totalPiutangUsaha'] ?? 0,
                'kewajiban_unit' => $consolidatedSummary['totalUtangDanKewajiban'] ?? 0,
                'saldo_kas_unit_kp_pb' => $consolidatedSummary['totalKasDanBankTercatat'] ?? null,
            ],
            'inventaris' => [
                'aset_tetap_nilai' => 0.0,
                'perlengkapan_nilai' => 0.0,
                'persediaan_nilai' => 0.0,
                'total_item_aktif' => 0,
            ],
            'sync_preview' => [
                'belum_tersinkron' => 0,
                'sudah_tersinkron' => 0,
                'per_unit' => [],
            ],
            'unit_reconciliation' => $unitReconciliation,
            'opening_unverified_count' => 0,
            'warnings' => [
                [
                    'tingkat' => 'peringatan',
                    'judul' => 'Tabel Modul Pembukuan Belum Dimigrasi di Server',
                    'pesan' => "Tabel '{$missingTable}' belum tersedia di database. Jalankan 'php artisan migrate --force' pada server hosting agar modul pembukuan & akuntansi aktif sepenuhnya.",
                ],
            ],
        ];
    }
}
