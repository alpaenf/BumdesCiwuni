<?php

use App\Http\Controllers\SimpanPinjam\AngsuranController;
use App\Http\Controllers\SimpanPinjam\BukuTabunganController;
use App\Http\Controllers\SimpanPinjam\DashboardController;
use App\Http\Controllers\SimpanPinjam\GaleriController;
use App\Http\Controllers\SimpanPinjam\KwitansiController;
use App\Http\Controllers\SimpanPinjam\LaporanController;
use App\Http\Controllers\SimpanPinjam\NasabahController;
use App\Http\Controllers\SimpanPinjam\PinjamanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimpanPinjam\TabunganController;
use App\Http\Controllers\SimpanPinjam\PeriodeTabunganController;
use App\Http\Controllers\SimpanPinjam\LandingPageController;
use App\Http\Controllers\SimpanPinjam\PendapatanController;

use App\Http\Controllers\SimpanPinjam\TunggakanPinjamanController;
use App\Http\Controllers\SimpanPinjam\PengaturanTabunganController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\CmsController;
use App\Http\Controllers\Portal\PostController;
use App\Http\Controllers\Portal\UnitController;
use App\Http\Controllers\Portal\ExecDashboardController;
use App\Http\Controllers\Portal\ExecFinanceController;
use App\Http\Controllers\Portal\ExecAdministrationController;
use App\Http\Controllers\Portal\ExecEvaluationController;
use App\Http\Controllers\Portal\FinanceBookController;
use App\Http\Controllers\Wifi\WifiPelangganController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// =====================================================
// PORTAL BUMDES — PUBLIC WEBSITE
// =====================================================
Route::get('/', [PortalController::class, 'index'])->name('portal.home');
Route::get('/berita', [PortalController::class, 'beritaIndex'])->name('portal.berita.index');
Route::get('/berita/{slug}', [PortalController::class, 'beritaDetail'])->name('portal.berita.detail');

// =====================================================
// PORTAL BUMDES — CMS & EXECUTIVE DASHBOARD (Auth Required)
// =====================================================
Route::middleware(['auth', 'role:admin'])->prefix('portal')->group(function () {

    // CMS Dashboard
    Route::get('/cms', [CmsController::class, 'dashboard'])->name('portal.cms.dashboard');

    // Profil BUMDes
    Route::get('/cms/profil', [CmsController::class, 'editProfil'])->name('portal.cms.profil.edit');
    Route::put('/cms/profil', [CmsController::class, 'updateProfil'])->name('portal.cms.profil.update');

    // Banner
    Route::get('/cms/banner', [CmsController::class, 'editBanner'])->name('portal.cms.banner.edit');
    Route::put('/cms/banner', [CmsController::class, 'updateBanner'])->name('portal.cms.banner.update');

    // Upload Image
    Route::post('/cms/upload-image', [CmsController::class, 'uploadImage'])->name('portal.cms.upload-image');

    // Berita CRUD
    Route::get('/cms/berita', [PostController::class, 'index'])->name('portal.cms.berita.index');
    Route::get('/cms/berita/buat', [PostController::class, 'create'])->name('portal.cms.berita.create');
    Route::post('/cms/berita', [PostController::class, 'store'])->name('portal.cms.berita.store');
    Route::get('/cms/berita/{post}/edit', [PostController::class, 'edit'])->name('portal.cms.berita.edit');
    Route::put('/cms/berita/{post}', [PostController::class, 'update'])->name('portal.cms.berita.update');
    Route::delete('/cms/berita/{post}', [PostController::class, 'destroy'])->name('portal.cms.berita.destroy');

    // Unit Usaha CRUD
    Route::get('/cms/unit', [UnitController::class, 'index'])->name('portal.cms.unit.index');
    Route::get('/cms/unit/buat', [UnitController::class, 'create'])->name('portal.cms.unit.create');
    Route::post('/cms/unit', [UnitController::class, 'store'])->name('portal.cms.unit.store');
    Route::get('/cms/unit/{unit}/edit', [UnitController::class, 'edit'])->name('portal.cms.unit.edit');
    Route::put('/cms/unit/{unit}', [UnitController::class, 'update'])->name('portal.cms.unit.update');
    Route::delete('/cms/unit/{unit}', [UnitController::class, 'destroy'])->name('portal.cms.unit.destroy');

    // Route PIN Keamanan
    Route::get('/cms/pin', [\App\Http\Controllers\AdminUserController::class, 'showPinForm'])->name('portal.cms.pin');
    Route::post('/cms/pin', [\App\Http\Controllers\AdminUserController::class, 'verifyPin'])->name('portal.cms.pin.verify');
    Route::post('/cms/pin/reset', [\App\Http\Controllers\AdminUserController::class, 'resetPin'])->name('portal.cms.pin.reset');

    // Kelola Pengguna / Admin (Protected by PIN)
    Route::middleware(['pin'])->group(function () {
        Route::get('/cms/users', [\App\Http\Controllers\AdminUserController::class, 'index'])->name('portal.cms.users.index');
        Route::get('/cms/users/buat', [\App\Http\Controllers\AdminUserController::class, 'create'])->name('portal.cms.users.create');
        Route::post('/cms/users', [\App\Http\Controllers\AdminUserController::class, 'store'])->name('portal.cms.users.store');
        Route::get('/cms/users/{user}/edit', [\App\Http\Controllers\AdminUserController::class, 'edit'])->name('portal.cms.users.edit');
        Route::put('/cms/users/{user}', [\App\Http\Controllers\AdminUserController::class, 'update'])->name('portal.cms.users.update');
        Route::delete('/cms/users/{user}', [\App\Http\Controllers\AdminUserController::class, 'destroy'])->name('portal.cms.users.destroy');
    });
});

