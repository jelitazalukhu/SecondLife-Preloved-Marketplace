# Kamus data SecondLife

Semua FK memakai perilaku bawaan InnoDB RESTRICT pada DELETE dan UPDATE. Panjang VARCHAR dalam karakter, DECIMAL dalam digit, DATETIME(6) dalam mikrodetik UTC. BIGINT 8 byte, INT 4, TINYINT 1, TEXT maksimal 65.535 byte. Tanda — berarti wajib dipasok jika tidak otomatis. Indeks dan aturan gabungan tercantum sesudah kolom.

## users

Akun tunggal, profil dan otorisasi.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|display_name|VARCHAR(80)|—|Tidak|—|Nama publik|
|email|VARCHAR(191)|—|Tidak|—|Alamat privat yang dinormalisasi|
|password_hash|VARCHAR(255)|—|Tidak|—|Hasil password_hash PHP|
|role|ENUM('user','admin')|—|Tidak|DEFAULT 'user'|Hak akses server|
|status|ENUM('active','suspended')|—|Tidak|DEFAULT 'active'|Izin aktivitas|
|avatar_path|VARCHAR(255)|—|Ya|NULL|Foto profil relatif|
|bio|VARCHAR(500)|—|Ya|NULL|Perkenalan publik|
|location|VARCHAR(100)|—|Ya|NULL|Area umum|
|session_version|INT UNSIGNED|—|Tidak|DEFAULT 1|Versi untuk mencabut sesi lama|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(display_name))>0)`
- `CHECK (CHAR_LENGTH(TRIM(email))>0)`
- `CHECK (CHAR_LENGTH(TRIM(password_hash))>0)`
- `UNIQUE (email)`
- `KEY (role,status,id)`

## categories

Taksonomi katalog.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|name|VARCHAR(80)|—|Tidak|—|Label kategori|
|status|ENUM('active','inactive')|—|Tidak|DEFAULT 'active'|Pilihan publikasi baru|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(name))>0)`
- `UNIQUE (name)`

## items

Satu unit atau paket milik satu penjual tetap.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|seller_id|BIGINT UNSIGNED|FK|Tidak|—|Pemilik permanen → users.id|
|category_id|BIGINT UNSIGNED|FK|Tidak|—|Klasifikasi → categories.id|
|name|VARCHAR(150)|—|Tidak|—|Judul|
|description|TEXT|—|Tidak|—|Penjelasan kondisi|
|price|DECIMAL(14,0)|—|Tidak|—|Harga katalog terkini dalam rupiah|
|negotiable|TINYINT UNSIGNED|—|Tidak|DEFAULT 0|Izin tawar|
|item_condition|ENUM('like_new','very_good','good','fair')|—|Tidak|—|Like New, Sangat Baik, Baik, Cukup|
|usage_duration|VARCHAR(80)|—|Tidak|—|Lama pakai atau tidak diketahui|
|defects|VARCHAR(500)|—|Tidak|—|Minus atau pernyataan tidak ada|
|brand|VARCHAR(80)|—|Ya|NULL|Merek|
|size_label|VARCHAR(50)|—|Ya|NULL|Ukuran|
|sale_reason|VARCHAR(255)|—|Ya|NULL|Alasan dijual|
|location|VARCHAR(100)|—|Tidak|—|Area serah terima umum|
|sale_status|ENUM('available','reserved','sold')|—|Tidak|DEFAULT 'available'|Ketersediaan|
|publication_status|ENUM('active','archived','moderated')|—|Tidak|DEFAULT 'active'|Visibilitas|
|restore_status|ENUM('active','archived')|—|Ya|NULL|Status sebelum moderasi|
|revision|INT UNSIGNED|—|Tidak|DEFAULT 1|Versi syarat jual untuk konfirmasi|
|published_at|DATETIME(6)|—|Tidak|—|Waktu publikasi pertama|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(name))>0)`
- `CHECK (CHAR_LENGTH(TRIM(description))>0)`
- `CHECK (CHAR_LENGTH(TRIM(usage_duration))>0)`
- `CHECK (CHAR_LENGTH(TRIM(defects))>0)`
- `CHECK (CHAR_LENGTH(TRIM(location))>0)`
- `UNIQUE (id,seller_id)`
- `KEY (seller_id,sale_status,id)`
- `KEY (publication_status,sale_status,published_at,id)`
- `KEY (category_id,publication_status,sale_status,published_at,id)`
- `KEY (location,publication_status,sale_status)`
- `KEY (item_condition,publication_status,sale_status)`
- `KEY (publication_status,sale_status,price,id)`
- `FULLTEXT KEY ft_search (name,description)`
- `CHECK (price>0 AND negotiable IN (0,1) AND revision>0)`
- `CHECK ((publication_status='moderated')=(restore_status IS NOT NULL))`
- `CHECK (sale_status='available' OR (publication_status<>'archived' AND COALESCE(restore_status,'active')='active'))`
- `FOREIGN KEY (seller_id) REFERENCES users (id)`
- `FOREIGN KEY (category_id) REFERENCES categories (id)`

## item_photos

Galeri berurutan dan sampul.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|item_id|BIGINT UNSIGNED|FK|Tidak|—|Barang → items.id|
|position_no|TINYINT UNSIGNED|—|Tidak|—|Urutan mulai satu|
|file_path|VARCHAR(255)|—|Tidak|—|Lokasi relatif berkas permanen|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(file_path))>0)`
- `UNIQUE (item_id,position_no)`
- `CHECK (position_no BETWEEN 1 AND 5)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`

