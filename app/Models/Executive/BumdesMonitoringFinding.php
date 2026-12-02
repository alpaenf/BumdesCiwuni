<?php

namespace App\Models\Executive;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BumdesMonitoringFinding extends Model
{
    use SoftDeletes;

    protected $table = 'bumdes_monitoring_findings';

    protected $fillable = [
        'monitoring_period_id',
        'aspek',
        'temuan',
        'permasalahan',
        'rekomendasi',
        'tindak_lanjut',
        'penanggung_jawab',
        'target_selesai',
        'status_penyelesaian',
        'updated_by',
    ];

    protected $casts = [
        'target_selesai' => 'date:Y-m-d',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(BumdesMonitoringPeriod::class, 'monitoring_period_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
