<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'proyek3';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);
        $schema->create('users', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('email')->unique();
            $t->string('no_hp')->nullable();
            $t->text('alamat')->nullable();
            $t->string('password')->nullable();
            $t->timestampTz('email_verified_at')->nullable();
            $t->boolean('aktif')->default(true);
            $t->uuid('kode_qr')->nullable()->unique();
            $t->rememberToken();
            $t->timestampsTz();
        });
        // Spatie-compatible tables, with one shared guard (web).
        $schema->create('roles', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('guard_name');
            $t->timestampsTz(); $t->unique(['name', 'guard_name']);
        });
        $schema->create('permissions', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('guard_name');
            $t->timestampsTz(); $t->unique(['name', 'guard_name']);
        });
        foreach (['roles' => 'role_id', 'permissions' => 'permission_id'] as $table => $key) {
            $schema->create('model_has_'.$table, function (Blueprint $t) use ($table, $key) {
                $t->foreignId($key)->constrained($table)->cascadeOnDelete();
                $t->string('model_type'); $t->unsignedBigInteger('model_id');
                $t->index(['model_id', 'model_type']);
                $t->primary([$key, 'model_id', 'model_type']);
            });
        }
        $schema->create('role_has_permissions', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
        $schema->create('jenis_sampah', function (Blueprint $t) {
            $t->id(); $t->string('nama')->unique(); $t->string('kategori');
            $t->enum('satuan', ['kg', 'liter']);
            $t->bigInteger('harga_beli'); $t->bigInteger('harga_jual')->nullable();
            $t->boolean('aktif')->default(true); $t->timestampsTz();
        });
        $schema->create('saldo_nasabah', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $t->bigInteger('tersedia')->default(0); $t->bigInteger('ditahan')->default(0);
            $t->timestampsTz();
        });
        $schema->create('setoran', function (Blueprint $t) {
            $t->id(); $t->string('kode')->unique();
            $t->foreignId('nasabah_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $t->enum('status', ['MENUNGGU_VERIFIKASI', 'SELESAI', 'DIBATALKAN'])->default('MENUNGGU_VERIFIKASI');
            $t->bigInteger('total_nilai')->default(0);
            $t->decimal('total_kg', 12, 2)->default(0);
            $t->decimal('total_liter', 12, 2)->default(0);
            $t->text('alasan_batal')->nullable();
            $t->timestampTz('diverifikasi_at')->nullable()->index();
            $t->timestampTz('dibatalkan_at')->nullable(); $t->timestampsTz();
            $t->index(['petugas_id', 'status']);
        });
        $schema->create('setoran_detail', function (Blueprint $t) {
            $t->id(); $t->foreignId('setoran_id')->constrained('setoran')->restrictOnDelete();
            $t->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->restrictOnDelete();
            $t->string('nama_jenis'); $t->enum('satuan', ['kg', 'liter']);
            $t->decimal('jumlah', 12, 2);
            $t->bigInteger('harga_beli_snapshot'); $t->bigInteger('harga_jual_snapshot')->nullable();
            $t->bigInteger('subtotal'); $t->timestampsTz();
            $t->unique(['setoran_id', 'jenis_sampah_id']);
        });
        $schema->create('mutasi_saldo', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('tipe'); $t->bigInteger('jumlah');
            $t->bigInteger('tersedia_setelah'); $t->bigInteger('ditahan_setelah');
            $t->string('referensi_tipe'); $t->unsignedBigInteger('referensi_id'); $t->timestampsTz();
            $t->unique(['tipe', 'referensi_tipe', 'referensi_id']);
        });
        $schema->create('notifikasi', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('tipe'); $t->string('judul'); $t->text('isi'); $t->jsonb('data')->nullable();
            $t->timestampTz('dibaca_at')->nullable(); $t->timestampsTz();
        });
        foreach ([
            'jenis_sampah' => 'harga_beli >= 0 AND (harga_jual IS NULL OR harga_jual >= 0)',
            'saldo_nasabah' => 'tersedia >= 0 AND ditahan >= 0',
            'setoran' => "total_nilai >= 0 AND total_kg >= 0 AND total_liter >= 0 AND (status <> 'DIBATALKAN' OR (alasan_batal IS NOT NULL AND length(trim(alasan_batal)) > 0 AND dibatalkan_at IS NOT NULL)) AND (status <> 'SELESAI' OR diverifikasi_at IS NOT NULL)",
            'setoran_detail' => 'jumlah > 0 AND harga_beli_snapshot >= 0 AND subtotal >= 0 AND (harga_jual_snapshot IS NULL OR harga_jual_snapshot >= 0)',
        ] as $table => $condition) {
            DB::connection($this->connection)->statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_valid CHECK ({$condition})");
        }
    }

    public function down(): void
    {
        foreach (['notifikasi', 'mutasi_saldo', 'setoran_detail', 'setoran', 'saldo_nasabah', 'jenis_sampah', 'role_has_permissions', 'model_has_permissions', 'model_has_roles', 'permissions', 'roles', 'users'] as $table) {
            Schema::connection($this->connection)->dropIfExists($table);
        }
    }
};
