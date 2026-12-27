<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
    unit: { type: Object, required: true },
    period: { type: Object, required: true },
    lastUpdated: { type: String, default: '' },
    dataAvailable: { type: Boolean, default: true },
    unavailableReason: { type: String, default: null },
    accountingNote: { type: String, default: null },
    quickActions: { type: Array, default: () => [] },
    kpiCards: { type: Array, default: () => [] },
    progressPanel: { type: Object, default: () => ({}) },
    statusRing: { type: Object, default: () => ({}) },
    monthlyChart: { type: Object, default: () => ({}) },
    recentTransactions: { type: Array, default: () => [] },
    distributionPanels: { type: Array, default: () => [] },
    financeCards: { type: Array, default: () => [] },
});

const unitTabs = [
    { slug: 'all', label: 'Semua Unit (Eksekutif)', icon: 'monitoring', href: () => route('portal.exec.dashboard', currentFilterParams.value) },
    { slug: 'simpan-pinjam', label: 'Simpan Pinjam', icon: 'savings', href: () => route('portal.exec.unit-dashboard', { slug: 'simpan-pinjam', ...currentFilterParams.value }) },
    { slug: 'wifi', label: 'Unit WiFi', icon: 'wifi', href: () => route('portal.exec.unit-dashboard', { slug: 'wifi', ...currentFilterParams.value }) },
    { slug: 'ketahanan-pangan', label: 'Ketahanan Pangan', icon: 'agriculture', href: () => route('portal.exec.unit-dashboard', { slug: 'ketahanan-pangan', ...currentFilterParams.value }) },
    { slug: 'perdagangan-besar', label: 'Perdagangan Besar', icon: 'local_shipping', href: () => route('portal.exec.unit-dashboard', { slug: 'perdagangan-besar', ...currentFilterParams.value }) },
];

const periodType = ref(props.period?.period_type || 'monthly');
const filterMonth = ref(props.period?.month || new Date().toISOString().slice(0, 7));
const filterQuarter = ref(props.period?.quarter || Math.ceil((new Date().getMonth() + 1) / 3));
const filterYear = ref(props.period?.year || new Date().getFullYear());
const startDate = ref(props.period?.start_date || '');
const endDate = ref(props.period?.end_date || '');
const isLoading = ref(false);

const yearOptions = computed(() => {
    const current = new Date().getFullYear();
    return [current - 2, current - 1, current, current + 1];
});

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

const applyFilter = () => {
    router.get(route('portal.exec.unit-dashboard', { slug: props.unit.slug }), currentFilterParams.value, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { isLoading.value = true; },
        onFinish: () => { isLoading.value = false; },
    });
};

const formatCurrency = (value) => {
    if (value === null || value === undefined) return 'Rp 0';
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));
};

const formatNumber = (num) => {
    if (num === null || num === undefined) return '0';
    return new Intl.NumberFormat('id-ID').format(Number(num));
};

const formatCardValue = (card) => {
    if (card.format === 'currency') return formatCurrency(card.value);
    if (card.format === 'kg') return `${Number(card.value || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 })} kg`;
    return card.suffix ? `${formatNumber(card.value)} ${card.suffix}` : formatNumber(card.value);
};

const formatItemValue = (item) => {
    if (item.format === 'currency') return formatCurrency(item.value);
    if (item.format === 'kg') return `${Number(item.value || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 })} kg`;
    return formatNumber(item.value);
};

const quickActionClasses = (tone) => ({
    emerald: 'from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white',
    blue: 'from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white',
    indigo: 'from-slate-800 to-slate-900 hover:from-slate-900 hover:to-black text-white',
}[tone] || 'from-blue-600 to-blue-700 text-white');

const kpiIconClasses = (tone) => ({
    blue: 'bg-blue-100 text-blue-700',
    emerald: 'bg-emerald-100 text-emerald-700',
    rose: 'bg-rose-100 text-rose-700',
    amber: 'bg-amber-100 text-amber-700',
    indigo: 'bg-indigo-100 text-indigo-700',
}[tone] || 'bg-slate-100 text-slate-700');

