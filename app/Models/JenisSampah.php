<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSampah extends Model
{
    protected $table = 'jenis_sampah';

    protected $fillable = [
        'nama',
        'kategori',
        'satuan',
        'harga_beli',
        'harga_jual',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function setoranDetails(): HasMany
    {
        return $this->hasMany(SetoranDetail::class, 'jenis_sampah_id');
    }
}
