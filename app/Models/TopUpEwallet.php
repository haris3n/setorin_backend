<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopUpEwallet extends Model
{
    protected $table = 'top_up_ewallet';

    protected $fillable = [
        'id_pengguna',
        'metode_bayar',
        'nama_penerima',
        'nomor_penerima',
        'jumlah',
        'status',
        'referensi',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
    ];

    /**
     * Pengguna yang melakukan top-up.
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}