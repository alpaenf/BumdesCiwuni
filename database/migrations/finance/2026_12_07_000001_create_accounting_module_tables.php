<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Bagan Akun (Chart of Accounts - Buku Besar & Neraca)
        if (!Schema::hasTable('acc_accounts')) {
            Schema::create('acc_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('kode_akun', 20)->unique();
                $table->string('nama_akun', 150);
                $table->string('kelompok_besar', 40); // aktiva, kewajiban, ekuitas, pendapatan, beban, alokasi
                $table->string('sub_kelompok', 60); // kas, bank, piutang, persediaan, aktiva_tetap, aktiva_lainnya, hutang, modal_desa, surplus_ditahan, pendapatan_unit, biaya_operasional, perlengkapan, peralatan, titipan, pad
                $table->string('normal_saldo', 10)->default('debit'); // debit | kredit
                $table->boolean('is_kas_bank')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }

        // 2. Master Kategori Transaksi (Terkelola Dinamis)
        if (!Schema::hasTable('acc_categories')) {
            Schema::create('acc_categories', function (Blueprint $table) {
                $table->id();
                $table->string('kode_kategori', 30)->unique();
                $table->string('nama_kategori', 150);
                $table->string('jenis', 30); // pendapatan, pengeluaran, modal, titipan, aset, utang, transfer
                $table->foreignId('account_id')->constrained('acc_accounts');
                $table->string('unit_slug', 60)->nullable();
                $table->string('perlakuan_laporan', 50)->default('laba_rugi_usaha'); // laba_rugi_usaha, arus_kas_non_laba, mutasi_ekuitas, pembelian_aset, pembayaran_utang, investasi, transfer_antar_kas
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->timestamps();
            });
        }

        // 3. Rekening Kas & Bank BUMDes
        if (!Schema::hasTable('acc_cash_accounts')) {
            Schema::create('acc_cash_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama_kas_bank', 150);
                $table->string('tipe', 30)->default('kas_tunai'); // kas_tunai | rekening_bank
                $table->foreignId('account_id')->constrained('acc_accounts');
                $table->string('bank_nama', 100)->nullable();
                $table->string('nomor_rekening', 80)->nullable();
                $table->string('atas_nama', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Periode Pembukuan & Penutupan Periode
        if (!Schema::hasTable('acc_periods')) {
            Schema::create('acc_periods', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan')->nullable(); // null = periode tahunan
                $table->string('nama_periode', 100);
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->string('status', 30)->default('terbuka'); // terbuka | ditutup
                $table->timestamp('closed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['tahun', 'bulan']);
            });
        }

        // 5. Saldo Awal Akun / Kas & Data Rekonsiliasi Historis
        if (!Schema::hasTable('acc_opening_balances')) {
            Schema::create('acc_opening_balances', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan')->nullable(); // null = awal tahun / saldo historis
                $table->date('tanggal_saldo');
                $table->foreignId('account_id')->constrained('acc_accounts');
                $table->foreignId('cash_account_id')->nullable()->constrained('acc_cash_accounts')->nullOnDelete();
                $table->string('komponen', 180)->nullable(); // uraian detail utk komponen historis (mis. Modal Desa Th 2018, Operasional Th 2018)
                $table->string('klasifikasi_rekonsiliasi', 50)->default('terverifikasi'); // terverifikasi, aset_tetap, persediaan, beban_periode_sebelumnya, penyesuaian_ekuitas, belum_terverifikasi
                $table->decimal('nominal_debit', 15, 2)->default(0);
                $table->decimal('nominal_kredit', 15, 2)->default(0);
                $table->string('sumber_dokumen', 180)->nullable();
                $table->string('status_verifikasi', 40)->default('terverifikasi'); // terverifikasi | perlu_verifikasi
                $table->text('catatan')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['tahun', 'bulan', 'account_id']);
            });
        }

        // 6. Kebijakan PAD Desa & Riwayat Perubahan Persentase
        if (!Schema::hasTable('acc_pad_policies')) {
            Schema::create('acc_pad_policies', function (Blueprint $table) {
                $table->id();
                $table->string('nama_kebijakan', 150);
                $table->decimal('persentase_pad', 5, 2)->default(10.00);
                $table->string('dasar_perhitungan', 40)->default('laba_kotor'); // laba_kotor | laba_bersih
                $table->boolean('batas_minimum_nol')->default(false); // false = sesuai data historis + peringatan jika negatif
                $table->date('berlaku_mulai');
                $table->date('berlaku_sampai')->nullable();
                $table->string('nomor_keputusan', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('catatan')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('acc_pad_policy_logs')) {
            Schema::create('acc_pad_policy_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pad_policy_id')->constrained('acc_pad_policies')->cascadeOnDelete();
                $table->decimal('persentase_lama', 5, 2)->nullable();
                $table->decimal('persentase_baru', 5, 2);
                $table->string('dasar_lama', 40)->nullable();
                $table->string('dasar_baru', 40);
                $table->text('alasan')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 7. Pusat Transaksi Keuangan BUMDes (Satu Sumber Data Semua Laporan)
        if (!Schema::hasTable('acc_transactions')) {
            Schema::create('acc_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_transaksi', 50)->unique();
                $table->date('tanggal_transaksi');
                $table->string('jenis_transaksi', 30); // pendapatan, pengeluaran, modal, titipan, aset, utang_piutang, transfer_kas
                $table->foreignId('category_id')->constrained('acc_categories');
                $table->foreignId('account_id')->constrained('acc_accounts');
                $table->foreignId('cash_account_id')->constrained('acc_cash_accounts');
                $table->foreignId('target_cash_account_id')->nullable()->constrained('acc_cash_accounts')->nullOnDelete();
                $table->string('unit_slug', 60)->default('pusat'); // pusat, simpan-pinjam, wifi, ketahanan-pangan, perdagangan-besar
                $table->decimal('nominal', 15, 2);
                $table->string('metode_pembayaran', 20)->default('tunai'); // tunai | transfer
                $table->string('status', 30)->default('tercatat'); // draft, tercatat, diverifikasi, dibatalkan
                $table->string('sumber_input', 30)->default('manual'); // manual | integrasi_unit
                $table->string('referensi_unit_tabel', 80)->nullable();
                $table->unsignedBigInteger('referensi_unit_id')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('bukti_path', 500)->nullable(); // private disk: local
                $table->string('bukti_original_name', 255)->nullable();
                $table->string('bukti_mime', 120)->nullable();
                $table->unsignedBigInteger('bukti_size')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['tanggal_transaksi', 'status']);
                $table->index(['unit_slug', 'jenis_transaksi']);
                $table->unique(['referensi_unit_tabel', 'referensi_unit_id'], 'uniq_acc_unit_reference');
            });
        }

        // 8. Audit Trail Transaksi Keuangan
        if (!Schema::hasTable('acc_transaction_logs')) {
            Schema::create('acc_transaction_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')->constrained('acc_transactions')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi', 40); // created, updated, verified, cancelled, deleted
                $table->json('data_lama')->nullable();
                $table->json('data_baru')->nullable();
                $table->text('catatan')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 9. Modul Inventaris & Aset Tetap BUMDes
        if (!Schema::hasTable('acc_inventories')) {
            Schema::create('acc_inventories', function (Blueprint $table) {
                $table->id();
                $table->string('kode_inventaris', 40)->unique();
                $table->date('tanggal_beli');
                $table->string('pemasok', 180)->nullable();
                $table->string('uraian', 255);
                $table->string('kategori_aset', 80)->default('Peralatan');
                $table->decimal('volume', 12, 2)->default(1);
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('total_nilai', 15, 2)->default(0);
                $table->string('lokasi', 150)->nullable();
                $table->string('kondisi', 40)->default('Baik'); // Baik | Rusak Ringan | Rusak Berat
                $table->boolean('status_aktif')->default(true);
                $table->boolean('is_recognized_asset')->default(true); // true = Aktiva Tetap Neraca, false = Perlengkapan/Non-Aset
                $table->foreignId('account_id')->nullable()->constrained('acc_accounts')->nullOnDelete();
                $table->foreignId('transaction_id')->nullable()->constrained('acc_transactions')->nullOnDelete();
                $table->string('bukti_path', 500)->nullable(); // private storage
                $table->string('bukti_original_name', 255)->nullable();
                $table->text('keterangan')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acc_inventories');
        Schema::dropIfExists('acc_transaction_logs');
        Schema::dropIfExists('acc_transactions');
        Schema::dropIfExists('acc_pad_policy_logs');
        Schema::dropIfExists('acc_pad_policies');
        Schema::dropIfExists('acc_opening_balances');
        Schema::dropIfExists('acc_periods');
        Schema::dropIfExists('acc_cash_accounts');
        Schema::dropIfExists('acc_categories');
        Schema::dropIfExists('acc_accounts');
    }
};
