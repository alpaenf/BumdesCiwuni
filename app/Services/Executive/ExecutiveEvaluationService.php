<?php

namespace App\Services\Executive;

use App\Models\Executive\BumdesMonitoringPeriod;
use Illuminate\Support\Facades\Schema;

class ExecutiveEvaluationService
{
    public function __construct(
        private AdministrationInstrumentService $adminService
    ) {}

    /**
     * Gabungkan hasil monitoring administrasi, keuangan, dan unit usaha
     * beserta daftar tindak lanjut prioritas (100% read-only).
     */
    public function buildFromDashboardData(
        array $periodMeta,
        array $sp,
        array $wifi,
        array $kp,
        array $pb,
        array $finance,
        array $adminSummary
    ): array {
        $hasAdminTables = Schema::hasTable('bumdes_monitoring_periods')
            && Schema::hasTable('bumdes_admin_items')
            && Schema::hasTable('bumdes_monitoring_findings');

        $allPeriods = collect();
        $activePeriod = null;

        if ($hasAdminTables) {
            $allPeriods = BumdesMonitoringPeriod::with(['items', 'documents', 'findings'])
                ->orderBy('tanggal_monitoring')
                ->orderBy('id')
                ->get();

            $activePeriod = $allPeriods->sortByDesc(fn ($p) => [$p->is_active ? 1 : 0, optional($p->tanggal_monitoring)->timestamp ?? 0, $p->id])->first();
        }

        // 1. Skor 5 Aspek & Grafik Radar + Tren Antarperiode
        $radarScores = [
            ['aspek' => 'legalitas', 'label' => 'Legalitas', 'skor' => $activePeriod?->skor_legalitas !== null ? (float) $activePeriod->skor_legalitas : 0.0, 'raw_skor' => $activePeriod?->skor_legalitas],
            ['aspek' => 'administrasi_umum', 'label' => 'Adm. Umum', 'skor' => $activePeriod?->skor_administrasi_umum !== null ? (float) $activePeriod->skor_administrasi_umum : 0.0, 'raw_skor' => $activePeriod?->skor_administrasi_umum],
            ['aspek' => 'keuangan', 'label' => 'Keuangan', 'skor' => $activePeriod?->skor_keuangan !== null ? (float) $activePeriod->skor_keuangan : 0.0, 'raw_skor' => $activePeriod?->skor_keuangan],
            ['aspek' => 'usaha', 'label' => 'Usaha', 'skor' => $activePeriod?->skor_usaha !== null ? (float) $activePeriod->skor_usaha : 0.0, 'raw_skor' => $activePeriod?->skor_usaha],
            ['aspek' => 'sdm', 'label' => 'SDM', 'skor' => $activePeriod?->skor_sdm !== null ? (float) $activePeriod->skor_sdm : 0.0, 'raw_skor' => $activePeriod?->skor_sdm],
        ];

        $periodHistory = [];
        $trendSeries = [];
        foreach ($allPeriods as $p) {
            $pStats = $this->adminService->computePeriodStats($p);
            $periodHistory[] = [
                'id' => $p->id,
                'periode' => $p->periode_monitoring,
                'tanggal' => optional($p->tanggal_monitoring)->toDateString(),
                'petugas' => $p->petugas_monitoring,
                'is_active' => (bool) $p->is_active,
                'skor_legalitas' => $p->skor_legalitas,
                'skor_administrasi_umum' => $p->skor_administrasi_umum,
                'skor_keuangan' => $p->skor_keuangan,
                'skor_usaha' => $p->skor_usaha,
                'skor_sdm' => $p->skor_sdm,
                'rata_skor' => $pStats['rata_skor'],
                'kategori_skor' => $pStats['kategori_skor'],
                'persentase_kelengkapan' => $pStats['persentase_kelengkapan'],
                'temuan_terbuka' => $pStats['temuan_terbuka'],
                'pemeringkatan_2025' => $p->status_pemeringkatan_2025,
            ];
            $trendSeries[] = [
                'label' => $p->periode_monitoring,
                'rata_skor' => $pStats['rata_skor'] ?? 0,
                'kelengkapan_persen' => $pStats['persentase_kelengkapan'],
            ];
        }

        // 2. Ringkasan 5 Aspek (Kelengkapan + Skor + Kondisi Visual)
        $aspectConditionMap = [];
        $statsAspectByKey = collect($adminSummary['stats']['aspect_stats'] ?? [])->keyBy('aspek');
        $scoreByKey = collect($radarScores)->keyBy('aspek');

        foreach (AdministrationInstrumentService::ASPEK_LABELS as $key => $label) {
            $aStat = $statsAspectByKey->get($key, ['persentase' => 0, 'lengkap' => 0, 'total' => 0]);
            $sRow = $scoreByKey->get($key, ['raw_skor' => null]);
            $rawSkor = $sRow['raw_skor'];
            $persen = (float) ($aStat['persentase'] ?? 0);

            $condition = $this->resolveHealthLevel($rawSkor !== null ? ($rawSkor / 5) * 100 : $persen, $rawSkor);

            $aspectConditionMap[] = [
                'aspek' => $key,
                'label' => $label,
                'skor' => $rawSkor,
                'kategori_skor' => $this->adminService->resolveScoreCategory($rawSkor),
                'kelengkapan_persen' => $persen,
                'lengkap' => (int) ($aStat['lengkap'] ?? 0),
                'total' => (int) ($aStat['total'] ?? 0),
                'kondisi' => $condition,
            ];
        }

        // 3. Evaluasi Kondisi Unit Usaha & Identifikasi Masalah Operasional (Read-Only dari data aktual)
        $unitEvaluations = [];
        $unitIssues = [];

        // Simpan Pinjam
        if ($sp['data_available'] ?? false) {
            $m = $sp['metrics'];
            $macet = (int) ($m['kredit_macet'] ?? 0);
            $tunggakan = (int) ($m['tunggakan'] ?? 0);
            $spLevel = $macet > 0 ? 'perbaikan' : ($tunggakan > 0 ? 'perhatian' : 'perhatian'); // parsial pembukuan
            $spNotes = [];
            if ($macet > 0) {
                $spNotes[] = "{$macet} pinjaman berstatus kredit macet";
                $unitIssues[] = [
                    'unit' => 'Unit Simpan Pinjam',
                    'slug' => 'simpan-pinjam',
                    'tingkat' => 'perbaikan',
                    'masalah' => "{$macet} pinjaman kredit macet dan {$tunggakan} menunggak (total piutang aktif Rp " . number_format((float) ($m['total_piutang'] ?? 0), 0, ',', '.') . ')',
                    'rekomendasi' => 'Lakukan penagihan terjadwal, restrukturisasi pinjaman macet, dan tambahkan buku kas/biaya operasional unit Simpan Pinjam.',
                    'url' => route('pinjaman.index'),
                ];
            }
            $unitIssues[] = [
                'unit' => 'Unit Simpan Pinjam',
                'slug' => 'simpan-pinjam',
                'tingkat' => 'perhatian',
                'masalah' => 'Pencatatan biaya operasional dan buku kas internal unit belum tersedia di database.',
                'rekomendasi' => 'Siapkan buku pembantu kas & pengeluaran operasional Simpan Pinjam agar laba bersih unit dapat dihitung final.',
                'url' => route('dashboard'),
            ];
            $unitEvaluations[] = [
                'unit' => 'Unit Simpan Pinjam',
                'slug' => 'simpan-pinjam',
                'kondisi' => $spLevel,
                'ringkasan' => "Nasabah {$m['nasabah']}, Piutang Rp " . number_format((float) ($m['total_piutang'] ?? 0), 0, ',', '.') . ", Kredit macet: {$macet}.",
                'url' => route('dashboard'),
            ];
        }

        // WiFi
        if ($wifi['data_available'] ?? false) {
            $m = $wifi['metrics'];
            $isolir = (int) ($m['pelanggan_isolir'] ?? 0);
            $belumBayar = (float) ($m['estimasi_tagihan_belum_bayar'] ?? 0);
            $wifiLevel = $isolir > 0 || $belumBayar > 0 ? 'perhatian' : 'baik';
            if ($belumBayar > 0 || $isolir > 0) {
                $unitIssues[] = [
                    'unit' => 'Unit WiFi',
                    'slug' => 'wifi',
                    'tingkat' => 'perhatian',
                    'masalah' => "Pelanggan isolir: {$isolir}; estimasi tagihan bulan acuan belum lunas Rp " . number_format($belumBayar, 0, ',', '.'),
                    'rekomendasi' => 'Tindak lanjuti penagihan pelanggan belum bayar bulan berjalan dan lengkapi pencatatan beban maintenance WiFi.',
                    'url' => route('wifi.pembayaran.index'),
                ];
            }
            $unitEvaluations[] = [
                'unit' => 'Unit WiFi',
                'slug' => 'wifi',
                'kondisi' => $wifiLevel,
                'ringkasan' => "Pelanggan {$m['total_pelanggan']} (Isolir: {$isolir}), Hak BUMDes periode ini Rp " . number_format((float) ($wifi['pendapatan_periode'] ?? 0), 0, ',', '.') . '.',
                'url' => route('unit.dashboard', ['slug' => 'wifi']),
            ];
        }

        // Ketahanan Pangan
        if ($kp['data_available'] ?? false) {
            $m = $kp['metrics'];
            $saldoKp = (float) ($kp['saldo_kas'] ?? 0);
            $utangKp = (float) ($m['utang_usaha'] ?? 0);
            $kpLevel = $saldoKp < 0 ? 'perbaikan' : ($utangKp > 0 ? 'perhatian' : 'baik');
            if ($saldoKp < 0) {
                $unitIssues[] = [
                    'unit' => 'Unit Ketahanan Pangan',
                    'slug' => 'ketahanan-pangan',
                    'tingkat' => 'perbaikan',
                    'masalah' => 'Posisi kas unit negatif (' . ($saldoKp < 0 ? '-Rp ' : 'Rp ') . number_format(abs($saldoKp), 0, ',', '.') . ') karena pembelian pakan melebihi realisasi penjualan tercatat.',
                    'rekomendasi' => 'Verifikasi pencatatan penjualan telur, modal awal sub-unit Hewani (kp_hewani_modal_awal), dan mutasi kas di menu Ketahanan Pangan.',
                    'url' => route('kp.hewani.dashboard'),
                ];
            }
            $unitEvaluations[] = [
                'unit' => 'Unit Ketahanan Pangan',
                'slug' => 'ketahanan-pangan',
                'kondisi' => $kpLevel,
                'ringkasan' => "Stok telur {$m['stok_telur_kg']} kg, stok pakan {$m['stok_pakan_kg']} kg, saldo kas " . ($saldoKp < 0 ? '-Rp ' : 'Rp ') . number_format(abs($saldoKp), 0, ',', '.') . '.',
                'url' => route('kp.hewani.dashboard'),
            ];
        }

        // Perdagangan Besar
        if ($pb['data_available'] ?? false) {
            $m = $pb['metrics'];
            $piutangPb = (float) ($m['piutang_usaha'] ?? 0);
            $pbLevel = $piutangPb > 0 ? 'perhatian' : 'baik';
            if ($piutangPb > 0) {
                $unitIssues[] = [
                    'unit' => 'Unit Perdagangan Besar',
                    'slug' => 'perdagangan-besar',
                    'tingkat' => 'perhatian',
                    'masalah' => 'Terdapat piutang transaksi Laku Pandai berstatus Hutang senilai Rp ' . number_format($piutangPb, 0, ',', '.'),
                    'rekomendasi' => 'Tagih dan perbarui pelunasan transaksi Laku Pandai yang masih berstatus Hutang.',
                    'url' => route('pb.laku-pandai.index'),
                ];
            }
            $unitEvaluations[] = [
                'unit' => 'Unit Perdagangan Besar',
                'slug' => 'perdagangan-besar',
                'kondisi' => $pbLevel,
                'ringkasan' => "Transaksi {$m['total_transaksi']}, Jasa BUMDes Rp " . number_format((float) ($pb['pendapatan_periode'] ?? 0), 0, ',', '.') . ", Kas Rp " . number_format((float) ($pb['saldo_kas'] ?? 0), 0, ',', '.') . '.',
                'url' => route('pb.dashboard'),
            ];
        } else {
            $unitIssues[] = [
                'unit' => 'Unit Perdagangan Besar',
                'slug' => 'perdagangan-besar',
                'tingkat' => 'perbaikan',
                'masalah' => $pb['unavailable_reason'] ?? 'Tabel Perdagangan Besar belum dimigrasi.',
                'rekomendasi' => 'Aktifkan tabel operasional Perdagangan Besar agar kinerja layanan dapat dipantau.',
                'url' => route('pb.dashboard'),
            ];
            $unitEvaluations[] = [
                'unit' => 'Unit Perdagangan Besar',
                'slug' => 'perdagangan-besar',
                'kondisi' => 'perbaikan',
                'ringkasan' => 'Data operasional belum tersedia pada database.',
                'url' => route('pb.dashboard'),
            ];
        }

        // 4. Tindak Lanjut & Rekomendasi (Section F)
        $items = $activePeriod?->items ?? collect();
        $docsBelumAda = $items->where('status_kelengkapan', 'Belum Ada')->map(fn ($i) => [
            'id' => $i->id,
            'kode_item' => $i->kode_item,
            'aspek' => $i->aspek,
            'aspek_label' => AdministrationInstrumentService::ASPEK_LABELS[$i->aspek] ?? $i->aspek,
            'nama_komponen' => $i->nama_komponen,
            'status_kelengkapan' => $i->status_kelengkapan,
        ])->values()->all();

        $docsBelumLengkap = $items->where('status_kelengkapan', 'Belum Lengkap')->map(fn ($i) => [
            'id' => $i->id,
            'kode_item' => $i->kode_item,
            'aspek' => $i->aspek,
            'aspek_label' => AdministrationInstrumentService::ASPEK_LABELS[$i->aspek] ?? $i->aspek,
            'nama_komponen' => $i->nama_komponen,
            'status_kelengkapan' => $i->status_kelengkapan,
        ])->values()->all();

        $todayStr = now()->toDateString();
        $docsPerluDiperbarui = $items->filter(function ($i) use ($todayStr) {
            if ($i->status_kelengkapan === 'Perlu Diperbarui') {
                return true;
            }
            return $i->masa_berlaku && optional($i->masa_berlaku)->toDateString() < $todayStr;
        })->map(fn ($i) => [
            'id' => $i->id,
            'kode_item' => $i->kode_item,
            'aspek' => $i->aspek,
            'aspek_label' => AdministrationInstrumentService::ASPEK_LABELS[$i->aspek] ?? $i->aspek,
            'nama_komponen' => $i->nama_komponen,
            'status_kelengkapan' => $i->status_kelengkapan,
            'masa_berlaku' => optional($i->masa_berlaku)->toDateString(),
        ])->values()->all();

        $findingsCollection = $activePeriod?->findings ?? collect();
        $openFindings = $findingsCollection
            ->whereIn('status_penyelesaian', ['Belum Dikerjakan', 'Dalam Proses'])
            ->map(fn ($f) => [
                'id' => $f->id,
                'aspek' => $f->aspek,
                'temuan' => $f->temuan,
                'permasalahan' => $f->permasalahan,
                'rekomendasi' => $f->rekomendasi,
                'tindak_lanjut' => $f->tindak_lanjut,
                'penanggung_jawab' => $f->penanggung_jawab,
                'target_selesai' => optional($f->target_selesai)->toDateString(),
                'status_penyelesaian' => $f->status_penyelesaian,
            ])
            ->values()
            ->all();

        $allFindings = $findingsCollection->map(fn ($f) => [
            'id' => $f->id,
            'aspek' => $f->aspek,
            'temuan' => $f->temuan,
            'permasalahan' => $f->permasalahan,
            'rekomendasi' => $f->rekomendasi,
            'tindak_lanjut' => $f->tindak_lanjut,
            'penanggung_jawab' => $f->penanggung_jawab,
            'target_selesai' => optional($f->target_selesai)->toDateString(),
            'status_penyelesaian' => $f->status_penyelesaian,
        ])->values()->all();

        $financialSummary = $finance['consolidatedSummary'] ?? [];
        $financeCondition = (!empty($financialSummary['isPartialConsolidation']) || ($financialSummary['labaRugiTercatat'] ?? 0) < 0)
            ? 'perhatian'
            : 'baik';

        return [
            'active_period_id' => $activePeriod?->id,
            'active_periode_label' => $activePeriod?->periode_monitoring,
            'rata_skor_administrasi' => $adminSummary['stats']['rata_skor'] ?? null,
            'kategori_skor' => $adminSummary['stats']['kategori_skor'] ?? null,
            'radar_scores' => $radarScores,
            'trend_series' => $trendSeries,
            'aspect_conditions' => $aspectConditionMap,
            'unit_evaluations' => $unitEvaluations,
            'finance_condition' => $financeCondition,
            'period_history' => array_reverse($periodHistory),
            'findings_summary' => [
                'total' => $findingsCollection->count(),
                'belum_dikerjakan' => $findingsCollection->where('status_penyelesaian', 'Belum Dikerjakan')->count(),
                'dalam_proses' => $findingsCollection->where('status_penyelesaian', 'Dalam Proses')->count(),
                'selesai' => $findingsCollection->where('status_penyelesaian', 'Selesai')->count(),
            ],
            'open_findings' => $openFindings,
            'all_findings' => $allFindings,
            'follow_up' => [
                'belum_ada' => $docsBelumAda,
                'belum_lengkap' => $docsBelumLengkap,
                'perlu_diperbarui' => $docsPerluDiperbarui,
                'open_findings' => $openFindings,
                'unit_issues' => $unitIssues,
                'counts' => [
                    'belum_ada' => count($docsBelumAda),
                    'belum_lengkap' => count($docsBelumLengkap),
                    'perlu_diperbarui' => count($docsPerluDiperbarui),
                    'open_findings' => count($openFindings),
                    'unit_issues' => count($unitIssues),
                ],
            ],
        ];
    }

    private function resolveHealthLevel(float $scorePercent, ?float $rawScore): array
    {
        if ($rawScore !== null) {
            if ($rawScore >= 4.0) {
                return ['level' => 'baik', 'label' => 'Baik'];
            }
            if ($rawScore >= 2.5) {
                return ['level' => 'perhatian', 'label' => 'Perlu Perhatian'];
            }
            return ['level' => 'perbaikan', 'label' => 'Perlu Perbaikan'];
        }

        if ($scorePercent >= 80) {
            return ['level' => 'baik', 'label' => 'Baik'];
        }
        if ($scorePercent >= 40) {
            return ['level' => 'perhatian', 'label' => 'Perlu Perhatian'];
        }

        return ['level' => 'perbaikan', 'label' => 'Perlu Perbaikan'];
    }
}
