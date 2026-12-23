# Keputusan desain dan kontrak layanan

## Model dan batas jaminan

Satu listing adalah satu unit atau paket. Penjual dan pembeli memakai users yang sama. Pemilik dan peserta ruang permanen. Pengunjung tidak mempunyai baris akun. Satu transaksi mencakup permintaan hingga hasil akhir agar persetujuan tidak perlu menyalin permintaan ke tabel lain. Jadwal, pembayaran dan serah terima dibahas di chat dan dilakukan langsung. Sold hanya mencatat pernyataan penjual. Tidak ada stok, timer, checkout gabungan, refund atau pelacakan pembayaran.

Model mengikuti 3NF untuk data operasional. Referensi kategori, metode, foto dan relasi banyak ke banyak dipisah. Penjual ruang diperoleh dari items. Pengecualian terkontrol berikut menjaga integritas dan sejarah.

- transactions menyimpan peserta dan barang untuk indeks riwayat serta pemenang. FK gabungan memastikan ruang, pembeli, barang, penjual dan sumber tawaran cocok. Nama, sampul, versi, harga final dan metode dibekukan sejak permintaan. Kode dan makna metode tetap permanen. Bila makna berubah, buat metode baru. Jangan mengikat transaksi lama ke pilihan item_methods yang bisa berubah.
- Harga katalog adalah harga publik terkini. offers.listing_price menyimpan angka saat menawar. accepted_at mempertahankan bukti penerimaan meski status kemudian superseded. Tidak ada penimpaan harga final. Statistik dihitung saat baca. Nilai tanpa ulasan menghasilkan NULL.
- sale_status mempercepat katalog dan harus berubah bersama transaksi. publication_status mengatur visibilitas secara independen. restore_status mempertahankan arsip saat moderasi. held_at dan hold_reason menahan reservasi tanpa membuat status transaksi baru. Riwayat tahan dan lepas ada di admin_logs.
- ENUM digunakan untuk himpunan kecil yang stabil. Penambahan status memerlukan migrasi dan pembaruan matriks. Tipe notifikasi serta aksi lebih fleksibel sehingga memakai kode teks dari daftar izin server. Setiap notifikasi dan log menunjuk tepat satu objek melalui FK nyata. reports menunjuk tepat satu akun atau barang. Tidak ada penghapusan berantai.
- Semua slot dihitung mesin. CASE menghasilkan 1 ketika aktif dan NULL selebihnya. UNIQUE mengizinkan banyak NULL. Pasangan room + live_slot membatasi satu pending **atau** accepted yang belum digantikan. Pasangan ruang + room_slot membatasi satu permintaan terbuka. Pasangan barang + winner_slot mempertahankan kunci sejak reserved sampai completed. Pembatalan membebaskan slot. Laporan pending unik menurut pelapor, sasaran dan alasan, sekalipun keterangan berbeda. Skema tidak membutuhkan trigger, event scheduler atau hak membuat routine.

**Batas penting.** CHECK menguji satu keadaan baris. Ia tidak membandingkan OLD dan NEW atau membaca tabel tetangga. SQL langsung dengan hak tulis masih bisa melanggar alur, misalnya mengganti harga historis, membuat listing tanpa foto atau mengubah available menjadi sold. Wajib gunakan satu lapisan layanan dengan daftar aksi tertutup. Jangan sediakan endpoint UPDATE generik. Batasi hak UPDATE kolom historis jika panel hosting mendukungnya. Jalankan audit baca berkala. Berkas PDO adalah contoh yang dapat dijalankan untuk operasi kritis. Bagian bertanda kontrak tetap perlu diimplementasikan saat membangun aplikasi.

## Matriks transisi

Setiap baris mensyaratkan sesi dan hak akses yang benar. Jika syarat gagal, objek hilang, versi berubah, harga berbeda atau jumlah baris tidak sesuai, rollback seluruh aksi termasuk notifikasi. Perubahan di luar tabel ini ditolak. B = pembeli, P = penjual, A = admin aktif, S = layanan dalam transaksi pemicu. “Keduanya” berarti B dan P ruang terkait.

