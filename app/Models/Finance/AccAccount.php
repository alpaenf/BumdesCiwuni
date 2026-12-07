<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccAccount extends Model
{
    protected $table = 'acc_accounts';

    protected $fillable = [
        'kode_akun',
        'nama_akun',
        'kelompok_besar',
        'sub_kelompok',
        'normal_saldo',
        'is_kas_bank',
        'is_active',
        'urutan',
        'keterangan',
    ];

    protected $casts = [
        'is_kas_bank' => 'boolean',
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    public function categories(): HasMany
    {
        return $this->hasMany(AccCategory::class, 'account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AccTransaction::class, 'account_id');
    }
}