## handover_methods

Referensi cara penyerahan.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|code|VARCHAR(32)|—|Tidak|—|Kode stabil|
|name|VARCHAR(80)|—|Tidak|—|Label|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(code))>0)`
- `CHECK (CHAR_LENGTH(TRIM(name))>0)`
- `UNIQUE (code)`

## item_methods

Pilihan penyerahan per barang.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|item_id|BIGINT UNSIGNED|FK|Tidak|—|Barang → items.id|
|method_id|BIGINT UNSIGNED|FK|Tidak|—|Cara yang tersedia → handover_methods.id|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `UNIQUE (item_id,method_id)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`
- `FOREIGN KEY (method_id) REFERENCES handover_methods (id)`

## wishlists

Bookmark tanpa reservasi.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|user_id|BIGINT UNSIGNED|FK|Tidak|—|Penyimpan → users.id|
|item_id|BIGINT UNSIGNED|FK|Tidak|—|Barang yang diikuti → items.id|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `UNIQUE (user_id,item_id)`
- `KEY (user_id,id)`
- `KEY (item_id,user_id)`
- `FOREIGN KEY (user_id) REFERENCES users (id)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`

## conversations

Satu ruang per pembeli dan barang, penjual mengikuti pemilik.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|item_id|BIGINT UNSIGNED|FK|Tidak|—|Barang → items.id|
|buyer_id|BIGINT UNSIGNED|FK|Tidak|—|Pembeli tetap → users.id|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `UNIQUE (item_id,buyer_id)`
- `UNIQUE (id,item_id,buyer_id)`
- `KEY (buyer_id,id)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`
- `FOREIGN KEY (buyer_id) REFERENCES users (id)`

## messages

Pesan privat dua peserta.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|conversation_id|BIGINT UNSIGNED|FK|Tidak|—|Ruang → conversations.id|
|sender_id|BIGINT UNSIGNED|FK|Tidak|—|Pengirim → users.id|
|request_key|VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin|—|Tidak|—|Kunci kirim ulang|
|body|TEXT|—|Tidak|—|Teks pesan|
|read_at|DATETIME(6)|—|Ya|NULL|Saat lawan membaca|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(request_key))>0)`
- `CHECK (CHAR_LENGTH(TRIM(body))>0)`
- `UNIQUE (sender_id,request_key)`
- `KEY (conversation_id,id)`
- `KEY (conversation_id,read_at,sender_id,id)`
- `FOREIGN KEY (conversation_id) REFERENCES conversations (id)`
- `FOREIGN KEY (sender_id) REFERENCES users (id)`

## offers