const financeCardClasses = (tone) => ({
    blue: 'from-blue-50 to-blue-100/60 border-blue-200 text-blue-950',
    emerald: 'from-emerald-50 to-emerald-100/60 border-emerald-200 text-emerald-950',
    indigo: 'from-indigo-50 to-indigo-100/60 border-indigo-200 text-indigo-950',
    amber: 'from-amber-50 to-amber-100/60 border-amber-200 text-amber-950',
    rose: 'from-rose-50 to-rose-100/60 border-rose-200 text-rose-950',
}[tone] || 'from-slate-50 to-slate-100 border-slate-200 text-slate-900');

const badgeClasses = (tone) => ({
    emerald: 'bg-emerald-100 text-emerald-800',
    blue: 'bg-blue-100 text-blue-800',
    amber: 'bg-amber-100 text-amber-800',
    rose: 'bg-rose-100 text-rose-800',
}[tone] || 'bg-slate-100 text-slate-700');

const ringDash = computed(() => {
    const pct = Math.max(0, Math.min(100, Number(props.statusRing?.percentage || 0)));
    return `${(pct * 2.513).toFixed(1)} 251.3`;
});

// Chart.js Grafik Keuangan Bulanan (identik gaya line filled PAMSIMAS)
const chartCanvas = ref(null);
let chartInstance = null;

const toAlphaColor = (color, alpha = 0.1) => {
    if (!color) return `rgba(37, 99, 235, ${alpha})`;
    const rgbMatch = color.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/);
    if (rgbMatch) {
        return `rgba(${rgbMatch[1]}, ${rgbMatch[2]}, ${rgbMatch[3]}, ${alpha})`;
    }
    return `rgba(37, 99, 235, ${alpha})`;
};

