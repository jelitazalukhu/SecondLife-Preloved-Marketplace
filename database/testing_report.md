# Laporan verifikasi · 6 Desember 2026

Pengujian dijalankan pada basis lokal terisolasi di Linux dengan PHP CLI 8.4.27, PDO MySQL, MySQL Community 8.0.46 dan MariaDB 11.8.9. Kedua mesin menjalankan skema, seed, dummy, contoh SELECT, audit, uji layanan dan dua proses bersamaan. Dump memakai klien masing-masing mesin. Hasil di bawah berlaku untuk lapisan yang disebutkan. Tidak ada pengujian browser, Apache, phpMyAdmin, XAMPP Windows, layanan email atau hosting nyata.

|No.|Skenario dan lapisan|Harapan|Aktual pada kedua mesin|Status|
|---|---|---|---|---|
|1|Impor kosong dan hash|Seluruh tabel dan akun demo sah|15 tabel, 6 hash lolos password_verify, 9 transaksi awal|Lulus|
|2|Email ganda SQL|Tolak variasi kapital|UNIQUE menolak perubahan ke email yang sudah ada|Lulus|
|3|Publikasi tidak valid SQL|Harga nol dan posisi enam ditolak|Kedua CHECK menolak. MIME, minimum satu foto dan formulir belum diuji|Sebagian|
|4|Bookmark ulang PDO|Tetap satu|Satu pasangan tersimpan|Lulus|
|5|Bookmark sendiri PDO|Tolak|Pemilik ditolak|Lulus|
|6|Buka ruang ulang PDO|ID sama|Dua pemanggilan menghasilkan ID sama|Lulus|
|7|Kirim oleh orang luar PDO|Tolak|Pengguna keenam ditolak|Lulus|
|8|Retry pesan PDO|Satu pesan dan notifikasi|ID sama, satu notifikasi|Lulus|
|9|Nominal tidak valid PDO|Tolak nol dan di atas harga|Keduanya ditolak|Lulus|
|10|Harga pas PDO|Tolak tawaran|Ditolak saat barang kembali tersedia|Lulus|
|11|Terima tawaran PDO|Harga dan status tetap|Rp76.000 diterima, katalog Rp100.000 dan available|Lulus|
|12|Edit harga PDO|Tutup proses lama, lindungi snapshot|Permintaan closed, tawaran superseded, snapshot Rp76.000|Lulus|
|13|Permintaan ganda PDO dan SQL|Retry mengembalikan ID lama, kunci baru tidak menggandakan|ID sama dan duplikat aktif ditolak|Lulus|
|14|Persetujuan paralel|Tepat satu pemenang|Satu commit dan satu penolakan per mesin, UNIQUE juga diuji langsung|Lulus|
|15|Penutupan pesaing PDO|Permintaan dan tawaran kalah gugur|Satu closed dan tawaran pesaing superseded|Lulus|
|16|Penyelesaian PDO|Barang sold|Sold, pesan pemenang diterima dan ruang kalah ditolak|Lulus|
|17|Pembatalan PDO|Available kembali|Lampu kembali available|Lulus|
|18|Selesai melawan batal|Satu keputusan konsisten|Pada putaran akhir pembatalan menang pada kedua mesin, hasil cancelled dan available. Putaran sebelumnya juga menghasilkan completed dan sold|Lulus|
|19|Ulangi transaksi selesai PDO|Tolak selesai dan batal|Kedua aksi ditolak|Lulus|
|20|Beli sold PDO|Tolak|Permintaan baru ditolak|Lulus|
|21|Ulasan sebelum selesai PDO|Tolak|Permintaan pending ditolak|Lulus|
|22|Ulasan ganda SQL melalui PDO|Tolak|UNIQUE menolak|Lulus|
|23|Akses notifikasi SQL|ID milik orang lain tidak ditemukan|Filter penerima mengembalikan nol baris. Sesi HTTP belum diuji|Sebagian|
|24|Laporan ganda SQL dan PDO|Tolak duplikat pending|Duplikat barang dan akun ditolak, keputusan kedua ditolak|Lulus|
|25|Suspensi PDO|Tutup permintaan, tahan reservasi|Closed, held_at terisi, penyelesaian ditolak. Pemulihan menunggu akun aktif|Lulus|
|26|Moderasi PDO|Sembunyikan dan simpan sejarah|Transaksi completed tetap ada, pembatalan admin tetap moderated|Lulus|
|27|Dashboard SQL|Jumlah dan nilai mengikuti completed|Pada titik pemeriksaan satu sold dan Rp100.000, query agregasi berjalan|Lulus|
|28|FK SQL|Tolak metode fiktif|FK menolak 9999, audit tidak menemukan anomali yang diperiksa|Lulus|
|29|Backup SQL|Pulihkan seluruh baris ke basis lain|Dump data terurut identik setelah restore pada masing-masing mesin. Pemulihan media server belum diuji|Lulus SQL|
|30|Kompatibilitas SQL|Kedua mesin menerima skrip|Impor dan query berjalan dengan pemeriksaan FK aktif pada dua versi di atas|Lulus lokal|

