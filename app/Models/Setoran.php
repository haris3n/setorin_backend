<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setoran extends Model
{
    protected $table = 'setoran';

    protected $fillable = [
        'kode',
        'nasabah_id',
        'petugas_id',
        'status',
        'total_kg',
        'total_liter',
        'total_nilai',
        'alasan_batal',
        'diverifikasi_at',
        'dibatalkan_at',
    ];

    protected function casts(): array
    {
        return [
            'total_kg' => 'float',
            'total_liter' => 'float',
            'total_nilai' => 'integer',
            'diverifikasi_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nasabah_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(SetoranDetail::class, 'setoran_id');
    }
}