// Executive Dashboard, Consolidated Finance & Administration (admin + admin_unit + manager + manager_pusat)
Route::middleware(['auth', 'role:admin_unit,manager,manager_pusat'])->group(function () {
    Route::get('/portal/dashboard', [ExecDashboardController::class, 'index'])->name('portal.exec.dashboard');
    Route::get('/portal/dashboard/unit/{slug}', [ExecDashboardController::class, 'unitDashboard'])
        ->whereIn('slug', ['simpan-pinjam', 'wifi', 'ketahanan-pangan', 'perdagangan-besar'])
        ->name('portal.exec.unit-dashboard');
    Route::get('/portal/keuangan', [ExecFinanceController::class, 'index'])->name('portal.exec.finance');
    Route::get('/portal/keuangan/export/pdf', [ExecFinanceController::class, 'exportPdf'])->name('portal.exec.finance.pdf');
    Route::get('/portal/keuangan/export/excel', [ExecFinanceController::class, 'exportExcel'])->name('portal.exec.finance.excel');

    // Modul Administrasi BUMDes (Instrumen A-I & Dokumen Privat)
    Route::get('/portal/administrasi', [ExecAdministrationController::class, 'index'])->name('portal.exec.admin');
    Route::post('/portal/administrasi/periode', [ExecAdministrationController::class, 'storePeriod'])->name('portal.exec.admin.period.store');
    Route::put('/portal/administrasi/periode/{period}/identitas', [ExecAdministrationController::class, 'updateIdentity'])->name('portal.exec.admin.identity.update');
    Route::put('/portal/administrasi/periode/{period}/skor', [ExecAdministrationController::class, 'updateScores'])->name('portal.exec.admin.scores.update');
    Route::put('/portal/administrasi/item/{item}', [ExecAdministrationController::class, 'updateItem'])->name('portal.exec.admin.item.update');
    Route::post('/portal/administrasi/periode/{period}/dokumen', [ExecAdministrationController::class, 'uploadDocument'])->name('portal.exec.admin.document.upload');
    Route::post('/portal/administrasi/periode/{period}/dokumen/chunk', [ExecAdministrationController::class, 'uploadDocumentChunk'])->name('portal.exec.admin.document.upload-chunk');
    Route::put('/portal/administrasi/dokumen/{document}/status', [ExecAdministrationController::class, 'updateDocumentStatus'])->name('portal.exec.admin.document.status');
    Route::get('/portal/administrasi/dokumen/{document}/download', [ExecAdministrationController::class, 'downloadDocument'])->name('portal.exec.admin.document.download');
    Route::delete('/portal/administrasi/dokumen/{document}', [ExecAdministrationController::class, 'deleteDocument'])->name('portal.exec.admin.document.delete');
    Route::post('/portal/administrasi/periode/{period}/temuan', [ExecAdministrationController::class, 'storeFinding'])->name('portal.exec.admin.finding.store');
    Route::put('/portal/administrasi/temuan/{finding}', [ExecAdministrationController::class, 'updateFinding'])->name('portal.exec.admin.finding.update');
    Route::delete('/portal/administrasi/temuan/{finding}', [ExecAdministrationController::class, 'deleteFinding'])->name('portal.exec.admin.finding.delete');
    Route::get('/portal/administrasi/periode/{period}/pdf', [ExecAdministrationController::class, 'exportPdf'])->name('portal.exec.admin.pdf');

    // Monitoring, Evaluasi & Tindak Lanjut
    Route::get('/portal/evaluasi', [ExecEvaluationController::class, 'index'])->name('portal.exec.evaluation');

    // Modul Pembukuan & Keuangan BUMDes (Tahap 2+)
    Route::prefix('portal/pembukuan')->name('portal.exec.book.')->group(function () {
        // Operasional Baca, Input Draf/Tercatat & Unduh Laporan (admin_unit, manager, manager_pusat, admin)
        Route::get('/transaksi', [FinanceBookController::class, 'transactions'])->name('transactions');
        Route::post('/transaksi', [FinanceBookController::class, 'storeTransaction'])->name('transactions.store');
        Route::put('/transaksi/{transaction}', [FinanceBookController::class, 'updateTransaction'])->name('transactions.update');
        Route::delete('/transaksi/{transaction}', [FinanceBookController::class, 'destroyTransaction'])->name('transactions.destroy');
        Route::get('/transaksi/{transaction}/bukti', [FinanceBookController::class, 'downloadProof'])->name('transactions.proof');

        Route::get('/pengaturan', [FinanceBookController::class, 'settings'])->name('settings');

        // Tahap 3: Buku Kas Umum & Buku Besar
        Route::get('/buku-kas-umum', [FinanceBookController::class, 'generalCashBook'])->name('bku');
        Route::get('/buku-kas-umum/pdf', [FinanceBookController::class, 'generalCashBookPdf'])->name('bku.pdf');
        Route::get('/buku-kas-umum/excel', [FinanceBookController::class, 'generalCashBookExcel'])->name('bku.excel');

        Route::get('/buku-besar', [FinanceBookController::class, 'generalLedger'])->name('ledger');
        Route::get('/buku-besar/pdf', [FinanceBookController::class, 'generalLedgerPdf'])->name('ledger.pdf');
        Route::get('/buku-besar/excel', [FinanceBookController::class, 'generalLedgerExcel'])->name('ledger.excel');

        // Tahap 4: Laporan Keuangan Bulanan (BKU, Buku Besar, Laba Rugi, Arus Kas)
        Route::get('/laporan-bulanan', [FinanceBookController::class, 'monthlyReports'])->name('monthly');
        Route::get('/laporan-bulanan/pdf', [FinanceBookController::class, 'monthlyReportsPdf'])->name('monthly.pdf');
        Route::get('/laporan-bulanan/excel', [FinanceBookController::class, 'monthlyReportsExcel'])->name('monthly.excel');

        // Tahap 5: Laporan Tahunan, Perubahan Ekuitas, Neraca & Inventaris
        Route::get('/laporan-tahunan', [FinanceBookController::class, 'annualReports'])->name('annual');
        Route::get('/laporan-tahunan/pdf', [FinanceBookController::class, 'annualReportsPdf'])->name('annual.pdf');
        Route::get('/laporan-tahunan/excel', [FinanceBookController::class, 'annualReportsExcel'])->name('annual.excel');

        Route::get('/inventaris', [FinanceBookController::class, 'inventories'])->name('inventories');
        Route::post('/inventaris', [FinanceBookController::class, 'storeInventory'])->name('inventories.store');
        Route::put('/inventaris/{inventory}', [FinanceBookController::class, 'updateInventory'])->name('inventories.update');
        Route::get('/inventaris/{inventory}/bukti', [FinanceBookController::class, 'downloadInventoryProof'])->name('inventories.proof');
        Route::get('/inventaris/pdf', [FinanceBookController::class, 'inventoriesPdf'])->name('inventories.pdf');
        Route::get('/inventaris/excel', [FinanceBookController::class, 'inventoriesExcel'])->name('inventories.excel');

        // Tahap 6 Pratinjau Baca
        Route::get('/integrasi-unit/preview', [FinanceBookController::class, 'previewUnitSync'])->name('unit-sync.preview');

        // Wewenang Otorisasi Pimpinan / Pengelola Pusat (manager, manager_pusat, admin)
        Route::middleware(['role:manager,manager_pusat'])->group(function () {
            Route::put('/transaksi/{transaction}/status', [FinanceBookController::class, 'updateTransactionStatus'])->name('transactions.status');
            Route::post('/kategori', [FinanceBookController::class, 'storeCategory'])->name('categories.store');
            Route::put('/kategori/{category}', [FinanceBookController::class, 'updateCategory'])->name('categories.update');
            Route::post('/akun', [FinanceBookController::class, 'storeAccount'])->name('accounts.store');
            Route::post('/saldo-awal', [FinanceBookController::class, 'storeOpeningBalance'])->name('opening-balances.store');
            Route::put('/saldo-awal/{openingBalance}', [FinanceBookController::class, 'updateOpeningBalance'])->name('opening-balances.update');
            Route::delete('/saldo-awal/{openingBalance}', [FinanceBookController::class, 'deleteOpeningBalance'])->name('opening-balances.destroy');
            Route::put('/kebijakan-pad/{policy}', [FinanceBookController::class, 'updatePadPolicy'])->name('pad-policies.update');
            Route::post('/laporan-tahunan/impor-historis', [FinanceBookController::class, 'importHistoricalOpeningDraft'])->name('annual.import-historical');
            Route::delete('/inventaris/{inventory}', [FinanceBookController::class, 'destroyInventory'])->name('inventories.destroy');
            Route::post('/integrasi-unit/sync', [FinanceBookController::class, 'syncFromUnits'])->name('unit-sync.run');
        });
    });
});

