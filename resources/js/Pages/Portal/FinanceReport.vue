<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import ExecutiveRevenueChart from '@/Components/Executive/ExecutiveRevenueChart.vue';
import ExecutiveUnitShareChart from '@/Components/Executive/ExecutiveUnitShareChart.vue';
import ExecutiveProfitTrendChart from '@/Components/Executive/ExecutiveProfitTrendChart.vue';
import ExecutiveCashFlowChart from '@/Components/Executive/ExecutiveCashFlowChart.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    lastUpdated: { type: String, default: '' },
    consolidatedSummary: { type: Object, required: true },
    unitRecap: { type: Array, default: () => [] },
    totalRow: { type: Object, required: true },
    monthlyTrend: { type: Array, default: () => [] },
    revenueShare: { type: Array, default: () => [] },
    accountingAuditMatrix: { type: Array, default: () => [] },
    developmentNeeds: { type: Array, default: () => [] },
});

const periodType = ref(props.period?.period_type || 'monthly');
const filterMonth = ref(props.period?.month || new Date().toISOString().slice(0, 7));
const filterQuarter = ref(props.period?.quarter || Math.ceil((new Date().getMonth() + 1) / 3));
const filterYear = ref(props.period?.year || new Date().getFullYear());
const startDate = ref(props.period?.start_date || '');
const endDate = ref(props.period?.end_date || '');
const isLoading = ref(false);
const loadError = ref('');

const yearOptions = computed(() => {
    const current = new Date().getFullYear();
    return [current - 2, current - 1, current, current + 1];
});

const buildQueryParams = () => {
    const params = { period_type: periodType.value };
    if (periodType.value === 'monthly') {
        params.month = filterMonth.value;
    } else if (periodType.value === 'quarterly') {
        params.quarter = filterQuarter.value;
        params.year = filterYear.value;
    } else if (periodType.value === 'yearly') {
        params.year = filterYear.value;
    } else if (periodType.value === 'custom') {
        params.start_date = startDate.value;
        params.end_date = endDate.value;
    }
    return params;
};

const applyFilter = () => {
    loadError.value = '';
    if (periodType.value === 'custom' && (!startDate.value || !endDate.value)) {
        loadError.value = 'Pilih tanggal mulai dan tanggal akhir terlebih dahulu.';
        return;
    }

    router.get(route('portal.exec.finance'), buildQueryParams(), {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            isLoading.value = true;
        },
        onFinish: () => {
            isLoading.value = false;
        },
        onError: () => {
            loadError.value = 'Gagal memuat laporan keuangan untuk periode yang dipilih.';
        },
    });
};

const resetFilter = () => {
    const now = new Date();
    periodType.value = 'monthly';
    filterMonth.value = now.toISOString().slice(0, 7);
    filterYear.value = now.getFullYear();
    filterQuarter.value = Math.ceil((now.getMonth() + 1) / 3);
    applyFilter();
};

const pdfUrl = computed(() => route('portal.exec.finance.pdf', buildQueryParams()));
const excelUrl = computed(() => route('portal.exec.finance.excel', buildQueryParams()));

const formatCurrency = (value) => {
    if (value === null || value === undefined) return 'Belum Tercatat';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};

const shareChartRows = computed(() =>
    props.revenueShare.map((item) => ({
        nama: item.nama,
        pendapatan: item.pendapatan,
    }))
);
</script>

