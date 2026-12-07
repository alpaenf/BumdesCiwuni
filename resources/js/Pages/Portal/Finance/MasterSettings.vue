<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    tahun: { type: Number, required: true },
    accounts: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    cashAccounts: { type: Array, default: () => [] },
    openingBalances: { type: Array, default: () => [] },
    padPolicy: { type: Object, default: null },
});

const activeTab = ref('categories');

// Form Kategori Baru
const catForm = useForm({
    kode_kategori: '',
    nama_kategori: '',
    jenis: 'pengeluaran',
    account_id: props.accounts[0]?.id || '',
    unit_slug: 'pusat',
    perlakuan_laporan: 'laba_rugi_usaha',
});

// Form Akun Baru
const accForm = useForm({
    kode_akun: '',
    nama_akun: '',
    kelompok_besar: 'beban',
    sub_kelompok: 'biaya_operasional',
    normal_saldo: 'debit',
    is_kas_bank: false,
    keterangan: '',
});

// Form Saldo Awal / Rekonsiliasi Historis
const openForm = useForm({
    tahun: props.tahun,
    bulan: 1,
    tanggal_saldo: `${props.tahun}-01-01`,
    account_id: props.accounts.find((a) => a.kode_akun === '1101')?.id || props.accounts[0]?.id || '',
    cash_account_id: props.cashAccounts[0]?.id || '',
    komponen: '',
    klasifikasi_rekonsiliasi: 'terverifikasi',
    nominal_debit: 0,
    nominal_kredit: 0,
    sumber_dokumen: '',
    status_verifikasi: 'terverifikasi',
    catatan: '',
});

// Form Kebijakan PAD Desa
const padForm = useForm({
    persentase_pad: props.padPolicy?.persentase_pad ?? 10,
    dasar_perhitungan: props.padPolicy?.dasar_perhitungan ?? 'laba_kotor',
    batas_minimum_nol: Boolean(props.padPolicy?.batas_minimum_nol ?? false),
    berlaku_mulai: props.padPolicy?.berlaku_mulai || `${props.tahun}-01-01`,
    nomor_keputusan: props.padPolicy?.nomor_keputusan || '',
    catatan: props.padPolicy?.catatan || '',
    alasan_perubahan: '',
});

const submitCategory = () => {
    catForm.post(route('portal.exec.book.categories.store'), {
        preserveScroll: true,
        onSuccess: () => catForm.reset('kode_kategori', 'nama_kategori'),
    });
};

const toggleCategoryActive = (cat) => {
    router.put(
        route('portal.exec.book.categories.update', cat.id),
        {
            nama_kategori: cat.nama_kategori,
            jenis: cat.jenis,
            account_id: cat.account_id,
            unit_slug: cat.unit_slug,
            perlakuan_laporan: cat.perlakuan_laporan,
            is_active: !cat.is_active,
        },
        { preserveScroll: true }
    );
};

const submitAccount = () => {
    accForm.post(route('portal.exec.book.accounts.store'), {
        preserveScroll: true,
        onSuccess: () => accForm.reset('kode_akun', 'nama_akun', 'keterangan'),
    });
};

const submitOpeningBalance = () => {
    openForm.post(route('portal.exec.book.opening-balances.store'), {
        preserveScroll: true,
        onSuccess: () => openForm.reset('komponen', 'nominal_debit', 'nominal_kredit', 'sumber_dokumen', 'catatan'),
    });
};

const deleteOpening = (id) => {
    router.delete(route('portal.exec.book.opening-balances.destroy', id), { preserveScroll: true });
};

const submitPadPolicy = () => {
    if (!props.padPolicy) return;
    padForm.put(route('portal.exec.book.pad-policies.update', props.padPolicy.id), {
        preserveScroll: true,
        onSuccess: () => {
            padForm.alasan_perubahan = '';
        },
    });
};

const formatRp = (val) => `Rp${Math.abs(Number(val || 0)).toLocaleString('id-ID', { maximumFractionDigits: 0 })}`;
</script>

