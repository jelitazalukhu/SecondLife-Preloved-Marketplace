SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone='+00:00';
SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

-- Akun tunggal, profil dan otorisasi
CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  display_name VARCHAR(80) NOT NULL,
  email VARCHAR(191) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  avatar_path VARCHAR(255) NULL,
  bio VARCHAR(500) NULL,
  location VARCHAR(100) NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(display_name))>0),
  CHECK (CHAR_LENGTH(TRIM(email))>0),
  CHECK (CHAR_LENGTH(TRIM(password_hash))>0),
  UNIQUE (email),
  KEY (role,status,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Taksonomi katalog
CREATE TABLE categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(name))>0),
  UNIQUE (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu unit atau paket milik satu penjual tetap
CREATE TABLE items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  seller_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(14,0) NOT NULL,
  negotiable TINYINT UNSIGNED NOT NULL DEFAULT 0,
  item_condition ENUM('like_new','very_good','good','fair') NOT NULL,
  usage_duration VARCHAR(80) NOT NULL,
  defects VARCHAR(500) NOT NULL,
  brand VARCHAR(80) NULL,
  size_label VARCHAR(50) NULL,
  sale_reason VARCHAR(255) NULL,
  location VARCHAR(100) NOT NULL,
  sale_status ENUM('available','reserved','sold') NOT NULL DEFAULT 'available',
  publication_status ENUM('active','archived','moderated') NOT NULL DEFAULT 'active',
  restore_status ENUM('active','archived') NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 1,
  published_at DATETIME(6) NOT NULL,
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(name))>0),
  CHECK (CHAR_LENGTH(TRIM(description))>0),
  CHECK (CHAR_LENGTH(TRIM(usage_duration))>0),
  CHECK (CHAR_LENGTH(TRIM(defects))>0),
  CHECK (CHAR_LENGTH(TRIM(location))>0),
  UNIQUE (id,seller_id),
  KEY (seller_id,sale_status,id),
  KEY (publication_status,sale_status,published_at,id),
  KEY (category_id,publication_status,sale_status,published_at,id),
  KEY (location,publication_status,sale_status),
  KEY (item_condition,publication_status,sale_status),
  KEY (publication_status,sale_status,price,id),
  FULLTEXT KEY ft_search (name,description),
  CHECK (price>0 AND negotiable IN (0,1) AND revision>0),
  CHECK ((publication_status='moderated')=(restore_status IS NOT NULL)),
  CHECK (sale_status='available' OR (publication_status<>'archived' AND COALESCE(restore_status,'active')='active')),
  FOREIGN KEY (seller_id) REFERENCES users (id),
  FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Galeri berurutan dan sampul
