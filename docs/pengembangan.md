# MASTER PROMPT: PENGEMBANGAN DASHBOARD EKSEKUTIF BUMDes DAMMAR WULAN

# BAGIAN 1. ATURAN WAJIB PERLINDUNGAN KODE DAN DATA EXISTING

**PRIORITAS TERTINGGI: JANGAN MERUSAK FITUR, KODE, DAN DATA YANG SUDAH ADA.**

Aplikasi BUMDesa Dammar Wulan telah memiliki empat unit usaha yang berjalan dan sudah menyimpan data asli. Oleh karena itu, pengembangan Dashboard Eksekutif harus menggunakan pendekatan non-destruktif.

## 1.1. Modul yang wajib dilindungi

Empat unit usaha berikut sudah berjalan dan tidak boleh dibangun ulang:

1. Simpan Pinjam.
2. WiFi.
3. Ketahanan Pangan (Hewani dan Nabati).
4. Perdagangan Besar.

**DILARANG:**
- Membangun ulang modul operasional yang sudah tersedia.
- Menghapus atau mengganti fungsi yang sudah berjalan.
- Mengubah alur transaksi.
- Mengubah fungsi CRUD existing.
- Mengubah controller, model, service, dan komponen frontend existing tanpa alasan yang benar-benar diperlukan.
- Mengubah struktur tabel database existing secara destruktif.
- Menghapus atau mengganti nama kolom.
- Mengubah relasi database yang sudah berjalan.
- Menghapus, menimpa, atau mereset data transaksi.
- Mengganti data asli dengan data dummy.
- Mengubah konfigurasi koneksi database dan lokasi penyimpanan data tanpa persetujuan.

## 1.2. Prinsip integrasi read-only

Dashboard Eksekutif harus membaca dan mengagregasikan data dari empat unit usaha.

Ketentuannya:
- Gunakan data aktual dari database.
- Prioritaskan model, relasi, query, dan service yang sudah tersedia.
- Jangan melakukan INSERT, UPDATE, atau DELETE terhadap tabel operasional hanya untuk menampilkan informasi dashboard.
- Perhitungan KPI dilakukan pada lapisan agregasi dashboard.
- Jangan menulis ulang histori transaksi.
- Jangan melakukan rekalkulasi yang mengubah data operasional.
- Jika data belum tersedia, tampilkan status "Data Belum Tersedia".

Prioritaskan pembuatan controller, service, query, dan komponen dashboard baru secara terpisah.

## 1.3. Backup sebelum pengembangan

Sebelum mengubah kode atau database:

1. Periksa kondisi Git repository.
2. Identifikasi perubahan kode yang belum di-commit.
3. Jangan menghapus atau menimpa pekerjaan yang belum di-commit.
4. Buat backup database lengkap, termasuk struktur tabel dan seluruh data.
5. Simpan backup di lokasi terpisah dari database aktif.
6. Pastikan file backup tersedia dan valid.
7. Catat jumlah record pada tabel-tabel operasional penting.
8. Lindungi file upload dan dokumen yang sudah tersimpan.
9. Catat konfigurasi aplikasi yang diperlukan untuk pemulihan.

Jangan menganggap backup berhasil hanya karena perintah backup selesai dijalankan. Pastikan backup dapat dibaca dan dipulihkan.

## 1.4. Larangan perintah destruktif

Jangan menjalankan perintah berikut selama pengembangan:

- `php artisan migrate:fresh`
- `php artisan migrate:refresh`
- `php artisan db:wipe`
- Truncate tabel operasional.
- Penghapusan tabel existing.
- Penghapusan kolom existing.
- Seeding yang berpotensi menimpa data asli.
- Reset database dalam bentuk apa pun.

Jika dashboard membutuhkan tabel tambahan, buat migration baru yang bersifat additive, yaitu menambahkan tabel atau struktur baru tanpa menghapus maupun merusak struktur existing.

Setiap migration wajib diperiksa sebelum dijalankan.

## 1.5. Pemisahan kode dashboard

