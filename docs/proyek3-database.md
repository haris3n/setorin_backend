# PostgreSQL Proyek 3 — fondasi

Database baru terisolasi dari MySQL lama: Docker PostgreSQL 17 pada
127.0.0.1:55432, database setorin_proyek3. Compose menggunakan volume tersendiri.
Kredensial default hanya lokal; set P3_DB_PASSWORD sendiri untuk deployment.
Koneksi bernama `proyek3` ada di kedua repo; koneksi default/.env tidak diganti.

## Jalankan dari SetorIn-Backend

```powershell
docker compose -f compose.proyek3.yml up -d --wait
php -d extension=pdo_pgsql artisan migrate --database=proyek3 --path=database/proyek3-migrations --force
php -d extension=pdo_pgsql artisan db:seed --database=proyek3 --class=Proyek3CatalogSeeder --force
php -d extension=pdo_pgsql tests/proyek3-check.php
php -d extension=pdo_pgsql tests/proyek3-check.php C:/xampp1/htdocs/rh-banksampah
```

Driver PostgreSQL tersedia di XAMPP tetapi belum aktif secara default; opsi -d
mengaktifkannya hanya pada proses ini, tidak mengubah php.ini untuk latihan lama.
Jangan menjalankan migrasi Proyek 2 terhadap database ini. Migrasi khusus berada
di database/proyek3-migrations selama aplikasi lama masih berjalan paralel.
Repo petugas tidak menjalankan migrate. Seed ulang tidak menimpa harga admin.

## Cakupan

users, tabel role/permission kompatibel Spatie guard web, jenis_sampah,
saldo_nasabah, setoran, setoran_detail, mutasi_saldo, notifikasi.
Snapshot menyimpan nama/satuan/harga; jumlah decimal(12,2), rupiah bigint,
total_kg dan total_liter terpisah, harga jual nullable. Histori memakai FK restrict.
Constraint saldo nonnegatif, pembatalan wajib alasan/waktu, selesai wajib waktu,
dan referensi mutasi unik merupakan fondasi; bukan pengganti layanan transaksi.

Belum dibuat akun/password, panel login, model bersama, ledger service, row locks,
audit log, riwayat harga, atau skema F2. UI masih demo browser. Tahap berikutnya
adalah autentikasi petugas dan layanan setoran dengan transaksi/lock pada koneksi
proyek3, lalu mengganti sumber demo. Jangan mengarahkan model pengguna lama
(tabel pengguna) ke database baru (users) tanpa pemetaan yang sesuai.

## Bukti

Pemeriksaan runnable tests/proyek3-check.php memuat masing-masing aplikasi,
memeriksa katalog dan role bersama, mencoba saldo negatif/pembatalan tanpa alasan
melalui SQL nyata dan memastikan PostgreSQL menolak. Seluruh write di-rollback.
Ini belum menguji konkurensi atau ketepatan ledger; dibuktikan pada fase transaksi.
