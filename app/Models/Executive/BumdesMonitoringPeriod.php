<?php

namespace App\Models\Executive;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BumdesMonitoringPeriod extends Model
{
    use SoftDeletes;

    protected $table = 'bumdes_monitoring_periods';

    protected $fillable = [
        'nama_bumdes',
        'desa',
        'kecamatan',
        'kabupaten',
        'tahun_pendirian',
        'nomor_perdes',
        'alamat',
        'kontak',
        'ketua_direktur',
        'sekretaris',
        'bendahara',
        'penasehat',
        'pengawas',
        'periode_monitoring',
        'tanggal_monitoring',
        'petugas_monitoring',
        'jabatan_petugas',
        'skor_legalitas',
        'skor_administrasi_umum',
        'skor_keuangan',
        'skor_usaha',
        'skor_sdm',
        'catatan_penilaian',
        'progres_pemutakhiran_profil',
        'persentase_profil',
        'status_pemeringkatan_2025',
        'catatan_pemeringkatan',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'tanggal_monitoring' => 'date:Y-m-d',
        'skor_legalitas' => 'float',
        'skor_administrasi_umum' => 'float',
        'skor_keuangan' => 'float',
        'skor_usaha' => 'float',
        'skor_sdm' => 'float',
        'persentase_profil' => 'integer',
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(BumdesAdminItem::class, 'monitoring_period_id')->orderBy('urutan');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BumdesAdminDocument::class, 'monitoring_period_id')->latest();
    }

    public function findings(): HasMany
    {
        return $this->hasMany(BumdesMonitoringFinding::class, 'monitoring_period_id')->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