Prioritaskan pengembangan secara terisolasi menggunakan:

- Controller khusus dashboard.
- Service agregasi data.
- Query khusus dashboard.
- Komponen Vue khusus dashboard.
- Tabel baru untuk administrasi dan monitoring apabila diperlukan.
- Route baru yang tidak mengganggu route operasional.

Jangan memindahkan atau menulis ulang kode modul operasional hanya demi menyesuaikan kebutuhan dashboard.

## 1.6. Persetujuan perubahan berisiko

Jika pengembangan membutuhkan perubahan pada database, model, relasi, controller operasional, service operasional, fungsi transaksi, atau proses penyimpanan data, jangan langsung melakukannya.

Buat laporan terlebih dahulu yang menjelaskan:

1. Alasan perubahan diperlukan.
2. File atau tabel yang terdampak.
3. Risiko terhadap sistem existing.
4. Alternatif solusi tanpa mengubah sistem existing.
5. Rencana backup dan pemulihan.

Tunggu persetujuan sebelum melakukan perubahan berisiko.

## 1.7. Validasi setelah pengembangan

Setelah implementasi:

- Pastikan seluruh halaman empat unit usaha masih dapat dibuka.
- Pastikan seluruh fungsi transaksi tetap berjalan.
- Pastikan data sebelum dan sesudah pengembangan tetap sama.
- Bandingkan jumlah record pada tabel penting.
- Periksa sampel data transaksi.
- Pastikan dashboard hanya membaca data operasional.
- Periksa error Laravel dan browser.
- Uji hak akses dan keamanan.

**Prinsip utama: MENGINTEGRASIKAN, BUKAN MENGGANTI. MENAMBAHKAN, BUKAN MERUSAK. MEMBACA DATA, BUKAN MENGUBAH DATA EXISTING.**

Jika terdapat konflik antara kebutuhan dashboard dan keamanan sistem existing, prioritaskan keamanan sistem existing.

---

# BAGIAN 2. TUJUAN PENGEMBANGAN

Kembangkan halaman **Dashboard Eksekutif** pada aplikasi BUMDesa Dammar Wulan, Desa Ciwuni, sebagai pusat informasi, pemantauan, evaluasi, dan pengambilan keputusan bagi pengelola BUMDes.

Dashboard harus mengintegrasikan informasi dari seluruh unit usaha, laporan keuangan dan pembukuan, serta administrasi kelembagaan BUMDes dalam satu halaman yang terstruktur.

Dashboard bukan aplikasi baru dan bukan pengganti halaman operasional yang sudah tersedia.

Fokus pengembangan adalah:
1. Mengintegrasikan data aktual dari empat unit usaha.
2. Menyajikan ringkasan kinerja seluruh unit.
3. Menyajikan kondisi keuangan BUMDes.
4. Memantau kelengkapan administrasi.
5. Menyajikan hasil monitoring dan evaluasi.
6. Memantau tindak lanjut temuan dan rekomendasi.

# BAGIAN 3. KONTEKS DAN BATASAN SISTEM

Gunakan kondisi aplikasi yang sudah tersedia sebagai dasar pengembangan.

**Identitas sistem:**
- Nama BUMDes: BUMDesa Dammar Wulan.
- Desa: Ciwuni.
- Sistem: Single BUMDes, bukan platform multi-BUMDes.
- Backend: Laravel 13.
- Frontend: Vue 3 Composition API.
- Integrasi: Inertia.js.
- Styling: Tailwind CSS.
- Visualisasi: Chart.js.
- Database: MySQL.

Ketentuan:
1. Jangan membuat fitur multi-BUMDes.
2. Jangan membuat pemilihan BUMDes.
3. Jangan membuat data dummy.
4. Gunakan data aktual.
5. Periksa struktur database sebelum membuat query.
6. Jangan membuat tabel atau kolom duplikat.
7. Pertahankan desain aplikasi yang sudah ada.
8. Pastikan seluruh indikator memiliki sumber data yang jelas.
9. Jangan mengorbankan stabilitas modul existing demi fitur dashboard.

