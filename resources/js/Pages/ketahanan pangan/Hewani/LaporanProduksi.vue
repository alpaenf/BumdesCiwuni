<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import KetahananPanganLayout from '@/Layouts/KetahananPangan/KetahananPanganLayout.vue';

const props = defineProps({
    unit: Object,
    user: Object,
    productions: Array,
    filters: Object,
    summary: Object,
});

const startDate = ref(props.filters.start_date || '');
const endDate = ref(props.filters.end_date || '');
const activePreset = ref(props.filters.filter_preset || '');
const isAllData = ref(Boolean(props.filters.is_all));

const applyFilter = () => {
    if (!startDate.value || !endDate.value) return;
    isAllData.value = false;
    activePreset.value = 'custom';
    router.get(route('kp.report.produksi'), {
        start_date: startDate.value,
        end_date: endDate.value,
        filter_preset: 'custom',
    }, { preserveState: true });
};

const filterThisMonth = () => {
    const d = new Date();
    const year = d.getFullYear();
    const month = d.getMonth() + 1;
    const start = `${year}-${String(month).padStart(2, '0')}-01`;
    const lastDay = new Date(year, month, 0).getDate();
    const end = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;

    startDate.value = start;
    endDate.value = end;
    isAllData.value = false;
    activePreset.value = 'this_month';

    router.get(route('kp.report.produksi'), {
        start_date: start,
        end_date: end,
        filter_preset: 'this_month',
    }, { preserveState: true });
};

const filterLastMonth = () => {
    const d = new Date();
    d.setDate(1);
    d.setMonth(d.getMonth() - 1);
    const year = d.getFullYear();
    const month = d.getMonth() + 1;
    const start = `${year}-${String(month).padStart(2, '0')}-01`;
    const lastDay = new Date(year, month, 0).getDate();
    const end = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;

    startDate.value = start;
    endDate.value = end;
    isAllData.value = false;
    activePreset.value = 'last_month';

    router.get(route('kp.report.produksi'), {
        start_date: start,
        end_date: end,
        filter_preset: 'last_month',
    }, { preserveState: true });
};

const filterAll = () => {
    startDate.value = '';
    endDate.value = '';
    isAllData.value = true;
    activePreset.value = 'all';

    router.get(route('kp.report.produksi'), {
        all: 1,
        filter_preset: 'all',
    }, { preserveState: true });
};

const pdfUrl = computed(() => route('kp.report.produksi.pdf', {
    start_date: isAllData.value ? undefined : (startDate.value || undefined),
    end_date: isAllData.value ? undefined : (endDate.value || undefined),
    all: isAllData.value ? 1 : undefined,
    filter_preset: activePreset.value || undefined,
}));

const formatDateId = (dateStr) => {
    if (!dateStr) return '-';
    const parts = String(dateStr).split('-');
    if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    return dateStr;
};

const periodLabel = computed(() => {
    if (isAllData.value || (!startDate.value && !endDate.value)) {
        return 'Semua Data Tercatat';
    }
    return `${formatDateId(startDate.value)} s/d ${formatDateId(endDate.value)}`;
});

const printReport = () => window.print();
const formatRp = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
</script>