|Asal → tujuan|Aktor dan syarat tambahan|Perubahan terkait|Penerima dan kejadian|Tolak khusus|
|---|---|---|---|---|
|Baru → available + active|P, kategori aktif, data dan media lengkap|items, galeri, metode|Konfirmasi UI P|Foto gagal, kepemilikan tidak sah|
|available → available, edit utama|P pemilik, cocok revision|Naikkan revision, tutup pending_seller dan gugurkan tawaran berlaku|Keduanya, perubahan syarat|Reserved, sold atau moderated|
|active → archived|P, available, konfirmasi|Tutup dan gugurkan seperti edit, naikkan versi|Keduanya jika terdampak|Barang terkunci|
|archived → active|P, available, validasi publikasi ulang|Naikkan versi, pertahankan waktu pertama|Konfirmasi P|Moderasi atau kategori belum layak|
|Baru → pending tawaran|B, available aktif, nego, nominal bulat 1 sampai harga|Simpan revision dan listing_price|P, tawaran baru|Ada permintaan aktif|
|pending/accepted → superseded|B konfirmasi penggantian atau S saat edit, arsip, moderasi, kalah, batal atau ambil harga katalog saat pending|Simpan sebab dan accepted_at lama, buat tawaran baru bila diminta|Keduanya, gugur|Penggantian tanpa ID lama cocok atau sedang menunggu penjual|
|pending → accepted|P, syarat masih berlaku|accepted_at, tanpa perubahan listing|B, diterima|Versi basi atau harga pas|
|pending → rejected / withdrawn|P menolak / B menarik|updated_at, slot bebas|Lawan, keputusan|Sudah diputus|
|Baru → pending_seller|B konfirmasi metode dan harga yang ditampilkan|Snapshot server, tutup pending tawaran, barang tetap available|P, permintaan baru|Duplikat aktif, metode hilang atau ringkasan basi|
|pending_seller → rejected / withdrawn|P menolak / B menarik|Slot bebas, updated_at, tetap available|Keduanya, keputusan|Sudah disetujui|
|pending_seller → closed|S ketika kalah, syarat berubah, arsip atau moderasi|closed_reason dan updated_at|Keduanya, ditutup|Permintaan terminal|
|pending_seller → reserved, available → reserved|P, syarat diperiksa lagi|approved_at, tutup pesaing dan gugurkan kesepakatan mereka|Keduanya, reservasi. Pesaing mendapat keputusan sendiri. Wishlist menerima status|Pemenang sudah ada|
|reserved → completed, reserved → sold|P mengonfirmasi serah terima dan pembayaran|completed_at, hak ulasan terbuka|Keduanya dan wishlist|Ditahan, aktor admin atau pembeli, sudah terminal|
|reserved → cancelled, reserved → available|B/P jika bebas, A hanya ketika ditahan, alasan wajib|cancelled_by, cancelled_at, cancel_reason, kosongkan hold, gugurkan kesepakatan tersisa, log A bila relevan|Keduanya, batal. Wishlist jika publik|Selesai, alasan kosong atau aktor tidak berhak|
|active → suspended pada akun|A dengan alasan|Naikkan session_version, sembunyikan listing pemilik, tutup aktivitas akun terkait, tahan reservasi|Akun dan peserta terdampak, tanpa identitas pelapor|Target admin atau sudah ditangguhkan|
|suspended → active|A setelah tinjau|Cabut sesi lama lagi, tinjau listing terpisah|Pemilik akun|Tanpa alasan|
|active/archived → moderated|A atau dampak suspensi|Simpan restore_status, tutup aktivitas, tahan reserved, pertahankan sold|Pemilik dan peserta, moderasi atau tahan|Pemilik mencoba membuka blokir|
|reserved bebas → ditahan|S saat moderasi|held_at, hold_reason, tetap reserved dan tersembunyi|Keduanya, ditahan|Tidak ada reservasi|
|moderated → restore_status, tahan → bebas bila masih reserved|A menilai aman dan semua pihak aktif|Pulihkan visibilitas sebelumnya, kosongkan hold, log pemulihan|Pemilik dan peserta, dipulihkan|Akun masih ditangguhkan|
|Kategori baru/active/inactive → active/inactive|A tambah, ubah nama atau nonaktifkan|Pertahankan FK lama|Konfirmasi A|Nama ganda|
|Baru → visible ulasan|B/P transaksi completed, lawan sebagai penerima|Bintang 1–5, komentar opsional|Penerima, ulasan baru|Duplikat, diri sendiri, belum selesai|
|visible ↔ hidden ulasan|A dengan alasan|Keluarkan/masukkan kembali dalam AVG dan COUNT|Pemberi, keputusan moderasi|Aktor penerima tanpa hak|
|Baru → pending laporan|Pengguna atas objek yang boleh dilihat|Sasaran tunggal, detail wajib untuk other|Pelapor melihat antrean pribadi|Diri sendiri, barang sendiri atau duplikat|
|pending → resolved / dismissed|A dengan catatan|admin_id, resolution, resolved_at dan log|Pelapor, keputusan aman|Sudah ditutup|
|Belum dibaca → dibaca|Penerima pesan atau notifikasi|read_at hanya bila NULL|Perbarui indikator|Bukan penerima|

