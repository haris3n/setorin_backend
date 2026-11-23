<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicateRequests = DB::table('penarikan_saldo')
            ->select('id_pengguna')
            ->whereIn('status', ['pending', 'diproses'])
            ->groupBy('id_pengguna')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateRequests) {
            throw new RuntimeException('Ada nasabah dengan lebih dari satu permintaan tukar saldo aktif; data perlu direkonsiliasi sebelum migrasi.');
        }

        $pendingAmounts = DB::table('penarikan_saldo')
            ->select('id_saldo')
            ->selectRaw('SUM(jumlah_tarik) AS jumlah_tahan')
            ->where('status', 'pending')
            ->groupBy('id_saldo')
            ->get();

        foreach ($pendingAmounts as $pending) {
            $saldo = DB::table('saldo')->where('id', $pending->id_saldo)->first();

            if (! $saldo || (float) $saldo->jumlah_saldo < (float) $pending->jumlah_tahan) {
                throw new RuntimeException(
                    "Saldo tersedia tidak mencukupi untuk menahan semua permintaan pending pada saldo ID {$pending->id_saldo}."
                );
            }
        }

        Schema::table('saldo', function (Blueprint $table) {
            $table->decimal('jumlah_saldo_ditahan', 12, 2)->default(0)->after('jumlah_saldo');
        });

        Schema::table('penarikan_saldo', function (Blueprint $table) {
            $table->text('alasan_penolakan')->nullable()->after('status');
        });

        Schema::table('pengguna', function (Blueprint $table) {
            $table->rememberToken();
        });

        DB::transaction(function () use ($pendingAmounts) {
            foreach ($pendingAmounts as $pending) {
                DB::table('saldo')
                    ->where('id', $pending->id_saldo)
                    ->update([
                        'jumlah_saldo' => DB::raw('jumlah_saldo - ' . (float) $pending->jumlah_tahan),
                        'jumlah_saldo_ditahan' => (float) $pending->jumlah_tahan,
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('penarikan_saldo', function (Blueprint $table) {
            $table->dropColumn('alasan_penolakan');
        });

        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropRememberToken();
        });

        Schema::table('saldo', function (Blueprint $table) {
            $table->dropColumn('jumlah_saldo_ditahan');
        });
    }
};
