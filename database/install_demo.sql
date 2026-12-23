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
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone='+00:00';
START TRANSACTION;
INSERT INTO categories(id,name) VALUES (1,'Pakaian'),(2,'Sepatu'),(3,'Tas dan Aksesori'),(4,'Elektronik'),(5,'Buku'),(6,'Perlengkapan Kos'),(7,'Lainnya');
INSERT INTO handover_methods(id,code,name) VALUES (1,'cod','COD'),(2,'pickup','Ambil langsung'),(3,'shipping','Pengiriman mandiri');
COMMIT;
-- Hanya untuk basis uji kosong sesudah seed.sql;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone='+00:00';
START TRANSACTION;
INSERT INTO users (display_name,email,password_hash,role,location) VALUES ('Admin','admin@example.test','$2y$12$ZnDwQyu0FnawDpxVAG0SROZoy0ruGz5Zdj4iLSC4EWypq50/7DNN6','admin','Medan');
INSERT INTO users (display_name,email,password_hash,role,location) VALUES ('Rani','rani@example.test','$2y$12$NcXBS5d9EqKTe/QoeuzH1e2wv0fyFinYKChCCMMOcWNcITXjMMtmy','user','Medan');
INSERT INTO users (display_name,email,password_hash,role,location) VALUES ('Bima','bima@example.test','$2y$12$/UH/mhhNR.YZwIgAEBdzEegWGNsFnUkn9z9hXLljOEticEB.jXisi','user','Medan');
INSERT INTO users (display_name,email,password_hash,role,location) VALUES ('Citra','citra@example.test','$2y$12$pqAQSY6dyA1MV69iHVCzL.EbxEd4JorpeXkS3AZU21D0XU0a.MMdi','user','Medan');
INSERT INTO users (display_name,email,password_hash,role,location) VALUES ('Deni','deni@example.test','$2y$12$pQir9GXArK.ikK2hLN4Mv.FPLRgxIHa3ABHH5cBiE2P4GHrF/wgY6','user','Medan');
INSERT INTO users (display_name,email,password_hash,role,location) VALUES ('Eka','eka@example.test','$2y$12$25.624A8CIDssUjF/K8o.OJOsW6KgxQMmMvXj6E3gzDNPWCLeFKwa','user','Medan');
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,1,'Jaket denim','Jaket denim bekas layak pakai',100000,1,'good','6 bulan','Goresan kecil','Medan','available','active',NULL,'2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (1,1,'fixtures/p8.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (1,1);
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,4,'Lampu meja','Lampu meja bekas layak pakai',100000,0,'good','6 bulan','Goresan kecil','Medan','reserved','active',NULL,'2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (2,1,'fixtures/p6.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (2,1);
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,5,'Novel senja','Novel senja bekas layak pakai',100000,1,'good','6 bulan','Goresan kecil','Medan','sold','active',NULL,'2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (3,1,'fixtures/p5.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (3,1);
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,3,'Tas kanvas','Tas kanvas bekas layak pakai',100000,1,'good','6 bulan','Goresan kecil','Medan','available','archived',NULL,'2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (4,1,'fixtures/p9.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (4,1);
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,2,'Sepatu lari','Sepatu lari bekas layak pakai',100000,1,'good','6 bulan','Goresan kecil','Medan','available','moderated','active','2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (5,1,'fixtures/p10.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (5,1);
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,6,'Rak buku','Rak buku bekas layak pakai',100000,1,'good','6 bulan','Goresan kecil','Medan','available','active',NULL,'2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (6,1,'fixtures/p11.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (6,1);
INSERT INTO items (seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,sale_status,publication_status,restore_status,published_at) VALUES (2,4,'Radio mini','Radio mini bekas layak pakai',100000,1,'good','6 bulan','Goresan kecil','Medan','reserved','moderated','active','2026-12-01');
INSERT INTO item_photos (item_id,position_no,file_path) VALUES (7,1,'fixtures/p12.jpg');
INSERT INTO item_methods (item_id,method_id) VALUES (7,1);
INSERT INTO item_methods (item_id,method_id) VALUES (1,2);
INSERT INTO wishlists (user_id,item_id) VALUES (6,1);
INSERT INTO wishlists (user_id,item_id) VALUES (6,2);
INSERT INTO wishlists (user_id,item_id) VALUES (6,3);
INSERT INTO wishlists (user_id,item_id) VALUES (6,5);
INSERT INTO conversations (item_id,buyer_id) VALUES (1,3);
INSERT INTO conversations (item_id,buyer_id) VALUES (1,4);
INSERT INTO conversations (item_id,buyer_id) VALUES (2,3);
INSERT INTO conversations (item_id,buyer_id) VALUES (2,4);
INSERT INTO conversations (item_id,buyer_id) VALUES (3,4);
INSERT INTO conversations (item_id,buyer_id) VALUES (6,5);
INSERT INTO conversations (item_id,buyer_id) VALUES (7,6);
INSERT INTO conversations (item_id,buyer_id) VALUES (6,4);
INSERT INTO messages (conversation_id,sender_id,request_key,body) VALUES (1,3,'msg3','Masih tersedia?');
INSERT INTO messages (conversation_id,sender_id,request_key,body) VALUES (1,2,'msg2','Iya, masih.');
INSERT INTO offers (conversation_id,request_key,amount,listing_price,status,accepted_at) VALUES (1,'o1',80000,100000,'rejected',NULL);
INSERT INTO offers (conversation_id,request_key,amount,listing_price,status,accepted_at) VALUES (1,'o2',80000,100000,'withdrawn',NULL);
INSERT INTO offers (conversation_id,request_key,amount,listing_price,status,accepted_at) VALUES (1,'o3',80000,100000,'superseded',NULL);
INSERT INTO offers (conversation_id,request_key,amount,listing_price,status,accepted_at) VALUES (1,'o4',80000,100000,'accepted','2026-12-04');
INSERT INTO offers (conversation_id,request_key,amount,listing_price,status,accepted_at) VALUES (8,'o5',80000,100000,'pending',NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (1,1,3,2,4,1,'t1','Jaket denim','fixtures/p8.jpg',80000,'pending_seller',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (1,2,4,2,NULL,1,'t2','Jaket denim','fixtures/p8.jpg',100000,'pending_seller',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (2,3,3,2,NULL,1,'t3','Lampu meja','fixtures/p6.jpg',100000,'reserved','2026-12-05',NULL,NULL,NULL,NULL,NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (2,4,4,2,NULL,1,'t4','Lampu meja','fixtures/p6.jpg',100000,'closed',NULL,NULL,NULL,NULL,NULL,'Pembeli lain dipilih',NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (3,5,4,2,NULL,1,'t5','Novel senja','fixtures/p5.jpg',100000,'completed','2026-12-05','2026-12-05',NULL,NULL,NULL,NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (6,6,5,2,NULL,1,'t6','Rak buku','fixtures/p11.jpg',100000,'cancelled','2026-12-05',NULL,'2026-12-05',5,'Jadwal berubah',NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (6,6,5,2,NULL,1,'t7','Rak buku','fixtures/p11.jpg',100000,'rejected',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (6,6,5,2,NULL,1,'t8','Rak buku','fixtures/p11.jpg',100000,'withdrawn',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
INSERT INTO transactions (item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,item_name,cover_path,final_price,status,approved_at,completed_at,cancelled_at,cancelled_by,cancel_reason,closed_reason,held_at,hold_reason) VALUES (7,7,6,2,NULL,1,'t9','Radio mini','fixtures/p12.jpg',100000,'reserved','2026-12-05',NULL,NULL,NULL,NULL,NULL,'2026-12-05','Ditinjau');
INSERT INTO reviews (transaction_id,reviewer_id,reviewed_id,rating,comment_text) VALUES (5,2,4,5,'Tepat waktu');
INSERT INTO reviews (transaction_id,reviewer_id,reviewed_id,rating,comment_text) VALUES (5,4,2,5,'Tepat waktu');
INSERT INTO reports (reporter_id,item_id,reason) VALUES (3,5,'misleading');
INSERT INTO reports (reporter_id,user_id,reason,status,admin_id,resolution,resolved_at) VALUES (4,6,'misconduct','dismissed',1,'Bukti belum cukup','2026-12-06');
INSERT INTO admin_logs (admin_id,action,reason,item_id) VALUES (1,'hide','Pemeriksaan laporan',5);
INSERT INTO admin_logs (admin_id,action,reason,item_id) VALUES (1,'hide','Pemeriksaan laporan',7);
INSERT INTO admin_logs (admin_id,action,reason,transaction_id) VALUES (1,'hold','Pemeriksaan laporan',9);
INSERT INTO admin_logs (admin_id,action,reason,report_id) VALUES (1,'dismiss','Pemeriksaan laporan',2);
INSERT INTO notifications (recipient_id,event_key,event_type,title,body,transaction_id,read_at) VALUES (3,'tx3','reserved','Transaksi diperbarui','Buka riwayat untuk detail',3,NULL);
INSERT INTO notifications (recipient_id,event_key,event_type,title,body,transaction_id,read_at) VALUES (4,'tx5','completed','Transaksi diperbarui','Buka riwayat untuk detail',5,'2026-12-06');
UPDATE users SET created_at='2026-12-01';
UPDATE items SET created_at='2026-12-01';
UPDATE item_photos SET created_at='2026-12-01';
UPDATE item_methods SET created_at='2026-12-01';
UPDATE conversations SET created_at='2026-12-02';
UPDATE messages SET created_at='2026-12-03';
UPDATE offers SET created_at='2026-12-04';
UPDATE transactions SET created_at='2026-12-05';
UPDATE reports SET created_at='2026-12-05';
UPDATE reviews SET created_at='2026-12-06';
UPDATE notifications SET created_at='2026-12-06';
UPDATE transactions SET created_at='2026-12-04 12:00:00' WHERE id IN (1,2,3,4,5,6,9);
UPDATE transactions SET created_at='2026-12-05 12:00:00' WHERE id=7;
UPDATE transactions SET created_at='2026-12-05 18:00:00' WHERE id=8;
UPDATE transactions SET updated_at=COALESCE(held_at,completed_at,cancelled_at,approved_at,IF(status='pending_seller',created_at,'2026-12-05 20:00:00'));
UPDATE offers SET updated_at=created_at;
UPDATE reports SET updated_at=COALESCE(resolved_at,created_at);
UPDATE admin_logs SET created_at='2026-12-06';

INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(3,1,'Blazer maroon','Blazer berpotongan klasik dengan lapisan dalam.',165000,0,'like_new','10 bulan','Tidak ada kekurangan yang diketahui.','Medan Baru',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p16.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(5,4,'Kamera digital compact','Kamera saku berwarna perak untuk dokumentasi sehari-hari.',640000,1,'good','9 bulan','Goresan kecil di bagian belakang.','Medan Kota',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p15.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(4,6,'Sepasang mug keramik','Dua mug warna krem dengan glasir berbintik. Dijual satu paket.',75000,1,'very_good','8 bulan','Tidak ada kekurangan yang diketahui.','Medan Johor',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p14.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(2,3,'Jam tangan kulit klasik','Tali kulit cokelat dengan dial terang.',210000,0,'like_new','7 bulan','Tali sedikit berkerut.','Medan Selayang',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p13.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(6,4,'Headphone over-ear hitam','Bantalan empuk dan warna hitam netral. Masih nyaman untuk mendengarkan musik.',320000,1,'good','6 bulan','Bekas pemakaian ringan pada bantalan.','Medan Baru',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p7.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(3,2,'Sneakers suede burgundy','Sepatu bertali dengan bagian atas berbahan suede merah anggur.',245000,1,'very_good','5 bulan','Sol sedikit berubah warna.','Medan Kota',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p4.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(5,1,'Kardigan rajut ivory','Rajut lembut dengan kancing depan. Potongan longgar dan nyaman untuk dipakai berlapis.',125000,0,'like_new','4 bulan','Tidak ada kekurangan yang diketahui.','Medan Johor',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p3.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(4,4,'Kamera analog vintage','Kamera film dengan bodi perak dan hitam. Cocok untuk belajar fotografi analog.',875000,1,'good','3 bulan','Ada gores halus pada bodi.','Medan Selayang',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p2.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
INSERT INTO items(seller_id,category_id,name,description,price,negotiable,item_condition,usage_duration,defects,location,published_at) VALUES(2,3,'Tas bahu kulit cognac','Kulit berwarna cokelat hangat dengan tali bahu dan penutup ritsleting. Cukup untuk buku kecil dan dompet.',185000,1,'very_good','2 bulan','Bekas lipatan ringan di bagian bawah.','Medan Baru',UTC_TIMESTAMP(6));
SET @item=LAST_INSERT_ID();
INSERT INTO item_photos(item_id,position_no,file_path) VALUES(@item,1,'fixtures/p1.jpg');
INSERT INTO item_methods(item_id,method_id) VALUES(@item,1),(@item,2);
COMMIT;
