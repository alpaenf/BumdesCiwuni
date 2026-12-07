<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    tahun: { type: Number, required: true },
    onlyVerified: { type: Boolean, default: false },
    unverifiedCount: { type: Number, default: 0 },
    reportStatusLabel: { type: String, default: '' },
    printedAt: { type: String, default: '' },
    rekapKas: { type: Object, required: true },
    labaRugiTahunan: { type: Object, required: true },
    arusKasTahunan: { type: Object, required: true },
    perubahanEkuitas: { type: Object, required: true },
    neraca: { type: Object, required: true },
    openingAudit: { type: Object, required: true },
    inventoryReconciliation: { type: Object, required: true },
    findings: { type: Array, default: () => [] },
    reconciliation: { type: Object, required: true },
    historicalReference: { type: Object, required: true },
});

const activeTab = ref('rekap');
const tahunInput = ref(props.tahun);
const onlyVerifiedInput = ref(Boolean(props.onlyVerified));

const queryParams = computed(() => {
    const p = { tahun: tahunInput.value };
    if (onlyVerifiedInput.value) p.only_verified = 1;
    return p;
});

const applyFilter = () => {
    router.get(route('portal.exec.book.annual'), queryParams.value, { preserveState: true, preserveScroll: true });
};

const importForm = useForm({ tahun: props.tahun });
const importHistorical = () => {
    importForm.tahun = tahunInput.value;
    importForm.post(route('portal.exec.book.annual.import-historical'), { preserveScroll: true });
};

const formatRp = (val) => {
    const num = Number(val || 0);
    return (num < 0 ? '-Rp' : 'Rp') + Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
};

const tabs = [
    { id: 'rekap', label: '1. Rekap Kas Jan-Des' },
    { id: 'lr_ak', label: '2. Laba Rugi & Arus Kas Tahunan' },
    { id: 'ekuitas', label: '3. Perubahan Ekuitas' },
    { id: 'neraca', label: '4. Laporan Neraca' },
    { id: 'historis', label: '5. Referensi & Audit Saldo Awal' },
];
</script>

