<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel transaksi top-up e-wallet.
     */
    public function up(): void
    {
        Schema::create('top_up_ewallet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pengguna')
                ->constrained('pengguna')
                ->cascadeOnDelete();
            $table->string('metode_bayar', 50);
            $table->string('nama_penerima', 150);
            $table->string('nomor_penerima', 50);
            $table->decimal('jumlah', 12, 2);
            $table->string('status', 30)->default('berhasil');
            $table->string('referensi', 80)->unique();
            $table->timestamps();

            $table->index(['id_pengguna', 'created_at']);
            $table->index(['id_pengguna', 'status']);
        });
    }

    /**
     * Menghapus tabel transaksi top-up e-wallet.
     */
    public function down(): void
    {
        Schema::dropIfExists('top_up_ewallet');
    }
};