CREATE TABLE item_photos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  position_no TINYINT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(file_path))>0),
  UNIQUE (item_id,position_no),
  CHECK (position_no BETWEEN 1 AND 5),
  FOREIGN KEY (item_id) REFERENCES items (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Referensi cara penyerahan
CREATE TABLE handover_methods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL,
  name VARCHAR(80) NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(code))>0),
  CHECK (CHAR_LENGTH(TRIM(name))>0),
  UNIQUE (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pilihan penyerahan per barang
CREATE TABLE item_methods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  method_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE (item_id,method_id),
  FOREIGN KEY (item_id) REFERENCES items (id),
  FOREIGN KEY (method_id) REFERENCES handover_methods (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bookmark tanpa reservasi
CREATE TABLE wishlists (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE (user_id,item_id),
  KEY (user_id,id),
  KEY (item_id,user_id),
  FOREIGN KEY (user_id) REFERENCES users (id),
  FOREIGN KEY (item_id) REFERENCES items (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu ruang per pembeli dan barang, penjual mengikuti pemilik
CREATE TABLE conversations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  buyer_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE (item_id,buyer_id),
  UNIQUE (id,item_id,buyer_id),
  KEY (buyer_id,id),
  FOREIGN KEY (item_id) REFERENCES items (id),
  FOREIGN KEY (buyer_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pesan privat dua peserta
CREATE TABLE messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  request_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  body TEXT NOT NULL,
  read_at DATETIME(6) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(request_key))>0),
  CHECK (CHAR_LENGTH(TRIM(body))>0),
  UNIQUE (sender_id,request_key),
  KEY (conversation_id,id),
  KEY (conversation_id,read_at,sender_id,id),
  FOREIGN KEY (conversation_id) REFERENCES conversations (id),
  FOREIGN KEY (sender_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Riwayat negosiasi per ruang
CREATE TABLE offers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  request_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  amount DECIMAL(14,0) NOT NULL,
  listing_price DECIMAL(14,0) NOT NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('pending','accepted','rejected','withdrawn','superseded') NOT NULL DEFAULT 'pending',
  accepted_at DATETIME(6) NULL,
  ended_reason VARCHAR(180) NULL,
  live_slot TINYINT GENERATED ALWAYS AS (CASE WHEN status IN ('pending','accepted') THEN 1 ELSE NULL END) STORED,
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(request_key))>0),
  UNIQUE (conversation_id,request_key),
  UNIQUE (conversation_id,live_slot),
  UNIQUE (id,conversation_id),
  KEY (conversation_id,status,id),
  CHECK (amount>0 AND amount<=listing_price AND revision>0),
  CHECK (status<>'accepted' OR accepted_at IS NOT NULL),
  FOREIGN KEY (conversation_id) REFERENCES conversations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permintaan hingga hasil akhir dengan salinan syarat tetap
CREATE TABLE transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id BIGINT UNSIGNED NOT NULL,
  conversation_id BIGINT UNSIGNED NOT NULL,
  buyer_id BIGINT UNSIGNED NOT NULL,
  seller_id BIGINT UNSIGNED NOT NULL,
  offer_id BIGINT UNSIGNED NULL,
  method_id BIGINT UNSIGNED NOT NULL,
  request_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 1,
  item_name VARCHAR(150) NOT NULL,
  cover_path VARCHAR(255) NULL,
  final_price DECIMAL(14,0) NOT NULL,
  status ENUM('pending_seller','reserved','completed','cancelled','rejected','withdrawn','closed') NOT NULL DEFAULT 'pending_seller',
  approved_at DATETIME(6) NULL,
  completed_at DATETIME(6) NULL,
  cancelled_at DATETIME(6) NULL,
  cancelled_by BIGINT UNSIGNED NULL,
  cancel_reason VARCHAR(255) NULL,
  closed_reason VARCHAR(180) NULL,
  held_at DATETIME(6) NULL,
  hold_reason VARCHAR(255) NULL,
  room_slot TINYINT GENERATED ALWAYS AS (CASE WHEN status IN ('pending_seller','reserved') THEN 1 ELSE NULL END) STORED,
  winner_slot TINYINT GENERATED ALWAYS AS (CASE WHEN status IN ('reserved','completed') THEN 1 ELSE NULL END) STORED,
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(request_key))>0),
  CHECK (CHAR_LENGTH(TRIM(item_name))>0),
  UNIQUE (buyer_id,request_key),
  UNIQUE (conversation_id,room_slot),
  UNIQUE (item_id,winner_slot),
  KEY (buyer_id,status,id),
  KEY (seller_id,status,id),
  KEY (item_id,status,id),
  CHECK (buyer_id<>seller_id AND final_price>0 AND revision>0),
  CHECK ((status IN ('reserved','completed','cancelled'))=(approved_at IS NOT NULL)),
  CHECK ((status='completed')=(completed_at IS NOT NULL)),
  CHECK ((status='cancelled')=(cancelled_at IS NOT NULL) AND (cancelled_at IS NULL)=(cancelled_by IS NULL) AND (cancelled_at IS NULL)=(cancel_reason IS NULL)),
  CHECK (cancel_reason IS NULL OR CHAR_LENGTH(TRIM(cancel_reason))>0),
  CHECK ((held_at IS NULL)=(hold_reason IS NULL) AND (held_at IS NULL OR status='reserved')),
  CHECK (completed_at IS NULL OR completed_at>=approved_at),
  CHECK (cancelled_at IS NULL OR cancelled_at>=approved_at),
  FOREIGN KEY (item_id) REFERENCES items (id),
  FOREIGN KEY (conversation_id) REFERENCES conversations (id),
  FOREIGN KEY (buyer_id) REFERENCES users (id),
  FOREIGN KEY (seller_id) REFERENCES users (id),
  FOREIGN KEY (offer_id) REFERENCES offers (id),
  FOREIGN KEY (method_id) REFERENCES handover_methods (id),
  FOREIGN KEY (cancelled_by) REFERENCES users (id),
  FOREIGN KEY (conversation_id,item_id,buyer_id) REFERENCES conversations (id,item_id,buyer_id),
  FOREIGN KEY (item_id,seller_id) REFERENCES items (id,seller_id),
  FOREIGN KEY (offer_id,conversation_id) REFERENCES offers (id,conversation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ulasan dua arah setelah selesai
CREATE TABLE reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  transaction_id BIGINT UNSIGNED NOT NULL,
  reviewer_id BIGINT UNSIGNED NOT NULL,
  reviewed_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment_text VARCHAR(1000) NULL,
  status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE (transaction_id,reviewer_id),
  KEY (reviewed_id,status,id),
  CHECK (rating BETWEEN 1 AND 5 AND reviewer_id<>reviewed_id),
  FOREIGN KEY (transaction_id) REFERENCES transactions (id),
  FOREIGN KEY (reviewer_id) REFERENCES users (id),
  FOREIGN KEY (reviewed_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Antrean pengaduan bertarget tunggal
CREATE TABLE reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reporter_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  reason ENUM('misleading','prohibited','fraud','misconduct','other') NOT NULL,
  details TEXT NULL,
  status ENUM('pending','resolved','dismissed') NOT NULL DEFAULT 'pending',
  admin_id BIGINT UNSIGNED NULL,
  resolution VARCHAR(500) NULL,
  resolved_at DATETIME(6) NULL,
  pending_slot TINYINT GENERATED ALWAYS AS (CASE WHEN status='pending' THEN 1 ELSE NULL END) STORED,
  updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  UNIQUE (reporter_id,item_id,reason,pending_slot),
  UNIQUE (reporter_id,user_id,reason,pending_slot),
  KEY (status,id),
  CHECK ((item_id IS NULL)<>(user_id IS NULL) AND (user_id IS NULL OR user_id<>reporter_id)),
  CHECK (reason<>'other' OR CHAR_LENGTH(TRIM(COALESCE(details,'')))>0),
  CHECK ((status='pending' AND resolved_at IS NULL AND resolution IS NULL) OR (status<>'pending' AND admin_id IS NOT NULL AND resolved_at IS NOT NULL AND CHAR_LENGTH(TRIM(COALESCE(resolution,'')))>0)),
  FOREIGN KEY (reporter_id) REFERENCES users (id),
  FOREIGN KEY (item_id) REFERENCES items (id),
  FOREIGN KEY (user_id) REFERENCES users (id),
  FOREIGN KEY (admin_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jejak tindakan admin yang hanya ditambah
CREATE TABLE admin_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(64) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  item_id BIGINT UNSIGNED NULL,
  category_id BIGINT UNSIGNED NULL,
  transaction_id BIGINT UNSIGNED NULL,
  review_id BIGINT UNSIGNED NULL,
  report_id BIGINT UNSIGNED NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(action))>0),
  CHECK (CHAR_LENGTH(TRIM(reason))>0),
  KEY (admin_id,id),
  CHECK ((user_id IS NOT NULL)+(item_id IS NOT NULL)+(category_id IS NOT NULL)+(transaction_id IS NOT NULL)+(review_id IS NOT NULL)+(report_id IS NOT NULL)=1),
  FOREIGN KEY (admin_id) REFERENCES users (id),
  FOREIGN KEY (user_id) REFERENCES users (id),
  FOREIGN KEY (item_id) REFERENCES items (id),
  FOREIGN KEY (category_id) REFERENCES categories (id),
  FOREIGN KEY (transaction_id) REFERENCES transactions (id),
  FOREIGN KEY (review_id) REFERENCES reviews (id),
  FOREIGN KEY (report_id) REFERENCES reports (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kotak pemberitahuan privat
CREATE TABLE notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  recipient_id BIGINT UNSIGNED NOT NULL,
  event_key VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  title VARCHAR(120) NOT NULL,
  body VARCHAR(500) NOT NULL,
  read_at DATETIME(6) NULL,
  message_id BIGINT UNSIGNED NULL,
  offer_id BIGINT UNSIGNED NULL,
  transaction_id BIGINT UNSIGNED NULL,
  item_id BIGINT UNSIGNED NULL,
  review_id BIGINT UNSIGNED NULL,
  report_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  CHECK (CHAR_LENGTH(TRIM(event_key))>0),
  CHECK (CHAR_LENGTH(TRIM(event_type))>0),
  CHECK (CHAR_LENGTH(TRIM(title))>0),
  CHECK (CHAR_LENGTH(TRIM(body))>0),
  UNIQUE (recipient_id,event_key),
  KEY (recipient_id,read_at,id),
  KEY (recipient_id,id),
  CHECK ((message_id IS NOT NULL)+(offer_id IS NOT NULL)+(transaction_id IS NOT NULL)+(item_id IS NOT NULL)+(review_id IS NOT NULL)+(report_id IS NOT NULL)+(user_id IS NOT NULL)=1),
  FOREIGN KEY (recipient_id) REFERENCES users (id),
  FOREIGN KEY (message_id) REFERENCES messages (id),
  FOREIGN KEY (offer_id) REFERENCES offers (id),
  FOREIGN KEY (transaction_id) REFERENCES transactions (id),
  FOREIGN KEY (item_id) REFERENCES items (id),
  FOREIGN KEY (review_id) REFERENCES reviews (id),
  FOREIGN KEY (report_id) REFERENCES reports (id),
  FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
