<?php

namespace App\Services\Executive;

use App\Models\Executive\BumdesAdminDocument;
use App\Models\Executive\BumdesAdminItem;
use App\Models\Executive\BumdesMonitoringFinding;
use App\Models\Executive\BumdesMonitoringPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdministrationInstrumentService
{
    public const STATUS_KELENGKAPAN = [
        'Belum Ada',
        'Belum Lengkap',
        'Lengkap',
        'Perlu Diperbarui',
    ];

    public const STATUS_VERIFIKASI = [
        'Menunggu Verifikasi',
        'Disetujui',
        'Perlu Revisi',
    ];

    public const STATUS_TINDAK_LANJUT = [
        'Belum Dikerjakan',
        'Dalam Proses',
        'Selesai',
    ];

    public const ASPEK_LABELS = [
        'legalitas' => 'B. Aspek Legalitas dan Kelembagaan',
        'administrasi_umum' => 'C. Administrasi Umum',
        'keuangan' => 'D. Administrasi Keuangan',
        'usaha' => 'E. Administrasi Usaha',
        'sdm' => 'F. Administrasi SDM',
    ];

    /**
     * Katalog lengkap komponen Instrumen B-F sesuai dokumen acuan Monitoring Administrasi BUMDes.
     */
    public function getChecklistTemplate(): array
    {
        return [
            // B. Aspek Legalitas dan Kelembagaan
            ['aspek' => 'legalitas', 'kode_item' => 'B-01', 'kelompok' => 'Legalitas Utama', 'nama_komponen' => 'Perdes Pendirian BUMDes'],
            ['aspek' => 'legalitas', 'kode_item' => 'B-02', 'kelompok' => 'Legalitas Utama', 'nama_komponen' => 'AD/ART BUMDes'],
            ['aspek' => 'legalitas', 'kode_item' => 'B-03', 'kelompok' => 'Legalitas Utama', 'nama_komponen' => 'SK Pegawai / Pengurus'],
            ['aspek' => 'legalitas', 'kode_item' => 'B-04', 'kelompok' => 'Legalitas Utama', 'nama_komponen' => 'Struktur Organisasi'],
            ['aspek' => 'legalitas', 'kode_item' => 'B-05', 'kelompok' => 'Perizinan & Perbankan', 'nama_komponen' => 'NPWP BUMDes'],
            ['aspek' => 'legalitas', 'kode_item' => 'B-06', 'kelompok' => 'Perizinan & Perbankan', 'nama_komponen' => 'NIB (Nomor Induk Berusaha)'],
            ['aspek' => 'legalitas', 'kode_item' => 'B-07', 'kelompok' => 'Perizinan & Perbankan', 'nama_komponen' => 'Rekening Bank atas Nama BUMDes'],

            // C. Administrasi Umum
            ['aspek' => 'administrasi_umum', 'kode_item' => 'C-01', 'kelompok' => 'Tata Persuratan', 'nama_komponen' => 'Buku Agenda Surat Masuk'],
            ['aspek' => 'administrasi_umum', 'kode_item' => 'C-02', 'kelompok' => 'Tata Persuratan', 'nama_komponen' => 'Buku Agenda Surat Keluar'],
            ['aspek' => 'administrasi_umum', 'kode_item' => 'C-03', 'kelompok' => 'Tata Persuratan', 'nama_komponen' => 'Arsip Surat (Tersusun Rapi)'],
            ['aspek' => 'administrasi_umum', 'kode_item' => 'C-04', 'kelompok' => 'Kearsipan & Rapat', 'nama_komponen' => 'Buku Tamu'],
            ['aspek' => 'administrasi_umum', 'kode_item' => 'C-05', 'kelompok' => 'Kearsipan & Rapat', 'nama_komponen' => 'Notulen Rapat'],
            ['aspek' => 'administrasi_umum', 'kode_item' => 'C-06', 'kelompok' => 'Kearsipan & Rapat', 'nama_komponen' => 'Dokumentasi Kegiatan'],

            // D. Administrasi Keuangan
            ['aspek' => 'keuangan', 'kode_item' => 'D-01', 'kelompok' => 'Buku & Bukti Kas', 'nama_komponen' => 'Buku Kas Umum (BKU)'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-02', 'kelompok' => 'Buku & Bukti Kas', 'nama_komponen' => 'Buku Bank'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-03', 'kelompok' => 'Buku & Bukti Kas', 'nama_komponen' => 'Buku Pembantu (Utang/Piutang)'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-04', 'kelompok' => 'Buku & Bukti Kas', 'nama_komponen' => 'Bukti Transaksi (Nota/Kuitansi)'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-05', 'kelompok' => 'Pelaporan Berkala', 'nama_komponen' => 'Laporan Keuangan Bulanan'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-01', 'kelompok' => 'Laporan Tahunan', 'nama_komponen' => 'Laporan Laba Rugi'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-02', 'kelompok' => 'Laporan Tahunan', 'nama_komponen' => 'Laporan Arus Kas'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-03', 'kelompok' => 'Laporan Tahunan', 'nama_komponen' => 'Laporan Neraca'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-04', 'kelompok' => 'Laporan Tahunan', 'nama_komponen' => 'Ekuitas / Penambahan Modal'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-05', 'kelompok' => 'Laporan Tahunan', 'nama_komponen' => 'Laporan Pembagian Hasil Keuntungan'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-06', 'kelompok' => 'Laporan Tahunan', 'nama_komponen' => 'Catatan Atas Laporan Keuangan (CaLK)'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N01', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Berita Acara Musdes Laporan'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N02', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Lembar Pengesahan Laporan'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N03', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Ikhtisar Pencapaian BUMDes'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N04', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Laporan Manajemen'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N05', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Laporan Pengawasan'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N06', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Profil BUMDes dalam Narasi'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N07', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Kinerja BUMDes'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N08', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Permasalahan yang Dihadapi'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N09', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Potensi Pengembangan Usaha'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-06-N10', 'kelompok' => 'Narasi Laporan Tahunan', 'nama_komponen' => 'Strategi Kebijakan BUMDes'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-07-01', 'kelompok' => 'SPJ Kegiatan Usaha', 'nama_komponen' => 'Proposal dan Analisa Usaha'],
            ['aspek' => 'keuangan', 'kode_item' => 'D-07-02', 'kelompok' => 'SPJ Kegiatan Usaha', 'nama_komponen' => 'Rencana Operasional Anggaran (ROA)'],

            // E. Administrasi Usaha
            ['aspek' => 'usaha', 'kode_item' => 'E-01', 'kelompok' => 'Tata Kelola Usaha', 'nama_komponen' => 'Profil / Unit Usaha'],
            ['aspek' => 'usaha', 'kode_item' => 'E-02', 'kelompok' => 'Tata Kelola Usaha', 'nama_komponen' => 'SOP Masing-Masing Usaha'],
            ['aspek' => 'usaha', 'kode_item' => 'E-03', 'kelompok' => 'Operasional Usaha', 'nama_komponen' => 'Catatan Produksi / Usaha'],
            ['aspek' => 'usaha', 'kode_item' => 'E-04', 'kelompok' => 'Operasional Usaha', 'nama_komponen' => 'Catatan Penjualan'],
            ['aspek' => 'usaha', 'kode_item' => 'E-05', 'kelompok' => 'Operasional Usaha', 'nama_komponen' => 'Catatan Stok Barang'],
            ['aspek' => 'usaha', 'kode_item' => 'E-06', 'kelompok' => 'Evaluasi Usaha', 'nama_komponen' => 'Laporan Perkembangan Usaha'],

            // F. Administrasi SDM
            ['aspek' => 'sdm', 'kode_item' => 'F-01', 'kelompok' => 'Kepegawaian BUMDes', 'nama_komponen' => 'Data Pengurus / Karyawan'],
            ['aspek' => 'sdm', 'kode_item' => 'F-02', 'kelompok' => 'Kepegawaian BUMDes', 'nama_komponen' => 'Kontrak Kerja / SK Pegawai'],
            ['aspek' => 'sdm', 'kode_item' => 'F-03', 'kelompok' => 'Disiplin & Kinerja SDM', 'nama_komponen' => 'Absensi Kehadiran'],
            ['aspek' => 'sdm', 'kode_item' => 'F-04', 'kelompok' => 'Disiplin & Kinerja SDM', 'nama_komponen' => 'Pembagian Tugas (Jobdesk)'],
        ];
    }

    /**
     * Ambil default identitas BUMDes dari website_settings tanpa mengubah data CMS existing.
     */
    public function getDefaultIdentityAttributes(): array
    {
        $settings = Schema::hasTable('website_settings')
            ? DB::table('website_settings')->pluck('value', 'key')
            : collect();

        return [
            'nama_bumdes' => $settings->get('bumdes_name', 'BUMDesa Dammar Wulan'),
            'desa' => 'Ciwuni',
            'kecamatan' => 'Kesugihan Kidul',
            'kabupaten' => 'Cilacap',
            'tahun_pendirian' => '2019',
            'alamat' => $settings->get('contact_address', 'Desa Ciwuni, Kec. Kesugihan Kidul, Kab. Cilacap, Jawa Tengah 53274'),
            'kontak' => $settings->get('contact_phone', '085228357400'),
            'ketua_direktur' => $settings->get('org_bumdes_direktur_name', 'P. YULIANTORO, S.E.'),
            'sekretaris' => $settings->get('org_bumdes_sekretaris_name', 'SALSA DETRIANI'),
            'bendahara' => $settings->get('org_bumdes_bendahara_name', 'DWI GUNAWAN'),
            'penasehat' => $settings->get('org_bumdes_pembina_name', 'NGADIMAN'),
            'pengawas' => $settings->get('org_bumdes_pengawas_name', 'SUBARKAH'),
        ];
    }

    /**
     * Pastikan periode monitoring awal tersedia saat halaman Administrasi dibuka pertama kali.
     */
    public function ensureInitialPeriodExists(?int $userId = null): BumdesMonitoringPeriod
    {
        $existing = BumdesMonitoringPeriod::orderByDesc('is_active')
            ->orderByDesc('tanggal_monitoring')
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $defaults = $this->getDefaultIdentityAttributes();

        return $this->createPeriodWithChecklist(array_merge($defaults, [
            'periode_monitoring' => 'Semester II ' . now()->year,
            'tanggal_monitoring' => now()->toDateString(),
            'petugas_monitoring' => 'Tim Monitoring BUMDes Kecamatan Kesugihan Kidul',
            'jabatan_petugas' => 'Pendamping / Pemeriksa Administrasi',
            'progres_pemutakhiran_profil' => 'Dalam Proses',
            'persentase_profil' => 0,
            'status_pemeringkatan_2025' => 'Belum Dinilai',
            'is_active' => true,
        ]), $userId);
    }

    /**
     * Buat periode monitoring baru beserta seluruh item checklist B-F.
     */
    public function createPeriodWithChecklist(array $attributes, ?int $userId = null): BumdesMonitoringPeriod
    {
        return DB::transaction(function () use ($attributes, $userId) {
            if (!empty($attributes['is_active'])) {
                BumdesMonitoringPeriod::query()->update(['is_active' => false]);
            }

            $attributes['created_by'] = $userId;
            $period = BumdesMonitoringPeriod::create($attributes);

            $now = now();
            $itemsPayload = [];
            foreach ($this->getChecklistTemplate() as $idx => $tpl) {
                $itemsPayload[] = [
                    'monitoring_period_id' => $period->id,
                    'aspek' => $tpl['aspek'],
                    'kode_item' => $tpl['kode_item'],
                    'kelompok' => $tpl['kelompok'],
                    'nama_komponen' => $tpl['nama_komponen'],
                    'keberadaan' => false,
                    'status_kelengkapan' => 'Belum Ada',
                    'urutan' => $idx + 1,
                    'updated_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            BumdesAdminItem::insert($itemsPayload);

            return $period;
        });
    }

    /**
     * Hitung ringkasan statistik & skor dari sebuah periode monitoring.
     */
    public function computePeriodStats(BumdesMonitoringPeriod $period): array
    {
        $items = $period->items;
        $totalItems = $items->count();

        $lengkap = $items->where('status_kelengkapan', 'Lengkap')->count();
        $belumLengkap = $items->where('status_kelengkapan', 'Belum Lengkap')->count();
        $perluDiperbarui = $items->where('status_kelengkapan', 'Perlu Diperbarui')->count();
        $belumAda = $items->where('status_kelengkapan', 'Belum Ada')->count();

        $persentaseKelengkapan = $totalItems > 0 ? round(($lengkap / $totalItems) * 100, 1) : 0.0;

        $aspectStats = [];
        foreach (self::ASPEK_LABELS as $key => $label) {
            $subset = $items->where('aspek', $key);
            $count = $subset->count();
            $done = $subset->where('status_kelengkapan', 'Lengkap')->count();
            $aspectStats[] = [
                'aspek' => $key,
                'label' => $label,
                'total' => $count,
                'lengkap' => $done,
                'belum_lengkap' => $subset->where('status_kelengkapan', 'Belum Lengkap')->count(),
                'perlu_diperbarui' => $subset->where('status_kelengkapan', 'Perlu Diperbarui')->count(),
                'belum_ada' => $subset->where('status_kelengkapan', 'Belum Ada')->count(),
                'persentase' => $count > 0 ? round(($done / $count) * 100, 1) : 0.0,
            ];
        }

        $scoreValues = collect([
            $period->skor_legalitas,
            $period->skor_administrasi_umum,
            $period->skor_keuangan,
            $period->skor_usaha,
            $period->skor_sdm,
        ])->filter(fn ($v) => $v !== null);

        $rataSkor = $scoreValues->isNotEmpty() ? round((float) $scoreValues->avg(), 2) : null;

        $documents = $period->documents;
        $findings = $period->findings;

        return [
            'total_items' => $totalItems,
            'lengkap' => $lengkap,
            'belum_lengkap' => $belumLengkap,
            'perlu_diperbarui' => $perluDiperbarui,
            'belum_ada' => $belumAda,
            'persentase_kelengkapan' => $persentaseKelengkapan,
            'aspect_stats' => $aspectStats,
            'rata_skor' => $rataSkor,
            'kategori_skor' => $this->resolveScoreCategory($rataSkor),
            'total_dokumen' => $documents->count(),
            'dokumen_disetujui' => $documents->where('status_verifikasi', 'Disetujui')->count(),
            'total_temuan' => $findings->count(),
            'temuan_selesai' => $findings->where('status_penyelesaian', 'Selesai')->count(),
            'temuan_terbuka' => $findings->where('status_penyelesaian', '!=', 'Selesai')->count(),
        ];
    }

    /**
     * Ringkasan 100% read-only untuk Dashboard Eksekutif (tidak pernah melakukan write).
     */
    public function getExecutiveSummary(): array
    {
        if (!Schema::hasTable('bumdes_monitoring_periods') || !Schema::hasTable('bumdes_admin_items')) {
            return [
                'data_available' => false,
                'kelengkapan_persen' => null,
                'identitas' => $this->getDefaultIdentityAttributes(),
            ];
        }

        $activePeriod = BumdesMonitoringPeriod::with(['items', 'documents', 'findings'])
            ->orderByDesc('is_active')
            ->orderByDesc('tanggal_monitoring')
            ->orderByDesc('id')
            ->first();

        if (!$activePeriod) {
            return [
                'data_available' => false,
                'kelengkapan_persen' => null,
                'identitas' => $this->getDefaultIdentityAttributes(),
                'periode_count' => 0,
            ];
        }

        $stats = $this->computePeriodStats($activePeriod);

        return [
            'data_available' => true,
            'period_id' => $activePeriod->id,
            'periode_monitoring' => $activePeriod->periode_monitoring,
            'tanggal_monitoring' => optional($activePeriod->tanggal_monitoring)->toDateString(),
            'kelengkapan_persen' => $stats['persentase_kelengkapan'],
            'stats' => $stats,
            'identitas' => [
                'nama_bumdes' => $activePeriod->nama_bumdes,
                'desa' => $activePeriod->desa,
                'kecamatan' => $activePeriod->kecamatan,
                'kabupaten' => $activePeriod->kabupaten,
                'ketua_direktur' => $activePeriod->ketua_direktur,
                'progres_pemutakhiran_profil' => $activePeriod->progres_pemutakhiran_profil,
                'persentase_profil' => $activePeriod->persentase_profil,
                'status_pemeringkatan_2025' => $activePeriod->status_pemeringkatan_2025,
            ],
            'periode_count' => BumdesMonitoringPeriod::count(),
        ];
    }

    public function resolveScoreCategory(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }
        if ($score >= 4.5) {
            return 'Sangat Lengkap dan Tertib';
        }
        if ($score >= 3.5) {
            return 'Lengkap';
        }
        if ($score >= 2.5) {
            return 'Cukup Lengkap';
        }
        if ($score >= 1.5) {
            return 'Ada Tetapi Tidak Lengkap';
        }

        return 'Tidak Ada / Kurang';
    }
}
