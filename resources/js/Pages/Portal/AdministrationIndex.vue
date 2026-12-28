<script setup>
import PortalLayout from '@/Layouts/PortalLayout.vue';
import { compressDocumentFile } from '@/Utils/fileCompressor';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    period: { type: Object, required: true },
    periods: { type: Array, default: () => [] },
    stats: { type: Object, required: true },
    aspekLabels: { type: Object, required: true },
    statusOptions: { type: Object, required: true },
});

const activeTab = ref('checklist');
const activeAspek = ref('all');
const showNewPeriodModal = ref(false);
const editingItemId = ref(null);

// Form ubah Identitas BUMDes & Pemeringkatan 2025 (A & H)
const identityForm = useForm({
    nama_bumdes: props.period.nama_bumdes || '',
    desa: props.period.desa || 'Ciwuni',
    kecamatan: props.period.kecamatan || 'Kesugihan Kidul',
    kabupaten: props.period.kabupaten || 'Cilacap',
    tahun_pendirian: props.period.tahun_pendirian || '2019',
    nomor_perdes: props.period.nomor_perdes || '',
    alamat: props.period.alamat || '',
    kontak: props.period.kontak || '',
    ketua_direktur: props.period.ketua_direktur || '',
    sekretaris: props.period.sekretaris || '',
    bendahara: props.period.bendahara || '',
    penasehat: props.period.penasehat || '',
    pengawas: props.period.pengawas || '',
    periode_monitoring: props.period.periode_monitoring || '',
    tanggal_monitoring: props.period.tanggal_monitoring || '',
    petugas_monitoring: props.period.petugas_monitoring || '',
    jabatan_petugas: props.period.jabatan_petugas || '',
    progres_pemutakhiran_profil: props.period.progres_pemutakhiran_profil || 'Dalam Proses',
    persentase_profil: props.period.persentase_profil ?? 0,
    status_pemeringkatan_2025: props.period.status_pemeringkatan_2025 || 'Belum Dinilai',
    catatan_pemeringkatan: props.period.catatan_pemeringkatan || '',
});

// Form nilai 5 aspek (G)
const scoreForm = useForm({
    skor_legalitas: props.period.skor_legalitas ?? '',
    skor_administrasi_umum: props.period.skor_administrasi_umum ?? '',
    skor_keuangan: props.period.skor_keuangan ?? '',
    skor_usaha: props.period.skor_usaha ?? '',
    skor_sdm: props.period.skor_sdm ?? '',
    catatan_penilaian: props.period.catatan_penilaian || '',
});

// Form edit checklist item
const itemForm = useForm({
    keberadaan: false,
    status_kelengkapan: 'Belum Ada',
    tanggal_dokumen: '',
    masa_berlaku: '',
    keterangan: '',
});

// Form upload dokumen privat
const docForm = useForm({
    judul_dokumen: '',
    kategori: 'legalitas',
    admin_item_id: '',
    status_verifikasi: 'Menunggu Verifikasi',
    catatan: '',
    file: null,
});

// Form temuan & rekomendasi (I)
const findingForm = useForm({
    aspek: 'legalitas',
    temuan: '',
    permasalahan: '',
    rekomendasi: '',
    tindak_lanjut: '',
    penanggung_jawab: '',
    target_selesai: '',
    status_penyelesaian: 'Belum Dikerjakan',
});

// Form buat periode monitoring baru
const newPeriodForm = useForm({
    periode_monitoring: '',
    tanggal_monitoring: new Date().toISOString().slice(0, 10),
    petugas_monitoring: '',
    jabatan_petugas: '',
    set_active: true,
});

watch(
    () => props.period,
    (p) => {
        identityForm.nama_bumdes = p.nama_bumdes || '';
        identityForm.desa = p.desa || 'Ciwuni';
        identityForm.kecamatan = p.kecamatan || 'Kesugihan Kidul';
        identityForm.kabupaten = p.kabupaten || 'Cilacap';
        identityForm.tahun_pendirian = p.tahun_pendirian || '2019';
        identityForm.nomor_perdes = p.nomor_perdes || '';
        identityForm.alamat = p.alamat || '';
        identityForm.kontak = p.kontak || '';
        identityForm.ketua_direktur = p.ketua_direktur || '';
        identityForm.sekretaris = p.sekretaris || '';
        identityForm.bendahara = p.bendahara || '';
        identityForm.penasehat = p.penasehat || '';
        identityForm.pengawas = p.pengawas || '';
        identityForm.periode_monitoring = p.periode_monitoring || '';
        identityForm.tanggal_monitoring = p.tanggal_monitoring || '';
        identityForm.petugas_monitoring = p.petugas_monitoring || '';
        identityForm.jabatan_petugas = p.jabatan_petugas || '';
        identityForm.progres_pemutakhiran_profil = p.progres_pemutakhiran_profil || 'Dalam Proses';
        identityForm.persentase_profil = p.persentase_profil ?? 0;
        identityForm.status_pemeringkatan_2025 = p.status_pemeringkatan_2025 || 'Belum Dinilai';
        identityForm.catatan_pemeringkatan = p.catatan_pemeringkatan || '';

        scoreForm.skor_legalitas = p.skor_legalitas ?? '';
        scoreForm.skor_administrasi_umum = p.skor_administrasi_umum ?? '';
        scoreForm.skor_keuangan = p.skor_keuangan ?? '';
        scoreForm.skor_usaha = p.skor_usaha ?? '';
        scoreForm.skor_sdm = p.skor_sdm ?? '';
        scoreForm.catatan_penilaian = p.catatan_penilaian || '';
    },
    { deep: true }
);

