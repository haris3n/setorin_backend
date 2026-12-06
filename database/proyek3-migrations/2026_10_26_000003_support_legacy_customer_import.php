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
        DB::connection('proyek3')->statement('ALTER TABLE users ALTER COLUMN email DROP NOT NULL');
        Schema::connection('proyek3')->create('nasabah_import', function (Blueprint $t) {
            $t->id();
            $t->string('source_key')->unique();
            $t->string('file_hash', 64)->unique();
            $t->unsignedInteger('row_count');
            $t->timestampTz('created_at');
        });
        Schema::connection('proyek3')->create('nasabah_import_rows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('import_id')->constrained('nasabah_import')->restrictOnDelete();
            $t->unsignedInteger('source_number');
            $t->unsignedInteger('sheet_row');
            $t->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $t->unique(['import_id', 'source_number']);
        });
    }

    public function down(): void
    {
        // Do not erase imported identities or invent emails to permit rollback.
        if (DB::connection('proyek3')->table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Imported profiles have no email; preserve data and use a forward migration.');
        }
        Schema::connection('proyek3')->dropIfExists('nasabah_import_rows');
        Schema::connection('proyek3')->dropIfExists('nasabah_import');
        DB::connection('proyek3')->statement('ALTER TABLE users ALTER COLUMN email SET NOT NULL');
    }
};
