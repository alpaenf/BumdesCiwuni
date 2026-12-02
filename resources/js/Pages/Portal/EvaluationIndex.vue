<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import EvaluationRadarChart from '@/Components/Executive/EvaluationRadarChart.vue';
import EvaluationTrendChart from '@/Components/Executive/EvaluationTrendChart.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    lastUpdated: { type: String, default: '' },
    ringkasan: { type: Object, required: true },
    financeSummary: { type: Object, default: () => ({}) },
    administrationSummary: { type: Object, default: () => ({}) },
    evaluation: { type: Object, required: true },
});

const followUpTab = ref('findings');

const formatCurrency = (value) => {
    if (value === null || value === undefined) return 'Belum Tercatat';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};

const badgeClass = (level) => {
    if (level === 'baik') return 'border-emerald-200 bg-emerald-50 text-emerald-800';
    if (level === 'perhatian') return 'border-amber-200 bg-amber-50 text-amber-800';
    return 'border-rose-200 bg-rose-50 text-rose-800';
};

const badgeLabel = (level) => {
    if (level === 'baik') return 'Baik';
    if (level === 'perhatian') return 'Perlu Perhatian';
    return 'Perlu Perbaikan';
};

const updateFindingStatus = (finding, newStatus) => {
    router.put(
        route('portal.exec.admin.finding.update', finding.id),
        {
            tindak_lanjut: finding.tindak_lanjut,
            penanggung_jawab: finding.penanggung_jawab,
            target_selesai: finding.target_selesai,
            status_penyelesaian: newStatus,
        },
        { preserveScroll: true }
    );
};
</script>

