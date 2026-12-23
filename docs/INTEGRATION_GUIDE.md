# Integrasi dan pemasangan

## Pilih satu jalur instalasi

|Kondisi|Tindakan|
|---|---|
|Demo baru|Buat basis kosong dan impor hanya database/install_demo.sql. Isinya sama dengan database.sql, seed.sql dan demo_market.sql secara berurutan.|
|Sudah memakai skema lama dan seed, tanpa data pengguna|Cadangkan dahulu. Jika skema persis sama dan tabel operasional kosong, impor hanya demo_market.sql untuk latihan.|
|Sudah ada transaksi atau dummy lama|Pertahankan basis lama. Buat basis demo terpisah dan arahkan koneksi ke sana. ID demo sudah ditentukan sehingga tidak boleh digabung sembarangan.|
|Pemasangan bersih tanpa contoh|Impor database.sql lalu seed.sql. Buat admin melalui CLI dan daftarkan pengguna biasa di website.|

Gunakan InnoDB, utf8mb4 dan mesin dengan CHECK aktif. Skrip tidak memilih nama basis. Pilih database yang benar di phpMyAdmin sebelum impor. Jika muncul Duplicate entry, periksa apakah data referensi sudah pernah dimasukkan. Jangan menimpa data lama.

## Koneksi dan server

Konfigurasi dibaca dari config/local.php jika tersedia, lalu variabel SL_DSN, SL_USER dan SL_PASS atau nilai bawaan di config/database.php. Contoh format file lokal berikut memakai pengaturan XAMPP standar. Sesuaikan nilai dengan instalasimu dan jangan commit rahasia.

```php
<?php
return [
    'mysql:host=127.0.0.1;port=3306;dbname=secondlife;charset=utf8mb4',
    'root',
    ''
];
```

Jalankan perintah berikut di CMD dari folder proyek bila diperlukan. Perintah pertama membuat admin baru dan menampilkan sandi acak satu kali. Perintah kedua memeriksa referensi foto. Perintah ketiga merupakan alternatif server lokal bila Apache tidak dipakai. MySQL tetap harus aktif.

```bat
C:\xampp\php\php.exe tools\create_admin.php
C:\xampp\php\php.exe tools\media_audit.php
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
```

Untuk server alternatif buka http://127.0.0.1:8080/. Jangan menjalankan server PHP dari root proyek tanpa -t public. Untuk Apache lokal, pastikan .htaccess diizinkan. Coba buka /SecondLife_Interface/database/install_demo.sql melalui HTTP. Akses harus ditolak. Jika file dapat diunduh, hentikan akses jaringan dan arahkan document root langsung ke public.

## Aliran permintaan

1. public/index.php memulai sesi, memeriksa versi akun, memuat PDO dan memilih halaman. GET menyajikan HTML, media terotorisasi atau JSON polling.
2. app/layout.php dan modul app lainnya menyusun komponen. public/assets/app.js mengirim POST dengan token CSRF melalui Fetch. Unggah listing menggunakan XMLHttpRequest agar progres tersedia. Respons JSON berisi tujuan, pesan atau kesalahan.
3. app/write.php memvalidasi aksi. database/pdo/core.php dan actions.php menjalankan operasi sensitif dalam transaksi dengan penguncian baris dan slot unik. Identitas aktor berasal dari sesi. Waktu disimpan UTC dan ditampilkan WIB.
4. Chat aktif memeriksa pesan baru setiap lima detik berdasarkan ID. Daftar lama dimuat per 50 pesan. Lonceng mengikuti polling halaman, biasanya 30 detik dan lebih sering di chat. Polling berhenti saat tab tersembunyi. Panel tawaran terpisah dari bubble pesan.
5. Media tersimpan di storage. Nama file unggahan diacak, gambar divalidasi dan dikodekan ulang. Galeri memiliki satu sampai lima foto. Perubahan listing diperlakukan sebagai perubahan syarat dan dapat menutup proses yang belum disetujui. File lama dapat tetap diperlukan oleh snapshot transaksi.

## Pemecahan masalah

|Gejala|Pemeriksaan|
|---|---|
|Halaman 500 saat awal|Periksa nama database, port, kredensial, pdo_mysql dan hasil impor. Lihat log PHP atau Apache.|
|Sesi berubah saat masuk|Pastikan storage/sessions ada dan dapat ditulis, cookie diizinkan dan alamat konsisten antara localhost dan 127.0.0.1.|
|Unggah gagal|Aktifkan GD dan fileinfo, periksa php.ini Apache, batas total POST, ukuran tiap foto, dimensi dan izin tulis storage/photos. Restart Apache setelah mengubah php.ini.|
|Beranda kosong|Pemasangan bersih belum memiliki barang. Publikasikan barang atau gunakan basis latihan terpisah.|
|Dua tab selalu berganti akun|Gunakan profil browser berbeda atau jendela Samaran.|
|Foto demo tidak terlihat|Gunakan demo_market.sql melalui jalur demo yang benar dan pastikan storage/fixtures lengkap. dummy_data.sql adalah fixture pengujian SQL lama.|

## Hosting dan pemeliharaan

Gunakan hosting dengan PHP, database persisten dan ruang media. Arahkan document root ke public. Jika penyedia menggunakan folder web tetap, tempatkan isi public di sana dan letakkan app, config, database/pdo serta storage satu tingkat di atasnya sesuai jalur relatif. Buat folder photos dan sessions bila tidak ikut dipindahkan. Jangan beri izin tulis ke seluruh proyek. Siapkan HTTPS, verifikasi konfigurasi cookie dan TLS database jika koneksi jarak jauh. Gunakan akun aplikasi terpisah dengan hak minimum. Jangan unggah kredensial, sesi, dump, data demo atau skrip pengujian ke area publik.

Cadangkan database dan media pada titik waktu yang sama. Gunakan klien dump sesuai mesin, pulihkan ke basis terpisah dan jalankan database/test_queries.sql serta audit media. Audit hanya melaporkan kandidat file yatim berusia lebih dari sehari. Periksa kembali referensi aktif dan snapshot sebelum memindahkan atau menghapus file. Tidak ada pembersihan otomatis. Periksa kuota, beban polling dan log sebelum membuka akses umum.
