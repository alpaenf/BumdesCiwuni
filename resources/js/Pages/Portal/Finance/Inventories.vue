<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { compressDocumentFile } from '@/Utils/fileCompressor';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
    accounts: { type: Array, default: () => [] },
    referenceTransactions: { type: Array, default: () => [] },
});

const showForm = ref(false);
const editingItem = ref(null);

const filterForm = ref({
    jenis_inventaris: props.filters.jenis_inventaris || '',
    kondisi: props.filters.kondisi || '',
    tahun: props.filters.tahun || '',
    search: props.filters.search || '',
});

const queryParams = computed(() =>
    Object.fromEntries(Object.entries(filterForm.value).filter(([, v]) => v !== '' && v !== null))
);

const applyFilter = () => {
    router.get(route('portal.exec.book.inventories'), queryParams.value, { preserveState: true, preserveScroll: true });
};

const invForm = useForm({
    tanggal_beli: new Date().toISOString().slice(0, 10),
    pemasok: '',
    uraian: '',
    kategori_aset: 'Peralatan',
    jenis_inventaris: 'aset_tetap',
    sumber_dana: 'modal',
    unit_slug: 'pusat',
    volume: 1,
    harga_satuan: '',
    lokasi: '',
    kondisi: 'Baik',
    status_aktif: true,
    is_recognized_asset: true,
    account_id: '',
    transaction_id: '',
    keterangan: '',
    bukti_file: null,
});

const isCompressingBukti = ref(false);
const buktiCompressNote = ref('');

const handleInvBuktiChange = async (e) => {
    const selected = e.target.files[0] || null;
    buktiCompressNote.value = '';
    if (!selected) {
        invForm.bukti_file = null;
        return;
    }
    isCompressingBukti.value = true;
    buktiCompressNote.value = 'Mengompres bukti otomatis...';
    try {
        const res = await compressDocumentFile(selected, {
            onProgress: (p, t) => { buktiCompressNote.value = `Mengompres PDF ${p}/${t}...`; },
        });
        invForm.bukti_file = res.file;
        buktiCompressNote.value = res.compressed
            ? `Terkompres: ${(res.originalSize / 1048576).toFixed(2)} MB → ${(res.finalSize / 1048576).toFixed(2)} MB (hemat ${res.savedPercent}%)`
            : '';
    } finally {
        isCompressingBukti.value = false;
    }
};

const onJenisChange = () => {
    if (invForm.jenis_inventaris !== 'aset_tetap') {
        invForm.is_recognized_asset = false;
    } else {
        invForm.is_recognized_asset = true;
    }
};

const openCreate = () => {
    editingItem.value = null;
    invForm.reset();
    invForm.tanggal_beli = new Date().toISOString().slice(0, 10);
    invForm.jenis_inventaris = 'aset_tetap';
    invForm.is_recognized_asset = true;
    invForm.status_aktif = true;
    invForm.kondisi = 'Baik';
    showForm.value = true;
};

const openEdit = (item) => {
    editingItem.value = item;
    invForm.tanggal_beli = item.tanggal_beli;
    invForm.pemasok = item.pemasok || '';
    invForm.uraian = item.uraian;
    invForm.kategori_aset = item.kategori_aset || '';
    invForm.jenis_inventaris = item.jenis_inventaris || 'aset_tetap';
    invForm.sumber_dana = item.sumber_dana || '';
    invForm.unit_slug = item.unit_slug || 'pusat';
    invForm.volume = item.volume;
    invForm.harga_satuan = item.harga_satuan;
    invForm.lokasi = item.lokasi || '';
    invForm.kondisi = item.kondisi || 'Baik';
    invForm.status_aktif = Boolean(item.status_aktif);
    invForm.is_recognized_asset = Boolean(item.is_recognized_asset);
    invForm.account_id = item.account_id || '';
    invForm.transaction_id = item.transaction_id || '';
    invForm.keterangan = item.keterangan || '';
    invForm.bukti_file = null;
    showForm.value = true;
};

const submitInventory = () => {
    if (editingItem.value) {
        invForm.transform((d) => ({ ...d, _method: 'put' }))
            .post(route('portal.exec.book.inventories.update', editingItem.value.id), {
                forceFormData: true,
                onSuccess: () => {
                    showForm.value = false;
                    editingItem.value = null;
                },
            });
    } else {
        invForm.post(route('portal.exec.book.inventories.store'), {
            forceFormData: true,
            onSuccess: () => {
                showForm.value = false;
                invForm.reset();
            },
        });
    }
};