Riwayat negosiasi per ruang.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|conversation_id|BIGINT UNSIGNED|FK|Tidak|—|Ruang → conversations.id|
|request_key|VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin|—|Tidak|—|Kunci pengajuan|
|amount|DECIMAL(14,0)|—|Tidak|—|Nominal tawaran|
|listing_price|DECIMAL(14,0)|—|Tidak|—|Harga saat menawar|
|revision|INT UNSIGNED|—|Tidak|DEFAULT 1|Versi barang saat menawar|
|status|ENUM('pending','accepted','rejected','withdrawn','superseded')|—|Tidak|DEFAULT 'pending'|Tahap tawaran|
|accepted_at|DATETIME(6)|—|Ya|NULL|Bukti pernah disetujui walau gugur|
|ended_reason|VARCHAR(180)|—|Ya|NULL|Sebab berakhir|
|live_slot|TINYINT|—|Ya|GENERATED ALWAYS AS (CASE WHEN status IN ('pending','accepted') THEN 1 ELSE NULL END) STORED|Satu tawaran atau kesepakatan berlaku|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(request_key))>0)`
- `UNIQUE (conversation_id,request_key)`
- `UNIQUE (conversation_id,live_slot)`
- `UNIQUE (id,conversation_id)`
- `KEY (conversation_id,status,id)`
- `CHECK (amount>0 AND amount<=listing_price AND revision>0)`
- `CHECK (status<>'accepted' OR accepted_at IS NOT NULL)`
- `FOREIGN KEY (conversation_id) REFERENCES conversations (id)`

## transactions

Permintaan hingga hasil akhir dengan salinan syarat tetap.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|item_id|BIGINT UNSIGNED|FK|Tidak|—|Barang → items.id|
|conversation_id|BIGINT UNSIGNED|FK|Tidak|—|Ruang sumber → conversations.id|
|buyer_id|BIGINT UNSIGNED|FK|Tidak|—|Pembeli → users.id|
|seller_id|BIGINT UNSIGNED|FK|Tidak|—|Penjual → users.id|
|offer_id|BIGINT UNSIGNED|FK|Ya|NULL|Kesepakatan sumber bila ada → offers.id|
|method_id|BIGINT UNSIGNED|FK|Tidak|—|Usulan yang disetujui saat reservasi → handover_methods.id|
|request_key|VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin|—|Tidak|—|Kunci konfirmasi pembeli|
|revision|INT UNSIGNED|—|Tidak|DEFAULT 1|Versi saat konfirmasi|
|item_name|VARCHAR(150)|—|Tidak|—|Judul historis|
|cover_path|VARCHAR(255)|—|Ya|NULL|Sampul historis|
|final_price|DECIMAL(14,0)|—|Tidak|—|Rupiah terkunci|
|status|ENUM('pending_seller','reserved','completed','cancelled','rejected','withdrawn','closed')|—|Tidak|DEFAULT 'pending_seller'|Tahap permintaan|
|approved_at|DATETIME(6)|—|Ya|NULL|Persetujuan penjual|
|completed_at|DATETIME(6)|—|Ya|NULL|Konfirmasi serah terima|
|cancelled_at|DATETIME(6)|—|Ya|NULL|Pembatalan|
|cancelled_by|BIGINT UNSIGNED|FK|Ya|NULL|Pelaku pembatalan → users.id|
|cancel_reason|VARCHAR(255)|—|Ya|NULL|Alasan pembatalan|
|closed_reason|VARCHAR(180)|—|Ya|NULL|Penyebab penutupan otomatis|
|held_at|DATETIME(6)|—|Ya|NULL|Awal penahanan yang masih aktif|
|hold_reason|VARCHAR(255)|—|Ya|NULL|Dasar penahanan|
|room_slot|TINYINT|—|Ya|GENERATED ALWAYS AS (CASE WHEN status IN ('pending_seller','reserved') THEN 1 ELSE NULL END) STORED|Satu permintaan aktif per ruang|
|winner_slot|TINYINT|—|Ya|GENERATED ALWAYS AS (CASE WHEN status IN ('reserved','completed') THEN 1 ELSE NULL END) STORED|Pemenang tunggal termasuk penjualan final|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(request_key))>0)`
- `CHECK (CHAR_LENGTH(TRIM(item_name))>0)`
- `UNIQUE (buyer_id,request_key)`
- `UNIQUE (conversation_id,room_slot)`
- `UNIQUE (item_id,winner_slot)`
- `KEY (buyer_id,status,id)`
- `KEY (seller_id,status,id)`
- `KEY (item_id,status,id)`
- `CHECK (buyer_id<>seller_id AND final_price>0 AND revision>0)`
- `CHECK ((status IN ('reserved','completed','cancelled'))=(approved_at IS NOT NULL))`
- `CHECK ((status='completed')=(completed_at IS NOT NULL))`
- `CHECK ((status='cancelled')=(cancelled_at IS NOT NULL) AND (cancelled_at IS NULL)=(cancelled_by IS NULL) AND (cancelled_at IS NULL)=(cancel_reason IS NULL))`
- `CHECK (cancel_reason IS NULL OR CHAR_LENGTH(TRIM(cancel_reason))>0)`
- `CHECK ((held_at IS NULL)=(hold_reason IS NULL) AND (held_at IS NULL OR status='reserved'))`
- `CHECK (completed_at IS NULL OR completed_at>=approved_at)`
- `CHECK (cancelled_at IS NULL OR cancelled_at>=approved_at)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`
- `FOREIGN KEY (conversation_id) REFERENCES conversations (id)`
- `FOREIGN KEY (buyer_id) REFERENCES users (id)`
- `FOREIGN KEY (seller_id) REFERENCES users (id)`
- `FOREIGN KEY (offer_id) REFERENCES offers (id)`
- `FOREIGN KEY (method_id) REFERENCES handover_methods (id)`
- `FOREIGN KEY (cancelled_by) REFERENCES users (id)`
- `FOREIGN KEY (conversation_id,item_id,buyer_id) REFERENCES conversations (id,item_id,buyer_id)`
- `FOREIGN KEY (item_id,seller_id) REFERENCES items (id,seller_id)`
- `FOREIGN KEY (offer_id,conversation_id) REFERENCES offers (id,conversation_id)`