# BAGIAN 4. STRUKTUR UTAMA DASHBOARD EKSEKUTIF

Dashboard Eksekutif memiliki enam bagian utama.

## A. RINGKASAN EKSEKUTIF BUMDes

Bagian ini menjadi tampilan pertama ketika pengguna membuka Dashboard Eksekutif.

Tampilkan indikator utama dalam bentuk KPI Cards:

1. **Total Unit Usaha**
   - Jumlah unit usaha aktif.
   - Status operasional masing-masing unit.

2. **Total Pendapatan**
   - Akumulasi pendapatan BUMDes dari seluruh unit usaha.
   - Mengikuti periode yang dipilih.

3. **Total Pengeluaran**
   - Akumulasi biaya operasional dan pengeluaran usaha.

4. **Laba/Rugi**
   - Selisih pendapatan dan beban berdasarkan metode pencatatan yang digunakan.

5. **Saldo Kas dan Bank**
   - Posisi kas dan rekening bank berdasarkan data pembukuan yang tersedia.

6. **Kelengkapan Administrasi**
   - Persentase kelengkapan dokumen administrasi BUMDes.

Tambahkan:
- Periode laporan.
- Tanggal pembaruan data terakhir.
- Perbandingan dengan periode sebelumnya jika data tersedia.

Jangan menyamakan nilai transaksi, perputaran dana, piutang, tabungan, atau dana titipan dengan pendapatan BUMDes.

## B. MONITORING KINERJA UNIT USAHA

Tampilkan ringkasan seluruh unit usaha dalam bentuk kartu atau panel dengan indikator sesuai karakteristik masing-masing.

### 1. Unit Simpan Pinjam

Ambil data dari modul existing secara read-only.

Indikator:
- Jumlah nasabah.
- Total simpanan.
- Total pinjaman yang disalurkan.
- Total piutang berjalan.
- Jumlah pinjaman aktif.
- Jumlah pinjaman menunggak.
- Kredit bermasalah.
- Total angsuran yang diterima.
- Perkembangan transaksi simpanan dan pinjaman.

Visualisasi:
- Grafik perkembangan simpanan dan pinjaman.
- Grafik pembayaran angsuran.
- Komposisi status pinjaman.

### 2. Unit WiFi

Ambil data dari modul WiFi existing secara read-only.

Indikator:
- Jumlah pelanggan aktif.
- Jumlah pelanggan tidak aktif.
- Jumlah pemasangan baru.
- Total pembayaran pelanggan.
- Pendapatan layanan.
- Pengeluaran operasional.
- Piutang pelanggan apabila tersedia.
- Status pembayaran pelanggan.

Visualisasi:
- Grafik pertumbuhan pelanggan.
- Grafik penerimaan pembayaran bulanan.
- Perbandingan pendapatan dan pengeluaran.

Pisahkan penerimaan bruto dari bagian pendapatan yang benar-benar menjadi hak BUMDes apabila terdapat kerja sama dengan penyedia layanan.

### 3. Unit Ketahanan Pangan

Integrasikan data dari Ketahanan Pangan Hewani dan Nabati secara read-only.

Indikator:
- Jenis kegiatan atau komoditas.
- Jumlah produksi atau stok.
- Total penjualan.
- Total pendapatan.
- Total biaya operasional.
- Laba/rugi jika dapat dihitung.
- Status perkembangan kegiatan.

Visualisasi:
- Grafik produksi atau stok.
- Grafik penjualan.
- Grafik pendapatan dan biaya.
- Ringkasan perkembangan usaha hewani dan nabati.

Sesuaikan indikator dengan data yang benar-benar tersedia. Jangan mengarang angka untuk melengkapi tampilan.

### 4. Unit Perdagangan Besar

Ambil data dari modul Perdagangan Besar existing secara read-only.

Indikator:
- Jumlah transaksi.
- Jumlah produk atau layanan.
- Total nilai penjualan.
- Total pembelian.
- Total biaya operasional.
- Pendapatan atau margin yang menjadi hak BUMDes.
- Status transaksi.

