<?php

namespace App\Services\Finance;

use App\Models\Finance\AccAccount;
use App\Models\Finance\AccCashAccount;
use App\Models\Finance\AccCategory;
use App\Models\Finance\AccPadPolicy;
use Illuminate\Support\Facades\DB;

class AccountingSetupService
{
    /**
     * Inisialisasi idempoten Bagan Akun, Kategori Awal, Rekening Kas/Bank,
     * dan Kebijakan PAD Desa 10% (sesuai format referensi Excel).
     */
    public function ensureDefaultsInitialized(?int $userId = null): void
    {
        DB::transaction(function () use ($userId) {
            if (AccAccount::count() === 0) {
                $this->seedAccounts();
            }

            if (AccCategory::count() === 0) {
                $this->seedCategories();
            }

            if (AccCashAccount::count() === 0) {
                $this->seedCashAccounts();
            }

            if (AccPadPolicy::count() === 0) {
                AccPadPolicy::create([
                    'nama_kebijakan' => 'Alokasi PAD Desa 10% (Default Referensi Pembukuan)',
                    'persentase_pad' => 10.00,
                    'dasar_perhitungan' => 'laba_kotor',
                    'batas_minimum_nol' => false,
                    'berlaku_mulai' => now()->startOfYear()->toDateString(),
                    'nomor_keputusan' => 'Perlu Konfirmasi Pengurus',
                    'is_active' => true,
                    'catatan' => 'Sesuai arahan kebijakan awal: 10% dari laba kotor per bulan; bila rugi tetap ditampilkan dan diberi tanda verifikasi.',
                    'updated_by' => $userId,
                ]);
            }
        });
    }