// =====================================================
// UNIT SIMPAN PINJAM — Prefixed under /unit/simpan-pinjam
// All existing routes preserved with same names
// =====================================================
Route::get('/unit/simpan-pinjam', [LandingPageController::class, 'showLandingPage'])->name('welcome');

Route::middleware(['auth', 'role:admin_unit,manager,manager_pusat'])->prefix('unit/simpan-pinjam')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Struk Publik (Bisa diakses tanpa login dari link WhatsApp)
    Route::get('/tabungan/struk/{transaksi}', [TabunganController::class, 'struk'])->name('tabungan.struk')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);
    Route::get('/tabungan-sembako/struk/{transaksi}', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'struk'])->name('tabungan-sembako.struk')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);
    Route::get('/angsuran/struk/{angsuran}', [AngsuranController::class, 'struk'])->name('angsuran.struk')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);

    // PDF Struk Thermal — Server-side PDF Generation (80mm)
    Route::get('/tabungan/struk/{transaksi}/pdf', [TabunganController::class, 'pdf'])->name('tabungan.struk.pdf')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);
    Route::get('/tabungan-sembako/struk/{transaksi}/pdf', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'pdf'])->name('tabungan-sembako.struk.pdf')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);
    Route::get('/angsuran/struk/{angsuran}/pdf', [AngsuranController::class, 'pdf'])->name('angsuran.struk.pdf')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);

    // Pengaturan Tabungan (admin only)
    Route::get('/pengaturan/tabungan', [PengaturanTabunganController::class, 'index'])->name('pengaturan.tabungan')->middleware('role:admin_unit');
    Route::put('/pengaturan/tabungan', [PengaturanTabunganController::class, 'update'])->name('pengaturan.tabungan.update')->middleware('role:admin_unit');
    Route::get('/tabungan/tutup-buku-masal', [PengaturanTabunganController::class, 'tutupBukuMasalIndex'])->name('tabungan.tutup-buku-masal.index')->middleware('role:admin_unit');
    Route::post('/tabungan/tutup-buku-masal', [PengaturanTabunganController::class, 'tutupBukuMasalStore'])->name('tabungan.tutup-buku-masal.store')->middleware('role:admin_unit');
    Route::post('/tabungan/mulai-buku-masal', [PengaturanTabunganController::class, 'mulaiBukuMasalStore'])->name('tabungan.mulai-buku-masal.store')->middleware('role:admin_unit');

    // Nasabah
    Route::get('/nasabah', [NasabahController::class, 'index'])->name('nasabah.index');
    Route::get('/nasabah/tambah', [NasabahController::class, 'create'])->name('nasabah.create')->middleware('role:admin_unit');
    Route::post('/nasabah', [NasabahController::class, 'store'])->name('nasabah.store')->middleware('role:admin_unit');
    Route::get('/nasabah/{nasabah}', [NasabahController::class, 'show'])->name('nasabah.show');
    Route::get('/nasabah/{nasabah}/edit', [NasabahController::class, 'edit'])->name('nasabah.edit')->middleware('role:admin_unit');
    Route::put('/nasabah/{nasabah}', [NasabahController::class, 'update'])->name('nasabah.update')->middleware('role:admin_unit');
    Route::delete('/nasabah/{nasabah}', [NasabahController::class, 'destroy'])->name('nasabah.destroy')->middleware('role:admin_unit');
    Route::get('/nasabah/{nasabah}/print', [NasabahController::class, 'print'])->name('nasabah.print');
    Route::get('/nasabah/{nasabah}/pinjaman-aktif', [NasabahController::class, 'pinjamanAktif'])->name('nasabah.pinjaman-aktif');



    // Tabungan — static routes FIRST, then dynamic {nasabah}
    Route::get('/tabungan', [TabunganController::class, 'index'])->name('tabungan.index');
    Route::get('/tabungan/{nasabah}/setor', [TabunganController::class, 'setor'])->name('tabungan.setor')->middleware('role:admin_unit');
    Route::post('/tabungan/{nasabah}/setor', [TabunganController::class, 'storeSetor'])->name('tabungan.setor.store')->middleware('role:admin_unit');
    Route::get('/tabungan/{nasabah}/tarik', [TabunganController::class, 'tarik'])->name('tabungan.tarik')->middleware('role:admin_unit');
    Route::post('/tabungan/{nasabah}/tarik', [TabunganController::class, 'storeTarik'])->name('tabungan.tarik.store')->middleware('role:admin_unit');
    Route::get('/tabungan/{nasabah}/riwayat', [TabunganController::class, 'riwayat'])->name('tabungan.riwayat');
    Route::put('/tabungan/transaksi/{transaksi}/edit', [TabunganController::class, 'updateTransaksi'])->name('tabungan.transaksi.update')->middleware('role:admin_unit');
    Route::delete('/tabungan/transaksi/{transaksi}', [TabunganController::class, 'destroyTransaksi'])->name('tabungan.transaksi.destroy')->middleware('role:admin_unit');


    // Tabungan Sembako
    Route::get('/tabungan-sembako', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'index'])->name('tabungan-sembako.index');
    Route::get('/tabungan-sembako/{nasabah}/setor', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'setor'])->name('tabungan-sembako.setor')->middleware('role:admin_unit');
    Route::post('/tabungan-sembako/{nasabah}/setor', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'storeSetor'])->name('tabungan-sembako.setor.store')->middleware('role:admin_unit');
    Route::get('/tabungan-sembako/{nasabah}/ambil', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'ambil'])->name('tabungan-sembako.ambil')->middleware('role:admin_unit');
    Route::post('/tabungan-sembako/{nasabah}/ambil', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'storeAmbil'])->name('tabungan-sembako.ambil.store')->middleware('role:admin_unit');
    Route::get('/tabungan-sembako/{nasabah}/riwayat', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'riwayat'])->name('tabungan-sembako.riwayat');
    Route::put('/tabungan-sembako/transaksi/{transaksi}/edit', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'updateTransaksi'])->name('tabungan-sembako.transaksi.update')->middleware('role:admin_unit');
    Route::delete('/tabungan-sembako/transaksi/{transaksi}', [\App\Http\Controllers\SimpanPinjam\TabunganSembakoController::class, 'destroyTransaksi'])->name('tabungan-sembako.transaksi.destroy')->middleware('role:admin_unit');

    // Pinjaman — static routes FIRST, then dynamic {pinjaman}
    Route::get('/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
    Route::get('/pinjaman/tambah', [PinjamanController::class, 'create'])->name('pinjaman.create')->middleware('role:admin_unit');
    Route::post('/pinjaman/kalkulasi', [PinjamanController::class, 'kalkulasi'])->name('pinjaman.kalkulasi');
    Route::post('/pinjaman', [PinjamanController::class, 'store'])->name('pinjaman.store')->middleware('role:admin_unit');
    Route::get('/pinjaman/{pinjaman}', [PinjamanController::class, 'show'])->name('pinjaman.show');
    Route::get('/pinjaman/{pinjaman}/edit', [PinjamanController::class, 'edit'])->name('pinjaman.edit')->middleware('role:admin_unit');
    Route::post('/pinjaman/{pinjaman}/update', [PinjamanController::class, 'update'])->name('pinjaman.update')->middleware('role:admin_unit');
    Route::delete('/pinjaman/{pinjaman}', [PinjamanController::class, 'destroy'])->name('pinjaman.destroy')->middleware('role:admin_unit');

    // Angsuran — static routes FIRST, then dynamic {angsuran}
    Route::get('/angsuran', [AngsuranController::class, 'index'])->name('angsuran.index');
    Route::get('/angsuran/bayar', [AngsuranController::class, 'create'])->name('angsuran.create')->middleware('role:admin_unit');
    Route::post('/angsuran', [AngsuranController::class, 'store'])->name('angsuran.store')->middleware('role:admin_unit');
    Route::put('/angsuran/{angsuran}/edit', [AngsuranController::class, 'update'])->name('angsuran.update')->middleware('role:admin_unit');
    Route::delete('/angsuran/{angsuran}', [AngsuranController::class, 'destroy'])->name('angsuran.destroy')->middleware('role:admin_unit');

    // Buku Tabungan
    Route::get('/buku-tabungan', [BukuTabunganController::class, 'index'])->name('buku-tabungan.index');
    Route::get('/buku-tabungan/print', [BukuTabunganController::class, 'print'])->name('buku-tabungan.print');
    Route::get('/buku-tabungan/pdf', [BukuTabunganController::class, 'pdf'])->name('buku-tabungan.pdf');
    Route::get('/buku-tabungan/excel', [BukuTabunganController::class, 'excel'])->name('buku-tabungan.excel');

    // Tunggakan
    Route::get('/tunggakan', [TunggakanPinjamanController::class, 'index'])->name('tunggakan.index');
    Route::get('/tunggakan/print', [TunggakanPinjamanController::class, 'print'])->name('tunggakan.print');
    Route::get('/tunggakan/pdf', [TunggakanPinjamanController::class, 'pdf'])->name('tunggakan.pdf');
    Route::get('/tunggakan/excel', [TunggakanPinjamanController::class, 'excel'])->name('tunggakan.excel');

    // Kwitansi
    Route::get('/kwitansi', [KwitansiController::class, 'index'])->name('kwitansi.index');
    Route::get('/kwitansi/buat', [KwitansiController::class, 'create'])->name('kwitansi.create')->middleware('role:admin_unit');
    Route::post('/kwitansi', [KwitansiController::class, 'store'])->name('kwitansi.store')->middleware('role:admin_unit');
    Route::get('/kwitansi/{kwitansi}/print', [KwitansiController::class, 'print'])->name('kwitansi.print');

    // Pendapatan Kotor
    Route::get('/pendapatan', [PendapatanController::class, 'index'])->name('pendapatan.index');
    Route::get('/pendapatan/pdf', [PendapatanController::class, 'pdf'])->name('pendapatan.pdf');
    Route::get('/pendapatan/excel', [PendapatanController::class, 'excel'])->name('pendapatan.excel');

    // Laporan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/nasabah', [LaporanController::class, 'nasabah'])->name('laporan.nasabah');
    Route::get('/laporan/tabungan', [LaporanController::class, 'tabungan'])->name('laporan.tabungan');
    Route::get('/laporan/pinjaman', [LaporanController::class, 'pinjaman'])->name('laporan.pinjaman');
    Route::get('/laporan/angsuran', [LaporanController::class, 'angsuran'])->name('laporan.angsuran');
    Route::get('/laporan/kas', [LaporanController::class, 'kas'])->name('laporan.kas');
    Route::get('/laporan/kas/selisih', [LaporanController::class, 'kasSelisih'])->name('laporan.kas.selisih');

    // Laporan — Ekspor PDF
    Route::get('/laporan/nasabah/pdf',  [LaporanController::class, 'nasabahPdf'])->name('laporan.nasabah.pdf');
    Route::get('/laporan/tabungan/pdf', [LaporanController::class, 'tabunganPdf'])->name('laporan.tabungan.pdf');
    Route::get('/laporan/pinjaman/pdf', [LaporanController::class, 'pinjamanPdf'])->name('laporan.pinjaman.pdf');
    Route::get('/laporan/angsuran/pdf', [LaporanController::class, 'angsuranPdf'])->name('laporan.angsuran.pdf');
    Route::get('/laporan/kas/pdf',      [LaporanController::class, 'kasPdf'])->name('laporan.kas.pdf');

    // Laporan — Ekspor Excel
    Route::get('/laporan/nasabah/excel',  [LaporanController::class, 'nasabahExcel'])->name('laporan.nasabah.excel');
    Route::get('/laporan/tabungan/excel', [LaporanController::class, 'tabunganExcel'])->name('laporan.tabungan.excel');
    Route::get('/laporan/pinjaman/excel', [LaporanController::class, 'pinjamanExcel'])->name('laporan.pinjaman.excel');
    Route::get('/laporan/angsuran/excel', [LaporanController::class, 'angsuranExcel'])->name('laporan.angsuran.excel');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Landing Page Settings (Admin Unit & Admin)
    Route::middleware('role:admin_unit')->group(function () {
        Route::get('/admin/landing-page', [LandingPageController::class, 'editSettings'])->name('admin.landing-page.edit');
        Route::post('/admin/landing-page', [LandingPageController::class, 'updateSettings'])->name('admin.landing-page.update');
        Route::post('/admin/landing-page/upload-image', [LandingPageController::class, 'uploadImage'])->name('admin.landing-page.upload-image');

        // Galeri Unit
        Route::get('/admin/galeri', [GaleriController::class, 'index'])->name('admin.galeri.index');
        Route::post('/admin/galeri', [GaleriController::class, 'store'])->name('admin.galeri.store');
        Route::put('/admin/galeri/{galeri}', [GaleriController::class, 'update'])->name('admin.galeri.update');
        Route::delete('/admin/galeri/{galeri}', [GaleriController::class, 'destroy'])->name('admin.galeri.destroy');
    });
});