Visualisasi:
- Grafik perkembangan penjualan.
- Grafik pembelian dan penjualan.
- Ringkasan performa perdagangan.

Khusus transaksi PPOB atau transaksi perantara, jangan menghitung seluruh nilai pembayaran pelanggan sebagai pendapatan BUMDes. Gunakan komisi, biaya layanan, atau margin yang benar-benar menjadi hak BUMDes.

## C. LAPORAN KEUANGAN DAN PEMBUKUAN BUMDes

Buat bagian konsolidasi keuangan yang menyajikan kondisi keuangan BUMDes secara keseluruhan.

Informasi:
1. Pendapatan per unit usaha.
2. Pengeluaran per unit usaha.
3. Total pendapatan BUMDes.
4. Total pengeluaran BUMDes.
5. Laba/rugi setiap unit.
6. Laba/rugi konsolidasi.
7. Saldo kas.
8. Saldo bank.
9. Piutang usaha.
10. Utang usaha.

Visualisasi:
- Grafik pendapatan dan pengeluaran bulanan.
- Grafik kontribusi pendapatan setiap unit.
- Grafik perkembangan laba/rugi.
- Grafik arus kas masuk dan keluar.

Buat tabel rekapitulasi:

| Unit Usaha | Pendapatan | Pengeluaran | Laba/Rugi |
|---|---:|---:|---:|
| Simpan Pinjam | Data aktual | Data aktual | Hasil perhitungan |
| WiFi | Data aktual | Data aktual | Hasil perhitungan |
| Ketahanan Pangan | Data aktual | Data aktual | Hasil perhitungan |
| Perdagangan Besar | Data aktual | Data aktual | Hasil perhitungan |
| Total BUMDes | Konsolidasi | Konsolidasi | Konsolidasi |

**Ketentuan akuntansi:**

Apabila sistem pembukuan belum memiliki pencatatan yang cukup untuk menghasilkan laporan konsolidasi, jangan membuat angka seolah-olah sudah tersedia.

Identifikasi terlebih dahulu:
- Sumber transaksi.
- Klasifikasi pendapatan.
- Klasifikasi biaya.
- Aset.
- Kewajiban.
- Modal.
- Metode pencatatan setiap unit.

Tampilkan status data yang belum tersedia dan susun kebutuhan pengembangan pembukuan secara terpisah.

Jangan mengubah transaksi existing untuk menyesuaikan format laporan baru.

## D. INSTRUMEN ADMINISTRASI BUMDes

Buat modul monitoring administrasi berdasarkan instrumen monitoring administrasi BUMDes Kecamatan Sampang.

Modul ini digunakan untuk memantau kelengkapan dokumen dan tertib administrasi BUMDes.

Bagi instrumen menjadi sembilan kelompok.

### A. Identitas BUMDes
- Informasi identitas BUMDes.
- Nama dan alamat BUMDes.
- Informasi pendirian.
- Data pengelola.
- Informasi pendukung lainnya sesuai instrumen.

### B. Legalitas dan Kelembagaan
- Peraturan Desa (Perdes).
- AD/ART.
- SK Pengurus atau Pegawai.
- Struktur organisasi.
- NPWP.
- NIB.
- Rekening bank BUMDes.

### C. Administrasi Umum
- Buku surat masuk.
- Buku surat keluar.
- Arsip dokumen.
- Buku tamu.
- Notulen rapat.
- Dokumentasi kegiatan.

### D. Administrasi Keuangan
- Buku Kas Umum (BKU).
- Buku bank.
- Buku utang dan piutang.
- Bukti transaksi.
- Laporan laba rugi.
- Laporan arus kas.
- Neraca.
- Laporan perubahan ekuitas.
- Laporan pembagian hasil usaha.
- Catatan atas Laporan Keuangan (CaLK).
- Narasi laporan tahunan.
- SPJ kegiatan usaha.
- Proposal atau analisis usaha.
- Perhitungan ROA.

