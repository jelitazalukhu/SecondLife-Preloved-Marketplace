-- Contoh baca untuk basis demo. Di PDO ganti setiap kemunculan @variabel
-- dengan ? dan bind sesuai urutan. Ambil identitas dari sesi tepercaya.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone='+00:00';
SET @me=3,@room=1,@item=1,@seller=2,@last=0,@before=9223372036854775807;
SET @stamp='9999-12-31 23:59:59.999999',@term='jaket',@cat=1;
-- Katalog. Simpan pasangan waktu dan ID terakhir sebagai cursor.
SELECT i.id,i.name,i.price,i.location,i.item_condition,i.sale_status,i.published_at,p.file_path
FROM items i JOIN users u ON u.id=i.seller_id JOIN item_photos p ON p.item_id=i.id AND p.position_no=1
WHERE i.publication_status='active' AND u.status='active' AND i.sale_status='available'
AND (i.published_at<@stamp OR (i.published_at=@stamp AND i.id<@before))
ORDER BY i.published_at DESC,i.id DESC LIMIT 20;

-- Filter gabungan, buang predikat yang tidak dipilih. Untuk urut termurah
-- halaman berikutnya tambahkan (price>? OR (price=? AND i.id>?)).
-- Termahal membalik operator dan kedua arah ORDER BY. Reserved hanya informasi.
SELECT i.id,i.name,i.price FROM items i JOIN users u ON u.id=i.seller_id
WHERE i.publication_status='active' AND i.sale_status='available' AND u.status='active'
AND MATCH(i.name,i.description) AGAINST('jaket' IN NATURAL LANGUAGE MODE)
AND i.category_id=@cat AND i.location='Medan' AND i.item_condition='good'
AND i.price BETWEEN 1000 AND 200000 ORDER BY i.price,i.id LIMIT 20;
-- Kata pendek / potongan yang tidak terindeks. Escape !, % dan _ sebelum bind.
SELECT id,name FROM items WHERE publication_status='active' AND sale_status='available'
AND (name LIKE CONCAT('%',@term,'%') ESCAPE '!' OR description LIKE CONCAT('%',@term,'%') ESCAPE '!')
ORDER BY published_at DESC,id DESC LIMIT 20;

-- Detail publik. Ambil galeri dan metode hanya sesudah otorisasi detail berhasil.
SELECT i.id,i.name,i.description,i.price,i.negotiable,i.item_condition,i.usage_duration,
 i.defects,i.brand,i.size_label,i.sale_reason,i.location,i.published_at,i.sale_status,i.seller_id,c.name category
FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.seller_id
WHERE i.id=@item AND i.publication_status='active' AND i.sale_status IN ('available','reserved') AND u.status='active';
SELECT file_path FROM item_photos WHERE item_id=@item ORDER BY position_no LIMIT 5;
SELECT h.code,h.name FROM item_methods m JOIN handover_methods h ON h.id=m.method_id WHERE m.item_id=@item;
SELECT id,name,sale_status,publication_status FROM items WHERE seller_id=@me AND id<@before ORDER BY id DESC LIMIT 20;
SELECT w.id,w.item_id,i.name,i.price,i.sale_status,p.file_path
FROM wishlists w LEFT JOIN items i ON i.id=w.item_id AND i.publication_status='active'
LEFT JOIN item_photos p ON p.item_id=i.id AND p.position_no=1
WHERE w.user_id=@me AND w.id<@before ORDER BY w.id DESC LIMIT 20;
-- Jika name NULL, tampilkan hanya keterangan tidak tersedia.
SELECT u.id,u.display_name,u.avatar_path,u.bio,u.location,
 (SELECT AVG(rating) FROM reviews WHERE reviewed_id=u.id AND status='visible') rating,
 (SELECT COUNT(*) FROM reviews WHERE reviewed_id=u.id AND status='visible') review_count,
 (SELECT COUNT(*) FROM transactions WHERE seller_id=u.id AND status='completed') sold
FROM users u WHERE id=@seller AND role='user' AND status='active';
SELECT id,name,price FROM items WHERE seller_id=@seller AND publication_status='active' AND sale_status='available' AND id<@before ORDER BY id DESC LIMIT 20;
SELECT reviewer_id,rating,comment_text,created_at FROM reviews WHERE reviewed_id=@seller AND status='visible' AND id<@before ORDER BY id DESC LIMIT 20;

