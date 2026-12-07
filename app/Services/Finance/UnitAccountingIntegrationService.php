<?php

namespace App\Services\Finance;

use App\Models\Finance\AccCashAccount;
use App\Models\Finance\AccCategory;
use App\Models\Finance\AccTransaction;
use App\Models\Finance\AccTransactionLog;
use App\Support\TransactionNumberGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UnitAccountingIntegrationService
{
    public function __construct(
        private AccountingSetupService $setupService
    ) {}

    /**
     * Kumpulkan kandidat transaksi akuntansi dari 4 unit usaha secara MURNI READ-ONLY.
     * Memisahkan pendapatan usaha murni (bunga, admin, komisi/jasa, penjualan riil) dan
     * beban operasional riil (kp_expenses, pb_biaya_operasional), serta memetakan referensi
     * unik (referensi_unit_tabel, referensi_unit_id) agar bebas duplikasi.
     */
    public function collectCandidates(string $startDate, string $endDate, ?string $unitFilter = null): array
    {
        $this->setupService->ensureDefaultsInitialized();

        $categories = AccCategory::pluck('id', 'kode_kategori');
        $catAccounts = AccCategory::pluck('account_id', 'kode_kategori');
        $kasTunaiId = AccCashAccount::where('kode', 'KAS-UTAMA')->value('id');
        $bankUtamaId = AccCashAccount::where('kode', 'BANK-UTAMA')->value('id') ?: $kasTunaiId;

        $candidates = [];

        // 1. SIMPAN PINJAM: bunga angsuran + biaya admin tabungan (BUKAN pokok pinjaman atau setor/tarik tabungan nasabah)
        if ((!$unitFilter || $unitFilter === 'simpan-pinjam') && Schema::hasTable('angsuran') && Schema::hasTable('pinjaman')) {
            $angsuranRows = DB::table('angsuran')
                ->join('pinjaman', 'angsuran.pinjaman_id', '=', 'pinjaman.id')
                ->whereBetween('angsuran.tanggal', [$startDate, $endDate])
                ->orderBy('angsuran.tanggal')
                ->orderBy('angsuran.id')
                ->select(
                    'angsuran.id',
                    'angsuran.nomor_transaksi',
                    'angsuran.tanggal',
                    'angsuran.jumlah_bayar',
                    'pinjaman.pinjaman_pokok',
                    'pinjaman.bunga',
                    'pinjaman.total_tagihan'
                )
                ->get();

            foreach ($angsuranRows as $row) {
                $bungaPortion = round(
                    (((float) $row->pinjaman_pokok * (float) $row->bunga / 100) / max((float) $row->total_tagihan, 1.0))
                    * (float) $row->jumlah_bayar,
                    2
                );
                if ($bungaPortion <= 0) {
                    continue;
                }

                $candidates[] = $this->makeCandidate(
                    'simpan-pinjam',
                    'angsuran',
                    (int) $row->id,
                    Carbon::parse($row->tanggal)->toDateString(),
                    'INC-SP',
                    $categories['INC-SP'],
                    $catAccounts['INC-SP'],
                    $kasTunaiId,
                    $bungaPortion,
                    'tunai',
                    "Pendapatan bunga angsuran Simpan Pinjam ({$row->nomor_transaksi})"
                );
            }
        }

        if ((!$unitFilter || $unitFilter === 'simpan-pinjam') && Schema::hasTable('transaksi_tabungan')) {
            $tabunganAdmins = DB::table('transaksi_tabungan')
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->where('administrasi', '>', 0)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->select('id', 'nomor_transaksi', 'tanggal', 'jenis_transaksi', 'administrasi')
                ->get();

            foreach ($tabunganAdmins as $row) {
                $adm = round((float) $row->administrasi, 2);
                if ($adm <= 0) {
                    continue;
                }

                $candidates[] = $this->makeCandidate(
                    'simpan-pinjam',
                    'transaksi_tabungan',
                    (int) $row->id,
                    Carbon::parse($row->tanggal)->toDateString(),
                    'INC-SP',
                    $categories['INC-SP'],
                    $catAccounts['INC-SP'],
                    $kasTunaiId,
                    $adm,
                    'tunai',
                    "Biaya administrasi tabungan ({$row->nomor_transaksi} - {$row->jenis_transaksi})"
                );
            }
        }

        // 2. WIFI: Hanya porsi bagi hasil / admin BUMDes (memisahkan hak penyedia layanan / provider)
        if ((!$unitFilter || $unitFilter === 'wifi') && Schema::hasTable('pembayaran_wifi') && Schema::hasTable('pelanggan_wifi')) {
            $providers = Schema::hasTable('provider_wifi')
                ? DB::table('provider_wifi')->get()->keyBy('id')
                : collect();
            $pelangganMap = DB::table('pelanggan_wifi')->get()->keyBy('id');

            $startC = Carbon::parse($startDate);
            $endC = Carbon::parse($endDate);
            $q = DB::table('pembayaran_wifi')
                ->where('jumlah_bayar', '>', 0)
                ->where(function ($sub) use ($startDate, $endDate, $startC, $endC) {
                    $sub->whereBetween('tanggal_bayar', [$startDate, $endDate])
                        ->orWhere(function ($alt) use ($startC, $endC) {
                            $alt->whereNull('tanggal_bayar')
                                ->whereRaw('(periode_tahun * 100 + periode_bulan) BETWEEN ? AND ?', [
                                    ($startC->year * 100) + $startC->month,
                                    ($endC->year * 100) + $endC->month,
                                ]);
                        });
                })
                ->orderBy('tanggal_bayar')
                ->orderBy('id');
            if (Schema::hasColumn('pembayaran_wifi', 'deleted_at')) {
                $q->whereNull('deleted_at');
            }

            foreach ($q->get() as $pay) {
                $bayar = (float) ($pay->jumlah_bayar ?? 0);
                $pelanggan = $pelangganMap->get($pay->pelanggan_wifi_id);
                $provider = ($pelanggan && isset($pelanggan->provider_wifi_id))
                    ? $providers->get($pelanggan->provider_wifi_id)
                    : null;

                if ($provider && ($provider->tipe_bagi_hasil ?? '') === 'FLAT_ADMIN') {
                    $adminFee = (float) (($provider->nilai_bagi_hasil ?? 0) > 0
                        ? $provider->nilai_bagi_hasil
                        : ($pelanggan->hasil_bumdes ?? 5000));
                    $bumdesPart = round(min($adminFee, $bayar), 2);
                } else {
                    $pct = (float) (($pelanggan->bagi_hasil_bumdes ?? 0) > 0
                        ? $pelanggan->bagi_hasil_bumdes
                        : ($provider->nilai_bagi_hasil ?? 9.0));
                    if ($pct <= 0) {
                        $pct = 9.0;
                    }
                    $dasar = (float) (($pelanggan->total_provider ?? 0) > 0 ? $pelanggan->total_provider : $bayar);
                    $bumdesPart = round(min($bayar, round($dasar * ($pct / 100))), 2);
                }

                if ($bumdesPart <= 0) {
                    continue;
                }

                $isTransfer = strtolower((string) ($pay->metode_pembayaran ?? 'tunai')) === 'transfer';

                $trxDate = $pay->tanggal_bayar
                    ? Carbon::parse($pay->tanggal_bayar)->toDateString()
                    : sprintf('%04d-%02d-01', (int) $pay->periode_tahun, max(1, min(12, (int) $pay->periode_bulan)));

                $candidates[] = $this->makeCandidate(
                    'wifi',
                    'pembayaran_wifi',
                    (int) $pay->id,
                    $trxDate,
                    'INC-WIFI',
                    $categories['INC-WIFI'],
                    $catAccounts['INC-WIFI'],
                    $isTransfer ? $bankUtamaId : $kasTunaiId,
                    $bumdesPart,
                    $isTransfer ? 'transfer' : 'tunai',
                    'Bagi hasil/admin WiFi ' . ($pelanggan->nama ?? 'Pelanggan') . " ({$pay->no_transaksi})"
                );
            }
        }

        // 3. KETAHANAN PANGAN: Penjualan telur, hasil panen nabati, pendapatan lain & kp_expenses (tidak duplikasi kp_cash_flows)
        if (!$unitFilter || $unitFilter === 'ketahanan-pangan') {
            if (Schema::hasTable('kp_egg_sales')) {
                $q = DB::table('kp_egg_sales')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('total_harga', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('kp_egg_sales', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $sale) {
                    $isTransfer = strtolower((string) ($sale->metode_pembayaran ?? 'tunai')) === 'transfer';
                    $candidates[] = $this->makeCandidate(
                        'ketahanan-pangan',
                        'kp_egg_sales',
                        (int) $sale->id,
                        Carbon::parse($sale->tanggal)->toDateString(),
                        'INC-KP',
                        $categories['INC-KP'],
                        $catAccounts['INC-KP'],
                        $isTransfer ? $bankUtamaId : $kasTunaiId,
                        round((float) $sale->total_harga, 2),
                        $isTransfer ? 'transfer' : 'tunai',
                        "Penjualan telur ({$sale->nomor_transaksi} - {$sale->nama_pelanggan})"
                    );
                }
            }

            if (Schema::hasTable('kp_other_incomes')) {
                $q = DB::table('kp_other_incomes')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('nominal', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('kp_other_incomes', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $inc) {
                    $candidates[] = $this->makeCandidate(
                        'ketahanan-pangan',
                        'kp_other_incomes',
                        (int) $inc->id,
                        Carbon::parse($inc->tanggal)->toDateString(),
                        'INC-KP',
                        $categories['INC-KP'],
                        $catAccounts['INC-KP'],
                        $kasTunaiId,
                        round((float) $inc->nominal, 2),
                        'tunai',
                        "Pendapatan lain KP ({$inc->unit_kategori}): {$inc->uraian}"
                    );
                }
            }

            if (Schema::hasTable('kp_plant_sales')) {
                $q = DB::table('kp_plant_sales')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('total_harga', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('kp_plant_sales', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $ps) {
                    $isTransfer = strtolower((string) ($ps->metode_pembayaran ?? 'tunai')) === 'transfer';
                    $candidates[] = $this->makeCandidate(
                        'ketahanan-pangan',
                        'kp_plant_sales',
                        (int) $ps->id,
                        Carbon::parse($ps->tanggal)->toDateString(),
                        'INC-KP',
                        $categories['INC-KP'],
                        $catAccounts['INC-KP'],
                        $isTransfer ? $bankUtamaId : $kasTunaiId,
                        round((float) $ps->total_harga, 2),
                        $isTransfer ? 'transfer' : 'tunai',
                        "Penjualan nabati ({$ps->nomor_transaksi} - {$ps->nama_pelanggan})"
                    );
                }
            }

            if (Schema::hasTable('kp_expenses')) {
                $q = DB::table('kp_expenses')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('nominal', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('kp_expenses', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $exp) {
                    $katKode = $this->mapExpenseCategoryCode((string) $exp->kategori_biaya . ' ' . (string) $exp->uraian);
                    $candidates[] = $this->makeCandidate(
                        'ketahanan-pangan',
                        'kp_expenses',
                        (int) $exp->id,
                        Carbon::parse($exp->tanggal)->toDateString(),
                        $katKode,
                        $categories[$katKode],
                        $catAccounts[$katKode],
                        $kasTunaiId,
                        round((float) $exp->nominal, 2),
                        'tunai',
                        "Beban KP ({$exp->kategori_biaya}): {$exp->uraian}"
                    );
                }
            }
        }

        // 4. PERDAGANGAN BESAR: Komisi/Jasa Laku Pandai, Samsat, PBB, PPOB (BUKAN uang titipan nasabah) + pb_biaya_operasional
        if (!$unitFilter || $unitFilter === 'perdagangan-besar') {
            if (Schema::hasTable('pb_transaksi_laku_pandai')) {
                $q = DB::table('pb_transaksi_laku_pandai')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('pb_transaksi_laku_pandai', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $lp) {
                    $jasa = round((float) ($lp->pendapatan_jasa_cash ?? 0) + (float) ($lp->pendapatan_jasa_rekening ?? 0), 2);
                    if ($jasa <= 0) {
                        continue;
                    }
                    $viaBank = (float) ($lp->pendapatan_jasa_rekening ?? 0) > (float) ($lp->pendapatan_jasa_cash ?? 0);
                    $candidates[] = $this->makeCandidate(
                        'perdagangan-besar',
                        'pb_transaksi_laku_pandai',
                        (int) $lp->id,
                        Carbon::parse($lp->tanggal)->toDateString(),
                        'INC-PB',
                        $categories['INC-PB'],
                        $catAccounts['INC-PB'],
                        $viaBank ? $bankUtamaId : $kasTunaiId,
                        $jasa,
                        $viaBank ? 'transfer' : 'tunai',
                        "Jasa Laku Pandai ({$lp->nomor_transaksi} - {$lp->jenis_transaksi})"
                    );
                }
            }

            if (Schema::hasTable('pb_transaksi_samsat')) {
                $q = DB::table('pb_transaksi_samsat')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('status_transaksi', 'SUCCES')
                    ->where('biaya_jasa_bumdes', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('pb_transaksi_samsat', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $sm) {
                    $candidates[] = $this->makeCandidate(
                        'perdagangan-besar',
                        'pb_transaksi_samsat',
                        (int) $sm->id,
                        Carbon::parse($sm->tanggal)->toDateString(),
                        'INC-PB',
                        $categories['INC-PB'],
                        $catAccounts['INC-PB'],
                        $kasTunaiId,
                        round((float) $sm->biaya_jasa_bumdes, 2),
                        'tunai',
                        "Jasa Samsat Budiman ({$sm->nomor_transaksi} - {$sm->nama_wajib_pajak})"
                    );
                }
            }

            if (Schema::hasTable('pb_transaksi_pbb')) {
                $q = DB::table('pb_transaksi_pbb')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('status', 'SUCCES')
                    ->where('biaya_admin', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('pb_transaksi_pbb', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $pbb) {
                    $isTransfer = strtolower((string) ($pbb->metode_pembayaran ?? 'tunai')) === 'transfer';
                    $candidates[] = $this->makeCandidate(
                        'perdagangan-besar',
                        'pb_transaksi_pbb',
                        (int) $pbb->id,
                        Carbon::parse($pbb->tanggal)->toDateString(),
                        'INC-PB',
                        $categories['INC-PB'],
                        $catAccounts['INC-PB'],
                        $isTransfer ? $bankUtamaId : $kasTunaiId,
                        round((float) $pbb->biaya_admin, 2),
                        $isTransfer ? 'transfer' : 'tunai',
                        "Biaya Admin PBB ({$pbb->nomor_transaksi} - {$pbb->nama_wajib_pajak})"
                    );
                }
            }

            if (Schema::hasTable('pb_transaksi_umum')) {
                $q = DB::table('pb_transaksi_umum')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('status', 'SUCCES')
                    ->where('biaya_jasa_agen', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('pb_transaksi_umum', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $um) {
                    $isTransfer = strtolower((string) ($um->metode_pembayaran ?? 'tunai')) === 'transfer';
                    $candidates[] = $this->makeCandidate(
                        'perdagangan-besar',
                        'pb_transaksi_umum',
                        (int) $um->id,
                        Carbon::parse($um->tanggal)->toDateString(),
                        'INC-PB',
                        $categories['INC-PB'],
                        $catAccounts['INC-PB'],
                        $isTransfer ? $bankUtamaId : $kasTunaiId,
                        round((float) $um->biaya_jasa_agen, 2),
                        $isTransfer ? 'transfer' : 'tunai',
                        "Jasa Transaksi Umum/PPOB ({$um->nomor_transaksi} - {$um->jenis_transaksi})"
                    );
                }
            }

            if (Schema::hasTable('pb_biaya_operasional')) {
                $q = DB::table('pb_biaya_operasional')
                    ->whereBetween('tanggal', [$startDate, $endDate])
                    ->where('nominal', '>', 0)
                    ->orderBy('tanggal')
                    ->orderBy('id');
                if (Schema::hasColumn('pb_biaya_operasional', 'deleted_at')) {
                    $q->whereNull('deleted_at');
                }
                foreach ($q->get() as $exp) {
                    $katKode = $this->mapExpenseCategoryCode((string) $exp->kategori_biaya . ' ' . (string) $exp->uraian);
                    $candidates[] = $this->makeCandidate(
                        'perdagangan-besar',
                        'pb_biaya_operasional',
                        (int) $exp->id,
                        Carbon::parse($exp->tanggal)->toDateString(),
                        $katKode,
                        $categories[$katKode],
                        $catAccounts[$katKode],
                        $kasTunaiId,
                        round((float) $exp->nominal, 2),
                        'tunai',
                        "Beban PB ({$exp->kategori_biaya}): {$exp->uraian}"
                    );
                }
            }
        }

        return $candidates;
    }

    /**
     * Pratinjau murni read-only: memeriksa transaksi unit vs acc_transactions tanpa menulis apa pun.
     */
    public function previewSync(string $startDate, string $endDate, ?string $unitFilter = null): array
    {
        $candidates = $this->collectCandidates($startDate, $endDate, $unitFilter);
        $existingRefs = AccTransaction::withTrashed()
            ->where('sumber_input', 'integrasi_unit')
            ->get(['id', 'nomor_transaksi', 'tanggal_transaksi', 'unit_slug', 'referensi_unit_tabel', 'referensi_unit_id', 'nominal', 'status', 'deleted_at'])
            ->keyBy(fn ($t) => $t->referensi_unit_tabel . ':' . $t->referensi_unit_id);

        $perUnit = [
            'simpan-pinjam' => ['unit' => 'Simpan Pinjam', 'total_kandidat' => 0, 'sudah_tersinkron' => 0, 'belum_tersinkron' => 0, 'nominal_pendapatan' => 0.0, 'nominal_pengeluaran' => 0.0],
            'wifi' => ['unit' => 'WiFi / Internet', 'total_kandidat' => 0, 'sudah_tersinkron' => 0, 'belum_tersinkron' => 0, 'nominal_pendapatan' => 0.0, 'nominal_pengeluaran' => 0.0],
            'ketahanan-pangan' => ['unit' => 'Ketahanan Pangan', 'total_kandidat' => 0, 'sudah_tersinkron' => 0, 'belum_tersinkron' => 0, 'nominal_pendapatan' => 0.0, 'nominal_pengeluaran' => 0.0],
            'perdagangan-besar' => ['unit' => 'Perdagangan Besar', 'total_kandidat' => 0, 'sudah_tersinkron' => 0, 'belum_tersinkron' => 0, 'nominal_pendapatan' => 0.0, 'nominal_pengeluaran' => 0.0],
        ];

        $pendingCount = 0;
        $syncedCount = 0;
        $mismatchItems = [];
        $candidateKeySet = [];

        foreach ($candidates as $c) {
            $u = $c['unit_slug'];
            $perUnit[$u]['total_kandidat']++;
            if ($c['jenis_transaksi'] === 'pendapatan') {
                $perUnit[$u]['nominal_pendapatan'] = round($perUnit[$u]['nominal_pendapatan'] + $c['nominal'], 2);
            } else {
                $perUnit[$u]['nominal_pengeluaran'] = round($perUnit[$u]['nominal_pengeluaran'] + $c['nominal'], 2);
            }

            $key = $c['referensi_unit_tabel'] . ':' . $c['referensi_unit_id'];
            $candidateKeySet[$key] = true;
            $existing = $existingRefs->get($key);
            if ($existing) {
                $syncedCount++;
                $perUnit[$u]['sudah_tersinkron']++;
                if (abs((float) $existing->nominal - (float) $c['nominal']) >= 0.01) {
                    $mismatchItems[] = [
                        'nomor_transaksi' => $existing->nomor_transaksi,
                        'referensi' => $key,
                        'status_akuntansi' => $existing->status,
                        'nominal_akuntansi' => (float) $existing->nominal,
                        'nominal_sumber_terbaru' => (float) $c['nominal'],
                    ];
                }
            } else {
                $pendingCount++;
                $perUnit[$u]['belum_tersinkron']++;
            }
        }

        // Deteksi transaksi integrasi di periode ini yang sumber aslinya dibatalkan/dihapus setelah sinkronisasi
        $sourceMissingItems = [];
        foreach ($existingRefs as $key => $existing) {
            if ($existing->deleted_at || $existing->status === 'dibatalkan') {
                continue;
            }
            $trxDateStr = $existing->tanggal_transaksi?->toDateString();
            if (!$trxDateStr || $trxDateStr < $startDate || $trxDateStr > $endDate) {
                continue;
            }
            if ($unitFilter && $existing->unit_slug !== $unitFilter) {
                continue;
            }
            if (!isset($candidateKeySet[$key])) {
                $sourceMissingItems[] = [
                    'nomor_transaksi' => $existing->nomor_transaksi,
                    'referensi' => $key,
                    'status_akuntansi' => $existing->status,
                    'nominal' => (float) $existing->nominal,
                ];
            }
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'unit_filter' => $unitFilter,
            'total_kandidat' => count($candidates),
            'sudah_tersinkron' => $syncedCount,
            'belum_tersinkron' => $pendingCount,
            'nominal_mismatch_count' => count($mismatchItems),
            'nominal_mismatch_items' => $mismatchItems,
            'source_missing_count' => count($sourceMissingItems),
            'source_missing_items' => $sourceMissingItems,
            'per_unit' => array_values($perUnit),
        ];
    }

    /**
     * Sinkronisasi idempoten: HANYA menyisipkan ke acc_transactions jika (referensi_unit_tabel, referensi_unit_id) belum ada.
     * TIDAK PERNAH menulis atau mengubah tabel operasional 4 unit usaha.
     */
    public function syncFromUnits(string $startDate, string $endDate, ?int $userId, ?string $unitFilter = null): array
    {
        $candidates = $this->collectCandidates($startDate, $endDate, $unitFilter);

        return DB::transaction(function () use ($candidates, $userId) {
            $inserted = 0;
            $skipped = 0;

            $existingKeys = AccTransaction::withTrashed()
                ->whereNotNull('referensi_unit_tabel')
                ->whereNotNull('referensi_unit_id')
                ->get(['referensi_unit_tabel', 'referensi_unit_id'])
                ->map(fn ($r) => $r->referensi_unit_tabel . ':' . $r->referensi_unit_id)
                ->flip();

            foreach ($candidates as $c) {
                $refKey = $c['referensi_unit_tabel'] . ':' . $c['referensi_unit_id'];
                if ($existingKeys->has($refKey)) {
                    $skipped++;
                    continue;
                }

                $dateCode = Carbon::parse($c['tanggal_transaksi'])->format('ymd');
                $nomor = TransactionNumberGenerator::next(AccTransaction::class, "INT-{$dateCode}-", 3);

                $trx = AccTransaction::create([
                    'nomor_transaksi' => $nomor,
                    'tanggal_transaksi' => $c['tanggal_transaksi'],
                    'jenis_transaksi' => $c['jenis_transaksi'],
                    'category_id' => $c['category_id'],
                    'account_id' => $c['account_id'],
                    'cash_account_id' => $c['cash_account_id'],
                    'target_cash_account_id' => null,
                    'unit_slug' => $c['unit_slug'],
                    'nominal' => $c['nominal'],
                    'metode_pembayaran' => $c['metode_pembayaran'],
                    'status' => 'tercatat', // Wajib ditinjau/diverifikasi bendahara untuk status final
                    'sumber_input' => 'integrasi_unit',
                    'referensi_unit_tabel' => $c['referensi_unit_tabel'],
                    'referensi_unit_id' => $c['referensi_unit_id'],
                    'keterangan' => $c['keterangan'],
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                AccTransactionLog::create([
                    'transaction_id' => $trx->id,
                    'user_id' => $userId,
                    'aksi' => 'created',
                    'data_lama' => null,
                    'data_baru' => $trx->only(['nomor_transaksi', 'tanggal_transaksi', 'jenis_transaksi', 'unit_slug', 'nominal', 'referensi_unit_tabel', 'referensi_unit_id']),
                    'catatan' => "Sinkronisasi read-only dari {$c['referensi_unit_tabel']}#{$c['referensi_unit_id']}.",
                ]);

                $existingKeys->put($refKey, true);
                $inserted++;
            }

            return [
                'inserted' => $inserted,
                'skipped_duplicate' => $skipped,
                'total_candidates' => count($candidates),
            ];
        });
    }

    private function makeCandidate(
        string $unitSlug,
        string $table,
        int $refId,
        string $tanggal,
        string $kodeKategori,
        int $categoryId,
        int $accountId,
        int $cashAccountId,
        float $nominal,
        string $metode,
        string $keterangan
    ): array {
        $jenis = str_starts_with($kodeKategori, 'INC-') ? 'pendapatan' : 'pengeluaran';

        return [
            'unit_slug' => $unitSlug,
            'referensi_unit_tabel' => $table,
            'referensi_unit_id' => $refId,
            'tanggal_transaksi' => $tanggal,
            'kode_kategori' => $kodeKategori,
            'jenis_transaksi' => $jenis,
            'category_id' => $categoryId,
            'account_id' => $accountId,
            'cash_account_id' => $cashAccountId,
            'nominal' => $nominal,
            'metode_pembayaran' => $metode,
            'keterangan' => $keterangan,
        ];
    }

    private function mapExpenseCategoryCode(string $text): string
    {
        $low = strtolower($text);
        if (str_contains($low, 'atk')) {
            return 'EXP-ATK';
        }
        if (str_contains($low, 'kebersihan')) {
            return 'EXP-KEB';
        }
        if (str_contains($low, 'konsumsi')) {
            return 'EXP-KON';
        }
        if (str_contains($low, 'pajak') || str_contains($low, 'administrasi')) {
            return 'EXP-PJK';
        }
        if (str_contains($low, 'perawatan') || str_contains($low, 'pemeliharaan')) {
            return 'EXP-PRW';
        }
        if (str_contains($low, 'gaji') || str_contains($low, 'honor') || str_contains($low, 'insentif')) {
            return 'EXP-OPS';
        }

        return 'EXP-OPS';
    }
}