    private function seedAccounts(): void
    {
        $rows = [
            // Aktiva
            ['kode_akun' => '1101', 'nama_akun' => 'Kas Tunai BUMDes', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'kas', 'normal_saldo' => 'debit', 'is_kas_bank' => true, 'urutan' => 10],
            ['kode_akun' => '1102', 'nama_akun' => 'Rekening Bank BUMDes', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'bank', 'normal_saldo' => 'debit', 'is_kas_bank' => true, 'urutan' => 20],
            ['kode_akun' => '1201', 'nama_akun' => 'Piutang Usaha & Kas Bon', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'piutang', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 30],
            ['kode_akun' => '1301', 'nama_akun' => 'Persediaan Barang & Pakan', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'persediaan', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 40],
            ['kode_akun' => '1401', 'nama_akun' => 'Biaya Dibayar Dimuka', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'biaya_dimuka', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 50],
            ['kode_akun' => '1501', 'nama_akun' => 'Inventaris & Peralatan Tetap', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'aktiva_tetap', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 60],
            ['kode_akun' => '1502', 'nama_akun' => 'Tanah & Bangunan Usaha', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'aktiva_tetap', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 65],
            ['kode_akun' => '1599', 'nama_akun' => 'Akumulasi Penyusutan / Amortisasi', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'aktiva_tetap', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 70],
            ['kode_akun' => '1601', 'nama_akun' => 'Aktiva Lain-lain Historis', 'kelompok_besar' => 'aktiva', 'sub_kelompok' => 'aktiva_lainnya', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 80],

            // Kewajiban
            ['kode_akun' => '2101', 'nama_akun' => 'Hutang Bank', 'kelompok_besar' => 'kewajiban', 'sub_kelompok' => 'hutang', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 90],
            ['kode_akun' => '2102', 'nama_akun' => 'Hutang Pihak Ketiga & Lainnya', 'kelompok_besar' => 'kewajiban', 'sub_kelompok' => 'hutang', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 95],
            ['kode_akun' => '2201', 'nama_akun' => 'Deposit & Titipan Mitra/Nasabah', 'kelompok_besar' => 'kewajiban', 'sub_kelompok' => 'titipan', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 100],

            // Ekuitas / Modal
            ['kode_akun' => '3101', 'nama_akun' => 'Penyertaan Modal Desa', 'kelompok_besar' => 'ekuitas', 'sub_kelompok' => 'modal_desa', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 110],
            ['kode_akun' => '3102', 'nama_akun' => 'Modal Pihak Ketiga & Hibah', 'kelompok_besar' => 'ekuitas', 'sub_kelompok' => 'modal_desa', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 115],
            ['kode_akun' => '3201', 'nama_akun' => 'Surplus / Defisit Ditahan', 'kelompok_besar' => 'ekuitas', 'sub_kelompok' => 'surplus_ditahan', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 120],

            // Pendapatan
            ['kode_akun' => '4101', 'nama_akun' => 'Pendapatan Unit Simpan Pinjam', 'kelompok_besar' => 'pendapatan', 'sub_kelompok' => 'pendapatan_unit', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 200],
            ['kode_akun' => '4102', 'nama_akun' => 'Pendapatan Unit Internet / WiFi', 'kelompok_besar' => 'pendapatan', 'sub_kelompok' => 'pendapatan_unit', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 210],
            ['kode_akun' => '4103', 'nama_akun' => 'Pendapatan Unit Ketahanan Pangan (Telur & Padi)', 'kelompok_besar' => 'pendapatan', 'sub_kelompok' => 'pendapatan_unit', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 220],
            ['kode_akun' => '4104', 'nama_akun' => 'Pendapatan Unit Perdagangan Besar / Laku Pandai', 'kelompok_besar' => 'pendapatan', 'sub_kelompok' => 'pendapatan_unit', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 230],
            ['kode_akun' => '4105', 'nama_akun' => 'Pendapatan Unit Usaha Lainnya', 'kelompok_besar' => 'pendapatan', 'sub_kelompok' => 'pendapatan_unit', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 240],
            ['kode_akun' => '4109', 'nama_akun' => 'Pendapatan Lain-lain', 'kelompok_besar' => 'pendapatan', 'sub_kelompok' => 'pendapatan_unit', 'normal_saldo' => 'kredit', 'is_kas_bank' => false, 'urutan' => 250],

            // Beban Operasional (1.3 di Excel)
            ['kode_akun' => '5101', 'nama_akun' => 'Tunjangan Penasihat', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 300],
            ['kode_akun' => '5102', 'nama_akun' => 'Tunjangan Pengawas', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 310],
            ['kode_akun' => '5103', 'nama_akun' => 'Gaji Direktur', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 320],
            ['kode_akun' => '5104', 'nama_akun' => 'Gaji Sekretaris', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 330],
            ['kode_akun' => '5105', 'nama_akun' => 'Gaji Bendahara', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 340],
            ['kode_akun' => '5106', 'nama_akun' => 'Konsumsi Rapat & Operasional', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 350],
            ['kode_akun' => '5107', 'nama_akun' => 'Dinas Luar & Perjalanan', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 360],
            ['kode_akun' => '5108', 'nama_akun' => 'Perawatan & Pemeliharaan', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 370],
            ['kode_akun' => '5109', 'nama_akun' => 'Pajak & Administrasi Bank', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 380],
            ['kode_akun' => '5110', 'nama_akun' => 'Biaya Operasional Usaha (Pakan, Tenaga, Kesehatan, Lainnya)', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'biaya_operasional', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 390],

            // Perlengkapan (1.4 di Excel)
            ['kode_akun' => '5201', 'nama_akun' => 'Perlengkapan - ATK', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'perlengkapan', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 400],
            ['kode_akun' => '5202', 'nama_akun' => 'Perlengkapan - Alat Kebersihan', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'perlengkapan', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 410],
            ['kode_akun' => '5209', 'nama_akun' => 'Perlengkapan Lainnya', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'perlengkapan', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 420],

            // Peralatan Non-Aset (1.5 di Excel jika tidak dikapitalisasi)
            ['kode_akun' => '5301', 'nama_akun' => 'Peralatan Usaha (Non-Aset Tetap)', 'kelompok_besar' => 'beban', 'sub_kelompok' => 'peralatan', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 450],

            // Alokasi PAD
            ['kode_akun' => '6101', 'nama_akun' => 'Alokasi / Penyetoran PAD Desa', 'kelompok_besar' => 'alokasi', 'sub_kelompok' => 'pad', 'normal_saldo' => 'debit', 'is_kas_bank' => false, 'urutan' => 500],
        ];

        $now = now();
        foreach ($rows as &$r) {
            $r['is_active'] = true;
            $r['created_at'] = $now;
            $r['updated_at'] = $now;
        }
        AccAccount::insert($rows);
    }

