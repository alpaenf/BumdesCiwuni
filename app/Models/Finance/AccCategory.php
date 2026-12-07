<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccCategory extends Model
{
    protected $table = 'acc_categories';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'jenis',
        'account_id',
        'unit_slug',
        'perlakuan_laporan',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AccTransaction::class, 'category_id');
    }
}