// =====================================================
// NEW UNITS — WIFI, KETAHANAN PANGAN, PERDAGANGAN BESAR
// =====================================================
Route::get('/unit/{slug}', [App\Http\Controllers\Portal\UnitLandingController::class, 'welcome'])->name('unit.welcome');
Route::get('/unit/{slug}/login', [App\Http\Controllers\Portal\UnitLandingController::class, 'login'])->name('unit.login');
Route::post('/unit/{slug}/login', [App\Http\Controllers\Portal\UnitLandingController::class, 'loginStore']);

// =====================================================
// UNIT PERDAGANGAN BESAR (Laku Pandai, Samsat, PBB, Umum, Keuangan, Laporan)
// Didefinisikan sebelum wildcard /unit/{slug}/dashboard untuk mencegah loop redirect
// =====================================================
Route::middleware(['auth'])->prefix('unit/perdagangan-besar')->group(function () {
    // 1. Dashboard Utama
    Route::get('/dashboard', [\App\Http\Controllers\PerdaganganBesar\PbDashboardController::class, 'index'])->name('pb.dashboard');

    // 2. Laku Pandai
    Route::get('/laku-pandai', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'index'])->name('pb.laku-pandai.index');
    Route::get('/laku-pandai/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'cetakPdf'])->name('pb.laku-pandai.cetak-pdf');
    Route::post('/laku-pandai', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'store'])->name('pb.laku-pandai.store');
    Route::put('/laku-pandai/{id}', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'update'])->name('pb.laku-pandai.update');
    Route::delete('/laku-pandai/{id}', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'destroy'])->name('pb.laku-pandai.destroy');
    Route::get('/laku-pandai/{id}/struk', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'cetakStruk'])->name('pb.laku-pandai.struk');
    
    // Master Nasabah Laku Pandai
    Route::get('/laku-pandai/nasabah', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'nasabahIndex'])->name('pb.laku-pandai.nasabah.index');
    Route::post('/laku-pandai/nasabah', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'nasabahStore'])->name('pb.laku-pandai.nasabah.store');
    Route::put('/laku-pandai/nasabah/{id}', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'nasabahUpdate'])->name('pb.laku-pandai.nasabah.update');
    Route::delete('/laku-pandai/nasabah/{id}', [\App\Http\Controllers\PerdaganganBesar\PbLakuPandaiController::class, 'nasabahDestroy'])->name('pb.laku-pandai.nasabah.destroy');

    // 3. Samsat Budiman
    Route::get('/samsat', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'index'])->name('pb.samsat.index');
    Route::get('/samsat/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'cetakPdf'])->name('pb.samsat.cetak-pdf');
    Route::post('/samsat', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'store'])->name('pb.samsat.store');
    Route::put('/samsat/{id}', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'update'])->name('pb.samsat.update');
    Route::delete('/samsat/{id}', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'destroy'])->name('pb.samsat.destroy');
    Route::get('/samsat/{id}/struk', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'cetakStruk'])->name('pb.samsat.struk');

    // Database Wajib Pajak & Kendaraan Samsat
    Route::get('/samsat/wajib-pajak', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'wajibPajakIndex'])->name('pb.samsat.wajib-pajak.index');
    Route::post('/samsat/wajib-pajak', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'wajibPajakStore'])->name('pb.samsat.wajib-pajak.store');
    Route::put('/samsat/wajib-pajak/{id}', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'wajibPajakUpdate'])->name('pb.samsat.wajib-pajak.update');
    Route::delete('/samsat/wajib-pajak/{id}', [\App\Http\Controllers\PerdaganganBesar\PbSamsatController::class, 'wajibPajakDestroy'])->name('pb.samsat.wajib-pajak.destroy');

    // 4. Pajak PBB
    Route::get('/pbb', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'index'])->name('pb.pbb.index');
    Route::get('/pbb/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'cetakPdf'])->name('pb.pbb.cetak-pdf');
    Route::post('/pbb', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'store'])->name('pb.pbb.store');
    Route::put('/pbb/{id}', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'update'])->name('pb.pbb.update');
    Route::delete('/pbb/{id}', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'destroy'])->name('pb.pbb.destroy');
    Route::get('/pbb/{id}/struk', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'cetakStruk'])->name('pb.pbb.struk');

    // 4b. Master Wajib Pajak & Objek Pajak PBB
    Route::get('/pbb/wajib-pajak', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'wajibPajakIndex'])->name('pb.pbb.wajib-pajak.index');
    Route::post('/pbb/wajib-pajak', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'wajibPajakStore'])->name('pb.pbb.wajib-pajak.store');
    Route::put('/pbb/wajib-pajak/{id}', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'wajibPajakUpdate'])->name('pb.pbb.wajib-pajak.update');
    Route::delete('/pbb/wajib-pajak/{id}', [\App\Http\Controllers\PerdaganganBesar\PbPbbController::class, 'wajibPajakDestroy'])->name('pb.pbb.wajib-pajak.destroy');

    // 5. Transaksi Umum
    Route::get('/transaksi-umum', [\App\Http\Controllers\PerdaganganBesar\PbTransaksiUmumController::class, 'index'])->name('pb.transaksi-umum.index');
    Route::get('/transaksi-umum/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbTransaksiUmumController::class, 'cetakPdf'])->name('pb.transaksi-umum.cetak-pdf');
    Route::post('/transaksi-umum', [\App\Http\Controllers\PerdaganganBesar\PbTransaksiUmumController::class, 'store'])->name('pb.transaksi-umum.store');
    Route::put('/transaksi-umum/{id}', [\App\Http\Controllers\PerdaganganBesar\PbTransaksiUmumController::class, 'update'])->name('pb.transaksi-umum.update');
    Route::delete('/transaksi-umum/{id}', [\App\Http\Controllers\PerdaganganBesar\PbTransaksiUmumController::class, 'destroy'])->name('pb.transaksi-umum.destroy');
    Route::get('/transaksi-umum/{id}/struk', [\App\Http\Controllers\PerdaganganBesar\PbTransaksiUmumController::class, 'cetakStruk'])->name('pb.transaksi-umum.struk');

    // 6. Keuangan & Kas
    Route::get('/kas', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'kasIndex'])->name('pb.kas.index');
    Route::get('/kas/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'kasCetakPdf'])->name('pb.kas.cetak-pdf');
    Route::post('/kas', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'kasStore'])->name('pb.kas.store');
    Route::delete('/kas/{id}', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'kasDestroy'])->name('pb.kas.destroy');

    Route::get('/biaya-operasional', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'biayaIndex'])->name('pb.biaya.index');
    Route::get('/biaya-operasional/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'biayaCetakPdf'])->name('pb.biaya.cetak-pdf');
    Route::post('/biaya-operasional', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'biayaStore'])->name('pb.biaya.store');
    Route::delete('/biaya-operasional/{id}', [\App\Http\Controllers\PerdaganganBesar\PbKeuanganController::class, 'biayaDestroy'])->name('pb.biaya.destroy');

    // 7. Laporan & Rekapitulasi
    Route::get('/laporan', [\App\Http\Controllers\PerdaganganBesar\PbLaporanController::class, 'index'])->name('pb.laporan.index');
    Route::get('/laporan/cetak-pdf', [\App\Http\Controllers\PerdaganganBesar\PbLaporanController::class, 'cetakPdf'])->name('pb.laporan.cetak-pdf');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/unit/{slug}/dashboard', [App\Http\Controllers\Portal\UnitLandingController::class, 'dashboard'])->name('unit.dashboard');
    
    // Unit Settings
    Route::get('/unit/{slug}/settings', [App\Http\Controllers\Portal\UnitLandingController::class, 'editSettings'])->name('unit.settings.edit');
    Route::post('/unit/{slug}/settings', [App\Http\Controllers\Portal\UnitLandingController::class, 'updateSettings'])->name('unit.settings.update');
    Route::post('/unit/{slug}/settings/upload-image', [App\Http\Controllers\Portal\UnitLandingController::class, 'uploadImage'])->name('unit.settings.upload-image');
    
    // Unit Galeri
    Route::post('/unit/{slug}/galeri', [App\Http\Controllers\Portal\UnitLandingController::class, 'galeriStore'])->name('unit.galeri.store');
    Route::delete('/unit/{slug}/galeri/{id}', [App\Http\Controllers\Portal\UnitLandingController::class, 'galeriDestroy'])->name('unit.galeri.destroy');
});

