<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    protected $connection = 'proyek3';

    public function up(): void
    {
        Schema::connection('proyek3')->create('audit_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('aksi'); $t->string('entitas'); $t->unsignedBigInteger('entitas_id');
            $t->jsonb('data_lama'); $t->jsonb('data_baru');
            $t->timestampTz('created_at');
            $t->index(['entitas','entitas_id']);
        });
    }

    public function down(): void
    {
        Schema::connection('proyek3')->dropIfExists('audit_log');
    }
};
