# SecondLife — catatan revisi final

## Cakupan perubahan
- Dashboard admin: 8 KPI dengan tautan menuju data terkait; filter periode 7/30 hari (WIB), grafik publikasi dan transaksi selesai per hari, tabel data harian, nilai kesepakatan transaksi selesai (bukan pendapatan platform), distribusi status transaksi, kategori dengan listing aktif terbanyak, dan antrean laporan. Semua query membaca database; tidak ada angka visual hardcoded. Status tanpa data tetap dapat dibaca, periode kosong memiliki empty state. Grafik menggunakan SVG dan CSS lokal, tanpa CDN.
- Katalog, wishlist, dan Barang Saya menggunakan komponen kartu yang sama: rasio gambar, tinggi dua baris judul, metadata, lokasi, dan susunan tombol diperbaiki. Judul/lokasi lengkap tersedia di detail produk. Perbaikan overflow teks, tabel admin, dan layout dashboard.
- Validasi backend: input scalar/UTF-8, batas panjang sesuai kolom dan batas operasional deskripsi (5000 karakter), pesan (4000), rincian laporan (2000); validasi bentuk array foto dan metode; key permintaan 32 hex; validasi rating dan kata sandi. Atribut maxlength frontend diselaraskan. Pemeriksaan hak edit sebelum upload dan ulang di dalam transaksi. Foto baru dibersihkan saat publikasi/profil gagal jika tidak direferensikan, tanpa menghapus snapshot historis; file lama dapat diaudit dengan tools/media_audit.php.
- Sesi: cookie terpisah per instalasi, timeout dua jam tanpa aktivitas halaman/aksi (polling/media tidak memperpanjang), penghapusan cookie saat logout, hanya cookie untuk ID sesi, pemeriksaan folder sesi, header privasi tambahan. Perubahan profil dikunci dalam transaksi, perubahan sandi memeriksa status akun aktif. Chat menampilkan kondisi hanya-baca jika lawan bicara ditangguhkan. Snapshot media untuk peserta tidak melewati pembatasan moderasi; akses media yang ditolak mengembalikan 404. Penyimpanan flash browser yang diblokir tidak menggagalkan navigasi setelah request berhasil.
- Skema database, seed dan alur reservasi utama tidak dirombak. Row locking, unique constraint, idempotency, CSRF, PDO prepared statements, hash password dan audit log yang telah ada dipertahankan.

## Verifikasi revisi
- Pemeriksaan sintaks seluruh file PHP menggunakan PHP CLI 8.4.24; JavaScript menggunakan Node `--check`.
- Pengujian browser menggunakan HTML yang dirender oleh fungsi PHP dashboard dan kartu katalog dengan PDO fixture, bukan koneksi database asli. Lebar 360, 390, 768, 1024, 1440 px: tidak ada overflow horizontal dokumen; delapan kartu dengan judul pendek/panjang memiliki tinggi seragam pada setiap lebar. Pengujian ini tidak menyatakan seluruh halaman atau integrasi lulus.
- Lingkungan revisi tidak menyediakan PDO MySQL, GD maupun server MySQL/MariaDB. Karena itu, import SQL, query dashboard pada database nyata, unggahan foto, login multiakun dan transaksi bersamaan belum diuji ulang. Laporan pengujian dan screenshot asli adalah bukti historis versi awal; jangan menggunakannya sebagai hasil pengujian baru tanpa menjalankan ulang.

## Uji penerimaan di XAMPP
1. Backup database dan media; ganti kode tanpa impor ulang SQL bila basis lama sudah tersedia. Login ulang sebagai admin dan pengguna.
2. Cek dashboard 7/30 hari; bandingkan jumlah dengan data aktual, buka KPI dan antrean laporan. Uji periode tanpa aktivitas.
3. Cek katalog dengan judul panjang dan pendek pada HP/desktop; buka wishlist dan Barang Saya.
4. Daftarkan akun, coba input yang melebihi batas, unggah foto valid/tidak valid, edit barang, arsip, dan cek foto yang sudah ada masih terlihat.
5. Dengan dua sesi berbeda, buka chat, coba penawaran, permintaan, persetujuan, pembatalan, penyelesaian dan ulasan. Uji dua pembeli untuk satu barang serta pengulangan klik. Periksa notifikasi dan riwayat.
6. Uji akses tanpa login, akun pihak ketiga terhadap room/transaksi, akun ditangguhkan, barang dimoderasi, CSRF salah, dan logout. Cek log Apache/PHP untuk error.
7. Sebelum hosting nyata, hapus/ganti akun demo, gunakan HTTPS, konfigurasi document root `public/`, kredensial database terpisah dengan hak minimum, dan uji ulang seluruh skenario. Revisi ini bukan audit penetrasi dan bukan jaminan keamanan produksi.