const filteredItems = computed(() => {
    const list = props.period.items || [];
    if (activeAspek.value === 'all') return list;
    return list.filter((item) => item.aspek === activeAspek.value);
});

const switchPeriod = (periodId) => {
    router.get(route('portal.exec.admin'), { period_id: periodId }, { preserveScroll: true });
};

const startEditItem = (item) => {
    editingItemId.value = item.id;
    itemForm.keberadaan = Boolean(item.keberadaan);
    itemForm.status_kelengkapan = item.status_kelengkapan || 'Belum Ada';
    itemForm.tanggal_dokumen = item.tanggal_dokumen || '';
    itemForm.masa_berlaku = item.masa_berlaku || '';
    itemForm.keterangan = item.keterangan || '';
};

const saveItem = (itemId) => {
    itemForm.put(route('portal.exec.admin.item.update', itemId), {
        preserveScroll: true,
        onSuccess: () => {
            editingItemId.value = null;
        },
    });
};

const quickMarkComplete = (item, newStatus) => {
    router.put(
        route('portal.exec.admin.item.update', item.id),
        {
            keberadaan: newStatus !== 'Belum Ada',
            status_kelengkapan: newStatus,
            tanggal_dokumen: item.tanggal_dokumen || null,
            masa_berlaku: item.masa_berlaku || null,
            keterangan: item.keterangan || null,
        },
        { preserveScroll: true }
    );
};

const saveIdentity = () => {
    identityForm.put(route('portal.exec.admin.identity.update', props.period.id), {
        preserveScroll: true,
    });
};

const saveScores = () => {
    scoreForm.put(route('portal.exec.admin.scores.update', props.period.id), {
        preserveScroll: true,
    });
};

const fileInputRef = ref(null);
const MAX_UPLOAD_BYTES = 25 * 1024 * 1024; // 25 MB
const CHUNK_THRESHOLD_BYTES = 1.2 * 1024 * 1024; // 1.2 MB (aman di bawah batas default cPanel 2M)
const CHUNK_SIZE_BYTES = 900 * 1024; // 900 KB per potongan
const isCompressingDoc = ref(false);
const compressStatusText = ref('');
const compressInfo = ref(null);
const isChunkUploading = ref(false);
const chunkProgressPercent = ref(0);
const chunkStatusText = ref('');

const getXsrfToken = () => {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const createUploadUuid = () => {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        const v = c === 'x' ? r : (r & 0x3) | 0x8;
        return v.toString(16);
    });
};

const handleFileChange = async (e) => {
    const selected = e.target.files[0] || null;
    docForm.clearErrors('file');
    compressInfo.value = null;
    compressStatusText.value = '';

    if (!selected) {
        docForm.file = null;
        return;
    }

    isCompressingDoc.value = true;
    compressStatusText.value = selected.type === 'application/pdf' || selected.name.toLowerCase().endsWith('.pdf')
        ? 'Memeriksa & mengompres PDF otomatis...'
        : 'Memeriksa & mengompres file otomatis...';

    try {
        const result = await compressDocumentFile(selected, {
            onProgress: (page, total, passLabel) => {
                compressStatusText.value = passLabel
                    ? `Mengompres PDF (${passLabel}) halaman ${page}/${total}...`
                    : `Mengompres PDF halaman ${page}/${total}...`;
            },
        });

        if (result.file && result.file.size > MAX_UPLOAD_BYTES) {
            docForm.file = null;
            docForm.setError('file', `Ukuran file setelah kompresi (${formatBytes(result.file.size)}) masih melebihi batas maksimum 25 MB.`);
            if (fileInputRef.value) fileInputRef.value.value = '';
            return;
        }

        docForm.file = result.file;
        compressInfo.value = result;
    } finally {
        isCompressingDoc.value = false;
        compressStatusText.value = '';
    }
};