const renderChart = () => {
    if (!chartCanvas.value) return;
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }

    const labels = props.monthlyChart?.labels || [];
    const seriesA = props.monthlyChart?.seriesA || { label: 'Pendapatan', data: [], color: 'rgb(37, 99, 235)' };
    const seriesB = props.monthlyChart?.seriesB || { label: 'Pengeluaran', data: [], color: 'rgb(220, 38, 38)' };

    chartInstance = new Chart(chartCanvas.value, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: seriesA.label,
                    data: seriesA.data,
                    borderColor: seriesA.color || 'rgb(37, 99, 235)',
                    backgroundColor: toAlphaColor(seriesA.color || 'rgb(37, 99, 235)', 0.1),
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: seriesA.color || 'rgb(37, 99, 235)',
                },
                {
                    label: seriesB.label,
                    data: seriesB.data,
                    borderColor: seriesB.color || 'rgb(220, 38, 38)',
                    backgroundColor: toAlphaColor(seriesB.color || 'rgb(220, 38, 38)', 0.1),
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: seriesB.color || 'rgb(220, 38, 38)',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 12 },
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: Rp ${new Intl.NumberFormat('id-ID').format(ctx.parsed.y || 0)}`,
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (val) => 'Rp ' + new Intl.NumberFormat('id-ID', {
                            notation: 'compact',
                            compactDisplay: 'short',
                        }).format(val),
                    },
                    grid: { color: 'rgba(0, 0, 0, 0.05)' },
                },
                x: { grid: { display: false } },
            },
        },
    });
};

onMounted(renderChart);
watch(() => props.monthlyChart, renderChart, { deep: true });
onBeforeUnmount(() => {
    if (chartInstance) chartInstance.destroy();
});
</script>

<template>
    <Head :title="`Dashboard ${unit.nama} — Portal BUMDes`" />

    <PortalLayout>
        <template #header>Dashboard {{ unit.nama }}</template>

        <div class="space-y-6">
            <!-- Unit Switcher Tab Bar (seperti navigasi tab PAMSIMAS) -->
            <nav aria-label="Navigasi Dashboard Per Unit" class="rounded-2xl border border-slate-200 bg-white p-2 shadow-xs">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                    <Link
                        v-for="tab in unitTabs"
                        :key="tab.slug"
                        :href="tab.href()"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-blue-600"
                        :class="tab.slug === unit.slug
                            ? 'bg-blue-700 text-white shadow-xs'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                    >
                        <span class="material-symbols-outlined text-[17px]" aria-hidden="true">{{ tab.icon }}</span>
                        <span>{{ tab.label }}</span>
                    </Link>
                </div>
            </nav>

            <!-- Header Unit & Filter Periode -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">{{ unit.icon }}</span>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-700">
                                Portal BUMDes Dammar Wulan • Dashboard Unit Usaha
                            </p>
                            <h2 class="mt-0.5 text-xl font-bold text-slate-900 sm:text-2xl">
                                Dashboard {{ unit.nama }}
                            </h2>
                            <p class="mt-0.5 text-xs text-slate-600">
                                {{ unit.subtitle }} • Periode: <strong class="text-slate-900">{{ period.label }}</strong>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Periode</label>
                            <select v-model="periodType" class="rounded-xl border-slate-200 text-xs font-medium">
                                <option value="monthly">Bulanan</option>
                                <option value="quarterly">Triwulan</option>
                                <option value="yearly">Tahunan</option>
                                <option value="custom">Kustom</option>
                            </select>
                        </div>

                        <div v-if="periodType === 'monthly'">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Bulan</label>
                            <input type="month" v-model="filterMonth" class="rounded-xl border-slate-200 text-xs" />
                        </div>

                        <template v-else-if="periodType === 'quarterly'">
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Triwulan</label>
                                <select v-model="filterQuarter" class="rounded-xl border-slate-200 text-xs">
                                    <option :value="1">TW 1</option>
                                    <option :value="2">TW 2</option>
                                    <option :value="3">TW 3</option>
                                    <option :value="4">TW 4</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Tahun</label>
                                <select v-model="filterYear" class="rounded-xl border-slate-200 text-xs">
                                    <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>
                        </template>

                        <div v-else-if="periodType === 'yearly'">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Tahun</label>
                            <select v-model="filterYear" class="rounded-xl border-slate-200 text-xs">
                                <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>

                        <template v-else>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Dari</label>
                                <input type="date" v-model="startDate" class="rounded-xl border-slate-200 text-xs" />
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Sampai</label>
                                <input type="date" v-model="endDate" class="rounded-xl border-slate-200 text-xs" />
                            </div>
                        </template>

                        <button
                            type="button"
                            @click="applyFilter"
                            :disabled="isLoading"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-xl bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800 disabled:opacity-60 cursor-pointer"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt</span>
                            <span>{{ isLoading ? 'Memuat...' : 'Terapkan' }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <div v-if="!dataAvailable" class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center text-sm text-amber-900">
                Data untuk {{ unit.nama }} belum tersedia: {{ unavailableReason || 'Tabel unit belum terinisialisasi.' }}
            </div>

            <template v-else>
                <!-- 1. Quick Actions (3 Kartu Gradien Gaya PAMSIMAS) -->
                <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <a
                        v-for="action in quickActions"
                        :key="action.title"
                        :href="action.href"
                        class="group flex items-center justify-between rounded-2xl bg-gradient-to-br p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                        :class="quickActionClasses(action.tone)"
                    >
                        <div class="pr-3">
                            <h3 class="text-base font-bold leading-snug">{{ action.title }}</h3>
                            <p class="mt-1 text-xs opacity-85">{{ action.subtitle }}</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20 transition-colors group-hover:bg-white/30">
                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">{{ action.icon }}</span>
                        </div>
                    </a>
                </section>

                <!-- 2. 4 Kartu KPI Utama (Gaya PAMSIMAS) -->
                <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div
                        v-for="card in kpiCards"
                        :key="card.label"
                        class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full" :class="kpiIconClasses(card.tone)">
                                <span class="material-symbols-outlined text-xl" aria-hidden="true">{{ card.icon }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-medium text-slate-500">{{ card.label }}</p>
                                <p class="mt-0.5 truncate font-mono text-base font-bold text-slate-900 sm:text-lg">
                                    {{ formatCardValue(card) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 3. Baris 2 Kolom: Progress Pembayaran/Operasional + Status Ring Donut (Gaya PAMSIMAS) -->
                <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Panel Kiri: Rincian & Progress Bar -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <h3 class="text-base font-bold text-slate-900">{{ progressPanel.title }}</h3>

                        <div class="mt-4 space-y-3">
                            <div
                                v-for="row in progressPanel.rows"
                                :key="row.label"
                                class="flex items-center justify-between gap-2 pb-2.5"
                                :class="row.highlight
                                    ? 'rounded-xl bg-blue-50 px-3.5 py-3 border border-blue-100'
                                    : 'border-b border-slate-100'"
                            >
                                <span :class="row.highlight ? 'text-xs font-bold text-blue-950' : 'text-xs text-slate-600'">
                                    {{ row.label }}
                                </span>
                                <span
                                    class="font-mono font-bold"
                                    :class="row.highlight ? 'text-base text-blue-800' : 'text-sm text-slate-900'"
                                >
                                    {{ formatCurrency(row.value) }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-5">
                            <div class="mb-1.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-600">{{ progressPanel.progressLabel }}</span>
                                <span class="font-bold text-slate-900">{{ progressPanel.progressPct }}%</span>
                            </div>
                            <div class="h-3 w-full overflow-hidden rounded-full bg-slate-200">
                                <div
                                    class="h-full rounded-full bg-blue-600 transition-all duration-300"
                                    :style="{ width: `${Math.min(100, Math.max(0, Number(progressPanel.progressPct || 0)))}%` }"
                                ></div>
                            </div>
                            <p class="mt-1.5 text-[11px] text-slate-500">{{ progressPanel.progressMeta }}</p>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3">
                            <div
                                v-for="box in progressPanel.boxes"
                                :key="box.label"
                                class="rounded-xl p-3.5"
                                :class="box.tone === 'rose'
                                    ? 'bg-rose-50 text-rose-900'
                                    : box.tone === 'emerald'
                                        ? 'bg-emerald-50 text-emerald-900'
                                        : 'bg-blue-50 text-blue-900'"
                            >
                                <p class="text-[11px] font-medium opacity-80">{{ box.label }}</p>
                                <p class="mt-1 font-mono text-lg font-extrabold">{{ box.value }}</p>
                                <p class="mt-0.5 text-[10.5px] opacity-75">{{ box.sub }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Panel Kanan: SVG Ring Status (Identik Gaya PAMSIMAS) -->
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <h3 class="text-base font-bold text-slate-900">{{ statusRing.title }}</h3>

                        <div class="my-4 flex items-center justify-center">
                            <div class="relative h-48 w-48">
                                <svg class="h-full w-full -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
                                    <circle cx="50" cy="50" r="40" fill="none" stroke="#e2e8f0" stroke-width="10" />
                                    <circle
                                        cx="50"
                                        cy="50"
                                        r="40"
                                        fill="none"
                                        stroke="#1d4ed8"
                                        stroke-width="10"
                                        :stroke-dasharray="ringDash"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <div class="text-center">
                                        <p class="text-3xl font-extrabold text-slate-900">{{ statusRing.percentage }}%</p>
                                        <p class="text-xs font-medium text-slate-500">{{ statusRing.centerLabel }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 border-t border-slate-100 pt-4 text-center">
                            <div>
                                <div class="flex items-center justify-center gap-1.5 text-xs text-slate-600">
                                    <span class="h-2.5 w-2.5 rounded-full bg-blue-700"></span>
                                    <span>{{ statusRing.primaryLabel }}</span>
                                </div>
                                <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ statusRing.primaryValue }}</p>
                            </div>
                            <div>
                                <div class="flex items-center justify-center gap-1.5 text-xs text-slate-600">
                                    <span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                                    <span>{{ statusRing.secondaryLabel }}</span>
                                </div>
                                <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ statusRing.secondaryValue }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 4. Grafik Keuangan Bulanan 6 Bulan (Identik Gaya PAMSIMAS) -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h3 class="mb-4 text-base font-bold text-slate-900">{{ monthlyChart.title }}</h3>
                    <div class="relative h-64 sm:h-80">
                        <canvas ref="chartCanvas"></canvas>
                    </div>
                    <div class="mt-4 flex justify-center gap-6 text-sm text-slate-600">
                        <div class="flex items-center">
                            <span class="mr-2 h-4 w-4 rounded" :style="{ backgroundColor: monthlyChart.seriesA?.color || 'rgb(37, 99, 235)' }"></span>
                            <span>{{ monthlyChart.seriesA?.label }}</span>
                        </div>
                        <div class="flex items-center">
                            <span class="mr-2 h-4 w-4 rounded" :style="{ backgroundColor: monthlyChart.seriesB?.color || 'rgb(220, 38, 38)' }"></span>
                            <span>{{ monthlyChart.seriesB?.label }}</span>
                        </div>
                    </div>
                </section>

                <!-- 5. Transaksi Terakhir Unit (Gaya PAMSIMAS) -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Transaksi Terakhir {{ unit.nama }}</h3>
                            <p class="text-xs text-slate-500">10 aktivitas transaksi terbaru yang tercatat pada database unit</p>
                        </div>
                        <a
                            :href="unit.report_url"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:text-blue-800 hover:underline"
                        >
                            <span>Lihat Laporan Lengkap</span>
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_forward</span>
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                                    <th class="px-4 py-3 font-semibold">Pelanggan / Nasabah</th>
                                    <th class="px-4 py-3 font-semibold">Uraian Transaksi</th>
                                    <th class="px-4 py-3 font-semibold">Status</th>
                                    <th class="px-4 py-3 text-right font-semibold">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr v-for="t in recentTransactions" :key="t.id" class="hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ t.tanggal }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ t.subjek }}</p>
                                        <p class="text-[11px] text-slate-500">{{ t.sub_detail }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ t.uraian }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold" :class="badgeClasses(t.status_tone)">
                                            {{ t.status }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono font-bold text-slate-900">
                                        {{ formatCurrency(t.nominal) }}
                                    </td>
                                </tr>
                                <tr v-if="recentTransactions.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                        Belum ada catatan transaksi terbaru pada unit ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- 6. Panel Distribusi 2 Kolom (Gaya Distribusi Wilayah/Kategori PAMSIMAS) -->
                <section v-if="distributionPanels.length > 0" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div
                        v-for="panel in distributionPanels"
                        :key="panel.title"
                        class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs"
                    >
                        <h3 class="mb-4 text-base font-bold text-slate-900">{{ panel.title }}</h3>
                        <div v-if="panel.items && panel.items.length > 0" class="space-y-3.5">
                            <div v-for="item in panel.items" :key="item.label">
                                <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                                    <span class="font-medium text-slate-700">{{ item.label }}</span>
                                    <span class="shrink-0 font-mono font-bold text-slate-900">
                                        {{ formatItemValue(item) }} <span class="font-sans font-normal text-slate-500">({{ item.pct }}%)</span>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-full rounded-full bg-blue-700 transition-all duration-300"
                                        :style="{ width: `${Math.min(100, Math.max(0, Number(item.pct || 0)))}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="py-6 text-center text-xs text-slate-500">
                            Belum ada data rincian pada periode ini.
                        </p>
                    </div>
                </section>

                <!-- 7. Ringkasan Keuangan Periode (4 Kartu Gaya PAMSIMAS) -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Ringkasan Keuangan {{ unit.nama }}</h3>
                            <p class="text-xs text-slate-500">Periode: {{ period.label }} • Diperbarui: {{ lastUpdated }}</p>
                        </div>
                        <a
                            :href="unit.operational_url"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">open_in_new</span>
                            <span>Masuk Aplikasi Unit</span>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div
                            v-for="fc in financeCards"
                            :key="fc.label"
                            class="rounded-xl border bg-gradient-to-br p-4"
                            :class="financeCardClasses(fc.tone)"
                        >
                            <p class="text-xs font-semibold opacity-80">{{ fc.label }}</p>
                            <p class="mt-1.5 font-mono text-lg font-extrabold">{{ formatCurrency(fc.value) }}</p>
                            <p class="mt-1 text-[11px] opacity-75">{{ fc.sub }}</p>
                        </div>
                    </div>

                    <p v-if="accountingNote" class="mt-4 border-t border-slate-100 pt-3 text-[11px] text-slate-500">
                        {{ accountingNote }}
                    </p>
                </section>
            </template>
        </div>
    </PortalLayout>
</template>
