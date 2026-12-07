<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccOpeningBalance extends Model
{
    use SoftDeletes;

    protected $table = 'acc_opening_balances';

    protected $fillable = [
        'tahun',
        'bulan',
        'tanggal_saldo',
        'account_id',
        'cash_account_id',
        'komponen',
        'klasifikasi_rekonsiliasi',
        'nominal_debit',
        'nominal_kredit',
        'sumber_dokumen',
        'status_verifikasi',
        'catatan',
        'created_by',
        'verified_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'tanggal_saldo' => 'date:Y-m-d',
        'nominal_debit' => 'float',
        'nominal_kredit' => 'float',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(AccCashAccount::class, 'cash_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
