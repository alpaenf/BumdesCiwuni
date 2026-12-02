<?php

namespace App\Models\Executive;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BumdesAdminDocument extends Model
{
    use SoftDeletes;

    protected $table = 'bumdes_admin_documents';

    protected $fillable = [
        'monitoring_period_id',
        'admin_item_id',
        'judul_dokumen',
        'kategori',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'status_verifikasi',
        'catatan',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(BumdesMonitoringPeriod::class, 'monitoring_period_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BumdesAdminItem::class, 'admin_item_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