<template>
    <Head title="Monitoring &amp; Evaluasi BUMDesa Dammar Wulan" />

    <PortalLayout>
        <template #header>Monitoring &amp; Evaluasi BUMDes</template>

        <div class="space-y-8">
            <!-- Header -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('portal.exec.dashboard')"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_back</span>
                                Dashboard Eksekutif
                            </Link>
                            <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                                Desa Ciwuni, Kec. Kesugihan Kidul, Kab. Cilacap
                            </span>
                        </div>
                        <h2 class="mt-2 text-2xl font-bold text-slate-900">
                            Evaluasi Terpadu Unit Usaha, Keuangan &amp; Administrasi
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Periode Keuangan: <strong class="text-slate-900">{{ period.label }}</strong>
                            <span v-if="evaluation.active_periode_label">
                                | Periode Administrasi: <strong class="text-slate-900">{{ evaluation.active_periode_label }}</strong>
                            </span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            :href="route('portal.exec.admin')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800 hover:bg-blue-100"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">edit_note</span>
                            Perbarui Nilai &amp; Temuan
                        </Link>
                        <a
                            v-if="evaluation.active_period_id"
                            :href="route('portal.exec.admin.pdf', evaluation.active_period_id)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            Cetak Instrumen PDF
                        </a>
                    </div>
                </div>

                <!-- Ringkasan Skor & Kondisi -->
                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Rata-Rata Skor Administrasi</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-blue-900">
                            {{ evaluation.rata_skor_administrasi ?? 'Belum Dinilai' }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ evaluation.kategori_skor || 'Skala penilaian 1-5' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Kelengkapan Dokumen (B-F)</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-slate-900">
                            {{ ringkasan.kelengkapanAdministrasi !== null ? ringkasan.kelengkapanAdministrasi + '%' : 'Belum Diisi' }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-600">
                            {{ evaluation.follow_up.counts.belum_ada }} Belum Ada, {{ evaluation.follow_up.counts.belum_lengkap }} Belum Lengkap
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Temuan &amp; Rekomendasi Terbuka</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-amber-800">{{ evaluation.findings_summary.belum_dikerjakan + evaluation.follow_up.counts.open_findings > 0 ? evaluation.follow_up.counts.open_findings : 0 }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Selesai: {{ evaluation.findings_summary.selesai }} dari {{ evaluation.findings_summary.total }} catatan
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Isu Operasional Unit Usaha</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-rose-800">{{ evaluation.follow_up.counts.unit_issues }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">Terdeteksi otomatis dari data aktual 4 unit</p>
                    </div>
                </div>
            </section>

            <!-- Grafik Radar & Tren Antarperiode -->
            <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-bold text-slate-900">Grafik Radar Penilaian Lima Aspek Administrasi (Skala 1-5)</h3>
                    <p class="mb-4 text-xs text-slate-600">Aspek Legalitas, Administrasi Umum, Keuangan, Usaha, dan SDM.</p>
                    <EvaluationRadarChart :scores="evaluation.radar_scores" />
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-bold text-slate-900">Tren Nilai Monitoring &amp; Kelengkapan Antarperiode</h3>
                    <p class="mb-4 text-xs text-slate-600">Perkembangan rata-rata skor dan persentase kelengkapan dokumen tiap periode.</p>
                    <EvaluationTrendChart :series="evaluation.trend_series" />
                </div>
            </section>

            <!-- Evaluasi 5 Aspek Administrasi & 4 Unit Usaha -->
            <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-6">
                    <h3 class="text-sm font-bold text-slate-900">Kondisi Lima Aspek Administrasi BUMDes</h3>
                    <div class="mt-4 space-y-3">
                        <div
                            v-for="item in evaluation.aspect_conditions"
                            :key="item.aspek"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5"
                        >
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ item.label }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">
                                    Kelengkapan: {{ item.lengkap }}/{{ item.total }} ({{ item.kelengkapan_persen }}%)
                                    <span v-if="item.skor !== null"> | Nilai: {{ item.skor }}/5</span>
                                </p>
                            </div>
                            <span
                                class="rounded-md border px-2.5 py-1 text-[11px] font-semibold"
                                :class="badgeClass(item.kondisi.level)"
                            >
                                {{ item.kondisi.label }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-6">
                    <h3 class="text-sm font-bold text-slate-900">Kesehatan Kinerja Unit Usaha &amp; Keuangan ({{ period.label }})</h3>
                    <div class="mt-4 space-y-3">
                        <a
                            v-for="u in evaluation.unit_evaluations"
                            :key="u.slug"
                            :href="u.url"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 transition hover:border-blue-300"
                        >
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ u.unit }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">{{ u.ringkasan }}</p>
                            </div>
                            <span
                                class="shrink-0 rounded-md border px-2.5 py-1 text-[11px] font-semibold"
                                :class="badgeClass(u.kondisi)"
                            >
                                {{ badgeLabel(u.kondisi) }}
                            </span>
                        </a>

                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-blue-50/40 p-3.5">
                            <div>
                                <p class="text-xs font-bold text-slate-900">Konsolidasi Keuangan BUMDes</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">
                                    Pendapatan {{ formatCurrency(ringkasan.totalPendapatan) }} | Pengeluaran {{ formatCurrency(ringkasan.totalPengeluaran) }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-md border px-2.5 py-1 text-[11px] font-semibold"
                                :class="badgeClass(evaluation.finance_condition)"
                            >
                                {{ badgeLabel(evaluation.finance_condition) }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tindak Lanjut & Rekomendasi Prioritas (Bagian F) -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Daftar Prioritas Tindak Lanjut &amp; Rekomendasi</h3>
                        <p class="text-xs text-slate-600">
                            Memantau dokumen yang belum ada, belum lengkap, perlu diperbarui, temuan terbuka, serta catatan kendala unit usaha.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            @click="followUpTab = 'findings'"
                            class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold"
                            :class="followUpTab === 'findings' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                        >
                            Temuan &amp; Rekomendasi ({{ evaluation.follow_up.counts.open_findings }})
                        </button>
                        <button
                            type="button"
                            @click="followUpTab = 'unit_issues'"
                            class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold"
                            :class="followUpTab === 'unit_issues' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                        >
                            Isu Unit Usaha ({{ evaluation.follow_up.counts.unit_issues }})
                        </button>
                        <button
                            type="button"
                            @click="followUpTab = 'docs_incomplete'"
                            class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold"
                            :class="followUpTab === 'docs_incomplete' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                        >
                            Dokumen Perlu Dilengkapi ({{ evaluation.follow_up.counts.belum_ada + evaluation.follow_up.counts.belum_lengkap + evaluation.follow_up.counts.perlu_diperbarui }})
                        </button>
                    </div>
                </div>

                <!-- Sub-tab Temuan & Rekomendasi -->
                <div v-if="followUpTab === 'findings'" class="mt-4 space-y-3">
                    <div
                        v-for="f in evaluation.all_findings"
                        :key="f.id"
                        class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-700">{{ f.aspek.replace('_', ' ') }}</span>
                            <p class="mt-1 text-xs font-bold text-slate-900">{{ f.temuan }}</p>
                            <p class="mt-0.5 text-xs text-blue-900"><strong>Rekomendasi:</strong> {{ f.rekomendasi }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-600">
                                Penanggung jawab: {{ f.penanggung_jawab || '-' }} | Target: {{ f.target_selesai || '-' }}
                            </p>
                        </div>
                        <div class="shrink-0">
                            <select
                                :value="f.status_penyelesaian"
                                @change="updateFindingStatus(f, $event.target.value)"
                                class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold"
                                :class="
                                    f.status_penyelesaian === 'Selesai'
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                        : f.status_penyelesaian === 'Dalam Proses'
                                          ? 'border-amber-200 bg-amber-50 text-amber-800'
                                          : 'border-rose-200 bg-rose-50 text-rose-800'
                                "
                            >
                                <option value="Belum Dikerjakan">Belum Dikerjakan</option>
                                <option value="Dalam Proses">Dalam Proses</option>
                                <option value="Selesai">Selesai</option>
                            </select>
                        </div>
                    </div>
                    <p v-if="evaluation.all_findings.length === 0" class="py-6 text-center text-xs text-slate-500">
                        Belum ada temuan monitoring yang tercatat. Tambahkan temuan melalui halaman Administrasi BUMDes.
                    </p>
                </div>

                <!-- Sub-tab Isu Unit Usaha -->
                <div v-else-if="followUpTab === 'unit_issues'" class="mt-4 space-y-3">
                    <div
                        v-for="(issue, idx) in evaluation.follow_up.unit_issues"
                        :key="idx"
                        class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-900">{{ issue.unit }}</span>
                                <span class="rounded border px-2 py-0.5 text-[10px] font-semibold" :class="badgeClass(issue.tingkat)">
                                    {{ badgeLabel(issue.tingkat) }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-700">{{ issue.masalah }}</p>
                            <p class="mt-0.5 text-xs text-blue-900"><strong>Rekomendasi:</strong> {{ issue.rekomendasi }}</p>
                        </div>
                        <a
                            :href="issue.url"
                            class="shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-800 hover:bg-slate-100"
                        >
                            Buka Unit Terkait
                        </a>
                    </div>
                </div>

                <!-- Sub-tab Dokumen Belum Lengkap / Belum Ada / Perlu Diperbarui -->
                <div v-else class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                        <h4 class="text-xs font-bold uppercase text-rose-900">Belum Ada ({{ evaluation.follow_up.counts.belum_ada }})</h4>
                        <ul class="mt-2 max-h-72 space-y-1.5 overflow-y-auto text-xs text-slate-700">
                            <li v-for="d in evaluation.follow_up.belum_ada" :key="d.id" class="border-b border-rose-100 pb-1">
                                <span class="font-mono font-semibold">{{ d.kode_item }}</span> {{ d.nama_komponen }}
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4">
                        <h4 class="text-xs font-bold uppercase text-amber-900">Belum Lengkap ({{ evaluation.follow_up.counts.belum_lengkap }})</h4>
                        <ul class="mt-2 max-h-72 space-y-1.5 overflow-y-auto text-xs text-slate-700">
                            <li v-for="d in evaluation.follow_up.belum_lengkap" :key="d.id" class="border-b border-amber-100 pb-1">
                                <span class="font-mono font-semibold">{{ d.kode_item }}</span> {{ d.nama_komponen }}
                            </li>
                            <li v-if="evaluation.follow_up.belum_lengkap.length === 0" class="text-slate-500">Tidak ada item.</li>
                        </ul>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-white p-4">
                        <h4 class="text-xs font-bold uppercase text-slate-800">Perlu Diperbarui ({{ evaluation.follow_up.counts.perlu_diperbarui }})</h4>
                        <ul class="mt-2 max-h-72 space-y-1.5 overflow-y-auto text-xs text-slate-700">
                            <li v-for="d in evaluation.follow_up.perlu_diperbarui" :key="d.id" class="border-b border-slate-100 pb-1">
                                <span class="font-mono font-semibold">{{ d.kode_item }}</span> {{ d.nama_komponen }}
                            </li>
                            <li v-if="evaluation.follow_up.perlu_diperbarui.length === 0" class="text-slate-500">Tidak ada item.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Riwayat Monitoring Sebelumnya -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Hasil Monitoring Antarperiode</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th class="px-4 py-3">Periode</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3 text-center">Legalitas</th>
                                <th class="px-4 py-3 text-center">Umum</th>
                                <th class="px-4 py-3 text-center">Keuangan</th>
                                <th class="px-4 py-3 text-center">Usaha</th>
                                <th class="px-4 py-3 text-center">SDM</th>
                                <th class="px-4 py-3 text-center">Rata-Rata</th>
                                <th class="px-4 py-3 text-right">Kelengkapan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in evaluation.period_history" :key="row.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold text-slate-900">{{ row.periode }}</td>
                                <td class="px-4 py-3 font-mono text-slate-600">{{ row.tanggal }}</td>
                                <td class="px-4 py-3 text-center font-mono">{{ row.skor_legalitas ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-mono">{{ row.skor_administrasi_umum ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-mono">{{ row.skor_keuangan ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-mono">{{ row.skor_usaha ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-mono">{{ row.skor_sdm ?? '-' }}</td>
                                <td class="px-4 py-3 text-center font-mono font-bold text-blue-900">{{ row.rata_skor ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ row.persentase_kelengkapan }}%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
