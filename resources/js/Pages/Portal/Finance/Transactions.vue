<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { compressDocumentFile } from '@/Utils/fileCompressor';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    transactions: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
    unitSyncPreview: { type: Object, default: null },
    filters: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    accounts: { type: Array, default: () => [] },
    cashAccounts: { type: Array, default: () => [] },
    unitOptions: { type: Array, default: () => [] },
});

const showForm = ref(false);
const showUnitSync = ref(false);
const editingTrx = ref(null);
const detailTrx = ref(null);
const cancelTarget = ref(null);
const cancelReason = ref('');

const syncForm = useForm({
    start_date: props.unitSyncPreview?.start_date || new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10),
    end_date: props.unitSyncPreview?.end_date || new Date().toISOString().slice(0, 10),
    unit_slug: '',
});

const submitUnitSync = () => {
    syncForm.post(route('portal.exec.book.unit-sync.run'), {
        preserveScroll: true,
        onSuccess: () => {
            showUnitSync.value = false;
        },
    });
};

const filterState = ref({
    tahun: props.filters.tahun || new Date().getFullYear(),
    bulan: props.filters.bulan || '',
    start_date: props.filters.start_date || '',
    end_date: props.filters.end_date || '',
    jenis_transaksi: props.filters.jenis_transaksi || '',
    category_id: props.filters.category_id || '',
    unit_slug: props.filters.unit_slug || '',
    metode_pembayaran: props.filters.metode_pembayaran || '',
    status: props.filters.status || '',
    search: props.filters.search || '',
});

const defaultCat = props.categories[0] || null;
const defaultCash = props.cashAccounts[0] || null;

const trxForm = useForm({
    tanggal_transaksi: new Date().toISOString().slice(0, 10),
    category_id: defaultCat ? defaultCat.id : '',
    account_id: defaultCat ? defaultCat.account_id : '',
    cash_account_id: defaultCash ? defaultCash.id : '',
    target_cash_account_id: '',
    unit_slug: defaultCat?.unit_slug || 'pusat',
    nominal: '',
    metode_pembayaran: 'tunai',
    status: 'tercatat',
    keterangan: '',
    alasan_koreksi: '',
    bukti_file: null,
});

const isCompressingBukti = ref(false);
const buktiCompressNote = ref('');

const handleBuktiFileChange = async (e) => {
    const selected = e.target.files[0] || null;
    buktiCompressNote.value = '';
    if (!selected) {
        trxForm.bukti_file = null;
        return;
    }
    isCompressingBukti.value = true;
    buktiCompressNote.value = 'Mengompres bukti otomatis...';
    try {
        const res = await compressDocumentFile(selected, {
            onProgress: (p, t) => { buktiCompressNote.value = `Mengompres PDF ${p}/${t}...`; },
        });
        trxForm.bukti_file = res.file;
        buktiCompressNote.value = res.compressed
            ? `Terkompres: ${(res.originalSize / 1048576).toFixed(2)} MB → ${(res.finalSize / 1048576).toFixed(2)} MB (hemat ${res.savedPercent}%)`
            : '';
    } finally {
        isCompressingBukti.value = false;
    }
};

const selectedCategory = computed(() =>
    props.categories.find((c) => Number(c.id) === Number(trxForm.category_id)) || null
);

const onCategoryChange = () => {
    const cat = selectedCategory.value;
    if (!cat) return;
    trxForm.account_id = cat.account_id;
    if (cat.unit_slug) {
        trxForm.unit_slug = cat.unit_slug;
    }
};

const openCreate = () => {
    editingTrx.value = null;
    trxForm.reset();
    trxForm.clearErrors();
    trxForm.tanggal_transaksi = new Date().toISOString().slice(0, 10);
    if (defaultCat) {
        trxForm.category_id = defaultCat.id;
        trxForm.account_id = defaultCat.account_id;
        trxForm.unit_slug = defaultCat.unit_slug || 'pusat';
    }
    if (defaultCash) {
        trxForm.cash_account_id = defaultCash.id;
    }
    trxForm.metode_pembayaran = 'tunai';
    trxForm.status = 'tercatat';
    showForm.value = true;
};

