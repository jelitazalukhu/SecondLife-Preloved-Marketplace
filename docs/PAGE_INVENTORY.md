# Arsitektur informasi dan inventaris halaman

Semua rute menggunakan public/index.php. Contoh URL relatif untuk detail adalah `?p=item&id=16`. Parameter id merujuk objek pada halaman tersebut. Formulir perubahan dikirim dengan POST. Menu desktop dan HP mengarah ke rute yang sama.

## Marketplace

|Rute p|Akses dan fungsi|
|---|---|
|home|Publik. Hero, kategori, katalog terbaru, filter, urut dan halaman berikutnya|
|catalog|Publik. Pencarian nama atau deskripsi, lokasi, harga, kondisi, kategori dan ketersediaan|
|item|Detail, galeri, minus, penjual, metode, laporan dan rekomendasi milik penjual yang sama. Aksi mengikuti pemilik dan status|
|register, login|Pendaftaran dan masuk. Pengunjung diarahkan ke login saat memerlukan akun|
|saved|Daftar bookmark dengan status terbaru dan aksi hapus|
|sell|Formulir publikasi baru. Jika ada id, edit listing yang masih boleh diubah|
|mine|Semua barang milik sendiri, filter penjualan atau publikasi, arsip dan aktivasi|
|chat|Daftar ruang yang bisa dicari. Dengan id, buka percakapan, pesan, tawaran, permintaan, reservasi, pembatalan dan ulasan|
|history|Tab pembelian atau penjualan melalui side=sell dan filter status|
|transaction|Ringkasan historis privat, lawan transaksi, metode, harga, waktu, alasan dan tindakan yang masih sah|
|profile|Tanpa id membuka akun sendiri. Dengan id menampilkan profil publik, barang dan ulasan yang terlihat|
|settings|Profil, avatar dan perubahan sandi dengan pemeriksaan sandi lama|
|notices|Kotak masuk pribadi, baca satu atau semua, buka objek dengan validasi akses ulang|
|reports|Riwayat pengaduan sendiri. Formulir laporan ada di detail, profil dan chat|

Dialog menggantikan halaman terpisah untuk konfirmasi, tawaran, pengambilan, ulasan dan laporan. Keadaan akses ditolak, halaman hilang dan gangguan server ditangani di pengendali utama. Pengguna yang ditangguhkan tidak dapat memulai sesi normal.

## Administrasi

Gunakan `?p=admin&tab=items` dan ganti tab sesuai kebutuhan. Seluruh daftar memiliki pencarian, filter dan pagination.

|Tab|Fungsi|
|---|---|
|dashboard|Hitungan pengguna, listing, reservasi, laporan, nilai dan status transaksi aktual|
|users|Detail akun, tangguhkan atau aktifkan dengan alasan|
|categories|Tambah, ubah nama dan aktifkan atau nonaktifkan kategori|
|items|Detail listing, sembunyikan, pulihkan, periksa dan batalkan reservasi tertahan|
|reports|Tinjau pelapor, sasaran dan alasan. Buka sasaran untuk tindakan lalu catat keputusan laporan|
|reviews|Periksa rating dan komentar, sembunyikan atau pulihkan dengan alasan|
|logs|Baca jejak tindakan, target, pelaksana, alasan dan waktu|

Admin dapat mengganti sandi dan keluar dari navigasi admin. Admin tidak mempunyai halaman untuk membaca chat pribadi atau mengesahkan penjualan.
