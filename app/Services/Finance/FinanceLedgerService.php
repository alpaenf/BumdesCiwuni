<?php

namespace App\Services\Finance;

use App\Models\Finance\AccAccount;
use App\Models\Finance\AccCashAccount;
use App\Models\Finance\AccOpeningBalance;
use App\Models\Finance\AccPadPolicy;
use App\Models\Finance\AccTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinanceLedgerService
{
    public function __construct(
        private AccountingSetupService $setupService
    ) {}

    /**
     * Tentukan status transaksi yang boleh masuk ke pembukuan / laporan.
     * Status 'draft' dan 'dibatalkan' SELALU dikecualikan.
     */
    public function resolveAllowedStatuses(bool $onlyVerified = false): array
    {
        return $onlyVerified ? ['diverifikasi'] : ['tercatat', 'diverifikasi'];
    }

    /**
     * Resolusi rentang tanggal, tahun, dan bulan laporan dari request.
     */
    public function resolveFilterPeriod(Request $request): array
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : (int) now()->month;
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
            $label = $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y');
            $tahun = $start->year;
            $bulan = $start->month;
        } else {
            $bulan = max(1, min(12, $bulan));
            $start = Carbon::create($tahun, $bulan, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $label = $start->translatedFormat('F Y');
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'label' => $label,
            'is_custom_range' => (bool) ($startDate && $endDate),
        ];
    }

    /**
     * Hitung saldo awal kas/bank pada tanggal awal periode, mendukung filter per rekening kas/bank
     * dan mode verifikasi agar konsisten antara BKU, Buku Besar, dan Arus Kas.
     */
    public function resolveOpeningCashBalances(string $startDateStr, ?int $cashAccountId = null, bool $onlyVerified = false): array
    {
        $start = Carbon::parse($startDateStr)->startOfDay();
        $tahun = $start->year;
        $bulan = $start->month;
        $yearStart = Carbon::create($tahun, 1, 1)->toDateString();
        $allowedStatuses = $this->resolveAllowedStatuses($onlyVerified);

        $cashAccounts = AccCashAccount::where('is_active', true)
            ->when($cashAccountId, fn ($q) => $q->where('id', $cashAccountId))
            ->orderBy('id')
            ->get();

        $totalTunai = 0.0;
        $totalBank = 0.0;
        $perCashAccount = [];
        $priorUnverifiedCount = 0;

        if ($startDateStr > $yearStart) {
            $priorEnd = $start->copy()->subDay()->toDateString();
            $priorUnverifiedCount = AccTransaction::whereBetween('tanggal_transaksi', [$yearStart, $priorEnd])
                ->where('status', 'tercatat')
                ->when($cashAccountId, function ($q) use ($cashAccountId) {
                    $q->where(function ($sub) use ($cashAccountId) {
                        $sub->where('cash_account_id', $cashAccountId)
                            ->orWhere('target_cash_account_id', $cashAccountId);
                    });
                })
                ->count();
        }

        foreach ($cashAccounts as $ca) {
            // Cek saldo awal eksplisit bulan berjalan untuk rekening/akun ini
            $explicitMonth = $start->day === 1
                ? AccOpeningBalance::where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->where(function ($q) use ($ca) {
                        $q->where('cash_account_id', $ca->id)
                            ->orWhere(function ($sub) use ($ca) {
                                $sub->whereNull('cash_account_id')->where('account_id', $ca->account_id);
                            });
                    })
                    ->selectRaw('COALESCE(SUM(nominal_debit - nominal_kredit), 0) as net')
                    ->value('net')
                : null;

            if ($explicitMonth !== null && (float) $explicitMonth != 0.0) {
                $opening = (float) $explicitMonth;
            } else {
                // Saldo awal tahun + mutasi transaksi valid (sesuai allowedStatuses) sebelum tanggal awal periode
                $opening = (float) AccOpeningBalance::where('tahun', $tahun)
                    ->whereNull('bulan')
                    ->where(function ($q) use ($ca) {
                        $q->where('cash_account_id', $ca->id)
                            ->orWhere(function ($sub) use ($ca) {
                                $sub->whereNull('cash_account_id')->where('account_id', $ca->account_id);
                            });
                    })
                    ->selectRaw('COALESCE(SUM(nominal_debit - nominal_kredit), 0) as net')
                    ->value('net');

                if ($startDateStr > $yearStart) {
                    $priorEnd = $start->copy()->subDay()->toDateString();
                    $priorTrx = AccTransaction::whereBetween('tanggal_transaksi', [$yearStart, $priorEnd])
                        ->whereIn('status', $allowedStatuses)
                        ->where(function ($q) use ($ca) {
                            $q->where('cash_account_id', $ca->id)->orWhere('target_cash_account_id', $ca->id);
                        })
                        ->get();

                    foreach ($priorTrx as $t) {
                        $opening += $this->cashDeltaForAccount($t, $ca->id);
                    }
                }
            }

            if ($ca->tipe === 'rekening_bank') {
                $totalBank += $opening;
            } else {
                $totalTunai += $opening;
            }

            $perCashAccount[] = [
                'id' => $ca->id,
                'kode' => $ca->kode,
                'nama' => $ca->nama_kas_bank,
                'tipe' => $ca->tipe,
                'saldo_awal' => round($opening, 2),
            ];
        }

        return [
            'kas_tunai' => round($totalTunai, 2),
            'bank' => round($totalBank, 2),
            'total' => round($totalTunai + $totalBank, 2),
            'per_account' => $perCashAccount,
            'prior_unverified_count' => $priorUnverifiedCount,
        ];
    }

    /**
     * 5. BUKU KAS UMUM (Mengikuti struktur sheet BUKU KAS UMUM + saldo berjalan).
     */
    public function buildGeneralCashBook(Request $request): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $period = $this->resolveFilterPeriod($request);
        $onlyVerified = $request->boolean('only_verified', false);
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $cashAccountId = $request->filled('cash_account_id') ? (int) $request->input('cash_account_id') : null;
        $allowedStatuses = $this->resolveAllowedStatuses($onlyVerified);

        $opening = $this->resolveOpeningCashBalances($period['start_date'], $cashAccountId, $onlyVerified);

        $query = AccTransaction::with(['category', 'account', 'cashAccount', 'targetCashAccount'])
            ->whereBetween('tanggal_transaksi', [$period['start_date'], $period['end_date']])
            ->whereIn('status', $allowedStatuses)
            ->orderBy('tanggal_transaksi')
            ->orderBy('id');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        if ($cashAccountId) {
            $query->where(function ($q) use ($cashAccountId) {
                $q->where('cash_account_id', $cashAccountId)
                    ->orWhere('target_cash_account_id', $cashAccountId);
            });
        }

        $items = $query->get();

        $running = $opening['total'];
        $totalPemasukan = 0.0;
        $totalPengeluaran = 0.0;
        $unverifiedCount = 0;
        $verifiedCount = 0;
        $rows = [];

        foreach ($items as $idx => $trx) {
            if ($trx->status === 'tercatat') {
                $unverifiedCount++;
            } elseif ($trx->status === 'diverifikasi') {
                $verifiedCount++;
            }

            if ($cashAccountId) {
                $delta = $this->cashDeltaForAccount($trx, $cashAccountId);
                $pemasukan = $delta > 0 ? $delta : 0.0;
                $pengeluaran = $delta < 0 ? abs($delta) : 0.0;
            } else {
                $pemasukan = in_array($trx->jenis_transaksi, ['pendapatan', 'modal', 'titipan'], true)
                    ? (float) $trx->nominal
                    : 0.0;
                $pengeluaran = in_array($trx->jenis_transaksi, ['pengeluaran', 'aset', 'utang_piutang'], true)
                    ? (float) $trx->nominal
                    : 0.0;
                // transfer_kas netral di BKU konsolidasi (pemasukan=0, pengeluaran=0 di total gabungan, tetap tampil keterangan)
            }

            $totalPemasukan += $pemasukan;
            $totalPengeluaran += $pengeluaran;
            $running = $running + $pemasukan - $pengeluaran;

            $rows[] = [
                'no' => $idx + 1,
                'id' => $trx->id,
                'nomor_transaksi' => $trx->nomor_transaksi,
                'tanggal' => $trx->tanggal_transaksi->toDateString(),
                'kategori' => $trx->category?->nama_kategori ?? '-',
                'jenis_transaksi' => $trx->jenis_transaksi,
                'kode_akun' => $trx->account?->kode_akun ?? '-',
                'kas_bank' => $trx->cashAccount?->nama_kas_bank ?? '-',
                'pemasukan' => round($pemasukan, 2),
                'pengeluaran' => round($pengeluaran, 2),
                'saldo_berjalan' => round($running, 2),
                'keterangan' => $trx->keterangan ?: ($trx->jenis_transaksi === 'transfer_kas'
                    ? 'Transfer antar kas ke ' . ($trx->targetCashAccount?->nama_kas_bank ?? '-')
                    : '-'),
                'status' => $trx->status,
            ];
        }

        // Rumus resmi BKU: Saldo Akhir = Saldo Awal + Total Pemasukan - Total Pengeluaran
        $saldoAkhir = $opening['total'] + $totalPemasukan - $totalPengeluaran;

        return [
            'period' => $period,
            'onlyVerified' => $onlyVerified,
            'unverifiedCount' => $unverifiedCount,
            'printedAt' => now()->translatedFormat('d M Y H:i') . ' WIB',
            'filters' => [
                'tahun' => $period['tahun'],
                'bulan' => $period['bulan'],
                'start_date' => $request->input('start_date', ''),
                'end_date' => $request->input('end_date', ''),
                'category_id' => $categoryId ?: '',
                'cash_account_id' => $cashAccountId ?: '',
                'only_verified' => $onlyVerified,
            ],
            'opening' => $opening,
            'rows' => $rows,
            'summary' => [
                'saldo_awal' => round($opening['total'], 2),
                'total_pemasukan' => round($totalPemasukan, 2),
                'total_pengeluaran' => round($totalPengeluaran, 2),
                'selisih' => round($totalPemasukan - $totalPengeluaran, 2),
                'saldo_akhir' => round($saldoAkhir, 2),
                'jumlah_transaksi' => count($rows),
                'verified_count' => $verifiedCount,
                'unverified_count' => $unverifiedCount,
                'prior_unverified_count' => $opening['prior_unverified_count'],
                'is_final_mode' => $onlyVerified,
                'report_status_label' => $onlyVerified
                    ? 'FINAL (Hanya Transaksi Diverifikasi)'
                    : ($unverifiedCount > 0 || $opening['prior_unverified_count'] > 0
                        ? 'SEMENTARA (Memuat Transaksi Belum Diverifikasi)'
                        : 'FINAL (Seluruh Transaksi Sudah Diverifikasi)'),
            ],
        ];
    }

    /**
     * 6. BUKU BESAR (Akun CoA dengan sisi Debit/Kredit berpasangan dan saldo berjalan per akun).
     */
    public function buildGeneralLedger(Request $request): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $period = $this->resolveFilterPeriod($request);
        $onlyVerified = $request->boolean('only_verified', false);
        $accountIdFilter = $request->filled('account_id') ? (int) $request->input('account_id') : null;
        $kelompokFilter = $request->input('kelompok_besar', '');
        $allowedStatuses = $this->resolveAllowedStatuses($onlyVerified);

        $accounts = AccAccount::where('is_active', true)
            ->when($accountIdFilter, fn ($q) => $q->where('id', $accountIdFilter))
            ->when($kelompokFilter !== '', fn ($q) => $q->where('kelompok_besar', $kelompokFilter))
            ->orderBy('urutan')
            ->orderBy('kode_akun')
            ->get();

        // Hitung saldo awal setiap akun konsisten dengan BKU (dukung saldo eksplisit bulan atau saldo awal tahun + mutasi prior)
        $startStr = $period['start_date'];
        $endStr = $period['end_date'];
        $startCarbon = Carbon::parse($startStr)->startOfDay();
        $yearStart = Carbon::create($period['tahun'], 1, 1)->toDateString();

        $openingRows = AccOpeningBalance::where('tahun', $period['tahun'])
            ->whereNull('bulan')
            ->get()
            ->groupBy('account_id');

        $explicitMonthRows = $startCarbon->day === 1
            ? AccOpeningBalance::where('tahun', $period['tahun'])
                ->where('bulan', $startCarbon->month)
                ->get()
                ->groupBy('account_id')
            : collect();

        $allPriorTrx = $startStr > $yearStart
            ? AccTransaction::with(['cashAccount', 'targetCashAccount'])
                ->whereBetween('tanggal_transaksi', [$yearStart, Carbon::parse($startStr)->subDay()->toDateString()])
                ->whereIn('status', $allowedStatuses)
                ->get()
            : collect();

        $periodTrx = AccTransaction::with(['category', 'cashAccount', 'targetCashAccount'])
            ->whereBetween('tanggal_transaksi', [$startStr, $endStr])
            ->whereIn('status', $allowedStatuses)
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        // Buat entri jurnal 2 sisi (Debit & Kredit) dari setiap transaksi agar seimbang (Debit == Kredit)
        $priorPostingsByAccount = [];
        foreach ($allPriorTrx as $trx) {
            foreach ($this->expandJournalLines($trx) as $line) {
                $priorPostingsByAccount[$line['account_id']][] = $line;
            }
        }

        $periodPostingsByAccount = [];
        $unverifiedCount = 0;
        $verifiedCount = 0;
        foreach ($periodTrx as $trx) {
            if ($trx->status === 'tercatat') {
                $unverifiedCount++;
            } elseif ($trx->status === 'diverifikasi') {
                $verifiedCount++;
            }
            foreach ($this->expandJournalLines($trx) as $line) {
                $periodPostingsByAccount[$line['account_id']][] = $line;
            }
        }

        $ledgerAccounts = [];
        $grandDebit = 0.0;
        $grandKredit = 0.0;
        $cashBankEndingBalance = 0.0;

        foreach ($accounts as $acc) {
            $monthList = $explicitMonthRows->get($acc->id, collect());
            $monthNet = (float) $monthList->sum('nominal_debit') - (float) $monthList->sum('nominal_kredit');

            if ($startCarbon->day === 1 && $monthList->isNotEmpty() && $monthNet != 0.0) {
                $saldoAwal = $acc->normal_saldo === 'debit' ? $monthNet : -$monthNet;
            } else {
                $openList = $openingRows->get($acc->id, collect());
                $openDebit = (float) $openList->sum('nominal_debit');
                $openKredit = (float) $openList->sum('nominal_kredit');
                $saldoAwal = $acc->normal_saldo === 'debit'
                    ? ($openDebit - $openKredit)
                    : ($openKredit - $openDebit);

                foreach ($priorPostingsByAccount[$acc->id] ?? [] as $line) {
                    $saldoAwal += $acc->normal_saldo === 'debit'
                        ? ($line['debit'] - $line['kredit'])
                        : ($line['kredit'] - $line['debit']);
                }
            }

            $entries = $periodPostingsByAccount[$acc->id] ?? [];
            $running = $saldoAwal;
            $accTotalDebit = 0.0;
            $accTotalKredit = 0.0;
            $linesOut = [];

            foreach ($entries as $line) {
                $accTotalDebit += $line['debit'];
                $accTotalKredit += $line['kredit'];
                $running += $acc->normal_saldo === 'debit'
                    ? ($line['debit'] - $line['kredit'])
                    : ($line['kredit'] - $line['debit']);

                $linesOut[] = [
                    'tanggal' => $line['tanggal'],
                    'nomor_transaksi' => $line['nomor_transaksi'],
                    'keterangan' => $line['keterangan'],
                    'status' => $line['status'],
                    'debit' => round($line['debit'], 2),
                    'kredit' => round($line['kredit'], 2),
                    'saldo' => round($running, 2),
                ];
            }

            $grandDebit += $accTotalDebit;
            $grandKredit += $accTotalKredit;
            if ($acc->is_kas_bank) {
                $cashBankEndingBalance += $running;
            }

            // Tampilkan akun yang memiliki saldo/transaksi, atau semua jika sedang difilter khusus
            if ($accountIdFilter || $kelompokFilter !== '' || !empty($linesOut) || $saldoAwal != 0.0) {
                $ledgerAccounts[] = [
                    'id' => $acc->id,
                    'kode_akun' => $acc->kode_akun,
                    'nama_akun' => $acc->nama_akun,
                    'kelompok_besar' => $acc->kelompok_besar,
                    'sub_kelompok' => $acc->sub_kelompok,
                    'normal_saldo' => $acc->normal_saldo,
                    'is_kas_bank' => (bool) $acc->is_kas_bank,
                    'saldo_awal' => round($saldoAwal, 2),
                    'total_debit' => round($accTotalDebit, 2),
                    'total_kredit' => round($accTotalKredit, 2),
                    'saldo_akhir' => round($running, 2),
                    'entries' => $linesOut,
                ];
            }
        }

        // Rekap kelompok sesuai sheet BUKU BESAR Excel (1.2 Pendapatan, 1.3 Operasional, 1.4 Perlengkapan, 1.5 Peralatan)
        $groupRecap = [
            'pendapatan' => $this->summarizeAccountsGroup($ledgerAccounts, 'pendapatan_unit'),
            'biaya_operasional' => $this->summarizeAccountsGroup($ledgerAccounts, 'biaya_operasional'),
            'perlengkapan' => $this->summarizeAccountsGroup($ledgerAccounts, 'perlengkapan'),
            'peralatan' => $this->summarizeAccountsGroup($ledgerAccounts, 'peralatan'),
        ];

        return [
            'period' => $period,
            'onlyVerified' => $onlyVerified,
            'unverifiedCount' => $unverifiedCount,
            'printedAt' => now()->translatedFormat('d M Y H:i') . ' WIB',
            'filters' => [
                'tahun' => $period['tahun'],
                'bulan' => $period['bulan'],
                'start_date' => $request->input('start_date', ''),
                'end_date' => $request->input('end_date', ''),
                'account_id' => $accountIdFilter ?: '',
                'kelompok_besar' => $kelompokFilter,
                'only_verified' => $onlyVerified,
            ],
            'accounts' => $ledgerAccounts,
            'groupRecap' => $groupRecap,
            'summary' => [
                'jumlah_akun_aktif' => count($ledgerAccounts),
                'total_debit' => round($grandDebit, 2),
                'total_kredit' => round($grandKredit, 2),
                'is_balanced' => round($grandDebit, 2) === round($grandKredit, 2),
                'saldo_kas_bank_akhir' => round($cashBankEndingBalance, 2),
                'verified_count' => $verifiedCount,
                'unverified_count' => $unverifiedCount,
                'is_final_mode' => $onlyVerified,
                'report_status_label' => $onlyVerified
                    ? 'FINAL (Hanya Transaksi Diverifikasi)'
                    : ($unverifiedCount > 0
                        ? 'SEMENTARA (Memuat Transaksi Belum Diverifikasi)'
                        : 'FINAL (Seluruh Transaksi Sudah Diverifikasi)'),
            ],
        ];
    }

    /**
     * 7. LAPORAN KEUANGAN BULANAN TERPADU (BKU, Buku Besar, Laba Rugi, Arus Kas & PAD).
     * Seluruh laporan dihitung dari satu sumber data (acc_transactions + acc_opening_balances + acc_pad_policies).
     */
    public function buildMonthlyReport(Request $request): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $period = $this->resolveFilterPeriod($request);
        $onlyVerified = $request->boolean('only_verified', false);
        $allowedStatuses = $this->resolveAllowedStatuses($onlyVerified);

        $bku = $this->buildGeneralCashBook($request);
        $bukuBesar = $this->buildGeneralLedger($request);

        $trxList = AccTransaction::with(['category', 'account', 'cashAccount', 'targetCashAccount'])
            ->whereBetween('tanggal_transaksi', [$period['start_date'], $period['end_date']])
            ->whereIn('status', $allowedStatuses)
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        // Kebijakan PAD aktif (default 10% dari laba_kotor, batas_minimum_nol = false)
        $padPolicy = AccPadPolicy::where('is_active', true)->orderByDesc('id')->first();
        $padPersen = $padPolicy ? (float) $padPolicy->persentase_pad : 10.0;
        $padDasar = $padPolicy ? $padPolicy->dasar_perhitungan : 'laba_kotor';
        $padFloorZero = $padPolicy ? (bool) $padPolicy->batas_minimum_nol : false;

        // Kelompokkan akun Laba Rugi (HANYA perlakuan_laporan === 'laba_rugi_usaha')
        $pendapatanItems = [];
        $pendapatanLainItems = [];
        $operasionalItems = [];
        $perlengkapanItems = [];
        $peralatanBebanItems = [];
        $pajakAdminItems = [];

        $totalPendapatanUsaha = 0.0;
        $totalPendapatanLain = 0.0;
        $totalBiayaOperasional = 0.0;
        $totalPerlengkapan = 0.0;
        $totalPeralatanBeban = 0.0;
        $totalPajakAdmin = 0.0;

        // Kelompokkan Arus Kas aktual per unit / non-laba
        $cashInUnitMap = [
            'simpan-pinjam' => ['label' => 'Pendapatan Unit Simpan Pinjam', 'total' => 0.0],
            'wifi' => ['label' => 'Pendapatan Unit Internet / WiFi', 'total' => 0.0],
            'ketahanan-pangan' => ['label' => 'Pendapatan Unit Ketahanan Pangan', 'total' => 0.0],
            'perdagangan-besar' => ['label' => 'Pendapatan Unit Perdagangan Besar', 'total' => 0.0],
            'lainnya' => ['label' => 'Pendapatan Unit Lainnya & Umum', 'total' => 0.0],
        ];
        $cashInPendapatanLain = 0.0;
        $cashInTitipan = 0.0;
        $cashInModal = 0.0;

        $cashOutAset = 0.0;
        $cashOutUtang = 0.0;
        $cashOutPadActual = 0.0;
        $cashOutEkuitas = 0.0;

        $unverifiedCount = 0;
        $verifiedCount = 0;

        foreach ($trxList as $trx) {
            if ($trx->status === 'tercatat') {
                $unverifiedCount++;
            } elseif ($trx->status === 'diverifikasi') {
                $verifiedCount++;
            }

            $cat = $trx->category;
            $acc = $trx->account;
            $role = $this->classifyTransactionRole($trx);
            $nominal = (float) $trx->nominal;
            $key = $acc?->kode_akun ?? (string) $trx->account_id;

            switch ($role) {
                case 'pendapatan_usaha':
                    $pendapatanItems[$key]['kode_akun'] = $key;
                    $pendapatanItems[$key]['nama_akun'] = $acc?->nama_akun ?? ($cat?->nama_kategori ?? 'Pendapatan');
                    $pendapatanItems[$key]['total'] = ($pendapatanItems[$key]['total'] ?? 0) + $nominal;
                    $totalPendapatanUsaha += $nominal;

                    $uKey = array_key_exists($trx->unit_slug, $cashInUnitMap) ? $trx->unit_slug : 'lainnya';
                    $cashInUnitMap[$uKey]['total'] += $nominal;
                    break;

                case 'pendapatan_lain':
                    $pendapatanLainItems[$key]['kode_akun'] = $key;
                    $pendapatanLainItems[$key]['nama_akun'] = $acc?->nama_akun ?? ($cat?->nama_kategori ?? 'Pendapatan Lain-lain');
                    $pendapatanLainItems[$key]['total'] = ($pendapatanLainItems[$key]['total'] ?? 0) + $nominal;
                    $totalPendapatanLain += $nominal;
                    $cashInPendapatanLain += $nominal;
                    break;

                case 'beban_perlengkapan':
                    $perlengkapanItems[$key]['kode_akun'] = $key;
                    $perlengkapanItems[$key]['nama_akun'] = $acc?->nama_akun ?? ($cat?->nama_kategori ?? 'Perlengkapan');
                    $perlengkapanItems[$key]['total'] = ($perlengkapanItems[$key]['total'] ?? 0) + $nominal;
                    $totalPerlengkapan += $nominal;
                    break;

                case 'beban_peralatan':
                    $peralatanBebanItems[$key]['kode_akun'] = $key;
                    $peralatanBebanItems[$key]['nama_akun'] = $acc?->nama_akun ?? ($cat?->nama_kategori ?? 'Peralatan');
                    $peralatanBebanItems[$key]['total'] = ($peralatanBebanItems[$key]['total'] ?? 0) + $nominal;
                    $totalPeralatanBeban += $nominal;
                    break;

                case 'beban_pajak_admin':
                    $pajakAdminItems[$key]['kode_akun'] = $key;
                    $pajakAdminItems[$key]['nama_akun'] = $acc?->nama_akun ?? ($cat?->nama_kategori ?? 'Pajak & Administrasi Bank');
                    $pajakAdminItems[$key]['total'] = ($pajakAdminItems[$key]['total'] ?? 0) + $nominal;
                    $totalPajakAdmin += $nominal;
                    break;

                case 'beban_operasional':
                    $operasionalItems[$key]['kode_akun'] = $key;
                    $operasionalItems[$key]['nama_akun'] = $acc?->nama_akun ?? ($cat?->nama_kategori ?? 'Operasional');
                    $operasionalItems[$key]['total'] = ($operasionalItems[$key]['total'] ?? 0) + $nominal;
                    $totalBiayaOperasional += $nominal;
                    break;

                case 'titipan':
                    $cashInTitipan += $nominal;
                    break;

                case 'modal':
                    $cashInModal += $nominal;
                    break;

                case 'mutasi_ekuitas_keluar':
                    $cashOutEkuitas += $nominal;
                    break;

                case 'pembelian_aset':
                    $cashOutAset += $nominal;
                    break;

                case 'pembayaran_utang':
                    $cashOutUtang += $nominal;
                    break;

                case 'pad_setor':
                    $cashOutPadActual += $nominal;
                    break;

                case 'transfer_kas':
                    // Transfer antar kas/bank netral pada laporan Laba Rugi maupun Arus Kas konsolidasi
                    break;
            }
        }

        $totalPengeluaranUsaha = $totalBiayaOperasional + $totalPerlengkapan + $totalPeralatanBeban;
        $labaKotor = $totalPendapatanUsaha - $totalPengeluaranUsaha;

        // Laba Bersih Sebelum PAD memperhitungkan pos non-operasional (Pendapatan Lain-lain & Pajak/Admin Bank)
        $labaBersihSebelumPad = $labaKotor + $totalPendapatanLain - $totalPajakAdmin;

        // Hitung Alokasi PAD sesuai konfigurasi aktif acc_pad_policies (laba_kotor vs laba_bersih)
        $dasarNominalPad = $padDasar === 'laba_bersih' ? $labaBersihSebelumPad : $labaKotor;
        $dasarLabel = $padDasar === 'laba_bersih' ? 'Laba Bersih Sebelum PAD' : 'Laba Kotor';
        $padRaw = $dasarNominalPad * ($padPersen / 100);
        $padFlooredToZero = $padFloorZero && $padRaw < 0;
        $alokasiPad = $padFlooredToZero ? 0.0 : $padRaw;
        $labaBersihSetelahPad = $labaBersihSebelumPad - $alokasiPad;

        $padNegativeWarning = $dasarNominalPad < 0 && !$padFloorZero;
        $selisihPadBelumDisetor = $alokasiPad - $cashOutPadActual;

        $fmtIdr = fn (float $n): string => ($n < 0 ? '-Rp' : 'Rp') . number_format(abs($n), 0, ',', '.');
        $padFormulaNote = sprintf(
            '%s%% x %s (%s) = %s; batas minimum nol: %s; hasil akhir PAD: %s.',
            rtrim(rtrim(number_format($padPersen, 2, '.', ''), '0'), '.'),
            $dasarLabel,
            $fmtIdr($dasarNominalPad),
            $fmtIdr($padRaw),
            $padFloorZero ? 'AKTIF' : 'NONAKTIF',
            $fmtIdr($alokasiPad)
        );

        $totalCashInUnit = array_sum(array_column($cashInUnitMap, 'total'));
        $totalCashInOperasional = $totalCashInUnit + $cashInPendapatanLain;
        $totalCashInNonUsaha = $cashInTitipan + $cashInModal;
        $totalCashOutOperasional = $totalPengeluaranUsaha + $totalPajakAdmin;
        $totalCashOutNonOperasional = $cashOutAset + $cashOutUtang + $cashOutPadActual + $cashOutEkuitas;

        $saldoAwalKas = $bku['opening']['total'];
        $totalKasMasukAktual = $totalCashInOperasional + $totalCashInNonUsaha;
        $totalKasKeluarAktual = $totalCashOutOperasional + $totalCashOutNonOperasional;
        $saldoAkhirKasAktual = $saldoAwalKas + $totalKasMasukAktual - $totalKasKeluarAktual;

        $reportStatusLabel = $onlyVerified
            ? 'FINAL (Hanya Transaksi Diverifikasi)'
            : ($unverifiedCount > 0 || ($bku['opening']['prior_unverified_count'] ?? 0) > 0
                ? 'SEMENTARA (Memuat Transaksi Belum Diverifikasi)'
                : 'FINAL (Seluruh Transaksi Sudah Diverifikasi)');

        return [
            'period' => $period,
            'onlyVerified' => $onlyVerified,
            'verifiedCount' => $verifiedCount,
            'unverifiedCount' => $unverifiedCount,
            'priorUnverifiedCount' => $bku['opening']['prior_unverified_count'] ?? 0,
            'reportStatusLabel' => $reportStatusLabel,
            'printedAt' => now()->translatedFormat('d M Y H:i') . ' WIB',
            'bku' => $bku,
            'bukuBesar' => $bukuBesar,
            'consistency' => [
                'bku_saldo_akhir' => $bku['summary']['saldo_akhir'],
                'arus_kas_saldo_akhir' => round($saldoAkhirKasAktual, 2),
                'buku_besar_kas_bank_akhir' => $bukuBesar['summary']['saldo_kas_bank_akhir'],
                'buku_besar_balanced' => $bukuBesar['summary']['is_balanced'],
                'is_kas_konsisten' => round($saldoAkhirKasAktual - $bku['summary']['saldo_akhir'], 2) === 0.0
                    && round($bukuBesar['summary']['saldo_kas_bank_akhir'] - $bku['summary']['saldo_akhir'], 2) === 0.0,
            ],
            'labaRugi' => [
                'pendapatan_items' => array_values($pendapatanItems),
                'pendapatan_lain_items' => array_values($pendapatanLainItems),
                'total_pendapatan_usaha' => round($totalPendapatanUsaha, 2),
                'total_pendapatan_lain' => round($totalPendapatanLain, 2),
                'total_pendapatan' => round($totalPendapatanUsaha + $totalPendapatanLain, 2),
                'operasional_items' => array_values($operasionalItems),
                'total_operasional' => round($totalBiayaOperasional, 2),
                'perlengkapan_items' => array_values($perlengkapanItems),
                'total_perlengkapan' => round($totalPerlengkapan, 2),
                'peralatan_items' => array_values($peralatanBebanItems),
                'total_peralatan' => round($totalPeralatanBeban, 2),
                'pajak_admin_items' => array_values($pajakAdminItems),
                'total_pajak_admin' => round($totalPajakAdmin, 2),
                'total_pengeluaran_usaha' => round($totalPengeluaranUsaha, 2),
                'total_pengeluaran' => round($totalPengeluaranUsaha + $totalPajakAdmin, 2),
                'laba_kotor' => round($labaKotor, 2),
                'laba_bersih_sebelum_pad' => round($labaBersihSebelumPad, 2),
                'pad_persentase' => $padPersen,
                'pad_dasar' => $padDasar,
                'pad_dasar_label' => $dasarLabel,
                'pad_dasar_nominal' => round($dasarNominalPad, 2),
                'pad_batas_minimum_nol' => $padFloorZero,
                'pad_terhitung_mentah' => round($padRaw, 2),
                'alokasi_pad' => round($alokasiPad, 2),
                'pad_disetorkan_aktual' => round($cashOutPadActual, 2),
                'selisih_pad_belum_disetor' => round($selisihPadBelumDisetor, 2),
                'laba_bersih_ditahan' => round($labaBersihSetelahPad, 2),
                'pad_negative_warning' => $padNegativeWarning,
                'pad_floored_to_zero' => $padFlooredToZero,
                'pad_audit' => [
                    'policy_id' => $padPolicy?->id,
                    'nama_kebijakan' => $padPolicy?->nama_kebijakan ?? 'Kebijakan Default PAD',
                    'nomor_keputusan' => $padPolicy?->nomor_keputusan ?? '-',
                    'berlaku_mulai' => $padPolicy?->berlaku_mulai?->toDateString(),
                    'dasar_perhitungan' => $padDasar,
                    'dasar_label' => $dasarLabel,
                    'dasar_nominal' => round($dasarNominalPad, 2),
                    'persentase_pad' => $padPersen,
                    'batas_minimum_nol' => $padFloorZero,
                    'pad_terhitung_mentah' => round($padRaw, 2),
                    'pad_alokasi_final' => round($alokasiPad, 2),
                    'pad_disetorkan_aktual' => round($cashOutPadActual, 2),
                    'selisih_pad_belum_disetor' => round($selisihPadBelumDisetor, 2),
                    'pad_floored_to_zero' => $padFlooredToZero,
                    'pad_negative_warning' => $padNegativeWarning,
                    'formula_text' => $padFormulaNote,
                ],
            ],
            'arusKas' => [
                'saldo_awal_kas_tunai' => $bku['opening']['kas_tunai'],
                'saldo_awal_bank' => $bku['opening']['bank'],
                'saldo_awal_total' => $saldoAwalKas,
                'aktivitas_pendapatan_unit' => array_values($cashInUnitMap),
                'penerimaan_pendapatan_lain' => round($cashInPendapatanLain, 2),
                'total_pendapatan_usaha' => round($totalCashInOperasional, 2),
                'penerimaan_titipan' => round($cashInTitipan, 2),
                'penyertaan_modal' => round($cashInModal, 2),
                'total_kas_masuk' => round($totalKasMasukAktual, 2),
                'pengeluaran_operasional' => round($totalBiayaOperasional, 2),
                'pengeluaran_perlengkapan' => round($totalPerlengkapan, 2),
                'pengeluaran_peralatan' => round($totalPeralatanBeban, 2),
                'pengeluaran_pajak_admin' => round($totalPajakAdmin, 2),
                'pembelian_aset_tetap' => round($cashOutAset, 2),
                'pembayaran_utang' => round($cashOutUtang, 2),
                'penyetoran_pad_aktual' => round($cashOutPadActual, 2),
                'penarikan_ekuitas' => round($cashOutEkuitas, 2),
                'total_kas_keluar' => round($totalKasKeluarAktual, 2),
                'hasil_usaha_kas_bersih' => round($totalCashInOperasional - $totalCashOutOperasional, 2),
                'alokasi_pad_referensi' => round($alokasiPad, 2),
                'laba_ditahan_referensi' => round($labaBersihSetelahPad, 2),
                'saldo_akhir_kas' => round($saldoAkhirKasAktual, 2),
                'selisih_vs_bku' => round($saldoAkhirKasAktual - $bku['summary']['saldo_akhir'], 2),
            ],
            'padPolicy' => $padPolicy,
        ];
    }

    /**
     * Tentukan peran akuntansi transaksi untuk mencegah percampuran Laba Rugi dengan mutasi neraca/ekuitas/aset/transfer.
     */
    private function classifyTransactionRole(AccTransaction $trx): string
    {
        $cat = $trx->category;
        $acc = $trx->account;
        $perlakuan = $cat?->perlakuan_laporan ?? 'laba_rugi_usaha';

        if ($trx->jenis_transaksi === 'transfer_kas' || $perlakuan === 'transfer_antar_kas') {
            return 'transfer_kas';
        }
        if ($perlakuan === 'alokasi_pad' || ($acc && $acc->kelompok_besar === 'alokasi')) {
            return 'pad_setor';
        }
        if ($perlakuan === 'pembelian_aset' || $trx->jenis_transaksi === 'aset' || ($acc && $acc->kelompok_besar === 'aktiva' && $acc->sub_kelompok === 'aktiva_tetap')) {
            return 'pembelian_aset';
        }
        if ($perlakuan === 'pembayaran_utang' || $trx->jenis_transaksi === 'utang_piutang' || ($acc && $acc->kelompok_besar === 'kewajiban' && $acc->sub_kelompok === 'hutang')) {
            return 'pembayaran_utang';
        }
        if ($perlakuan === 'arus_kas_non_laba' || $trx->jenis_transaksi === 'titipan' || ($acc && $acc->sub_kelompok === 'titipan')) {
            return 'titipan';
        }
        if ($perlakuan === 'mutasi_ekuitas' || $trx->jenis_transaksi === 'modal' || ($acc && $acc->kelompok_besar === 'ekuitas')) {
            return $trx->jenis_transaksi === 'pengeluaran' ? 'mutasi_ekuitas_keluar' : 'modal';
        }

        if ($trx->jenis_transaksi === 'pendapatan') {
            return ($acc && $acc->kode_akun === '4109') ? 'pendapatan_lain' : 'pendapatan_usaha';
        }

        if ($acc && $acc->kode_akun === '5109') {
            return 'beban_pajak_admin';
        }

        return match ($acc?->sub_kelompok ?? 'biaya_operasional') {
            'perlengkapan' => 'beban_perlengkapan',
            'peralatan' => 'beban_peralatan',
            default => 'beban_operasional',
        };
    }

    private function cashDeltaForAccount(AccTransaction $trx, int $cashAccountId): float
    {
        $nominal = (float) $trx->nominal;

        if ($trx->jenis_transaksi === 'transfer_kas') {
            $delta = 0.0;
            if ((int) $trx->cash_account_id === $cashAccountId) {
                $delta -= $nominal;
            }
            if ((int) $trx->target_cash_account_id === $cashAccountId) {
                $delta += $nominal;
            }
            return $delta;
        }

        if ((int) $trx->cash_account_id !== $cashAccountId) {
            return 0.0;
        }

        if (in_array($trx->jenis_transaksi, ['pendapatan', 'modal', 'titipan'], true)) {
            return $nominal;
        }

        if (in_array($trx->jenis_transaksi, ['pengeluaran', 'aset', 'utang_piutang'], true)) {
            return -$nominal;
        }

        return 0.0;
    }

    private function expandJournalLines(AccTransaction $trx): array
    {
        $nominal = (float) $trx->nominal;
        $date = $trx->tanggal_transaksi->toDateString();
        $ket = $trx->keterangan ?: ($trx->category?->nama_kategori ?? '-');
        $cashAccAccountId = $trx->cashAccount?->account_id;

        if ($trx->jenis_transaksi === 'transfer_kas') {
            $targetAccAccountId = $trx->targetCashAccount?->account_id ?? $trx->account_id;
            $lines = [];
            if ($targetAccAccountId) {
                $lines[] = [
                    'account_id' => $targetAccAccountId,
                    'tanggal' => $date,
                    'nomor_transaksi' => $trx->nomor_transaksi,
                    'keterangan' => "Transfer masuk dari {$trx->cashAccount?->nama_kas_bank}: {$ket}",
                    'status' => $trx->status,
                    'debit' => $nominal,
                    'kredit' => 0.0,
                ];
            }
            if ($cashAccAccountId) {
                $lines[] = [
                    'account_id' => $cashAccAccountId,
                    'tanggal' => $date,
                    'nomor_transaksi' => $trx->nomor_transaksi,
                    'keterangan' => "Transfer keluar ke {$trx->targetCashAccount?->nama_kas_bank}: {$ket}",
                    'status' => $trx->status,
                    'debit' => 0.0,
                    'kredit' => $nominal,
                ];
            }
            return $lines;
        }

        $isInflow = in_array($trx->jenis_transaksi, ['pendapatan', 'modal', 'titipan'], true);
        $lines = [];

        if ($isInflow) {
            // Kas/Bank DEBIT, Akun Pendapatan/Modal/Titipan KREDIT
            if ($cashAccAccountId) {
                $lines[] = [
                    'account_id' => $cashAccAccountId,
                    'tanggal' => $date,
                    'nomor_transaksi' => $trx->nomor_transaksi,
                    'keterangan' => $ket,
                    'status' => $trx->status,
                    'debit' => $nominal,
                    'kredit' => 0.0,
                ];
            }
            $lines[] = [
                'account_id' => $trx->account_id,
                'tanggal' => $date,
                'nomor_transaksi' => $trx->nomor_transaksi,
                'keterangan' => $ket,
                'status' => $trx->status,
                'debit' => 0.0,
                'kredit' => $nominal,
            ];
        } else {
            // Akun Beban/Aset/Utang/PAD DEBIT, Kas/Bank KREDIT
            $lines[] = [
                'account_id' => $trx->account_id,
                'tanggal' => $date,
                'nomor_transaksi' => $trx->nomor_transaksi,
                'keterangan' => $ket,
                'status' => $trx->status,
                'debit' => $nominal,
                'kredit' => 0.0,
            ];
            if ($cashAccAccountId) {
                $lines[] = [
                    'account_id' => $cashAccAccountId,
                    'tanggal' => $date,
                    'nomor_transaksi' => $trx->nomor_transaksi,
                    'keterangan' => $ket,
                    'status' => $trx->status,
                    'debit' => 0.0,
                    'kredit' => $nominal,
                ];
            }
        }

        return $lines;
    }

    private function summarizeAccountsGroup(array $ledgerAccounts, string $subKelompok): array
    {
        $filtered = array_values(array_filter(
            $ledgerAccounts,
            fn ($acc) => $acc['sub_kelompok'] === $subKelompok
        ));

        $total = 0.0;
        foreach ($filtered as $acc) {
            $total += $acc['normal_saldo'] === 'debit'
                ? ($acc['total_debit'] - $acc['total_kredit'])
                : ($acc['total_kredit'] - $acc['total_debit']);
        }

        return [
            'accounts' => $filtered,
            'total_mutasi_periode' => round($total, 2),
        ];
    }
}