const openEdit = (trx) => {
    editingTrx.value = trx;
    trxForm.clearErrors();
    trxForm.tanggal_transaksi = trx.tanggal_transaksi;
    trxForm.category_id = trx.category_id;
    trxForm.account_id = trx.account_id;
    trxForm.cash_account_id = trx.cash_account_id;
    trxForm.target_cash_account_id = trx.target_cash_account_id || '';
    trxForm.unit_slug = trx.unit_slug;
    trxForm.nominal = trx.nominal;
    trxForm.metode_pembayaran = trx.metode_pembayaran;
    trxForm.status = trx.status;
    trxForm.keterangan = trx.keterangan || '';
    trxForm.alasan_koreksi = '';
    trxForm.bukti_file = null;
    showForm.value = true;
};

const submitTrx = (stayOpen = false) => {
    if (editingTrx.value) {
        trxForm
            .transform((data) => ({ ...data, _method: 'put' }))
            .post(route('portal.exec.book.transactions.update', editingTrx.value.id), {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    showForm.value = false;
                    editingTrx.value = null;
                },
            });
        return;
    }

    trxForm.post(route('portal.exec.book.transactions.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (stayOpen) {
                trxForm.nominal = '';
                trxForm.keterangan = '';
                trxForm.bukti_file = null;
            } else {
                showForm.value = false;
            }
        },
    });
};

const applyFilter = () => {
    const clean = Object.fromEntries(
        Object.entries(filterState.value).filter(([, val]) => val !== '' && val !== null)
    );
    router.get(route('portal.exec.book.transactions'), clean, {
        preserveState: true,
        preserveScroll: true,
    });
};

const resetFilter = () => {
    filterState.value = {
        tahun: new Date().getFullYear(),
        bulan: '',
        start_date: '',
        end_date: '',
        jenis_transaksi: '',
        category_id: '',
        unit_slug: '',
        metode_pembayaran: '',
        status: '',
        search: '',
    };
    applyFilter();
};

const verifyTrx = (trx) => {
    router.put(
        route('portal.exec.book.transactions.status', trx.id),
        { status: 'diverifikasi', alasan: 'Verifikasi pencatatan keuangan.' },
        { preserveScroll: true }
    );
};

const submitCancelOrDelete = (mode) => {
    if (!cancelTarget.value || !cancelReason.value.trim()) return;

    if (mode === 'cancel') {
        router.put(
            route('portal.exec.book.transactions.status', cancelTarget.value.id),
            { status: 'dibatalkan', alasan: cancelReason.value },
            {
                preserveScroll: true,
                onSuccess: () => {
                    cancelTarget.value = null;
                    cancelReason.value = '';
                },
            }
        );
    } else {
        router.delete(route('portal.exec.book.transactions.destroy', cancelTarget.value.id), {
            data: { alasan: cancelReason.value },
            preserveScroll: true,
            onSuccess: () => {
                cancelTarget.value = null;
                cancelReason.value = '';
            },
        });
    }
};

const formatRp = (val) => {
    const num = Number(val || 0);
    const formatted = Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    return num < 0 ? `-Rp${formatted}` : `Rp${formatted}`;
};