const deleteItem = (item) => {
    if (!confirm(`Arsipkan item inventaris ${item.kode_inventaris} (${item.uraian})?`)) return;
    router.delete(route('portal.exec.book.inventories.destroy', item.id), { preserveScroll: true });
};

const formatRp = (val) => {
    const num = Number(val || 0);
    return (num < 0 ? '-Rp' : 'Rp') + Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
};

const jenisBadge = (jenis) => {
    if (jenis === 'aset_tetap') return 'border-blue-200 bg-blue-50 text-blue-900';
    if (jenis === 'persediaan') return 'border-emerald-200 bg-emerald-50 text-emerald-800';
    return 'border-amber-200 bg-amber-50 text-amber-900';
};

const jenisTitle = (jenis) => {
    if (jenis === 'aset_tetap') return 'Aset Tetap (Aktiva Neraca)';
    if (jenis === 'persediaan') return 'Barang Persediaan';
    return 'Perlengkapan (Non-Aset)';
};
</script>

<template>
    <Head title="Inventaris & Aset BUMDes" />

    <PortalLayout>
        <template #header>Inventaris, Perlengkapan &amp; Aset Tetap</template>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                            Modul Inventaris &amp; Klasifikasi Aset BUMDesa Dammar Wulan
                        </p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-900">
                            Register Inventaris &amp; Pengadaan Barang
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Memisahkan Aset Tetap (Aktiva Neraca), Perlengkapan Habis Pakai (Beban Usaha), dan Barang Persediaan agar tidak salah klasifikasi.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a :href="route('portal.exec.book.inventories.pdf', queryParams)" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            PDF
                        </a>
                        <a :href="route('portal.exec.book.inventories.excel', queryParams)" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">table_view</span>
                            Excel
                        </a>
                        <button type="button" @click="openCreate" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">add_circle</span>
                            Catat Inventaris
                        </button>
                    </div>
                </div>

                <!-- 4 Ringkasan Klasifikasi -->
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4">
                        <p class="text-[11px] font-semibold uppercase text-blue-900">Aset Tetap Diakui (Neraca)</p>
                        <p class="mt-1 font-mono text-lg font-bold text-blue-900">{{ formatRp(summary.aset_tetap_nilai) }}</p>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                        <p class="text-[11px] font-semibold uppercase text-amber-900">Perlengkapan (Non-Aset Tetap)</p>
                        <p class="mt-1 font-mono text-lg font-bold text-amber-900">{{ formatRp(summary.perlengkapan_nilai) }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                        <p class="text-[11px] font-semibold uppercase text-emerald-900">Barang Persediaan</p>
                        <p class="mt-1 font-mono text-lg font-bold text-emerald-900">{{ formatRp(summary.persediaan_nilai) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase text-slate-600">Total Item Aktif / Rusak Berat</p>
                        <p class="mt-1 font-mono text-lg font-bold text-slate-900">{{ summary.total_item }} item ({{ summary.rusak_berat_count }} rusak)</p>
                    </div>
                </div>

                <!-- Filter Bar -->
                <form @submit.prevent="applyFilter" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Klasifikasi</label>
                        <select v-model="filterForm.jenis_inventaris" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Semua Klasifikasi</option>
                            <option value="aset_tetap">Aset Tetap (Aktiva)</option>
                            <option value="perlengkapan">Perlengkapan (Non-Aset)</option>
                            <option value="persediaan">Barang Persediaan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Kondisi</label>
                        <select v-model="filterForm.kondisi" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Semua Kondisi</option>
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Tahun Beli</label>
                        <input v-model="filterForm.tahun" type="number" placeholder="Misal: 2026" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Pencarian</label>
                        <input v-model="filterForm.search" type="text" placeholder="Nama / kode / toko..." class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full cursor-pointer rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-900">
                            Filter Inventaris
                        </button>
                    </div>
                </form>
            </section>

            <!-- Form Tambah / Edit -->
            <section v-if="showForm" class="rounded-2xl border border-blue-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">
                        {{ editingItem ? 'Edit Inventaris ' + editingItem.kode_inventaris : 'Tambah Item Inventaris Baru' }}
                    </h3>
                    <button type="button" @click="showForm = false" class="cursor-pointer rounded p-1 text-slate-500 hover:bg-slate-100">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form @submit.prevent="submitInventory" class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Klasifikasi Barang</label>
                        <select v-model="invForm.jenis_inventaris" @change="onJenisChange" required class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="aset_tetap">Aset Tetap (Aktiva Neraca)</option>
                            <option value="perlengkapan">Perlengkapan (Non-Aset / Beban)</option>
                            <option value="persediaan">Barang Persediaan (1301)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Tanggal Beli</label>
                        <input v-model="invForm.tanggal_beli" type="date" required class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Toko / Pemasok</label>
                        <input v-model="invForm.pemasok" type="text" placeholder="Contoh: SHOPEY" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Uraian Barang</label>
                        <input v-model="invForm.uraian" type="text" required placeholder="Contoh: AXELPOS PRINTER" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Volume</label>
                        <input v-model="invForm.volume" type="number" step="0.01" min="0.01" required class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Harga Satuan (Rp)</label>
                        <input v-model="invForm.harga_satuan" type="number" step="1" min="0" required class="w-full rounded-lg border-slate-300 font-mono text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Kondisi</label>
                        <select v-model="invForm.kondisi" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Lokasi / Unit</label>
                        <input v-model="invForm.lokasi" type="text" placeholder="Kantor BUMDes / Kandang" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Akun Buku Besar Terkait</label>
                        <select v-model="invForm.account_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Otomatis sesuai klasifikasi</option>
                            <option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.kode_akun }} - {{ a.nama_akun }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Tautan Transaksi Pembelian</label>
                        <select v-model="invForm.transaction_id" class="w-full rounded-lg border-slate-300 text-xs">
                            <option value="">Tidak ditautkan / Saldo lama</option>
                            <option v-for="t in referenceTransactions" :key="t.id" :value="t.id">{{ t.nomor_transaksi }} ({{ formatRp(t.nominal) }})</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Bukti Nota (PDF/JPG/PNG — auto-kompres)</label>
                        <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" :disabled="isCompressingBukti" @change="handleInvBuktiChange" class="w-full text-xs" />
                        <p v-if="buktiCompressNote" class="mt-1 text-[11px] font-medium text-emerald-700">{{ buktiCompressNote }}</p>
                    </div>
                    <div class="flex flex-col justify-end gap-2">
                        <label v-if="invForm.jenis_inventaris === 'aset_tetap'" class="flex items-center gap-1.5 text-xs text-slate-700">
                            <input v-model="invForm.is_recognized_asset" type="checkbox" class="rounded border-slate-300 text-blue-700" />
                            Akui sbg Aktiva Tetap Neraca
                        </label>
                        <button type="submit" :disabled="invForm.processing" class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 font-semibold text-white hover:bg-blue-900">
                            {{ editingItem ? 'Simpan Perubahan' : 'Simpan Inventaris' }}
                        </button>
                    </div>
                </form>
            </section>

            <!-- Tabel Daftar Inventaris -->
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-600">
                                <th class="px-3 py-3">Kode &amp; Tanggal</th>
                                <th class="px-3 py-3">Uraian &amp; Toko</th>
                                <th class="px-3 py-3">Klasifikasi</th>
                                <th class="px-3 py-3 text-right">Volume</th>
                                <th class="px-3 py-3 text-right">Harga</th>
                                <th class="px-3 py-3 text-right">Jumlah</th>
                                <th class="px-3 py-3">Kondisi</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-3 py-3 font-mono">
                                    <p class="font-semibold text-slate-900">{{ item.kode_inventaris }}</p>
                                    <p class="text-[11px] text-slate-500">{{ item.tanggal_beli }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-900">{{ item.uraian }}</p>
                                    <p class="text-[11px] text-slate-500">{{ item.pemasok || '-' }} | {{ item.lokasi || '-' }}</p>
                                    <a v-if="item.has_bukti" :href="route('portal.exec.book.inventories.proof', item.id)" class="text-[11px] font-semibold text-blue-800 hover:underline">
                                        Unduh Nota
                                    </a>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded border px-2 py-0.5 text-[10px] font-semibold" :class="jenisBadge(item.jenis_inventaris)">
                                        {{ jenisTitle(item.jenis_inventaris) }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono">{{ item.volume }}</td>
                                <td class="px-3 py-3 text-right font-mono">{{ formatRp(item.harga_satuan) }}</td>
                                <td class="px-3 py-3 text-right font-mono font-bold text-slate-900">{{ formatRp(item.total_nilai) }}</td>
                                <td class="px-3 py-3">{{ item.kondisi }}</td>
                                <td class="px-3 py-3 text-right">
                                    <div class="inline-flex gap-1">
                                        <button type="button" @click="openEdit(item)" class="cursor-pointer rounded border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                            Edit
                                        </button>
                                        <button type="button" @click="deleteItem(item)" class="cursor-pointer rounded border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-800 hover:bg-rose-100">
                                            Arsip
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="items.length === 0">
                                <td colspan="8" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada data inventaris yang tercatat pada filter ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PortalLayout>
</template>