<template>
    <Head :title="'Laporan Keuangan Tahunan ' + tahun" />

    <PortalLayout>
        <template #header>Laporan Tahunan, Ekuitas &amp; Neraca</template>

        <div class="space-y-6">
            <!-- Header & Kontrol Tahun -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            BUMDesa Dammar Wulan, Desa Ciwuni, Kec. Kesugihan Kidul
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Laporan Keuangan Tahunan ({{ tahun }})
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Terhubung langsung dari Rekap Kas Jan-Des, Laba Rugi, Arus Kas, Perubahan Ekuitas, Neraca, dan Register Inventaris.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a :href="route('portal.exec.book.annual.pdf', queryParams)" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            Cetak PDF Tahunan
                        </a>
                        <a :href="route('portal.exec.book.annual.excel', queryParams)" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                            Ekspor Excel
                        </a>
                    </div>
                </div>

                <form @submit.prevent="applyFilter" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
                    <div>
                        <label for="tahun-annual" class="mb-1 block text-[11px] font-semibold text-slate-700">Tahun Buku</label>
                        <input id="tahun-annual" v-model="tahunInput" type="number" min="2018" max="2100" class="w-28 rounded-lg border-slate-300 text-xs" />
                    </div>
                    <label class="flex cursor-pointer items-center gap-1.5 pb-2 text-xs font-medium text-slate-700">
                        <input v-model="onlyVerifiedInput" type="checkbox" class="rounded border-slate-300 text-blue-700" />
                        Hanya Transaksi Diverifikasi (Laporan Final)
                    </label>
                    <button type="submit" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                        Muat Laporan {{ tahunInput }}
                    </button>
                    <div class="ml-auto flex items-center gap-2 text-xs">
                        <span class="rounded-lg border px-3 py-1.5 font-semibold"
                            :class="onlyVerified ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900'">
                            {{ reportStatusLabel }}
                        </span>
                    </div>
                </form>

                <!-- Temuan Rekonsiliasi & Keseimbangan -->
                <div v-if="findings.length > 0" class="mt-4 space-y-2">
                    <div
                        v-for="(f, idx) in findings"
                        :key="idx"
                        class="rounded-xl border px-4 py-2.5 text-xs"
                        :class="f.tingkat === 'kritis' ? 'border-rose-300 bg-rose-50 text-rose-900' : f.tingkat === 'peringatan' ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-blue-200 bg-blue-50 text-blue-900'"
                    >
                        <strong>{{ f.judul }}:</strong> {{ f.pesan }}
                    </div>
                </div>

                <!-- 5 Ringkasan KPI Tahunan -->
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Pendapatan Usaha {{ tahun }}</p>
                        <p class="mt-1 font-mono text-lg font-bold text-emerald-800">{{ formatRp(labaRugiTahunan.total_pendapatan_usaha) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Laba Bersih Ditahan</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ formatRp(labaRugiTahunan.laba_bersih_ditahan) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Saldo Akhir Kas 31 Des</p>
                        <p class="mt-1 font-mono text-lg font-bold text-blue-900">{{ formatRp(arusKasTahunan.saldo_akhir_kas) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Ekuitas Akhir {{ tahun }}</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ formatRp(perubahanEkuitas.ekuitas_akhir_total) }}</p>
                    </div>
                    <div class="rounded-xl border p-4" :class="neraca.is_seimbang ? 'border-emerald-200 bg-emerald-50/60' : 'border-rose-300 bg-rose-50/70'">
                        <p class="text-[11px] font-semibold uppercase" :class="neraca.is_seimbang ? 'text-emerald-800' : 'text-rose-900'">
                            Status Neraca {{ tahun }}
                        </p>
                        <p class="mt-1 font-mono text-sm font-bold" :class="neraca.is_seimbang ? 'text-emerald-800' : 'text-rose-900'">
                            {{ neraca.is_seimbang ? 'SEIMBANG (Selisih Rp0)' : 'SELISIH ' + formatRp(neraca.selisih_neraca) }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Tab Navigasi Sub-Laporan Tahunan -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="t in tabs"
                    :key="t.id"
                    type="button"
                    @click="activeTab = t.id"
                    class="cursor-pointer rounded-xl border px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === t.id ? 'border-blue-800 bg-blue-800 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                >
                    {{ t.label }}
                </button>
            </div>

            <!-- TAB 1: REKAP KAS JAN-DES -->
            <section v-if="activeTab === 'rekap'" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                    <h3 class="text-sm font-bold text-slate-900">Rekapitulasi Kas &amp; Kinerja Bulanan (Januari - Desember {{ tahun }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-right text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                <th class="px-3 py-2.5 text-left">Bulan</th>
                                <th class="px-3 py-2.5">Saldo Awal</th>
                                <th class="px-3 py-2.5">Pend. Usaha</th>
                                <th class="px-3 py-2.5">Beban Usaha</th>
                                <th class="px-3 py-2.5">Laba Kotor</th>
                                <th class="px-3 py-2.5">PAD Desa</th>
                                <th class="px-3 py-2.5">Laba Ditahan</th>
                                <th class="px-3 py-2.5">Modal / Titipan</th>
                                <th class="px-3 py-2.5">Aset / Utang / PAD Setor</th>
                                <th class="px-3 py-2.5">Saldo Akhir Kas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono">
                            <tr v-for="m in rekapKas.months" :key="m.bulan" class="hover:bg-slate-50/80">
                                <td class="px-3 py-2 text-left font-sans font-semibold text-slate-900">
                                    {{ m.bulan_nama }}
                                    <span v-if="m.unverified_count > 0" class="ml-1 rounded bg-amber-100 px-1 py-0.5 text-[9px] text-amber-800">{{ m.unverified_count }}</span>
                                </td>
                                <td class="px-3 py-2">{{ formatRp(m.saldo_awal) }}</td>
                                <td class="px-3 py-2 text-emerald-700">{{ formatRp(m.total_pendapatan_usaha) }}</td>
                                <td class="px-3 py-2 text-rose-700">{{ formatRp(m.total_pengeluaran_usaha) }}</td>
                                <td class="px-3 py-2 font-semibold">{{ formatRp(m.laba_kotor) }}</td>
                                <td class="px-3 py-2">{{ formatRp(m.alokasi_pad) }}</td>
                                <td class="px-3 py-2">{{ formatRp(m.laba_bersih_ditahan) }}</td>
                                <td class="px-3 py-2">{{ formatRp(m.penyertaan_modal + m.penerimaan_titipan) }}</td>
                                <td class="px-3 py-2">{{ formatRp(m.pembelian_aset_tetap + m.pembayaran_utang + m.penyetoran_pad_aktual) }}</td>
                                <td class="px-3 py-2 font-bold text-blue-900">{{ formatRp(m.saldo_akhir_kas) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-slate-200 bg-blue-50/70 font-mono font-bold text-slate-900">
                                <td class="px-3 py-2.5 text-left font-sans">TOTAL / AKHIR {{ tahun }}</td>
                                <td class="px-3 py-2.5">{{ formatRp(rekapKas.totals.saldo_awal) }}</td>
                                <td class="px-3 py-2.5 text-emerald-800">{{ formatRp(rekapKas.totals.total_pendapatan_usaha) }}</td>
                                <td class="px-3 py-2.5 text-rose-800">{{ formatRp(rekapKas.totals.total_pengeluaran_usaha) }}</td>
                                <td class="px-3 py-2.5">{{ formatRp(rekapKas.totals.laba_kotor) }}</td>
                                <td class="px-3 py-2.5">{{ formatRp(rekapKas.totals.alokasi_pad) }}</td>
                                <td class="px-3 py-2.5">{{ formatRp(rekapKas.totals.laba_bersih_ditahan) }}</td>
                                <td class="px-3 py-2.5">{{ formatRp(rekapKas.totals.penyertaan_modal + rekapKas.totals.penerimaan_titipan) }}</td>
                                <td class="px-3 py-2.5">{{ formatRp(rekapKas.totals.pembelian_aset_tetap + rekapKas.totals.pembayaran_utang + rekapKas.totals.penyetoran_pad_aktual) }}</td>
                                <td class="px-3 py-2.5 text-blue-900">{{ formatRp(rekapKas.totals.saldo_akhir_kas) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <!-- TAB 2: LABA RUGI & ARUS KAS TAHUNAN -->
            <section v-if="activeTab === 'lr_ak'" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                    <h3 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">Laporan Laba Rugi Tahunan ({{ tahun }})</h3>
                    <table class="mt-3 w-full border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            <tr class="font-bold"><td class="py-2">A. Pendapatan Usaha</td><td></td></tr>
                            <tr v-for="p in labaRugiTahunan.pendapatan_items" :key="p.kode_akun">
                                <td class="py-1.5 pl-3 text-slate-700">{{ p.kode_akun }} - {{ p.nama_akun }}</td>
                                <td class="py-1.5 text-right font-mono">{{ formatRp(p.total) }}</td>
                            </tr>
                            <tr class="bg-emerald-50/70 font-bold text-emerald-900">
                                <td class="py-2">Total Pendapatan Usaha</td>
                                <td class="py-2 text-right font-mono">{{ formatRp(labaRugiTahunan.total_pendapatan_usaha) }}</td>
                            </tr>
                            <tr class="font-bold"><td class="py-2 pt-3">B. Beban Usaha</td><td></td></tr>
                            <tr><td class="py-1.5 pl-3">1. Biaya Operasional</td><td class="py-1.5 text-right font-mono">{{ formatRp(labaRugiTahunan.total_operasional) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">2. Perlengkapan</td><td class="py-1.5 text-right font-mono">{{ formatRp(labaRugiTahunan.total_perlengkapan) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">3. Peralatan Non-Aset</td><td class="py-1.5 text-right font-mono">{{ formatRp(labaRugiTahunan.total_peralatan) }}</td></tr>
                            <tr class="bg-rose-50/70 font-bold text-rose-900">
                                <td class="py-2">Total Pengeluaran Usaha</td>
                                <td class="py-2 text-right font-mono">{{ formatRp(labaRugiTahunan.total_pengeluaran_usaha) }}</td>
                            </tr>
                            <tr class="bg-blue-50/70 font-bold text-slate-900">
                                <td class="py-2">C. Laba Kotor Tahunan</td>
                                <td class="py-2 text-right font-mono">{{ formatRp(labaRugiTahunan.laba_kotor) }}</td>
                            </tr>
                            <tr><td class="py-1.5 pl-3">D. Pendapatan Lain-lain (4109)</td><td class="py-1.5 text-right font-mono">{{ formatRp(labaRugiTahunan.total_pendapatan_lain) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">E. Pajak &amp; Administrasi Bank (5109)</td><td class="py-1.5 text-right font-mono">{{ formatRp(labaRugiTahunan.total_pajak_admin) }}</td></tr>
                            <tr class="bg-slate-100 font-bold">
                                <td class="py-2">F. Laba Bersih Sebelum PAD</td>
                                <td class="py-2 text-right font-mono">{{ formatRp(labaRugiTahunan.laba_bersih_sebelum_pad) }}</td>
                            </tr>
                            <tr><td class="py-1.5 pl-3">G. Akumulasi Alokasi PAD Desa (Kebijakan Aktif)</td><td class="py-1.5 text-right font-mono">{{ formatRp(labaRugiTahunan.alokasi_pad) }}</td></tr>
                            <tr class="bg-slate-900 font-bold text-white">
                                <td class="px-3 py-2.5">H. Laba Bersih Ditahan Setelah PAD</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ formatRp(labaRugiTahunan.laba_bersih_ditahan) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                    <h3 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">Laporan Arus Kas &amp; Rekonsiliasi Tahunan ({{ tahun }})</h3>
                    <table class="mt-3 w-full border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            <tr class="font-bold"><td class="py-2">Saldo Awal Kas 1 Januari {{ tahun }}</td><td class="py-2 text-right font-mono">{{ formatRp(arusKasTahunan.saldo_awal_kas) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Kas Masuk Pendapatan Unit &amp; Lainnya</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.total_kas_masuk - arusKasTahunan.penerimaan_titipan - arusKasTahunan.penyertaan_modal) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Deposit / Titipan Non-Laba</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.penerimaan_titipan) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Tambahan Penyertaan Modal</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.penyertaan_modal) }}</td></tr>
                            <tr class="bg-emerald-50/70 font-bold text-emerald-900"><td class="py-2">Total Kas Masuk Tahunan</td><td class="py-2 text-right font-mono">{{ formatRp(arusKasTahunan.total_kas_masuk) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Pengeluaran Usaha &amp; Pajak/Admin</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.pengeluaran_operasional + arusKasTahunan.pengeluaran_perlengkapan + arusKasTahunan.pengeluaran_peralatan + arusKasTahunan.pengeluaran_pajak_admin) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Pembelian Aset Tetap (Investasi)</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.pembelian_aset_tetap) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Pembayaran Utang</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.pembayaran_utang) }}</td></tr>
                            <tr><td class="py-1.5 pl-3">Penyetoran PAD Aktual</td><td class="py-1.5 text-right font-mono">{{ formatRp(arusKasTahunan.penyetoran_pad_aktual) }}</td></tr>
                            <tr class="bg-rose-50/70 font-bold text-rose-900"><td class="py-2">Total Kas Keluar Tahunan</td><td class="py-2 text-right font-mono">{{ formatRp(arusKasTahunan.total_kas_keluar) }}</td></tr>
                            <tr class="bg-blue-50/70 font-bold text-blue-900"><td class="py-2.5">Saldo Akhir Kas 31 Desember {{ tahun }}</td><td class="py-2.5 text-right font-mono">{{ formatRp(arusKasTahunan.saldo_akhir_kas) }}</td></tr>
                        </tbody>
                    </table>
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1">
                        <div class="flex justify-between"><span>BKU Setahun Penuh</span><span class="font-mono font-bold">{{ formatRp(reconciliation.bku_tahunan_saldo_akhir) }}</span></div>
                        <div class="flex justify-between"><span>Buku Besar Kas &amp; Bank (1101 + 1102)</span><span class="font-mono font-bold">{{ formatRp(reconciliation.buku_besar_kas_bank_akhir) }}</span></div>
                        <div class="flex justify-between"><span>Status Konsistensi Lintas Laporan</span><span class="font-bold" :class="reconciliation.is_kas_tahunan_konsisten && reconciliation.is_buku_besar_seimbang ? 'text-emerald-700' : 'text-rose-700'">{{ reconciliation.is_kas_tahunan_konsisten && reconciliation.is_buku_besar_seimbang ? 'KONSISTEN' : 'BERSELISIH' }}</span></div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: PERUBAHAN EKUITAS -->
            <section v-if="activeTab === 'ekuitas'" class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                <h3 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">Laporan Perubahan Ekuitas (Tahun Buku {{ tahun }})</h3>
                <table class="mt-4 w-full border-collapse">
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="py-2.5 text-slate-700">1. Modal Disetor Awal Periode (Desa &amp; Pihak Ketiga / Hibah)</td><td class="py-2.5 text-right font-mono font-semibold">{{ formatRp(perubahanEkuitas.modal_disetor_awal) }}</td></tr>
                        <tr><td class="py-2.5 text-slate-700">2. Surplus / Defisit Ditahan Awal Periode</td><td class="py-2.5 text-right font-mono font-semibold">{{ formatRp(perubahanEkuitas.surplus_ditahan_awal) }}</td></tr>
                        <tr class="bg-slate-50 font-bold"><td class="py-2.5">Total Ekuitas Awal Periode (1 Januari {{ tahun }})</td><td class="py-2.5 text-right font-mono">{{ formatRp(perubahanEkuitas.ekuitas_awal_total) }}</td></tr>
                        <tr><td class="py-2.5 text-slate-700">(+) Tambahan Penyertaan Modal Tahun Berjalan</td><td class="py-2.5 text-right font-mono text-emerald-700">{{ formatRp(perubahanEkuitas.tambahan_modal) }}</td></tr>
                        <tr><td class="py-2.5 text-slate-700">(+) Laba / Rugi Bersih Sebelum PAD</td><td class="py-2.5 text-right font-mono">{{ formatRp(perubahanEkuitas.laba_rugi_sebelum_pad) }}</td></tr>
                        <tr><td class="py-2.5 text-slate-700">(-) Alokasi PAD Desa (Disetor Aktual: {{ formatRp(perubahanEkuitas.pad_disetorkan_aktual) }} | Belum Disetor: {{ formatRp(perubahanEkuitas.selisih_pad_belum_disetor) }})</td><td class="py-2.5 text-right font-mono text-rose-700">{{ formatRp(-perubahanEkuitas.alokasi_pad_desa) }}</td></tr>
                        <tr><td class="py-2.5 text-slate-700">(+/-) Perubahan Ekuitas Lainnya (Mutasi Ditahan / Penyesuaian)</td><td class="py-2.5 text-right font-mono">{{ formatRp(perubahanEkuitas.perubahan_ekuitas_lainnya) }}</td></tr>
                        <tr class="bg-slate-900 font-bold text-white">
                            <td class="px-3 py-3">Total Ekuitas Akhir Periode (31 Desember {{ tahun }})</td>
                            <td class="px-3 py-3 text-right font-mono">{{ formatRp(perubahanEkuitas.ekuitas_akhir_total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <!-- TAB 4: NERACA -->
            <section v-if="activeTab === 'neraca'" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                    <h3 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">AKTIVA (Posisi 31 Desember {{ tahun }})</h3>
                    <div class="mt-3 space-y-3">
                        <div v-for="(grp, gKey) in neraca.aktiva_groups" :key="gKey" class="rounded-xl border border-slate-100 p-3">
                            <div class="flex justify-between font-bold text-slate-900">
                                <span>{{ grp.label }}</span>
                                <span class="font-mono">{{ formatRp(grp.total) }}</span>
                            </div>
                            <div v-for="item in grp.items" :key="item.kode_akun" class="mt-1 flex justify-between pl-3 text-[11px] text-slate-600">
                                <span>{{ item.kode_akun }} - {{ item.nama_akun }}</span>
                                <span class="font-mono">{{ formatRp(item.nominal) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-between rounded-xl bg-blue-900 px-4 py-3 font-bold text-white">
                        <span>TOTAL AKTIVA</span>
                        <span class="font-mono">{{ formatRp(neraca.total_aktiva) }}</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                    <h3 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">KEWAJIBAN &amp; EKUITAS / PASIVA</h3>
                    <div class="mt-3 space-y-3">
                        <div class="rounded-xl border border-slate-100 p-3">
                            <div class="flex justify-between font-bold text-slate-900">
                                <span>2. Kewajiban / Hutang</span>
                                <span class="font-mono">{{ formatRp(neraca.total_kewajiban) }}</span>
                            </div>
                            <div v-for="k in neraca.kewajiban_items" :key="k.kode_akun" class="mt-1 flex justify-between pl-3 text-[11px] text-slate-600">
                                <span>{{ k.kode_akun }} - {{ k.nama_akun }}</span>
                                <span class="font-mono">{{ formatRp(k.nominal) }}</span>
                            </div>
                            <div class="mt-1 flex justify-between pl-3 text-[11px] text-slate-600">
                                <span>Kewajiban / Koreksi Alokasi PAD Belum Disetor</span>
                                <span class="font-mono">{{ formatRp(neraca.kewajiban_pad_belum_disetor) }}</span>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-100 p-3">
                            <div class="flex justify-between font-bold text-slate-900">
                                <span>3. Ekuitas / Modal</span>
                                <span class="font-mono">{{ formatRp(neraca.ekuitas.total_ekuitas) }}</span>
                            </div>
                            <div class="mt-1 flex justify-between pl-3 text-[11px] text-slate-600">
                                <span>Modal Disetor Akhir (Desa &amp; Pihak Ketiga)</span>
                                <span class="font-mono">{{ formatRp(neraca.ekuitas.modal_disetor_akhir) }}</span>
                            </div>
                            <div class="mt-1 flex justify-between pl-3 text-[11px] text-slate-600">
                                <span>Surplus / Defisit Ditahan &amp; Penyesuaian Lainnya</span>
                                <span class="font-mono">{{ formatRp(neraca.ekuitas.surplus_ditahan_dan_lainnya) }}</span>
                            </div>
                            <div class="mt-1 flex justify-between pl-3 text-[11px] text-slate-600">
                                <span>Surplus / Defisit Tahun Berjalan Setelah PAD</span>
                                <span class="font-mono">{{ formatRp(neraca.ekuitas.surplus_defisit_tahun_berjalan) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-between rounded-xl px-4 py-3 font-bold text-white" :class="neraca.is_seimbang ? 'bg-slate-900' : 'bg-rose-800'">
                        <span>TOTAL KEWAJIBAN &amp; EKUITAS</span>
                        <span class="font-mono">{{ formatRp(neraca.total_pasiva) }}</span>
                    </div>

                    <div v-if="!neraca.is_seimbang" class="mt-3 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-rose-900">
                        <p class="font-bold">Selisih Neraca Terdeteksi: {{ formatRp(neraca.selisih_neraca) }}</p>
                        <p class="mt-1 text-[11px]">Sistem mempertahankan angka asli tanpa menyisipkan penyeimbang fiktif. Periksa tab Referensi &amp; Audit Saldo Awal untuk melakukan rekonsiliasi pasangan akun.</p>
                    </div>
                </div>
            </section>

            <!-- TAB 5: REFERENSI MIGRASI HISTORIS EXCEL & AUDIT SALDO AWAL -->
            <section v-if="activeTab === 'historis'" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Referensi Data Historis Excel &amp; Audit Saldo Awal ({{ tahun }})</h3>
                        <p class="mt-1 text-slate-600">
                            Sumber referensi: <strong>{{ historicalReference.sumber }}</strong>. Data historis hanya boleh masuk ke Saldo Awal / Rekonsiliasi untuk diverifikasi, bukan sebagai transaksi operasional baru.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="importHistorical"
                        :disabled="importForm.processing"
                        class="cursor-pointer rounded-lg border border-blue-800 bg-blue-800 px-4 py-2 font-semibold text-white hover:bg-blue-900 disabled:opacity-60"
                    >
                        Impor Referensi Excel ke Saldo Awal (Perlu Verifikasi)
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-semibold text-slate-600">Total Debit Saldo Awal {{ tahun }}</p>
                        <p class="mt-1 font-mono text-base font-bold text-slate-900">{{ formatRp(openingAudit.total_debit) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-semibold text-slate-600">Total Kredit Saldo Awal {{ tahun }}</p>
                        <p class="mt-1 font-mono text-base font-bold text-slate-900">{{ formatRp(openingAudit.total_kredit) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-semibold text-slate-600">Selisih Saldo Awal &amp; Status Verifikasi</p>
                        <p class="mt-1 font-mono text-base font-bold" :class="openingAudit.selisih_saldo_awal === 0 ? 'text-emerald-700' : 'text-rose-700'">
                            {{ formatRp(openingAudit.selisih_saldo_awal) }} ({{ openingAudit.unverified_count }} perlu verifikasi)
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                <th class="px-3 py-2.5">Akun</th>
                                <th class="px-3 py-2.5">Komponen Referensi Historis</th>
                                <th class="px-3 py-2.5 text-right">Debit</th>
                                <th class="px-3 py-2.5 text-right">Kredit</th>
                                <th class="px-3 py-2.5">Klasifikasi Awal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(c, i) in historicalReference.komponen" :key="i">
                                <td class="px-3 py-2 font-mono font-semibold">{{ c.kode_akun }}</td>
                                <td class="px-3 py-2 text-slate-800">{{ c.komponen }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ c.debit > 0 ? formatRp(c.debit) : '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ c.kredit > 0 ? formatRp(c.kredit) : '-' }}</td>
                                <td class="px-3 py-2 uppercase text-[10px] font-semibold">{{ c.status }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