// =====================================================
// WIFI UNIT — PELANGGAN MANAGEMENT
// =====================================================
Route::middleware(['auth'])->prefix('unit/wifi')->group(function () {
    Route::get('/pelanggan', [WifiPelangganController::class, 'index'])->name('wifi.pelanggan.index');
    Route::get('/pelanggan/cetak-pdf', [WifiPelangganController::class, 'cetakPdf'])->name('wifi.pelanggan.cetak-pdf');
    Route::post('/pelanggan', [WifiPelangganController::class, 'store'])->name('wifi.pelanggan.store');
    Route::put('/pelanggan/{pelanggan}', [WifiPelangganController::class, 'update'])->name('wifi.pelanggan.update');
    Route::delete('/pelanggan/{pelanggan}', [WifiPelangganController::class, 'destroy'])->name('wifi.pelanggan.destroy');
    Route::get('/pelanggan/export', [WifiPelangganController::class, 'export'])->name('wifi.pelanggan.export');
    Route::post('/pelanggan/import', [WifiPelangganController::class, 'import'])->name('wifi.pelanggan.import');
    Route::get('/peta', [WifiPelangganController::class, 'peta'])->name('wifi.peta');

    // Pembayaran & Tagihan
    Route::get('/pembayaran', [\App\Http\Controllers\Wifi\WifiPembayaranController::class, 'index'])->name('wifi.pembayaran.index');
    Route::post('/pembayaran', [\App\Http\Controllers\Wifi\WifiPembayaranController::class, 'store'])->name('wifi.pembayaran.store');
    Route::post('/pembayaran/masal', [\App\Http\Controllers\Wifi\WifiPembayaranController::class, 'bayarMasal'])->name('wifi.pembayaran.masal');
    Route::get('/pembayaran/history/{pelanggan}', [\App\Http\Controllers\Wifi\WifiPembayaranController::class, 'history'])->name('wifi.pembayaran.history');
    Route::delete('/pembayaran/{pembayaran}', [\App\Http\Controllers\Wifi\WifiPembayaranController::class, 'destroy'])->name('wifi.pembayaran.destroy');
    Route::get('/pembayaran/struk/{pembayaran}', [\App\Http\Controllers\Wifi\WifiPembayaranController::class, 'struk'])->name('wifi.pembayaran.struk')->withoutMiddleware(['auth', 'role:admin_unit,manager,manager_pusat']);

    // Master Provider & Skema Bagi Hasil
    Route::get('/provider', [\App\Http\Controllers\Wifi\WifiProviderController::class, 'index'])->name('wifi.provider.index');
    Route::post('/provider', [\App\Http\Controllers\Wifi\WifiProviderController::class, 'store'])->name('wifi.provider.store');
    Route::put('/provider/{provider}', [\App\Http\Controllers\Wifi\WifiProviderController::class, 'update'])->name('wifi.provider.update');
    Route::delete('/provider/{provider}', [\App\Http\Controllers\Wifi\WifiProviderController::class, 'destroy'])->name('wifi.provider.destroy');

    // Laporan WiFi Per Provider
    Route::get('/laporan', [\App\Http\Controllers\Wifi\WifiLaporanController::class, 'index'])->name('wifi.laporan.index');
    Route::get('/laporan/cetak-pdf', [\App\Http\Controllers\Wifi\WifiLaporanController::class, 'cetakPdf'])->name('wifi.laporan.cetak-pdf');
    Route::get('/laporan/export', [\App\Http\Controllers\Wifi\WifiLaporanController::class, 'export'])->name('wifi.laporan.export');

    // Pendapatan Kotor WiFi
    Route::get('/pendapatan', [\App\Http\Controllers\Wifi\WifiPendapatanController::class, 'index'])->name('wifi.pendapatan.index');
    Route::get('/pendapatan/pdf', [\App\Http\Controllers\Wifi\WifiPendapatanController::class, 'pdf'])->name('wifi.pendapatan.pdf');
    Route::get('/pendapatan/excel', [\App\Http\Controllers\Wifi\WifiPendapatanController::class, 'excel'])->name('wifi.pendapatan.excel');
});

