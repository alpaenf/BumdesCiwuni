<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Finance\AccAccount;
use App\Models\Finance\AccCashAccount;
use App\Models\Finance\AccCategory;
use App\Models\Finance\AccInventory;
use App\Models\Finance\AccOpeningBalance;
use App\Models\Finance\AccPadPolicy;
use App\Models\Finance\AccPadPolicyLog;
use App\Models\Finance\AccTransaction;
use App\Exports\AccountingReportExport;
use App\Services\Finance\AccountingSetupService;
use App\Services\Finance\AccountingTransactionService;
use App\Services\Finance\FinanceAnnualReportService;
use App\Services\Finance\FinanceInventoryService;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\UnitAccountingIntegrationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

class FinanceBookController extends Controller
{
    public function __construct(
        private AccountingSetupService $setupService,
        private AccountingTransactionService $trxService,
        private FinanceLedgerService $ledgerService,
        private FinanceAnnualReportService $annualService,
        private FinanceInventoryService $inventoryService,
        private UnitAccountingIntegrationService $unitIntegrationService,
    ) {}

    public function transactions(Request $request): Response
    {
        $this->setupService->ensureDefaultsInitialized(Auth::id());

        $ledger = $this->trxService->getFilteredLedger($request);
        $periodRange = $this->ledgerService->resolveFilterPeriod($request);
        $unitSyncPreview = $this->unitIntegrationService->previewSync(
            $periodRange['start_date'],
            $periodRange['end_date']
        );

        return Inertia::render('Portal/Finance/Transactions', [
            'transactions' => $ledger['transactions'],
            'summary' => $ledger['summary'],
            'unitSyncPreview' => $unitSyncPreview,
            'filters' => [
                'tahun' => (int) $request->input('tahun', now()->year),
                'bulan' => $request->filled('bulan') ? (int) $request->input('bulan') : '',
                'start_date' => $request->input('start_date', ''),
                'end_date' => $request->input('end_date', ''),
                'jenis_transaksi' => $request->input('jenis_transaksi', ''),
                'category_id' => $request->input('category_id', ''),
                'unit_slug' => $request->input('unit_slug', ''),
                'metode_pembayaran' => $request->input('metode_pembayaran', ''),
                'status' => $request->input('status', ''),
                'search' => $request->input('search', ''),
            ],
            'categories' => AccCategory::with('account')->where('is_active', true)->orderBy('urutan')->get(),
            'accounts' => AccAccount::where('is_active', true)->orderBy('kode_akun')->get(),
            'cashAccounts' => AccCashAccount::where('is_active', true)->orderBy('id')->get(),
            'unitOptions' => [
                ['value' => 'pusat', 'label' => 'Pusat BUMDes'],
                ['value' => 'simpan-pinjam', 'label' => 'Unit Simpan Pinjam'],
                ['value' => 'wifi', 'label' => 'Unit WiFi / Internet'],
                ['value' => 'ketahanan-pangan', 'label' => 'Unit Ketahanan Pangan'],
                ['value' => 'perdagangan-besar', 'label' => 'Unit Perdagangan Besar'],
            ],
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'category_id' => ['required', 'exists:acc_categories,id'],
            'account_id' => ['nullable', 'exists:acc_accounts,id'],
            'cash_account_id' => ['required', 'exists:acc_cash_accounts,id'],
            'target_cash_account_id' => ['nullable', 'exists:acc_cash_accounts,id', 'different:cash_account_id'],
            'unit_slug' => ['required', Rule::in(['pusat', 'simpan-pinjam', 'wifi', 'ketahanan-pangan', 'perdagangan-besar', 'lainnya'])],
            'nominal' => ['required', 'numeric', 'min:1'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
            'status' => ['nullable', Rule::in(['draft', 'tercatat', 'diverifikasi'])],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
        ]);

        if (($validated['status'] ?? null) === 'diverifikasi' && !$this->canAuthorizeFinance()) {
            abort(403, 'Hanya Manager / Manager Pusat / Admin yang berwenang langsung memverifikasi transaksi.');
        }

        $trx = $this->trxService->create($validated, $request->file('bukti_file'), Auth::id());

        return back()->with('success', "Transaksi {$trx->nomor_transaksi} berhasil disimpan.");
    }

    public function updateTransaction(Request $request, AccTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_transaksi' => ['required', 'date'],
            'category_id' => ['required', 'exists:acc_categories,id'],
            'account_id' => ['nullable', 'exists:acc_accounts,id'],
            'cash_account_id' => ['required', 'exists:acc_cash_accounts,id'],
            'target_cash_account_id' => ['nullable', 'exists:acc_cash_accounts,id', 'different:cash_account_id'],
            'unit_slug' => ['required', Rule::in(['pusat', 'simpan-pinjam', 'wifi', 'ketahanan-pangan', 'perdagangan-besar', 'lainnya'])],
            'nominal' => ['required', 'numeric', 'min:1'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
            'status' => ['nullable', Rule::in(['draft', 'tercatat', 'diverifikasi'])],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'alasan_koreksi' => ['nullable', 'string', 'max:500'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
        ]);

        if (($transaction->status === 'diverifikasi' || ($validated['status'] ?? null) === 'diverifikasi') && !$this->canAuthorizeFinance()) {
            abort(403, 'Hanya Manager / Manager Pusat / Admin yang berwenang mengoreksi atau memverifikasi transaksi.');
        }

        $this->trxService->update(
            $transaction,
            $validated,
            $request->file('bukti_file'),
            Auth::id(),
            $validated['alasan_koreksi'] ?? null
        );

        return back()->with('success', "Transaksi {$transaction->nomor_transaksi} berhasil diperbarui.");
    }

    public function updateTransactionStatus(Request $request, AccTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'tercatat', 'diverifikasi', 'dibatalkan'])],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->trxService->changeStatus($transaction, $validated['status'], Auth::id(), $validated['alasan'] ?? null);

        return back()->with('success', "Status transaksi {$transaction->nomor_transaksi} diperbarui ke {$validated['status']}.");
    }

    public function destroyTransaction(Request $request, AccTransaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->trxService->softDelete(
            $transaction,
            Auth::id(),
            $validated['alasan'] ?? 'Dihapus oleh pengelola sebelum verifikasi.'
        );

        return back()->with('success', "Transaksi {$transaction->nomor_transaksi} berhasil dihapus ke arsip.");
    }

    private function canAuthorizeFinance(): bool
    {
        return in_array(Auth::user()?->role, ['admin', 'manager', 'manager_pusat'], true);
    }

    public function downloadProof(AccTransaction $transaction)
    {
        if (!$transaction->bukti_path || !Storage::disk('local')->exists($transaction->bukti_path)) {
            abort(404, 'Bukti transaksi tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $transaction->bukti_path,
            $transaction->bukti_original_name ?: "bukti-{$transaction->nomor_transaksi}"
        );
    }

    /**
     * Halaman Pengaturan Master Kategori, Bagan Akun, Saldo Awal & Kebijakan PAD 10%.
     */
    public function settings(Request $request): Response
    {
        $this->setupService->ensureDefaultsInitialized(Auth::id());

        $tahun = (int) $request->input('tahun', now()->year);

        return Inertia::render('Portal/Finance/MasterSettings', [
            'tahun' => $tahun,
            'accounts' => AccAccount::orderBy('kode_akun')->get(),
            'categories' => AccCategory::with('account')->orderBy('urutan')->get(),
            'cashAccounts' => AccCashAccount::with('account')->orderBy('id')->get(),
            'openingBalances' => AccOpeningBalance::with(['account', 'cashAccount'])
                ->where('tahun', $tahun)
                ->orderBy('bulan')
                ->orderBy('account_id')
                ->get(),
            'padPolicy' => AccPadPolicy::with('logs.user')->where('is_active', true)->orderByDesc('id')->first(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_kategori' => ['required', 'string', 'max:30', 'unique:acc_categories,kode_kategori'],
            'nama_kategori' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['pendapatan', 'pengeluaran', 'modal', 'titipan', 'aset', 'utang_piutang', 'transfer_kas'])],
            'account_id' => ['required', 'exists:acc_accounts,id'],
            'unit_slug' => ['nullable', 'string', 'max:60'],
            'perlakuan_laporan' => ['required', Rule::in(['laba_rugi_usaha', 'arus_kas_non_laba', 'mutasi_ekuitas', 'pembelian_aset', 'pembayaran_utang', 'alokasi_pad', 'transfer_antar_kas'])],
        ]);

        AccCategory::create(array_merge($validated, [
            'is_active' => true,
            'urutan' => (AccCategory::max('urutan') ?? 0) + 10,
        ]));

        return back()->with('success', 'Kategori transaksi baru berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, AccCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['pendapatan', 'pengeluaran', 'modal', 'titipan', 'aset', 'utang_piutang', 'transfer_kas'])],
            'account_id' => ['required', 'exists:acc_accounts,id'],
            'unit_slug' => ['nullable', 'string', 'max:60'],
            'perlakuan_laporan' => ['required', Rule::in(['laba_rugi_usaha', 'arus_kas_non_laba', 'mutasi_ekuitas', 'pembelian_aset', 'pembayaran_utang', 'alokasi_pad', 'transfer_antar_kas'])],
            'is_active' => ['required', 'boolean'],
        ]);

        $category->update($validated);

        return back()->with('success', "Kategori {$category->nama_kategori} berhasil diperbarui.");
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_akun' => ['required', 'string', 'max:20', 'unique:acc_accounts,kode_akun'],
            'nama_akun' => ['required', 'string', 'max:150'],
            'kelompok_besar' => ['required', Rule::in(['aktiva', 'kewajiban', 'ekuitas', 'pendapatan', 'beban', 'alokasi'])],
            'sub_kelompok' => ['required', 'string', 'max:60'],
            'normal_saldo' => ['required', Rule::in(['debit', 'kredit'])],
            'is_kas_bank' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string'],
        ]);

        AccAccount::create(array_merge($validated, [
            'is_kas_bank' => $request->boolean('is_kas_bank', false),
            'is_active' => true,
            'urutan' => (AccAccount::max('urutan') ?? 0) + 10,
        ]));

        return back()->with('success', 'Akun Buku Besar baru berhasil ditambahkan.');
    }

    public function storeOpeningBalance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2015', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'tanggal_saldo' => ['required', 'date'],
            'account_id' => ['required', 'exists:acc_accounts,id'],
            'cash_account_id' => ['nullable', 'exists:acc_cash_accounts,id'],
            'komponen' => ['required', 'string', 'max:180'],
            'klasifikasi_rekonsiliasi' => ['required', Rule::in(['terverifikasi', 'aset_tetap', 'persediaan', 'beban_periode_sebelumnya', 'penyesuaian_ekuitas', 'belum_terverifikasi'])],
            'nominal_debit' => ['required', 'numeric', 'min:0'],
            'nominal_kredit' => ['required', 'numeric', 'min:0'],
            'sumber_dokumen' => ['nullable', 'string', 'max:180'],
            'status_verifikasi' => ['required', Rule::in(['terverifikasi', 'perlu_verifikasi'])],
            'catatan' => ['nullable', 'string'],
        ]);

        AccOpeningBalance::create(array_merge($validated, [
            'created_by' => Auth::id(),
            'verified_by' => $validated['status_verifikasi'] === 'terverifikasi' ? Auth::id() : null,
        ]));

        return back()->with('success', 'Saldo awal / komponen rekonsiliasi historis berhasil dicatat.');
    }

    public function updateOpeningBalance(Request $request, AccOpeningBalance $openingBalance): RedirectResponse
    {
        $validated = $request->validate([
            'klasifikasi_rekonsiliasi' => ['required', Rule::in(['terverifikasi', 'aset_tetap', 'persediaan', 'beban_periode_sebelumnya', 'penyesuaian_ekuitas', 'belum_terverifikasi'])],
            'status_verifikasi' => ['required', Rule::in(['terverifikasi', 'perlu_verifikasi'])],
            'nominal_debit' => ['required', 'numeric', 'min:0'],
            'nominal_kredit' => ['required', 'numeric', 'min:0'],
            'sumber_dokumen' => ['nullable', 'string', 'max:180'],
            'catatan' => ['nullable', 'string'],
        ]);

        $openingBalance->update(array_merge($validated, [
            'verified_by' => $validated['status_verifikasi'] === 'terverifikasi' ? Auth::id() : null,
        ]));

        return back()->with('success', 'Status klasifikasi saldo awal berhasil diperbarui.');
    }

    public function deleteOpeningBalance(AccOpeningBalance $openingBalance): RedirectResponse
    {
        $openingBalance->delete();
        return back()->with('success', 'Entri saldo awal berhasil dihapus.');
    }

    public function updatePadPolicy(Request $request, AccPadPolicy $policy): RedirectResponse
    {
        $validated = $request->validate([
            'persentase_pad' => ['required', 'numeric', 'min:0', 'max:100'],
            'dasar_perhitungan' => ['required', Rule::in(['laba_kotor', 'laba_bersih'])],
            'batas_minimum_nol' => ['required', 'boolean'],
            'berlaku_mulai' => ['required', 'date'],
            'nomor_keputusan' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string'],
            'alasan_perubahan' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($policy, $validated) {
            AccPadPolicyLog::create([
                'pad_policy_id' => $policy->id,
                'persentase_lama' => $policy->persentase_pad,
                'persentase_baru' => $validated['persentase_pad'],
                'dasar_lama' => $policy->dasar_perhitungan,
                'dasar_baru' => $validated['dasar_perhitungan'],
                'alasan' => $validated['alasan_perubahan'],
                'user_id' => Auth::id(),
            ]);

            $policy->update([
                'persentase_pad' => $validated['persentase_pad'],
                'dasar_perhitungan' => $validated['dasar_perhitungan'],
                'batas_minimum_nol' => $validated['batas_minimum_nol'],
                'berlaku_mulai' => $validated['berlaku_mulai'],
                'nomor_keputusan' => $validated['nomor_keputusan'] ?? null,
                'catatan' => $validated['catatan'] ?? null,
                'updated_by' => Auth::id(),
            ]);
        });

        return back()->with('success', 'Kebijakan PAD Desa berhasil diperbarui dan tercatat di riwayat.');
    }

    // =========================================================================
    // TAHAP 3: BUKU KAS UMUM & BUKU BESAR
    // =========================================================================
    public function generalCashBook(Request $request): Response
    {
        $data = $this->ledgerService->buildGeneralCashBook($request);
        $data['categories'] = AccCategory::where('is_active', true)->orderBy('urutan')->get();
        $data['cashAccounts'] = AccCashAccount::where('is_active', true)->orderBy('id')->get();

        return Inertia::render('Portal/Finance/GeneralCashBook', $data);
    }

    public function generalCashBookPdf(Request $request)
    {
        $data = $this->ledgerService->buildGeneralCashBook($request);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label']));

        return Pdf::loadView('exports.finance.buku-kas-umum', $data)
            ->setPaper('a4', 'landscape')
            ->download("buku-kas-umum-{$slug}.pdf");
    }

    public function generalCashBookExcel(Request $request)
    {
        $data = $this->ledgerService->buildGeneralCashBook($request);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label']));

        return Excel::download(
            new AccountingReportExport('exports.finance.buku-kas-umum', 'Buku Kas Umum', $data),
            "buku-kas-umum-{$slug}.xlsx"
        );
    }

    public function generalLedger(Request $request): Response
    {
        $data = $this->ledgerService->buildGeneralLedger($request);
        $data['accountOptions'] = AccAccount::where('is_active', true)->orderBy('kode_akun')->get();

        return Inertia::render('Portal/Finance/GeneralLedger', $data);
    }

    public function generalLedgerPdf(Request $request)
    {
        $data = $this->ledgerService->buildGeneralLedger($request);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label']));

        return Pdf::loadView('exports.finance.buku-besar', $data)
            ->setPaper('a4', 'portrait')
            ->download("buku-besar-{$slug}.pdf");
    }

    public function generalLedgerExcel(Request $request)
    {
        $data = $this->ledgerService->buildGeneralLedger($request);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label']));

        return Excel::download(
            new AccountingReportExport('exports.finance.buku-besar', 'Buku Besar', $data),
            "buku-besar-{$slug}.xlsx"
        );
    }

    // =========================================================================
    // TAHAP 4: LAPORAN KEUANGAN BULANAN (BKU, BUKU BESAR, LABA RUGI, ARUS KAS)
    // =========================================================================
    public function monthlyReports(Request $request): Response
    {
        return Inertia::render('Portal/Finance/MonthlyReports', $this->ledgerService->buildMonthlyReport($request));
    }

    public function monthlyReportsPdf(Request $request)
    {
        $data = $this->ledgerService->buildMonthlyReport($request);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label']));

        return Pdf::loadView('exports.finance.laporan-bulanan', $data)
            ->setPaper('a4', 'portrait')
            ->download("laporan-bulanan-bumdes-{$slug}.pdf");
    }

    public function monthlyReportsExcel(Request $request)
    {
        $data = $this->ledgerService->buildMonthlyReport($request);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($data['period']['label']));

        return Excel::download(
            new AccountingReportExport('exports.finance.laporan-bulanan', 'Laporan Bulanan', $data),
            "laporan-bulanan-bumdes-{$slug}.xlsx"
        );
    }

    // =========================================================================
    // TAHAP 5: LAPORAN TAHUNAN, PERUBAHAN EKUITAS, NERACA & INVENTARIS
    // =========================================================================
    public function annualReports(Request $request): Response
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $onlyVerified = $request->boolean('only_verified', false);

        return Inertia::render('Portal/Finance/AnnualReports', $this->annualService->buildAnnualSuite($tahun, $onlyVerified));
    }

    public function annualReportsPdf(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $onlyVerified = $request->boolean('only_verified', false);
        $data = $this->annualService->buildAnnualSuite($tahun, $onlyVerified);

        return Pdf::loadView('exports.finance.laporan-tahunan', $data)
            ->setPaper('a4', 'landscape')
            ->download("laporan-keuangan-tahunan-bumdes-{$tahun}.pdf");
    }

    public function annualReportsExcel(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $onlyVerified = $request->boolean('only_verified', false);
        $data = $this->annualService->buildAnnualSuite($tahun, $onlyVerified);

        return Excel::download(
            new AccountingReportExport('exports.finance.laporan-tahunan', "Laporan {$tahun}", $data),
            "laporan-keuangan-tahunan-bumdes-{$tahun}.xlsx"
        );
    }

    public function importHistoricalOpeningDraft(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2018', 'max:2100'],
        ]);

        $count = $this->annualService->importHistoricalExcelDraft((int) $validated['tahun'], Auth::id());

        return back()->with(
            'success',
            $count > 0
                ? "{$count} komponen saldo awal historis Excel berhasil dimuat ke Rekonsiliasi Saldo Awal (status Perlu Verifikasi)."
                : 'Seluruh komponen historis Excel untuk tahun tersebut sudah tersedia di Saldo Awal.'
        );
    }

    public function inventories(Request $request): Response
    {
        return Inertia::render('Portal/Finance/Inventories', $this->inventoryService->getInventoryData($request));
    }

    public function storeInventory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_beli' => ['required', 'date'],
            'pemasok' => ['nullable', 'string', 'max:180'],
            'uraian' => ['required', 'string', 'max:255'],
            'kategori_aset' => ['nullable', 'string', 'max:80'],
            'jenis_inventaris' => ['required', Rule::in(['aset_tetap', 'perlengkapan', 'persediaan'])],
            'sumber_dana' => ['nullable', 'string', 'max:60'],
            'unit_slug' => ['nullable', 'string', 'max:60'],
            'volume' => ['required', 'numeric', 'min:0.01'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'kondisi' => ['required', Rule::in(['Baik', 'Rusak Ringan', 'Rusak Berat'])],
            'status_aktif' => ['nullable', 'boolean'],
            'is_recognized_asset' => ['nullable', 'boolean'],
            'account_id' => ['nullable', 'exists:acc_accounts,id'],
            'transaction_id' => ['nullable', 'exists:acc_transactions,id'],
            'keterangan' => ['nullable', 'string'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
        ]);

        $inv = $this->inventoryService->create($validated, $request->file('bukti_file'), Auth::id());

        return back()->with('success', "Item inventaris {$inv->kode_inventaris} berhasil dicatat.");
    }

    public function updateInventory(Request $request, AccInventory $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_beli' => ['required', 'date'],
            'pemasok' => ['nullable', 'string', 'max:180'],
            'uraian' => ['required', 'string', 'max:255'],
            'kategori_aset' => ['nullable', 'string', 'max:80'],
            'jenis_inventaris' => ['required', Rule::in(['aset_tetap', 'perlengkapan', 'persediaan'])],
            'sumber_dana' => ['nullable', 'string', 'max:60'],
            'unit_slug' => ['nullable', 'string', 'max:60'],
            'volume' => ['required', 'numeric', 'min:0.01'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'kondisi' => ['required', Rule::in(['Baik', 'Rusak Ringan', 'Rusak Berat'])],
            'status_aktif' => ['nullable', 'boolean'],
            'is_recognized_asset' => ['nullable', 'boolean'],
            'account_id' => ['nullable', 'exists:acc_accounts,id'],
            'transaction_id' => ['nullable', 'exists:acc_transactions,id'],
            'keterangan' => ['nullable', 'string'],
            'bukti_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:15360'],
        ]);

        $this->inventoryService->update($inventory, $validated, $request->file('bukti_file'), Auth::id());

        return back()->with('success', "Item inventaris {$inventory->kode_inventaris} berhasil diperbarui.");
    }

    public function destroyInventory(AccInventory $inventory): RedirectResponse
    {
        $kode = $inventory->kode_inventaris;
        $this->inventoryService->delete($inventory, Auth::id());

        return back()->with('success', "Item inventaris {$kode} berhasil diarsipkan.");
    }

    public function downloadInventoryProof(AccInventory $inventory)
    {
        if (!$inventory->bukti_path || !Storage::disk('local')->exists($inventory->bukti_path)) {
            abort(404, 'Bukti inventaris tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $inventory->bukti_path,
            $inventory->bukti_original_name ?: "bukti-{$inventory->kode_inventaris}"
        );
    }

    public function inventoriesPdf(Request $request)
    {
        $data = $this->inventoryService->getInventoryData($request);

        return Pdf::loadView('exports.finance.inventaris', $data)
            ->setPaper('a4', 'landscape')
            ->download('inventaris-aset-bumdes.pdf');
    }

    public function inventoriesExcel(Request $request)
    {
        $data = $this->inventoryService->getInventoryData($request);

        return Excel::download(
            new AccountingReportExport('exports.finance.inventaris', 'Inventaris BUMDes', $data),
            'inventaris-aset-bumdes.xlsx'
        );
    }

    // =========================================================================
    // TAHAP 6: INTEGRASI READ-ONLY DARI 4 UNIT USAHA (ANTI-DUPLIKASI)
    // =========================================================================
    public function previewUnitSync(Request $request)
    {
        $period = $this->ledgerService->resolveFilterPeriod($request);
        $unitSlug = $request->filled('unit_slug') ? (string) $request->input('unit_slug') : null;

        return response()->json(
            $this->unitIntegrationService->previewSync($period['start_date'], $period['end_date'], $unitSlug)
        );
    }

    public function syncFromUnits(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'unit_slug' => ['nullable', Rule::in(['simpan-pinjam', 'wifi', 'ketahanan-pangan', 'perdagangan-besar'])],
        ]);

        $res = $this->unitIntegrationService->syncFromUnits(
            $validated['start_date'],
            $validated['end_date'],
            Auth::id(),
            $validated['unit_slug'] ?? null
        );

        return back()->with(
            'success',
            "Sinkronisasi selesai: {$res['inserted']} transaksi baru ditarik (status Tercatat untuk verifikasi), {$res['skipped_duplicate']} transaksi sudah ada (bebas duplikasi)."
        );
    }
}
