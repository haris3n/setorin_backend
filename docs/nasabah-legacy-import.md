# Nasabah lama Rumah Hijau

Keputusan pengguna: nasabah lama dilayani tanpa mobile, kontak kosong diperbolehkan,
saldo hanya transaksi baru. Sumber Excel: No., Nama, No HP, Alamat; tanpa email.
74 profil; 47 HP kosong; 46 alamat kosong. Pasangan nomor 15/40 dan 24/41 dikonfirmasi
orang berbeda, tidak digabung. Tidak ada password/email rekaan. QR UUID permanen.

Migrasi hanya backend: 2026_10_26_000003_support_legacy_customer_import.
Tabel users tetap dipakai agar relasi transaksi tidak perlu dipindahkan; email nullable,
indeks unik tetap berlaku untuk email terisi. Importer tidak memberi akses login.

```powershell
php artisan proyek3:import-nasabah "C:/xampp1/htdocs/rh-banksampah/resources/photos/petugas/Nasabah Rumah Hijau.xlsx"
# Setelah pratinjau disetujui:
php artisan proyek3:import-nasabah "C:/xampp1/htdocs/rh-banksampah/resources/photos/petugas/Nasabah Rumah Hijau.xlsx" --apply
php tests/legacy-import-check.php "C:/xampp1/htdocs/rh-banksampah/resources/photos/petugas/Nasabah Rumah Hijau.xlsx"
```

Impor aktual sudah dijalankan: 74 profil. Pengulangan file sama tidak menulis ulang.
Sumber sama dengan hash berbeda ditolak untuk rekonsiliasi manual; jangan mengganti
source untuk memasukkan revisi. Nomor urut hanya identitas baris dalam sumber,
bukan nomor anggota global. Kecocokan nama/HP dengan database menahan impor baru.
Semua write batch atomik. Tidak mengimpor saldo historis atau membuat mutasi palsu.

Batas: importer administratif CLI, belum halaman unggah/pratinjau Filament admin.
Sumber berbeda dengan identitas berubah belum bisa dideduplikasi secara pasti.
Harga rentang, perubahan kg jelantah, login baru dan penyelarasan UI belum bagian
delivery ini. File XLSX asli berisi data pribadi; jangan ikut dimasukkan ke commit.
