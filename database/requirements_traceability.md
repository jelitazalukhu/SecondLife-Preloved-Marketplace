# Keterlacakan spesifikasi v1.0

Setiap baris menunjukkan lokasi aturan. Fungsi bernama merujuk contoh PDO. Kontrak, middleware, media dan UI perlu diwujudkan saat integrasi. Nomor uji numerik mengacu ke testing_report.md. Penjelasan constraint lengkap tersedia di data_dictionary.md.

## RF

|ID|Kebutuhan atau hasil yang diharapkan|Data, relasi dan aturan|Mekanisme dan verifikasi|
|---|---|---|---|
|RF-01|Registrasi, login, dan logout (inti)|users.email UNIQUE, password_hash, role, status, session_version|PHP registrasi, verifikasi hash, sesi dan logout. U-01|
|RF-02|Profil dan pengaturan akun (inti)|users.display_name, avatar_path, location, bio|Whitelist kolom sendiri, sandi lama dan pencabutan sesi. U-01|
|RF-03|Jual barang (inti)|items.seller_id dan category_id FK, item_photos(item_id,position_no) unik, item_methods unik|Kontrak publikasi atomik, CHECK harga dan posisi. U-02|
|RF-04|Barang Saya (inti)|items.revision, publication_status, offers.live_slot, transactions.room_slot|Pemilik, reprice dan invalidate. Arsip dan pemulihan mengikuti matriks. U-02|
|RF-05|Beranda, kategori dan pencarian (inti)|items.ft_search, published_at, price, location, item_condition, category_id|Query katalog dengan cursor dan filter publik. U-03|
|RF-06|Detail barang (inti)|items → users, categories, item_photos, item_methods → handover_methods|Detail dan profil dengan pemeriksaan visibilitas. U-03|
|RF-07|Wishlist / Barang Tersimpan (inti)|wishlists(user_id,item_id) UNIQUE → items|bookmark menolak pemilik, LEFT JOIN menyamarkan konten tersembunyi. U-03|
|RF-08|Percakapan (inti)|conversations(item_id,buyer_id) UNIQUE, messages.sender_id, read_at, request_key|openRoom dan sendText, kontrol peserta, polling ID, UNIQUE pengirim dan kunci. U-04|
|RF-09|Ajukan dan putuskan penawaran (inti)|offers.amount, listing_price, accepted_at, status, UNIQUE ruang dan live_slot|bid, answerBid, batas harga dan konfirmasi penggantian. U-05|
|RF-10|Permintaan ambil barang (inti)|transactions.offer_id, revision, final_price, method_id, request_key|requestItem, FK gabungan dan UNIQUE room_slot per ruang. U-06|
|RF-11|Persetujuan penjual (inti)|transactions.winner_slot, approved_at, items.sale_status|decide approve, UNIQUE per barang dan slot, invalidate, notice. U-06|
|RF-12|Serah terima dan penyelesaian (inti)|transactions.completed_at, items.sale_status|decide complete hanya penjual dan reserved tanpa hold. U-07|
|RF-13|Pembatalan (inti)|transactions.cancelled_by, cancel_reason, cancelled_at, held_at|CHECK kelengkapan, decide cancel, admin_cancel, reject atau withdraw. U-07|
|RF-14|Riwayat pembelian dan penjualan (inti)|transactions.buyer_id, seller_id, status, item_name, cover_path, final_price|Indeks kedua peserta, detail privat semua status. U-07|
|RF-15|Profil publik penjual (inti)|users.display_name, reviews.reviewed_id, transactions.seller_id|Profil dengan AVG dan COUNT terpisah agar JOIN tidak menggandakan hasil. U-08|
|RF-16|Rating dan ulasan (disarankan untuk v1)|reviews.transaction_id, reviewer_id, reviewed_id, rating, status|reviewSL, UNIQUE pasangan, CHECK 1–5, hanya completed. U-08|
|RF-17|Notifikasi dalam aplikasi (inti)|notifications.recipient_id, event_key, read_at dan FK tujuan eksklusif|notice dalam transaksi, filter sesi dan pemeriksaan ulang tujuan. U-08|
|RF-18|Laporkan barang atau pengguna (disarankan)|reports.reporter_id, item_id XOR user_id, reason, pending_slot|reportSL dan resolveSL, dua UNIQUE bersyarat, larangan laporan diri. U-09|
|RF-19|Dashboard dan manajemen admin (inti)|users.role, categories.status, items.restore_status, transactions.held_at, admin_logs.admin_id|moderate dan restoreSL, kontrak moderasi ulasan dan kategori, dashboard aktual. U-09|

