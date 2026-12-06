<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyelaraskan skema database SetorIn-Backend dengan PRD Proyek 3
     * agar kompatibel penuh dengan repo web petugas (rh-banksampah).
     */
    public function up(): void
    {
        // 1. Sesuaikan tabel `users` sesuai PRD Bagian 11 & kebutuhan rh-banksampah
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'no_hp')) {
                    $table->string('no_hp')->nullable()->after('email');
                }
                if (! Schema::hasColumn('users', 'aktif')) {
                    $table->boolean('aktif')->default(true)->after('status_akun');
                }
                if (! Schema::hasColumn('users', 'kode_qr')) {
                    $table->string('kode_qr')->nullable()->unique()->after('aktif');
                }
                if (! Schema::hasColumn('users', 'google_id')) {
                    $table->string('google_id')->nullable()->unique()->after('kode_qr');
                }
                if (! Schema::hasColumn('users', 'pin_hash')) {
                    $table->string('pin_hash')->nullable()->after('password');
                }
                if (! Schema::hasColumn('users', 'pin_gagal')) {
                    $table->unsignedInteger('pin_gagal')->default(0)->after('pin_hash');
                }
                if (! Schema::hasColumn('users', 'pin_terkunci_sampai')) {
                    $table->timestamp('pin_terkunci_sampai')->nullable()->after('pin_gagal');
                }
            });

            Schema::table('users', function (Blueprint $table) {
                $table->string('password')->nullable()->change();
            });
        }

        // Salin data pengguna lama (Proyek 2) ke `users` jika belum ada
        if (Schema::hasTable('pengguna') && Schema::hasTable('users')) {
            $penggunaRows = DB::table('pengguna')->get();
            foreach ($penggunaRows as $row) {
                $exists = DB::table('users')->where('email', $row->email)->exists();
                if (! $exists) {
                    DB::table('users')->insert([
                        'nama' => $row->nama,
                        'email' => $row->email,
                        'no_telepon' => $row->no_telepon ?? null,
                        'no_hp' => $row->no_telepon ?? null,
                        'alamat' => $row->alamat ?? null,
                        'role' => $row->role ?? 'nasabah',
                        'status_akun' => $row->status_akun ?? 'aktif',
                        'aktif' => ($row->status_akun ?? 'aktif') === 'aktif',
                        'password' => $row->password,
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                }
            }
        }

        // 2. Sesuaikan tabel `notifikasi` agar kompatibel dengan rh-banksampah & PRD
        if (Schema::hasTable('notifikasi')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE notifikasi DROP CONSTRAINT IF EXISTS notifikasi_tipe_check');
            }

            Schema::table('notifikasi', function (Blueprint $table) {
                if (! Schema::hasColumn('notifikasi', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete();
                }
                if (! Schema::hasColumn('notifikasi', 'isi')) {
                    $table->text('isi')->nullable()->after('judul');
                }
                if (! Schema::hasColumn('notifikasi', 'data')) {
                    $table->json('data')->nullable()->after('isi');
                }
                if (! Schema::hasColumn('notifikasi', 'dibaca_at')) {
                    $table->timestamp('dibaca_at')->nullable()->after('data');
                }
            });

            Schema::table('notifikasi', function (Blueprint $table) {
                if (Schema::hasColumn('notifikasi', 'id_pengguna')) {
                    $table->unsignedBigInteger('id_pengguna')->nullable()->change();
                }
                if (Schema::hasColumn('notifikasi', 'pesan')) {
                    $table->text('pesan')->nullable()->change();
                }
                $table->string('tipe')->default('sistem')->change();
            });
        }

        // 3. Tabel `jenis_sampah` (PRD Bagian 11 + rh-banksampah)
        if (! Schema::hasTable('jenis_sampah')) {
            Schema::create('jenis_sampah', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('kategori')->nullable();
                $table->string('satuan')->default('kg');
                $table->integer('harga_beli');
                $table->integer('harga_jual')->nullable();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        // 4. Tabel `riwayat_harga` (PRD Bagian 11)
        if (! Schema::hasTable('riwayat_harga')) {
            Schema::create('riwayat_harga', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah')->cascadeOnDelete();
                $table->integer('harga_beli_lama')->nullable();
                $table->integer('harga_beli_baru');
                $table->integer('harga_jual_lama')->nullable();
                $table->integer('harga_jual_baru')->nullable();
                $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 5. Tabel `saldo_nasabah` (PRD Bagian 11 + rh-banksampah)
        if (! Schema::hasTable('saldo_nasabah')) {
            Schema::create('saldo_nasabah', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->bigInteger('tersedia')->default(0);
                $table->bigInteger('ditahan')->default(0);
                $table->timestamps();
            });
        }

        // 6. Tabel `mutasi_saldo` (PRD Bagian 11 + SetoranService rh-banksampah)
        if (! Schema::hasTable('mutasi_saldo')) {
            Schema::create('mutasi_saldo', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('tipe');
                $table->bigInteger('jumlah');
                $table->bigInteger('tersedia_setelah');
                $table->bigInteger('ditahan_setelah')->default(0);
                $table->string('referensi_tipe')->nullable();
                $table->unsignedBigInteger('referensi_id')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }

        // 7. Tabel `otp_codes` (PRD Bagian 11)
        if (! Schema::hasTable('otp_codes')) {
            Schema::create('otp_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->string('email')->index();
                $table->string('tujuan');
                $table->string('kode_hash');
                $table->timestamp('kedaluwarsa');
                $table->unsignedInteger('percobaan')->default(0);
                $table->timestamp('digunakan_at')->nullable();
                $table->timestamps();
            });
        }

        // 8. Tabel `setoran` (PRD Bagian 11 + rh-banksampah)
        if (! Schema::hasTable('setoran')) {
            Schema::create('setoran', function (Blueprint $table) {
                $table->id();
                $table->string('kode')->unique();
                $table->foreignId('nasabah_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
                $table->string('status')->default('MENUNGGU_VERIFIKASI');
                $table->decimal('total_kg', 10, 2)->default(0);
                $table->decimal('total_liter', 10, 2)->default(0);
                $table->bigInteger('total_nilai')->default(0);
                $table->text('alasan_batal')->nullable();
                $table->timestamp('diverifikasi_at')->nullable();
                $table->timestamp('dibatalkan_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'diverifikasi_at']);
            });
        }

        // 9. Tabel `setoran_detail` (PRD Bagian 11 + rh-banksampah)
        if (! Schema::hasTable('setoran_detail')) {
            Schema::create('setoran_detail', function (Blueprint $table) {
                $table->id();
                $table->foreignId('setoran_id')->constrained('setoran')->cascadeOnDelete();
                $table->foreignId('jenis_sampah_id')->constrained('jenis_sampah');
                $table->string('nama_jenis');
                $table->string('satuan')->default('kg');
                $table->decimal('jumlah', 10, 2);
                $table->integer('harga_beli_snapshot');
                $table->integer('harga_jual_snapshot')->nullable();
                $table->bigInteger('subtotal');
                $table->timestamps();
            });
        }

        // 10. Tabel `tukar_saldo` (PRD Bagian 11)
        if (! Schema::hasTable('tukar_saldo')) {
            Schema::create('tukar_saldo', function (Blueprint $table) {
                $table->id();
                $table->string('kode')->unique();
                $table->foreignId('nasabah_id')->constrained('users')->cascadeOnDelete();
                $table->bigInteger('nominal');
                $table->string('jenis_tujuan');
                $table->string('nama_tujuan');
                $table->text('nomor_tujuan');
                $table->string('nama_pemilik');
                $table->string('status')->default('MENUNGGU');
                $table->text('alasan_penolakan')->nullable();
                $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diproses_at')->nullable();
                $table->string('payout_ref')->nullable();
                $table->timestamps();
            });
        }

        // 11. Tabel `tujuan_tersimpan` (PRD Bagian 11)
        if (! Schema::hasTable('tujuan_tersimpan')) {
            Schema::create('tujuan_tersimpan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('jenis');
                $table->string('nama');
                $table->text('nomor');
                $table->string('pemilik');
                $table->timestamps();
            });
        }

        // 12. Tabel `perangkat` (PRD Bagian 11)
        if (! Schema::hasTable('perangkat')) {
            Schema::create('perangkat', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('fcm_token')->unique();
                $table->string('platform')->default('android');
                $table->timestamp('last_seen')->nullable();
                $table->timestamps();
            });
        }

        // 13. Tabel `edukasi` (PRD Bagian 11)
        if (! Schema::hasTable('edukasi')) {
            Schema::create('edukasi', function (Blueprint $table) {
                $table->id();
                $table->string('judul');
                $table->string('kategori');
                $table->string('gambar_sampul')->nullable();
                $table->longText('isi');
                $table->string('video_url')->nullable();
                $table->string('status')->default('draft');
                $table->timestamp('terbit_at')->nullable();
                $table->foreignId('penulis_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        // 14. Tabel `jadwal_setor` (PRD Bagian 11 + JadwalSetorService rh-banksampah)
        if (! Schema::hasTable('jadwal_setor')) {
            Schema::create('jadwal_setor', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->index();
                $table->time('jam_buka');
                $table->time('jam_tutup');
                $table->text('catatan')->nullable();
                $table->boolean('aktif')->default(true);
                $table->boolean('ditutup_darurat')->default(false);
                $table->foreignId('dibuat_oleh')->constrained('users');
                $table->timestamps();
            });
        }

        // 15. Tabel `audit_log` (PRD Bagian 11 + rh-banksampah)
        if (! Schema::hasTable('audit_log')) {
            Schema::create('audit_log', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('aksi');
                $table->string('entitas');
                $table->unsignedBigInteger('entitas_id')->nullable();
                $table->json('data_lama')->nullable();
                $table->json('data_baru')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('jadwal_setor');
        Schema::dropIfExists('edukasi');
        Schema::dropIfExists('perangkat');
        Schema::dropIfExists('tujuan_tersimpan');
        Schema::dropIfExists('tukar_saldo');
        Schema::dropIfExists('setoran_detail');
        Schema::dropIfExists('setoran');
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('mutasi_saldo');
        Schema::dropIfExists('saldo_nasabah');
        Schema::dropIfExists('riwayat_harga');
        Schema::dropIfExists('jenis_sampah');
    }
};
