<?php

namespace App\Models\Executive;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BumdesAdminItem extends Model
{
    protected $table = 'bumdes_admin_items';

    protected $fillable = [
        'monitoring_period_id',
        'aspek',
        'kode_item',
        'kelompok',
        'nama_komponen',
        'keberadaan',
        'status_kelengkapan',
        'tanggal_dokumen',
        'masa_berlaku',
        'keterangan',
        'urutan',
        'updated_by',
    ];

    protected $casts = [
        'keberadaan' => 'boolean',
        'tanggal_dokumen' => 'date:Y-m-d',
        'masa_berlaku' => 'date:Y-m-d',
        'urutan' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(BumdesMonitoringPeriod::class, 'monitoring_period_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BumdesAdminDocument::class, 'admin_item_id')->latest();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