-- Daftar room kedua peran. Untuk volume besar pisahkan dua cabang dengan UNION ALL.
SELECT c.id,c.item_id,c.buyer_id,i.seller_id,LEFT(m.body,100) preview,m.created_at,
 (SELECT COUNT(*) FROM messages x WHERE x.conversation_id=c.id AND x.read_at IS NULL AND x.sender_id<>@me) unread
FROM conversations c JOIN items i ON i.id=c.item_id
LEFT JOIN messages m ON m.id=(SELECT MAX(x.id) FROM messages x WHERE x.conversation_id=c.id)
WHERE c.buyer_id=@me OR i.seller_id=@me ORDER BY m.id DESC,c.id DESC LIMIT 20;
-- Poll per room. Muat awal dengan id<@before DESC LIMIT 50, lalu balik di UI.
SELECT m.id,m.sender_id,m.body,m.created_at,m.read_at FROM messages m
JOIN conversations c ON c.id=m.conversation_id JOIN items i ON i.id=c.item_id
WHERE c.id=@room AND (c.buyer_id=@me OR i.seller_id=@me) AND m.id>@last ORDER BY m.id LIMIT 50;
-- Poll status baca terpisah bila perlu. Batasi sampai pesan yang benar-benar terlihat.
-- UPDATE messages m JOIN conversations c ON c.id=m.conversation_id JOIN items i ON i.id=c.item_id
-- SET m.read_at=UTC_TIMESTAMP(6) WHERE c.id=@room AND @me IN (c.buyer_id,i.seller_id)
-- AND m.sender_id<>@me AND m.read_at IS NULL AND m.id<=@last;
SELECT o.id,o.amount,o.status FROM offers o JOIN conversations c ON c.id=o.conversation_id
JOIN items i ON i.id=c.item_id WHERE c.id=@room AND @me IN(c.buyer_id,i.seller_id) AND o.live_slot=1;
SELECT id,item_name,final_price,status,created_at FROM transactions WHERE buyer_id=@me AND id<@before ORDER BY id DESC LIMIT 20;
SELECT id,item_name,final_price,status,created_at FROM transactions WHERE seller_id=@me AND status='pending_seller' AND id<@before ORDER BY id DESC LIMIT 20;
SELECT t.*,h.name FROM transactions t JOIN handover_methods h ON h.id=t.method_id
WHERE t.id=1 AND @me IN(t.buyer_id,t.seller_id);
SELECT COUNT(*) unread FROM notifications WHERE recipient_id=@me AND read_at IS NULL;
SELECT id,title,body,read_at,created_at FROM notifications WHERE recipient_id=@me AND id<@before ORDER BY id DESC LIMIT 20;
-- UPDATE notifications SET read_at=UTC_TIMESTAMP(6) WHERE recipient_id=@me AND id=1 AND read_at IS NULL;
-- Untuk tandai semua ganti id=1 dengan id<=batas yang dilihat.
SELECT id,status,reason,resolved_at FROM reports WHERE reporter_id=@me AND id<@before ORDER BY id DESC LIMIT 20;
SELECT COUNT(*) sold,COALESCE(SUM(final_price),0) total FROM transactions WHERE seller_id=@me AND status='completed';

-- Hanya sesudah pemeriksaan role admin aktif.
SELECT (SELECT COUNT(*) FROM users WHERE role='user') members,
 (SELECT COUNT(*) FROM items WHERE publication_status='active' AND sale_status='available') available_public,
 (SELECT COUNT(*) FROM items WHERE sale_status='reserved') reserved_total,
 (SELECT COUNT(*) FROM items WHERE sale_status='sold') sold_total,
 (SELECT COUNT(*) FROM reports WHERE status='pending') pending_reports;
SELECT status,COUNT(*) total,SUM(IF(held_at IS NULL,0,1)) held FROM transactions GROUP BY status;
SELECT id,reason,item_id,user_id,created_at FROM reports WHERE status='pending' AND id>@last ORDER BY id LIMIT 20;