    private function seedCategories(): void
    {
        $accounts = AccAccount::pluck('id', 'kode_akun');

        $cats = [
            // 4.2 Kategori Pendapatan + Non-Laba (Titipan & Modal)
            ['kode_kategori' => 'INC-SP', 'nama_kategori' => 'Pendapatan Simpan Pinjam', 'jenis' => 'pendapatan', 'kode_akun' => '4101', 'unit_slug' => 'simpan-pinjam', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 10],
            ['kode_kategori' => 'INC-WIFI', 'nama_kategori' => 'Pendapatan WiFi / Internet', 'jenis' => 'pendapatan', 'kode_akun' => '4102', 'unit_slug' => 'wifi', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 20],
            ['kode_kategori' => 'INC-KP', 'nama_kategori' => 'Pendapatan Ketahanan Pangan (Telur / Padi)', 'jenis' => 'pendapatan', 'kode_akun' => '4103', 'unit_slug' => 'ketahanan-pangan', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 30],
            ['kode_kategori' => 'INC-PB', 'nama_kategori' => 'Pendapatan Perdagangan Besar / Laku Pandai', 'jenis' => 'pendapatan', 'kode_akun' => '4104', 'unit_slug' => 'perdagangan-besar', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 40],
            ['kode_kategori' => 'INC-UNIT-OTH', 'nama_kategori' => 'Pendapatan Unit Usaha Lainnya', 'jenis' => 'pendapatan', 'kode_akun' => '4105', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 50],
            ['kode_kategori' => 'INC-OTH', 'nama_kategori' => 'Pendapatan Lainnya', 'jenis' => 'pendapatan', 'kode_akun' => '4109', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 60],
            ['kode_kategori' => 'TITIPAN-IN', 'nama_kategori' => 'Deposit atau Penerimaan Titipan', 'jenis' => 'titipan', 'kode_akun' => '2201', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'arus_kas_non_laba', 'urutan' => 70],
            ['kode_kategori' => 'MODAL-IN', 'nama_kategori' => 'Investasi atau Penyertaan Modal', 'jenis' => 'modal', 'kode_akun' => '3101', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'mutasi_ekuitas', 'urutan' => 80],

            // 4.3 Kategori Pengeluaran Operasional, Perlengkapan, Peralatan, Aset, Utang, Transfer
            ['kode_kategori' => 'EXP-OPS', 'nama_kategori' => 'Biaya Operasional', 'jenis' => 'pengeluaran', 'kode_akun' => '5110', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 110],
            ['kode_kategori' => 'EXP-PRL', 'nama_kategori' => 'Perlengkapan', 'jenis' => 'pengeluaran', 'kode_akun' => '5209', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 120],
            ['kode_kategori' => 'EXP-ATK', 'nama_kategori' => 'ATK', 'jenis' => 'pengeluaran', 'kode_akun' => '5201', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 130],
            ['kode_kategori' => 'EXP-KEB', 'nama_kategori' => 'Alat Kebersihan', 'jenis' => 'pengeluaran', 'kode_akun' => '5202', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 135],
            ['kode_kategori' => 'EXP-ALT', 'nama_kategori' => 'Peralatan (Beban)', 'jenis' => 'pengeluaran', 'kode_akun' => '5301', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 140],
            ['kode_kategori' => 'EXP-KON', 'nama_kategori' => 'Konsumsi', 'jenis' => 'pengeluaran', 'kode_akun' => '5106', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 150],
            ['kode_kategori' => 'EXP-PEN', 'nama_kategori' => 'Tunjangan Penasihat', 'jenis' => 'pengeluaran', 'kode_akun' => '5101', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 160],
            ['kode_kategori' => 'EXP-PGW', 'nama_kategori' => 'Tunjangan Pengawas', 'jenis' => 'pengeluaran', 'kode_akun' => '5102', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 170],
            ['kode_kategori' => 'EXP-DIR', 'nama_kategori' => 'Gaji Direktur', 'jenis' => 'pengeluaran', 'kode_akun' => '5103', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 180],
            ['kode_kategori' => 'EXP-SEK', 'nama_kategori' => 'Gaji Sekretaris', 'jenis' => 'pengeluaran', 'kode_akun' => '5104', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 190],
            ['kode_kategori' => 'EXP-BND', 'nama_kategori' => 'Gaji Bendahara', 'jenis' => 'pengeluaran', 'kode_akun' => '5105', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 200],
            ['kode_kategori' => 'EXP-DL', 'nama_kategori' => 'Dinas Luar', 'jenis' => 'pengeluaran', 'kode_akun' => '5107', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 210],
            ['kode_kategori' => 'EXP-PRW', 'nama_kategori' => 'Perawatan', 'jenis' => 'pengeluaran', 'kode_akun' => '5108', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 220],
            ['kode_kategori' => 'EXP-PJK', 'nama_kategori' => 'Pajak', 'jenis' => 'pengeluaran', 'kode_akun' => '5109', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 230],
            ['kode_kategori' => 'EXP-OTH', 'nama_kategori' => 'Biaya Lainnya', 'jenis' => 'pengeluaran', 'kode_akun' => '5110', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'laba_rugi_usaha', 'urutan' => 240],

            // Non-beban langsung (pembelian aset tetap, utang, PAD, transfer)
            ['kode_kategori' => 'ASET-BELI', 'nama_kategori' => 'Pembelian Aset Tetap / Inventaris', 'jenis' => 'aset', 'kode_akun' => '1501', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'pembelian_aset', 'urutan' => 250],
            ['kode_kategori' => 'UTANG-BAYAR', 'nama_kategori' => 'Pembayaran Utang Usaha / Bank', 'jenis' => 'utang_piutang', 'kode_akun' => '2102', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'pembayaran_utang', 'urutan' => 260],
            ['kode_kategori' => 'PAD-SETOR', 'nama_kategori' => 'Penyetoran PAD Desa', 'jenis' => 'pengeluaran', 'kode_akun' => '6101', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'alokasi_pad', 'urutan' => 270],
            ['kode_kategori' => 'TRF-KAS', 'nama_kategori' => 'Perpindahan Dana Antar Kas / Bank', 'jenis' => 'transfer_kas', 'kode_akun' => '1102', 'unit_slug' => 'pusat', 'perlakuan_laporan' => 'transfer_antar_kas', 'urutan' => 280],
        ];

        $now = now();
        $insert = [];
        foreach ($cats as $c) {
            $insert[] = [
                'kode_kategori' => $c['kode_kategori'],
                'nama_kategori' => $c['nama_kategori'],
                'jenis' => $c['jenis'],
                'account_id' => $accounts[$c['kode_akun']],
                'unit_slug' => $c['unit_slug'],
                'perlakuan_laporan' => $c['perlakuan_laporan'],
                'is_active' => true,
                'urutan' => $c['urutan'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        AccCategory::insert($insert);
    }

    private function seedCashAccounts(): void
    {
        $accounts = AccAccount::pluck('id', 'kode_akun');

        AccCashAccount::insert([
            [
                'kode' => 'KAS-UTAMA',
                'nama_kas_bank' => 'Kas Tunai Utama BUMDes',
                'tipe' => 'kas_tunai',
                'account_id' => $accounts['1101'],
                'bank_nama' => null,
                'nomor_rekening' => null,
                'atas_nama' => 'BUMDesa Dammar Wulan',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'BANK-UTAMA',
                'nama_kas_bank' => 'Rekening Bank BUMDesa Dammar Wulan',
                'tipe' => 'rekening_bank',
                'account_id' => $accounts['1102'],
                'bank_nama' => 'Bank Rekening BUMDes',
                'nomor_rekening' => '-',
                'atas_nama' => 'BUMDesa Dammar Wulan Desa Ciwuni',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
