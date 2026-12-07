<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccPadPolicy extends Model
{
    protected $table = 'acc_pad_policies';

    protected $fillable = [
        'nama_kebijakan',
        'persentase_pad',
        'dasar_perhitungan',
        'batas_minimum_nol',
        'berlaku_mulai',
        'berlaku_sampai',
        'nomor_keputusan',
        'is_active',
        'catatan',
        'updated_by',
    ];

    protected $casts = [
        'persentase_pad' => 'float',
        'batas_minimum_nol' => 'boolean',
        'berlaku_mulai' => 'date:Y-m-d',
        'berlaku_sampai' => 'date:Y-m-d',
        'is_active' => 'boolean',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(AccPadPolicyLog::class, 'pad_policy_id')->latest('created_at');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
