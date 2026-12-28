<?php

namespace App\Services\Finance;

use App\Models\Finance\AccAccount;
use App\Models\Finance\AccInventory;
use App\Models\Finance\AccTransaction;
use Illuminate\Http\Request;
use App\Services\DocumentCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FinanceInventoryService
{
    public function __construct(
        private AccountingSetupService $setupService
    ) {}

    public function getInventoryData(Request $request): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $jenisFilter = $request->input('jenis_inventaris', '');
        $kondisiFilter = $request->input('kondisi', '');
        $tahunFilter = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $search = trim((string) $request->input('search', ''));

        $query = AccInventory::with(['account', 'transaction', 'creator'])
            ->orderByDesc('tanggal_beli')
            ->orderByDesc('id');

        if ($jenisFilter !== '') {
            $query->where('jenis_inventaris', $jenisFilter);
        }
        if ($kondisiFilter !== '') {
            $query->where('kondisi', $kondisiFilter);
        }
        if ($tahunFilter) {
            $query->whereYear('tanggal_beli', $tahunFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_inventaris', 'like', "%{$search}%")
                    ->orWhere('uraian', 'like', "%{$search}%")
                    ->orWhere('pemasok', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $items = $query->get()->map(function (AccInventory $inv) {
            $arr = $inv->toArray();
            $arr['has_bukti'] = !empty($inv->bukti_path);
            return $arr;
        });

        $allActive = AccInventory::where('status_aktif', true)->get();

        $asetTetapAktif = $allActive
            ->where('jenis_inventaris', 'aset_tetap')
            ->where('is_recognized_asset', true)
            ->sum('total_nilai');

        $asetTetapBelumDiakui = $allActive
            ->where('jenis_inventaris', 'aset_tetap')
            ->where('is_recognized_asset', false)
            ->sum('total_nilai');

        $perlengkapanTotal = $allActive
            ->where('jenis_inventaris', 'perlengkapan')
            ->sum('total_nilai');

        $persediaanTotal = $allActive
            ->where('jenis_inventaris', 'persediaan')
            ->sum('total_nilai');

        $rusakBeratCount = AccInventory::where('kondisi', 'Rusak Berat')->count();

        return [
            'items' => $items,
            'filters' => [
                'jenis_inventaris' => $jenisFilter,
                'kondisi' => $kondisiFilter,
                'tahun' => $tahunFilter ?: '',
                'search' => $search,
            ],
            'summary' => [
                'total_item' => $allActive->count(),
                'aset_tetap_nilai' => round((float) $asetTetapAktif, 2),
                'aset_tetap_unrecognized_nilai' => round((float) $asetTetapBelumDiakui, 2),
                'perlengkapan_nilai' => round((float) $perlengkapanTotal, 2),
                'persediaan_nilai' => round((float) $persediaanTotal, 2),
                'rusak_berat_count' => $rusakBeratCount,
            ],
            'accounts' => AccAccount::where('is_active', true)
                ->whereIn('sub_kelompok', ['aktiva_tetap', 'persediaan', 'perlengkapan', 'peralatan'])
                ->orderBy('kode_akun')
                ->get(),
            'referenceTransactions' => AccTransaction::with('category')
                ->whereIn('status', ['tercatat', 'diverifikasi'])
                ->whereIn('jenis_transaksi', ['aset', 'pengeluaran'])
                ->orderByDesc('tanggal_transaksi')
                ->limit(100)
                ->get(['id', 'nomor_transaksi', 'tanggal_transaksi', 'nominal', 'keterangan', 'category_id']),
            'printedAt' => now()->translatedFormat('d M Y H:i') . ' WIB',
        ];
    }

    public function create(array $data, ?UploadedFile $buktiFile, ?int $userId): AccInventory
    {
        $this->setupService->ensureDefaultsInitialized($userId);

        return DB::transaction(function () use ($data, $buktiFile, $userId) {
            $jenis = $data['jenis_inventaris'];
            // Hanya jenis 'aset_tetap' yang dapat diakui sebagai Aktiva Tetap Neraca; perlengkapan/persediaan tidak dianggap aset tetap
            $isRecognizedAsset = $jenis === 'aset_tetap'
                ? (bool) ($data['is_recognized_asset'] ?? true)
                : false;

            $accountId = $data['account_id'] ?? $this->resolveDefaultAccountId($jenis);
            $volume = (float) $data['volume'];
            $hargaSatuan = (float) $data['harga_satuan'];
            $totalNilai = round($volume * $hargaSatuan, 2);

            $prefix = match ($jenis) {
                'perlengkapan' => 'PRL-',
                'persediaan' => 'PSD-',
                default => 'INV-',
            };
            $kode = $this->generateInventoryCode($prefix . date('y', strtotime($data['tanggal_beli'])) . '-');

            $buktiMeta = $this->storePrivateProof($buktiFile);

            return AccInventory::create(array_merge([
                'kode_inventaris' => $kode,
                'tanggal_beli' => $data['tanggal_beli'],
                'pemasok' => $data['pemasok'] ?? null,
                'uraian' => $data['uraian'],
                'kategori_aset' => $data['kategori_aset'] ?: ucfirst(str_replace('_', ' ', $jenis)),
                'jenis_inventaris' => $jenis,
                'sumber_dana' => $data['sumber_dana'] ?? null,
                'unit_slug' => $data['unit_slug'] ?? 'pusat',
                'volume' => $volume,
                'harga_satuan' => $hargaSatuan,
                'total_nilai' => $totalNilai,
                'lokasi' => $data['lokasi'] ?? null,
                'kondisi' => $data['kondisi'] ?? 'Baik',
                'status_aktif' => (bool) ($data['status_aktif'] ?? true),
                'is_recognized_asset' => $isRecognizedAsset,
                'account_id' => $accountId,
                'transaction_id' => $data['transaction_id'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ], $buktiMeta));
        });
    }

    public function update(AccInventory $inventory, array $data, ?UploadedFile $buktiFile, ?int $userId): AccInventory
    {
        return DB::transaction(function () use ($inventory, $data, $buktiFile, $userId) {
            $jenis = $data['jenis_inventaris'];
            $isRecognizedAsset = $jenis === 'aset_tetap'
                ? (bool) ($data['is_recognized_asset'] ?? true)
                : false;

            $volume = (float) $data['volume'];
            $hargaSatuan = (float) $data['harga_satuan'];
            $totalNilai = round($volume * $hargaSatuan, 2);

            $payload = [
                'tanggal_beli' => $data['tanggal_beli'],
                'pemasok' => $data['pemasok'] ?? null,
                'uraian' => $data['uraian'],
                'kategori_aset' => $data['kategori_aset'] ?: ucfirst(str_replace('_', ' ', $jenis)),
                'jenis_inventaris' => $jenis,
                'sumber_dana' => $data['sumber_dana'] ?? null,
                'unit_slug' => $data['unit_slug'] ?? 'pusat',
                'volume' => $volume,
                'harga_satuan' => $hargaSatuan,
                'total_nilai' => $totalNilai,
                'lokasi' => $data['lokasi'] ?? null,
                'kondisi' => $data['kondisi'] ?? 'Baik',
                'status_aktif' => (bool) ($data['status_aktif'] ?? true),
                'is_recognized_asset' => $isRecognizedAsset,
                'account_id' => $data['account_id'] ?? $this->resolveDefaultAccountId($jenis),
                'transaction_id' => $data['transaction_id'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
                'updated_by' => $userId,
            ];

            if ($buktiFile) {
                if ($inventory->bukti_path && Storage::disk('local')->exists($inventory->bukti_path)) {
                    Storage::disk('local')->delete($inventory->bukti_path);
                }
                $payload = array_merge($payload, $this->storePrivateProof($buktiFile));
            }

            $inventory->update($payload);

            return $inventory->fresh(['account', 'transaction']);
        });
    }

    public function delete(AccInventory $inventory, ?int $userId): void
    {
        $inventory->update(['updated_by' => $userId]);
        $inventory->delete();
    }

    private function generateInventoryCode(string $prefix): string
    {
        $maxSeq = AccInventory::withTrashed()
            ->where('kode_inventaris', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('kode_inventaris')
            ->reduce(function (int $carry, string $code) use ($prefix) {
                $suffix = substr($code, strlen($prefix));
                $num = is_numeric($suffix) ? (int) $suffix : 0;
                return max($carry, $num);
            }, 0);

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (AccInventory::withTrashed()->where('kode_inventaris', $candidate)->exists());

        return $candidate;
    }

    private function resolveDefaultAccountId(string $jenis): ?int
    {
        $kode = match ($jenis) {
            'persediaan' => '1301',
            'perlengkapan' => '5209',
            default => '1501',
        };

        return AccAccount::where('kode_akun', $kode)->value('id');
    }

    private function storePrivateProof(?UploadedFile $file): array
    {
        if (!$file) {
            return [];
        }

        $stored = app(DocumentCompressionService::class)->storeCompressed($file, 'finance-inventories/' . now()->format('Y/m'), 'local');

        return [
            'bukti_path' => $stored['path'],
            'bukti_original_name' => $stored['original_name'],
        ];
    }
}
