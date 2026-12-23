# Pemetaan antarmuka, layanan dan basis data

Semua RF berikut memakai database. RF-16 dan RF-18 yang disarankan pada spesifikasi ikut diimplementasikan. Lihat juga matriks database/requirements_traceability.md untuk AB, RNF dan skenario U.

|RF|Halaman dan aksi|Data utama|Pemeriksaan penting|
|---|---|---|---|
|01|register, login, keluar|users|Email unik, hash, sesi, status, role|
|02|settings, profile|users|Pemilik, sandi lama, versi sesi|
|03|sell, publikasi|items, item_photos, item_methods, categories|1–5 foto, metode, kategori aktif, harga positif|
|04|mine, edit, arsip, aktivasi|items, offers, transactions|Pemilik, revisi, penutupan proses terbuka|
|05|home, catalog|items, categories|Filter, urut, 20 hasil per halaman|
|06|item, galeri, penjual|item_photos, handover_methods, users|Visibilitas, stok tunggal|
|07|saved, bookmark|wishlists|Unik, larangan barang sendiri|
|08|chat, daftar dan ruang|conversations, messages|Peserta, cursor pesan, retry, status baca|
|09|chat, kartu tawaran|offers|Harga, versi, satu tawaran berlaku|
|10|chat, dialog Ambil Barang|transactions, offers, item_methods|Snapshot server, metode tersedia|
|11|chat atau transaction, persetujuan|items, transactions, notifications|Kunci barang, slot unik, tutup pesaing|
|12|chat atau transaction, selesaikan|transactions, items|Penjual dan reservasi bebas penahanan|
|13|Tarik, tolak, batalkan|transactions, admin_logs|Aktor, tahap, alasan, waktu|
|14|history, transaction|transactions, users|Hanya peserta, tab dan snapshot|
|15|profile publik|users, reviews, items, transactions|Proyeksi privat dibatasi, agregat aktual|
|16|Dialog ulasan, profile|reviews|Hanya completed, sekali per pemberi|
|17|notices, lonceng|notifications|Penerima, kunci peristiwa, izin tujuan|
|18|Dialog laporan, reports|reports|Satu sasaran, larangan diri sendiri, duplikat pending|
|19|admin dan tujuh tab|users, categories, items, reports, reviews, admin_logs|Role, alasan, log, tahan atau pulihkan|

Navigasi, form dan tampilan berada di app. public/index.php memeriksa sesi dan memilih rute. app/write.php memproses perubahan bersama layanan di database/pdo. public/assets/app.js menangani interaksi dan pembaruan berkala. Cakupan pemetaan tidak berarti semua kombinasi perilaku sudah diuji.
