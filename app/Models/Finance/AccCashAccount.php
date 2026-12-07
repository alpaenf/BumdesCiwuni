<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccCashAccount extends Model
{
    protected $table = 'acc_cash_accounts';

    protected $fillable = [
        'kode',
        'nama_kas_bank',
        'tipe',
        'account_id',
        'bank_nama',
        'nomor_rekening',
        'atas_nama',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }
}
