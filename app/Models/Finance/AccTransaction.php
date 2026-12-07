<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccTransaction extends Model
{
    use SoftDeletes;

    protected $table = 'acc_transactions';

    protected $fillable = [
        'nomor_transaksi',
        'tanggal_transaksi',
        'jenis_transaksi',
        'category_id',
        'account_id',
        'cash_account_id',
        'target_cash_account_id',
        'unit_slug',
        'nominal',
        'metode_pembayaran',
        'status',
        'sumber_input',
        'referensi_unit_tabel',
        'referensi_unit_id',
        'keterangan',
        'bukti_path',
        'bukti_original_name',
        'bukti_mime',
        'bukti_size',
        'created_by',
        'updated_by',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date:Y-m-d',
        'nominal' => 'float',
        'bukti_size' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(AccCategory::class, 'category_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(AccCashAccount::class, 'cash_account_id');
    }

    public function targetCashAccount(): BelongsTo
    {
        return $this->belongsTo(AccCashAccount::class, 'target_cash_account_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AccTransactionLog::class, 'transaction_id')->latest('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
