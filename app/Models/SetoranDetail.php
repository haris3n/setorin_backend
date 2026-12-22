<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SetoranDetail extends Model
{
    protected $table = 'setoran_detail';

    protected $fillable = [
        'setoran_id',
        'jenis_sampah_id',
        'nama_jenis',
        'satuan',
        'jumlah',
        'harga_beli_snapshot',
        'harga_jual_snapshot',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'float',
            'harga_beli_snapshot' => 'integer',
            'harga_jual_snapshot' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function setoran(): BelongsTo
    {
        return $this->belongsTo(Setoran::class, 'setoran_id');
    }

    public function jenisSampah(): BelongsTo
    {
        return $this->belongsTo(JenisSampah::class, 'jenis_sampah_id');
    }
}