const submitDocumentInChunks = async (file) => {
    isChunkUploading.value = true;
    chunkProgressPercent.value = 0;
    docForm.clearErrors('file');

    const uploadId = createUploadUuid();
    const totalChunks = Math.ceil(file.size / CHUNK_SIZE_BYTES);
    const endpoint = route('portal.exec.admin.document.upload-chunk', props.period.id);
    const xsrfToken = getXsrfToken();

    try {
        for (let idx = 0; idx < totalChunks; idx++) {
            const start = idx * CHUNK_SIZE_BYTES;
            const end = Math.min(file.size, start + CHUNK_SIZE_BYTES);
            const blob = file.slice(start, end);

            chunkStatusText.value = `Mengunggah bertahap (${idx + 1}/${totalChunks})...`;

            const fd = new FormData();
            fd.append('upload_id', uploadId);
            fd.append('chunk_index', String(idx));
            fd.append('total_chunks', String(totalChunks));
            fd.append('original_name', file.name);
            fd.append('mime_type', file.type || 'application/octet-stream');
            fd.append('chunk', blob, `${file.name}.part${idx}`);

            if (idx === totalChunks - 1) {
                fd.append('judul_dokumen', docForm.judul_dokumen);
                fd.append('kategori', docForm.kategori);
                if (docForm.admin_item_id) fd.append('admin_item_id', String(docForm.admin_item_id));
                if (docForm.status_verifikasi) fd.append('status_verifikasi', docForm.status_verifikasi);
                if (docForm.catatan) fd.append('catatan', docForm.catatan);
            }

            const resp = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
                },
                body: fd,
            });

            const payload = await resp.json().catch(() => ({}));
            if (!resp.ok) {
                const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                throw new Error(firstErr || payload?.message || 'Gagal mengunggah potongan file.');
            }

            chunkProgressPercent.value = Math.round(((idx + 1) / totalChunks) * 100);
        }

        docForm.reset('judul_dokumen', 'admin_item_id', 'catatan', 'file');
        compressInfo.value = null;
        if (fileInputRef.value) fileInputRef.value.value = '';
        router.reload({ preserveScroll: true });
    } catch (err) {
        docForm.setError('file', err?.message || 'Gagal mengunggah file ke server.');
    } finally {
        isChunkUploading.value = false;
        chunkProgressPercent.value = 0;
        chunkStatusText.value = '';
    }
};

const submitDocument = () => {
    if (isCompressingDoc.value || isChunkUploading.value) return;

    if (docForm.file && docForm.file.size > CHUNK_THRESHOLD_BYTES) {
        submitDocumentInChunks(docForm.file);
        return;
    }

    docForm.post(route('portal.exec.admin.document.upload', props.period.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            docForm.reset('judul_dokumen', 'admin_item_id', 'catatan', 'file');
            compressInfo.value = null;
            if (fileInputRef.value) fileInputRef.value.value = '';
        },
    });
};

const updateDocStatus = (docId, newStatus) => {
    router.put(
        route('portal.exec.admin.document.status', docId),
        { status_verifikasi: newStatus },
        { preserveScroll: true }
    );
};

const removeDoc = (docId) => {
    router.delete(route('portal.exec.admin.document.delete', docId), {
        preserveScroll: true,
    });
};

const submitFinding = () => {
    findingForm.post(route('portal.exec.admin.finding.store', props.period.id), {
        preserveScroll: true,
        onSuccess: () => {
            findingForm.reset('temuan', 'permasalahan', 'rekomendasi', 'tindak_lanjut', 'penanggung_jawab', 'target_selesai');
        },
    });
};

const updateFindingStatus = (finding, newStatus) => {
    router.put(
        route('portal.exec.admin.finding.update', finding.id),
        {
            tindak_lanjut: finding.tindak_lanjut,
            penanggung_jawab: finding.penanggung_jawab,
            target_selesai: finding.target_selesai,
            status_penyelesaian: newStatus,
        },
        { preserveScroll: true }
    );
};

const removeFinding = (findingId) => {
    router.delete(route('portal.exec.admin.finding.delete', findingId), {
        preserveScroll: true,
    });
};

const createPeriod = () => {
    newPeriodForm.post(route('portal.exec.admin.period.store'), {
        onSuccess: () => {
            showNewPeriodModal.value = false;
            newPeriodForm.reset('periode_monitoring', 'petugas_monitoring', 'jabatan_petugas');
        },
    });
};

