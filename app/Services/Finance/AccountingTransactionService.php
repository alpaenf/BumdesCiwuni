<?php

namespace App\Services\Finance;

use App\Models\Finance\AccCashAccount;
use App\Models\Finance\AccCategory;
use App\Models\Finance\AccOpeningBalance;
use App\Models\Finance\AccPeriod;
use App\Models\Finance\AccTransaction;
use App\Models\Finance\AccTransactionLog;
use App\Support\TransactionNumberGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\DocumentCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AccountingTransactionService
{
    public function __construct(
        private AccountingSetupService $setupService
    ) {}

    /**
     * Ambil daftar transaksi terfilter beserta ringkasan & saldo berjalan kronologis.
     */
    public function getFilteredLedger(Request $request): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $tahun = (int) $request->input('tahun', now()->year);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = AccTransaction::with(['category', 'account', 'cashAccount', 'targetCashAccount', 'creator', 'verifier', 'logs.user'])
            ->where('status', '!=', 'dibatalkan');

        if ($startDate && $endDate) {
            $query->whereBetween('tanggal_transaksi', [$startDate, $endDate]);
        } elseif ($bulan) {
            $query->whereYear('tanggal_transaksi', $tahun)->whereMonth('tanggal_transaksi', $bulan);
        } elseif ($request->filled('tahun')) {
            $query->whereYear('tanggal_transaksi', $tahun);
        }

        if ($request->filled('jenis_transaksi')) {
            $query->where('jenis_transaksi', $request->input('jenis_transaksi'));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }
        if ($request->filled('unit_slug')) {
            $query->where('unit_slug', $request->input('unit_slug'));
        }
        if ($request->filled('metode_pembayaran')) {
            $query->where('metode_pembayaran', $request->input('metode_pembayaran'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $q = trim((string) $request->input('search'));
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_transaksi', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            });
        }

        // Hitung saldo awal kas & bank sesuai periode aktif
        $openingBalance = $this->resolveOpeningCashBalance($tahun, $bulan, $startDate);

        // Urut kronologis untuk menghitung saldo berjalan per baris
        $chronological = (clone $query)
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        $running = $openingBalance;
        $totalMasuk = 0.0;
        $totalKeluar = 0.0;
        $runningById = [];

        foreach ($chronological as $trx) {
            if ($trx->status === 'draft') {
                $runningById[$trx->id] = null;
                continue;
            }

            $isInflow = in_array($trx->jenis_transaksi, ['pendapatan', 'modal', 'titipan'], true);
            $isOutflow = in_array($trx->jenis_transaksi, ['pengeluaran', 'aset', 'utang_piutang'], true);

            if ($isInflow) {
                $running += (float) $trx->nominal;
                $totalMasuk += (float) $trx->nominal;
            } elseif ($isOutflow) {
                $running -= (float) $trx->nominal;
                $totalKeluar += (float) $trx->nominal;
            }
            // transfer_kas bersifat netral pada total kas/bank konsolidasi
            $runningById[$trx->id] = round($running, 2);
        }

        $displayRows = $chronological->reverse()->values()->map(function (AccTransaction $trx) use ($runningById) {
            $arr = $trx->toArray();
            $arr['saldo_berjalan'] = $runningById[$trx->id] ?? null;
            $arr['has_bukti'] = !empty($trx->bukti_path);
            return $arr;
        });

        return [
            'transactions' => $displayRows,
            'summary' => [
                'saldo_awal' => round($openingBalance, 2),
                'total_pemasukan' => round($totalMasuk, 2),
                'total_pengeluaran' => round($totalKeluar, 2),
                'selisih' => round($totalMasuk - $totalKeluar, 2),
                'saldo_akhir' => round($openingBalance + $totalMasuk - $totalKeluar, 2),
                'jumlah_transaksi' => $chronological->where('status', '!=', 'draft')->count(),
            ],
        ];
    }

    /**
     * Hitung saldo awal kas & bank pada awal periode yang diminta,
     * terpisah dari pendapatan periode berjalan.
     */
    public function resolveOpeningCashBalance(int $tahun, ?int $bulan = null, ?string $customStart = null): float
    {
        $cashAccountIds = AccCashAccount::pluck('account_id')->unique()->filter()->all();
        if (empty($cashAccountIds)) {
            return 0.0;
        }

        if ($customStart) {
            $start = Carbon::parse($customStart);
            $tahun = $start->year;
            $bulan = $start->month;
        }

        // Cek apakah ada saldo awal eksplisit pada bulan/tahun tersebut
        $explicitMonth = $bulan
            ? AccOpeningBalance::where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->whereIn('account_id', $cashAccountIds)
                ->selectRaw('COALESCE(SUM(nominal_debit - nominal_kredit), 0) as net')
                ->value('net')
            : null;

        if ($bulan && $explicitMonth !== null && (float) $explicitMonth != 0.0) {
            return (float) $explicitMonth;
        }

        // Fallback: saldo awal tahun (bulan NULL) + mutasi transaksi tahun berjalan sebelum bulan tsb
        $yearOpening = (float) AccOpeningBalance::where('tahun', $tahun)
            ->whereNull('bulan')
            ->whereIn('account_id', $cashAccountIds)
            ->selectRaw('COALESCE(SUM(nominal_debit - nominal_kredit), 0) as net')
            ->value('net');

        if (!$bulan || $bulan <= 1) {
            return $yearOpening;
        }

        $beforeStart = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $yearStart = Carbon::create($tahun, 1, 1)->startOfYear()->toDateString();

        $priorIn = (float) AccTransaction::whereBetween('tanggal_transaksi', [$yearStart, Carbon::parse($beforeStart)->subDay()->toDateString()])
            ->whereIn('status', ['tercatat', 'diverifikasi'])
            ->whereIn('jenis_transaksi', ['pendapatan', 'modal', 'titipan'])
            ->sum('nominal');

        $priorOut = (float) AccTransaction::whereBetween('tanggal_transaksi', [$yearStart, Carbon::parse($beforeStart)->subDay()->toDateString()])
            ->whereIn('status', ['tercatat', 'diverifikasi'])
            ->whereIn('jenis_transaksi', ['pengeluaran', 'aset', 'utang_piutang'])
            ->sum('nominal');

        return $yearOpening + $priorIn - $priorOut;
    }

    /**
     * Buat transaksi baru sekaligus simpan bukti di private storage & log audit.
     */
    public function create(array $data, ?UploadedFile $buktiFile, ?int $userId): AccTransaction
    {
        $this->ensureDatePeriodOpen($data['tanggal_transaksi']);
        $category = AccCategory::findOrFail($data['category_id']);

        return DB::transaction(function () use ($data, $category, $buktiFile, $userId) {
            $dateCode = Carbon::parse($data['tanggal_transaksi'])->format('ymd');
            $nomor = TransactionNumberGenerator::next(AccTransaction::class, "BKU-{$dateCode}-", 3);

            $buktiMeta = $this->storePrivateProof($buktiFile);

            $trx = AccTransaction::create(array_merge([
                'nomor_transaksi' => $nomor,
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis_transaksi' => $category->jenis,
                'category_id' => $category->id,
                'account_id' => $data['account_id'] ?? $category->account_id,
                'cash_account_id' => $data['cash_account_id'],
                'target_cash_account_id' => $data['target_cash_account_id'] ?? null,
                'unit_slug' => $data['unit_slug'] ?? ($category->unit_slug ?: 'pusat'),
                'nominal' => $data['nominal'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status' => $data['status'] ?? 'tercatat',
                'sumber_input' => 'manual',
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
                'verified_by' => ($data['status'] ?? '') === 'diverifikasi' ? $userId : null,
                'verified_at' => ($data['status'] ?? '') === 'diverifikasi' ? now() : null,
            ], $buktiMeta));

            AccTransactionLog::create([
                'transaction_id' => $trx->id,
                'user_id' => $userId,
                'aksi' => 'created',
                'data_lama' => null,
                'data_baru' => $trx->only(['nomor_transaksi', 'tanggal_transaksi', 'jenis_transaksi', 'category_id', 'nominal', 'status', 'keterangan']),
                'catatan' => 'Pencatatan transaksi baru.',
            ]);

            return $trx;
        });
    }

    /**
     * Perbarui transaksi beserta audit trail perubahan.
     */
    public function update(AccTransaction $trx, array $data, ?UploadedFile $buktiFile, ?int $userId, ?string $alasan = null): AccTransaction
    {
        $this->ensureDatePeriodOpen($trx->tanggal_transaksi->toDateString());
        $this->ensureDatePeriodOpen($data['tanggal_transaksi']);

        if ($trx->status === 'diverifikasi' && empty($alasan)) {
            throw ValidationException::withMessages([
                'alasan_koreksi' => 'Transaksi yang sudah diverifikasi wajib menyertakan alasan perubahan/koreksi untuk audit trail.',
            ]);
        }

        $category = AccCategory::findOrFail($data['category_id']);

        return DB::transaction(function () use ($trx, $data, $category, $buktiFile, $userId, $alasan) {
            $oldSnapshot = $trx->only(['tanggal_transaksi', 'jenis_transaksi', 'category_id', 'account_id', 'cash_account_id', 'unit_slug', 'nominal', 'metode_pembayaran', 'status', 'keterangan']);

            $updatePayload = [
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis_transaksi' => $category->jenis,
                'category_id' => $category->id,
                'account_id' => $data['account_id'] ?? $category->account_id,
                'cash_account_id' => $data['cash_account_id'],
                'target_cash_account_id' => $data['target_cash_account_id'] ?? null,
                'unit_slug' => $data['unit_slug'] ?? ($category->unit_slug ?: 'pusat'),
                'nominal' => $data['nominal'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status' => $data['status'] ?? $trx->status,
                'keterangan' => $data['keterangan'] ?? null,
                'updated_by' => $userId,
            ];

            if (($updatePayload['status'] ?? '') === 'diverifikasi' && $trx->status !== 'diverifikasi') {
                $updatePayload['verified_by'] = $userId;
                $updatePayload['verified_at'] = now();
            }

            if ($buktiFile) {
                if ($trx->bukti_path && Storage::disk('local')->exists($trx->bukti_path)) {
                    Storage::disk('local')->delete($trx->bukti_path);
                }
                $updatePayload = array_merge($updatePayload, $this->storePrivateProof($buktiFile));
            }

            $trx->update($updatePayload);

            AccTransactionLog::create([
                'transaction_id' => $trx->id,
                'user_id' => $userId,
                'aksi' => 'updated',
                'data_lama' => $oldSnapshot,
                'data_baru' => $trx->only(array_keys($oldSnapshot)),
                'catatan' => $alasan ?: 'Pembaruan data transaksi.',
            ]);

            return $trx;
        });
    }

    /**
     * Verifikasi atau batalkan transaksi (bukan hapus fisik untuk menjaga jejak laporan).
     */
    public function changeStatus(AccTransaction $trx, string $newStatus, ?int $userId, ?string $alasan = null): AccTransaction
    {
        $this->ensureDatePeriodOpen($trx->tanggal_transaksi->toDateString());

        if ($newStatus === 'dibatalkan' && empty($alasan)) {
            throw ValidationException::withMessages([
                'alasan' => 'Pembatalan transaksi wajib menyertakan keterangan/alasan yang tercatat.',
            ]);
        }

        return DB::transaction(function () use ($trx, $newStatus, $userId, $alasan) {
            $old = $trx->only(['status', 'verified_by']);

            $trx->update([
                'status' => $newStatus,
                'verified_by' => $newStatus === 'diverifikasi' ? $userId : $trx->verified_by,
                'verified_at' => $newStatus === 'diverifikasi' ? now() : $trx->verified_at,
                'updated_by' => $userId,
            ]);

            AccTransactionLog::create([
                'transaction_id' => $trx->id,
                'user_id' => $userId,
                'aksi' => $newStatus === 'diverifikasi' ? 'verified' : ($newStatus === 'dibatalkan' ? 'cancelled' : 'updated'),
                'data_lama' => $old,
                'data_baru' => $trx->only(['status', 'verified_by']),
                'catatan' => $alasan ?: "Status diubah menjadi {$newStatus}.",
            ]);

            return $trx;
        });
    }

    /**
     * Hapus transaksi (hanya diperbolehkan untuk status draft/tercatat, tidak untuk diverifikasi).
     */
    public function softDelete(AccTransaction $trx, ?int $userId, string $alasan): void
    {
        $this->ensureDatePeriodOpen($trx->tanggal_transaksi->toDateString());

        if ($trx->status === 'diverifikasi') {
            throw ValidationException::withMessages([
                'status' => 'Transaksi yang sudah diverifikasi tidak dapat dihapus langsung. Gunakan mekanisme pembatalan/koreksi.',
            ]);
        }

        DB::transaction(function () use ($trx, $userId, $alasan) {
            AccTransactionLog::create([
                'transaction_id' => $trx->id,
                'user_id' => $userId,
                'aksi' => 'deleted',
                'data_lama' => $trx->only(['nomor_transaksi', 'nominal', 'status']),
                'data_baru' => null,
                'catatan' => $alasan,
            ]);

            $trx->update(['updated_by' => $userId]);
            $trx->delete();
        });
    }

    private function ensureDatePeriodOpen(string $dateStr): void
    {
        $d = Carbon::parse($dateStr);
        $closed = AccPeriod::where('tahun', $d->year)
            ->where(function ($q) use ($d) {
                $q->where('bulan', $d->month)->orWhereNull('bulan');
            })
            ->where('status', 'ditutup')
            ->exists();

        if ($closed) {
            throw ValidationException::withMessages([
                'tanggal_transaksi' => 'Periode pembukuan untuk tanggal tersebut sudah ditutup.',
            ]);
        }
    }

    private function storePrivateProof(?UploadedFile $file): array
    {
        if (!$file) {
            return [];
        }

        $stored = app(DocumentCompressionService::class)->storeCompressed($file, 'bumdes-keuangan', 'local');

        return [
            'bukti_path' => $stored['path'],
            'bukti_original_name' => $stored['original_name'],
            'bukti_mime' => $stored['mime_type'],
            'bukti_size' => $stored['file_size'],
        ];
    }
}
