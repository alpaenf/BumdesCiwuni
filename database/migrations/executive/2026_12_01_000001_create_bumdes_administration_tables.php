<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bumdes_monitoring_periods')) {
            Schema::create('bumdes_monitoring_periods', function (Blueprint $table) {
                $table->id();
                $table->string('nama_bumdes', 255)->default('BUMDesa Dammar Wulan (Desa Ciwuni)');
                $table->string('desa', 120)->default('Ciwuni');
                $table->string('kecamatan', 120)->default('Kesugihan Kidul');
                $table->string('kabupaten', 120)->default('Cilacap');
                $table->string('tahun_pendirian', 10)->nullable()->default('2019');
                $table->string('nomor_perdes', 120)->nullable();
                $table->string('alamat', 255)->nullable();
                $table->string('kontak', 80)->nullable();

                // Susunan pengelola (Instrumen Penutup & Identitas)
                $table->string('ketua_direktur', 150)->nullable();
                $table->string('sekretaris', 150)->nullable();
                $table->string('bendahara', 150)->nullable();
                $table->string('penasehat', 150)->nullable();
                $table->string('pengawas', 150)->nullable();

                // Periode & petugas monitoring (Instrumen A)
                $table->string('periode_monitoring', 100);
                $table->date('tanggal_monitoring');
                $table->string('petugas_monitoring', 150)->nullable();
                $table->string('jabatan_petugas', 150)->nullable();

                // Penilaian Kinerja Administrasi Skala 1-5 (Instrumen G)
                $table->decimal('skor_legalitas', 3, 2)->nullable();
                $table->decimal('skor_administrasi_umum', 3, 2)->nullable();
                $table->decimal('skor_keuangan', 3, 2)->nullable();
                $table->decimal('skor_usaha', 3, 2)->nullable();
                $table->decimal('skor_sdm', 3, 2)->nullable();
                $table->text('catatan_penilaian')->nullable();

                // Progres Pemutakhiran Profil & Pemeringkatan 2025 (Instrumen H)
                $table->string('progres_pemutakhiran_profil', 60)->default('Dalam Proses');
                $table->unsignedTinyInteger('persentase_profil')->default(0);
                $table->string('status_pemeringkatan_2025', 80)->default('Belum Dinilai');
                $table->text('catatan_pemeringkatan')->nullable();

                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('bumdes_admin_items')) {
            Schema::create('bumdes_admin_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('monitoring_period_id')
                    ->constrained('bumdes_monitoring_periods')
                    ->cascadeOnDelete();
                $table->string('aspek', 40); // legalitas, administrasi_umum, keuangan, usaha, sdm
                $table->string('kode_item', 30);
                $table->string('kelompok', 120)->nullable();
                $table->string('nama_komponen', 255);
                $table->boolean('keberadaan')->default(false);
                $table->string('status_kelengkapan', 40)->default('Belum Ada'); // Belum Ada, Belum Lengkap, Lengkap, Perlu Diperbarui
                $table->date('tanggal_dokumen')->nullable();
                $table->date('masa_berlaku')->nullable();
                $table->text('keterangan')->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['monitoring_period_id', 'aspek']);
            });
        }

        if (!Schema::hasTable('bumdes_admin_documents')) {
            Schema::create('bumdes_admin_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('monitoring_period_id')
                    ->constrained('bumdes_monitoring_periods')
                    ->cascadeOnDelete();
                $table->foreignId('admin_item_id')
                    ->nullable()
                    ->constrained('bumdes_admin_items')
                    ->nullOnDelete();
                $table->string('judul_dokumen', 255);
                $table->string('kategori', 50); // legalitas, administrasi_umum, keuangan, usaha, sdm, pemeringkatan, lainnya
                $table->string('file_path', 500); // private storage path (disk: local)
                $table->string('original_name', 255);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('status_verifikasi', 40)->default('Menunggu Verifikasi'); // Menunggu Verifikasi, Disetujui, Perlu Revisi
                $table->text('catatan')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['monitoring_period_id', 'kategori']);
            });
        }

        if (!Schema::hasTable('bumdes_monitoring_findings')) {
            Schema::create('bumdes_monitoring_findings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('monitoring_period_id')
                    ->constrained('bumdes_monitoring_periods')
                    ->cascadeOnDelete();
                $table->string('aspek', 40)->default('umum');
                $table->text('temuan');
                $table->text('permasalahan')->nullable();
                $table->text('rekomendasi');
                $table->text('tindak_lanjut')->nullable();
                $table->string('penanggung_jawab', 150)->nullable();
                $table->date('target_selesai')->nullable();
                $table->string('status_penyelesaian', 40)->default('Belum Dikerjakan'); // Belum Dikerjakan, Dalam Proses, Selesai
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['monitoring_period_id', 'status_penyelesaian'], 'idx_finding_period_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bumdes_monitoring_findings');
        Schema::dropIfExists('bumdes_admin_documents');
        Schema::dropIfExists('bumdes_admin_items');
        Schema::dropIfExists('bumdes_monitoring_periods');
    }
};