### E. Administrasi Usaha
- Profil unit usaha.
- SOP kegiatan usaha.
- Catatan produksi.
- Catatan penjualan.
- Catatan stok.
- Laporan perkembangan usaha.

### F. Administrasi SDM
- Data pengurus dan karyawan.
- Kontrak kerja atau SK.
- Daftar absensi.
- Job description atau pembagian tugas.

### G. Penilaian Kinerja Administrasi

Gunakan skala penilaian 1 sampai 5:

| Skor | Kriteria |
|---|---|
| 1 | Tidak ada |
| 2 | Ada tetapi tidak lengkap |
| 3 | Cukup lengkap |
| 4 | Lengkap |
| 5 | Sangat lengkap dan tertib |

Penilaian mencakup lima aspek:
- Legalitas.
- Administrasi umum.
- Administrasi keuangan.
- Administrasi usaha.
- Administrasi SDM.

Hitung nilai setiap aspek dan nilai keseluruhan berdasarkan data penilaian yang diinput.

### H. Progres Pemutakhiran Profil dan Pemeringkatan BUMDes Tahun 2025
- Status pemutakhiran profil BUMDes.
- Kelengkapan data profil.
- Status pemeringkatan.
- Catatan progres.
- Dokumen pendukung.

### I. Temuan dan Rekomendasi
- Catatan temuan monitoring.
- Aspek yang perlu diperbaiki.
- Rekomendasi perbaikan.
- Penanggung jawab tindak lanjut.
- Target penyelesaian.
- Status penyelesaian.

**Fitur modul administrasi:**
1. Input dan pembaruan data administrasi.
2. Upload dokumen pendukung.
3. Status dokumen: Belum Ada, Belum Lengkap, Lengkap, dan Perlu Diperbarui.
4. Penilaian administrasi skala 1-5.
5. Riwayat monitoring.
6. Catatan temuan.
7. Rekomendasi perbaikan.
8. Status tindak lanjut.
9. Tanggal pemeriksaan dan identitas pemeriksa.
10. Cetak atau ekspor hasil monitoring.

Dokumen harus disimpan menggunakan private storage dan hanya dapat diakses oleh pengguna yang memiliki hak akses.

Jangan menyimpan dokumen sensitif di folder public tanpa perlindungan akses.

Modul administrasi merupakan fitur baru dan harus dibuat secara terpisah dari modul operasional empat unit usaha.

## E. MONITORING DAN EVALUASI BUMDes

Buat bagian evaluasi yang menggabungkan hasil monitoring unit usaha, keuangan, dan administrasi.

Tampilkan:
1. Skor kinerja administrasi.
2. Skor kelengkapan legalitas.
3. Kondisi administrasi keuangan.
4. Kondisi administrasi usaha.
5. Kondisi administrasi SDM.
6. Kinerja masing-masing unit usaha.
7. Perkembangan keuangan.
8. Temuan monitoring.
9. Rekomendasi perbaikan.

Sediakan:
- Grafik radar penilaian lima aspek administrasi.
- Grafik tren hasil monitoring antarperiode.
- Ringkasan temuan.
- Daftar rekomendasi yang belum diselesaikan.
- Riwayat monitoring sebelumnya.

Gunakan indikator visual yang konsisten untuk membedakan kondisi baik, perlu perhatian, dan perlu perbaikan.

## F. TINDAK LANJUT DAN REKOMENDASI

Buat bagian untuk memantau pekerjaan yang harus diselesaikan pengelola BUMDes.

Tampilkan:
- Dokumen administrasi yang belum tersedia.
- Dokumen yang belum lengkap.
- Dokumen yang perlu diperbarui.
- Temuan monitoring yang belum ditindaklanjuti.
- Rekomendasi yang belum selesai.
- Unit usaha yang memiliki permasalahan.
- Target penyelesaian.
- Penanggung jawab.

Status tindak lanjut:
- Belum Dikerjakan.
- Dalam Proses.
- Selesai.