const formatBytes = (bytes) => {
    if (!bytes) return '0 KB';
    if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(2)} MB`;
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
};

const statusBadgeClass = (status) => {
    if (status === 'Lengkap' || status === 'Disetujui' || status === 'Selesai') {
        return 'border-emerald-200 bg-emerald-50 text-emerald-800';
    }
    if (status === 'Belum Lengkap' || status === 'Perlu Diperbarui' || status === 'Dalam Proses' || status === 'Perlu Revisi') {
        return 'border-amber-200 bg-amber-50 text-amber-800';
    }
    return 'border-rose-200 bg-rose-50 text-rose-800';
};
</script>

<template>
    <Head title="Administrasi &amp; Instrumen Monitoring BUMDes" />

    <PortalLayout>
        <template #header>Administrasi BUMDes (Instrumen A-I)</template>

        <div class="space-y-6">
            <!-- Header & Kontrol Periode Monitoring -->
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('portal.exec.dashboard')"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                                <span class="material-symbols-outlined text-sm" aria-hidden="true">arrow_back</span>
                                Dashboard Eksekutif
                            </Link>
                            <span class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                                Kec. {{ period.kecamatan }}, Kab. {{ period.kabupaten }}
                            </span>
                        </div>
                        <h2 class="mt-2 text-2xl font-bold text-slate-900">
                            {{ period.nama_bumdes }} (Desa {{ period.desa }})
                        </h2>
                        <p class="mt-1 text-xs text-slate-600">
                            Periode aktif: <strong class="text-slate-900">{{ period.periode_monitoring }}</strong> | Tanggal monitoring: <strong class="text-slate-900">{{ period.tanggal_monitoring }}</strong>
                            <span v-if="period.ketua_direktur"> | Direktur: <strong class="text-slate-900">{{ period.ketua_direktur }}</strong></span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div>
                            <label for="select-period" class="sr-only">Pilih Periode Monitoring</label>
                            <select
                                id="select-period"
                                :value="period.id"
                                @change="switchPeriod($event.target.value)"
                                class="rounded-lg border-slate-300 text-xs font-semibold text-slate-800 focus:border-blue-600 focus:ring-blue-600"
                            >
                                <option v-for="p in periods" :key="p.id" :value="p.id">
                                    {{ p.periode_monitoring }} ({{ p.tanggal_monitoring }})
                                </option>
                            </select>
                        </div>

                        <button
                            type="button"
                            @click="showNewPeriodModal = true"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-800 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-900"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">add_circle</span>
                            Periode Baru
                        </button>

                        <a
                            :href="route('portal.exec.admin.pdf', period.id)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-800 transition hover:bg-rose-100"
                        >
                            <span class="material-symbols-outlined text-base" aria-hidden="true">picture_as_pdf</span>
                            Cetak Instrumen PDF
                        </a>
                    </div>
                </div>

                <!-- 4 KPI Ringkasan Administrasi -->
                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Kelengkapan Instrumen (B-F)</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-blue-900">{{ stats.persentase_kelengkapan }}%</p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ stats.lengkap }} dari {{ stats.total_items }} komponen berstatus Lengkap</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Rata-Rata Skor (Skala 1-5)</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-slate-900">
                            {{ stats.rata_skor !== null ? stats.rata_skor : 'Belum Dinilai' }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ stats.kategori_skor || 'Isi nilai aspek G di tab Identitas & Nilai' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Arsip Dokumen Privat</p>
                        <p class="mt-1.5 font-mono text-2xl font-bold text-slate-900">{{ stats.total_dokumen }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ stats.dokumen_disetujui }} dokumen terverifikasi Disetujui</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Profil &amp; Pemeringkatan 2025</p>
                        <p class="mt-1.5 font-mono text-xl font-bold text-slate-900">{{ period.status_pemeringkatan_2025 }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Profil: {{ period.progres_pemutakhiran_profil }} ({{ period.persentase_profil }}%)
                        </p>
                    </div>
                </div>
            </section>

            <!-- Tab Navigasi -->
            <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
                <button
                    type="button"
                    @click="activeTab = 'checklist'"
                    class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'checklist' ? 'bg-blue-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
                >
                    Checklist Instrumen (B-F)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'documents'"
                    class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'documents' ? 'bg-blue-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
                >
                    Upload Dokumen Privat ({{ period.documents?.length || 0 }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'identity'"
                    class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'identity' ? 'bg-blue-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
                >
                    Identitas (A), Profil 2025 (H) &amp; Nilai (G)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'findings'"
                    class="cursor-pointer rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'findings' ? 'bg-blue-800 text-white' : 'bg-white text-slate-700 hover:bg-slate-100'"
                >
                    Temuan &amp; Riwayat Monitoring ({{ period.findings?.length || 0 }})
                </button>
            </div>

            <!-- TAB 1: CHECKLIST INSTRUMEN B-F -->
            <section v-if="activeTab === 'checklist'" class="space-y-4">
                <!-- Progress per Aspek -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <button
                        v-for="aspek in stats.aspect_stats"
                        :key="aspek.aspek"
                        type="button"
                        @click="activeAspek = activeAspek === aspek.aspek ? 'all' : aspek.aspek"
                        class="cursor-pointer rounded-xl border p-3.5 text-left transition"
                        :class="
                            activeAspek === aspek.aspek
                                ? 'border-blue-600 bg-blue-50/70'
                                : 'border-slate-200 bg-white hover:border-slate-300'
                        "
                    >
                        <p class="text-[11px] font-bold text-slate-900">{{ aspek.label }}</p>
                        <div class="mt-2 flex items-baseline justify-between">
                            <span class="font-mono text-lg font-bold text-blue-900">{{ aspek.persentase }}%</span>
                            <span class="text-[11px] text-slate-600">{{ aspek.lengkap }}/{{ aspek.total }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-blue-700" :style="{ width: aspek.persentase + '%' }"></div>
                        </div>
                    </button>
                </div>

                <!-- Filter chip semua aspek -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            @click="activeAspek = 'all'"
                            class="cursor-pointer rounded-md px-3 py-1.5 text-xs font-semibold"
                            :class="activeAspek === 'all' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'"
                        >
                            Semua ({{ period.items?.length || 0 }})
                        </button>
                        <button
                            v-for="(label, key) in aspekLabels"
                            :key="key"
                            type="button"
                            @click="activeAspek = key"
                            class="cursor-pointer rounded-md px-3 py-1.5 text-xs font-semibold"
                            :class="activeAspek === key ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'"
                        >
                            {{ label }}
                        </button>
                    </div>
                </div>

                <!-- Tabel Komponen -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    <th class="px-4 py-3">Kode</th>
                                    <th class="px-4 py-3">Komponen Administrasi</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Tgl / Berlaku</th>
                                    <th class="px-4 py-3">Keterangan</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template v-for="item in filteredItems" :key="item.id">
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 font-mono font-semibold text-slate-700">{{ item.kode_item }}</td>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900">{{ item.nama_komponen }}</p>
                                            <p class="text-[11px] text-slate-500">{{ aspekLabels[item.aspek] }} - {{ item.kelompok }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="inline-flex rounded-md border px-2 py-0.5 text-[11px] font-semibold"
                                                :class="statusBadgeClass(item.status_kelengkapan)"
                                            >
                                                {{ item.status_kelengkapan }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-[11px] text-slate-600">
                                            <span v-if="item.tanggal_dokumen">{{ item.tanggal_dokumen }}</span>
                                            <span v-else>-</span>
                                            <span v-if="item.masa_berlaku" class="block text-[10px] text-slate-500">s.d. {{ item.masa_berlaku }}</span>
                                        </td>
                                        <td class="px-4 py-3 max-w-xs text-slate-600">{{ item.keterangan || '-' }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    v-if="item.status_kelengkapan !== 'Lengkap'"
                                                    type="button"
                                                    @click="quickMarkComplete(item, 'Lengkap')"
                                                    class="cursor-pointer rounded border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100"
                                                >
                                                    Tandai Lengkap
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="editingItemId === item.id ? (editingItemId = null) : startEditItem(item)"
                                                    class="cursor-pointer rounded border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                                >
                                                    {{ editingItemId === item.id ? 'Tutup' : 'Ubah' }}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="editingItemId === item.id" class="bg-blue-50/40">
                                        <td colspan="6" class="px-4 py-4">
                                            <form @submit.prevent="saveItem(item.id)" class="grid grid-cols-1 gap-3 sm:grid-cols-5 sm:items-end">
                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Status Kelengkapan</label>
                                                    <select
                                                        v-model="itemForm.status_kelengkapan"
                                                        @change="itemForm.keberadaan = itemForm.status_kelengkapan !== 'Belum Ada'"
                                                        class="w-full rounded-lg border-slate-300 text-xs"
                                                    >
                                                        <option v-for="opt in statusOptions.kelengkapan" :key="opt" :value="opt">{{ opt }}</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Tanggal Dokumen</label>
                                                    <input v-model="itemForm.tanggal_dokumen" type="date" class="w-full rounded-lg border-slate-300 text-xs" />
                                                </div>
                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Masa Berlaku</label>
                                                    <input v-model="itemForm.masa_berlaku" type="date" class="w-full rounded-lg border-slate-300 text-xs" />
                                                </div>
                                                <div>
                                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Keterangan</label>
                                                    <input v-model="itemForm.keterangan" type="text" placeholder="Nomor dokumen / catatan" class="w-full rounded-lg border-slate-300 text-xs" />
                                                </div>
                                                <div class="flex gap-2">
                                                    <button
                                                        type="submit"
                                                        :disabled="itemForm.processing"
                                                        class="cursor-pointer rounded-lg bg-blue-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-900"
                                                    >
                                                        Simpan
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 2: UPLOAD DOKUMEN PRIVAT -->
            <section v-if="activeTab === 'documents'" class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4">
                    <h3 class="text-sm font-bold text-slate-900">Unggah Dokumen Pendukung (Private Storage)</h3>
                    <p class="mt-1 text-xs text-slate-600">
                        File disimpan di penyimpanan privat terproteksi hak akses (bukan folder publik). Gambar &amp; PDF besar otomatis dikompres sebelum diunggah (maks. 25 MB).
                    </p>

                    <form @submit.prevent="submitDocument" class="mt-4 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Judul Dokumen</label>
                            <input
                                v-model="docForm.judul_dokumen"
                                type="text"
                                required
                                placeholder="Contoh: Perdes Pendirian BUMDesa Dammar Wulan"
                                class="w-full rounded-lg border-slate-300 text-xs"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kategori</label>
                            <select v-model="docForm.kategori" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="legalitas">Legalitas &amp; Kelembagaan</option>
                                <option value="administrasi_umum">Administrasi Umum</option>
                                <option value="keuangan">Administrasi Keuangan</option>
                                <option value="usaha">Administrasi Usaha</option>
                                <option value="sdm">Administrasi SDM</option>
                                <option value="pemeringkatan">Pemutakhiran &amp; Pemeringkatan 2025</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tautkan ke Komponen Checklist (Opsional)</label>
                            <select v-model="docForm.admin_item_id" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="">-- Tidak ditautkan khusus --</option>
                                <option v-for="item in period.items" :key="item.id" :value="item.id">
                                    {{ item.kode_item }} - {{ item.nama_komponen }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">File Dokumen</label>
                            <input
                                ref="fileInputRef"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                                required
                                :disabled="isCompressingDoc"
                                @change="handleFileChange"
                                class="w-full text-xs text-slate-700"
                            />
                            <p v-if="isCompressingDoc" class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium text-blue-700">
                                <span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-blue-700 border-t-transparent"></span>
                                <span>{{ compressStatusText }}</span>
                            </p>
                            <p v-else-if="compressInfo?.compressed" class="mt-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] text-emerald-800">
                                <strong>Terkompres otomatis:</strong> {{ formatBytes(compressInfo.originalSize) }} → <strong>{{ formatBytes(compressInfo.finalSize) }}</strong> (hemat {{ compressInfo.savedPercent }}%)
                            </p>
                            <p v-else-if="docForm.file" class="mt-1 text-[11px] text-slate-500">
                                Terpilih: <strong>{{ docForm.file.name }}</strong> ({{ formatBytes(docForm.file.size) }})
                                <span v-if="compressInfo?.note" class="block text-slate-400">{{ compressInfo.note }}</span>
                            </p>
                            <p v-if="docForm.errors.file" class="mt-1 text-xs text-rose-700">{{ docForm.errors.file }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan</label>
                            <textarea v-model="docForm.catatan" rows="2" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                        <div v-if="isChunkUploading" class="space-y-1">
                            <div class="flex justify-between text-[11px] text-slate-600">
                                <span>{{ chunkStatusText }}</span>
                                <span>{{ chunkProgressPercent }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full bg-blue-700 transition-all" :style="{ width: `${chunkProgressPercent}%` }"></div>
                            </div>
                        </div>
                        <div v-else-if="docForm.progress" class="space-y-1">
                            <div class="flex justify-between text-[11px] text-slate-600">
                                <span>Mengunggah file...</span>
                                <span>{{ docForm.progress.percentage }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full bg-blue-700 transition-all" :style="{ width: `${docForm.progress.percentage}%` }"></div>
                            </div>
                        </div>
                        <button
                            type="submit"
                            :disabled="docForm.processing || isCompressingDoc || isChunkUploading"
                            class="w-full cursor-pointer rounded-lg bg-blue-800 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-900 disabled:opacity-60"
                        >
                            {{ isCompressingDoc ? 'Mengompres file...' : (isChunkUploading ? 'Mengunggah bertahap...' : (docForm.processing ? 'Mengunggah...' : 'Unggah ke Penyimpanan Privat')) }}
                        </button>
                    </form>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-8">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-900">Daftar Dokumen Tersimpan ({{ period.documents?.length || 0 }})</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    <th class="px-4 py-3">Dokumen</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Status Verifikasi</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="doc in period.documents" :key="doc.id" class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ doc.judul_dokumen }}</p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ doc.original_name }} ({{ formatBytes(doc.file_size) }})
                                            <span v-if="doc.item"> | Item {{ doc.item.kode_item }}</span>
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 uppercase text-[11px] text-slate-700">{{ doc.kategori.replace('_', ' ') }}</td>
                                    <td class="px-4 py-3">
                                        <select
                                            :value="doc.status_verifikasi"
                                            @change="updateDocStatus(doc.id, $event.target.value)"
                                            class="rounded border px-2 py-1 text-[11px] font-semibold"
                                            :class="statusBadgeClass(doc.status_verifikasi)"
                                        >
                                            <option v-for="opt in statusOptions.verifikasi" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                :href="route('portal.exec.admin.document.download', doc.id)"
                                                class="rounded border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-800 hover:bg-blue-100"
                                            >
                                                Unduh
                                            </a>
                                            <button
                                                type="button"
                                                @click="removeDoc(doc.id)"
                                                class="cursor-pointer rounded border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-800 hover:bg-rose-100"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!period.documents || period.documents.length === 0">
                                    <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                        Belum ada dokumen administrasi yang diunggah pada periode ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 3: IDENTITAS (A), PROFIL 2025 (H), & NILAI ASPEK (G) -->
            <section v-if="activeTab === 'identity'" class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <form @submit.prevent="saveIdentity" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-7">
                    <h3 class="text-sm font-bold text-slate-900">A. Identitas BUMDes &amp; H. Pemutakhiran Profil 2025</h3>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama BUMDes</label>
                            <input v-model="identityForm.nama_bumdes" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Desa</label>
                            <input v-model="identityForm.desa" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kecamatan</label>
                            <input v-model="identityForm.kecamatan" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Kabupaten</label>
                            <input v-model="identityForm.kabupaten" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tahun Pendirian</label>
                            <input v-model="identityForm.tahun_pendirian" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor Perdes Pendirian</label>
                            <input v-model="identityForm.nomor_perdes" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Ketua / Direktur</label>
                            <input v-model="identityForm.ketua_direktur" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Sekretaris</label>
                            <input v-model="identityForm.sekretaris" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Bendahara</label>
                            <input v-model="identityForm.bendahara" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Penasehat / Pengawas</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input v-model="identityForm.penasehat" type="text" placeholder="Penasehat" class="w-full rounded-lg border-slate-300 text-xs" />
                                <input v-model="identityForm.pengawas" type="text" placeholder="Pengawas" class="w-full rounded-lg border-slate-300 text-xs" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Periode Monitoring</label>
                            <input v-model="identityForm.periode_monitoring" type="text" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Monitoring</label>
                            <input v-model="identityForm.tanggal_monitoring" type="date" required class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Petugas Monitoring</label>
                            <input v-model="identityForm.petugas_monitoring" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Jabatan Petugas</label>
                            <input v-model="identityForm.jabatan_petugas" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-slate-800">
                            H. Progres Pemutakhiran Profil &amp; Pemeringkatan 2025
                        </h4>
                        <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Status Pemutakhiran</label>
                                <select v-model="identityForm.progres_pemutakhiran_profil" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option value="Belum Dimulai">Belum Dimulai</option>
                                    <option value="Dalam Proses">Dalam Proses</option>
                                    <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                                    <option value="Sudah Mutakhir">Sudah Mutakhir</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Persentase Profil (%)</label>
                                <input v-model="identityForm.persentase_profil" type="number" min="0" max="100" class="w-full rounded-lg border-slate-300 text-xs" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Klasifikasi / Pemeringkatan 2025</label>
                                <select v-model="identityForm.status_pemeringkatan_2025" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option value="Belum Dinilai">Belum Dinilai</option>
                                    <option value="Perintis">Perintis</option>
                                    <option value="Pemula">Pemula</option>
                                    <option value="Berkembang">Berkembang</option>
                                    <option value="Maju">Maju</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan Pemutakhiran Profil &amp; Pemeringkatan</label>
                            <textarea v-model="identityForm.catatan_pemeringkatan" rows="2" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="identityForm.processing"
                        class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-900"
                    >
                        Simpan Identitas &amp; Progres Profil
                    </button>
                </form>

                <!-- Form Nilai 5 Aspek (Skala 1-5) -->
                <form @submit.prevent="saveScores" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-5">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">G. Penilaian Kinerja Administrasi (Skala 1-5)</h3>
                        <p class="mt-1 text-[11px] text-slate-600">
                            1 = Tidak ada | 2 = Ada tetapi tidak lengkap | 3 = Cukup lengkap | 4 = Lengkap | 5 = Sangat lengkap dan tertib
                        </p>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">1. Skor Aspek Legalitas &amp; Kelembagaan</label>
                            <input v-model="scoreForm.skor_legalitas" type="number" step="0.1" min="1" max="5" placeholder="1.0 - 5.0" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">2. Skor Administrasi Umum</label>
                            <input v-model="scoreForm.skor_administrasi_umum" type="number" step="0.1" min="1" max="5" placeholder="1.0 - 5.0" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">3. Skor Administrasi Keuangan</label>
                            <input v-model="scoreForm.skor_keuangan" type="number" step="0.1" min="1" max="5" placeholder="1.0 - 5.0" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">4. Skor Administrasi Usaha</label>
                            <input v-model="scoreForm.skor_usaha" type="number" step="0.1" min="1" max="5" placeholder="1.0 - 5.0" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">5. Skor Administrasi SDM</label>
                            <input v-model="scoreForm.skor_sdm" type="number" step="0.1" min="1" max="5" placeholder="1.0 - 5.0" class="w-full rounded-lg border-slate-300 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan Penilaian</label>
                            <textarea v-model="scoreForm.catatan_penilaian" rows="3" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="scoreForm.processing"
                        class="w-full cursor-pointer rounded-lg bg-blue-800 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-900"
                    >
                        Simpan Nilai Kinerja Administrasi
                    </button>
                </form>
            </section>

            <!-- TAB 4: TEMUAN & REKOMENDASI (I) + RIWAYAT MONITORING -->
            <section v-if="activeTab === 'findings'" class="space-y-5">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <form @submit.prevent="submitFinding" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-4">
                        <h3 class="text-sm font-bold text-slate-900">I. Catat Temuan &amp; Rekomendasi Baru</h3>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Aspek Terkait</label>
                            <select v-model="findingForm.aspek" class="w-full rounded-lg border-slate-300 text-xs">
                                <option value="legalitas">Legalitas &amp; Kelembagaan</option>
                                <option value="administrasi_umum">Administrasi Umum</option>
                                <option value="keuangan">Administrasi Keuangan</option>
                                <option value="usaha">Administrasi Usaha</option>
                                <option value="sdm">Administrasi SDM</option>
                                <option value="umum">Tata Kelola Umum</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Temuan Monitoring</label>
                            <textarea v-model="findingForm.temuan" required rows="2" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Permasalahan (Opsional)</label>
                            <textarea v-model="findingForm.permasalahan" rows="2" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Rekomendasi Perbaikan</label>
                            <textarea v-model="findingForm.rekomendasi" required rows="2" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Penanggung Jawab</label>
                                <input v-model="findingForm.penanggung_jawab" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Target Selesai</label>
                                <input v-model="findingForm.target_selesai" type="date" class="w-full rounded-lg border-slate-300 text-xs" />
                            </div>
                        </div>
                        <button
                            type="submit"
                            :disabled="findingForm.processing"
                            class="w-full cursor-pointer rounded-lg bg-blue-800 px-4 py-2.5 text-xs font-semibold text-white hover:bg-blue-900"
                        >
                            Simpan Temuan &amp; Rekomendasi
                        </button>
                    </form>

                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-8">
                        <div class="border-b border-slate-200 px-5 py-4">
                            <h3 class="text-sm font-bold text-slate-900">Daftar Temuan &amp; Tindak Lanjut ({{ period.findings?.length || 0 }})</h3>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <div v-for="f in period.findings" :key="f.id" class="p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-700">
                                            {{ f.aspek.replace('_', ' ') }}
                                        </span>
                                        <h4 class="mt-1.5 text-xs font-bold text-slate-900">{{ f.temuan }}</h4>
                                        <p v-if="f.permasalahan" class="mt-0.5 text-[11px] text-slate-600">Masalah: {{ f.permasalahan }}</p>
                                        <p class="mt-1 text-xs text-blue-900"><strong>Rekomendasi:</strong> {{ f.rekomendasi }}</p>
                                        <p class="mt-1 text-[11px] text-slate-600">
                                            PJ: {{ f.penanggung_jawab || '-' }} | Target: {{ f.target_selesai || '-' }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <select
                                            :value="f.status_penyelesaian"
                                            @change="updateFindingStatus(f, $event.target.value)"
                                            class="rounded border px-2 py-1 text-[11px] font-semibold"
                                            :class="statusBadgeClass(f.status_penyelesaian)"
                                        >
                                            <option v-for="opt in statusOptions.tindak_lanjut" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                        <button
                                            type="button"
                                            @click="removeFinding(f.id)"
                                            class="cursor-pointer rounded border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-semibold text-rose-800 hover:bg-rose-100"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div v-if="!period.findings || period.findings.length === 0" class="p-8 text-center text-xs text-slate-500">
                                Belum ada temuan monitoring yang dicatat pada periode ini.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Riwayat Monitoring Sebelumnya -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-900">Riwayat Periode Monitoring Administrasi</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    <th class="px-4 py-3">Periode Monitoring</th>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Petugas Pemeriksa</th>
                                    <th class="px-4 py-3">Pemeringkatan 2025</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="p in periods" :key="p.id" class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold text-slate-900">
                                        {{ p.periode_monitoring }}
                                        <span v-if="p.id === period.id" class="ml-2 rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-800">Aktif</span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-slate-600">{{ p.tanggal_monitoring }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ p.petugas_monitoring || '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ p.status_pemeringkatan_2025 }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            @click="switchPeriod(p.id)"
                                            class="cursor-pointer rounded border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            Buka Periode
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Buat Periode Monitoring Baru -->
        <div v-if="showNewPeriodModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <h3 class="text-base font-bold text-slate-900">Buat Periode Monitoring Baru</h3>
                <p class="mt-1 text-xs text-slate-600">
                    Seluruh daftar periksa Instrumen B-F akan dibuat otomatis untuk periode baru tanpa menghapus riwayat lama.
                </p>
                <form @submit.prevent="createPeriod" class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Periode Monitoring</label>
                        <input
                            v-model="newPeriodForm.periode_monitoring"
                            type="text"
                            required
                            placeholder="Contoh: Triwulan I 2027 / Semester I 2026"
                            class="w-full rounded-lg border-slate-300 text-xs"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Pemeriksaan</label>
                        <input v-model="newPeriodForm.tanggal_monitoring" type="date" required class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Petugas Monitoring</label>
                        <input v-model="newPeriodForm.petugas_monitoring" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jabatan Petugas</label>
                        <input v-model="newPeriodForm.jabatan_petugas" type="text" class="w-full rounded-lg border-slate-300 text-xs" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showNewPeriodModal = false"
                            class="cursor-pointer rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="newPeriodForm.processing"
                            class="cursor-pointer rounded-lg bg-blue-800 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-900"
                        >
                            Buat Periode
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </PortalLayout>
</template>