## reviews

Ulasan dua arah setelah selesai.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|transaction_id|BIGINT UNSIGNED|FK|Tidak|—|Transaksi sumber → transactions.id|
|reviewer_id|BIGINT UNSIGNED|FK|Tidak|—|Pemberi → users.id|
|reviewed_id|BIGINT UNSIGNED|FK|Tidak|—|Penerima → users.id|
|rating|TINYINT UNSIGNED|—|Tidak|—|Bintang|
|comment_text|VARCHAR(1000)|—|Ya|NULL|Komentar|
|status|ENUM('visible','hidden')|—|Tidak|DEFAULT 'visible'|Moderasi|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `UNIQUE (transaction_id,reviewer_id)`
- `KEY (reviewed_id,status,id)`
- `CHECK (rating BETWEEN 1 AND 5 AND reviewer_id<>reviewed_id)`
- `FOREIGN KEY (transaction_id) REFERENCES transactions (id)`
- `FOREIGN KEY (reviewer_id) REFERENCES users (id)`
- `FOREIGN KEY (reviewed_id) REFERENCES users (id)`

## reports

Antrean pengaduan bertarget tunggal.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|reporter_id|BIGINT UNSIGNED|FK|Tidak|—|Pelapor privat → users.id|
|item_id|BIGINT UNSIGNED|FK|Ya|NULL|Sasaran barang → items.id|
|user_id|BIGINT UNSIGNED|FK|Ya|NULL|Sasaran akun → users.id|
|reason|ENUM('misleading','prohibited','fraud','misconduct','other')|—|Tidak|—|Alasan baku|
|details|TEXT|—|Ya|NULL|Penjelasan|
|status|ENUM('pending','resolved','dismissed')|—|Tidak|DEFAULT 'pending'|Keputusan|
|admin_id|BIGINT UNSIGNED|FK|Ya|NULL|Peninjau → users.id|
|resolution|VARCHAR(500)|—|Ya|NULL|Catatan keputusan|
|resolved_at|DATETIME(6)|—|Ya|NULL|Waktu keputusan|
|pending_slot|TINYINT|—|Ya|GENERATED ALWAYS AS (CASE WHEN status='pending' THEN 1 ELSE NULL END) STORED|Pembatas duplikat terbuka|
|updated_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)|Perubahan terakhir otomatis|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `UNIQUE (reporter_id,item_id,reason,pending_slot)`
- `UNIQUE (reporter_id,user_id,reason,pending_slot)`
- `KEY (status,id)`
- `CHECK ((item_id IS NULL)<>(user_id IS NULL) AND (user_id IS NULL OR user_id<>reporter_id))`
- `CHECK (reason<>'other' OR CHAR_LENGTH(TRIM(COALESCE(details,'')))>0)`
- `CHECK ((status='pending' AND resolved_at IS NULL AND resolution IS NULL) OR (status<>'pending' AND admin_id IS NOT NULL AND resolved_at IS NOT NULL AND CHAR_LENGTH(TRIM(COALESCE(resolution,'')))>0))`
- `FOREIGN KEY (reporter_id) REFERENCES users (id)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`
- `FOREIGN KEY (user_id) REFERENCES users (id)`
- `FOREIGN KEY (admin_id) REFERENCES users (id)`

## admin_logs