Uji tambahan menyuntikkan konflik UNIQUE pada notifikasi setelah pembaruan status. Rollback mempertahankan available, kedua permintaan pending_seller dan tawaran pesaing pending. Log ringkas putaran akhir tersedia di tests/results.txt. Tes paralel mengunci barang lewat koneksi pengendali, meluncurkan dua proses lalu melepas kunci. Urutan pemenang dapat berubah. Ini uji konflik terarah, bukan tolok ukur kapasitas atau pembuktian semua interleaving.

## Mengulang di Windows CMD

Gunakan basis **secondlife_test** kosong yang sudah diisi database.sql, seed.sql dan dummy_data.sql sesuai README. Jalankan dari folder paket. PHP CLI dengan pdo_mysql dan Python 3 harus ada di PATH. Gunakan akun lokal khusus uji dengan izin perubahan termasuk DELETE pada notifikasi untuk membersihkan konflik sintetis. Tetapkan SL_PASS secara privat di lingkungan proses jika akun memakai sandi. Jangan menaruh sandi dalam skrip.

```bat
set "SL_DSN=mysql:host=127.0.0.1;port=3306;dbname=secondlife_test;charset=utf8mb4"
set "SL_USER=secondlife_tester"
php tests\check.php
python tests\race.py
mysql -u secondlife_tester -p secondlife_test < test_queries.sql
```

Sesuaikan SL_USER dengan akun yang dibuat. Gunakan py bila itu nama peluncur Python. Jika PHP berada di luar PATH, isi PHP_CLI dengan path absolut php.exe untuk race.py. Jalankan race.py hanya setelah check.php selesai tanpa error. Kedua skrip mengubah data dan bergantung pada ID awal. Gunakan salinan bersih setiap pengulangan. Untuk phpMyAdmin tanpa terminal, jalankan sample_queries.sql dan test_queries.sql lewat Import. Uji paralel tetap memerlukan proses terpisah. Untuk uji 29 ikuti README, bandingkan ekspor data terurut tanpa komentar dan periksa media. Gunakan mysqldump untuk MySQL dan mariadb-dump untuk MariaDB. Pada percobaan silang, klien MariaDB menghasilkan nilai eksplisit untuk kolom otomatis yang ditolak MySQL. Jangan menganggap dump lintas mesin langsung kompatibel.

## Uji penerimaan yang masih harus dilakukan saat ada aplikasi

1. Jalankan U-01 sampai U-10 di matriks dengan dua browser dan pihak ketiga. Periksa login gagal, logout, pencabutan sesi saat suspensi, CSRF, akses admin, manipulasi ID, role, harga, status dan URL media.
2. Uji input XSS dan SQL injection pada profil, pencarian, chat serta laporan. Pastikan teks aman dan ruang, notifikasi, snapshot serta laporan privat tetap terlindungi.
3. Uji unggahan palsu, nol dan enam foto, EXIF, kegagalan disk, rollback, berkas yatim, penggantian sampul dan pemulihan snapshot dari backup. Jangan publikasikan data parsial.
4. Periksa layar 360 px dan desktop, label status, pencarian kosong, pagination stabil, polling berhenti saat tab tersembunyi, kirim ulang saat jaringan putus, status baca dan pembatasan laju.
5. Uji pengarsipan, pemulihan, kategori nonaktif, penyembunyian ulasan dan perubahan rating. Verifikasi notifikasi tiap transisi dan pembatasan akses sesudah moderasi. Ukur EXPLAIN dan beban polling dengan data representatif di staging.

## Konsistensi dokumen

Pemeriksaan akhir mencocokkan nama dan urutan 151 kolom pada 15 tabel antara SQL, ERD dan kamus data. Skema memuat 44 deklarasi FK termasuk tiga FK gabungan yang memperketat relasi transaksi. Mermaid 11 berhasil memproses dan merender diagram. Matriks mencakup 19 RF, 10 AB, 5 RNF dan 10 skenario U. Keterlacakan menunjukkan dukungan desain, bukan kelulusan pengujian antarmuka.