<template>
    <KetahananPanganLayout title="Laporan Produksi Telur" :unit="unit" :user="user">
        <div class="mb-6 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs space-y-3 print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rekapitulasi Produksi Telur Harian</h4>
                    <p class="text-[11px] text-slate-500">Periode: {{ periodLabel }} ({{ productions.length }} catatan)</p>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <button
                        @click="filterThisMonth"
                        :class="['px-3 py-1.5 rounded-lg font-semibold transition-all cursor-pointer', activePreset === 'this_month' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700']"
                    >
                        Bulan Ini
                    </button>
                    <button
                        @click="filterLastMonth"
                        :class="['px-3 py-1.5 rounded-lg font-semibold transition-all cursor-pointer', activePreset === 'last_month' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700']"
                    >
                        Bulan Lalu
                    </button>
                    <button
                        @click="filterAll"
                        :class="['px-3 py-1.5 rounded-lg font-semibold transition-all cursor-pointer', isAllData ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700']"
                    >
                        Semua Data
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <input type="date" v-model="startDate" class="text-xs rounded-xl border-slate-200" />
                <span class="text-xs text-slate-400">s/d</span>
                <input type="date" v-model="endDate" class="text-xs rounded-xl border-slate-200" />
                <button @click="applyFilter" class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl cursor-pointer">
                    Filter
                </button>
                <button @click="printReport" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl flex items-center gap-1 cursor-pointer">
                    <span class="material-symbols-outlined text-sm">print</span>
                    Cetak
                </button>
                <a :href="pdfUrl" target="_blank" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                    Cetak PDF
                </a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden printable-area p-6">
            <div class="text-center pb-6 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900 uppercase">BUMDES CIWUNI - UNIT KETAHANAN PANGAN</h2>
                <h3 class="text-sm font-semibold text-slate-700 mt-1 uppercase">REKAP HASIL PRODUKSI BUDIDAYA AYAM PETELUR</h3>
                <p class="text-xs text-slate-500 mt-0.5">Periode: {{ periodLabel }}</p>
            </div>

            <div class="overflow-x-auto mt-4">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold border-b border-slate-300">
                        <tr>
                            <th class="p-2.5">No</th>
                            <th class="p-2.5">Tanggal</th>
                            <th class="p-2.5">Hari</th>
                            <th class="p-2.5 text-right">Produksi (btr)</th>
                            <th class="p-2.5 text-right">Produksi Telur Bagus (kg)</th>
                            <th class="p-2.5 text-center">Telur Retak (btr)</th>
                            <th class="p-2.5 text-center">Telur Rusak (btr)</th>
                            <th class="p-2.5 text-right">Harga @ Rp/kg</th>
                            <th class="p-2.5 text-right">Estimasi Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(p, idx) in productions" :key="p.id">
                            <td class="p-2.5 text-slate-400">{{ idx + 1 }}</td>
                            <td class="p-2.5 font-medium text-slate-800">{{ formatDateId(p.tanggal) }}</td>
                            <td class="p-2.5 text-slate-600">{{ p.hari || '-' }}</td>
                            <td class="p-2.5 text-right font-semibold text-blue-700">{{ Number(p.produksi_butir || 0).toLocaleString('id-ID') }}</td>
                            <td class="p-2.5 text-right font-bold text-emerald-700">{{ Number(p.produksi_kg).toFixed(2) }}</td>
                            <td class="p-2.5 text-center text-amber-600 font-semibold">{{ p.telur_retak_butir }}</td>
                            <td class="p-2.5 text-center text-rose-600 font-semibold">{{ p.telur_rusak_butir }}</td>
                            <td class="p-2.5 text-right text-slate-600">{{ formatRp(p.harga_per_kg) }}</td>
                            <td class="p-2.5 text-right font-bold text-slate-800">{{ formatRp(p.pendapatan_estimasi) }}</td>
                        </tr>
                        <tr v-if="productions.length === 0">
                            <td colspan="9" class="p-6 text-center text-slate-400">
                                Belum ada catatan produksi telur pada rentang tanggal ini. Klik <strong>Semua Data</strong> untuk menampilkan seluruh riwayat produksi.
                            </td>
                        </tr>
                        <tr class="bg-slate-100 font-bold text-slate-900 border-t-2 border-slate-300">
                            <td colspan="3" class="p-2.5 text-right">TOTAL PRODUKSI:</td>
                            <td class="p-2.5 text-right font-extrabold text-blue-800">{{ Number(summary.total_produksi_butir || 0).toLocaleString('id-ID') }} btr</td>
                            <td class="p-2.5 text-right font-extrabold text-emerald-800">{{ Number(summary.total_produksi_kg || 0).toFixed(2) }} kg</td>
                            <td class="p-2.5 text-center font-extrabold text-amber-800">{{ summary.total_retak_butir || 0 }} btr</td>
                            <td class="p-2.5 text-center font-extrabold text-rose-800">{{ summary.total_rusak_butir || 0 }} btr</td>
                            <td></td>
                            <td class="p-2.5 text-right font-extrabold text-slate-900">{{ formatRp(summary.total_estimasi_pendapatan || 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Tanda Tangan Cetak -->
            <div class="grid grid-cols-3 text-center text-xs text-slate-700 mt-10 pt-6 border-t border-slate-200 gap-4">
                <div>
                    <p>Mengetahui,</p>
                    <p class="font-bold mt-1">Direktur BUMDes Dammar Wulan</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">( ............................................ )</p>
                </div>
                <div>
                    <p>Mengetahui,</p>
                    <p class="font-bold mt-1">Bendahara BUMDes Dammar Wulan</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">( ............................................ )</p>
                </div>
                <div>
                    <p>Desa Ciwuni, {{ new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) }}</p>
                    <p class="font-bold mt-1">Manager Unit Ketahanan Pangan</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">( ............................................ )</p>
                </div>
            </div>
        </div>
    </KetahananPanganLayout>
</template>

<style>
@media print {
    body * { visibility: hidden; }
    .printable-area, .printable-area * { visibility: visible; }
    .printable-area { position: absolute; left: 0; top: 0; width: 100%; border: none !important; }
}
</style>
