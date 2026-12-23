# SecondLife

**Give things a second chance.** Marketplace barang preloved untuk komunitas lokal. Proyek ini menjalankan antarmuka HTML, CSS dan JavaScript biasa dengan PHP Native, PDO dan MySQL atau MariaDB. Data demo masuk ke database dan semua perubahan tersimpan. Pembayaran serta serah terima dilakukan langsung oleh kedua pihak.

![Beranda desktop](docs/screens/beranda-1440.jpg)

## Versi final revisi — pemasangan pada instalasi lama

**Jangan impor ulang SQL jika database `secondlife` sudah ada dan berjalan.** Skema 15 tabel dan file SQL asli tidak diubah. Sebelum mengganti file aplikasi, backup database melalui phpMyAdmin → Export, lalu backup folder proyek yang sedang digunakan. Salin `config/local.php` (jika ada), pengaturan koneksi khusus, dan isi `storage/photos/` dari proyek lama ke folder versi ini. Jangan menghapus foto pengguna; file foto tidak berada di database. Ekstrak ZIP sampai folder `SecondLife_Interface` langsung berada di `htdocs`, tidak bersarang. Login ulang setelah mengganti versi (nama cookie sesi diperbarui). Folder `storage/sessions/` dan `storage/photos/` harus dapat ditulis. Jika baru memasang, ikuti petunjuk di bawah.

Lihat `docs/FINAL_REVISION.md` untuk perubahan dan batas pengujian revisi. Screenshot dan laporan pengujian awal di `docs/screens/` serta `docs/TESTING_REPORT.md` tetap merupakan arsip versi sebelum revisi, bukan bukti uji integrasi versi baru.

## Mulai di Windows dengan XAMPP

1. Ekstrak hingga file ini berada di `C:\xampp\htdocs\SecondLife_Interface\README.md`. Hindari folder ganda.
2. Gunakan PHP 8.1 atau lebih baru, 64-bit. Di XAMPP Control Panel buka Apache → Config → PHP (php.ini). Pastikan pdo_mysql, fileinfo dan gd aktif. Aktifkan exif bila tersedia untuk orientasi foto. Untuk lima foto, atur upload_max_filesize menjadi 6M, post_max_size menjadi 32M, max_file_uploads minimal 5 dan memory_limit minimal 256M. Simpan lalu jalankan atau restart Apache dan MySQL.
3. Buka [phpMyAdmin](http://localhost/phpmyadmin/). Buat database **secondlife** kosong dengan collation utf8mb4_unicode_ci. Kalau nama itu sudah dipakai, pilih nama baru dan sesuaikan konfigurasi. Jangan timpa proyek lama.
4. Pilih database tersebut, klik **Import**, lalu pilih **database/install_demo.sql**. Cukup impor satu file ini untuk demo baru. Isinya mencakup skema, referensi, enam akun dan enam belas barang. Jangan impor lagi file SQL lainnya ke basis yang sama.
5. Konfigurasi lokal bawaan menggunakan 127.0.0.1, port 3306, akun root tanpa sandi. Jika pengaturanmu berbeda, ikuti [panduan koneksi](docs/INTEGRATION_GUIDE.md). Pastikan storage/photos, storage/sessions dan storage dapat ditulis oleh PHP.
6. Buka [SecondLife](http://localhost/SecondLife_Interface/public/). Jika Apache memakai port lain, sesuaikan URL. Tidak perlu npm, Composer, internet untuk aset, atau proses build. Membuka index.php dengan klik ganda atau Live Server tidak menjalankan PHP.

## Akun khusus demo

Semua akun berikut memakai sandi **DemoLokal!26**. Jangan menggunakannya untuk publik.

|Peran|Email|Contoh penggunaan|
|---|---|---|
|Pembeli|bima@example.test|Simpan, chat, tawar dan ambil barang|
|Penjual|rani@example.test|Kelola barang, setujui atau batalkan permintaan|
|Pengguna lain|citra@example.test, deni@example.test, eka@example.test|Uji persaingan pembeli, privasi dan riwayat|
|Administrator|admin@example.test|Moderasi, laporan, kategori dan audit|

Buka Bima di Chrome biasa dan Rani di jendela Samaran. Gunakan browser lain untuk admin. Dua tab dalam sesi yang sama memakai akun yang sama. Pengguna umum bebas menjual dan membeli dengan akun yang sama.

Untuk demo lengkap, pilih **Tas bahu kulit cognac** dari akun Bima. Simpan, tekan Saya Tertarik, lalu tawar Rp160.000. Buka Pesan di akun Rani untuk menerima. Kembali ke Bima, tekan Ambil Barang dan pilih metode. Rani menyetujui permintaan sehingga status menjadi Sedang dipesan. Sesudah simulasi serah terima, selesaikan dan beri ulasan. Untuk mencoba pembatalan, gunakan reservasi Lampu meja yang sudah tersedia pada data awal.

## Isi paket

- `public/` berisi titik masuk dan aset lokal. `app/` berisi halaman, aturan akses dan pengolahan permintaan.
- `database/pdo/` berisi layanan transaksi yang dipakai langsung aplikasi. Jangan menghapus folder ini. Skema 15 tabel tetap sama dengan rancangan sebelumnya.
- `database/` juga menyertakan ERD, kamus data, aturan, pengujian SQL asli dan data khusus uji database. README di dalam folder tersebut khusus pengujian database terpisah. Untuk website gunakan panduan utama ini.
- `storage/` menyimpan media dan sesi. Foto demo sintetis hanya menggambarkan contoh produk. Ganti dengan foto barang asli sebelum penggunaan nyata.
- `tools/` menyediakan pembuatan admin dan pemeriksaan media lewat terminal.
- [Desain dan komponen](docs/DESIGN_SYSTEM.md) · [Arsitektur informasi dan halaman](docs/PAGE_INVENTORY.md) · [Alur pengguna](docs/USER_FLOW.md) · [Pemetaan RF](docs/REQUIREMENTS_TRACEABILITY.md) · [Integrasi dan hosting](docs/INTEGRATION_GUIDE.md) · [Hasil pengujian](docs/TESTING_REPORT.md) · [Screenshot](docs/screens/)

Untuk pemasangan tanpa data latihan, impor database/database.sql kemudian database/seed.sql ke basis kosong. Buat admin melalui tools/create_admin.php. Gunakan hanya public sebagai document root hosting dan simpan berkas lain di luar akses web. Jangan unggah paket demo ke hosting publik.
