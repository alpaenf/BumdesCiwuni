<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccInventory extends Model
{
    use SoftDeletes;

    protected $table = 'acc_inventories';

    protected $fillable = [
        'kode_inventaris',
        'tanggal_beli',
        'pemasok',
        'uraian',
        'kategori_aset',
        'jenis_inventaris',
        'sumber_dana',
        'unit_slug',
        'volume',
        'harga_satuan',
        'total_nilai',
        'lokasi',
        'kondisi',
        'status_aktif',
        'is_recognized_asset',
        'account_id',
        'transaction_id',
        'bukti_path',
        'bukti_original_name',
        'keterangan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_beli' => 'date:Y-m-d',
        'volume' => 'float',
        'harga_satuan' => 'float',
        'total_nilai' => 'float',
        'status_aktif' => 'boolean',
        'is_recognized_asset' => 'boolean',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccAccount::class, 'account_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(AccTransaction::class, 'transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
