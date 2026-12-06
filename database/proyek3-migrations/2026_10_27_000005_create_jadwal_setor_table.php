<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'proyek3';

    public function up(): void
    {
        Schema::connection('proyek3')->create('jadwal_setor', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->time('jam_buka');
            $table->time('jam_tutup');
            $table->text('catatan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->boolean('ditutup_darurat')->default(false);
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::connection('proyek3')->dropIfExists('jadwal_setor');
    }
};
