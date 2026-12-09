<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpCode extends Model
{
    public const TUJUAN_REGISTRASI = 'REGISTRASI';

    public const TUJUAN_LUPA_PASSWORD = 'LUPA_PASSWORD';

    public const TUJUAN_LUPA_PIN = 'LUPA_PIN';

    public const EXPIRY_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    protected $table = 'otp_codes';

    protected $fillable = [
        'user_id',
        'email',
        'tujuan',
        'kode_hash',
        'kedaluwarsa',
        'percobaan',
        'digunakan_at',
    ];

    protected $hidden = [
        'kode_hash',
    ];

    protected function casts(): array
    {
        return [
            'kedaluwarsa' => 'datetime',
            'digunakan_at' => 'datetime',
            'percobaan' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        return $this->kedaluwarsa === null || $this->kedaluwarsa->isPast();
    }

    public function isUsed(): bool
    {
        return $this->digunakan_at !== null;
    }

    public function hasExceededAttempts(): bool
    {
        return $this->percobaan >= self::MAX_ATTEMPTS;
    }
}