## AB

|ID|Kebutuhan atau hasil yang diharapkan|Data, relasi dan aturan|Mekanisme dan verifikasi|
|---|---|---|---|
|AB-01|Pengguna hanya boleh mengelola barang miliknya, tidak boleh membeli atau menyimpan barang sendiri, dan tidak boleh menjual barang terlarang atau barang yang bukan haknya.|items.seller_id, wishlists.user_id, conversations.buyer_id|Bandingkan sesi dengan pemilik, verifikasi hak jual dan moderasi konten|
|AB-02|Status dan ketersediaan selalu diperiksa ulang di server saat memulai chat, mengajukan penawaran atau meminta reservasi; tampilan lama tidak boleh membuat transaksi ganda.|items.revision, sale_status, publication_status, users.status|Kunci dan baca ulang sebelum tindakan|
|AB-03|Menerima penawaran tidak berarti Sold atau Reserved. Beberapa pembeli dapat berdiskusi saat barang Available, tetapi hanya satu reservasi boleh disetujui.|offers.status, transactions.status|answerBid tidak mengunci penjualan, hanya decide approve membuat reservasi|
|AB-04|Status barang ditetapkan server; proses persetujuan harus atomik dan mencegah double booking, termasuk ketika dua permintaan diterima hampir bersamaan.|transactions(item_id,winner_slot) UNIQUE, items.sale_status|Kunci barang dan update kondisional dalam atomic|
|AB-05|Tidak ada checkout keranjang, ongkos kirim otomatis, bukti pembayaran wajib atau refund dalam aplikasi. Status Sold berarti penjual telah mengonfirmasi transaksi selesai, bukan bukti independen bahwa pembayaran benar-benar terjadi.|transactions.method_id, completed_at|Serah terima eksternal, tidak ada tabel pembayaran|
|AB-06|Notifikasi hanya dikirim kepada pihak yang berhak mengetahui peristiwa; pengulangan request tidak boleh menciptakan notifikasi transaksi ganda.|notifications(recipient_id,event_key) UNIQUE|Penerima dari relasi, cek izin saat membuka, cegah duplikasi|
|AB-07|Aksi admin harus divalidasi berdasarkan role di server dan tercatat. Admin tidak boleh menandai barang Sold sebagai pengganti penjual atau mengubah harga kesepakatan.|users.role, admin_logs dengan satu FK target|Admin aktif, alasan wajib, tidak memiliki aksi complete|
|AB-08|Relasi menggunakan foreign key; harga disimpan sebagai integer rupiah atau DECIMAL tanpa pecahan, bukan float. Waktu disimpan konsisten (misalnya UTC) dan ditampilkan WIB sesuai kebutuhan. Data historis tidak dihapus ketika barang diarsipkan. Status publikasi (Active, Archived, Moderated) terpisah dari status jual (Available, Reserved, Sold).|FK RESTRICT, DECIMAL(14,0), created_at, dua status items|UTC, arsip dan pemeliharaan snapshot|
|AB-09|Persetujuan reservasi menjalankan transaksi database dengan row lock barang (SELECT ... FOR UPDATE) atau update kondisional yang atomik, memvalidasi status dan menutup permintaan lain. Penyelesaian dan pembatalan juga atomik. Gunakan constraint yang sesuai dan/atau pemeriksaan terpusat agar maksimum satu transaksi Reserved per barang. Tidak mengandalkan pemeriksaan JavaScript.|transactions.winner_slot, room_slot, offers.live_slot|atomic dan decide, rollback menyeluruh, uji race.py|
|AB-10|Setiap API memeriksa sesi, status akun, kepemilikan atau keanggotaan room, dan status objek. Sistem tidak mempercayai harga, user_id, role atau status yang dikirim browser; data otoritatif diambil dari database. Transaksi berulang harus idempoten atau ditolak dengan aman.|users.session_version, conversations.buyer_id, items.seller_id, request_key|Middleware sesi wajib, parameter terikat dan otorisasi per objek|

## RNF

