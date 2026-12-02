# LAPORAN AUDIT MENYELURUH & ANALISIS ROADMAP PENGEMBANGAN APLIKASI BUMDes

**Tanggal Audit:** 1 Desember 2026  
**Basis Evaluasi:** Kode sumber repository `simpan-pinjam` (commit `cd09f88a` pada branch `main`), seluruh migrasi di `database/migrations/`, dan dokumen acuan [MAHRUR INSTRUMEN MONITORING ADMINISTRASI BUMDes.docx](../MAHRUR%20INSTRUMEN%20MONITORING%20ADMINISTRASI%20BUMDes.docx).  
**Status Verifikasi Runtime Database:** *Belum terverifikasi* pada sesi audit ini karena layanan MySQL lokal (`127.0.0.1:3306`) sedang tidak aktif saat pengecekan `php artisan migrate:status` terakhir. Seluruh temuan skema tabel didasarkan pada file migrasi aktual dan model Eloquent.

---

## 1. Executive Summary

Aplikasi saat ini telah berkembang dari aplikasi tunggal *Unit Simpan Pinjam* menjadi sistem informasi multi-unit usaha untuk **BUMDesa Dammar Wulan (Desa Ciwuni)** yang mencakup Portal Website Publik, CMS Portal, 4 modul operasional unit usaha (**Simpan Pinjam**, **WiFi**, **Ketahanan Pangan — Hewani & Nabati**, dan **Perdagangan Besar**), serta embrio **Dashboard Eksekutif**.

Namun, hasil audit membuktikan bahwa aplikasi **belum siap** menjalankan peran sebagai **Dashboard Eksekutif BUMDes & Sistem Monitoring Administrasi** (baik untuk satu BUMDes maupun banyak BUMDes dalam skala kecamatan/kabupaten) karena kesenjangan fundamental berikut:

1. **Dashboard Eksekutif masih bersifat parsial (khusus Simpan Pinjam):** `ExecDashboardController` hanya mengagregasi data dari tabel Simpan Pinjam (`Nasabah`, `Tabungan`, `Pinjaman`, `Angsuran`, `TransaksiTabungan`), sementara unit WiFi, Ketahanan Pangan, dan Perdagangan Besar dikembalikan dengan `data => null` dan dilabeli UI sebagai *"Data tidak tersedia (unit eksternal)"*.
2. **Belum ada Modul Instrumen Monitoring Administrasi BUMDes:** Tidak ada satu pun tabel maupun halaman untuk legalitas, administrasi umum (surat masuk/keluar, buku tamu, notulen), administrasi SDM (SK/kontrak, absensi, jobdesk), upload arsip dokumen terverifikasi, maupun penilaian skor 1–5 dan temuan/rekomendasi sesuai dokumen acuan Kecamatan Sampang.
3. **Celah Keamanan & Bug Otorisasi Kritis (P0):**
   - `RoleMiddleware` meloloskan `manager_pusat` secara otomatis pada semua rute yang diproteksi `role:admin` atau `role:admin_unit`.
   - Grup rute `unit/perdagangan-besar/*` hanya memakai middleware `auth` tanpa pengecekan `role` atau `unit_id` di level rute maupun controller.
   - Rute registrasi publik `/register` aktif di `routes/auth.php` dengan hardcoded `'role' => 'admin'` serta referensi kolom `username` yang sudah direname menjadi `email`.
   - Verifikasi PIN manajemen user di `AdminUserController` di-hardcode `'123456'`.
   - `PengaturanTabunganController` memfilter `nasabah.unit_id` pada fitur Tutup Buku Massal padahal tabel `nasabah` tidak memiliki kolom `unit_id`.
4. **Arsitektur Data masih Single-BUMDes & Pembukuan Terfragmentasi:** Identitas BUMDes disimpan sebagai key-value di `website_settings` (`PortalSeeder.php`), tidak ada tabel `bumdes` maupun hierarki wilayah (`desa`, `kecamatan`, `kabupaten`), dan setiap unit memiliki model pencatatan keuangan sendiri tanpa Bagan Akun (CoA), Jurnal Umum, maupun Neraca terstandar.

---

## 2. Gambaran Arsitektur Aplikasi Saat Ini

### 2.1 Stack Teknologi & Dependensi

| Lapisan | Teknologi / Library | Versi (Terverifikasi) | Bukti File |
|---|---|---|---|
| Bahasa & Runtime | PHP | `^8.4` | [composer.json](../composer.json) |
| Backend Framework | Laravel Framework | `^13.8` | [composer.json](../composer.json) |
| Bridge SPA | Inertia.js Laravel & Vue3 | `^2.0` / `^2.0.0` | [composer.json](../composer.json), [package.json](../package.json) |
| Frontend Framework | Vue 3 (`<script setup>`) | `^3.4.0` | [package.json](../package.json) |
| Styling & Ikon | Tailwind CSS + Material Symbols Outlined | `^4.0.0` | [package.json](../package.json), [app.css](../resources/css/app.css) |
| Routing JS | Tightenco Ziggy | `^2.0` | [composer.json](../composer.json) |
| Build Tool | Vite + `@vitejs/plugin-vue` | `^8.0.0` / `^6.0.0` | [package.json](../package.json) |
| Ekspor PDF & Excel | `barryvdh/laravel-dompdf`, `maatwebsite/excel` | `^3.1` / `^3.1` | [composer.json](../composer.json) |
| Visualisasi & Peta | `chart.js`, `leaflet` | `^4.5.1` / `^1.9.4` | [package.json](../package.json) |
| Auth Scaffolding | Laravel Breeze + Sanctum (terpasang, belum dipakai API) | `^2.4` / `^4.0` | [composer.json](../composer.json) |

### 2.2 Pola Arsitektur & Struktur Folder

Aplikasi menggunakan pola **Modular Monolith** berbasis Laravel MVC + Inertia SSR/SPA hybrid, diorganisasikan berdasarkan subdomain unit usaha:
- **Controllers:** [app/Http/Controllers/](../app/Http/Controllers) terpecah ke subfolder `Portal/`, `SimpanPinjam/`, `Wifi/`, `KetahananPangan/`, `PerdaganganBesar/`, dan `Auth/`.
- **Service Layer (Parsial):** Folder [app/Services/](../app/Services) hanya digunakan oleh modul Simpan Pinjam (`AngsuranService`, `KwitansiService`, `NasabahService`, `NomorService`, `PinjamanService`, `PinjamanStatusService`, `TabunganService`). Modul WiFi, Ketahanan Pangan, dan Perdagangan Besar menempatkan seluruh logika bisnis langsung di Controller dan static method Model (`KpCashFlow::syncAndRecalculate`, `PbTransaksiLakuPandai::syncAndRecalculate`).
- **Models:** Model inti dan WiFi berada langsung di root `app/Models/`, sedangkan Ketahanan Pangan dan Perdagangan Besar berada di subfolder masing-masing (`app/Models/KetahananPangan/`, `app/Models/PerdaganganBesar/`).
- **Middleware & Audit Trail:** Didaftarkan di [bootstrap/app.php](../bootstrap/app.php) meliputi `HandleInertiaRequests` dan `AuditLogMiddleware`.
- **Integrasi API:** Tabel `units` menyediakan kolom `tipe` (`internal`/`external`), `api_url`, dan `api_key`, tetapi **tidak ada `routes/api.php`**, tidak ada endpoint Sanctum aktif, dan tidak ada HTTP client yang menarik data dari `api_url` di controller mana pun.
- **Penyimpanan Dokumen & File (Inkonsisten):**
  1. CMS Portal (`PostController`, `UnitController`, `CmsController@updateProfil`) dan Galeri (`GaleriController`, `UnitLandingController@galeriStore`) menyimpan file di `Storage::disk('public')` (`/storage/...`), sementara `CmsController@uploadImage` menyimpan ke `public/uploads/portal/`.
  2. Foto nasabah, jaminan, pinjaman, bukti tabungan sembako, dan foto rumah WiFi (`PinjamanController`, `TabunganService`, `WifiPelangganController`, `UnitLandingController@uploadImage`) disimpan langsung ke `public/uploads/*` yang **terbuka langsung secara publik tanpa autentikasi**.
- **Environment & Deployment:** [config/database.php](../config/database.php) mendefinisikan koneksi default `mysql` (`simpan-pinjam`) serta koneksi legacy `ketahanan_pangan` (tidak lagi dipakai model KP sejak commit `148372e0`). Deployment diarahkan ke shared hosting cPanel melalui [.cpanel.yml](../.cpanel.yml), dan [routes/console.php](../routes/console.php) menjadwalkan `db:backup` harian pukul `02:00` via `mysqldump` ke `storage/app/backups`.

---

## 3. Daftar Fitur yang Sudah Tersedia