Setiap tindakan A wajib memasukkan admin_logs dengan alasan, target, aktor dan waktu dalam transaksi yang sama. Untuk tindakan majemuk, catat tiap objek. Jika menutup laporan sekaligus memberi sanksi, gabungkan isi operasi di satu atomic tanpa transaksi bersarang, atau simpan sebagai dua keputusan terpisah yang terdokumentasi. Catatan internal tidak dikirim mentah ke pengguna. Admin tidak membaca semua chat. Bukti v1 berasal dari keterangan pelapor.

## Urutan atomik dan keputusan saat spesifikasi ambigu

1. Endpoint menerima niat, ID objek, versi ringkasan dan kunci percobaan stabil. Identitas, status, harga dan penerima ditentukan ulang di server. Periksa format rupiah sebelum casting agar desimal tidak dibulatkan. Gunakan angka 1–14 digit positif. Batasi request_key ke UUID acak ASCII tanpa spasi. Simpan kunci yang sama ketika retry.
2. PDO beginTransaction setara START TRANSACTION. Kunci items dengan SELECT FOR UPDATE sebelum menulis ruang atau transaksi. Baca ulang dengan locking read, termasuk akun, metode, harga dan status. Semua penulis terkait harus mengikuti protokol ini. Proses massal mengurutkan ID. Suspensi mengunci akun sebelum menyisir listing dan ruang. Jika terjadi deadlock, timeout atau perubahan baris bersamaan, rollback lalu ulang seluruh transaksi secara terbatas dengan jeda acak. Setelah batas, kembalikan konflik yang bisa dicoba ulang.
3. requestItem menghitung harga accepted yang berlaku atau harga katalog jika tidak ada. Cocokkan revision dan ID tawaran dengan ringkasan pembeli. Kesepakatan yang sama boleh dipakai lagi sesudah penolakan atau penarikan selama syarat tetap. Untuk menawar ulang pembeli wajib menarik permintaan dahulu. Perubahan nama, deskripsi kondisi, minus, harga, nego, metode, lokasi atau foto diperlakukan sebagai perubahan utama. Gunakan pola reprice dan invalidate pada perubahan itu. Jangan mengubah penawaran lama menjadi angka baru.
4. decide mengunci barang dan permintaan, memvalidasi aktor, memperbarui status, menutup pesaing dan menulis notifikasi sebelum commit. Dua persetujuan bersaing pada baris yang sama. Yang kalah membaca status baru atau terkena UNIQUE. Tampilkan “Barang sudah dipesan” jika sesuai. Penyelesaian dan pembatalan juga menggunakan kunci itu. Status terminal tidak dibuka ulang. Kesepakatan pemenang yang sudah dipakai tetap merupakan bukti historis. Setelah batal harus membuat permintaan baru.
5. Satu event_key per objek, aksi dan kejadian. Untuk peristiwa berulang sertakan ID transaksi, log atau revisi. UNIQUE per penerima mencegah duplikasi. Jika respons hilang, cari hasil lama di bawah otorisasi yang sama dan cocokkan payload, atau tolak aman. Jangan mengirim efek eksternal sebelum commit. Bila terjadi kesalahan, rollback dan catat kode teknis tanpa isi privat.
6. Saat pembeli ditangguhkan, hanya kegiatannya pada barang pihak lain yang ditutup. Jika ia pemenang, barang itu ikut dimoderasi. Reservasi tertahan hanya dapat dibatalkan admin atas permintaan atau peninjauan beralasan. Kedua pihak dapat meminta bantuan lewat laporan barang/akun lawan dengan nomor transaksi di keterangan atau kanal bantuan bila akun diblokir. Sediakan akses riwayat terbatas dengan verifikasi identitas untuk akun ditangguhkan tanpa membuka mutasi atau sesi normal. Sesudah pembatalan admin, barang tetap moderated sampai dipulihkan secara eksplisit. Tidak ada pemulihan otomatis permintaan lama.
7. Kategori nonaktif dilarang untuk publikasi baru atau perpindahan kategori. Listing lama tetap tercatat dan dapat tetap terlihat selama aktif. Saat publikasi ulang minta pemilik memilih kategori aktif. Sold hanya bisa diterbitkan sebagai barang berbeda melalui listing baru jika memang ada unit lain.

