# Identitas dan komponen

SecondLife memakai dua lengkung saling terkait untuk menggambarkan perpindahan barang. Wordmark memakai Playfair Display. Gunakan logo-light.svg pada latar terang, logo-dark.svg pada latar gelap dan mark.svg untuk favicon. Logo pada navigasi memakai teks asli agar tetap tajam dan mengikuti font lokal. Beri jarak bebas minimal seperempat tinggi simbol.

## Warna dan tipografi

|Peran|Warna|Pemakaian|
|---|---|---|
|Utama dan tekan|#641F32, #421321|Identitas, aksi utama, navigasi admin|
|Dasar|#FAF7F2, #EFE6DC, #FFFFFF|Kanvas, panel hangat, formulir|
|Aksen|#C69CA5, #B49A72|Detail foto, garis editorial, warna turunan bubble|
|Teks|#292326, #766B70|Isi dan keterangan. Teks kecil tertentu memakai #685D62|
|Batas|#E4D9D1|Pemisah dan outline|
|Status|#3D785B, #A66C20, #B42336|Berhasil, menunggu, gagal. Badge memakai versi gelap pada latar pucat dan selalu menyertakan label|

Playfair Display reguler dan italic digunakan pada judul editorial. Inter digunakan untuk harga, kontrol dan isi. Georgia dan Arial menjadi fallback. Skala judul menyesuaikan viewport. Jarak umumnya 4, 8, 12, 16, 24 dan 32 px. Sudut panel 16 px, tombol 10 px. Transisi 180 ms mengikuti preferensi pengurangan gerak. Token ada di awal public/assets/style.css.

## Pustaka komponen

|Kelompok|Sumber|Perilaku|
|---|---|---|
|Navigasi dan merek|app/layout.php|Pencarian desktop, lima tab bawah pada HP, indikator notifikasi|
|Kontrol bersama|app/base.php|Tautan, tombol, ikon, label, input, pilihan, badge, avatar, dialog, pagination dan keadaan kosong|
|Katalog|app/market.php|Kartu foto 4 banding 5, bookmark, kategori horizontal, panel filter, galeri sentuh, formulir foto|
|Percakapan|app/chat.php|Bubble, tanggal, status baca, tawaran, konfirmasi hati, kartu transaksi dan rating|
|Akun|app/account.php|Formulir sandi, profil, tab riwayat, laporan dan notifikasi|
|Admin|app/admin.php|Navigasi samping, tabel menjadi baris berlabel di layar kecil, dialog beralasan|
|Interaksi|public/assets/app.js|Dialog native dengan Escape dan fokus, konfirmasi, toast, pesan gagal, penguncian tombol, placeholder foto saat memuat, progres unggah dan polling|

Katalog memakai dua kolom di HP, tiga mulai 600 px dan empat mulai 1000 px. Konten desktop maksimal sekitar 1280 px. Menu bawah memperhitungkan safe area. Room memakai tinggi viewport yang terlihat, dengan panel percakapan terpisah pada desktop. Kategori dan menu admin sempit dapat digeser mendatar. Filter berbentuk dialog di desktop dan lembar bawah di HP.

Foto hero dan 16 gambar demo dibuat khusus sebagai ilustrasi sintetis. Font serta ikon Lucide disertakan lokal bersama lisensi di public/assets. Tidak ada pelacak, CDN aktif atau klaim jumlah penjualan fiktif di beranda.
