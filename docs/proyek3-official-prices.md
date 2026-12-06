# Keputusan harga terbaru

Permintaan pengguna menggantikan rancangan rentang jelantah bersih dengan harga
tetap Rp6.000/kg. Tidak menambah kolom minimum/maksimum. Beli bersih Rp4.000/kg,
endapan Rp1.500/kg; jual endapan Rp2.500/kg. Semua master jenis sekarang kg.
Migrasi 000004 hanya memperbarui master, tidak menyentuh detail/histori/saldo.
Harga jual tetap lain mengikuti foto mitra: Emberan/Kaleng/Jerigen 2000, Duplex500,
Le Mineral1000, Kardus1700, HVS1500, Buku1000, Botol Bersih4000, Tutup2500,
Ringe2000. Kaca tidak diubah karena pemetaan Botol Kaca belum dikonfirmasi tegas.

Tanggal foto bukan tanggal efektif historis. Snapshot lama null/liter dipertahankan.
Item setoran baru mendapat kg dan harga baru; edit jumlah mempertahankan snapshot.
Rekap UI menyediakan rincian harga snapshot; XLSX menambahkan sheet rincian dan
total nilai. Harga snapshot kosong menyebabkan total estimasi tidak lengkap,
bukan dianggap nol. Semua angka uang dihitung/dibulatkan per detail.

Bukti: OfficialSalePriceTest PostgreSQL: 2.50kg bersih beli10000/jual15000/selisih5000,
angka XLSX numeric, perubahan master tidak mengubah snapshot, histori liter/null
tetap utuh saat edit. Suite petugas 8 tes/135 assertions dan tes concurrency lulus.
Login/UI lain di luar lingkup perubahan ini. Preview browser lama masih demo,
bukan sumber harga operasional; gunakan /petugas untuk harga resmi terbaru.
