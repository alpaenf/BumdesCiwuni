<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    onlyVerified: { type: Boolean, default: false },
    unverifiedCount: { type: Number, default: 0 },
    printedAt: { type: String, default: '' },
    filters: { type: Object, required: true },
    accounts: { type: Array, default: () => [] },
    groupRecap: { type: Object, required: true },
    summary: { type: Object, required: true },
    accountOptions: { type: Array, default: () => [] },
});

const filterForm = ref({
    tahun: props.filters.tahun || new Date().getFullYear(),
    bulan: props.filters.bulan || new Date().getMonth() + 1,
    account_id: props.filters.account_id || '',
    kelompok_besar: props.filters.kelompok_besar || '',
    only_verified: Boolean(props.filters.only_verified),
});

const queryParams = computed(() =>
    Object.fromEntries(
        Object.entries(filterForm.value).filter(([, v]) => v !== '' && v !== null && v !== false)
    )
);

const applyFilter = () => {
    router.get(route('portal.exec.book.ledger'), queryParams.value, { preserveState: true, preserveScroll: true });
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
    <Head title="Buku Besar BUMDes" />

    <PortalLayout>
        <template #header>Buku Besar per Akun</template>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            Buku Besar Berpasangan (Debit dan Kredit)
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Buku Besar ({{ period.label }})
                        </h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <a :href="route('portal.exec.book.ledger.pdf', queryParams)" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            PDF
                        </a>
                        <a :href="route('portal.exec.book.ledger.excel', queryParams)" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                            Excel
                        </a>
                    </div>
                </div>

                <form @submit.prevent="applyFilter" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="grid grid-cols-2 gap-1.5">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">Bulan</label>
                            <select v-model="filterForm.bulan" class="w-full rounded-lg border-slate-300 text-xs">
                                <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-700">Tahun</label>
                            <input v-model="filterForm.tahun" type="number" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Akun Spesifik</label>
                        <select v-model="filterForm.account_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Semua Akun Aktif</option>
                            <option v-for="a in accountOptions" :key="a.id" :value="a.id">{{ a.kode_akun }} - {{ a.nama_akun }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Kelompok Akun</label>
                        <select v-model="filterForm.kelompok_besar" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Semua Kelompok</option>
                            <option value="aktiva">Aktiva</option>
                            <option value="kewajiban">Kewajiban</option>
                            <option value="ekuitas">Ekuitas</option>
                            <option value="pendapatan">Pendapatan</option>
                            <option value="beban">Beban</option>
                            <option value="alokasi">Alokasi PAD</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-1.5 text-xs font-medium text-slate-700">
                            <input v-model="filterForm.only_verified" type="checkbox" class="rounded border-slate-300 text-blue-700" />
                            Hanya Diverifikasi
                        </label>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full cursor-pointer rounded-lg bg-blue-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                            Tampilkan Buku Besar
                        </button>
                    </div>
                </form>

                <!-- Status Laporan & Peringatan Unverified -->
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-xs"
                    :class="summary.is_final_mode ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'">
                    <div>
                        <span class="font-bold">Status Laporan: {{ summary.report_status_label }}</span>
                        <span v-if="summary.unverified_count > 0" class="ml-1">
                            ({{ summary.unverified_count }} transaksi berstatus Tercatat / belum diverifikasi ikut dihitung).
                        </span>
                    </div>
                    <button
                        v-if="!filterForm.only_verified && summary.unverified_count > 0"
                        type="button"
                        @click="filterForm.only_verified = true; applyFilter();"
                        class="cursor-pointer rounded-lg bg-emerald-700 px-3 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800"
                    >
                        Prioritaskan Laporan Final (Hanya Diverifikasi)
                    </button>
                </div>

                <!-- Rekap 4 Kelompok Utama -->
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Kelompok Pendapatan</p>
                        <p class="mt-1 font-mono text-lg font-bold text-emerald-800">{{ formatRp(groupRecap.pendapatan.total_mutasi_periode) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Biaya Operasional</p>
                        <p class="mt-1 font-mono text-lg font-bold text-rose-800">{{ formatRp(groupRecap.biaya_operasional.total_mutasi_periode) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Perlengkapan (ATK &amp; Kebersihan)</p>
                        <p class="mt-1 font-mono text-lg font-bold text-rose-800">{{ formatRp(groupRecap.perlengkapan.total_mutasi_periode) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-blue-50/50 p-4">
                        <p class="text-[11px] font-semibold uppercase text-blue-900">Keseimbangan Debit &amp; Kredit</p>
                        <p class="mt-1 font-mono text-sm font-bold" :class="summary.is_balanced ? 'text-emerald-700' : 'text-rose-700'">
                            {{ formatRp(summary.total_debit) }} = {{ formatRp(summary.total_kredit) }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Daftar Mutasi per Akun -->
            <div v-for="acc in accounts" :key="acc.id" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-3">
                    <div>
                        <span class="font-mono text-xs font-bold text-blue-900">{{ acc.kode_akun }}</span>
                        <span class="ml-2 text-sm font-bold text-slate-900">{{ acc.nama_akun }}</span>
                    </div>
                    <div class="text-xs text-slate-600">
                        Normal: <strong class="uppercase">{{ acc.normal_saldo }}</strong> | Saldo Akhir: <strong class="font-mono text-slate-900">{{ formatRp(acc.saldo_akhir) }}</strong>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold uppercase text-slate-600">
                                <th class="px-4 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5">No. Transaksi</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                                <th class="px-4 py-2.5 text-right">Debit</th>
                                <th class="px-4 py-2.5 text-right">Kredit</th>
                                <th class="px-4 py-2.5 text-right">Saldo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr class="bg-slate-50/50 font-medium">
                                <td class="px-4 py-2.5 font-mono">{{ period.start_date }}</td>
                                <td class="px-4 py-2.5">-</td>
                                <td class="px-4 py-2.5">Saldo Awal Akun</td>
                                <td class="px-4 py-2.5 text-right">-</td>
                                <td class="px-4 py-2.5 text-right">-</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ formatRp(acc.saldo_awal) }}</td>
                            </tr>
                            <tr v-for="(line, i) in acc.entries" :key="i">
                                <td class="px-4 py-2.5 font-mono">{{ line.tanggal }}</td>
                                <td class="px-4 py-2.5 font-mono text-slate-700">{{ line.nomor_transaksi }}</td>
                                <td class="px-4 py-2.5 text-slate-700">
                                    {{ line.keterangan }}
                                    <span v-if="line.status === 'tercatat'" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                        Belum Diverifikasi
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ line.debit > 0 ? formatRp(line.debit) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ line.kredit > 0 ? formatRp(line.kredit) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-semibold">{{ formatRp(line.saldo) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-200 bg-slate-50 font-bold">
                                <td colspan="3" class="px-4 py-2.5 text-right">Total Mutasi Periode</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ formatRp(acc.total_debit) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ formatRp(acc.total_kredit) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-blue-900">{{ formatRp(acc.saldo_akhir) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div v-if="accounts.length === 0" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-xs text-slate-500">
                Belum ada mutasi akun pada periode ini.
            </div>
        </div>
    </PortalLayout>
</template>
