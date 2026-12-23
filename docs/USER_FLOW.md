# Alur pengguna dan keputusan

## Menemukan barang

Pengunjung dapat mencari, mengurutkan dan membaca detail. Bookmark menyimpan referensi barang. Tombol Saya Tertarik membuka satu percakapan untuk pasangan barang dan pembeli. Jika belum masuk, pengguna perlu login lalu melanjutkan aksi di halaman tujuan. Ikon hati di chat menunjukkan komitmen mengambil barang.

## Menjual dan memperbarui listing

Pilih Jual, tambahkan foto asli, susun sampul, isi kondisi dan kekurangan, lalu pilih harga, lokasi umum dan cara penyerahan. Konfirmasi hak jual sebelum publikasi. Galeri mendukung penghapusan dan penggantian dengan menambahkan foto baru. Untuk listing berisi lima foto, hapus satu sebelum menambahkan penggantinya.

Barang Saya memisahkan status jual dengan status publikasi. Menyimpan edit atau mengarsipkan barang menutup negosiasi yang masih berlaku dan permintaan yang belum disetujui. Aktifkan kembali hanya setelah kategori dan hak publikasi valid.

## Negosiasi dan transaksi

```mermaid
flowchart TD
 A["Ruang aktif"] --> B{"Tawar harga?"}
 B -->|Ya, bisa nego| C["Ajukan tawaran"]
 C --> D{"Keputusan penjual"}
 D -->|Tolak atau pembeli menarik| A
 D -->|Terima| E["Harga disepakati"]
 B -->|Harga listing| F["Konfirmasi Ambil Barang"]
 E --> F
 F --> G{"Keputusan permintaan"}
 G -->|Ditolak atau ditarik| A
 G -->|Disetujui| H["Sedang dipesan"]
 H -->|Batal dengan alasan| I["Tersedia kembali"]
 H -->|Pembayaran dan serah terima selesai| J["Penjual menandai Terjual"]
 J --> K["Ulasan kedua pihak"]
```

Harga yang diterima berlaku di ruang terkait. Tawaran baru menggantikan kesepakatan lama setelah pengguna mengonfirmasi. Harga pas tidak menawarkan negosiasi. Selama ada permintaan terbuka, tarik dahulu sebelum menawar ulang. Permintaan menyimpan snapshot harga dan metode. Hanya persetujuan penjual yang memenangkan satu pembeli, menutup pesaing dan membuat ruang lain hanya-baca. Jika dibatalkan, permintaan lama tetap tertutup. Setelah penjualan, ruang pemenang masih bisa dipakai.

## Penanganan masalah

- Saat koneksi terputus, periksa riwayat sebelum mengulang. Pesan yang belum dikonfirmasi dapat dikirim ulang dengan kunci sama selama isinya tidak diubah dan halaman masih terbuka.
- Jika harga atau status berubah, muat ulang ringkasan. Server memeriksa kembali aktor, versi dan status ketika menerima aksi.
- Pembeli dan penjual bisa membatalkan reservasi biasa dengan alasan. Transaksi selesai tidak dapat dibatalkan melalui antarmuka.
- Laporkan barang atau akun lewat detail, profil atau chat. Jika berkaitan dengan transaksi, tulis nomor transaksi dalam keterangan. Pelapor melihat status, sedangkan catatan internal tetap privat.
- Admin membuka objek laporan, mengambil tindakan jika diperlukan, lalu menutup laporan dengan catatan. Sanksi dan penyelesaian dicatat terpisah. Penangguhan atau moderasi dapat menahan reservasi. Admin meninjau lewat tab Barang dan filter Ditahan untuk ditinjau.
- Pembatalan oleh admin mengembalikan status jual menjadi tersedia dan mempertahankan moderasi. Pemulihan akun dan pemulihan barang adalah dua tindakan berbeda. Jika ditangguhkan, pengguna perlu menghubungi pengelola di luar sistem untuk meminta bantuan.

Pembayaran, pertemuan, pengiriman dan penyelesaian sengketa dilakukan langsung. Tidak ada escrow atau verifikasi pembayaran otomatis.