## Kontrak endpoint lain

- Registrasi memerlukan nama, email tervalidasi dan dinormalisasi, sandi minimal delapan karakter dan konfirmasi cocok. Batasi panjang sesuai algoritme hash tanpa pemotongan diam-diam. Gunakan password_hash, password_verify dan password_needs_rehash. Role pendaftaran selalu user. Login gagal memberi pesan umum. Perubahan sandi memerlukan sandi lama dan kenaikan session_version. Logout hancurkan sesi dan cookie. Profil publik tidak memuat email, hash, alamat rumah, catatan internal atau riwayat pribadi.
- Publikasi memeriksa kategori aktif, lokasi profil dan barang, kepemilikan sah, barang layak dan tidak terlarang, seluruh kolom wajib, minus eksplisit, kondisi, setidaknya satu metode dan 1–5 foto. Pertahankan input aman jika gagal. Arsip membutuhkan konfirmasi. Pemilik tidak boleh diganti. Penghapusan wishlist menggunakan DELETE terikat user_id sesi dan item_id. Simpan hanya available atau reserved yang terlihat. Saat tersembunyi, tampilkan keterangan tanpa isi. Sold bisa dibuka oleh pihak terkait atau penyimpan jika tidak diblokir.
- Room permanen. Saat available aktif kedua peserta dapat menulis. Saat reserved atau sold hanya ruang pemenang dapat menulis. Saat arsip, moderasi atau hold semua hanya baca. Setelah batal dan publik kembali, ruang lain dapat digunakan lagi. Lindungi juga header, lampiran, daftar, tanda baca dan polling. Untuk riwayat transaksi privat tampilkan snapshot hanya kepada peserta dan batasi konten termoderasi.
- Notifikasi menggunakan tujuan FK tunggal. Petakan tipe ke rute internal tetap. Periksa izin lagi saat dibuka, tampilkan keterangan jika akses hilang. Tandai satu atau semua hanya untuk recipient_id sesi. Gunakan hitung ulang dan muat ulang halaman teratas untuk polling notifikasi lintas barang karena commit antarbarang dapat berbeda urutan ID. Untuk pesan, kunci barang menserialkan kiriman dalam satu ruang. Simpan cursor per ruang sesudah semua baris ditampilkan, lanjutkan batch bila penuh. Perbarui tanda baca pesan lama terpisah. Tangani gagal kirim dengan tombol ulang.
- Pendaftaran laporan harus memeriksa hak melihat sasaran sebelum reportSL. Untuk mengambil tugas tinjau, kunci laporan pending, isi admin_id dan log. Untuk moderasi ulasan atau kategori, kunci sasaran dan akun admin, validasi transisi, update kondisional, log, kirim notifikasi bila relevan, commit. Koreksi ulasan oleh penerima tidak diizinkan.

## Foto dan pemulihan berkas

Validasi server melalui finfo, decode nyata JPEG/PNG/WebP, batas usulan 5 MB per foto dan batas dimensi/piksel. Enkode ulang, hapus EXIF lokasi, kompres dan beri nama acak tetap. Simpan di luar web root, larang eksekusi dan traversal. Terapkan juga untuk avatar. Jangan menimpa path lama karena bisa dirujuk snapshot.