<template>
    <Head title="Laporan Keuangan Konsolidasi BUMDesa Dammar Wulan" />

    <PortalLayout>
        <template #header>Laporan Keuangan Konsolidasi</template>

        <div class="space-y-8">
            <!-- Header & Filter -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('portal.exec.dashboard', buildQueryParams())"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_back</span>
                                Kembali ke Dashboard Eksekutif
                            </Link>
                            <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                                Pembukuan Konsolidasi BUMDesa Dammar Wulan
                            </span>
                        </div>
                        <h2 class="mt-2 text-2xl font-bold text-slate-900">
                            Laporan Keuangan &amp; Pembukuan Lintas Unit
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Periode aktif: <strong class="text-slate-900">{{ period.label }}</strong> ({{ period.start_date }} s.d. {{ period.end_date }})
                            <span v-if="lastUpdated"> | Diperbarui: <strong class="text-slate-900">{{ lastUpdated }}</strong></span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-end gap-2.5">
                        <form @submit.prevent="applyFilter" class="flex flex-wrap items-end gap-2.5">
                            <div>
                                <label for="fin-period-type" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                    Tipe Periode
                                </label>
                                <select
                                    id="fin-period-type"
                                    v-model="periodType"
                                    class="rounded-lg border-slate-300 text-xs font-medium text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                >
                                    <option value="monthly">Bulanan</option>
                                    <option value="quarterly">Triwulanan</option>
                                    <option value="yearly">Tahunan</option>
                                    <option value="custom">Rentang Tanggal</option>
                                </select>
                            </div>

                            <div v-if="periodType === 'monthly'">
                                <label for="fin-month" class="mb-1 block text-[11px] font-semibold text-slate-700">Bulan</label>
                                <input
                                    id="fin-month"
                                    v-model="filterMonth"
                                    type="month"
                                    class="rounded-lg border-slate-300 text-xs text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                />
                            </div>

                            <template v-else-if="periodType === 'quarterly'">
                                <div>
                                    <label for="fin-quarter" class="mb-1 block text-[11px] font-semibold text-slate-700">Triwulan</label>
                                    <select
                                        id="fin-quarter"
                                        v-model="filterQuarter"
                                        class="rounded-lg border-slate-300 text-xs text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                    >
                                        <option :value="1">Triwulan 1 (Jan-Mar)</option>
                                        <option :value="2">Triwulan 2 (Apr-Jun)</option>
                                        <option :value="3">Triwulan 3 (Jul-Sep)</option>
                                        <option :value="4">Triwulan 4 (Okt-Des)</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="fin-q-year" class="mb-1 block text-[11px] font-semibold text-slate-700">Tahun</label>
                                    <select
                                        id="fin-q-year"
                                        v-model="filterYear"
                                        class="rounded-lg border-slate-300 text-xs text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                    >
                                        <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                                    </select>
                                </div>
                            </template>

                            <div v-else-if="periodType === 'yearly'">
                                <label for="fin-year" class="mb-1 block text-[11px] font-semibold text-slate-700">Tahun</label>
                                <select
                                    id="fin-year"
                                    v-model="filterYear"
                                    class="rounded-lg border-slate-300 text-xs text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                >
                                    <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>

                            <template v-else-if="periodType === 'custom'">
                                <div>
                                    <label for="fin-start" class="mb-1 block text-[11px] font-semibold text-slate-700">Dari</label>
                                    <input
                                        id="fin-start"
                                        v-model="startDate"
                                        type="date"
                                        class="rounded-lg border-slate-300 text-xs text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                    />
                                </div>
                                <div>
                                    <label for="fin-end" class="mb-1 block text-[11px] font-semibold text-slate-700">Sampai</label>
                                    <input
                                        id="fin-end"
                                        v-model="endDate"
                                        type="date"
                                        class="rounded-lg border-slate-300 text-xs text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                                    />
                                </div>
                            </template>

                            <button
                                type="submit"
                                :disabled="isLoading"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-900 disabled:opacity-60"
                            >
                                <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt</span>
                                {{ isLoading ? 'Memuat...' : 'Terapkan' }}
                            </button>

                            <button
                                type="button"
                                @click="resetFilter"
                                class="inline-flex cursor-pointer items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                Reset
                            </button>
                        </form>

                        <div class="flex items-center gap-2 border-l border-slate-200 pl-2.5">
                            <a
                                :href="pdfUrl"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 transition hover:bg-rose-100"
                            >
                                <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                                Unduh PDF
                            </a>
                            <a
                                :href="excelUrl"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100"
                            >
                                <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                                Unduh Excel
                            </a>
                        </div>
                    </div>
                </div>

                <p v-if="loadError" class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800" role="alert">
                    {{ loadError }}
                </p>

                <div
                    v-if="consolidatedSummary.isPartialConsolidation"
                    class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900"
                >
                    <span class="material-symbols-outlined mt-0.5 text-lg text-amber-700" aria-hidden="true">info</span>
                    <div>
                        <p class="font-semibold">Konsolidasi Pembukuan Bersifat Parsial &amp; Transparan</p>
                        <p class="mt-0.5 text-amber-800">
                            Pendapatan dihitung dari 4 unit usaha secara riil tanpa dana titipan nasabah/provider. Namun catatan biaya operasional dan buku kas baru tersedia pada {{ consolidatedSummary.unitDenganBeban }} dari {{ consolidatedSummary.totalUnit }} unit (Ketahanan Pangan dan Perdagangan Besar). Simpan Pinjam &amp; WiFi belum memiliki tabel pengeluaran dan buku kas tersendiri sehingga tidak diasumsikan nol.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Ringkasan 10 Indikator Konsolidasi -->
            <section aria-labelledby="fin-kpi">
                <h3 id="fin-kpi" class="mb-3 text-base font-bold text-slate-900">
                    Posisi Kinerja, Kas, Bank, Piutang &amp; Kewajiban BUMDes ({{ period.label }})
                </h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total Pendapatan BUMDes</p>
                        <p class="mt-2 font-mono text-xl font-bold text-blue-900">{{ formatCurrency(consolidatedSummary.totalPendapatan) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">Pendapatan riil bunga/admin SP, split WiFi, omzet KP, jasa PB</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total Pengeluaran Tercatat</p>
                        <p class="mt-2 font-mono text-xl font-bold text-slate-900">{{ formatCurrency(consolidatedSummary.totalPengeluaran) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">Berasal dari Ketahanan Pangan &amp; Perdagangan Besar</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Laba / Rugi Konsolidasi Tercatat</p>
                        <p
                            class="mt-2 font-mono text-xl font-bold"
                            :class="
                                consolidatedSummary.labaRugiTercatat === null
                                    ? 'text-slate-600'
                                    : consolidatedSummary.labaRugiTercatat >= 0
                                      ? 'text-emerald-700'
                                      : 'text-rose-700'
                            "
                        >
                            {{ formatCurrency(consolidatedSummary.labaRugiTercatat) }}
                        </p>
                        <p class="mt-1 text-[11px] text-slate-600">Selisih pendapatan vs beban tercatat pada periode aktif</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Arus Kas Bersih Periode (KP + PB)</p>
                        <p class="mt-2 font-mono text-xl font-bold text-slate-900">{{ formatCurrency(consolidatedSummary.arusKasBersihPeriode) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">
                            Masuk {{ formatCurrency(consolidatedSummary.kasMasukPeriode) }} | Keluar {{ formatCurrency(consolidatedSummary.kasKeluarPeriode) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Saldo Kas Tunai (pb_kas Tunai)</p>
                        <p class="mt-2 font-mono text-xl font-bold text-slate-900">{{ formatCurrency(consolidatedSummary.saldoKasTunai) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">Saldo kas tunai terpisah dari buku kas Perdagangan Besar</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Saldo Bank (pb_kas Rekening)</p>
                        <p class="mt-2 font-mono text-xl font-bold text-slate-900">{{ formatCurrency(consolidatedSummary.saldoBank) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">Saldo rekening bank terpisah di Perdagangan Besar</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total Piutang Usaha Lintas Unit</p>
                        <p class="mt-2 font-mono text-xl font-bold text-amber-800">{{ formatCurrency(consolidatedSummary.totalPiutangUsaha) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">Pinjaman SP, estimasi tunggakan WiFi, piutang KP &amp; PB</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total Kewajiban / Utang Usaha</p>
                        <p class="mt-2 font-mono text-xl font-bold text-slate-900">{{ formatCurrency(consolidatedSummary.totalUtangDanKewajiban) }}</p>
                        <p class="mt-1 text-[11px] text-slate-600">Simpanan nasabah SP, hak provider WiFi &amp; utang rekanan KP</p>
                    </div>
                </div>
            </section>

            <!-- 4 Visualisasi Keuangan Konsolidasi -->
            <section aria-labelledby="fin-charts" class="space-y-5">
                <h3 id="fin-charts" class="text-base font-bold text-slate-900">
                    Visualisasi Perkembangan Keuangan &amp; Arus Kas (6 Bulan Terakhir)
                </h3>
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-8">
                        <h4 class="text-sm font-bold text-slate-900">Pendapatan vs Pengeluaran Tercatat Bulanan</h4>
                        <p class="mb-4 text-xs text-slate-600">Perbandingan pendapatan riil BUMDes terhadap beban operasional yang tercatat.</p>
                        <ExecutiveRevenueChart :series="monthlyTrend" />
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4">
                        <h4 class="text-sm font-bold text-slate-900">Kontribusi Pendapatan per Unit</h4>
                        <p class="mb-4 text-xs text-slate-600">Porsi pendapatan unit usaha pada {{ period.label }}.</p>
                        <ExecutiveUnitShareChart :financial-table="shareChartRows" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h4 class="text-sm font-bold text-slate-900">Perkembangan Laba / Rugi Tercatat Bulanan</h4>
                        <p class="mb-4 text-xs text-slate-600">Tren selisih pendapatan riil dikurangi pengeluaran operasional tercatat.</p>
                        <ExecutiveProfitTrendChart :series="monthlyTrend" />
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h4 class="text-sm font-bold text-slate-900">Arus Kas Masuk &amp; Keluar (KP &amp; PB)</h4>
                        <p class="mb-4 text-xs text-slate-600">Pergerakan aktual dari tabel buku kas (kp_cash_flows dan pb_kas).</p>
                        <ExecutiveCashFlowChart :series="monthlyTrend" />
                    </div>
                </div>
            </section>

            <!-- Tabel Rekapitulasi Keuangan Lengkap -->
            <section aria-labelledby="fin-table" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 id="fin-table" class="text-base font-bold text-slate-900">
                        Tabel Rekapitulasi Keuangan Konsolidasi ({{ period.label }})
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Angka kosong ditandai eksplisit sebagai Belum Tercatat; Kas Gabungan menunjukkan unit yang belum memisahkan kas tunai vs rekening bank.
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th class="px-4 py-3">Unit Usaha</th>
                                <th class="px-4 py-3 text-right">Pendapatan</th>
                                <th class="px-4 py-3 text-right">Pengeluaran</th>
                                <th class="px-4 py-3 text-right">Laba / Rugi</th>
                                <th class="px-4 py-3 text-right">Kas Tunai</th>
                                <th class="px-4 py-3 text-right">Saldo Bank</th>
                                <th class="px-4 py-3 text-right">Kas Gabungan</th>
                                <th class="px-4 py-3 text-right">Piutang</th>
                                <th class="px-4 py-3 text-right">Utang / Kewajiban</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in unitRecap" :key="row.slug" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <a :href="row.detail_url" class="font-semibold text-blue-800 hover:underline">
                                        {{ row.nama }}
                                    </a>
                                    <p v-if="row.catatan" class="mt-0.5 max-w-xs text-[11px] text-slate-600">
                                        {{ row.catatan }}
                                    </p>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-slate-900">{{ formatCurrency(row.pendapatan) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-700">{{ formatCurrency(row.pengeluaran) }}</td>
                                <td
                                    class="px-4 py-3.5 text-right font-mono font-semibold"
                                    :class="row.laba_rugi === null ? 'text-slate-500' : row.laba_rugi >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                >
                                    {{ formatCurrency(row.laba_rugi) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-700">{{ formatCurrency(row.saldo_kas_tunai) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-700">{{ formatCurrency(row.saldo_bank) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-700">{{ formatCurrency(row.saldo_kas_gabungan) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-amber-800">{{ formatCurrency(row.piutang_usaha) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-slate-700">{{ formatCurrency(row.utang_usaha) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-slate-200 bg-blue-50/70 font-bold text-slate-900">
                                <td class="px-4 py-3.5">{{ totalRow.nama }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-blue-900">{{ formatCurrency(totalRow.pendapatan) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono">{{ formatCurrency(totalRow.pengeluaran) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono">{{ formatCurrency(totalRow.laba_rugi) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono">{{ formatCurrency(totalRow.saldo_kas_tunai) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono">{{ formatCurrency(totalRow.saldo_bank) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono">{{ formatCurrency(totalRow.saldo_kas_gabungan) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono text-amber-900">{{ formatCurrency(totalRow.piutang_usaha) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono">{{ formatCurrency(totalRow.utang_usaha) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <!-- Identifikasi Struktur Pembukuan (7 Dimensi Akuntansi) -->
            <section aria-labelledby="fin-audit" class="space-y-4">
                <div>
                    <h3 id="fin-audit" class="text-base font-bold text-slate-900">
                        Identifikasi Arsitektur Pembukuan &amp; Proteksi Penghitungan Ganda
                    </h3>
                    <p class="text-xs text-slate-600">
                        Pemetaan sumber transaksi, klasifikasi akun, metode pencatatan saat ini, serta rencana pengembangan pembukuan terpisah tanpa mengubah data transaksi existing.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <article
                        v-for="item in accountingAuditMatrix"
                        :key="item.unit"
                        class="rounded-2xl border border-slate-200 bg-white p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <h4 class="text-sm font-bold text-slate-900">{{ item.unit }}</h4>
                            <span
                                class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                :class="
                                    item.status_level === 'lengkap'
                                        ? 'border border-emerald-200 bg-emerald-50 text-emerald-800'
                                        : item.status_level === 'parsial'
                                          ? 'border border-amber-200 bg-amber-50 text-amber-800'
                                          : 'border border-slate-200 bg-slate-100 text-slate-700'
                                "
                            >
                                {{ item.status_kelengkapan }}
                            </span>
                        </div>
                        <dl class="mt-3 space-y-2 text-xs">
                            <div>
                                <dt class="font-semibold text-slate-700">Sumber Transaksi</dt>
                                <dd class="font-mono text-[11px] text-slate-600">{{ item.sumber_transaksi }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-700">Klasifikasi Pendapatan</dt>
                                <dd class="text-slate-600">{{ item.klasifikasi_pendapatan }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-700">Klasifikasi Biaya</dt>
                                <dd class="text-slate-600">{{ item.klasifikasi_biaya }}</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <div>
                                    <dt class="font-semibold text-slate-700">Aset &amp; Piutang</dt>
                                    <dd class="text-slate-600">{{ item.aset_piutang }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-700">Kewajiban &amp; Utang</dt>
                                    <dd class="text-slate-600">{{ item.kewajiban_utang }}</dd>
                                </div>
                            </div>
                            <div>
                                <dt class="font-semibold text-slate-700">Modal &amp; Metode Pencatatan</dt>
                                <dd class="text-slate-600">{{ item.modal }} | {{ item.metode_pencatatan }}</dd>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-3 py-2 text-[11px] text-slate-700">
                                <strong>Anti Double-Counting:</strong> {{ item.anti_double_counting }}
                            </div>
                        </dl>
                    </article>
                </div>

                <!-- Kebutuhan Pengembangan Pembukuan Terpisah -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h4 class="text-sm font-bold text-slate-900">Kebutuhan Pengembangan Pembukuan BUMDes Selanjutnya</h4>
                    <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <div
                            v-for="need in developmentNeeds"
                            :key="need.kode"
                            class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold text-blue-800">{{ need.kode }}</span>
                                <span
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="
                                        need.prioritas === 'Tinggi'
                                            ? 'bg-rose-100 text-rose-800'
                                            : 'bg-amber-100 text-amber-800'
                                    "
                                >
                                    Prioritas {{ need.prioritas }}
                                </span>
                            </div>
                            <h5 class="mt-2 text-xs font-bold text-slate-900">{{ need.judul }}</h5>
                            <p class="mt-1 text-[11px] leading-relaxed text-slate-600">{{ need.deskripsi }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