const formatDateId = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const monthOptions = [
    { value: '', label: 'Semua Bulan' },
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

const isInflow = (jenis) => ['pendapatan', 'modal', 'titipan'].includes(jenis);
</script>

<template>
    <Head title="Pencatatan Transaksi Keuangan BUMDes" />

    <PortalLayout>
        <template #header>Pencatatan Transaksi Keuangan BUMDes</template>

        <div class="space-y-6">
            <!-- Header & Tombol Aksi -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            Pusat Pembukuan BUMDesa Dammar Wulan
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Pencatatan Transaksi Keuangan (Satu Sumber Data)
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Seluruh transaksi di sini otomatis menjadi sumber tunggal Buku Kas Umum, Buku Besar, Laba Rugi, Arus Kas, dan Neraca.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="showUnitSync = !showUnitSync"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-blue-900 hover:bg-blue-100"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">sync</span>
                            Tarik Data Unit ({{ unitSyncPreview?.belum_tersinkron || 0 }} baru)
                        </button>
                        <Link
                            :href="route('portal.exec.book.settings')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">tune</span>
                            Master Kategori, Saldo Awal &amp; PAD
                        </Link>
                        <button
                            type="button"
                            @click="openCreate"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">add_circle</span>
                            Catat Transaksi Baru
                        </button>
                    </div>
                </div>

                <!-- 5 Ringkasan Saldo -->
                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Saldo Awal Periode</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ formatRp(summary.saldo_awal) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-emerald-50/50 p-4">
                        <p class="text-[11px] font-semibold uppercase text-emerald-800">Total Pemasukan</p>
                        <p class="mt-1 font-mono text-lg font-bold text-emerald-800">{{ formatRp(summary.total_pemasukan) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-rose-50/50 p-4">
                        <p class="text-[11px] font-semibold uppercase text-rose-800">Total Pengeluaran</p>
                        <p class="mt-1 font-mono text-lg font-bold text-rose-800">{{ formatRp(summary.total_pengeluaran) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Selisih Periode</p>
                        <p class="mt-1 font-mono text-lg font-bold" :class="summary.selisih >= 0 ? 'text-emerald-700' : 'text-rose-700'">
                            {{ formatRp(summary.selisih) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4">
                        <p class="text-[11px] font-semibold uppercase text-blue-900">Saldo Akhir Berjalan</p>
                        <p class="mt-1 font-mono text-lg font-bold text-blue-900">{{ formatRp(summary.saldo_akhir) }}</p>
                    </div>
                </div>
            </section>

            <!-- Panel Integrasi Read-Only 4 Unit Usaha -->
            <section v-if="showUnitSync && unitSyncPreview" class="rounded-2xl border border-blue-200 bg-white p-5">
                <div class="flex flex-col gap-2 border-b border-slate-100 pb-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Integrasi Read-Only dari 4 Unit Usaha</h3>
                        <p class="text-xs text-slate-600">
                            Membaca transaksi riil dari Simpan Pinjam, WiFi, Ketahanan Pangan, dan Perdagangan Besar tanpa mengubah data unit sumber dan bebas duplikasi.
                        </p>
                    </div>
                    <button type="button" @click="showUnitSync = false" class="cursor-pointer self-start rounded p-1 text-slate-500 hover:bg-slate-100">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="u in unitSyncPreview.per_unit" :key="u.unit" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs">
                        <p class="font-bold text-slate-900">{{ u.unit }}</p>
                        <p class="mt-1 text-slate-600">
                            Kandidat: <strong>{{ u.total_kandidat }}</strong> | Sudah masuk: <strong>{{ u.sudah_tersinkron }}</strong> | Baru: <strong class="text-blue-800">{{ u.belum_tersinkron }}</strong>
                        </p>
                        <p class="mt-1 font-mono text-[11px] text-emerald-700">+ {{ formatRp(u.nominal_pendapatan) }}</p>
                        <p v-if="u.nominal_pengeluaran > 0" class="font-mono text-[11px] text-rose-700">- {{ formatRp(u.nominal_pengeluaran) }}</p>
                    </div>
                </div>

                <form @submit.prevent="submitUnitSync" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4 text-xs">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Dari Tanggal</label>
                        <input v-model="syncForm.start_date" type="date" required class="rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Sampai Tanggal</label>
                        <input v-model="syncForm.end_date" type="date" required class="rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Filter Unit</label>
                        <select v-model="syncForm.unit_slug" class="rounded-lg border-slate-300 text-xs">
                            <option value="">Semua 4 Unit Usaha</option>
                            <option value="simpan-pinjam">Simpan Pinjam</option>
                            <option value="wifi">WiFi / Internet</option>
                            <option value="ketahanan-pangan">Ketahanan Pangan</option>
                            <option value="perdagangan-besar">Perdagangan Besar</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="syncForm.processing" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 font-semibold text-white hover:bg-blue-900 disabled:opacity-60">
                        Tarik &amp; Sinkronkan ke Pembukuan
                    </button>
                </form>
            </section>

            <!-- Form Pencatatan / Edit Transaksi -->
            <section v-if="showForm" class="rounded-2xl border border-blue-200 bg-white p-5 shadow-xs">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            {{ editingTrx ? 'Edit Transaksi ' + editingTrx.nomor_transaksi : 'Form Pencatatan Transaksi Baru (Nomor Otomatis)' }}
                        </h3>
                        <p v-if="selectedCategory" class="mt-0.5 text-[11px] text-slate-600">
                            Klasifikasi otomatis: <strong>{{ selectedCategory.jenis.toUpperCase() }}</strong> | Akun: <strong>{{ selectedCategory.account?.kode_akun }} - {{ selectedCategory.account?.nama_akun }}</strong> | Perlakuan: <strong>{{ selectedCategory.perlakuan_laporan }}</strong>
                        </p>
                    </div>
                    <button type="button" @click="showForm = false" class="cursor-pointer rounded-lg p-1 text-slate-500 hover:bg-slate-100">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form @submit.prevent="submitTrx(false)" class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Transaksi</label>
                            <input v-model="trxForm.tanggal_transaksi" type="date" required class="w-full rounded-lg border-slate-300 text-xs" />
                            <p v-if="trxForm.errors.tanggal_transaksi" class="mt-1 text-[11px] text-rose-700">{{ trxForm.errors.tanggal_transaksi }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kategori &amp; Jenis Transaksi</label>
                            <select v-model="trxForm.category_id" @change="onCategoryChange" required class="w-full rounded-lg border-slate-300 text-xs">
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    [{{ cat.jenis.toUpperCase() }}] {{ cat.nama_kategori }} ({{ cat.account?.kode_akun }})
                                </option>
                            </select>
                            <p v-if="trxForm.errors.category_id" class="mt-1 text-[11px] text-rose-700">{{ trxForm.errors.category_id }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Sumber / Unit Usaha</label>
                            <select v-model="trxForm.unit_slug" required class="w-full rounded-lg border-slate-300 text-xs">
                                <option v-for="u in unitOptions" :key="u.value" :value="u.value">{{ u.label }}</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nominal (Rp)</label>
                            <input v-model="trxForm.nominal" type="number" step="1" min="1" required placeholder="Contoh: 50000" class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                            <p v-if="trxForm.errors.nominal" class="mt-1 text-[11px] text-rose-700">{{ trxForm.errors.nominal }}</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Metode Pembayaran</label>
                            <select v-model="trxForm.metode_pembayaran" required class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Akun Kas / Bank</label>
                            <select v-model="trxForm.cash_account_id" required class="w-full rounded-lg border-slate-300 text-xs">
                                <option v-for="ca in cashAccounts" :key="ca.id" :value="ca.id">{{ ca.nama_kas_bank }}</option>
                            </select>
                        </div>

                        <div v-if="selectedCategory?.jenis === 'transfer_kas'">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Rekening / Kas Tujuan</label>
                            <select v-model="trxForm.target_cash_account_id" required class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="">-- Pilih Tujuan --</option>
                                <option v-for="ca in cashAccounts" :key="ca.id" :value="ca.id">{{ ca.nama_kas_bank }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Status Pencatatan</label>
                            <select v-model="trxForm.status" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="draft">Draft</option>
                                <option value="tercatat">Tercatat</option>
                                <option value="diverifikasi">Diverifikasi</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan Transaksi</label>
                            <textarea v-model="trxForm.keterangan" rows="2" placeholder="Deskripsi detail transaksi (nota/uraian)" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Upload Bukti Transaksi (Nota / Struk Privat, Max 5MB)</label>
                            <input
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                                :disabled="isCompressingBukti"
                                @change="handleBuktiFileChange"
                                class="w-full text-xs text-slate-700"
                            />
                            <p v-if="buktiCompressNote" class="mt-1 text-[11px] font-medium text-emerald-700">{{ buktiCompressNote }}</p>
                            <p v-if="trxForm.errors.bukti_file" class="mt-1 text-[11px] text-rose-700">{{ trxForm.errors.bukti_file }}</p>
                        </div>
                    </div>

                    <div v-if="editingTrx && editingTrx.status === 'diverifikasi'">
                        <label class="mb-1 block text-xs font-semibold text-rose-800">Alasan Perubahan / Koreksi (Wajib untuk Transaksi Diverifikasi)</label>
                        <input v-model="trxForm.alasan_koreksi" type="text" required placeholder="Jelaskan alasan koreksi untuk audit trail" class="w-full rounded-lg border-rose-300 text-xs" />
                        <p v-if="trxForm.errors.alasan_koreksi" class="mt-1 text-[11px] text-rose-700">{{ trxForm.errors.alasan_koreksi }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                        <button
                            type="submit"
                            :disabled="trxForm.processing"
                            class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900 disabled:opacity-60"
                        >
                            {{ trxForm.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                        <button
                            v-if="!editingTrx"
                            type="button"
                            @click="submitTrx(true)"
                            :disabled="trxForm.processing"
                            class="cursor-pointer rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-xs font-semibold text-blue-800 hover:bg-blue-100"
                        >
                            Simpan dan Tambah Baru
                        </button>
                        <button
                            type="button"
                            @click="showForm = false"
                            class="cursor-pointer rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                    </div>
                </form>
            </section>

            <!-- Panel Integrasi Read-Only 4 Unit Usaha -->
            <section v-if="showUnitSync && unitSyncPreview" class="rounded-2xl border border-blue-200 bg-white p-5">
                <div class="flex flex-col gap-2 border-b border-slate-100 pb-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Integrasi Read-Only dari 4 Unit Usaha</h3>
                        <p class="text-xs text-slate-600">
                            Membaca transaksi riil dari Simpan Pinjam, WiFi, Ketahanan Pangan, dan Perdagangan Besar tanpa mengubah data unit sumber dan bebas duplikasi.
                        </p>
                    </div>
                    <button type="button" @click="showUnitSync = false" class="cursor-pointer self-start rounded p-1 text-slate-500 hover:bg-slate-100">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="u in unitSyncPreview.per_unit" :key="u.unit" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs">
                        <p class="font-bold text-slate-900">{{ u.unit }}</p>
                        <p class="mt-1 text-slate-600">
                            Kandidat: <strong>{{ u.total_kandidat }}</strong> | Sudah masuk: <strong>{{ u.sudah_tersinkron }}</strong> | Baru: <strong class="text-blue-800">{{ u.belum_tersinkron }}</strong>
                        </p>
                        <p class="mt-1 font-mono text-[11px] text-emerald-700">+ {{ formatRp(u.nominal_pendapatan) }}</p>
                        <p v-if="u.nominal_pengeluaran > 0" class="font-mono text-[11px] text-rose-700">- {{ formatRp(u.nominal_pengeluaran) }}</p>
                    </div>
                </div>

                <form @submit.prevent="submitUnitSync" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4 text-xs">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Dari Tanggal</label>
                        <input v-model="syncForm.start_date" type="date" required class="rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Sampai Tanggal</label>
                        <input v-model="syncForm.end_date" type="date" required class="rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Filter Unit</label>
                        <select v-model="syncForm.unit_slug" class="rounded-lg border-slate-300 text-xs">
                            <option value="">Semua 4 Unit Usaha</option>
                            <option value="simpan-pinjam">Simpan Pinjam</option>
                            <option value="wifi">WiFi / Internet</option>
                            <option value="ketahanan-pangan">Ketahanan Pangan</option>
                            <option value="perdagangan-besar">Perdagangan Besar</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="syncForm.processing" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 font-semibold text-white hover:bg-blue-900 disabled:opacity-60">
                        Tarik &amp; Sinkronkan ke Pembukuan
                    </button>
                </form>
            </section>

            <!-- Filter Transaksi -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <form @submit.prevent="applyFilter" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Cari Nomor / Keterangan</label>
                        <input v-model="filterState.search" type="text" placeholder="BKU-... atau kata kunci" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Bulan &amp; Tahun</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select v-model="filterState.bulan" class="rounded-lg border-slate-300 text-xs">
                                <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                            </select>
                            <input v-model="filterState.tahun" type="number" class="rounded-lg border-slate-300 text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Jenis &amp; Unit Usaha</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select v-model="filterState.jenis_transaksi" class="rounded-lg border-slate-300 text-xs">
                                <option value="">Semua Jenis</option>
                                <option value="pendapatan">Pendapatan</option>
                                <option value="pengeluaran">Pengeluaran</option>
                                <option value="titipan">Deposit/Titipan</option>
                                <option value="modal">Modal</option>
                                <option value="aset">Pembelian Aset</option>
                            </select>
                            <select v-model="filterState.unit_slug" class="rounded-lg border-slate-300 text-xs">
                                <option value="">Semua Unit</option>
                                <option v-for="u in unitOptions" :key="u.value" :value="u.value">{{ u.label }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Kategori &amp; Status</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select v-model="filterState.category_id" class="rounded-lg border-slate-300 text-xs">
                                <option value="">Semua Kategori</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.nama_kategori }}</option>
                            </select>
                            <select v-model="filterState.status" class="rounded-lg border-slate-300 text-xs">
                                <option value="">Semua Status</option>
                                <option value="draft">Draft</option>
                                <option value="tercatat">Tercatat</option>
                                <option value="diverifikasi">Diverifikasi</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="cursor-pointer rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Filter
                        </button>
                        <button type="button" @click="resetFilter" class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Reset
                        </button>
                    </div>
                </form>

                <!-- Tabel Transaksi -->
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th class="px-3 py-3">No. Transaksi</th>
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3">Kategori &amp; Unit</th>
                                <th class="px-3 py-3">Keterangan</th>
                                <th class="px-3 py-3 text-right">Pemasukan</th>
                                <th class="px-3 py-3 text-right">Pengeluaran</th>
                                <th class="px-3 py-3 text-right">Saldo Berjalan</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="trx in transactions" :key="trx.id" class="hover:bg-slate-50/70">
                                <td class="px-3 py-3 font-mono font-semibold text-slate-900">
                                    {{ trx.nomor_transaksi }}
                                    <span class="block text-[10px] font-normal text-slate-500">{{ trx.metode_pembayaran }} - {{ trx.cash_account?.nama_kas_bank }}</span>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ formatDateId(trx.tanggal_transaksi) }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-900">{{ trx.category?.nama_kategori }}</p>
                                    <p class="text-[11px] text-slate-500">{{ trx.account?.kode_akun }} | {{ trx.unit_slug }}</p>
                                </td>
                                <td class="px-3 py-3 max-w-xs text-slate-700">
                                    {{ trx.keterangan || '-' }}
                                    <a
                                        v-if="trx.has_bukti"
                                        :href="route('portal.exec.book.transactions.proof', trx.id)"
                                        class="mt-0.5 block text-[11px] font-semibold text-blue-800 hover:underline"
                                    >
                                        Unduh Bukti ({{ trx.bukti_original_name }})
                                    </a>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-emerald-700">
                                    {{ isInflow(trx.jenis_transaksi) ? formatRp(trx.nominal) : '-' }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-rose-700">
                                    {{ !isInflow(trx.jenis_transaksi) && trx.jenis_transaksi !== 'transfer_kas' ? formatRp(trx.nominal) : '-' }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-slate-900">
                                    {{ trx.saldo_berjalan === null ? 'Draft (Tidak Dihitung)' : formatRp(trx.saldo_berjalan) }}
                                </td>
                                <td class="px-3 py-3">
                                    <span
                                        class="rounded border px-2 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="
                                            trx.status === 'diverifikasi'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                                : trx.status === 'tercatat'
                                                  ? 'border-blue-200 bg-blue-50 text-blue-800'
                                                  : 'border-slate-200 bg-slate-100 text-slate-700'
                                        "
                                    >
                                        {{ trx.status }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            v-if="trx.status !== 'diverifikasi'"
                                            type="button"
                                            @click="verifyTrx(trx)"
                                            class="cursor-pointer rounded border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100"
                                        >
                                            Verifikasi
                                        </button>
                                        <button
                                            type="button"
                                            @click="openEdit(trx)"
                                            class="cursor-pointer rounded border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            @click="detailTrx = trx"
                                            class="cursor-pointer rounded border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            Detail
                                        </button>
                                        <button
                                            type="button"
                                            @click="cancelTarget = trx"
                                            class="cursor-pointer rounded border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-800 hover:bg-rose-100"
                                        >
                                            {{ trx.status === 'diverifikasi' ? 'Batalkan' : 'Hapus' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="transactions.length === 0">
                                <td colspan="9" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada transaksi keuangan pada filter ini. Klik <strong>Catat Transaksi Baru</strong> untuk mulai membukukan transaksi.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Panel Integrasi Read-Only 4 Unit Usaha -->
            <section v-if="showUnitSync && unitSyncPreview" class="rounded-2xl border border-blue-200 bg-white p-5">
                <div class="flex flex-col gap-2 border-b border-slate-100 pb-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Integrasi Read-Only dari 4 Unit Usaha</h3>
                        <p class="text-xs text-slate-600">
                            Membaca transaksi riil dari Simpan Pinjam, WiFi, Ketahanan Pangan, dan Perdagangan Besar tanpa mengubah data unit sumber dan bebas duplikasi.
                        </p>
                    </div>
                    <button type="button" @click="showUnitSync = false" class="cursor-pointer self-start rounded p-1 text-slate-500 hover:bg-slate-100">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="u in unitSyncPreview.per_unit" :key="u.unit" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs">
                        <p class="font-bold text-slate-900">{{ u.unit }}</p>
                        <p class="mt-1 text-slate-600">
                            Kandidat: <strong>{{ u.total_kandidat }}</strong> | Sudah masuk: <strong>{{ u.sudah_tersinkron }}</strong> | Baru: <strong class="text-blue-800">{{ u.belum_tersinkron }}</strong>
                        </p>
                        <p class="mt-1 font-mono text-[11px] text-emerald-700">+ {{ formatRp(u.nominal_pendapatan) }}</p>
                        <p v-if="u.nominal_pengeluaran > 0" class="font-mono text-[11px] text-rose-700">- {{ formatRp(u.nominal_pengeluaran) }}</p>
                    </div>
                </div>

                <form @submit.prevent="submitUnitSync" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4 text-xs">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Dari Tanggal</label>
                        <input v-model="syncForm.start_date" type="date" required class="rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Sampai Tanggal</label>
                        <input v-model="syncForm.end_date" type="date" required class="rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Filter Unit</label>
                        <select v-model="syncForm.unit_slug" class="rounded-lg border-slate-300 text-xs">
                            <option value="">Semua 4 Unit Usaha</option>
                            <option value="simpan-pinjam">Simpan Pinjam</option>
                            <option value="wifi">WiFi / Internet</option>
                            <option value="ketahanan-pangan">Ketahanan Pangan</option>
                            <option value="perdagangan-besar">Perdagangan Besar</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="syncForm.processing" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 font-semibold text-white hover:bg-blue-900 disabled:opacity-60">
                        Tarik &amp; Sinkronkan ke Pembukuan
                    </button>
                </form>
            </section>
        </div>

        <!-- Modal Detail Transaksi & Audit Trail -->
        <div v-if="detailTrx" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Detail Transaksi {{ detailTrx.nomor_transaksi }}</h3>
                    <button type="button" @click="detailTrx = null" class="cursor-pointer rounded p-1 text-slate-500 hover:bg-slate-100">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <dl class="mt-4 space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-slate-600">Tanggal</dt><dd class="font-semibold">{{ formatDateId(detailTrx.tanggal_transaksi) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Kategori</dt><dd class="font-semibold">{{ detailTrx.category?.nama_kategori }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Akun</dt><dd class="font-mono">{{ detailTrx.account?.kode_akun }} - {{ detailTrx.account?.nama_akun }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Nominal</dt><dd class="font-mono font-bold text-blue-900">{{ formatRp(detailTrx.nominal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Sumber Input</dt><dd class="uppercase">{{ detailTrx.sumber_input }}</dd></div>
                    <div><dt class="text-slate-600">Keterangan</dt><dd class="mt-0.5 rounded bg-slate-50 p-2 text-slate-800">{{ detailTrx.keterangan || '-' }}</dd></div>
                </dl>
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-700">Riwayat Pencatatan &amp; Perubahan (Audit Trail)</p>
                    <ul class="mt-2 max-h-40 space-y-1.5 overflow-y-auto text-[11px]">
                        <li v-for="log in (detailTrx.logs || [])" :key="log.id" class="rounded border border-slate-200 bg-slate-50 px-2.5 py-1.5">
                            <span class="font-bold uppercase text-blue-800">{{ log.aksi }}</span>
                            <span class="text-slate-700"> - {{ log.catatan || 'Pembaruan data' }}</span>
                            <span class="block text-[10px] text-slate-500">Oleh {{ log.user?.nama || 'Sistem' }} ({{ formatDateId(log.created_at) }})</span>
                        </li>
                        <li v-if="!detailTrx.logs || detailTrx.logs.length === 0" class="text-slate-500">Belum ada riwayat perubahan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus / Pembatalan -->
        <div v-if="cancelTarget" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">
                    {{ cancelTarget.status === 'diverifikasi' ? 'Batalkan Transaksi Diverifikasi' : 'Hapus Transaksi' }}
                </h3>
                <p class="mt-1 text-xs text-slate-600">
                    Nomor Transaksi: <strong class="font-mono">{{ cancelTarget.nomor_transaksi }}</strong> ({{ formatRp(cancelTarget.nominal) }}). Tindakan ini tercatat dalam audit trail.
                </p>
                <div class="mt-3">
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan / Keterangan (Wajib)</label>
                    <textarea v-model="cancelReason" rows="2" required class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="cancelTarget = null" class="cursor-pointer rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700">
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitCancelOrDelete(cancelTarget.status === 'diverifikasi' ? 'cancel' : 'delete')"
                        class="cursor-pointer rounded-lg bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800"
                    >
                        Konfirmasi
                    </button>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
