<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccPadPolicyLog extends Model
{
    public $timestamps = false;

    protected $table = 'acc_pad_policy_logs';

    protected $fillable = [
        'pad_policy_id',
        'persentase_lama',
        'persentase_baru',
        'dasar_lama',
        'dasar_baru',
        'alasan',
        'user_id',
        'created_at',
    ];

    protected $casts = [
        'persentase_lama' => 'float',
        'persentase_baru' => 'float',
        'created_at' => 'datetime',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(AccPadPolicy::class, 'pad_policy_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