Bagian ini harus membantu pengelola menentukan prioritas pekerjaan.

# BAGIAN 5. FILTER DAN NAVIGASI DASHBOARD

Sediakan filter periode:
- Bulanan.
- Triwulanan.
- Tahunan.
- Rentang tanggal.

Filter harus memengaruhi seluruh KPI, grafik, tabel, dan ringkasan yang relevan.

Untuk data yang tidak terikat periode transaksi, seperti legalitas dan identitas BUMDes, tampilkan status terkini.

Sediakan navigasi atau tautan menuju modul sumber agar pengguna dapat membuka detail data dari setiap ringkasan dashboard.

Pastikan navigasi tidak mengubah alur operasional existing.

# BAGIAN 6. KETENTUAN DESAIN UI/UX

Gunakan desain dashboard eksekutif yang modern, profesional, bersih, dan mudah dipahami.

Ketentuan:
- Pertahankan identitas visual aplikasi yang sudah ada.
- Gunakan layout konsisten dengan PortalLayout.
- Gunakan KPI Cards untuk indikator utama.
- Gunakan Chart.js untuk visualisasi.
- Gunakan tabel untuk rekapitulasi.
- Gunakan badge untuk status.
- Gunakan ikon yang relevan.
- Pastikan responsif pada desktop, tablet, dan mobile.
- Hindari tampilan terlalu padat.
- Prioritaskan informasi penting bagi pengambilan keputusan.

Urutan tampilan:

1. Header Dashboard dan filter periode.
2. Ringkasan Eksekutif BUMDes.
3. Monitoring Kinerja Unit Usaha.
4. Laporan Keuangan dan Pembukuan.
5. Monitoring Administrasi BUMDes.
6. Monitoring dan Evaluasi.
7. Tindak Lanjut dan Rekomendasi.

# BAGIAN 7. ARSITEKTUR DAN INTEGRASI DATA

Sebelum melakukan perubahan, periksa:

1. `ExecDashboardController.php`
2. `ExecDashboard.vue`
3. `PortalLayout.vue`
4. `routes/web.php`
5. Model, migration, relasi, service, dan controller setiap unit usaha.

Identifikasi:
- Sumber data setiap unit.
- Tabel yang menyimpan transaksi.
- Relasi antartabel.
- Indikator yang dapat dihitung.
- Data yang belum tersedia.
- Potensi penghitungan ganda.

Gunakan pendekatan service atau adapter untuk mengintegrasikan data setiap unit usaha agar controller dashboard tidak terlalu kompleks.

Pisahkan tanggung jawab:
- Pengambilan data unit usaha.
- Perhitungan indikator keuangan.
- Perhitungan kelengkapan administrasi.
- Perhitungan penilaian monitoring.
- Penyajian data dashboard.

Pastikan query efisien dan hindari N+1 query.

Gunakan validasi, otorisasi, dan pembatasan akses sesuai role pengguna.

# BAGIAN 8. TAHAPAN PENGERJAAN

Kerjakan secara bertahap. Jangan langsung mengimplementasikan seluruh fitur sekaligus.

## Tahap 0: Audit dan Perlindungan Sistem

Sebelum coding:
- Audit struktur repository.
- Audit database.
- Periksa Git status.
- Identifikasi seluruh modul existing.
- Buat dan validasi backup database.
- Catat jumlah record tabel penting.
- Identifikasi file dan data yang berisiko terdampak.
- Susun rencana perubahan tanpa mengganggu sistem existing.

Berikan laporan hasil audit sebelum melanjutkan.

## Tahap 1: Integrasi Data Unit Usaha

- Integrasikan ringkasan Simpan Pinjam.
- Integrasikan ringkasan WiFi.
- Integrasikan ringkasan Ketahanan Pangan.
- Integrasikan ringkasan Perdagangan Besar.
- Tampilkan seluruh unit dalam dashboard.
- Gunakan pendekatan read-only.
- Jangan mengubah modul operasional.

## Tahap 2: Konsolidasi Laporan Keuangan