| Modul | Nama Fitur | Fungsi & Tujuan | Halaman / Menu | Komponen / View | Backend & Route | Tabel DB | Status Aktual |
|---|---|---|---|---|---|---|---|
| **Portal Publik** | Landing Page BUMDes, Berita, Detail Berita | Profil publik BUMDes, daftar 4 unit utama, berita, struktur organisasi | `/`, `/berita`, `/berita/{slug}` | `Portal/Welcome.vue`, `BeritaIndex.vue`, `BeritaDetail.vue` | `PortalController` (`portal.home`, `portal.berita.*`) | `website_settings`, `units`, `posts`, `nasabah`, `transaksi_tabungan` | **Berfungsi penuh** dengan data DB aktual |
| **Portal CMS** | Dashboard CMS, Profil BUMDes, Banner, Berita, Kelola Unit, Kelola User + PIN | Manajemen konten portal dan akun pengguna | `/portal/cms/*` | `Portal/Cms/*.vue` (12 halaman) | `CmsController`, `PostController`, `UnitController`, `AdminUserController` | `website_settings`, `posts`, `units`, `users` | **Berfungsi**, namun PIN user hardcoded `123456` dan `manager_pusat` tembus ke CMS via `RoleMiddleware` |
| **Portal Eksekutif** | Dashboard Eksekutif BUMDes | Ringkasan lintas unit di portal | `/portal/dashboard` | `Portal/ExecDashboard.vue` | `ExecDashboardController@index` (`portal.exec.dashboard`) | `units`, `nasabah`, `tabungan`, `pinjaman`, `angsuran`, `transaksi_tabungan` | **Berfungsi parsial**: hanya membaca Simpan Pinjam; 3 unit lainnya tampil `Data tidak tersedia (unit eksternal)` |
| **Simpan Pinjam** | Dashboard, Nasabah, Tabungan Reguler, Tabungan Sembako, Pinjaman, Angsuran, Buku Tabungan, Tunggakan, Kwitansi | Operasional koperasi/simpan pinjam lengkap + cetak struk 80mm, PDF, Excel, WA | `/unit/simpan-pinjam/*` | `SimpanPinjam/**/*.vue` (25 halaman) | `DashboardController`, `NasabahController`, `TabunganController`, `TabunganSembakoController`, `PinjamanController`, `AngsuranController`, `BukuTabunganController`, `TunggakanPinjamanController`, `KwitansiController` | `nasabah`, `tabungan`, `transaksi_tabungan`, `pinjaman`, `angsuran`, `kwitansi` | **Berfungsi penuh** (kecuali bug filter `unit_id` pada `TutupBukuMasal` untuk `admin_unit`) |
| **Simpan Pinjam** | Pendapatan Kotor & Distribusi Laba | Hitung bunga pinjaman, admin tabungan, dan distribusi biaya gaji/ops/asuransi | `/unit/simpan-pinjam/pendapatan` | `SimpanPinjam/Pendapatan/Index.vue` | `PendapatanController` | `transaksi_tabungan`, `angsuran`, `pinjaman` | **Berfungsi parsial**: biaya gaji (`560000`), operasional (`240000`), asuransi (`40000`) default hardcoded dari request, belum tersimpan di tabel beban; `pendapatanKotor` hanya menjumlah `bungaPinjaman` |
| **Simpan Pinjam** | Laporan (Nasabah, Tabungan, Pinjaman, Angsuran, Kas, Selisih Kas) & Pengaturan/Galeri | Laporan periodik + ekspor PDF/Excel + CMS Landing Unit SP | `/unit/simpan-pinjam/laporan*`, `/pengaturan/tabungan`, `/admin/*` | `SimpanPinjam/Laporan/*.vue`, `Admin/*.vue`, `Pengaturan/Tabungan.vue` | `LaporanController`, `PengaturanTabunganController`, `LandingPageController`, `GaleriController` | `nasabah`, `tabungan`, `transaksi_tabungan`, `pinjaman`, `angsuran`, `website_settings`, `landing_page_settings`, `galeri_unit` | **Berfungsi**, kecuali `TutupBukuMasal` gagal untuk user yang memiliki `unit_id` karena query `nasabah.unit_id` tidak ada di schema |
| **Unit WiFi** | Dashboard, Pelanggan (Impor/Ekspor Excel & PDF), Peta Leaflet, Kasir Pembayaran & Bayar Masal, Master Provider, Pendapatan Kotor, Laporan per Provider, Landing & Galeri | Pengelolaan iuran RT/RW/internet desa per gelombang (`1_15` / `16_30`) + isolir otomatis | `/unit/wifi/*` & `/unit/wifi/settings` | `Wifi/*.vue` (9 halaman) | `UnitLandingController`, `WifiPelangganController`, `WifiPembayaranController`, `WifiProviderController`, `WifiPendapatanController`, `WifiLaporanController` | `pelanggan_wifi`, `pembayaran_wifi`, `provider_wifi`, `landing_page_settings`, `galeri_unit` | **Berfungsi penuh**, kecuali user `manager_pusat` terblokir `authorizeUnit()` |
| **Ketahanan Pangan (Legacy UI)** | Dashboard Inventori Gudang Pangan | Tampilan stok beras, urea, phonska, bibit, dana yarnen | Tidak terhubung ke route aktif (file view lama) | `ketahanan pangan/Dashboard.vue` | Tidak dipanggil (di `UnitLandingController`, slug `ketahanan-pangan` langsung redirect ke `kp.hewani.dashboard`) | Tidak ada (pakai `ref([...])` hardcoded di Vue) | **Hanya tampilan / Dummy (Orphaned)** |
| **Ketahanan Pangan (Hewani)** | Dashboard Hewani, Pelanggan (Agen/Eceran), Logistik Pakan, Produksi Telur, Pembelian Rekanan, Penjualan Telur + Struk, Pengeluaran, Pendapatan Lain, 4 Laporan (Produksi, Penjualan, Arus Kas, Laba Rugi) | Operasional peternakan ayam petelur & perdagangan telur + modal awal kas | `/unit/ketahanan-pangan/admin/*` | `ketahanan pangan/Hewani/*.vue` (11 halaman) | `KpHewaniDashboardController`, `KpCustomerController`, `KpFeedController`, `KpProductionController`, `KpPartnerPurchaseController`, `KpSaleController`, `KpFinanceController`, `KpReportController` | `kp_customers`, `kp_products`, `kp_feed_stocks`, `kp_feed_purchases`, `kp_feed_usages`, `kp_egg_productions`, `kp_partner_purchases`, `kp_egg_sales`, `kp_expenses`, `kp_other_incomes`, `kp_cash_flows`, `landing_page_settings` | **Berfungsi penuh** dan terintegrasi DB aktual |
| **Ketahanan Pangan (Nabati)** | Dashboard Nabati, Master Komoditas, Produksi Panen, Penjualan Nabati | Pengelolaan hasil tani & penjualan komoditas nabati | `/unit/ketahanan-pangan/admin/nabati/*` | `ketahanan pangan/Nabati/*.vue` (4 halaman) | `KpNabatiController` | `kp_plant_commodities`, `kp_plant_productions`, `kp_plant_sales`, `kp_expenses`, `kp_cash_flows` | **Berfungsi dasar (MVP)**: hanya Create & Read (`storeKomoditas`, `storeProduksi`, `storePenjualan`); belum ada Edit, Hapus, Pencatatan Biaya Nabati khusus, maupun Laporan Nabati |
| **Perdagangan Besar** | Dashboard, Data Nasabah/Warga Terpadu, Laku Pandai, Samsat Budiman, Pajak PBB, Transaksi Umum/PPOB, Buku Kas, Biaya Operasional, Laporan & Rekapitulasi + Cetak PDF & Struk Thermal/WA | Layanan agen perbankan, pajak daerah, PPOB, dan keuangan kas unit | `/unit/perdagangan-besar/*` | `Perdagangan Besar/**/*.vue` (12 halaman) | `PbDashboardController`, `PbLakuPandaiController`, `PbSamsatController`, `PbPbbController`, `PbTransaksiUmumController`, `PbKeuanganController`, `PbLaporanController` | `pb_nasabah_laku_pandai`, `pb_transaksi_laku_pandai`, `pb_wajib_pajak_samsat`, `pb_transaksi_samsat`, `pb_wajib_pajak_pbb`, `pb_transaksi_pbb`, `pb_transaksi_umum`, `pb_kas`, `pb_biaya_operasional` | **Berfungsi secara fitur**, tetapi **tanpa proteksi otorisasi** unit/role di route & controller |

---

## 4. Evaluasi Frontend dan Backend

### 4.1 Temuan Kritis Backend (Prioritas P0–P1)

