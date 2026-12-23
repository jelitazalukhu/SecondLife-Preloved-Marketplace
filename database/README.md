# SecondLife · Fondasi database v1

Acuan spesifikasi 6 Desember 2026. Paket berisi 15 tabel InnoDB, data referensi, contoh layanan PHP Native dan pengujian. Tidak ada halaman web, endpoint HTTP, akun produksi bawaan atau proses pembayaran. Baca [aturan dan asumsi](database_logic.md) sebelum membuat endpoint. Sebagian aturan wajib dijalankan oleh layanan PHP.

## Mulai di XAMPP

1. Ekstrak di luar htdocs. Jalankan MySQL dan Apache. Buka phpMyAdmin, periksa versi dengan `SELECT VERSION()`. Targetkan MariaDB 10.4+ atau MySQL 8.0.16+ dengan CHECK aktif. Versi yang benar-benar diuji tercantum di [laporan](testing_report.md).
2. Buat basis kosong `secondlife` dengan collation `utf8mb4_unicode_ci`. Pilih basis itu, buka Import, pilih **database.sql** lalu Go. Ulangi untuk **seed.sql**. Impor masing-masing sekali. DDL dapat melakukan commit otomatis. Jika gagal, periksa pesan pertama dan lanjutkan pada basis kosong terpisah setelah penyebabnya diperbaiki.
3. Jalankan **test_queries.sql**. Sesudah informasi server, semua hasil harus kosong. Pastikan foreign_key_checks bernilai 1. Seed berisi tujuh kategori dan tiga cara penyerahan. Buat akun admin pertama lewat skrip CLI privat menggunakan password_hash dan INSERT terparameterisasi ke users(display_name,email,password_hash,role) dengan role admin. Jangan buka pendaftaran admin publik.
4. Untuk demo buat basis kosong lain bernama **secondlife_test**. Ulangi dua impor lalu impor **dummy_data.sql**. Salin folder fixtures ke akar penyimpanan media uji sehingga fixtures/1.png dapat dibaca. Lihat [akun lokal](demo_accounts.md). Jangan kirim data demo ke produksi.

Alternatif Windows CMD dari folder paket, sesuaikan akun dan jalur XAMPP.

```bat
set PATH=C:\xampp\mysql\bin;C:\xampp\php;%PATH%
mysql -u root -p -e "CREATE DATABASE secondlife CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p secondlife < database.sql
mysql -u root -p secondlife < seed.sql
mysql -u root -p secondlife < test_queries.sql
```

## Integrasi

Aktifkan pdo_mysql pada PHP 8.1+ 64-bit. Atur variabel proses SL_DSN ke `mysql:host=127.0.0.1;port=3306;dbname=secondlife;charset=utf8mb4`, SL_USER ke akun aplikasi terbatas dan SL_PASS melalui konfigurasi privat server. Muat pdo/actions.php lalu panggil connectSL(). Koneksi menggunakan UTC dan prepared statement native. Konversi waktu ke Asia/Jakarta hanya untuk tampilan. Ambil ID aktor dari sesi tervalidasi pada setiap permintaan. Jangan mengekspos fungsi pembantu sebagai endpoint bebas.

- [ERD Mermaid](erd.md) dapat dibuka di pratinjau Markdown yang mendukung Mermaid. Buka [versi SVG](erd.svg) di browser dan perbesar untuk membaca seluruh atribut.
- [Kamus data](data_dictionary.md) menjelaskan tipe, constraint dan indeks. [Matriks kebutuhan](requirements_traceability.md) memetakan spesifikasi ke implementasi.
- [Aturan transaksi](database_logic.md) memuat transisi, notifikasi, pseudocode dan batas keamanan. [Contoh SQL](sample_queries.sql) berisi pola baca dan pembaruan status baca.
- [Pengujian](testing_report.md) menjelaskan cara menjalankan tes yang mengubah data demo. Gunakan salinan baru setiap putaran.

## Hosting PHP bersama

Buat basis dan akun melalui panel penyedia. Pilih nama yang diberikan saat impor, tanpa mengubah SQL karena skrip tidak memilih basis sendiri. Impor hanya skema dan seed. Ganti host, port, nama basis dan akun pada konfigurasi server. Gunakan TLS tervalidasi untuk koneksi jarak jauh. Periksa versi, CHECK, InnoDB, FULLTEXT, kuota media, batas request dan kemampuan polling pada paket aktual. Uji dua akun di staging. GitHub menyimpan kode saja.

Pisahkan akun migrasi dari akun aplikasi. Berikan SELECT, INSERT dan UPDATE seperlunya per tabel. DELETE hanya untuk bookmark dan relasi foto/metode yang bisa dilepas. Batasi admin_logs ke INSERT dan SELECT. Larang DDL dan akses berkas server untuk aplikasi. Rahasiakan konfigurasi, dump, log, sesi dan unggahan dari Git dan direktori publik. Aktifkan HTTPS dan nonaktifkan display_errors. Lindungi akses berkas privat lewat pemeriksaan izin server.

## Backup dan pemulihan

Hentikan sementara penulisan serta pembersihan media. Ekspor konsisten dengan perintah berikut atau Export SQL lengkap di phpMyAdmin. Salin media beserta daftar checksum pada titik waktu yang sama. Simpan terenkripsi di lokasi terpisah, batasi akses dan uji pemulihan berkala serta sebelum demo atau migrasi.

```bat
mysqldump -u backup -p --single-transaction --default-character-set=utf8mb4 secondlife > backup.sql
mysql -u restore_user -p secondlife_restore < backup.sql
mysql -u restore_user -p secondlife_restore < test_queries.sql
```

Buat secondlife_restore kosong terlebih dahulu. Gunakan klien dump yang sesuai dengan mesin. Pulihkan media ke direktori terpisah, cocokkan checksum, jumlah baris per tabel, sampul historis, login, hak akses dan satu alur reservasi di staging. Alihkan konfigurasi sesudah verifikasi. Pertahankan salinan sebelumnya untuk pemulihan balik. Jangan menimpa basis aktif saat mencoba restore.
