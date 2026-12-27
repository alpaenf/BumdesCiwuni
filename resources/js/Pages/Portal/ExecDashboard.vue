<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import LoanStatusChart from '@/Components/Charts/LoanStatusChart.vue';
import ExecutiveRevenueChart from '@/Components/Executive/ExecutiveRevenueChart.vue';
import ExecutiveUnitShareChart from '@/Components/Executive/ExecutiveUnitShareChart.vue';
import ExecutiveProfitTrendChart from '@/Components/Executive/ExecutiveProfitTrendChart.vue';
import ExecutiveCashFlowChart from '@/Components/Executive/ExecutiveCashFlowChart.vue';
import EvaluationRadarChart from '@/Components/Executive/EvaluationRadarChart.vue';
import EvaluationTrendChart from '@/Components/Executive/EvaluationTrendChart.vue';
import UnitPerformanceCardChart from '@/Components/Executive/UnitPerformanceCardChart.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    lastUpdated: { type: String, default: '' },
    ringkasan: { type: Object, required: true },
    financeSummary: { type: Object, default: () => ({}) },
    administrationSummary: { type: Object, default: () => ({}) },
    evaluation: { type: Object, default: () => ({}) },
    unitCards: { type: Array, default: () => [] },
    loanStats: { type: Object, default: () => ({}) },
    monthlyData: { type: Array, default: () => [] },
    consolidatedMonthly: { type: Array, default: () => [] },
    unitSeries: { type: Object, default: () => ({}) },
    financialTable: { type: Array, default: () => [] },
    accountingStatus: { type: Object, default: () => ({}) },
    accountingIntegration: { type: Object, default: null },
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

const applyFilter = () => {
    loadError.value = '';
    const params = { period_type: periodType.value };

    if (periodType.value === 'monthly') {
        params.month = filterMonth.value;
    } else if (periodType.value === 'quarterly') {
        params.quarter = filterQuarter.value;
        params.year = filterYear.value;
    } else if (periodType.value === 'yearly') {
        params.year = filterYear.value;
    } else if (periodType.value === 'custom') {
        if (!startDate.value || !endDate.value) {
            loadError.value = 'Pilih tanggal mulai dan tanggal akhir terlebih dahulu.';
            return;
        }
        params.start_date = startDate.value;
        params.end_date = endDate.value;
    }

    router.get(route('portal.exec.dashboard'), params, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            isLoading.value = true;
        },
        onFinish: () => {
            isLoading.value = false;
        },
        onError: () => {
            loadError.value = 'Gagal memuat data dashboard untuk periode yang dipilih.';
        },
    });
};

const currentFilterParams = computed(() => {
    const params = { period_type: periodType.value };
    if (periodType.value === 'monthly') {
        params.month = filterMonth.value;
    } else if (periodType.value === 'quarterly') {
        params.quarter = filterQuarter.value;
        params.year = filterYear.value;
    } else if (periodType.value === 'yearly') {
        params.year = filterYear.value;
    } else if (periodType.value === 'custom' && startDate.value && endDate.value) {
        params.start_date = startDate.value;
        params.end_date = endDate.value;
    }
    return params;
});

const resetFilter = () => {
    const now = new Date();
    periodType.value = 'monthly';
    filterMonth.value = now.toISOString().slice(0, 7);
    filterYear.value = now.getFullYear();
    filterQuarter.value = Math.ceil((now.getMonth() + 1) / 3);
    applyFilter();
};

const formatCurrency = (value) => {
    if (value === null || value === undefined) return 'Data Belum Tersedia';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
};

const formatNumber = (num) => {
    if (num === null || num === undefined) return '-';
    return new Intl.NumberFormat('id-ID').format(num);
};

const formatKg = (num) => `${Number(num || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 })} kg`;

const spCard = computed(() => props.unitCards.find((u) => u.slug === 'simpan-pinjam') || null);
const wifiCard = computed(() => props.unitCards.find((u) => u.slug === 'wifi') || null);
const kpCard = computed(() => props.unitCards.find((u) => u.slug === 'ketahanan-pangan') || null);
const pbCard = computed(() => props.unitCards.find((u) => u.slug === 'perdagangan-besar') || null);

const spLabels = computed(() => (props.unitSeries?.simpan_pinjam || []).map((r) => r.bulan));
const spValues = computed(() => (props.unitSeries?.simpan_pinjam || []).map((r) => Number(r.setor || 0)));
const spSecondaryValues = computed(() => (props.unitSeries?.simpan_pinjam || []).map((r) => Number(r.tarik || 0)));

const wifiLabels = computed(() => (props.unitSeries?.wifi || []).map((r) => r.bulan));
const wifiValues = computed(() => (props.unitSeries?.wifi || []).map((r) => Number(r.bruto || 0)));
const wifiSecondaryValues = computed(() => (props.unitSeries?.wifi || []).map((r) => Number(r.hak_provider || 0)));

const kpLabels = computed(() => (props.unitSeries?.ketahanan_pangan || []).map((r) => r.bulan));
const kpValues = computed(() => (props.unitSeries?.ketahanan_pangan || []).map((r) => Number(r.pendapatan || 0)));
const kpSecondaryValues = computed(() => (props.unitSeries?.ketahanan_pangan || []).map((r) => Number(r.pengeluaran || 0)));

const pbLabels = computed(() => (props.unitSeries?.perdagangan_besar || []).map((r) => r.bulan));
const pbValues = computed(() => (props.unitSeries?.perdagangan_besar || []).map((r) => Number(r.pendapatan || 0)));
const pbSecondaryValues = computed(() => (props.unitSeries?.perdagangan_besar || []).map((r) => Number(r.pengeluaran || 0)));

const unitTabs = [
    { slug: 'all', label: 'Semua Unit (Eksekutif)', icon: 'monitoring' },
    { slug: 'simpan-pinjam', label: 'Simpan Pinjam', icon: 'savings' },
    { slug: 'wifi', label: 'Unit WiFi', icon: 'wifi' },
    { slug: 'ketahanan-pangan', label: 'Ketahanan Pangan', icon: 'agriculture' },
    { slug: 'perdagangan-besar', label: 'Perdagangan Besar', icon: 'local_shipping' },
];
</script>

