<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Executive\BumdesAdminDocument;
use App\Models\Executive\BumdesAdminItem;
use App\Models\Executive\BumdesMonitoringFinding;
use App\Models\Executive\BumdesMonitoringPeriod;
use App\Services\DocumentCompressionService;
use App\Services\Executive\AdministrationInstrumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExecAdministrationController extends Controller
{
    public function __construct(
        private AdministrationInstrumentService $adminService
    ) {}

    public function index(Request $request): Response
    {
        $this->adminService->ensureInitialPeriodExists(Auth::id());

        $periods = BumdesMonitoringPeriod::orderByDesc('is_active')
            ->orderByDesc('tanggal_monitoring')
            ->orderByDesc('id')
            ->get([
                'id',
                'periode_monitoring',
                'tanggal_monitoring',
                'petugas_monitoring',
                'is_active',
                'skor_legalitas',
                'skor_administrasi_umum',
                'skor_keuangan',
                'skor_usaha',
                'skor_sdm',
                'status_pemeringkatan_2025',
            ]);

        $selectedId = $request->integer('period_id');
        $activePeriod = $selectedId
            ? BumdesMonitoringPeriod::with(['items', 'documents.item', 'documents.uploader', 'findings'])
                ->findOrFail($selectedId)
            : BumdesMonitoringPeriod::with(['items', 'documents.item', 'documents.uploader', 'findings'])
                ->orderByDesc('is_active')
                ->orderByDesc('tanggal_monitoring')
                ->orderByDesc('id')
                ->firstOrFail();

        $stats = $this->adminService->computePeriodStats($activePeriod);

        return Inertia::render('Portal/AdministrationIndex', [
            'period' => $activePeriod,
            'periods' => $periods,
            'stats' => $stats,
            'aspekLabels' => AdministrationInstrumentService::ASPEK_LABELS,
            'statusOptions' => [
                'kelengkapan' => AdministrationInstrumentService::STATUS_KELENGKAPAN,
                'verifikasi' => AdministrationInstrumentService::STATUS_VERIFIKASI,
                'tindak_lanjut' => AdministrationInstrumentService::STATUS_TINDAK_LANJUT,
            ],
        ]);
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode_monitoring' => ['required', 'string', 'max:100'],
            'tanggal_monitoring' => ['required', 'date'],
            'petugas_monitoring' => ['nullable', 'string', 'max:150'],
            'jabatan_petugas' => ['nullable', 'string', 'max:150'],
            'set_active' => ['nullable', 'boolean'],
        ]);

        $defaults = $this->adminService->getDefaultIdentityAttributes();
        $latest = BumdesMonitoringPeriod::orderByDesc('id')->first();
        if ($latest) {
            $defaults = [
                'nama_bumdes' => $latest->nama_bumdes,
                'desa' => $latest->desa,
                'kecamatan' => $latest->kecamatan,
                'kabupaten' => $latest->kabupaten,
                'tahun_pendirian' => $latest->tahun_pendirian,
                'nomor_perdes' => $latest->nomor_perdes,
                'alamat' => $latest->alamat,
                'kontak' => $latest->kontak,
                'ketua_direktur' => $latest->ketua_direktur,
                'sekretaris' => $latest->sekretaris,
                'bendahara' => $latest->bendahara,
                'penasehat' => $latest->penasehat,
                'pengawas' => $latest->pengawas,
            ];
        }

        $period = $this->adminService->createPeriodWithChecklist(array_merge($defaults, [
            'periode_monitoring' => $validated['periode_monitoring'],
            'tanggal_monitoring' => $validated['tanggal_monitoring'],
            'petugas_monitoring' => $validated['petugas_monitoring'] ?? null,
            'jabatan_petugas' => $validated['jabatan_petugas'] ?? null,
            'is_active' => $request->boolean('set_active', true),
        ]), Auth::id());

        return redirect()
            ->route('portal.exec.admin', ['period_id' => $period->id])
            ->with('success', 'Periode monitoring administrasi baru berhasil dibuat.');
    }

    public function updateIdentity(Request $request, BumdesMonitoringPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'nama_bumdes' => ['required', 'string', 'max:255'],
            'desa' => ['required', 'string', 'max:120'],
            'kecamatan' => ['required', 'string', 'max:120'],
            'kabupaten' => ['required', 'string', 'max:120'],
            'tahun_pendirian' => ['nullable', 'string', 'max:10'],
            'nomor_perdes' => ['nullable', 'string', 'max:120'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:80'],
            'ketua_direktur' => ['nullable', 'string', 'max:150'],
            'sekretaris' => ['nullable', 'string', 'max:150'],
            'bendahara' => ['nullable', 'string', 'max:150'],
            'penasehat' => ['nullable', 'string', 'max:150'],
            'pengawas' => ['nullable', 'string', 'max:150'],
            'periode_monitoring' => ['required', 'string', 'max:100'],
            'tanggal_monitoring' => ['required', 'date'],
            'petugas_monitoring' => ['nullable', 'string', 'max:150'],
            'jabatan_petugas' => ['nullable', 'string', 'max:150'],
            'progres_pemutakhiran_profil' => ['required', 'string', 'max:60'],
            'persentase_profil' => ['required', 'integer', 'min:0', 'max:100'],
            'status_pemeringkatan_2025' => ['required', 'string', 'max:80'],
            'catatan_pemeringkatan' => ['nullable', 'string'],
        ]);

        $period->update($validated);

        return back()->with('success', 'Identitas BUMDes & progres pemutakhiran profil berhasil diperbarui.');
    }

    public function updateScores(Request $request, BumdesMonitoringPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'skor_legalitas' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'skor_administrasi_umum' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'skor_keuangan' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'skor_usaha' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'skor_sdm' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'catatan_penilaian' => ['nullable', 'string'],
        ]);

        $period->update($validated);

        return back()->with('success', 'Nilai kinerja administrasi 5 aspek berhasil disimpan.');
    }

    public function updateItem(Request $request, BumdesAdminItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'keberadaan' => ['required', 'boolean'],
            'status_kelengkapan' => ['required', Rule::in(AdministrationInstrumentService::STATUS_KELENGKAPAN)],
            'tanggal_dokumen' => ['nullable', 'date'],
            'masa_berlaku' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $validated['updated_by'] = Auth::id();
        $item->update($validated);

        return back()->with('success', "Status komponen {$item->nama_komponen} berhasil diperbarui.");
    }

    public function uploadDocument(Request $request, BumdesMonitoringPeriod $period): RedirectResponse
    {
        $phpMaxUpload = ini_get('upload_max_filesize') ?: '2M';
        $phpMaxPost = ini_get('post_max_size') ?: '8M';

        $validated = $request->validate([
            'judul_dokumen' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(['legalitas', 'administrasi_umum', 'keuangan', 'usaha', 'sdm', 'pemeringkatan', 'lainnya'])],
            'admin_item_id' => ['nullable', 'exists:bumdes_admin_items,id'],
            'status_verifikasi' => ['nullable', Rule::in(AdministrationInstrumentService::STATUS_VERIFIKASI)],
            'catatan' => ['nullable', 'string'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:25600'],
        ], [
            'file.required' => 'Pilih file dokumen terlebih dahulu.',
            'file.uploaded' => "File gagal diunggah. Ukuran file kemungkinan melebihi batas PHP server saat ini (upload_max_filesize={$phpMaxUpload}, post_max_size={$phpMaxPost}). Kompres PDF atau naikkan batas di cPanel MultiPHP INI Editor.",
            'file.max' => 'Ukuran file melebihi batas maksimum 25 MB.',
            'file.mimes' => 'Format file harus PDF, JPG, PNG, WEBP, DOC/DOCX, atau XLS/XLSX.',
        ]);

        $file = $request->file('file');
        // Simpan HANYA ke private disk (storage/app/private/bumdes-administrasi) + kompresi otomatis
        $stored = app(DocumentCompressionService::class)->storeCompressed($file, 'bumdes-administrasi', 'local');

        BumdesAdminDocument::create([
            'monitoring_period_id' => $period->id,
            'admin_item_id' => $validated['admin_item_id'] ?? null,
            'judul_dokumen' => $validated['judul_dokumen'],
            'kategori' => $validated['kategori'],
            'file_path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'status_verifikasi' => $validated['status_verifikasi'] ?? 'Menunggu Verifikasi',
            'catatan' => $validated['catatan'] ?? null,
            'uploaded_by' => Auth::id(),
        ]);

        return back()->with('success', 'Dokumen administrasi berhasil diunggah ke penyimpanan privat.');
    }

    public function uploadDocumentChunk(Request $request, BumdesMonitoringPeriod $period): JsonResponse
    {
        $meta = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:50'],
            'original_name' => ['required', 'string', 'max:255'],
            'mime_type' => ['nullable', 'string', 'max:150'],
            'chunk' => ['required', 'file', 'max:2048'],
        ]);

        $chunkIndex = (int) $meta['chunk_index'];
        $totalChunks = (int) $meta['total_chunks'];
        if ($chunkIndex >= $totalChunks) {
            return response()->json(['message' => 'Indeks potongan file tidak valid.'], 422);
        }

        $ext = strtolower(pathinfo($meta['original_name'], PATHINFO_EXTENSION));
        $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];
        if (!in_array($ext, $allowedExt, true)) {
            return response()->json(['message' => 'Format file harus PDF, JPG, PNG, WEBP, DOC/DOCX, atau XLS/XLSX.'], 422);
        }

        $chunkDir = 'upload-chunks/' . Auth::id() . '/' . $meta['upload_id'];
        Storage::disk('local')->putFileAs($chunkDir, $request->file('chunk'), "chunk_{$chunkIndex}");

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'status' => 'chunk_received',
                'chunk_index' => $chunkIndex,
            ]);
        }

        $validated = $request->validate([
            'judul_dokumen' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(['legalitas', 'administrasi_umum', 'keuangan', 'usaha', 'sdm', 'pemeringkatan', 'lainnya'])],
            'admin_item_id' => ['nullable', 'exists:bumdes_admin_items,id'],
            'status_verifikasi' => ['nullable', Rule::in(AdministrationInstrumentService::STATUS_VERIFIKASI)],
            'catatan' => ['nullable', 'string'],
        ]);

        $disk = Storage::disk('local');
        $tempRelative = $chunkDir . '/assembled.' . $ext;
        $tempFullPath = $disk->path($tempRelative);
        $outHandle = @fopen($tempFullPath, 'wb');
        if (!$outHandle) {
            $disk->deleteDirectory($chunkDir);
            return response()->json(['message' => 'Gagal menggabungkan potongan file di server.'], 500);
        }

        $totalSize = 0;
        $maxBytes = 25 * 1024 * 1024;
        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $chunkRel = $chunkDir . "/chunk_{$i}";
                if (!$disk->exists($chunkRel)) {
                    fclose($outHandle);
                    $disk->deleteDirectory($chunkDir);
                    return response()->json(['message' => 'Potongan file tidak lengkap. Silakan ulangi unggahan.'], 422);
                }

                $chunkPath = $disk->path($chunkRel);
                $totalSize += filesize($chunkPath);
                if ($totalSize > $maxBytes) {
                    fclose($outHandle);
                    $disk->deleteDirectory($chunkDir);
                    return response()->json(['message' => 'Ukuran file melebihi batas maksimum 25 MB.'], 422);
                }

                $inHandle = fopen($chunkPath, 'rb');
                stream_copy_to_stream($inHandle, $outHandle);
                fclose($inHandle);
            }
        } finally {
            if (is_resource($outHandle)) {
                fclose($outHandle);
            }
        }

        $uploadedFile = new UploadedFile(
            $tempFullPath,
            basename($meta['original_name']),
            $meta['mime_type'] ?: 'application/octet-stream',
            UPLOAD_ERR_OK,
            true
        );

        $stored = app(DocumentCompressionService::class)->storeCompressed($uploadedFile, 'bumdes-administrasi', 'local');
        $disk->deleteDirectory($chunkDir);

        BumdesAdminDocument::create([
            'monitoring_period_id' => $period->id,
            'admin_item_id' => $validated['admin_item_id'] ?? null,
            'judul_dokumen' => $validated['judul_dokumen'],
            'kategori' => $validated['kategori'],
            'file_path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'status_verifikasi' => $validated['status_verifikasi'] ?? 'Menunggu Verifikasi',
            'catatan' => $validated['catatan'] ?? null,
            'uploaded_by' => Auth::id(),
        ]);

        session()->flash('success', 'Dokumen administrasi berhasil diunggah ke penyimpanan privat.');

        return response()->json([
            'status' => 'completed',
            'message' => 'Dokumen administrasi berhasil diunggah ke penyimpanan privat.',
        ]);
    }

    public function updateDocumentStatus(Request $request, BumdesAdminDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', Rule::in(AdministrationInstrumentService::STATUS_VERIFIKASI)],
            'catatan' => ['nullable', 'string'],
        ]);

        $document->update($validated);

        return back()->with('success', 'Status verifikasi dokumen berhasil diperbarui.');
    }

    public function downloadDocument(BumdesAdminDocument $document)
    {
        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di penyimpanan privat.');
        }

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function deleteDocument(BumdesAdminDocument $document): RedirectResponse
    {
        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }
        $document->delete();

        return back()->with('success', 'Dokumen berhasil dihapus dari penyimpanan privat.');
    }

    public function storeFinding(Request $request, BumdesMonitoringPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'aspek' => ['required', Rule::in(['legalitas', 'administrasi_umum', 'keuangan', 'usaha', 'sdm', 'umum'])],
            'temuan' => ['required', 'string'],
            'permasalahan' => ['nullable', 'string'],
            'rekomendasi' => ['required', 'string'],
            'tindak_lanjut' => ['nullable', 'string'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'target_selesai' => ['nullable', 'date'],
            'status_penyelesaian' => ['nullable', Rule::in(AdministrationInstrumentService::STATUS_TINDAK_LANJUT)],
        ]);

        BumdesMonitoringFinding::create([
            'monitoring_period_id' => $period->id,
            'aspek' => $validated['aspek'],
            'temuan' => $validated['temuan'],
            'permasalahan' => $validated['permasalahan'] ?? null,
            'rekomendasi' => $validated['rekomendasi'],
            'tindak_lanjut' => $validated['tindak_lanjut'] ?? null,
            'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
            'target_selesai' => $validated['target_selesai'] ?? null,
            'status_penyelesaian' => $validated['status_penyelesaian'] ?? 'Belum Dikerjakan',
            'updated_by' => Auth::id(),
        ]);

        return back()->with('success', 'Catatan temuan dan rekomendasi berhasil ditambahkan.');
    }

    public function updateFinding(Request $request, BumdesMonitoringFinding $finding): RedirectResponse
    {
        $validated = $request->validate([
            'tindak_lanjut' => ['nullable', 'string'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'target_selesai' => ['nullable', 'date'],
            'status_penyelesaian' => ['required', Rule::in(AdministrationInstrumentService::STATUS_TINDAK_LANJUT)],
        ]);

        $validated['updated_by'] = Auth::id();
        $finding->update($validated);

        return back()->with('success', 'Status tindak lanjut temuan berhasil diperbarui.');
    }

    public function deleteFinding(BumdesMonitoringFinding $finding): RedirectResponse
    {
        $finding->delete();

        return back()->with('success', 'Catatan temuan berhasil dihapus.');
    }

    public function exportPdf(BumdesMonitoringPeriod $period)
    {
        $period->load(['items', 'documents', 'findings']);
        $stats = $this->adminService->computePeriodStats($period);

        $pdf = Pdf::loadView('exports.executive.instrumen-administrasi', [
            'period' => $period,
            'stats' => $stats,
            'aspekLabels' => AdministrationInstrumentService::ASPEK_LABELS,
            'printedAt' => now()->translatedFormat('d M Y H:i') . ' WIB',
        ])->setPaper('a4', 'portrait');

        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($period->periode_monitoring));

        return $pdf->download("instrumen-monitoring-bumdes-ciwuni-{$slug}.pdf");
    }
}