// =====================================================
// KETAHANAN PANGAN UNIT (HEWANI & NABATI)
// =====================================================
Route::middleware(['auth'])->prefix('unit/ketahanan-pangan/admin')->group(function () {
    // 1. Dashboard Utama / Hewani
    Route::get('/dashboard', [\App\Http\Controllers\KetahananPangan\KpHewaniDashboardController::class, 'index'])->name('kp.hewani.dashboard');
    Route::get('/dashboard/pdf', [\App\Http\Controllers\KetahananPangan\KpHewaniDashboardController::class, 'exportPdf'])->name('kp.hewani.dashboard.pdf');
    Route::post('/dashboard/populasi', [\App\Http\Controllers\KetahananPangan\KpHewaniDashboardController::class, 'updatePopulasi'])->name('kp.hewani.populasi.update');
    Route::post('/dashboard/saldo-kas', [\App\Http\Controllers\KetahananPangan\KpHewaniDashboardController::class, 'updateSaldoKas'])->name('kp.hewani.saldo.update');
    Route::post('/dashboard/saldo-kas/reset', [\App\Http\Controllers\KetahananPangan\KpHewaniDashboardController::class, 'resetSaldoKas'])->name('kp.hewani.saldo.reset');

    // 2. Data Pelanggan
    Route::get('/pelanggan', [\App\Http\Controllers\KetahananPangan\KpCustomerController::class, 'index'])->name('kp.customers.index');
    Route::post('/pelanggan', [\App\Http\Controllers\KetahananPangan\KpCustomerController::class, 'store'])->name('kp.customers.store');
    Route::put('/pelanggan/{id}', [\App\Http\Controllers\KetahananPangan\KpCustomerController::class, 'update'])->name('kp.customers.update');
    Route::delete('/pelanggan/{id}', [\App\Http\Controllers\KetahananPangan\KpCustomerController::class, 'destroy'])->name('kp.customers.destroy');

    // 3. Logistik Pakan (Pemakaian & Pembelian)
    Route::get('/pakan', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'index'])->name('kp.feed.index');
    Route::get('/pakan/pdf', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'exportPdf'])->name('kp.feed.pdf');
    Route::post('/pakan/pembelian', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'storePurchase'])->name('kp.feed.purchase.store');
    Route::put('/pakan/pembelian/{id}', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'updatePurchase'])->name('kp.feed.purchase.update');
    Route::delete('/pakan/pembelian/{id}', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'destroyPurchase'])->name('kp.feed.purchase.destroy');
    Route::post('/pakan/pemakaian', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'storeUsage'])->name('kp.feed.usage.store');
    Route::put('/pakan/pemakaian/{id}', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'updateUsage'])->name('kp.feed.usage.update');
    Route::delete('/pakan/pemakaian/{id}', [\App\Http\Controllers\KetahananPangan\KpFeedController::class, 'destroyUsage'])->name('kp.feed.usage.destroy');

    // 4. Produksi Telur Harian
    Route::get('/produksi-telur', [\App\Http\Controllers\KetahananPangan\KpProductionController::class, 'index'])->name('kp.production.index');
    Route::post('/produksi-telur', [\App\Http\Controllers\KetahananPangan\KpProductionController::class, 'store'])->name('kp.production.store');
    Route::put('/produksi-telur/{id}', [\App\Http\Controllers\KetahananPangan\KpProductionController::class, 'update'])->name('kp.production.update');
    Route::delete('/produksi-telur/{id}', [\App\Http\Controllers\KetahananPangan\KpProductionController::class, 'destroy'])->name('kp.production.destroy');

    // 4b. Pembelian Rekanan (Telur dari Luar - Tanpa Masuk Stok)
    Route::get('/pembelian-rekanan', [\App\Http\Controllers\KetahananPangan\KpPartnerPurchaseController::class, 'index'])->name('kp.partner.index');
    Route::post('/pembelian-rekanan', [\App\Http\Controllers\KetahananPangan\KpPartnerPurchaseController::class, 'store'])->name('kp.partner.store');
    Route::put('/pembelian-rekanan/{id}', [\App\Http\Controllers\KetahananPangan\KpPartnerPurchaseController::class, 'update'])->name('kp.partner.update');
    Route::delete('/pembelian-rekanan/{id}', [\App\Http\Controllers\KetahananPangan\KpPartnerPurchaseController::class, 'destroy'])->name('kp.partner.destroy');

    // 5. Penjualan Telur & Cetak Struk
    Route::get('/penjualan-telur', [\App\Http\Controllers\KetahananPangan\KpSaleController::class, 'index'])->name('kp.sale.index');
    Route::post('/penjualan-telur', [\App\Http\Controllers\KetahananPangan\KpSaleController::class, 'store'])->name('kp.sale.store');
    Route::put('/penjualan-telur/{id}', [\App\Http\Controllers\KetahananPangan\KpSaleController::class, 'update'])->name('kp.sale.update');
    Route::get('/penjualan-telur/struk/{id}', [\App\Http\Controllers\KetahananPangan\KpSaleController::class, 'struk'])->name('kp.sale.struk')->withoutMiddleware(['auth']);
    Route::delete('/penjualan-telur/{id}', [\App\Http\Controllers\KetahananPangan\KpSaleController::class, 'destroy'])->name('kp.sale.destroy');

    // 6. Keuangan Hewani (Pendapatan & Pengeluaran)
    Route::get('/pengeluaran', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'pengeluaran'])->name('kp.finance.pengeluaran');
    Route::post('/pengeluaran', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'storePengeluaran'])->name('kp.finance.pengeluaran.store');
    Route::put('/pengeluaran/{id}', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'updatePengeluaran'])->name('kp.finance.pengeluaran.update');
    Route::delete('/pengeluaran/{id}', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'destroyPengeluaran'])->name('kp.finance.pengeluaran.destroy');

    Route::get('/pendapatan', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'pendapatan'])->name('kp.finance.pendapatan');
    Route::post('/pendapatan/lain', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'storePendapatanLain'])->name('kp.finance.pendapatan.store');
    Route::put('/pendapatan/lain/{id}', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'updatePendapatanLain'])->name('kp.finance.pendapatan.update');
    Route::delete('/pendapatan/lain/{id}', [\App\Http\Controllers\KetahananPangan\KpFinanceController::class, 'destroyPendapatanLain'])->name('kp.finance.pendapatan.destroy');

    // 7. Laporan-laporan Hewani
    Route::get('/laporan/produksi', [\App\Http\Controllers\KetahananPangan\KpReportController::class, 'produksi'])->name('kp.report.produksi');
    Route::get('/laporan/produksi/pdf', [\App\Http\Controllers\KetahananPangan\KpReportController::class, 'exportProduksiPdf'])->name('kp.report.produksi.pdf');
    Route::get('/laporan/penjualan', [\App\Http\Controllers\KetahananPangan\KpReportController::class, 'penjualan'])->name('kp.report.penjualan');
    Route::get('/laporan/arus-kas', [\App\Http\Controllers\KetahananPangan\KpReportController::class, 'arusKas'])->name('kp.report.arus-kas');
    Route::get('/laporan/laba-rugi', [\App\Http\Controllers\KetahananPangan\KpReportController::class, 'labaRugi'])->name('kp.report.laba-rugi');

    // 8. Unit Nabati
    Route::get('/nabati/dashboard', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'dashboard'])->name('kp.nabati.dashboard');
    Route::get('/nabati/komoditas', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'komoditas'])->name('kp.nabati.komoditas');
    Route::post('/nabati/komoditas', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'storeKomoditas'])->name('kp.nabati.komoditas.store');
    Route::get('/nabati/produksi', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'produksi'])->name('kp.nabati.produksi');
    Route::post('/nabati/produksi', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'storeProduksi'])->name('kp.nabati.produksi.store');
    Route::get('/nabati/penjualan', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'penjualan'])->name('kp.nabati.penjualan');
    Route::post('/nabati/penjualan', [\App\Http\Controllers\KetahananPangan\KpNabatiController::class, 'storePenjualan'])->name('kp.nabati.penjualan.store');
});

require __DIR__.'/auth.php';