<template>
    <Head title="Dashboard Eksekutif BUMDesa Dammar Wulan" />

    <PortalLayout>
        <template #header>Dashboard Eksekutif</template>

        <div class="space-y-8">
            <!-- Unit Switcher Tab Bar (seperti navigasi tab PAMSIMAS) -->
            <nav aria-label="Navigasi Dashboard Per Unit" class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xs">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                    <Link
                        v-for="tab in unitTabs"
                        :key="tab.slug"
                        :href="tab.slug === 'all'
                            ? route('portal.exec.dashboard', currentFilterParams)
                            : route('portal.exec.unit-dashboard', { slug: tab.slug, ...currentFilterParams })"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-blue-600"
                        :class="tab.slug === 'all'
                            ? 'bg-blue-700 text-white shadow-xs'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                    >
                        <span class="material-symbols-outlined text-[17px]" aria-hidden="true">{{ tab.icon }}</span>
                        <span>{{ tab.label }}</span>
                    </Link>
                </div>
            </nav>

            <!-- 1. Header & Filter Periode -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            BUMDesa Dammar Wulan, Desa Ciwuni, Kec. Kesugihan Kidul, Kab. Cilacap
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Ringkasan Eksekutif &amp; Kinerja Unit Usaha
                        </h2>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                            <span>Periode aktif: <strong class="text-slate-900">{{ period.label }}</strong></span>
                            <span v-if="lastUpdated">Diperbarui: <strong class="text-slate-900">{{ lastUpdated }}</strong></span>
                            <span>Mode data: <strong class="text-blue-800">Integrasi Read-Only Aktual</strong></span>
                        </div>
                    </div>

                    <!-- Filter Controls -->
                    <form @submit.prevent="applyFilter" class="flex flex-wrap items-end gap-2.5">
                        <div>
                            <label for="exec-period-type" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                Tipe Periode
                            </label>
                            <select
                                id="exec-period-type"
                                v-model="periodType"
                                class="min-h-[44px] cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                                <option value="monthly">Bulanan</option>
                                <option value="quarterly">Triwulanan</option>
                                <option value="yearly">Tahunan</option>
                                <option value="custom">Rentang Tanggal</option>
                            </select>
                        </div>

                        <div v-if="periodType === 'monthly'">
                            <label for="exec-month" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                Pilih Bulan
                            </label>
                            <input
                                id="exec-month"
                                v-model="filterMonth"
                                type="month"
                                class="min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            />
                        </div>

                        <template v-if="periodType === 'quarterly'">
                            <div>
                                <label for="exec-quarter" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                    Triwulan
                                </label>
                                <select
                                    id="exec-quarter"
                                    v-model.number="filterQuarter"
                                    class="min-h-[44px] cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                                    <option :value="1">Triwulan 1 (Jan - Mar)</option>
                                    <option :value="2">Triwulan 2 (Apr - Jun)</option>
                                    <option :value="3">Triwulan 3 (Jul - Sep)</option>
                                    <option :value="4">Triwulan 4 (Okt - Des)</option>
                                </select>
                            </div>
                            <div>
                                <label for="exec-q-year" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                    Tahun
                                </label>
                                <select
                                    id="exec-q-year"
                                    v-model.number="filterYear"
                                    class="min-h-[44px] cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                >
                                    <option v-for="yr in yearOptions" :key="yr" :value="yr">{{ yr }}</option>
                                </select>
                            </div>
                        </template>

                        <div v-if="periodType === 'yearly'">
                            <label for="exec-year" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                Tahun
                            </label>
                            <select
                                id="exec-year"
                                v-model.number="filterYear"
                                class="min-h-[44px] cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                            >
                                <option v-for="yr in yearOptions" :key="yr" :value="yr">{{ yr }}</option>
                            </select>
                        </div>

                        <template v-if="periodType === 'custom'">
                            <div>
                                <label for="exec-start" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                    Dari Tanggal
                                </label>
                                <input
                                    id="exec-start"
                                    v-model="startDate"
                                    type="date"
                                    class="min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                />
                            </div>
                            <div>
                                <label for="exec-end" class="mb-1 block text-[11px] font-semibold text-slate-700">
                                    Sampai Tanggal
                                </label>
                                <input
                                    id="exec-end"
                                    v-model="endDate"
                                    type="date"
                                    class="min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"
                                />
                            </div>
                        </template>

                        <button
                            type="submit"
                            :disabled="isLoading"
                            class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-xl bg-blue-800 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-600 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt</span>
                            <span>{{ isLoading ? 'Memuat...' : 'Terapkan' }}</span>
                        </button>

                        <button
                            type="button"
                            @click="resetFilter"
                            :disabled="isLoading"
                            class="inline-flex min-h-[44px] cursor-pointer items-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <!-- Error / Validation Banner (R-27) -->
                <div
                    v-if="loadError"
                    role="alert"
                    class="mt-4 flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800"
                >
                    <span class="material-symbols-outlined text-base text-rose-700" aria-hidden="true">error</span>
                    <span>{{ loadError }}</span>
                </div>
            </section>

            <!-- 2. Ringkasan Eksekutif BUMDes (6 KPI Cards) -->
            <section aria-labelledby="sec-ringkasan">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 id="sec-ringkasan" class="text-base font-bold text-slate-900">
                        Ringkasan Eksekutif BUMDes
                    </h3>
                    <span class="text-xs text-slate-600">
                        Pembanding: {{ period.prev_label }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <!-- KPI 1: Unit Usaha Aktif -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total Unit Usaha</span>
                            <span class="material-symbols-outlined text-xl text-blue-800" aria-hidden="true">hub</span>
                        </div>
                        <p class="mt-2 text-2xl font-bold text-slate-900">
                            {{ ringkasan.unitAktif }} Unit Aktif
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            {{ ringkasan.unitTerintegrasi }} dari 4 unit internal terintegrasi<span v-if="ringkasan.unitEksternalCms"> (+{{ ringkasan.unitEksternalCms }} profil eksternal di CMS)</span>
                        </p>
                    </div>

                    <!-- KPI 2: Total Pendapatan -->
                    <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-blue-900">Total Pendapatan BUMDes</span>
                            <span class="material-symbols-outlined text-xl text-blue-800" aria-hidden="true">trending_up</span>
                        </div>
                        <p class="mt-2 font-mono text-2xl font-bold text-blue-900">
                            {{ formatCurrency(ringkasan.totalPendapatan) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-700">
                            <template v-if="ringkasan.pendapatanDeltaPct !== null">
                                <span
                                    :class="ringkasan.pendapatanDeltaPct >= 0 ? 'text-emerald-700 font-semibold' : 'text-rose-700 font-semibold'"
                                >
                                    {{ ringkasan.pendapatanDeltaPct >= 0 ? '+' : '' }}{{ ringkasan.pendapatanDeltaPct }}%
                                </span>
                                dibanding {{ period.prev_label }} ({{ formatCurrency(ringkasan.prevPendapatan) }})
                            </template>
                            <template v-else>
                                Periode sebelumnya ({{ period.prev_label }}): {{ formatCurrency(ringkasan.prevPendapatan) }}
                            </template>
                        </p>
                    </div>

                    <!-- KPI 3: Total Pengeluaran -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Total Pengeluaran Tercatat</span>
                            <span class="material-symbols-outlined text-xl text-slate-700" aria-hidden="true">receipt_long</span>
                        </div>
                        <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
                            {{ formatCurrency(ringkasan.totalPengeluaran) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            Bersumber dari unit yang memiliki tabel pengeluaran; Simpan Pinjam &amp; WiFi belum memiliki tabel beban
                        </p>
                    </div>

                    <!-- KPI 4: Laba/Rugi Tercatat -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Laba / Rugi Tercatat</span>
                            <span class="material-symbols-outlined text-xl text-blue-800" aria-hidden="true">account_balance_wallet</span>
                        </div>
                        <p
                            class="mt-2 font-mono text-2xl font-bold"
                            :class="
                                ringkasan.labaRugiTercatat === null
                                    ? 'text-slate-600'
                                    : ringkasan.labaRugiTercatat >= 0
                                      ? 'text-emerald-700'
                                      : 'text-rose-700'
                            "
                        >
                            {{ formatCurrency(ringkasan.labaRugiTercatat) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            Selisih pendapatan vs beban tercatat (bukan laba bersih final sebelum pembukuan lengkap)
                        </p>
                    </div>

                    <!-- KPI 5: Saldo Kas & Bank -->
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-600">Saldo Kas Unit Tercatat</span>
                            <span class="material-symbols-outlined text-xl text-blue-800" aria-hidden="true">savings</span>
                        </div>
                        <p class="mt-2 font-mono text-2xl font-bold text-slate-900">
                            {{ formatCurrency(ringkasan.saldoKasTercatat) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-600">
                            Posisi kas unit yang memiliki buku kas (Ketahanan Pangan dan Perdagangan Besar bila tersedia)
                        </p>
                    </div>

                    <!-- KPI 6: Kelengkapan Administrasi -->
                    <div
                        class="rounded-xl border p-5"
                        :class="
                            ringkasan.kelengkapanAdministrasi !== null
                                ? 'border-slate-200 bg-white'
                                : 'border-amber-200 bg-amber-50/40'
                        "
                    >
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-semibold uppercase tracking-wide"
                                :class="ringkasan.kelengkapanAdministrasi !== null ? 'text-slate-600' : 'text-amber-900'"
                            >
                                Kelengkapan Administrasi
                            </span>
                            <span
                                class="material-symbols-outlined text-xl"
                                :class="ringkasan.kelengkapanAdministrasi !== null ? 'text-blue-800' : 'text-amber-700'"
                                aria-hidden="true"
                            >
                                fact_check
                            </span>
                        </div>
                        <p
                            v-if="ringkasan.kelengkapanAdministrasi !== null"
                            class="mt-2 font-mono text-2xl font-bold text-slate-900"
                        >
                            {{ ringkasan.kelengkapanAdministrasi }}%
                        </p>
                        <p v-else class="mt-2 text-lg font-bold text-slate-900">
                            Belum Diisi
                        </p>
                        <p v-if="ringkasan.kelengkapanAdministrasi !== null" class="mt-1 text-xs text-slate-600">
                            {{ administrationSummary.stats?.lengkap || 0 }}/{{ administrationSummary.stats?.total_items || 0 }} komponen Lengkap ({{ administrationSummary.periode_monitoring }})
                        </p>
                        <p v-else class="mt-1 text-xs text-slate-700">
                            <Link :href="route('portal.exec.admin')" class="font-semibold text-blue-800 hover:underline">
                                Mulai isi Instrumen A-I di menu Administrasi
                            </Link>
                        </p>
                    </div>
                </div>
            </section>

            <!-- 3. Monitoring Kinerja 4 Unit Usaha -->
            <section aria-labelledby="sec-unit-usaha" class="space-y-4">
                <div>
                    <h3 id="sec-unit-usaha" class="text-base font-bold text-slate-900">
                        Monitoring Kinerja Per Unit Usaha
                    </h3>
                    <p class="text-xs text-slate-600">
                        Setiap unit usaha menyajikan indikator sesuai karakteristik layanannya berdasarkan data database aktual.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- UNIT 1: SIMPAN PINJAM -->
                    <article
                        v-if="spCard"
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5"
                    >
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-800">
                                        <span class="material-symbols-outlined text-xl" aria-hidden="true">payments</span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ spCard.nama }}</h4>
                                        <p class="text-xs text-slate-600">Keuangan Mikro, Tabungan &amp; Pinjaman</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link
                                        :href="route('portal.exec.unit-dashboard', { slug: 'simpan-pinjam', ...currentFilterParams })"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Dashboard</span>
                                    </Link>
                                    <a
                                        :href="spCard.dashboard_url"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Buka Unit</span>
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span>
                                    </a>
                                </div>
                            </div>

                            <template v-if="spCard.data_available">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 text-xs">
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Total Nasabah</p>
                                        <p class="mt-1 text-base font-bold text-slate-900">{{ formatNumber(spCard.metrics.nasabah) }} Org</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Total Simpanan</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(spCard.metrics.total_tabungan) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Piutang Berjalan</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(spCard.metrics.total_piutang) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Pinjaman Disalurkan</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(spCard.metrics.pinjaman_disalurkan_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Angsuran Diterima</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(spCard.metrics.angsuran_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-blue-50 p-3">
                                        <p class="text-blue-900">Pendapatan Bunga &amp; Admin</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-blue-900">{{ formatCurrency(spCard.pendapatan_periode) }}</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-4 pt-1 sm:grid-cols-2">
                                    <div>
                                        <p class="mb-2 text-xs font-semibold text-slate-700">Komposisi Status Pinjaman</p>
                                        <LoanStatusChart :data="loanStats" />
                                    </div>
                                    <div>
                                        <p class="mb-2 text-xs font-semibold text-slate-700">Grafik Keuangan Bulanan (6 Bln)</p>
                                        <UnitPerformanceCardChart
                                            :labels="spLabels"
                                            :values="spValues"
                                            series-label="Setoran Tabungan"
                                            stroke-color="rgb(37, 99, 235)"
                                            :secondary-values="spSecondaryValues"
                                            secondary-label="Penarikan Tabungan"
                                            secondary-color="rgb(220, 38, 38)"
                                        />
                                        <div class="mt-2 grid grid-cols-2 gap-2 text-[11px]">
                                            <span class="rounded bg-amber-50 px-2 py-1 font-semibold text-amber-800">
                                                Menunggak: {{ spCard.metrics.tunggakan }}
                                            </span>
                                            <span class="rounded bg-rose-50 px-2 py-1 font-semibold text-rose-800">
                                                Macet: {{ spCard.metrics.kredit_macet }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div v-else class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-600">
                                Data Belum Tersedia: {{ spCard.unavailable_reason }}
                            </div>
                        </div>
                        <p v-if="spCard.accounting_note" class="mt-3 border-t border-slate-100 pt-2.5 text-[11px] text-slate-600">
                            {{ spCard.accounting_note }}
                        </p>
                    </article>

                    <!-- UNIT 2: WIFI -->
                    <article
                        v-if="wifiCard"
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5"
                    >
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-800">
                                        <span class="material-symbols-outlined text-xl" aria-hidden="true">wifi</span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ wifiCard.nama }}</h4>
                                        <p class="text-xs text-slate-600">Layanan Internet Desa &amp; Kemitraan Provider</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link
                                        :href="route('portal.exec.unit-dashboard', { slug: 'wifi', ...currentFilterParams })"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Dashboard</span>
                                    </Link>
                                    <a
                                        :href="wifiCard.dashboard_url"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Buka Unit</span>
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span>
                                    </a>
                                </div>
                            </div>

                            <template v-if="wifiCard.data_available">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 text-xs">
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Pelanggan Aktif</p>
                                        <p class="mt-1 text-base font-bold text-emerald-700">{{ formatNumber(wifiCard.metrics.pelanggan_aktif) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Status Isolir</p>
                                        <p class="mt-1 text-base font-bold text-rose-700">{{ formatNumber(wifiCard.metrics.pelanggan_isolir) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Pemasangan Baru</p>
                                        <p class="mt-1 text-base font-bold text-slate-900">{{ formatNumber(wifiCard.metrics.pemasangan_baru_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Pembayaran Bruto</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(wifiCard.metrics.pembayaran_bruto_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Hak Penyedia / Provider</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-700">{{ formatCurrency(wifiCard.metrics.hak_provider_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-blue-50 p-3">
                                        <p class="text-blue-900">Pendapatan Hak BUMDes</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-blue-900">{{ formatCurrency(wifiCard.pendapatan_periode) }}</p>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <div class="mb-2 flex items-center justify-between text-xs">
                                        <span class="font-semibold text-slate-700">Grafik Keuangan Bulanan WiFi (6 Bln)</span>
                                        <span class="text-slate-600">Estimasi tagihan tertunggak: <strong class="font-mono">{{ formatCurrency(wifiCard.metrics.estimasi_tagihan_belum_bayar) }}</strong></span>
                                    </div>
                                    <UnitPerformanceCardChart
                                        :labels="wifiLabels"
                                        :values="wifiValues"
                                        series-label="Pembayaran Bruto"
                                        stroke-color="rgb(37, 99, 235)"
                                        :secondary-values="wifiSecondaryValues"
                                        secondary-label="Hak Provider"
                                        secondary-color="rgb(220, 38, 38)"
                                    />
                                </div>
                            </template>
                            <div v-else class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-600">
                                Data Belum Tersedia: {{ wifiCard.unavailable_reason }}
                            </div>
                        </div>
                        <p v-if="wifiCard.accounting_note" class="mt-3 border-t border-slate-100 pt-2.5 text-[11px] text-slate-600">
                            {{ wifiCard.accounting_note }}
                        </p>
                    </article>

                    <!-- UNIT 3: KETAHANAN PANGAN (HEWANI & NABATI) -->
                    <article
                        v-if="kpCard"
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5"
                    >
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                        <span class="material-symbols-outlined text-xl" aria-hidden="true">agriculture</span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ kpCard.nama }}</h4>
                                        <p class="text-xs text-slate-600">Sub-unit Hewani (Telur) &amp; Nabati (Panen Tani)</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link
                                        :href="route('portal.exec.unit-dashboard', { slug: 'ketahanan-pangan', ...currentFilterParams })"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Dashboard</span>
                                    </Link>
                                    <a
                                        :href="kpCard.dashboard_url"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Buka Unit</span>
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span>
                                    </a>
                                </div>
                            </div>

                            <template v-if="kpCard.data_available">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 text-xs">
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Produksi Telur (Periode)</p>
                                        <p class="mt-1 text-base font-bold text-slate-900">{{ formatKg(kpCard.metrics.produksi_telur_kg_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Stok Telur &amp; Pakan</p>
                                        <p class="mt-1 text-xs font-bold text-slate-900">
                                            {{ formatKg(kpCard.metrics.stok_telur_kg) }} / {{ formatKg(kpCard.metrics.stok_pakan_kg) }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Komoditas &amp; Stok Nabati</p>
                                        <p class="mt-1 text-xs font-bold text-slate-900">
                                            {{ kpCard.metrics.jumlah_komoditas_nabati }} jenis ({{ formatKg(kpCard.metrics.stok_nabati_kg) }})
                                        </p>
                                    </div>
                                    <div class="rounded-lg bg-blue-50 p-3">
                                        <p class="text-blue-900">Total Pendapatan</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-blue-900">{{ formatCurrency(kpCard.pendapatan_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Pengeluaran Tercatat</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(kpCard.pengeluaran_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Laba / Rugi Unit</p>
                                        <p
                                            class="mt-1 font-mono text-sm font-bold"
                                            :class="kpCard.laba_rugi_periode >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                        >
                                            {{ formatCurrency(kpCard.laba_rugi_periode) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <div class="mb-2 flex items-center justify-between text-xs">
                                        <span class="font-semibold text-slate-700">Grafik Keuangan Bulanan Ketahanan Pangan (6 Bln)</span>
                                        <span class="text-slate-600">Saldo kas: <strong class="font-mono">{{ formatCurrency(kpCard.saldo_kas) }}</strong></span>
                                    </div>
                                    <UnitPerformanceCardChart
                                        :labels="kpLabels"
                                        :values="kpValues"
                                        series-label="Pendapatan"
                                        stroke-color="rgb(37, 99, 235)"
                                        :secondary-values="kpSecondaryValues"
                                        secondary-label="Pengeluaran"
                                        secondary-color="rgb(220, 38, 38)"
                                    />
                                </div>
                            </template>
                            <div v-else class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-600">
                                Data Belum Tersedia: {{ kpCard.unavailable_reason }}
                            </div>
                        </div>
                        <p v-if="kpCard.accounting_note" class="mt-3 border-t border-slate-100 pt-2.5 text-[11px] text-slate-600">
                            {{ kpCard.accounting_note }}
                        </p>
                    </article>

                    <!-- UNIT 4: PERDAGANGAN BESAR -->
                    <article
                        v-if="pbCard"
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5"
                    >
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800">
                                        <span class="material-symbols-outlined text-xl" aria-hidden="true">local_shipping</span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ pbCard.nama }}</h4>
                                        <p class="text-xs text-slate-600">Laku Pandai, Samsat, Pajak PBB &amp; PPOB</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link
                                        :href="route('portal.exec.unit-dashboard', { slug: 'perdagangan-besar', ...currentFilterParams })"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Dashboard</span>
                                    </Link>
                                    <a
                                        :href="pbCard.dashboard_url"
                                        class="inline-flex min-h-[36px] items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                    >
                                        <span>Buka Unit</span>
                                        <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span>
                                    </a>
                                </div>
                            </div>

                            <template v-if="pbCard.data_available">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 text-xs">
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Jumlah Transaksi</p>
                                        <p class="mt-1 text-base font-bold text-slate-900">{{ formatNumber(pbCard.metrics.total_transaksi) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Volume Layanan</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(pbCard.metrics.volume_perputaran) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-blue-50 p-3">
                                        <p class="text-blue-900">Pendapatan Jasa Agen</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-blue-900">{{ formatCurrency(pbCard.pendapatan_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Biaya Operasional</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(pbCard.pengeluaran_periode) }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Laba / Rugi Unit</p>
                                        <p
                                            class="mt-1 font-mono text-sm font-bold"
                                            :class="pbCard.laba_rugi_periode >= 0 ? 'text-emerald-700' : 'text-rose-700'"
                                        >
                                            {{ formatCurrency(pbCard.laba_rugi_periode) }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-slate-600">Saldo Kas Unit</p>
                                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ formatCurrency(pbCard.saldo_kas) }}</p>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <p class="mb-2 text-xs font-semibold text-slate-700">Grafik Keuangan Bulanan Perdagangan Besar (6 Bln)</p>
                                    <UnitPerformanceCardChart
                                        :labels="pbLabels"
                                        :values="pbValues"
                                        series-label="Pendapatan Jasa"
                                        stroke-color="rgb(37, 99, 235)"
                                        :secondary-values="pbSecondaryValues"
                                        secondary-label="Biaya Operasional"
                                        secondary-color="rgb(220, 38, 38)"
                                    />
                                </div>
                            </template>
                            <div
                                v-else
                                class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center"
                            >
                                <span class="material-symbols-outlined mb-2 text-3xl text-slate-500" aria-hidden="true">database_off</span>
                                <p class="text-sm font-bold text-slate-800">Data Belum Tersedia</p>
                                <p class="mt-1 max-w-sm text-xs text-slate-600">
                                    {{ pbCard.unavailable_reason }}
                                </p>
                            </div>
                        </div>
                        <p class="mt-3 border-t border-slate-100 pt-2.5 text-[11px] text-slate-600">
                            {{ pbCard.accounting_note || 'Khusus layanan perantara & PPOB hanya menghitung komisi/admin jasa BUMDes.' }}
                        </p>
                    </article>
                </div>
            </section>

            <!-- 4. Laporan Keuangan & Pembukuan Konsolidasi -->
            <section aria-labelledby="sec-keuangan" class="space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h3 id="sec-keuangan" class="text-base font-bold text-slate-900">
                            Laporan Keuangan &amp; Rekapitulasi Konsolidasi BUMDes
                        </h3>
                        <p class="text-xs text-slate-600">
                            Integrasi pendapatan riil BUMDes, pengeluaran tercatat, posisi kas/bank, piutang, dan kewajiban lintas unit secara transparan.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            :href="route('portal.exec.finance', currentFilterParams)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-800 transition hover:bg-blue-100"
                        >
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">account_balance</span>
                            Detail Laporan &amp; Pembukuan
                        </Link>
                        <a
                            :href="route('portal.exec.finance.pdf', currentFilterParams)"
                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-800 transition hover:bg-rose-100"
                        >
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">picture_as_pdf</span>
                            PDF
                        </a>
                        <a
                            :href="route('portal.exec.finance.excel', currentFilterParams)"
                            class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100"
                        >
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">table_view</span>
                            Excel
                        </a>
                    </div>
                </div>

                <!-- Posisi Kas, Bank, Piutang & Kewajiban Lintas Unit -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Saldo Kas Tunai</p>
                        <p class="mt-1.5 font-mono text-base font-bold text-slate-900">
                            {{ formatCurrency(financeSummary.saldoKasTunai) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Buku kas tunai PB</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Saldo Bank</p>
                        <p class="mt-1.5 font-mono text-base font-bold text-slate-900">
                            {{ formatCurrency(financeSummary.saldoBank) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Buku rekening bank PB</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Kas Gabungan KP</p>
                        <p class="mt-1.5 font-mono text-base font-bold text-slate-900">
                            {{ formatCurrency(financeSummary.saldoKasGabungan) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Belum pisah tunai vs bank</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Piutang Usaha</p>
                        <p class="mt-1.5 font-mono text-base font-bold text-amber-800">
                            {{ formatCurrency(financeSummary.totalPiutangUsaha) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-600">SP, WiFi, KP &amp; PB</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Kewajiban / Utang</p>
                        <p class="mt-1.5 font-mono text-base font-bold text-slate-900">
                            {{ formatCurrency(financeSummary.totalUtangDanKewajiban) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-600">Tabungan SP &amp; hak ISP</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-8">
                        <h4 class="text-sm font-bold text-slate-900">Pendapatan vs Pengeluaran Tercatat (6 Bulan Terakhir)</h4>
                        <p class="mb-4 text-xs text-slate-600">Agregasi bulanan berdasarkan tanggal transaksi aktual setiap unit.</p>
                        <ExecutiveRevenueChart :series="consolidatedMonthly" />
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4">
                        <h4 class="text-sm font-bold text-slate-900">Kontribusi Pendapatan per Unit</h4>
                        <p class="mb-4 text-xs text-slate-600">Proporsi pendapatan pada periode {{ period.label }}.</p>
                        <ExecutiveUnitShareChart :financial-table="financialTable" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h4 class="text-sm font-bold text-slate-900">Perkembangan Laba / Rugi Tercatat (6 Bulan Terakhir)</h4>
                        <p class="mb-4 text-xs text-slate-600">Selisih pendapatan riil terhadap pengeluaran operasional yang tercatat.</p>
                        <ExecutiveProfitTrendChart :series="consolidatedMonthly" />
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5">
                        <h4 class="text-sm font-bold text-slate-900">Arus Kas Masuk &amp; Keluar Bulanan (KP &amp; PB)</h4>
                        <p class="mb-4 text-xs text-slate-600">Mutasi kas aktual dari unit yang memiliki buku kas (kp_cash_flows &amp; pb_kas).</p>
                        <ExecutiveCashFlowChart :series="consolidatedMonthly" />
                    </div>
                </div>

                <!-- Tabel Rekapitulasi Keuangan -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h4 class="text-sm font-bold text-slate-900">Tabel Rekapitulasi Keuangan Unit Usaha ({{ period.label }})</h4>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    <th class="px-5 py-3">Unit Usaha</th>
                                    <th class="px-5 py-3 text-right">Pendapatan BUMDes</th>
                                    <th class="px-5 py-3 text-right">Pengeluaran Tercatat</th>
                                    <th class="px-5 py-3 text-right">Laba / Rugi Unit</th>
                                    <th class="px-5 py-3 text-right">Saldo Kas Tercatat</th>
                                    <th class="px-5 py-3">Status Data</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="row in financialTable" :key="row.slug" class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 font-semibold text-slate-900">{{ row.nama }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono font-semibold text-slate-900">
                                        {{ formatCurrency(row.pendapatan) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-slate-700">
                                        {{ row.pengeluaran === null ? 'Belum Tersedia' : formatCurrency(row.pengeluaran) }}
                                    </td>
                                    <td
                                        class="px-5 py-3.5 text-right font-mono font-semibold"
                                        :class="
                                            row.laba_rugi === null
                                                ? 'text-slate-500'
                                                : row.laba_rugi >= 0
                                                  ? 'text-emerald-700'
                                                  : 'text-rose-700'
                                        "
                                    >
                                        {{ row.laba_rugi === null ? 'Belum Tersedia' : formatCurrency(row.laba_rugi) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-slate-700">
                                        {{ row.saldo_kas === null ? 'Belum Tersedia' : formatCurrency(row.saldo_kas) }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span
                                            v-if="row.data_available"
                                            class="inline-flex rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-800"
                                        >
                                            Terintegrasi Read-Only
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700"
                                        >
                                            Data Belum Tersedia
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-slate-200 bg-slate-50 font-bold text-slate-900">
                                    <td class="px-5 py-3.5">Total BUMDes (Data Tercatat)</td>
                                    <td class="px-5 py-3.5 text-right font-mono text-blue-900">
                                        {{ formatCurrency(ringkasan.totalPendapatan) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono">
                                        {{ formatCurrency(ringkasan.totalPengeluaran) }}
                                    </td>
                                    <td
                                        class="px-5 py-3.5 text-right font-mono"
                                        :class="
                                            ringkasan.labaRugiTercatat === null
                                                ? 'text-slate-600'
                                                : ringkasan.labaRugiTercatat >= 0
                                                  ? 'text-emerald-700'
                                                  : 'text-rose-700'
                                        "
                                    >
                                        {{ formatCurrency(ringkasan.labaRugiTercatat) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono">
                                        {{ formatCurrency(ringkasan.saldoKasTercatat) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-[11px] font-medium text-slate-600">
                                        Konsolidasi Parsial
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 5. Monitoring Administrasi BUMDes (Tahap 3) & Kesiapan Monitoring Evaluasi (Tahap 4) -->
            <section aria-labelledby="sec-administrasi" class="space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 id="sec-administrasi" class="text-base font-bold text-slate-900">
                                Monitoring Administrasi BUMDes (Instrumen A-I)
                            </h3>
                            <p class="text-xs text-slate-600">
                                {{ administrationSummary.identitas?.nama_bumdes || 'BUMDesa Dammar Wulan' }}, Desa {{ administrationSummary.identitas?.desa || 'Ciwuni' }}, Kecamatan {{ administrationSummary.identitas?.kecamatan || 'Kesugihan Kidul' }}, Kabupaten {{ administrationSummary.identitas?.kabupaten || 'Cilacap' }}
                            </p>
                        </div>
                        <Link
                            :href="route('portal.exec.admin')"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-blue-800 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-900"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">fact_check</span>
                            Kelola Instrumen &amp; Dokumen Privat
                        </Link>
                    </div>

                    <div v-if="administrationSummary.data_available && administrationSummary.stats" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div
                            v-for="aspek in administrationSummary.stats.aspect_stats"
                            :key="aspek.aspek"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                        >
                            <p class="text-[11px] font-bold text-slate-900">{{ aspek.label }}</p>
                            <div class="mt-1.5 flex items-baseline justify-between">
                                <span class="font-mono text-base font-bold text-blue-900">{{ aspek.persentase }}%</span>
                                <span class="text-[11px] text-slate-600">{{ aspek.lengkap }}/{{ aspek.total }}</span>
                            </div>
                        </div>
                    </div>
                    <p v-else class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        Checklist administrasi A-I siap diinisialisasi. Buka menu <strong>Administrasi BUMDes</strong> untuk mulai mengisi status dokumen legalitas, umum, keuangan, usaha, dan SDM.
                    </p>
                </div>

                <!-- 6. Monitoring dan Evaluasi -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Monitoring &amp; Evaluasi BUMDes (Skor 1-5)</h3>
                            <p class="text-xs text-slate-600">
                                Integrasi hasil monitoring unit usaha, keuangan, dan 5 aspek administrasi Kecamatan Kesugihan Kidul, Kabupaten Cilacap.
                            </p>
                        </div>
                        <Link
                            :href="route('portal.exec.evaluation', currentFilterParams)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-800 hover:bg-blue-100"
                        >
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">analytics</span>
                            Buka Halaman Evaluasi Lengkap
                        </Link>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-4">
                            <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-700">Radar Penilaian Lima Aspek (1-5)</h4>
                            <EvaluationRadarChart :scores="evaluation.radar_scores || []" />
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-4">
                            <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-700">Tren Skor &amp; Kelengkapan Antarperiode</h4>
                            <EvaluationTrendChart :series="evaluation.trend_series || []" />
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <a
                            v-for="u in (evaluation.unit_evaluations || [])"
                            :key="u.slug"
                            :href="u.url"
                            class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 transition hover:border-blue-300"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900">{{ u.unit }}</span>
                                <span
                                    class="rounded px-2 py-0.5 text-[10px] font-semibold"
                                    :class="
                                        u.kondisi === 'baik'
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : u.kondisi === 'perhatian'
                                              ? 'bg-amber-100 text-amber-800'
                                              : 'bg-rose-100 text-rose-800'
                                    "
                                >
                                    {{ u.kondisi === 'baik' ? 'Baik' : u.kondisi === 'perhatian' ? 'Perhatian' : 'Perlu Perbaikan' }}
                                </span>
                            </div>
                            <p class="mt-1.5 text-[11px] leading-relaxed text-slate-600">{{ u.ringkasan }}</p>
                        </a>
                    </div>
                </div>

                <!-- 7. Tindak Lanjut dan Rekomendasi Prioritas -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Tindak Lanjut &amp; Rekomendasi Pengelola</h3>
                            <p class="text-xs text-slate-600">
                                Ringkasan pekerjaan prioritas berdasarkan kelengkapan dokumen, temuan monitoring, dan kondisi operasional unit usaha.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 text-[11px] font-semibold">
                            <span class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-rose-800">
                                {{ evaluation.follow_up?.counts?.belum_ada || 0 }} Dokumen Belum Ada
                            </span>
                            <span class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-amber-800">
                                {{ (evaluation.follow_up?.counts?.belum_lengkap || 0) + (evaluation.follow_up?.counts?.perlu_diperbarui || 0) }} Dokumen Perlu Lengkapi/Update
                            </span>
                            <span class="rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-blue-800">
                                {{ evaluation.follow_up?.counts?.open_findings || 0 }} Temuan Terbuka
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <h4 class="text-xs font-bold uppercase tracking-wide text-slate-700">Catatan &amp; Isu Operasional Unit Usaha</h4>
                            <ul class="mt-2.5 space-y-2 text-xs">
                                <li
                                    v-for="(issue, idx) in (evaluation.follow_up?.unit_issues || []).slice(0, 4)"
                                    :key="idx"
                                    class="rounded-lg border border-slate-200 bg-white p-3"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900">{{ issue.unit }}</span>
                                        <a :href="issue.url" class="text-[11px] font-semibold text-blue-800 hover:underline">Lihat Unit</a>
                                    </div>
                                    <p class="mt-1 text-slate-700">{{ issue.masalah }}</p>
                                </li>
                            </ul>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase tracking-wide text-slate-700">Temuan &amp; Rekomendasi Belum Selesai</h4>
                                <Link :href="route('portal.exec.admin')" class="text-[11px] font-semibold text-blue-800 hover:underline">Kelola di Administrasi</Link>
                            </div>
                            <ul v-if="(evaluation.open_findings || []).length > 0" class="mt-2.5 space-y-2 text-xs">
                                <li
                                    v-for="f in evaluation.open_findings.slice(0, 4)"
                                    :key="f.id"
                                    class="rounded-lg border border-slate-200 bg-white p-3"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900">{{ f.temuan }}</span>
                                        <span class="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">{{ f.status_penyelesaian }}</span>
                                    </div>
                                    <p class="mt-1 text-slate-600">{{ f.rekomendasi }}</p>
                                </li>
                            </ul>
                            <p v-else class="mt-3 rounded-lg border border-dashed border-slate-300 bg-white px-3 py-4 text-xs text-slate-600">
                                Belum ada temuan terbuka pada periode ini. Anda tetap dapat menindaklanjuti kelengkapan {{ evaluation.follow_up?.counts?.belum_ada || 0 }} item administrasi yang masih berstatus Belum Ada melalui menu Administrasi BUMDes.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 8. Konsolidasi Modul Pembukuan, Posisi Keuangan & Rekonsiliasi Akuntansi (Tahap 6) -->
            <section v-if="accountingIntegration" class="space-y-5 rounded-2xl border border-blue-200 bg-white p-5">
                <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            Sinkronisasi Modul Keuangan &amp; Pembukuan BUMDes
                        </p>
                        <h3 class="mt-1 text-lg font-bold text-slate-900">
                            Posisi Kas, Rekonsiliasi Unit, Inventaris &amp; Neraca ({{ accountingIntegration.period_label }})
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Terhubung langsung dari Buku Kas Umum, Buku Besar, Laba Rugi, Arus Kas, Perubahan Ekuitas, Neraca, dan Register Inventaris secara read-only.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold">
                        <Link :href="route('portal.exec.book.transactions')" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-blue-900 hover:bg-blue-100">
                            Pembukuan ({{ accountingIntegration.sync_preview?.belum_tersinkron || 0 }} belum sinkron)
                        </Link>
                        <Link :href="route('portal.exec.book.monthly')" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-700 hover:bg-slate-100">
                            Laporan Bulanan
                        </Link>
                        <Link :href="route('portal.exec.book.annual')" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-700 hover:bg-slate-100">
                            Neraca &amp; Tahunan
                        </Link>
                        <Link :href="route('portal.exec.book.inventories')" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-slate-700 hover:bg-slate-100">
                            Inventaris
                        </Link>
                    </div>
                </div>

                <!-- 4 Kartu Posisi Akuntansi & Inventaris -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Saldo Kas &amp; Bank BKU (Periode)</p>
                        <p class="mt-1 font-mono text-lg font-bold text-blue-900">{{ formatCurrency(accountingIntegration.bku.saldo_akhir) }}</p>
                        <p class="mt-1 text-slate-600">Masuk: {{ formatCurrency(accountingIntegration.bku.pemasukan) }} | Keluar: {{ formatCurrency(accountingIntegration.bku.pengeluaran) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Laba Kotor &amp; Alokasi PAD (Periode)</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ formatCurrency(accountingIntegration.laba_rugi_periode.laba_kotor) }}</p>
                        <p class="mt-1 text-slate-600">PAD: {{ formatCurrency(accountingIntegration.laba_rugi_periode.alokasi_pad) }} | Ditahan: {{ formatCurrency(accountingIntegration.laba_rugi_periode.laba_bersih_ditahan) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Piutang &amp; Kewajiban (Neraca {{ accountingIntegration.posisi_keuangan_tahun.tahun }})</p>
                        <p class="mt-1 font-mono text-sm font-bold text-slate-900">
                            Piutang: {{ formatCurrency(accountingIntegration.posisi_keuangan_tahun.piutang_akuntansi) }} | Utang/PAD: {{ formatCurrency(accountingIntegration.posisi_keuangan_tahun.total_kewajiban) }}
                        </p>
                        <p class="mt-1 text-slate-600">Piutang unit operasional: {{ formatCurrency(accountingIntegration.piutang_kewajiban_operasional.piutang_unit) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Ringkasan Aset &amp; Inventaris</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ formatCurrency(accountingIntegration.inventaris.aset_tetap_nilai) }}</p>
                        <p class="mt-1 text-slate-600">Perlengkapan: {{ formatCurrency(accountingIntegration.inventaris.perlengkapan_nilai) }} | Persediaan: {{ formatCurrency(accountingIntegration.inventaris.persediaan_nilai) }}</p>
                    </div>
                </div>

                <!-- Tabel Rekonsiliasi 4 Unit Operasional vs Buku Besar Akuntansi -->
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                <th class="px-3 py-2.5">Unit Usaha</th>
                                <th class="px-3 py-2.5 text-right">Pendapatan Unit</th>
                                <th class="px-3 py-2.5 text-right">Pendapatan Pembukuan</th>
                                <th class="px-3 py-2.5 text-right">Pengeluaran Unit</th>
                                <th class="px-3 py-2.5 text-right">Pengeluaran Pembukuan</th>
                                <th class="px-3 py-2.5 text-right">Status Sinkronisasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="r in accountingIntegration.unit_reconciliation" :key="r.slug">
                                <td class="px-3 py-2.5 font-semibold text-slate-900">{{ r.nama }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ formatCurrency(r.operasional_pendapatan) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ formatCurrency(r.akuntansi_pendapatan) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ r.operasional_pengeluaran !== null ? formatCurrency(r.operasional_pengeluaran) : 'Belum Tercatat' }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ formatCurrency(r.akuntansi_pengeluaran) }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    <span class="rounded border px-2 py-0.5 text-[10px] font-semibold"
                                        :class="r.belum_tersinkron === 0 && Math.abs(r.selisih_pendapatan) < 10 ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900'">
                                        {{ r.belum_tersinkron > 0 ? r.belum_tersinkron + ' belum sinkron' : (Math.abs(r.selisih_pendapatan) < 10 ? 'Konsisten' : 'Selisih ' + formatCurrency(r.selisih_pendapatan)) }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Peringatan Akuntansi & Temuan Historis (Tidak Dikoreksi Otomatis) -->
                <div v-if="(accountingIntegration.warnings || []).length > 0" class="space-y-2">
                    <div
                        v-for="(w, idx) in accountingIntegration.warnings"
                        :key="idx"
                        class="rounded-xl border px-4 py-2.5 text-xs"
                        :class="w.tingkat === 'kritis' ? 'border-rose-300 bg-rose-50 text-rose-900' : w.tingkat === 'peringatan' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-blue-200 bg-blue-50 text-blue-900'"
                    >
                        <strong>{{ w.judul }}:</strong> {{ w.pesan }}
                    </div>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