- Identifikasi sumber transaksi keuangan.
- Tentukan klasifikasi pendapatan dan pengeluaran.
- Integrasikan laporan setiap unit.
- Buat ringkasan keuangan konsolidasi.
- Validasi perhitungan agar tidak terjadi penghitungan ganda.
- Jangan mengubah data transaksi existing.

## Tahap 3: Modul Administrasi BUMDes

- Buat struktur data administrasi.
- Buat pengelolaan dokumen.
- Implementasikan instrumen administrasi A-I.
- Buat penilaian kelengkapan administrasi.
- Buat riwayat monitoring.

## Tahap 4: Monitoring dan Evaluasi

- Buat penilaian lima aspek administrasi.
- Buat pencatatan temuan.
- Buat rekomendasi.
- Buat tindak lanjut.
- Buat riwayat evaluasi.

## Tahap 5: Integrasi Dashboard Eksekutif

- Integrasikan seluruh komponen.
- Buat grafik dan tabel.
- Implementasikan filter periode.
- Tambahkan navigasi ke detail modul.
- Pastikan informasi aktual dan konsisten.

## Tahap 6: Pengujian dan Validasi

- Uji seluruh sumber data.
- Uji perhitungan KPI.
- Uji filter periode.
- Uji hak akses.
- Uji upload dan akses dokumen.
- Uji tampilan responsif.
- Uji seluruh fitur operasional existing.
- Bandingkan data sebelum dan sesudah pengembangan.
- Pastikan tidak ada record yang hilang atau berubah.

# BAGIAN 9. OUTPUT YANG DIHARAPKAN

Hasil akhir pengembangan adalah Dashboard Eksekutif BUMDesa Dammar Wulan yang mampu memberikan gambaran menyeluruh mengenai:

1. Kondisi dan kinerja seluruh unit usaha.
2. Kondisi keuangan BUMDes.
3. Kelengkapan administrasi dan legalitas.
4. Hasil penilaian administrasi.
5. Hasil monitoring dan evaluasi.
6. Temuan serta rekomendasi perbaikan.
7. Progres tindak lanjut pengelola BUMDes.

Dashboard harus menjadi pusat informasi manajemen BUMDes yang terintegrasi, akurat, dan dapat digunakan sebagai dasar pengambilan keputusan.

# BAGIAN 10. INSTRUKSI EKSEKUSI UNTUK AI CODING AGENT

Jangan langsung mengubah seluruh aplikasi sekaligus.

Mulai dengan audit kode dan database yang sudah ada.

Setelah audit, buat laporan singkat yang berisi:

1. Struktur modul yang ditemukan.
2. Sumber data setiap unit.
3. Data yang sudah tersedia.
4. Data yang belum tersedia.
5. File yang akan dibuat.
6. File existing yang perlu disentuh beserta alasannya.
7. Risiko perubahan.
8. Hasil backup.
9. Rencana pengembangan yang paling aman.

**Jangan mulai implementasi sebelum audit dan backup selesai.**

Prioritas pertama adalah integrasi data empat unit usaha ke Dashboard Eksekutif dengan pendekatan read-only.

Jangan membangun ulang Simpan Pinjam, WiFi, Ketahanan Pangan, atau Perdagangan Besar.

Jika perubahan pada modul existing benar-benar tidak dapat dihindari, hentikan pekerjaan pada bagian tersebut dan minta persetujuan terlebih dahulu.

Setelah Tahap 1 selesai, laporkan:
- File yang dibuat atau diubah.
- Sumber data yang berhasil diintegrasikan.
- Indikator yang berhasil ditampilkan.
- Hasil pengujian.
- Bukti bahwa data operasional tidak berubah.

Lanjutkan tahap berikutnya hanya setelah hasil tahap sebelumnya tervalidasi.

**KEBERHASILAN PENGEMBANGAN DIUKUR DARI DASHBOARD YANG BERHASIL TERINTEGRASI TANPA MERUSAK KODE, FITUR, DAN DATA ASLI YANG SUDAH BERJALAN.**