Jejak tindakan admin yang hanya ditambah.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|admin_id|BIGINT UNSIGNED|FK|Tidak|—|Pelaksana → users.id|
|action|VARCHAR(64)|—|Tidak|—|Jenis tindakan|
|reason|VARCHAR(500)|—|Tidak|—|Dasar keputusan|
|user_id|BIGINT UNSIGNED|FK|Ya|NULL|Akun sasaran → users.id|
|item_id|BIGINT UNSIGNED|FK|Ya|NULL|Barang sasaran → items.id|
|category_id|BIGINT UNSIGNED|FK|Ya|NULL|Kategori sasaran → categories.id|
|transaction_id|BIGINT UNSIGNED|FK|Ya|NULL|Reservasi sasaran → transactions.id|
|review_id|BIGINT UNSIGNED|FK|Ya|NULL|Ulasan sasaran → reviews.id|
|report_id|BIGINT UNSIGNED|FK|Ya|NULL|Pengaduan sasaran → reports.id|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(action))>0)`
- `CHECK (CHAR_LENGTH(TRIM(reason))>0)`
- `KEY (admin_id,id)`
- `CHECK ((user_id IS NOT NULL)+(item_id IS NOT NULL)+(category_id IS NOT NULL)+(transaction_id IS NOT NULL)+(review_id IS NOT NULL)+(report_id IS NOT NULL)=1)`
- `FOREIGN KEY (admin_id) REFERENCES users (id)`
- `FOREIGN KEY (user_id) REFERENCES users (id)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`
- `FOREIGN KEY (category_id) REFERENCES categories (id)`
- `FOREIGN KEY (transaction_id) REFERENCES transactions (id)`
- `FOREIGN KEY (review_id) REFERENCES reviews (id)`
- `FOREIGN KEY (report_id) REFERENCES reports (id)`

## notifications

Kotak pemberitahuan privat.

|Kolom|Tipe dan panjang|Kunci|NULL|Default atau rumus|Makna|
|---|---|---|---|---|---|
|id|BIGINT UNSIGNED|PK|Tidak|AUTO_INCREMENT PRIMARY KEY|Identitas internal|
|recipient_id|BIGINT UNSIGNED|FK|Tidak|—|Penerima → users.id|
|event_key|VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin|—|Tidak|—|Identitas stabil per kejadian|
|event_type|VARCHAR(64)|—|Tidak|—|Kode jenis peristiwa|
|title|VARCHAR(120)|—|Tidak|—|Judul|
|body|VARCHAR(500)|—|Tidak|—|Ringkasan aman|
|read_at|DATETIME(6)|—|Ya|NULL|Waktu dibaca|
|message_id|BIGINT UNSIGNED|FK|Ya|NULL|Pesan tujuan → messages.id|
|offer_id|BIGINT UNSIGNED|FK|Ya|NULL|Tawaran tujuan → offers.id|
|transaction_id|BIGINT UNSIGNED|FK|Ya|NULL|Transaksi tujuan → transactions.id|
|item_id|BIGINT UNSIGNED|FK|Ya|NULL|Barang tujuan → items.id|
|review_id|BIGINT UNSIGNED|FK|Ya|NULL|Ulasan tujuan → reviews.id|
|report_id|BIGINT UNSIGNED|FK|Ya|NULL|Laporan tujuan → reports.id|
|user_id|BIGINT UNSIGNED|FK|Ya|NULL|Akun tujuan → users.id|
|created_at|DATETIME(6)|—|Tidak|DEFAULT CURRENT_TIMESTAMP(6)|Waktu pembuatan atau pengajuan|

- `CHECK (CHAR_LENGTH(TRIM(event_key))>0)`
- `CHECK (CHAR_LENGTH(TRIM(event_type))>0)`
- `CHECK (CHAR_LENGTH(TRIM(title))>0)`
- `CHECK (CHAR_LENGTH(TRIM(body))>0)`
- `UNIQUE (recipient_id,event_key)`
- `KEY (recipient_id,read_at,id)`
- `KEY (recipient_id,id)`
- `CHECK ((message_id IS NOT NULL)+(offer_id IS NOT NULL)+(transaction_id IS NOT NULL)+(item_id IS NOT NULL)+(review_id IS NOT NULL)+(report_id IS NOT NULL)+(user_id IS NOT NULL)=1)`
- `FOREIGN KEY (recipient_id) REFERENCES users (id)`
- `FOREIGN KEY (message_id) REFERENCES messages (id)`
- `FOREIGN KEY (offer_id) REFERENCES offers (id)`
- `FOREIGN KEY (transaction_id) REFERENCES transactions (id)`
- `FOREIGN KEY (item_id) REFERENCES items (id)`
- `FOREIGN KEY (review_id) REFERENCES reviews (id)`
- `FOREIGN KEY (report_id) REFERENCES reports (id)`
- `FOREIGN KEY (user_id) REFERENCES users (id)`