```text
validasi dan tulis seluruh file ke staging privat
mulai transaksi, kunci barang bila edit, akun serta kategori dan periksa versi
pindahkan file baru ke nama final unik pada volume yang sama
simpan listing, metode dan galeri berurutan 1..N dalam transaksi yang sama
pastikan posisi 1 ada, jumlah 1..5, semua file dapat dibaca dan metode tidak kosong
jika edit utama, naikkan revision dan panggil invalidate
commit, baru jadwalkan pemeriksaan file lama
jika gagal, rollback dan bersihkan staging
jika hasil commit tidak pasti, periksa ulang referensi sebelum membuang file
```

Saat menyusun ulang boleh mengganti seluruh baris galeri di bawah kunci yang sama. Tidak ada FK historis ke ID foto yang dapat berubah. Pembersih berkala atau manual membandingkan path dengan item_photos.file_path, users.avatar_path dan transactions.cover_path. Karantina hanya berkas tak dirujuk yang melewati masa tenggang unggahan. Periksa lagi sebelum menghapus. Laporkan referensi rusak dan pulihkan dari backup. Posisi unik dan CHECK membatasi maksimum lima. Minimum satu dan urutan tanpa celah wajib diverifikasi sebelum commit.

## Keamanan dan kinerja

Server memeriksa sesi, session_version, status, role, kepemilikan, peserta, target dan transisi pada setiap API termasuk Fetch. Periksa kembali versi sesi di dalam transaksi sensitif ketika mengunci akun. Regenerasi ID sesi setelah login. Aktifkan strict mode sesi PHP, HttpOnly, SameSite dan Secure di HTTPS. Gunakan token CSRF tervalidasi pada mutasi, larang mutasi GET, batasi percobaan login per IP dan akun serta pesan dan unggahan per pengguna di server atau penyimpanan penghitung privat. Bind nilai PDO, pilih nama kolom dan arah urut dari daftar izin. Escape HTML menurut konteks, gunakan textContent untuk teks chat. Jangan mengirim detail SQL atau mengandalkan tombol tersembunyi untuk IDOR. Frontend menangani validasi awal, konfirmasi, label status tekstual, navigasi 360 px sampai desktop dan pesan kosong atau gagal. Server menangani keputusan akhir, TLS, izin berkas, log terbatas dan backup.

Indeks email unik melayani login. Katalog memakai awalan status, kategori, lokasi, kondisi atau harga sesuai filter dan pasangan waktu/ID untuk halaman berikut. FULLTEXT membantu kata terindeks, LIKE untuk potongan atau kata pendek dapat memindai tabel. Batasi hasil dan frekuensi. Indeks per peserta mempercepat daftar ruang, riwayat, rating dan antrean. Indeks ruang/ID serta ruang/read_at mendukung polling dan unread. Indeks penerima/read_at mendukung lonceng. Jangan menambah indeks setiap kombinasi. Jalankan EXPLAIN pada query nyata setelah data bertambah. Gunakan 20 kartu per halaman, 50 pesan per batch, polling 5 detik hanya di room aktif dan 30 detik untuk lonceng. Hentikan saat tab tersembunyi atau keluar, hindari request tumpang tindih dan perlambat saat gagal. Uji beban daftar ruang dan pengiriman notifikasi wishlist dalam transaksi sebelum memperbesar skala.

## Prioritas lanjutan

RF-16 dan RF-18 disarankan dan skemanya sudah tersedia. Statistik decluttering langsung memakai COUNT dan SUM transaksi completed. Harga turun dapat memakai event_key berbasis revision dan penerima wishlist tanpa migrasi, hanya setelah fitur diaktifkan. Urgent Sale memerlukan kolom boolean default 0. Gratis memerlukan migrasi CHECK harga katalog dan final agar nol sah, larangan nego pada nol, pembaruan validasi PHP serta tampilan. Tawaran tetap positif. Pemulihan email memerlukan layanan email dan tabel token berisi user_id FK, digest unik, kedaluwarsa dan waktu pemakaian sekali, disertai pencabutan sesi. PWA tidak membutuhkan tabel inti baru. Semua fitur opsional tersebut belum diaktifkan sebagai layanan.
