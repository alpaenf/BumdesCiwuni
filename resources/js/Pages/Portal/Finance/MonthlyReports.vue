<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    onlyVerified: { type: Boolean, default: false },
    verifiedCount: { type: Number, default: 0 },
    unverifiedCount: { type: Number, default: 0 },
    priorUnverifiedCount: { type: Number, default: 0 },
    reportStatusLabel: { type: String, default: '' },
    printedAt: { type: String, default: '' },
    bku: { type: Object, required: true },
    bukuBesar: { type: Object, required: true },
    consistency: { type: Object, default: () => ({}) },
    labaRugi: { type: Object, required: true },
    arusKas: { type: Object, required: true },
});

const filterForm = ref({
    tahun: props.period.tahun,
    bulan: props.period.bulan,
    only_verified: Boolean(props.onlyVerified),
});

const queryParams = computed(() =>
    Object.fromEntries(
        Object.entries(filterForm.value).filter(([, v]) => v !== '' && v !== null && v !== false)
    )
);

const applyFilter = () => {
    router.get(route('portal.exec.book.monthly'), queryParams.value, { preserveState: true, preserveScroll: true });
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
    <Head title="Laporan Keuangan Bulanan BUMDes" />

    <PortalLayout>
        <template #header>Laporan Keuangan Bulanan</template>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            BUMDesa Dammar Wulan, Desa Ciwuni, Kec. Kesugihan Kidul, Kab. Cilacap
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Laporan Keuangan Bulanan ({{ period.label }})
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Meliputi Laporan Laba Rugi, Laporan Arus Kas, Perhitungan PAD Desa, serta Ringkasan BKU &amp; Buku Besar.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a :href="route('portal.exec.book.monthly.pdf', queryParams)" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            Cetak PDF Bulanan
                        </a>
                        <a :href="route('portal.exec.book.monthly.excel', queryParams)" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                            Ekspor Excel
                        </a>
                    </div>
                </div>

                <form @submit.prevent="applyFilter" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Bulan</label>
                        <select v-model="filterForm.bulan" class="rounded-lg border-slate-300 text-xs">
                            <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Tahun</label>
                        <input v-model="filterForm.tahun" type="number" class="w-24 rounded-lg border-slate-300 text-xs" />
                    </div>
                    <label class="flex items-center gap-1.5 pb-2 text-xs font-medium text-slate-700">
                        <input v-model="filterForm.only_verified" type="checkbox" class="rounded border-slate-300 text-blue-700" />
                        Hanya Transaksi Diverifikasi (Laporan Final)
                    </label>
                    <button type="submit" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                        Tampilkan
                    </button>
                </form>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-2.5 text-xs"
                    :class="onlyVerified ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900'">
                    <div>
                        <span class="font-bold">Status Laporan: {{ reportStatusLabel }}</span>
                        <span v-if="unverifiedCount > 0 || priorUnverifiedCount > 0" class="ml-1">
                            ({{ unverifiedCount }} transaksi periode ini dan {{ priorUnverifiedCount }} periode sebelumnya berstatus Tercatat / belum diverifikasi).
                        </span>
                    </div>
                    <button
                        v-if="!filterForm.only_verified && (unverifiedCount > 0 || priorUnverifiedCount > 0)"
                        type="button"
                        @click="filterForm.only_verified = true; applyFilter();"
                        class="cursor-pointer rounded-lg bg-emerald-700 px-3 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800"
                    >
                        Prioritaskan Laporan Final (Hanya Diverifikasi)
                    </button>
                </div>
                <div v-if="labaRugi.pad_negative_warning" class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-900">
                    Peringatan Verifikasi PAD: {{ labaRugi.pad_dasar_label }} bernilai negatif ({{ formatRp(labaRugi.pad_dasar_nominal) }}), sehingga Alokasi PAD {{ labaRugi.pad_persentase }}% dihitung negatif ({{ formatRp(labaRugi.alokasi_pad) }}) karena batas minimum nol tidak aktif. Mohon verifikasi pengurus sebelum penetapan akhir.
                </div>
                <div v-else-if="labaRugi.pad_floored_to_zero" class="mt-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-xs text-blue-900">
                    Kebijakan Batas Minimum Nol Aktif: {{ labaRugi.pad_dasar_label }} bernilai negatif ({{ formatRp(labaRugi.pad_dasar_nominal) }}), sehingga Alokasi PAD ditetapkan menjadi Rp0 (perhitungan mentah: {{ formatRp(labaRugi.pad_terhitung_mentah) }}).
                </div>
            </section>

            <!-- Grid Laba Rugi & Arus Kas -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Laporan Laba Rugi -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                        <h3 class="text-sm font-bold text-slate-900">Laporan Laba Rugi ({{ period.label }})</h3>
                    </div>
                    <div class="p-5 text-xs">
                        <table class="w-full border-collapse">
                            <tbody class="divide-y divide-slate-100">
                                <tr class="bg-slate-50/60 font-bold"><td class="py-2">A. Pendapatan Usaha</td><td class="py-2 text-right"></td></tr>
                                <tr v-for="it in labaRugi.pendapatan_items" :key="it.kode_akun">
                                    <td class="py-2 pl-3 text-slate-700">{{ it.kode_akun }} - {{ it.nama_akun }}</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(it.total) }}</td>
                                </tr>
                                <tr v-if="labaRugi.pendapatan_items.length === 0">
                                    <td class="py-2 pl-3 text-slate-500">Belum ada pendapatan usaha tercatat</td>
                                    <td class="py-2 text-right font-mono">Rp0</td>
                                </tr>
                                <tr class="bg-emerald-50/60 font-bold text-emerald-900">
                                    <td class="py-2.5">Total Pendapatan Usaha</td>
                                    <td class="py-2.5 text-right font-mono">{{ formatRp(labaRugi.total_pendapatan_usaha) }}</td>
                                </tr>

                                <tr class="bg-slate-50/60 font-bold"><td class="py-2 pt-4">B. Pengeluaran / Beban Usaha</td><td class="py-2"></td></tr>
                                <tr><td class="py-2 pl-3 text-slate-700">1. Biaya Operasional</td><td class="py-2 text-right font-mono">{{ formatRp(labaRugi.total_operasional) }}</td></tr>
                                <tr><td class="py-2 pl-3 text-slate-700">2. Perlengkapan (ATK &amp; Kebersihan)</td><td class="py-2 text-right font-mono">{{ formatRp(labaRugi.total_perlengkapan) }}</td></tr>
                                <tr><td class="py-2 pl-3 text-slate-700">3. Peralatan (Beban Non-Aset)</td><td class="py-2 text-right font-mono">{{ formatRp(labaRugi.total_peralatan) }}</td></tr>
                                <tr class="bg-rose-50/60 font-bold text-rose-900">
                                    <td class="py-2.5">Total Pengeluaran Usaha</td>
                                    <td class="py-2.5 text-right font-mono">{{ formatRp(labaRugi.total_pengeluaran_usaha) }}</td>
                                </tr>

                                <tr class="border-t-2 border-slate-200 bg-blue-50/60 font-bold text-slate-900">
                                    <td class="py-2.5">C. Laba Kotor Usaha (A - B)</td>
                                    <td class="py-2.5 text-right font-mono">{{ formatRp(labaRugi.laba_kotor) }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pl-3 text-slate-700">D. Pendapatan Lain-lain (Non-Operasional)</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(labaRugi.total_pendapatan_lain) }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pl-3 text-slate-700">E. Beban Pajak &amp; Administrasi Bank</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(labaRugi.total_pajak_admin) }}</td>
                                </tr>
                                <tr class="bg-slate-100 font-bold text-slate-900">
                                    <td class="py-2.5">F. Laba Bersih Sebelum PAD (C + D - E)</td>
                                    <td class="py-2.5 text-right font-mono">{{ formatRp(labaRugi.laba_bersih_sebelum_pad) }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pl-3 text-slate-700">G. Alokasi PAD Desa ({{ labaRugi.pad_persentase }}% dari {{ labaRugi.pad_dasar_label }})</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(labaRugi.alokasi_pad) }}</td>
                                </tr>
                                <tr class="bg-slate-900 font-bold text-white">
                                    <td class="px-3 py-2.5">H. Laba Bersih / Ditahan Setelah PAD (F - G)</td>
                                    <td class="px-3 py-2.5 text-right font-mono">{{ formatRp(labaRugi.laba_bersih_ditahan) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Laporan Arus Kas -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                        <h3 class="text-sm font-bold text-slate-900">Laporan Arus Kas Aktual ({{ period.label }})</h3>
                    </div>
                    <div class="p-5 text-xs">
                        <table class="w-full border-collapse">
                            <tbody class="divide-y divide-slate-100">
                                <tr class="bg-slate-50/60 font-bold">
                                    <td class="py-2">I. Saldo Awal Kas &amp; Bank</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(arusKas.saldo_awal_total) }}</td>
                                </tr>
                                <tr><td class="py-1.5 pl-3 text-slate-600">Kas Tunai</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.saldo_awal_kas_tunai) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-600">Rekening Bank</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.saldo_awal_bank) }}</td></tr>

                                <tr class="bg-slate-50/60 font-bold"><td class="py-2 pt-3">II. Aktivitas Kas Masuk</td><td class="py-2"></td></tr>
                                <tr v-for="u in arusKas.aktivitas_pendapatan_unit" :key="u.label">
                                    <td class="py-1.5 pl-3 text-slate-700">{{ u.label }}</td>
                                    <td class="py-1.5 text-right font-mono">{{ formatRp(u.total) }}</td>
                                </tr>
                                <tr v-if="(arusKas.penerimaan_pendapatan_lain || 0) > 0">
                                    <td class="py-1.5 pl-3 text-slate-700">Pendapatan Lain-lain (Non-Operasional)</td>
                                    <td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.penerimaan_pendapatan_lain) }}</td>
                                </tr>
                                <tr v-if="arusKas.penerimaan_titipan > 0">
                                    <td class="py-1.5 pl-3 text-slate-700">Deposit / Titipan (Non-Laba)</td>
                                    <td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.penerimaan_titipan) }}</td>
                                </tr>
                                <tr v-if="arusKas.penyertaan_modal > 0">
                                    <td class="py-1.5 pl-3 text-slate-700">Penyertaan Modal (Ekuitas)</td>
                                    <td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.penyertaan_modal) }}</td>
                                </tr>
                                <tr class="bg-emerald-50/60 font-bold text-emerald-900">
                                    <td class="py-2">Jumlah Kas Masuk</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(arusKas.total_kas_masuk) }}</td>
                                </tr>

                                <tr class="bg-slate-50/60 font-bold"><td class="py-2 pt-3">III. Aktivitas Kas Keluar</td><td class="py-2"></td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Biaya Operasional</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.pengeluaran_operasional) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Perlengkapan</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.pengeluaran_perlengkapan) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Peralatan Non-Aset</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.pengeluaran_peralatan) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Pajak &amp; Administrasi Bank</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.pengeluaran_pajak_admin || 0) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Pembelian Aset Tetap</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.pembelian_aset_tetap) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Pembayaran Utang</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.pembayaran_utang) }}</td></tr>
                                <tr><td class="py-1.5 pl-3 text-slate-700">Penyetoran Kas PAD Desa Aktual</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKas.penyetoran_pad_aktual) }}</td></tr>
                                <tr class="bg-rose-50/60 font-bold text-rose-900">
                                    <td class="py-2">Jumlah Kas Keluar</td>
                                    <td class="py-2 text-right font-mono">{{ formatRp(arusKas.total_kas_keluar) }}</td>
                                </tr>

                                <tr class="border-t-2 border-slate-200 bg-blue-50/70 font-bold text-blue-900">
                                    <td class="py-2.5">Saldo Akhir Kas Aktual (Cocok dg BKU)</td>
                                    <td class="py-2.5 text-right font-mono">{{ formatRp(arusKas.saldo_akhir_kas) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Penelusuran Kebijakan PAD & Konsistensi Laporan -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-bold text-slate-900">Penelusuran Perhitungan Kebijakan PAD Desa</h3>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Kebijakan Aktif</dt>
                            <dd class="font-semibold text-slate-900">{{ labaRugi.pad_audit?.nama_kebijakan }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Dasar &amp; Tarif</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ labaRugi.pad_dasar_label }} x {{ labaRugi.pad_persentase }}%</dd>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Batas Minimum Nol</dt>
                            <dd class="font-semibold text-slate-900">{{ labaRugi.pad_batas_minimum_nol ? 'Aktif (Rp0 jika rugi)' : 'Nonaktif (Sesuai historis)' }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Alokasi PAD Terhitung vs Disetor Aktual</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ formatRp(labaRugi.alokasi_pad) }} vs {{ formatRp(labaRugi.pad_disetorkan_aktual) }}</dd>
                        </div>
                        <div class="flex justify-between pt-1">
                            <dt class="text-slate-600">Selisih PAD Belum Disetor</dt>
                            <dd class="font-mono font-bold text-blue-900">{{ formatRp(labaRugi.selisih_pad_belum_disetor) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 font-mono text-[11px] text-slate-700">
                        {{ labaRugi.pad_audit?.formula_text }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-bold text-slate-900">Validasi Konsistensi Antar-Laporan</h3>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Saldo Akhir Buku Kas Umum</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ formatRp(consistency.bku_saldo_akhir) }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Saldo Akhir Laporan Arus Kas</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ formatRp(consistency.arus_kas_saldo_akhir) }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1.5">
                            <dt class="text-slate-600">Saldo Kas &amp; Bank di Buku Besar</dt>
                            <dd class="font-mono font-semibold text-slate-900">{{ formatRp(consistency.buku_besar_kas_bank_akhir) }}</dd>
                        </div>
                        <div class="flex justify-between pt-1">
                            <dt class="text-slate-600">Status Rekonsiliasi &amp; Keseimbangan</dt>
                            <dd class="font-semibold" :class="consistency.is_kas_konsisten && consistency.buku_besar_balanced ? 'text-emerald-700' : 'text-rose-700'">
                                {{ consistency.is_kas_konsisten && consistency.buku_besar_balanced ? 'KONSISTEN & SEIMBANG' : 'PERLU PEMERIKSAAN' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