|ID|Kebutuhan atau hasil yang diharapkan|Data, relasi dan aturan|Mekanisme dan verifikasi|
|---|---|---|---|
|RNF-01|Responsif pada lebar layar 360 px hingga desktop; navigasi mudah, form berlabel, status terlihat tanpa bergantung pada warna.|items.sale_status dan publication_status, transactions.status|Tanggung jawab UI, uji 360 px, label dan navigasi|
|RNF-02|Pagination (usulan 20 barang/halaman); foto dikompresi, maks. 5 foto, batas unggah usulan 5 MB/foto sebelum kompresi; polling 5 detik hanya di room aktif dan 30 detik untuk notifikasi.|item_photos.position_no, messages(conversation_id,id), notifications.recipient_id|Kompresi server, pagination dan polling bersyarat|
|RNF-03|Hash password, session ID diregenerasi saat login, cookie aman (HttpOnly, SameSite, Secure pada HTTPS), CSRF untuk mutasi, escape output XSS, prepared statements, cek role/ownership di server.|users.password_hash, role, session_version dan FK peserta|Middleware autentikasi, CSRF, cookie, encoding dan PDO|
|RNF-04|Validasi MIME dan ukuran dengan server, nama file acak, larang eksekusi PHP pada upload, hapus metadata lokasi bila memungkinkan; tidak tampilkan alamat lengkap atau email.|users.avatar_path, location, item_photos.file_path, transactions.cover_path|Kontrol unggahan privat, EXIF dan proyeksi publik|
|RNF-05|Transaksi atomik, pesan error jelas, retry aman, log error tanpa rahasia, backup database/foto untuk demo. Rate limit login, pesan dan upload; kredensial tidak di-commit ke GitHub.|UNIQUE request_key sesuai lingkup, event_key per penerima, FK RESTRICT|Retry terbatas, log aman, rate limit, backup basis dan media|

## U

|ID|Kebutuhan atau hasil yang diharapkan|Data, relasi dan aturan|Mekanisme dan verifikasi|
|---|---|---|---|
|U-01|Daftar email unik, login benar, logout; email duplikat/kata sandi salah ditolak; pengguna tidak dapat membuka halaman admin.|RF-01–02, users.email dan role|Uji 1–2 serta sesi HTTP dan akses admin|
|U-02|Publikasi valid muncul; foto tidak sah atau field wajib kosong ditolak. Akun lain tidak bisa edit; Reserved tidak bisa diarsipkan.|RF-03–04, items dan item_photos|Uji 3 dan 12, lengkapi unggah dan arsip di browser|
|U-03|Cari dan filter cocok; hasil kosong jelas; wishlist tanpa chat, tidak menggandakan data, status Sold diperbarui.|RF-05–07, katalog dan wishlists|Uji 4–5 serta sample_queries, cek hasil kosong dan tampilan Sold|
|U-04|Dua akun bertukar pesan tanpa refresh manual; klik Tertarik berulang membuka room sama; akun ketiga tidak dapat membaca pesan.|RF-08, conversations dan messages|Uji 6–8, cek polling dan pembacaan lintas akun di HTTP|
|U-05|Penawaran ditolak lalu diterima; harga listing tetap; harga pas tidak dapat dinego; angka salah ditolak.|RF-09, offers dan items.price|Uji 9–12, ulangi penolakan lalu pengajuan baru di UI|
|U-06|Permintaan ambil tetap Available sampai penjual setuju. Dua persetujuan hampir bersamaan: hanya satu Reserved, yang lain ditutup.|RF-10–11, transactions dan notifications|Uji 13–15 serta rollback konflik notifikasi|
|U-07|Reserved diselesaikan penjual menjadi Sold; klik ulang aman. Pembatalan sebelum selesai kembali Available; transaksi Completed tidak bisa dibatalkan.|RF-12–14, transactions dan items|Uji 16–20 dan riwayat privat di HTTP|
|U-08|Profil tidak membocorkan email; ulasan hanya transaksi selesai dan sekali per pihak; notifikasi milik pengguna lain tidak dapat dibuka.|RF-15–17, users, reviews dan notifications|Uji 21–23, periksa proyeksi profil dan otorisasi endpoint|
|U-09|Laporan masuk antrean admin, moderasi menyembunyikan barang; akun nonadmin ditolak; riwayat tetap ada.|RF-18–19, reports, admin_logs, items|Uji 24–27, cek keputusan dan larangan akses nonadmin|
|U-10|Uji HP dan desktop, akses dua perangkat, input XSS/SQL injection dan CSRF, upload berbahaya, percobaan akses langsung, polling saat tab tidak aktif, backup dan restore.|RNF-01–05, seluruh relasi, media dan sesi|Uji 28–30 dan daftar integrasi manual dalam laporan|
