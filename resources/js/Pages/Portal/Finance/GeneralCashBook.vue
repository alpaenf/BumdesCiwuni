<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    filters: { type: Object, required: true },
    opening: { type: Object, required: true },
    rows: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    cashAccounts: { type: Array, default: () => [] },
});

const filterForm = ref({
    tahun: props.filters.tahun || new Date().getFullYear(),
    bulan: props.filters.bulan || new Date().getMonth() + 1,
    start_date: props.filters.start_date || '',
    end_date: props.filters.end_date || '',
    category_id: props.filters.category_id || '',
    cash_account_id: props.filters.cash_account_id || '',
    only_verified: Boolean(props.filters.only_verified),
});

const queryParams = computed(() =>
    Object.fromEntries(
        Object.entries(filterForm.value).filter(([, v]) => v !== '' && v !== null && v !== false)
    )
);

const applyFilter = () => {
    router.get(route('portal.exec.book.bku'), queryParams.value, { preserveState: true, preserveScroll: true });
};

const formatRp = (val) => {
    const num = Number(val || 0);
    return (num < 0 ? '-Rp' : 'Rp') + Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
};

const monthOptions = [
    { value: 1, label: 'Januari' }, { value: 2, label: 'Februari' }, { value: 3, label: 'Maret' },
    { value: 4, label: 'April' }, { value: 5, label: 'Mei' }, { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' }, { value: 8, label: 'Agustus' }, { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' }, { value: 11, label: 'November' }, { value: 12, label: 'Desember' },
];
</script>

<template>
    <Head title="Buku Kas Umum BUMDes" />

    <PortalLayout>
        <template #header>Buku Kas Umum (BKU)</template>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            BUMDesa Dammar Wulan, Desa Ciwuni
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Buku Kas Umum ({{ period.label }})
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Bersumber tunggal dari Pencatatan Transaksi Keuangan (draft dan transaksi dibatalkan otomatis dikecualikan).
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            :href="route('portal.exec.book.transactions')"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Input Transaksi
                        </Link>
                        <a
                            :href="route('portal.exec.book.bku.pdf', queryParams)"
                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            PDF
                        </a>
                        <a
                            :href="route('portal.exec.book.bku.excel', queryParams)"
                            class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                            Excel
                        </a>
                    </div>
                </div>

                <!-- Filter Bar -->
                <form @submit.prevent="applyFilter" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-6">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Bulan &amp; Tahun</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select v-model="filterForm.bulan" class="rounded-lg border-slate-300 text-xs">
                                <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                            </select>
                            <input v-model="filterForm.tahun" type="number" class="rounded-lg border-slate-300 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Tanggal Mulai</label>
                        <input v-model="filterForm.start_date" type="date" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Tanggal Akhir</label>
                        <input v-model="filterForm.end_date" type="date" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Kategori</label>
                        <select v-model="filterForm.category_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Semua Kategori</option>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.nama_kategori }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Rekening Kas / Bank</label>
                        <select v-model="filterForm.cash_account_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Semua Kas &amp; Bank</option>
                            <option v-for="ca in cashAccounts" :key="ca.id" :value="ca.id">{{ ca.nama_kas_bank }}</option>
                        </select>
                    </div>
                    <div class="flex flex-col justify-end gap-2">
                        <label class="flex items-center gap-1.5 text-[11px] font-medium text-slate-700">
                            <input v-model="filterForm.only_verified" type="checkbox" class="rounded border-slate-300 text-blue-700" />
                            Hanya Diverifikasi
                        </label>
                        <button type="submit" class="cursor-pointer rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                            Terapkan
                        </button>
                    </div>
                </form>

                <!-- Peringatan unverified & Status Laporan -->
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-xs"
                    :class="summary.is_final_mode ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'">
                    <div>
                        <span class="font-bold">Status Laporan: {{ summary.report_status_label }}</span>
                        <span v-if="summary.unverified_count > 0 || summary.prior_unverified_count > 0" class="ml-1">
                            ({{ summary.unverified_count }} transaksi periode ini dan {{ summary.prior_unverified_count || 0 }} periode sebelumnya belum diverifikasi).
                        </span>
                    </div>
                    <button
                        v-if="!filterForm.only_verified && (summary.unverified_count > 0 || summary.prior_unverified_count > 0)"
                        type="button"
                        @click="filterForm.only_verified = true; applyFilter();"
                        class="cursor-pointer rounded-lg bg-emerald-700 px-3 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800"
                    >
                        Prioritaskan Laporan Final (Hanya Diverifikasi)
                    </button>
                </div>

                <!-- 4 KPI BKU -->
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Saldo Awal Periode</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ formatRp(summary.saldo_awal) }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                        <p class="text-[11px] font-semibold uppercase text-emerald-800">Total Pemasukan</p>
                        <p class="mt-1 font-mono text-lg font-bold text-emerald-800">{{ formatRp(summary.total_pemasukan) }}</p>
                    </div>
                    <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4">
                        <p class="text-[11px] font-semibold uppercase text-rose-800">Total Pengeluaran</p>
                        <p class="mt-1 font-mono text-lg font-bold text-rose-800">{{ formatRp(summary.total_pengeluaran) }}</p>
                    </div>
                    <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4">
                        <p class="text-[11px] font-semibold uppercase text-blue-900">Saldo Akhir BKU</p>
                        <p class="mt-1 font-mono text-lg font-bold text-blue-900">{{ formatRp(summary.saldo_akhir) }}</p>
                    </div>
                </div>
            </section>

            <!-- Tabel Buku Kas Umum -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3 text-right">Pemasukan</th>
                                <th class="px-4 py-3 text-right">Pengeluaran</th>
                                <th class="px-4 py-3 text-right">Saldo Berjalan</th>
                                <th class="px-4 py-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr class="bg-slate-50/80 font-semibold">
                                <td class="px-4 py-3 font-mono">0</td>
                                <td class="px-4 py-3 font-mono">{{ period.start_date }}</td>
                                <td class="px-4 py-3">Saldo Awal Periode</td>
                                <td class="px-4 py-3 text-right">-</td>
                                <td class="px-4 py-3 text-right">-</td>
                                <td class="px-4 py-3 text-right font-mono text-slate-900">{{ formatRp(summary.saldo_awal) }}</td>
                                <td class="px-4 py-3 text-slate-600">Kas &amp; Bank awal periode (terpisah dari pendapatan)</td>
                            </tr>
                            <tr v-for="r in rows" :key="r.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono">{{ r.no }}</td>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ r.tanggal }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900">{{ r.kategori }}</p>
                                    <p class="text-[11px] text-slate-500">{{ r.nomor_transaksi }} ({{ r.kas_bank }})</p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-700">
                                    {{ r.pemasukan > 0 ? formatRp(r.pemasukan) : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-rose-700">
                                    {{ r.pengeluaran > 0 ? formatRp(r.pengeluaran) : '-' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">
                                    {{ formatRp(r.saldo_berjalan) }}
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ r.keterangan }}
                                    <span v-if="r.status === 'tercatat'" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                        Belum Diverifikasi
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-slate-200 bg-blue-50/70 font-bold text-slate-900">
                                <td colspan="3" class="px-4 py-3 text-right">Total &amp; Saldo Akhir</td>
                                <td class="px-4 py-3 text-right font-mono text-emerald-800">{{ formatRp(summary.total_pemasukan) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-rose-800">{{ formatRp(summary.total_pengeluaran) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-blue-900">{{ formatRp(summary.saldo_akhir) }}</td>
                                <td class="px-4 py-3 text-[11px] text-slate-600">Saldo Awal + Pemasukan - Pengeluaran</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