<template>
    <Head title="Master Kategori, Akun, Saldo Awal &amp; Kebijakan PAD" />

    <PortalLayout>
        <template #header>Pengaturan Pembukuan &amp; Kebijakan PAD</template>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <Link :href="route('portal.exec.book.transactions')" class="text-xs font-semibold text-blue-800 hover:underline">
                            Kembali ke Pencatatan Transaksi
                        </Link>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Master Kategori, Bagan Akun, Saldo Awal &amp; Kebijakan PAD
                        </h2>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2 border-b border-slate-200 pb-2">
                    <button
                        type="button"
                        @click="activeTab = 'categories'"
                        class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold"
                        :class="activeTab === 'categories' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                    >
                        Master Kategori ({{ categories.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'accounts'"
                        class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold"
                        :class="activeTab === 'accounts' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                    >
                        Bagan Akun Buku Besar ({{ accounts.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'opening'"
                        class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold"
                        :class="activeTab === 'opening' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                    >
                        Saldo Awal &amp; Rekonsiliasi Historis ({{ openingBalances.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'pad'"
                        class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold"
                        :class="activeTab === 'pad' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700'"
                    >
                        Kebijakan PAD Desa ({{ padPolicy?.persentase_pad ?? 10 }}%)
                    </button>
                </div>
            </section>

            <!-- TAB 1: MASTER KATEGORI -->
            <section v-if="activeTab === 'categories'" class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <form @submit.prevent="submitCategory" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4">
                    <h3 class="text-sm font-bold text-slate-900">Tambah Kategori Transaksi</h3>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kode Unik</label>
                        <input v-model="catForm.kode_kategori" type="text" required placeholder="Misal: EXP-LISTRIK" class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Kategori</label>
                        <input v-model="catForm.nama_kategori" type="text" required placeholder="Contoh: Biaya Listrik & Internet" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis</label>
                        <select v-model="catForm.jenis" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="pendapatan">Pendapatan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                            <option value="titipan">Deposit / Titipan</option>
                            <option value="modal">Investasi / Penyertaan Modal</option>
                            <option value="aset">Pembelian Aset Tetap</option>
                            <option value="utang_piutang">Pembayaran Utang</option>
                            <option value="transfer_kas">Perpindahan Antar Kas/Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Akun Buku Besar Terkait</label>
                        <select v-model="catForm.account_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.kode_akun }} - {{ a.nama_akun }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Perlakuan Laporan Keuangan</label>
                        <select v-model="catForm.perlakuan_laporan" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="laba_rugi_usaha">Masuk Laba Rugi Usaha</option>
                            <option value="arus_kas_non_laba">Arus Kas Non-Laba (Deposit / Titipan)</option>
                            <option value="mutasi_ekuitas">Mutasi Ekuitas (Modal / Hibah)</option>
                            <option value="pembelian_aset">Belanja Aset Tetap Neraca</option>
                            <option value="pembayaran_utang">Pembayaran Utang Neraca</option>
                            <option value="transfer_antar_kas">Perpindahan Dana Antar Kas/Bank</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="catForm.processing" class="w-full cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white">
                        Simpan Kategori
                    </button>
                </form>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-8">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                    <th class="px-4 py-3">Kode</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Jenis &amp; Perlakuan</th>
                                    <th class="px-4 py-3">Akun Buku Besar</th>
                                    <th class="px-4 py-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="c in categories" :key="c.id" class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-mono font-semibold">{{ c.kode_kategori }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ c.nama_kategori }}</td>
                                    <td class="px-4 py-3">
                                        <span class="uppercase text-[10px] font-bold text-blue-800">{{ c.jenis }}</span>
                                        <span class="block text-[11px] text-slate-500">{{ c.perlakuan_laporan }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-[11px] text-slate-700">{{ c.account?.kode_akun }} - {{ c.account?.nama_akun }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            @click="toggleCategoryActive(c)"
                                            class="cursor-pointer rounded border px-2 py-0.5 text-[11px] font-semibold"
                                            :class="c.is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600'"
                                        >
                                            {{ c.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 2: BAGAN AKUN (CoA) -->
            <section v-if="activeTab === 'accounts'" class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <form @submit.prevent="submitAccount" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4">
                    <h3 class="text-sm font-bold text-slate-900">Tambah Akun Buku Besar</h3>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kode Akun</label>
                        <input v-model="accForm.kode_akun" type="text" required placeholder="Misal: 5111" class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Akun</label>
                        <input v-model="accForm.nama_akun" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kelompok</label>
                            <select v-model="accForm.kelompok_besar" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="aktiva">Aktiva</option>
                                <option value="kewajiban">Kewajiban</option>
                                <option value="ekuitas">Ekuitas</option>
                                <option value="pendapatan">Pendapatan</option>
                                <option value="beban">Beban</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Normal Saldo</label>
                            <select v-model="accForm.normal_saldo" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="debit">Debit</option>
                                <option value="kredit">Kredit</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Sub-Kelompok</label>
                        <input v-model="accForm.sub_kelompok" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <button type="submit" :disabled="accForm.processing" class="w-full cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white">
                        Tambah Akun
                    </button>
                </form>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-8">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                    <th class="px-4 py-3">Kode</th>
                                    <th class="px-4 py-3">Nama Akun</th>
                                    <th class="px-4 py-3">Kelompok</th>
                                    <th class="px-4 py-3">Normal Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="a in accounts" :key="a.id" class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5 font-mono font-semibold">{{ a.kode_akun }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-slate-900">{{ a.nama_akun }}</td>
                                    <td class="px-4 py-2.5 uppercase text-[11px] text-slate-700">{{ a.kelompok_besar }} ({{ a.sub_kelompok }})</td>
                                    <td class="px-4 py-2.5 uppercase text-[11px]">{{ a.normal_saldo }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 3: SALDO AWAL & REKONSILIASI HISTORIS -->
            <section v-if="activeTab === 'opening'" class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <form @submit.prevent="submitOpeningBalance" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-5">
                    <h3 class="text-sm font-bold text-slate-900">Catat Saldo Awal / Komponen Historis Neraca</h3>
                    <p class="text-[11px] text-slate-600">
                        Saldo awal dan akumulasi historis (mis. Saldo Awal Januari Rp2.463.120 atau rincian Aktiva Lain-lain 2018-2025) dicatat terpisah di sini tanpa masuk pendapatan berjalan.
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tahun</label>
                            <input v-model="openForm.tahun" type="number" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Bulan (Opsional)</label>
                            <input v-model="openForm.bulan" type="number" min="1" max="12" placeholder="1-12" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal</label>
                            <input v-model="openForm.tanggal_saldo" type="date" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Akun</label>
                        <select v-model="openForm.account_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.kode_akun }} - {{ a.nama_akun }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Uraian Komponen</label>
                        <input v-model="openForm.komponen" type="text" required placeholder="Contoh: Saldo Awal Kas Januari 2026 / Modal Desa Th 2018" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Klasifikasi Rekonsiliasi</label>
                            <select v-model="openForm.klasifikasi_rekonsiliasi" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="terverifikasi">Terverifikasi</option>
                                <option value="aset_tetap">Aset Tetap</option>
                                <option value="persediaan">Persediaan</option>
                                <option value="beban_periode_sebelumnya">Beban Periode Sebelumnya</option>
                                <option value="penyesuaian_ekuitas">Penyesuaian Ekuitas / Ditahan</option>
                                <option value="belum_terverifikasi">Belum Terverifikasi</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Status Verifikasi</label>
                            <select v-model="openForm.status_verifikasi" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="terverifikasi">Terverifikasi</option>
                                <option value="perlu_verifikasi">Perlu Verifikasi</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nominal Debit (Rp)</label>
                            <input v-model="openForm.nominal_debit" type="number" min="0" class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nominal Kredit (Rp)</label>
                            <input v-model="openForm.nominal_kredit" type="number" min="0" class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Dasar Dokumen / Referensi</label>
                        <input v-model="openForm.sumber_dokumen" type="text" placeholder="Nomor Perdes / Berita Acara / Sheet Excel" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <button type="submit" :disabled="openForm.processing" class="w-full cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white">
                        Simpan Saldo Awal / Historis
                    </button>
                </form>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-7">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-900">Daftar Saldo Awal &amp; Komponen Historis Tahun {{ tahun }}</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                    <th class="px-4 py-3">Akun &amp; Komponen</th>
                                    <th class="px-4 py-3 text-right">Debit</th>
                                    <th class="px-4 py-3 text-right">Kredit</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="ob in openingBalances" :key="ob.id">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ ob.komponen }}</p>
                                        <p class="text-[11px] text-slate-500">{{ ob.account?.kode_akun }} - {{ ob.account?.nama_akun }} | {{ ob.klasifikasi_rekonsiliasi }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono">{{ formatRp(ob.nominal_debit) }}</td>
                                    <td class="px-4 py-3 text-right font-mono">{{ formatRp(ob.nominal_kredit) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="rounded border px-2 py-0.5 text-[10px] font-semibold" :class="ob.status_verifikasi === 'terverifikasi' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800'">
                                            {{ ob.status_verifikasi === 'terverifikasi' ? 'Terverifikasi' : 'Perlu Verifikasi' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" @click="deleteOpening(ob.id)" class="cursor-pointer text-xs font-semibold text-rose-700 hover:underline">Hapus</button>
                                    </td>
                                </tr>
                                <tr v-if="openingBalances.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada saldo awal atau komponen rekonsiliasi historis untuk tahun {{ tahun }}.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 4: KEBIJAKAN PAD DESA -->
            <section v-if="activeTab === 'pad' && padPolicy" class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <form @submit.prevent="submitPadPolicy" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-6">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Pengaturan Kebijakan PAD Desa</h3>
                        <p class="mt-1 text-xs text-slate-600">
                            Pengaturan default saat ini mengikuti pembukuan Excel: <strong>10% dari Laba Kotor bulanan</strong> (tetap dihitung disertai peringatan verifikasi apabila rugi). Dapat diubah kapan saja sesuai Perdes/AD-ART BUMDes.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Persentase PAD Desa (%)</label>
                            <input v-model="padForm.persentase_pad" type="number" step="0.01" min="0" max="100" required class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Dasar Perhitungan</label>
                            <select v-model="padForm.dasar_perhitungan" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="laba_kotor">Laba Kotor (Default Referensi Excel)</option>
                                <option value="laba_bersih">Laba Bersih</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="pad-floor" v-model="padForm.batas_minimum_nol" type="checkbox" class="rounded border-slate-300 text-blue-700" />
                        <label for="pad-floor" class="text-xs text-slate-700">
                            Terapkan batas minimum Rp0 saat laba negatif (nonaktifkan untuk tetap menampilkan angka historis + peringatan)
                        </label>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Berlaku Mulai</label>
                            <input v-model="padForm.berlaku_mulai" type="date" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor Perdes / Keputusan</label>
                            <input v-model="padForm.nomor_keputusan" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan Perubahan Kebijakan (Wajib)</label>
                        <input v-model="padForm.alasan_perubahan" type="text" required placeholder="Contoh: Penetapan hasil Musdes tahunan" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <button type="submit" :disabled="padForm.processing" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                        Simpan Kebijakan PAD
                    </button>
                </form>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-6">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Perubahan Kebijakan PAD</h3>
                    <div class="mt-3 space-y-2 text-xs">
                        <div v-for="log in (padPolicy.logs || [])" :key="log.id" class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <p class="font-semibold text-slate-900">
                                {{ log.persentase_lama }}% ({{ log.dasar_lama }}) -> {{ log.persentase_baru }}% ({{ log.dasar_baru }})
                            </p>
                            <p class="mt-0.5 text-slate-700">Alasan: {{ log.alasan }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">Oleh {{ log.user?.nama || 'Admin' }}</p>
                        </div>
                        <p v-if="!padPolicy.logs || padPolicy.logs.length === 0" class="py-6 text-center text-slate-500">
                            Belum ada perubahan sejak pengaturan awal 10% dari laba kotor.
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
