-- Audit hanya baca. Semua SELECT sesudah versi harus kosong. LIMIT membatasi keluaran.
SELECT VERSION(),DATABASE(),@@foreign_key_checks,@@session.sql_mode;
SELECT i.id,'galeri/metode' problem FROM items i WHERE
 (SELECT COUNT(*) FROM item_photos p WHERE p.item_id=i.id)=0 OR
 (SELECT COUNT(*) FROM item_photos p WHERE p.item_id=i.id)<>(SELECT MAX(position_no) FROM item_photos p WHERE p.item_id=i.id)
 OR NOT EXISTS(SELECT 1 FROM item_methods m WHERE m.item_id=i.id) LIMIT 50;
SELECT i.id,'pemenang' problem FROM items i LEFT JOIN transactions t ON t.item_id=i.id AND t.winner_slot=1
 WHERE i.sale_status<>CASE t.status WHEN 'completed' THEN 'sold' WHEN 'reserved' THEN 'reserved' ELSE 'available' END
 OR (t.status='reserved' AND (t.held_at IS NOT NULL)<>(i.publication_status='moderated')) LIMIT 50;
SELECT w.id FROM wishlists w JOIN items i ON i.id=w.item_id WHERE w.user_id=i.seller_id LIMIT 50;
SELECT c.id FROM conversations c JOIN items i ON i.id=c.item_id WHERE c.buyer_id=i.seller_id LIMIT 50;
SELECT m.id FROM messages m JOIN conversations c ON c.id=m.conversation_id JOIN items i ON i.id=c.item_id WHERE m.sender_id NOT IN(c.buyer_id,i.seller_id) LIMIT 50;
SELECT t.id FROM transactions t JOIN items i ON i.id=t.item_id JOIN users b ON b.id=t.buyer_id JOIN users s ON s.id=t.seller_id
 LEFT JOIN offers o ON o.id=t.offer_id WHERE (t.offer_id IS NOT NULL AND (o.amount<>t.final_price OR o.accepted_at IS NULL))
 OR (t.status='pending_seller' AND (i.sale_status<>'available' OR i.publication_status<>'active' OR b.status<>'active' OR s.status<>'active'
 OR t.revision<>i.revision OR t.final_price<>COALESCE(o.amount,i.price) OR (o.id IS NOT NULL AND o.status<>'accepted')
 OR NOT EXISTS(SELECT 1 FROM item_methods m WHERE m.item_id=i.id AND m.method_id=t.method_id))) LIMIT 50;
SELECT r.id FROM reviews r JOIN transactions t ON t.id=r.transaction_id WHERE t.status<>'completed' OR r.reviewer_id NOT IN(t.buyer_id,t.seller_id) OR r.reviewed_id NOT IN(t.buyer_id,t.seller_id) LIMIT 50;
SELECT r.id FROM reports r JOIN items i ON i.id=r.item_id WHERE r.reporter_id=i.seller_id LIMIT 50;
SELECT l.id FROM admin_logs l JOIN users u ON u.id=l.admin_id WHERE u.role<>'admin' LIMIT 50;
SELECT o.id FROM offers o JOIN conversations c ON c.id=o.conversation_id JOIN items i ON i.id=c.item_id
 WHERE o.status='pending' AND (i.negotiable=0 OR i.sale_status<>'available' OR i.publication_status<>'active' OR i.revision<>o.revision OR i.price<>o.listing_price
 OR EXISTS(SELECT 1 FROM transactions t WHERE t.conversation_id=c.id AND t.room_slot=1)) LIMIT 50;