1. **[P0 — Keamanan] Privilege Escalation pada `RoleMiddleware`:**  
   Di [RoleMiddleware.php#L19-L22](../app/Http/Middleware/RoleMiddleware.php#L19-L22), kondisi `if ($user->role === 'admin' || $user->role === 'manager_pusat')` menyebabkan `manager_pusat` (yang menurut komentar model [User.php#L17](../app/Models/User.php#L17) bersifat *Readonly*) dapat menembus rute `role:admin` di `/portal/cms/*` serta rute mutasi `role:admin_unit` di Simpan Pinjam.
2. **[P0 — Keamanan] Tidak Ada Otorisasi Role/Unit di Modul Perdagangan Besar:**  
   Pada [routes/web.php#L246](../routes/web.php#L246), prefix `unit/perdagangan-besar` hanya memakai `middleware(['auth'])`, dan seluruh controller (`PbDashboardController`, `PbLakuPandaiController`, `PbSamsatController`, `PbPbbController`, `PbTransaksiUmumController`, `PbKeuanganController`, `PbLaporanController`) tidak memanggil pengecekan `role` ataupun `unit_id`. Akibatnya, admin unit lain dapat membuka, mengubah, atau menghapus transaksi Perdagangan Besar melalui URL langsung.
3. **[P0 — Keamanan] Rute `/register` Publik Berbahaya & Broken:**  
   [routes/auth.php#L9-L12](../routes/auth.php#L9-L12) membiarkan registrasi terbuka, dan [RegisteredUserController.php#L40-L45](../app/Http/Controllers/Auth/RegisteredUserController.php#L40-L45) mengisi `'role' => 'admin'` serta menggunakan kolom `'username'` yang sudah diubah namanya menjadi `'email'` di migrasi `2026_06_04_135238`.
4. **[P0 — Keamanan] PIN Hardcoded & Shared User Field Tidak Sinkron:**  
   - [AdminUserController.php#L26](../app/Http/Controllers/AdminUserController.php#L26) memeriksa `$request->pin === '123456'`.  
   - [HandleInertiaRequests.php#L38](../app/Http/Middleware/HandleInertiaRequests.php#L38) masih membaca `$request->user()->username` (bernilai `null`), sehingga komponen frontend tidak menerima `email` maupun `unit_id` dari global Inertia props.
5. **[P0 — Bug Fungsional] Query Kolom Fiktif `nasabah.unit_id`:**  
   [PengaturanTabunganController.php#L60-L64](../app/Http/Controllers/SimpanPinjam/PengaturanTabunganController.php#L60-L64) (dan baris 88–90, 134, 192) melakukan filter `where('unit_id', $unitId)` pada model `Nasabah`, padahal tabel `nasabah` tidak memiliki kolom `unit_id`. Ini berisiko menyebabkan `SQLSTATE[42S22] Column not found` bagi akun `admin_unit` yang memiliki `unit_id`.
6. **[P1 — Arsitektur & Performa] Duplikasi `authorizeUnit()` & Rekalkulasi Berulang pada `GET`:**  
   - Method `authorizeUnit()` di-copy-paste di 13+ controller (`Kp*` dan `Wifi*`), dengan kebijakan berbeda (`Kp*` mengizinkan `manager_pusat` melakukan *write* POST/PUT/DELETE, sedangkan `Wifi*` memblokir `manager_pusat` bahkan untuk *read*).
   - `KpCashFlow::syncAndRecalculate()` dipanggil pada request `GET` (`KpHewaniDashboardController@index`, `KpReportController@arusKas`), dan melakukan loop N+1 query pengecekan eksistensi sumber transaksi serta `update()` saldo berjalan di setiap reload halaman. Pola serupa ada pada `PbTransaksiLakuPandai::syncAndRecalculate()` di `PbLakuPandaiController@index`.
7. **[P1 — Kualitas Kode & Testing] Minimnya Automated Test:**  
   Folder `tests/Feature/` hanya berisi test bawaan Laravel Breeze (`AuthenticationTest`, `RegistrationTest`, `ProfileTest`, dll.) — belum ada satu pun unit/feature test untuk transaksi Simpan Pinjam, WiFi, Ketahanan Pangan, Perdagangan Besar, maupun isolasi role.

### 4.2 Temuan Frontend

1. **Fragmentasi Arsitektur Layout:**  
   - Portal memakai `PortalLayout.vue`, Simpan Pinjam `AuthenticatedLayout.vue`, Ketahanan Pangan `KetahananPanganLayout.vue`, Perdagangan Besar `PerdaganganBesarLayout.vue`.  
   - **Unit WiFi tidak memiliki Layout Wrapper**, sehingga seluruh kode sidebar + topbar HTML diduplikasi di tiap halaman (`Dashboard.vue`, `Pelanggan.vue`, `Pembayaran.vue`, `Peta.vue`, `Provider.vue`, `Laporan.vue`, `Pendapatan.vue`).  
2. **Orphaned & Hardcoded Code:** `resources/js/Pages/ketahanan pangan/Dashboard.vue` masih menyimpan data dummy hardcoded dan belum dibersihkan.
3. **Hardcoded Login Credentials:** Pada [Perdagangan Besar/Login.vue#L12-L32](../resources/js/Pages/Perdagangan%20Besar/Login.vue#L12-L32), form secara otomatis mengisi email `admin@bumdes.com` dan `manager@bumdes.com`, dan tombol toggle role tidak diproses oleh `UnitLandingController@loginStore`.

---

## 5. Evaluasi Database

### 5.1 Inventaris Tabel yang Sudah Tersedia (Hasil Pemeriksaan Migrasi)

- **Inti & Portal (9 tabel):** `users` (punya `unit_id`), `units`, `posts`, `website_settings`, `landing_page_settings`, `galeri_unit`, plus tabel bawaan `cache`/`jobs`/`sessions`.
- **Simpan Pinjam (6 tabel):** `nasabah`, `tabungan`, `transaksi_tabungan`, `pinjaman`, `angsuran`, `kwitansi`.
- **Unit WiFi (3 tabel):** `provider_wifi`, `pelanggan_wifi`, `pembayaran_wifi`.
- **Ketahanan Pangan (14 tabel):** `kp_customers`, `kp_products`, `kp_feed_stocks`, `kp_feed_purchases`, `kp_feed_usages`, `kp_egg_productions`, `kp_partner_purchases`, `kp_egg_sales`, `kp_expenses`, `kp_other_incomes`, `kp_cash_flows`, `kp_plant_commodities`, `kp_plant_productions`, `kp_plant_sales`.
- **Perdagangan Besar (9 tabel):** `pb_nasabah_laku_pandai`, `pb_transaksi_laku_pandai`, `pb_wajib_pajak_samsat`, `pb_transaksi_samsat`, `pb_wajib_pajak_pbb`, `pb_transaksi_pbb`, `pb_transaksi_umum`, `pb_kas`, `pb_biaya_operasional`.

### 5.2 Evaluasi Kesiapan Database terhadap Target

| Kebutuhan Data Target | Status di DB Saat Ini | Temuan & Bukti Kode/Migrasi |
|---|---|---|
| **Data Identitas BUMDes** | **Belum Tersedia (Hanya Key-Value)** | Disimpan di `website_settings` (flat key-value untuk 1 BUMDes saja). Tidak ada entitas `bumdes` untuk mendukung multi-BUMDes. |
| **Data Desa & Wilayah** | **Belum Tersedia** | Alamat desa/kecamatan/kabupaten hanya string bebas (`contact_address`) di `PortalSeeder.php`. |
| **Data Pengurus & Karyawan** | **Belum Tersedia** | Nama pengurus hanya string di `website_settings`/`landing_page_settings` untuk tampilan landing page (`org_bumdes_direktur_name`, dll.), tanpa NIK, jabatan terstruktur, SK, kontrak, atau absensi. |
| **Data Legalitas** | **Belum Tersedia** | Tidak ada tabel untuk Perdes, AD/ART, NIB, NPWP, atau rekening bank resmi BUMDes. |
| **Data Administrasi** | **Belum Tersedia** | Tidak ada tabel agenda surat masuk/keluar, buku tamu, notulen rapat, dokumentasi, maupun SOP. |
| **Data Unit Usaha** | **Sudah Tersedia (Terbatas)** | Tabel `units` tersedia, namun belum memiliki foreign key `bumdes_id` dan tidak terhubung secara relasional ke tabel transaksi unit. |
| **Data Transaksi** | **Sudah Tersedia per Unit** | Tabel transaksi masing-masing unit cukup lengkap secara operasional, namun belum seragam dalam pelacakan `unit_id` dan `bumdes_id`. |
| **Data Laporan Keuangan** | **Parsial & Terfragmentasi** | Tidak ada tabel CoA (Chart of Accounts), Jurnal Umum, Neraca, Perubahan Ekuitas, maupun Laporan Pembagian Laba. Pembukuan per unit berdiri sendiri (`pb_kas`, `kp_cash_flows`, `transaksi_tabungan`). |
| **Data Monitoring & Penilaian** | **Belum Tersedia** | Tidak ada tabel periode monitoring, instrumen checklist, skor 1–5, progres pemutakhiran profil/pemeringkatan 2025, maupun temuan/rekomendasi. |
| **Data Dokumen Pendukung** | **Belum Tersedia** | Hanya kolom string path gambar pada beberapa tabel (`foto_perjanjian`, `foto_jaminan`, `bukti_transaksi`) tanpa metadata kategori, tipe dokumen, status verifikasi, atau riwayat revisi. |

### 5.3 Kelemahan Relasi & Redundansi Skema Eksisting

1. **Model Ganda untuk Satu Tabel:** [Setting.php](../app/Models/Setting.php) dan [WebsiteSetting.php](../app/Models/WebsiteSetting.php) sama-sama memetakan `website_settings`. Selain itu, `landing_page_settings` disalahgunakan sebagai *operational key-value store* (menyimpan `kp_populasi_ayam` dan `kp_hewani_modal_awal` di `KpHewaniDashboardController`).
2. **Model Tanpa Migrasi:** [PeriodeTabungan.php](../app/Models/PeriodeTabungan.php) mengacu ke tabel `periode_tabungan`, tetapi file migrasi pembuatannya tidak ditemukan di `database/migrations/`.
3. **Pelanggaran Normalisasi / Relasi JSON Longgar:**
   - `pb_nasabah_laku_pandai` menyimpan daftar kendaraan & objek PBB dalam kolom JSON (`rekening_list`, `kendaraan_list`, `pbb_list`), sementara tabel terpisah `pb_wajib_pajak_samsat` dan `pb_wajib_pajak_pbb` juga tetap ada (`pb_transaksi_pbb` berelasi ke `pb_wajib_pajak_pbb`, `pb_transaksi_samsat` ke `pb_wajib_pajak_samsat`), memicu potensi inkonsistensi master data warga.
   - `galeri_unit` memakai kolom string `'unit'` (slug) alih-alih `foreignId('unit_id')`.
   - `kp_plant_sales` dan `kp_partner_purchases` menyimpan `nama_pelanggan`/`nama_rekanan` secara string bebas tanpa foreign key ke master pelanggan/rekanan.
   - `kp_feed_stocks` memiliki 2 baris terpisah di seed/backup, namun `KpFeedController::syncFeedStock()` hanya mengambil baris `'Pakan Layer'`.
4. **Absennya `SoftDeletes` di Tabel Kritis Lama:** `nasabah`, `tabungan`, `transaksi_tabungan`, `pinjaman`, `angsuran`, dan `pelanggan_wifi` belum memakai `SoftDeletes`, berbeda dengan tabel KP & PB yang sudah menggunakannya.

---

## 6. Evaluasi UI/UX

1. **Inkonsistensi Desain Antar Halaman & Unit:**
   - Portal & Simpan Pinjam menggunakan variabel CSS M3-like (`--color-primary: #1e3a8a`, `--color-surface`) di `app.css`.
   - Ketahanan Pangan menggunakan tema *clean white* beraksen `emerald-600` (Hewani) dan `teal-600` (Nabati), sementara Perdagangan Besar menggunakan `PerdaganganBesarLayout.vue` dengan warna primary biru dan badge biru.
   - Halaman Login berbeda drastis: Simpan Pinjam & Perdagangan Besar memakai *split screen*, sedangkan WiFi dan Ketahanan Pangan memakai *centered glass/card layout* dengan nuansa berbeda.
2. **Navigasi & Struktur Menu:**
   - Dari Portal CMS/ExecDashboard, tautan ke unit lain pada "Akses Cepat" membuka `target="_blank"` ke landing page publik unit (`unit.welcome`), **bukan** masuk langsung ke dashboard operasional unit (`pb.dashboard`, `kp.hewani.dashboard`, `unit.dashboard`), sehingga admin/pimpinan harus melewati halaman publik dan login/redirect lagi.
   - Sidebar unit Ketahanan Pangan dan Perdagangan Besar punya tombol "Edit Web & Struktur", tetapi belum seragam dengan "Pengaturan Landing Page" milik WiFi dan Simpan Pinjam.
3. **Responsivitas:** Layout dashboard secara umum sudah menggunakan grid responsif Tailwind (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4/5/6`) dan drawer sidebar mobile dengan backdrop. Namun, beberapa tabel transaksi di Simpan Pinjam, Ketahanan Pangan, dan Perdagangan Besar hanya mengandalkan `overflow-x-auto` pada layar ponsel, sementara baru halaman WiFi (`Wifi/Dashboard.vue`, `Wifi/Pelanggan.vue`) yang sudah menerapkan dual-view (*card view* di mobile, *table view* di desktop).
4. **Keterbacaan & Hierarki Informasi `ExecDashboard.vue`:**
   - Hierarki saat ini masih memposisikan metrik mikro unit Simpan Pinjam (Tunggakan, Kredit Macet, Total Tabungan, Piutang, Setor/Tarik 6 bulan) sebagai metrik utama seluruh BUMDes. Pimpinan BUMDes tidak bisa membaca Total Pendapatan BUMDes, Total Pengeluaran, Laba/Rugi Bersih Gabungan, Saldo Kas Total, maupun Skor Kepatuhan Administrasi.
5. **Pengalaman Pengguna (Input Data) & Konfirmasi:**
   - Proses input di PB dan KP memakai modal yang cepat dengan auto-fill master data, serta langsung mendukung cetak struk thermal 80mm dan bagikan ke WhatsApp (`WaTemplateModal.vue`).
   - Penghapusan data masih menggunakan `window.confirm()` bawaan browser (seperti di `Pelanggan.vue`) yang kurang konsisten dengan estetika modal aplikasi.
6. **Kualitas Visualisasi Grafik & Tabel:**
   - Grafik `Chart.js` sudah terpasang baik pada `LoanStatusChart.vue` (Simpan Pinjam), `PbRevenueCompositionChart.vue` (PB), dan tren produksi/penjualan harian 30 hari di `DashboardHewani.vue`.
   - **Anomali UX:** Di `ExecDashboard.vue`, bagian "Kinerja Bulanan" justru ditampilkan dalam bentuk daftar kartu teks biasa (bukan grafik Chart.js), padahal library `chart.js` sudah tersedia.

---

## 7. Analisis Gap terhadap Target Dashboard Eksekutif

| Modul | Kondisi Saat Ini | Kebutuhan Target | Gap | Prioritas |
|---|---|---|---|---|
| **Dashboard Eksekutif** | **Sudah tersedia tetapi belum optimal** (`ExecDashboardController`, `ExecDashboard.vue`) | Ringkasan eksekutif lintas BUMDes & lintas 4+ unit: omzet, beban, laba/rugi, kas, kelengkapan admin, rata-rata nilai monitoring, BUMDes prioritas pembinaan | Baru membaca tabel Simpan Pinjam; 3 unit lainnya hardcoded `null`; belum ada agregasi keuangan gabungan, administrasi, maupun filter multi-BUMDes/periode | **P1** |
| **Profil BUMDes** | **Sudah tersedia tetapi belum optimal** (`CmsController`, `ProfilBumdes.vue`) | Identitas lengkap BUMDes (Desa, Kecamatan, Kabupaten, Direktur, Legalitas, Struktur, status aktif, pemeringkatan) untuk banyak BUMDes | Tersimpan flat di `website_settings` (single-BUMDes); tidak ada relasi wilayah, legalitas, dan tidak bisa mencatat profil banyak BUMDes | **P0** |
| **Unit Simpan Pinjam** | **Sudah tersedia dan berfungsi** (`SimpanPinjam/*Controller`, 25 halaman Vue) | Operasional simpanan, pinjaman, angsuran, tunggakan, laporan + integrasi ke akuntansi/eksekutif + bebas bug otorisasi | Bug `nasabah.unit_id` pada `PengaturanTabunganController`, `PendapatanController` memakai biaya default hardcoded, belum setor rekap ke jurnal pusat | **P1** |
| **Unit WiFi** | **Sudah tersedia dan berfungsi** (`Wifi*Controller`, 9 halaman Vue) | Manajemen pelanggan, peta GPS, pembayaran gelombang, bagi hasil provider + akses read-only Manager Pusat | `authorizeUnit()` memblokir `manager_pusat`; duplikasi markup sidebar di seluruh Vue WiFi; belum teragregasi ke Dashboard Eksekutif | **P1** |
| **Ketahanan Pangan** | **Sudah tersedia tetapi belum optimal** (`Kp*Controller`, Hewani + Nabati; plus 1 file dummy `Dashboard.vue`) | Operasional lengkap Hewani & Nabati + laporan keuangan & arus kas + terintegrasi eksekutif | Nabati belum punya Edit/Hapus, pengeluaran spesifik, dan laporan; file `Dashboard.vue` masih dummy; `manager_pusat` bisa melakukan mutasi data | **P1** |
| **Perdagangan Besar** | **Perlu perbaikan arsitektur** (`Pb*Controller`, 12 halaman Vue) | Layanan Laku Pandai, Samsat, PBB, PPOB, Kas & Biaya dengan RBAC ketat per unit dan integrasi laporan pusat | Middleware hanya `auth` tanpa cek `role`/`unit_id` di semua `Pb*Controller`; duplikasi JSON vs tabel master wajib pajak | **P0** |
| **Administrasi BUMDes** | **Belum tersedia** | Legalitas, Administrasi Umum (surat masuk/keluar, arsip, buku tamu, notulen, dokumentasi), Administrasi Usaha (SOP), SDM (pengurus, SK, absensi, jobdesk) | Seluruh tabel dan antarmuka modul administrasi belum ada sama sekali | **P1** |
| **Laporan Keuangan** | **Sudah tersedia tetapi belum optimal** (parsial per unit masing-masing) | Pembukuan akuntansi standar BUMDes: Buku Kas Umum, Buku Bank, Piutang/Utang, Laba Rugi, Arus Kas, Neraca, Perubahan Ekuitas, Pembagian Hasil, CaLK, ROA, SPJ | Setiap unit membuat format kas/laporan sendiri; belum ada Neraca, Ekuitas, Pembagian Laba, CaLK, ROA, maupun konsolidasi laporan keuangan tingkat BUMDes | **P1** |
| **Upload Dokumen** | **Baru berupa tampilan / parsial** (hanya upload gambar foto/thumbnail tersebar di CMS & form) | Repositori dokumen terpusat (PDF/Word/Excel/Scan), kategori sesuai instrumen, status verifikasi, riwayat revisi, akses privat terproteksi | File disimpan langsung di `public/uploads` tanpa kontrol akses; tidak ada tabel `documents`, kategori, status verifikasi, atau versioning | **P1** |
| **Monitoring dan Evaluasi** | **Belum tersedia** | Checklist Instrumen Monitoring Kecamatan Sampang (Skor 1–5 per 5 aspek), progres pemutakhiran & pemeringkatan 2025, temuan, rekomendasi, tindak lanjut, histori | Belum ada satu pun tabel, endpoint, maupun UI untuk penilaian, skor kinerja, progres 2025, atau tracking temuan & rekomendasi | **P1** |

---

## 8. Pemetaan Instrumen Monitoring Administrasi BUMDes

Seluruh komponen dalam dokumen [MAHRUR INSTRUMEN MONITORING ADMINISTRASI BUMDes.docx](../MAHRUR%20INSTRUMEN%20MONITORING%20ADMINISTRASI%20BUMDes.docx) dipetakan ke kebutuhan aplikasi:

### A. Identitas BUMDes (Header Instrumen Kecamatan Sampang)
1. **Nama BUMDes** -> Kolom `bumdes.nama_bumdes` (Saat ini: hanya `website_settings.bumdes_name`).
2. **Desa, Kecamatan, Kabupaten** -> Relasi `bumdes.village_id -> villages -> districts -> regencies` (Saat ini: string `contact_address`).
3. **Ketua / Direktur** -> Kolom `bumdes.direktur_nama` atau relasi ke `bumdes_employees` jabatan Direktur (Saat ini: `org_bumdes_direktur_name`).
4. **Periode Monitoring & Tanggal Monitoring** -> Tabel baru `monitoring_assessments` (`periode_label`, `tahun`, `semester/triwulan`, `tanggal_monitoring`, `petugas_monitoring`).

### B. Aspek Legalitas dan Kelembagaan (7 Komponen + Cek Ada/Tidak, Lengkap, Keterangan)
| Komponen Dokumen | Pemetaan Tabel & Fitur Target | Status Saat Ini |
|---|---|---|
| 1. Perdes Pendirian BUMDes | `bumdes_legalities` (`jenis = 'perdes'`) + Upload PDF di Modul Dokumen | Belum tersedia |
| 2. AD/ART BUMDes | `bumdes_legalities` (`jenis = 'ad_art'`) + Upload Dokumen | Belum tersedia |
| 3. SK Pegawai | `bumdes_legalities` / `bumdes_employees.sk_nomor` + Upload SK | Belum tersedia |
| 4. Struktur Organisasi | `bumdes_employees` (bagan dinamis) + File SK Struktur | Parsial di CMS Landing (`WebsiteSetting`) |
| 5. NPWP BUMDes | `bumdes.npwp` + Scan NPWP di Modul Dokumen | Belum tersedia |
| 6. NIB (Nomor Induk Berusaha) | `bumdes.nib` / status Badan Hukum Kemendes + Dokumen NIB | Belum tersedia |
| 7. Rekening Bank atas nama BUMDes | `bumdes_bank_accounts` (nama bank, no rekening, atas nama BUMDes) + Bukti Buku Rekening | Parsial hanya untuk WiFi (`provider_wifi.bank_accounts`) |

### C. Administrasi Umum (6 Komponen + Ada/Tidak, Terisi Lengkap, Keterangan)
| Komponen Dokumen | Pemetaan Tabel & Fitur Target | Status Saat Ini |
|---|---|---|
| 1. Buku Agenda Surat Masuk | Modul Tata Usaha -> `admin_letters` (`jenis = 'masuk'`, nomor surat, pengirim, perihal, disposisi, scan file) | Belum tersedia |
| 2. Buku Agenda Surat Keluar | Modul Tata Usaha -> `admin_letters` (`jenis = 'keluar'`, tujuan, perihal, scan file) | Belum tersedia |
| 3. Arsip Surat (Tersusun Rapi) | Modul Arsip Digital (`documents` kategori Arsip Surat + tag folder/tahun) | Belum tersedia |
| 4. Buku Tamu | Modul Tata Usaha -> `admin_guestbooks` (tanggal, nama, instansi, keperluan, tanda tangan/catatan) | Belum tersedia |
| 5. Notulen Rapat | Modul Tata Usaha -> `admin_meetings` (jenis rapat/Musdes, tanggal, peserta, hasil keputusan, lampiran) | Belum tersedia |
| 6. Dokumentasi Kegiatan | Modul Dokumentasi (`admin_activities` / integrasi `posts` & `galeri_unit` bertanggal) | Parsial (berita & galeri publik saja) |

### D. Administrasi Keuangan (7 Kelompok + Sub-Komponen Laporan Tahunan + Rutin)
| Komponen & Sub-Komponen Dokumen | Pemetaan Fitur & Tabel Keuangan | Status Saat Ini |
|---|---|---|
| 1. Buku Kas Umum (BKU) | Tabel terintegrasi `accounting_journals` / `cash_books` (konsolidasi kas seluruh unit + kas pusat) | Parsial per unit (`kp_cash_flows`, `pb_kas`, laporan kas SP) |
| 2. Buku Bank | `bank_ledgers` / filter akun bank pada CoA (`1102 - Bank BUMDes`) | Parsial di PB (`saldo_rekening` Laku Pandai & `pb_kas` tipe Rekening) |
| 3. Buku Pembantu (Utang/Piutang) | Sub-ledger Piutang (`pinjaman`, `kp_egg_sales` status Belum Lunas, `pb_transaksi_*` Hutang) & Modul Utang Usaha | Parsial (hanya piutang SP & status hutang unit) |
| 4. Bukti Transaksi (Nota/Kuitansi) | Lampiran `bukti_transaksi` di setiap entri jurnal/kas + arsip kwitansi digital & cetak struk | Parsial (struk cetak ada di SP/WiFi/KP/PB; upload bukti nota hanya sebagian) |
| 5. Laporan Keuangan Bulanan | Generator laporan bulanan konsolidasi & per unit (PDF/Excel) | Parsial per unit |
| **6. Laporan Tahunan (Sub-komponen):** | **Modul Laporan Keuangan Konsolidasi Tahunan:** | |
| - Laporan Laba Rugi | Otomatis dari akun Pendapatan vs Beban (CoA) | Parsial (baru ada Laba Rugi di KP Hewani & estimasi jasa-biaya di PB) |
| - Laporan Arus Kas | Otomatis dari mutasi akun Kas & Bank (Operasi, Investasi, Pendanaan) | Parsial (baru ada di KP Hewani dan rekap SP) |
| - Laporan Neraca | Otomatis dari akun Aset, Kewajiban, dan Ekuitas (CoA) | **Belum tersedia sama sekali** |
| - Ekuitas / Penambahan Modal | Tabel `equity_movements` (Penyertaan Modal Desa, Cadangan Modal, Laba Ditahan) | Sangat minim (hanya `kp_hewani_modal_awal` key-value) |
| - Laporan Pembagian Hasil Keuntungan | Tabel `profit_distributions` (PADes, Cadangan Modal, Jasa Pengurus, Dana Sosial) | Parsial sederhana (hanya simulasi persentase di `PendapatanController` SP) |
| - Catatan Atas Laporan Keuangan (CaLK) | Editor terstruktur per akun / periode pada `annual_reports.calk_notes` | **Belum tersedia** |
| - Narasi Laporan (10 butir wajib): *BA Musdes Laporan, Lembar Pengesahan, Ikhtisar Pencapaian BUMDes, Laporan Manajemen, Laporan Pengawasan, Profil BUMDes, Kinerja BUMDes, Permasalahan yang Dihadapi, Potensi, Strategi Kebijakan* | Form terstruktur `annual_report_narratives` + Generator Paket PDF Laporan Pertanggungjawaban (LPJ) Tahunan BUMDes + Upload scan BA Musdes & Lembar Pengesahan bertanda tangan | **Belum tersedia** |
| **7. SPJ Kegiatan Usaha:** *Proposal & Analisa Usaha, Rencana Operasional Anggaran (ROA)* | Modul Perencanaan & SPJ (`business_proposals`, `roa_budgets`, `spj_reports`) dengan perbandingan *Anggaran ROA vs Realisasi* | **Belum tersedia** |

### E. Administrasi Usaha (6 Komponen)
1. **Profil/Unit Usaha** -> Tabel `units` terhubung ke `bumdes_id` dan SOP/penanggung jawab. *(Sudah ada dasar tabel `units`)*.
2. **SOP Masing-Masing Usaha** -> Tabel `unit_sops` / kategori dokumen SOP di Modul Dokumen per unit usaha. *(Belum tersedia)*.
3. **Catatan Produksi/Usaha** -> Tersedia pada `kp_egg_productions`, `kp_plant_productions`, transaksi layanan jasa di PB & WiFi. *(Berfungsi per unit)*.
4. **Catatan Penjualan** -> Tersedia pada `kp_egg_sales`, `kp_plant_sales`, transaksi PB, pembayaran WiFi, pinjaman/angsuran SP. *(Berfungsi per unit)*.
5. **Catatan Stok Barang** -> Tersedia untuk pakan (`kp_feed_stocks`), telur (`kp_products`), komoditas nabati (`kp_plant_commodities`); unit barang dagangan umum masih belum memiliki inventori SKU multi-produk.
6. **Laporan Perkembangan Usaha** -> Agregasi perkembangan per unit ke Dashboard Eksekutif & modul laporan perkembangan periodik. *(Belum terintegrasi)*.

### F. Administrasi SDM (4 Komponen)
1. **Data Pengurus/Karyawan** -> Tabel `bumdes_employees` (Penasehat, Pengawas, Direktur, Sekretaris, Bendahara, Kepala/Staf Unit). *(Belum tersedia; baru teks di CMS landing page)*.
2. **Kontrak Kerja/SK Pegawai** -> Kolom nomor & tanggal SK/kontrak pada `bumdes_employees` + lampiran file PDF SK/Kontrak. *(Belum tersedia)*.
3. **Absensi Kehadiran** -> Tabel `employee_attendances` (rekap absensi harian/bulanan pengurus & staf unit atau upload rekap absensi bulanan). *(Belum tersedia)*.
4. **Pembagian Tugas (Jobdesk)** -> Kolom/tabel `employee_jobdesks` per jabatan dan unit usaha. *(Belum tersedia)*.

### G. Penilaian Kinerja Administrasi (Skala 1–5)
- **Skala Baku:** `1` = Tidak ada, `2` = Ada tapi tidak lengkap, `3` = Cukup lengkap, `4` = Lengkap, `5` = Sangat lengkap & tertib.
- **5 Aspek Penilaian:** (1) Legalitas, (2) Administrasi Umum, (3) Keuangan, (4) Usaha, (5) SDM.
- **Pemetaan Fitur:** Perhitungan skor otomatis/semi-otomatis berbobot pada `monitoring_assessment_scores` disertai *Auto-Suggestion Score* dari kelengkapan dokumen/transaksi yang terdeteksi sistem, visualisasi Radar/Spider Chart 5 aspek, kategori predikat (*Kurang / Cukup / Baik / Sangat Baik*), dan tren skor antar-periode.

### H. Progres Pemutakhiran Profil BUMDes dan Pemeringkatan BUMDes Tahun 2025
- **Pemetaan Fitur:** Tabel `bumdes_profile_updates` / kolom pada `monitoring_assessments` untuk mencatat status pemutakhiran di aplikasi Kemendes/SID (*Belum Diperbarui / Proses / Sudah Terverifikasi*), tanggal update terakhir, nilai/kategori pemeringkatan (*Perintis / Pemula / Berkembang / Maju*), serta catatan kendala.

### I. Temuan, Rekomendasi, dan Penutup (Tanda Tangan)
- **Temuan & Rekomendasi:** Tabel `monitoring_findings` mencakup aspek terkait, temuan monitoring, permasalahan administrasi, rekomendasi perbaikan, PIC penanggung jawab, tenggat waktu, catatan tindak lanjut (beserta bukti upload perbaikan), dan status (`Open` / `In Progress` / `Resolved`).
- **Berita Acara / Penutup & Tanda Tangan:** Rekaman pihak pengelola BUMDes (*Penasehat, Pengawas, Direktur, Sekretaris, Bendahara*) dan tim *Petugas Monitoring Kecamatan* pada setiap sesi monitoring, beserta export Berita Acara Monitoring resmi (PDF).

---

## 9. Rekomendasi Arsitektur Sistem

### 9.1 Target Dashboard Eksekutif Terintegrasi (Konsep Fungsional)

```mermaid
flowchart TB
    Super["Level Wilayah / Eksekutif Pusat<br/>(Kecamatan / Pendamping / Manager Pusat)"] --> ExecDash["Dashboard Eksekutif Multi-BUMDes"]
    ExecDash --> Ringkasan["Ringkasan Eksekutif:<br/>Total BUMDes, Aktif, Total Unit, Omzet,<br/>Beban, Laba/Rugi, % Admin, Skor Monev, Prioritas Pembinaan"]
    ExecDash --> MonevPanel["Monitoring Administrasi:<br/>Legalitas, Umum, Keuangan, Usaha, SDM<br/>(Skor 1-5, Progres 2025, Temuan & Tindak Lanjut)"]
    ExecDash --> UnitPanel["Monitoring Unit Usaha (Heterogen):<br/>Adaptor KPI Khusus per Jenis Unit"]
    ExecDash --> FinPanel["Monitoring Keuangan Konsolidasi:<br/>BKU, Bank, Arus Kas, Laba Rugi, Neraca, ROA"]
    ExecDash --> DocPanel["Pengelolaan Dokumen:<br/>Upload Privat, Kategori, Verifikasi, Versioning"]

    UnitPanel --> U1["Simpan Pinjam<br/>(Tabungan, Pinjaman, NPL/Macet)"]
    UnitPanel --> U2["Unit WiFi<br/>(Pelanggan, Isolir, Bagi Hasil)"]
    UnitPanel --> U3["Ketahanan Pangan<br/>(Stok, FCR/Produksi, Hewani & Nabati)"]
    UnitPanel --> U4["Perdagangan Besar<br/>(Volume Layanan, Fee Agen, Kas)"]
```

1. **Ringkasan Eksekutif:** Menampilkan jumlah BUMDes terdaftar & aktif, jumlah unit usaha aktif, total pendapatan gabungan, total pengeluaran, laba/rugi konsolidasi, persentase kelengkapan administrasi rata-rata, rata-rata skor monitoring (1–5), dan daftar *BUMDes Membutuhkan Pembinaan* (skor < 3.0 atau memiliki temuan kritis terbuka).
2. **Monitoring Unit Usaha Heterogen (Adaptor Pattern):** Setiap jenis unit tetap memiliki pencatatan operasional sesuai karakteristiknya, namun wajib mengimplementasikan kontrak antarmuka `UnitSummaryContract` (`getExecutiveMetrics(Carbon $start, Carbon $end, ?int $bumdesId)`):
   - *Simpan Pinjam*: Total Tabungan, Piutang Aktif, Rasio Kredit Macet (NPL), Pendapatan Bunga & Admin.
   - *WiFi*: Pelanggan Aktif vs Isolir, Omzet Bruto, Hak BUMDes vs Kewajiban Provider.
   - *Ketahanan Pangan*: Produksi Telur & Hasil Panen, Nilai Stok Gudang, FCR/Efisiensi Pakan, Omzet Hewani & Nabati.
   - *Perdagangan Besar*: Total Transaksi Layanan, Volume Perputaran Dana, Pendapatan Jasa Agen, Saldo Kas Tunai/Rekening.

### 9.2 Pemisahan vs Integrasi Modul

| Keputusan Arsitektur | Rekomendasi Konkret |
|---|---|
| **Modul Dipisahkan Secara Tegas** | 1) **Portal Publik & CMS Berita** dipisahkan dari panel operasional.<br>2) **Operasional Harian tiap Unit Usaha** (tabel & service per unit tetap terpisah sesuai domain bisnisnya).<br>3) **Pengelolaan Dokumen & Legalitas** dibuat sebagai layanan terpusat (*Document Vault*) agar tidak tercecer per modul. |
| **Modul Diintegrasikan** | 1) **RBAC & Auth** disatukan via Policy/Middleware berbasis `bumdes_id`, `unit_id`, dan `role` (hapus duplikasi `authorizeUnit()`).<br>2) **Pelaporan Keuangan** diintegrasikan melalui *Ledger / Journal Adapter* sehingga setiap unit memposting ringkasan transaksi ke Buku Kas/Jurnal Pusat secara seragam.<br>3) **Frontend Unit** termasuk Unit WiFi diseragamkan memakai shared layout wrapper (`UnitShellLayout.vue` dengan tema per unit). |

### 9.3 Skema RBAC (Multi-BUMDes & Pembatasan Akses Data)

Untuk mendukung pemantauan banyak BUMDes dalam satu wilayah (misal Kecamatan Sampang atau Kabupaten), dibutuhkan hierarki peran dan cakupan data (*Global Scope / Laravel Policy*):

| Role | Cakupan Data (`Scope`) | Hak Akses |
|---|---|---|
| `super_admin` | Seluruh Wilayah & Semua BUMDes | Kelola master wilayah, daftar BUMDes, pengguna, konfigurasi sistem, penuh |
| `supervisor_wilayah` *(Petugas Monitoring Kec/Kab)* | BUMDes dalam `district_id` / `regency_id` tugasnya | Lihat Dashboard Eksekutif lintas BUMDes, isi instrumen monitoring, beri skor 1–5, verifikasi dokumen, catat temuan/rekomendasi (**read-only** terhadap transaksi kasir unit) |
| `manager_pusat` *(Direktur/Pengawas BUMDes)* | Hanya 1 `bumdes_id` miliknya | Lihat Dashboard Eksekutif BUMDes miliknya & seluruh unit di bawahnya, verifikasi administrasi internal, tindak lanjuti temuan (**read-only** kasir unit) |
| `admin_bumdes` *(Sekretaris/Bendahara BUMDes)* | Hanya 1 `bumdes_id` miliknya | Kelola profil BUMDes, legalitas, administrasi umum (surat/tamu/notulen), SDM, akuntansi konsolidasi, upload dokumen, & semua unit dalam BUMDes-nya |
| `admin_unit` | Hanya `bumdes_id` + `unit_id` spesifiknya | Akses penuh operasional unitnya sendiri, upload dokumen SOP/SPJ unitnya; **diblokir** dari unit lain & BUMDes lain |

### 9.4 API, Validasi, Penyimpanan Dokumen, & Audit Log

- **API Internal & Eksternal:** Sediakan namespace `/api/v1/` menggunakan `Laravel Sanctum` dengan API Resource standar (`UnitSummaryResource`, `MonitoringScoreResource`) agar unit eksternal (yang memakai `api_url` & `api_key` di tabel `units`) dapat mengirim *webhook/sync* ringkasan KPI secara terjadwal tanpa bergantung pada koneksi database langsung.
- **Validasi Data:** Pindahkan seluruh validasi inline ke kelas `FormRequest` khusus (seperti Simpan Pinjam & WiFi), lengkapi validasi MIME/size upload (`pdf,jpg,png,docx,xlsx`), dan blokir perubahan transaksi pada periode akuntansi yang sudah berstatus *Tutup Buku*.
- **Penyimpanan Dokumen Terproteksi:** Pindahkan seluruh dokumen sensitif (KTP, jaminan, SK, AD/ART, NPWP, SPJ, rekening bank) dari `public/uploads/` ke disk `local` (`storage/app/private/bumdes/{bumdes_id}/...`) dan sajikan hanya melalui controller streaming bertandatangan / terotorisasi (`DocumentDownloadController@show`) setelah cek Policy.
- **Audit Log Terstruktur:** Tingkatkan `AuditLogMiddleware` yang saat ini hanya menulis teks ke `storage/logs/audit.log` menjadi tabel database `activity_logs` (mencatat `user_id`, `bumdes_id`, `unit_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`) menggunakan trait model untuk pencatatan perubahan sebelum-sesudah (*before/after diff*) agar siap diaudit oleh Inspektorat/Kecamatan.

---

## 10. Rekomendasi Struktur Database

### 10.1 Diagram Relasi Entitas Target (Multi-BUMDes, Administrasi, Monev, Keuangan)

```mermaid
erDiagram
    DISTRICTS ||--o{ VILLAGES : contains
    VILLAGES ||--o{ BUMDES : has
    BUMDES ||--o{ UNITS : owns
    BUMDES ||--o{ USERS : assigns
    UNITS ||--o{ USERS : scopes

    BUMDES ||--o{ BUMDES_LEGALITIES : has
    BUMDES ||--o{ BUMDES_BANK_ACCOUNTS : has
    BUMDES ||--o{ BUMDES_EMPLOYEES : employs
    BUMDES ||--o{ ADMIN_LETTERS : records
    BUMDES ||--o{ ADMIN_GUESTBOOKS : records
    BUMDES ||--o{ ADMIN_MEETINGS : holds
    BUMDES ||--o{ DOCUMENTS : stores

    BUMDES ||--o{ MONITORING_ASSESSMENTS : evaluated_by
    MONITORING_ASSESSMENTS ||--o{ MONITORING_ITEMS : checks
    MONITORING_ASSESSMENTS ||--o{ MONITORING_ASPECT_SCORES : scores
    MONITORING_ASSESSMENTS ||--o{ MONITORING_FINDINGS : raises

    BUMDES ||--o{ ACCOUNTING_JOURNALS : posts
    ACCOUNTING_JOURNALS ||--o{ ACCOUNTING_JOURNAL_LINES : details
    COA_ACCOUNTS ||--o{ ACCOUNTING_JOURNAL_LINES : classifies
```

### 10.2 Daftar Tabel Baru & Perubahan Tabel Eksisting

1. **Wilayah & Tenant Multi-BUMDes:**
   - `regencies`, `districts`, `villages`: master kode & nama wilayah (mis. Kecamatan Sampang).
   - `bumdes`: `id`, `village_id`, `kode_bumdes`, `nama_bumdes`, `status_badan_hukum` (sertifikat AHU), `nib`, `npwp`, `direktur_nama`, `tahun_berdiri`, `status` (`aktif`, `nonaktif`, `perlu_pembinaan`), `peringkat_terakhir`, `timestamps`, `softDeletes`.
   - **Migrasi Kolom Eksisting:** Tambahkan `bumdes_id` pada `units`, `users`, dan `website_settings` (serta `unit_id` pada tabel transaksi yang belum memilikinya seperti `nasabah`, `kp_*`, `pb_*` untuk isolasi kueri).
2. **Kelembagaan, Legalitas, & SDM:**
   - `bumdes_legalities`: `id`, `bumdes_id`, `jenis` (`perdes`, `ad_art`, `ahu`, `npwp`, `nib`, `sk_pengurus`, `lainnya`), `nomor_dokumen`, `tanggal_terbit`, `tanggal_berakhir`, `status_kelengkapan`, `document_id`.
   - `bumdes_bank_accounts`: `id`, `bumdes_id`, `unit_id` (nullable), `nama_bank`, `nomor_rekening`, `atas_nama`, `is_active`.
   - `bumdes_employees`: `id`, `bumdes_id`, `unit_id` (nullable), `nama`, `nik`, `jabatan` (`Penasehat`, `Pengawas`, `Direktur`, `Sekretaris`, `Bendahara`, `Kepala Unit`, `Staf`), `nomor_sk`, `tanggal_sk`, `jobdesk`, `status_aktif`.
   - `employee_attendances`: `id`, `employee_id`, `tanggal`, `status_hadir`, `jam_masuk`, `jam_keluar`, `keterangan`.
3. **Administrasi Umum & Usaha:**
   - `admin_letters`: `id`, `bumdes_id`, `jenis` (`masuk`, `keluar`), `nomor_agenda`, `nomor_surat`, `tanggal_surat`, `tanggal_terima_kirim`, `pihak_terkait`, `perihal`, `disposisi`, `document_id`.
   - `admin_guestbooks`: `id`, `bumdes_id`, `tanggal`, `nama_tamu`, `instansi`, `no_hp`, `keperluan`, `diterima_oleh`.
   - `admin_meetings`: `id`, `bumdes_id`, `judul_rapat`, `jenis_rapat` (`Musdes`, `Internal Pengurus`, `Evaluasi Unit`), `tanggal`, `tempat`, `notulen`, `jumlah_peserta`, `document_id`.
   - `unit_sops`: `id`, `bumdes_id`, `unit_id`, `judul_sop`, `versi`, `tanggal_berlaku`, `document_id`.
4. **Manajemen Dokumen Terpusat (Polimorfik):**
   - `documents`: `id`, `bumdes_id`, `unit_id` (nullable), `documentable_type`, `documentable_id`, `kategori` (legalitas, keuangan, administrasi_umum, sdm, spj, roa, laporan_tahunan), `judul`, `file_path` (di disk private), `mime_type`, `file_size`, `uploaded_by`, `status_verifikasi` (`pending`, `verified`, `rejected`), `verified_by`, `verified_at`, `catatan_verifikasi`, `version`, `timestamps`, `softDeletes`.
5. **Monitoring, Penilaian (1–5), Pemeringkatan, & Temuan:**
   - `monitoring_periods`: `id`, `district_id`, `nama_periode`, `tahun`, `tanggal_mulai`, `tanggal_selesai`, `is_active`.
   - `monitoring_assessments`: `id`, `bumdes_id`, `monitoring_period_id`, `assessor_user_id`, `tanggal_monitoring`, `ketua_saat_monitoring`, `progres_profil_2025` (`belum`, `proses`, `selesai`), `peringkat_2025` (`Perintis`, `Pemula`, `Berkembang`, `Maju`), `catatan_pemutakhiran`, `skor_rata_rata`, `kategori_kinerja`, `status` (`draft`, `final`), `ttd_pengelola_json`, `ttd_petugas_json`.
   - `monitoring_aspect_scores`: `id`, `assessment_id`, `aspek` (`legalitas`, `administrasi_umum`, `keuangan`, `usaha`, `sdm`), `nilai` (tinyInt 1–5), `keterangan`.
   - `monitoring_items`: `id`, `assessment_id`, `kode_komponen`, `aspek`, `nama_komponen`, `status_ada` (boolean), `status_lengkap_rutin` (boolean), `keterangan`.
   - `monitoring_findings`: `id`, `assessment_id`, `bumdes_id`, `aspek`, `temuan`, `permasalahan`, `rekomendasi`, `rencana_tindak_lanjut`, `tenggat_waktu`, `status_penyelesaian` (`open`, `in_progress`, `resolved`), `bukti_document_id`, `resolved_at`.
6. **Pembukuan & Laporan Keuangan Standar + Audit Log:**
   - `coa_accounts`: `id`, `bumdes_id`, `kode_akun`, `nama_akun`, `tipe` (`aset`, `kewajiban`, `ekuitas`, `pendapatan`, `beban`), `saldo_normal` (`debit`, `kredit`).
   - `accounting_journals` & `accounting_journal_lines`: `id`, `bumdes_id`, `unit_id`, `tanggal`, `nomor_jurnal`, `sumber_modul`, `sumber_id`, `uraian`, `coa_account_id`, `debit`, `kredit`, `status_posting`.
   - `roa_budgets` (ROA & Proposal Usaha) & `annual_report_packages` (Neraca, Ekuitas, Pembagian Hasil, CaLK, 10 Narasi Laporan Tahunan).
   - `activity_logs`: `id`, `user_id`, `bumdes_id`, `unit_id`, `method`, `url`, `auditable_type`, `auditable_id`, `old_values` (json), `new_values` (json), `ip_address`, `created_at`.

---

## 11. Rekomendasi Fitur yang Perlu Dikembangkan

1. **Penguatan Fondasi & Keamanan (P0):** Perbaiki bug `RoleMiddleware`, kunci rute `/register`, pasang middleware otorisasi unit pada Perdagangan Besar, ganti PIN hardcoded dengan hash/password konfirmasi user, perbaiki `HandleInertiaRequests` (`email`, `unit_id`, `bumdes_id`), perbaiki bug query `nasabah.unit_id` di `PengaturanTabunganController`, bersihkan file view dummy `ketahanan pangan/Dashboard.vue`, dan konsolidasikan model `Setting`/`WebsiteSetting`.
2. **Manajemen Multi-BUMDes & Master Data Wilayah (P1):** CRUD daftar BUMDes per desa/kecamatan beserta penetapan admin/manager per BUMDes.
3. **Document Vault / Manajemen Dokumen Pendukung (P1):** Upload terpusat dengan kategori sesuai Instrumen Monitoring, preview PDF/gambar terotorisasi, status verifikasi oleh Petugas Monitoring, dan riwayat versi dokumen.
4. **Modul Instrumen Monitoring & Evaluasi Digital (P1):** Form digital pengisian seluruh komponen B–F (Ada/Tidak & Lengkap/Rutin), penilaian skor 1–5 per 5 aspek, pencatatan Progres Pemutakhiran Profil & Pemeringkatan 2025, manajemen Temuan & Tindak Lanjut, serta cetak Berita Acara Monitoring (PDF).
5. **Modul Administrasi Kelembagaan, Umum, & SDM (P1):** Pengelolaan Legalitas (Perdes, AD/ART, NPWP, NIB, Rekening), Buku Agenda Surat Masuk/Keluar, Buku Tamu, Notulen Rapat, SOP per Unit, Data Pegawai, SK/Kontrak, Jobdesk, dan Absensi.
6. **Sistem Pembukuan Terstandar & Konsolidasi Keuangan (P1–P2):** Bagan Akun (CoA), Jurnal Otomatis dari 4 unit usaha, Buku Kas Umum & Buku Bank BUMDes, Laporan Laba Rugi, Arus Kas, **Neraca**, Perubahan Ekuitas, Pembagian Hasil Keuntungan (SHU/PADes), Editor CaLK & Narasi Laporan Tahunan, ROA, serta SPJ Kegiatan.
7. **Dashboard Eksekutif Lintas Unit & Multi-BUMDes (P1–P2):** Agregasi real-time seluruh 4+ unit usaha, Radar Chart skor administrasi 1–5, indikator BUMDes prioritas pembinaan, filter per BUMDes / per kecamatan / per periode, dan ekspor laporan eksekutif PDF/Excel.
8. **Penyempurnaan Operasional Unit Existing (P2–P3):** Lengkapi CRUD Edit/Hapus dan laporan pada Ketahanan Pangan Nabati; hilangkan biaya gaji/ops hardcoded di `PendapatanController` Simpan Pinjam; buat `WifiLayout.vue` untuk menyingkirkan duplikasi kode sidebar WiFi; seragamkan komponen modal konfirmasi menggantikan `confirm()` native.

---

## 12. Roadmap Pengembangan Berdasarkan Prioritas

Urutan di bawah ini disesuaikan dengan dependensi teknis aktual: perbaikan bug dan keamanan kritikal (P0) wajib dieksekusi di **Fase 1** sebelum membangun modul administrasi dan eksekutif agar fondasi otorisasi tidak rapuh dan tidak memicu *rework*.

```mermaid
flowchart LR
    F1["Fase 1 (P0-P1)<br/>Fondasi, Security Fix<br/>& Multi-BUMDes"] --> F2["Fase 2 (P1)<br/>Administrasi, Document Vault<br/>& Monitoring 1-5"]
    F2 --> F3["Fase 3 (P1-P2)<br/>Standardisasi Unit Usaha<br/>& Nabati/WiFi/PB"]
    F3 --> F4["Fase 4 (P1-P2)<br/>Akuntansi CoA, Neraca<br/>& LPJ Tahunan"]
    F4 --> F5["Fase 5 (P1-P2)<br/>Dashboard Eksekutif<br/>Terintegrasi & API"]
```

### Fase 1 — Fondasi Sistem & Perbaikan Kritis *(Estimasi: 2–3 Minggu)*
- **[P0]** Perbaikan `RoleMiddleware` (hapus bypass `manager_pusat` pada rute tulis/CMS), pasang otorisasi unit/role pada rute & controller `PerdaganganBesar`, nonaktifkan/amankan `/register` publik, perbaiki PIN admin menjadi verifikasi password/PIN dinamis terenkripsi.
- **[P0]** Perbaiki bug query `nasabah.unit_id` di `PengaturanTabunganController`, perbaiki prop `HandleInertiaRequests` (`email`, `unit_id`, `bumdes_id`), hapus/arsipkan `ketahanan pangan/Dashboard.vue` dummy, dan satukan `Setting` ke `WebsiteSetting`.
- **[P1]** Buat tabel wilayah (`regencies`, `districts`, `villages`), tabel `bumdes`, migrasi kolom `bumdes_id` pada `units`/`users`, dan Laravel Policies/Global Scopes untuk isolasi data multi-BUMDes.
- **[P1]** Implementasi tabel `activity_logs` dan penyimpanan disk `private` dengan streaming route terotorisasi.

### Fase 2 — Administrasi BUMDes, Dokumen, & Monitoring *(Estimasi: 3–4 Minggu)*
- **[P1]** Modul Document Vault (`documents`) dengan kategori instrumen, status verifikasi (`pending`/`verified`/`rejected`), dan riwayat revisi.
- **[P1]** Modul Legalitas & Kelembagaan (Perdes, AD/ART, NIB, NPWP, Rekening Bank BUMDes) & Modul Administrasi SDM (Pengurus, SK/Kontrak, Jobdesk, Absensi).
- **[P1]** Modul Administrasi Umum (Surat Masuk/Keluar, Arsip Surat, Buku Tamu, Notulen Rapat, SOP Unit).
- **[P1]** Modul Instrumen Monitoring & Evaluasi (Checklist Ada/Lengkap/Rutin, Skor 1–5 di 5 aspek, Progres Profil & Pemeringkatan 2025, Temuan/Rekomendasi/Tindak Lanjut, Cetak Berita Acara PDF).

### Fase 3 — Penyempurnaan & Standardisasi Unit Usaha *(Estimasi: 2–3 Minggu)*
- **[P1]** Buat kontrak `UnitSummaryContract` pada seluruh controller dashboard 4 unit agar menghasilkan metrik terstandar (`pendapatan`, `pengeluaran`, `laba_bersih`, `kas`, `indikator_spesifik`).
- **[P1]** Seragamkan `authorizeUnit()` menjadi trait/policy bersama agar `manager_pusat` dan `supervisor_wilayah` dapat membaca semua unit (termasuk WiFi) secara *read-only* tanpa hak mutasi.
- **[P2]** Lengkapi modul Ketahanan Pangan Nabati (Edit, Hapus, Pengeluaran Nabati, Laporan Nabati) serta rapikan duplikasi master wajib pajak PB (`json` vs tabel relasi).
- **[P2]** Refaktor UI Unit WiFi ke shared `WifiLayout.vue`, dan tambahkan fitur manajemen unit usaha dinamis lainnya (unit umum berbasis template pencatatan produksi/penjualan/stok sesuai Bagian E Instrumen).

### Fase 4 — Pembukuan & Laporan Keuangan Konsolidasi *(Estimasi: 3–4 Minggu)*
- **[P1]** Bangun modul Bagan Akun (CoA), Jurnal Umum/Otomatis (*adapter* dari Simpan Pinjam, WiFi, KP, dan PB), Buku Kas Umum BUMDes, dan Buku Bank.
- **[P1]** Hilangkan angka biaya operasional/gaji hardcoded di `PendapatanController` Simpan Pinjam menjadi entri jurnal/beban nyata.
- **[P2]** Bangun generator Laporan Keuangan Tahunan lengkap: Laba Rugi, Arus Kas, **Neraca**, Perubahan Ekuitas/Penyertaan Modal, Pembagian Hasil Keuntungan, Editor CaLK & 10 item Narasi Laporan, serta modul ROA & SPJ Kegiatan Usaha.

### Fase 5 — Dashboard Eksekutif Terintegrasi & Analitik *(Estimasi: 2 Minggu)*
- **[P1]** Refaktor `ExecDashboardController` dan `ExecDashboard.vue` untuk mengagregasi seluruh modul: KPI Keuangan Gabungan, Skor Monitoring & Kelengkapan Dokumen, Status BUMDes Membutuhkan Pembinaan, dan Kartu/Tab Detail 4+ Unit Usaha.
- **[P2]** Tambahkan visualisasi `Chart.js` (Radar Chart 5 aspek administrasi, Line Chart tren omzet/laba bulanan konsolidasi, Bar Chart perbandingan antar unit/BUMDes) menggantikan daftar kartu teks statis di `ExecDashboard.vue`.
- **[P2–P3]** Tambahkan filter lintas periode/BUMDes/Kecamatan, ekspor Paket Laporan Eksekutif (PDF/Excel), serta endpoint API `/api/v1/` (Sanctum) untuk sinkronisasi unit eksternal (`tipe = 'external'`).

---

## 13. Risiko dan Potensi Permasalahan

1. **Risiko Integritas Data Saat Migrasi ke Multi-BUMDes:** Data eksisting (`nasabah`, `pelanggan_wifi`, `kp_*`, `pb_*`) saat ini belum memiliki `bumdes_id` (dan sebagian tanpa `unit_id`). Jika migrasi tidak di-backfill ke record default *"BUMDesa Dammar Wulan"* beserta masing-masing `unit_id`, data lama bisa tersembunyi akibat filter scope multi-tenant.
2. **Risiko Kebocoran Data & Akses Tidak Sah (Sebelum Fase 1):** Selama `RoleMiddleware`, `/register`, dan unit Perdagangan Besar belum diperbaiki, pengguna yang sudah login di satu unit berpotensi memanipulasi data unit lain atau CMS pusat.
3. **Risiko Degradasi Performa pada Rekalkulasi Sinkron:** Pola `syncAndRecalculate()` di `KpCashFlow` dan `PbTransaksiLakuPandai` yang berjalan di request `GET` akan melambat tajam jika transaksi mencapai ribuan baris. Rekalkulasi harus dipindah ke event mutasi (atau queued job) dan dibatasi dalam DB transaction.
4. **Risiko Ketidaksinkronan Angka Keuangan Antar Unit:** Tanpa pembakuan metode akuntansi (*cash basis vs accrual basis*) dan definisi "Omzet vs Fee Jasa" (contoh: di Perdagangan Besar Laku Pandai/PPOB, perputaran uang nasabah Rp 2.000.000 berbeda dengan *Pendapatan Jasa Agen* Rp 13.500), penggabungan langsung ke Dashboard Eksekutif dapat menggelembungkan total pendapatan BUMDes secara keliru.
5. **Risiko Adopsi Pengelola Desa:** Pengurus BUMDes desa bisa kesulitan jika langsung dihadapkan pada input akuntansi debit-kredit murni; karena itu modul akuntansi di Fase 4 harus tetap memakai antarmuka kasir/formulir sederhana per unit di depan, sementara jurnal debit-kredit dibentuk otomatis di belakang layar.
6. **Risiko Deployment Shared Hosting (`cpanel.yml`):** Saat ini `.cpanel.yml` hanya menyalin folder `public/*` dan menjalankan `php artisan optimize:clear`, belum mengeksekusi `php artisan migrate --force` maupun `php artisan storage:link`. Di lingkungan cPanel, hal ini dapat menyebabkan error 500 atau gambar/dokumen tidak terbaca setelah pembaruan skema database.

---

## 14. Kesimpulan dan Rekomendasi Tahap Berikutnya

### Kesimpulan Objektif
- **Sejauh mana aplikasi sudah dikembangkan:** Aplikasi sudah matang secara operasional harian untuk 1 BUMDes (*Dammar Wulan*) pada 4 unit usaha (Simpan Pinjam, WiFi, Ketahanan Pangan Hewani, dan Perdagangan Besar) beserta Portal Berita & CMS publik.
- **Yang sudah benar-benar berfungsi:** Seluruh alur CRUD operasional inti di Simpan Pinjam, WiFi (termasuk peta Leaflet dan tagihan gelombang), Ketahanan Pangan Hewani, Perdagangan Besar, dan CMS Berita/Portal.
- **Yang masih parsial / belum tersedia:** Dashboard Eksekutif baru membaca Simpan Pinjam; Ketahanan Pangan Nabati masih minimal; file `ketahanan pangan/Dashboard.vue` adalah tampilan dummy lama; dan **seluruh modul Instrumen Monitoring Administrasi BUMDes (Legalitas, Surat/Tamu/Notulen, SDM, Document Vault, Skor 1–5, Pemeringkatan 2025, Temuan/Rekomendasi, serta Neraca/CaLK/LPJ Tahunan) belum tersedia**.
- **Yang wajib diperbaiki sebelum menambah fitur:** Tutup celah keamanan otorisasi (`RoleMiddleware`, Perdagangan Besar, `/register`, hardcoded PIN `123456`), perbaiki bug `nasabah.unit_id` dan `HandleInertiaRequests`, dan bentuk struktur tenant `bumdes` + wilayah agar seluruh fitur baru langsung mendukung arsitektur multi-BUMDes tanpa rework.

### Rekomendasi Tahap Berikutnya
Sebelum menulis kode pada Fase 1, tim pengembang dan pemangku kepentingan disarankan menyepakati **3 keputusan desain** berikut:
1. **Lingkup Tenant Awal:** Apakah deployment berikutnya langsung melayani banyak BUMDes dalam satu kecamatan (mis. Kecamatan Sampang) secara *multi-tenant*, atau difokuskan terlebih dahulu pada 1 BUMDes dengan struktur siap-ekspansi?
2. **Standar Pengakuan Pendapatan Unit:** Menetapkan bahwa KPI *Pendapatan Usaha* pada Dashboard Eksekutif untuk unit keagenan (Perdagangan Besar & WiFi) dihitung dari **Pendapatan Jasa/Bagi Hasil BUMDes** (bukan total nominal titipan/volume transaksi warga).
3. **Persetujuan Eksekusi Fase 1:** Memberikan persetujuan untuk memulai **Fase 1 (Security & Authorization Hardening + Skema `bumdes` & Wilayah)** secara bertahap dengan disertai pengujian otomatis (*feature tests*) untuk setiap celah otorisasi yang diperbaiki.
