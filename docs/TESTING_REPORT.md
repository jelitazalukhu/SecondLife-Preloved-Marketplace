# Verifikasi aplikasi SecondLife

Pengujian integrasi dilakukan pada 7 Desember 2026 di Linux menggunakan server PHP CLI 8.4.27, PDO MySQL, Chromium dan database lokal terisolasi. Data berasal dari install_demo.sql. Pengujian mengubah salinan latihan. Arsip distribusi berisi kondisi awal.

## Integrasi melalui browser

Alur berikut berhasil dijalankan pada MySQL Community 8.0.46 dan MariaDB 11.8.9 menggunakan sesi pengguna terpisah.

|Area|Hasil yang diamati|
|---|---|
|Instalasi|Skema dan data demo berhasil diimpor ke basis kosong pada kedua mesin.|
|Akun|Registrasi, masuk, keluar, perubahan bio dan unggahan avatar berjalan.|
|Katalog|Pencarian dengan batas harga mengembalikan listing uji yang sesuai. Bookmark tersimpan.|
|Publikasi|Dua foto diunggah dan diurutkan, listing diterbitkan, harga diedit, lalu barang diarsipkan dan diaktifkan kembali.|
|Percakapan|Pembeli membuka ruang, mengirim pesan dan mengajukan tawaran Rp160.000 atas tas Rp185.000. Penjual menerima tawaran.|
|Reservasi|Pembeli memilih penyerahan dan mengirim permintaan. Penjual menyetujui hingga status Sedang dipesan, kemudian menyelesaikan transaksi.|
|Riwayat dan ulasan|Harga Rp160.000 terlihat dalam riwayat. Pembeli dapat mengirim ulasan dan menandai semua notifikasi dibaca.|
|Pembatalan|Pembatalan reservasi lain oleh peserta dan pembatalan reservasi tertahan oleh admin berhasil dikirim dengan alasan.|
|Moderasi|Penambahan kategori, pelaporan, keputusan laporan, penyembunyian dan pemulihan barang berjalan.|
|Audit|Query integritas setelah alur tersebut tidak menghasilkan baris anomali pada kedua mesin.|

Selama pengujian ditemukan masalah lokasi penyimpanan sesi, daftar metode penyerahan yang kosong dan validasi angka yang bergantung pada ekstensi tambahan. Ketiganya diperbaiki sebelum pengulangan alur di kedua mesin.

## Hak akses dan validasi

Uji HTTP tambahan pada MariaDB menghasilkan 403 untuk akses ruang, polling, transaksi, edit, notifikasi dan tindakan persetujuan oleh pihak yang tidak berhak. Akses admin oleh pengguna, pembacaan chat oleh admin, upaya admin menyelesaikan transaksi, bookmark sendiri, laporan diri, token CSRF salah dan aksi setelah penangguhan juga ditolak. Profil dengan masukan tag script dikembalikan sebagai teks yang di-escape. File termoderasi dan percobaan traversal ditolak. ID barang yang tidak ditemukan menghasilkan 404. Pemeriksaan sintaks PHP dan referensi media demo selesai tanpa kesalahan.

Laporan database/testing_report.md mendokumentasikan pengujian lapisan SQL dan PDO sebelumnya, termasuk benturan dua persetujuan, pembatalan bersamaan dan rollback. Hasil tersebut terpisah dari uji antarmuka.

## Responsivitas

Chromium memeriksa lebar dokumen pada 29 kombinasi halaman dan akun untuk setiap ukuran berikut. Sampel mencakup halaman publik, hasil kosong, profil, jual dan edit, ruang pembeli dan penjual, transaksi, notifikasi serta tujuh tab admin.

|Lebar CSS|Tampilan diperiksa|Dokumen melebar di luar viewport|
|---|---:|---:|
|360 px|29|0|
|390 px|29|0|
|430 px|29|0|
|768 px|29|0|
|1024 px|29|0|
|1440 px|29|0|

Total 174 pemeriksaan lebar. Menu kategori dan navigasi admin sempit memang dapat digeser di dalam wadah. Pemeriksaan visual menemukan header chat sempit yang memecah nama dan harga. Tata letaknya kemudian diubah menjadi dua baris dan diperiksa kembali. Pengukuran lebar tidak menjamin semua kombinasi teks, dialog atau keyboard fisik bebas masalah.

|Halaman|Desktop|HP|
|---|---|---|
|Beranda|[1440](screens/beranda-1440.jpg)|[390](screens/beranda-390.jpg)|
|Detail|[1440](screens/detail-1440.jpg)|[390](screens/detail-390.jpg)|
|Jual|[1440](screens/jual-1440.jpg)|[390](screens/jual-390.jpg)|
|Chat|[1440](screens/chat-1440.jpg)|[390](screens/chat-390.jpg)|
|Riwayat|[1440](screens/riwayat-1440.jpg)|[390](screens/riwayat-390.jpg)|
|Admin|[1440](screens/admin-1440.jpg)|[390](screens/admin-390.jpg)|

## Asumsi dan batas pengujian

- Prototipe menggunakan database nyata dengan akun dan foto sintetis. Tidak ada sakelar role. Gunakan sesi berbeda untuk simulasi. Barang mewakili satu unit atau paket. Penjual mengonfirmasi pembayaran dan penyerahan di luar sistem.
- Satu penyimpanan edit dianggap perubahan utama. Sesi akun ditangguhkan diblokir. Permintaan bantuan saat tidak bisa masuk perlu disampaikan kepada pengelola di luar aplikasi. Peninjauan laporan dan sanksi merupakan dua tindakan admin terpisah.
- Gratis, Urgent Sale, notifikasi penurunan harga, PWA dan pemulihan sandi melalui email belum diaktifkan. Tidak tersedia pembayaran daring atau integrasi kurir.
- Daftar ruang, bookmark dan sebagian riwayat negosiasi dimuat untuk skala demo. Uji beban, pagination tambahan dan pemantauan media diperlukan sebelum skala besar.
- Belum diuji pada XAMPP Windows, Apache, phpMyAdmin, perangkat HP fisik, Safari atau hosting publik. Uji keyboard virtual, pembaca layar, koneksi terputus, file berbahaya, pemulihan media dan pengaturan izin server di lingkungan tujuan. Pemeriksaan akses di atas tidak menggantikan audit keamanan lengkap.
