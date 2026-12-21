<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasRoles, Notifiable;

    protected $table = 'users';

    protected string $guard_name = 'web';

    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if (! Schema::hasTable('pengguna')) {
                return;
            }

            $role = in_array($user->role, ['nasabah', 'petugas', 'admin'], true) ? $user->role : 'nasabah';
            $status = in_array($user->status_akun, ['aktif', 'nonaktif', 'pending'], true)
                ? $user->status_akun
                : (($user->aktif ?? true) ? 'aktif' : 'nonaktif');

            DB::table('pengguna')->updateOrInsert(
                ['id' => $user->id],
                [
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'no_telepon' => $user->no_telepon ?: ($user->no_hp ?: 'user-'.$user->id),
                    'password' => $user->password ?? '',
                    'alamat' => $user->alamat,
                    'role' => $role,
                    'status_akun' => $status,
                    'created_at' => $user->created_at ?? now(),
                    'updated_at' => $user->updated_at ?? now(),
                ]
            );
        });
    }

    protected $fillable = [
        'nama',
        'email',
        'no_telepon',
        'no_hp',
        'password',
        'alamat',
        'role',
        'status_akun',
        'aktif',
        'email_verified_at',
        'kode_qr',
        'google_id',
    ];

    protected $hidden = [
        'password',
        'pin_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Logika Akses Panel Filament
     */
    public function canAccessPanel(Panel $panel): bool
    {
        $isActive = $this->aktif ?? ($this->status_akun === 'aktif');
        if (! $isActive) {
            return false;
        }

        if ($panel->getId() === 'admin') {
            return $this->role === 'admin' || $this->hasRole('admin');
        }

        if ($panel->getId() === 'petugas') {
            return $this->role === 'petugas';
        }

        // Tambahkan jika ada panel nasabah nantinya
        if ($panel->getId() === 'nasabah') {
            return $this->role === 'nasabah';
        }

        return false;
    }

    // --- Accessors & Mutators (Solusi untuk Kolom 'nama') ---

    public function getNameAttribute()
    {
        return $this->nama;
    }

    public function setNameAttribute($value)
    {
        $this->attributes['nama'] = $value;
    }

    public function getTotalKoinAttribute(): float|int
    {
        return $this->koin()->sum('jumlah_koin');
    }

    // --- Relationships ---

    public function nasabah(): HasOne
    {
        return $this->hasOne(Nasabah::class, 'id_pengguna');
    }

    public function petugas(): HasOne
    {
        return $this->hasOne(Petugas::class, 'id_pengguna');
    }

    public function saldo(): HasOne
    {
        return $this->hasOne(Saldo::class, 'id_pengguna');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna');
    }

    public function koin(): HasMany
    {
        return $this->hasMany(Koin::class, 'id_pengguna');
    }

    public function otpVerifikasi(): HasMany
    {
        return $this->hasMany(OtpVerifikasi::class, 'id_pengguna');
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class, 'user_id');
    }

    public function klaimMisi(): HasMany
    {
        return $this->hasMany(KlaimMisi::class, 'id_pengguna');
    }

    public function penarikan(): HasMany
    {
        return $this->hasMany(PenarikanSaldo::class, 'id_pengguna');
    }

    public function kontenEdukasi(): HasMany
    {
        return $this->hasMany(KontenEdukasi::class, 'id_pengguna');
    }
}