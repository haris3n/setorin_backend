<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TukarSaldo extends Model
{
    protected $table = 'tukar_saldo';

    protected $fillable = [
        'kode',
        'nasabah_id',
        'nominal',
        'jenis_tujuan',
        'nama_tujuan',
        'nomor_tujuan',
        'nama_pemilik',
        'status',
        'alasan_penolakan',
        'diproses_oleh',
        'diproses_at',
        'payout_ref',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'diproses_at' => 'datetime',
        ];
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nasabah_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
