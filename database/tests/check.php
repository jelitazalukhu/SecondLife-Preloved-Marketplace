<?php
declare(strict_types=1);
require __DIR__.'/../pdo/actions.php';
need(PHP_SAPI==='cli');
$p=connectSL();need($p->query('SELECT DATABASE()')->fetchColumn()==='secondlife_test');
function val($sql,...$v){global $p;return q($p,$sql,...$v)->fetchColumn();}
function deny(callable $f){
    try{$f();}catch(DomainException $e){return;}catch(PDOException $e){
        if(in_array($e->errorInfo[1],[1062,1452,3819,4025],true))return;
        throw $e;
    }
    throw new Exception('Seharusnya ditolak');
}
function pass($n){echo "OK $n\n";}
if(isset($argv[1])){
    try{decide($p,2,(int)$argv[1],$argv[2],'Uji dua koneksi');echo "COMMIT\n";}
    catch(DomainException $e){echo "BLOCK\n";}exit;
}
echo val('SELECT VERSION()')."\n";
need(val('SELECT COUNT(*) FROM users')==6 && val('SELECT COUNT(*) FROM transactions')==9);
foreach(q($p,'SELECT password_hash FROM users') as $u)need(password_verify('DemoLokal!26',$u['password_hash']));
pass(1);
deny(fn()=>q($p,"UPDATE users SET email='RANI@example.test' WHERE id=3"));pass(2);
deny(fn()=>q($p,'UPDATE items SET price=0 WHERE id=1'));
deny(fn()=>q($p,"INSERT INTO item_photos(item_id,position_no,file_path) VALUES(1,6,'x')"));pass(3);
bookmark($p,6,1);need(val('SELECT COUNT(*) FROM wishlists WHERE user_id=6 AND item_id=1')==1);pass(4);
deny(fn()=>bookmark($p,2,1));pass(5);
need(openRoom($p,3,1)===openRoom($p,3,1));pass(6);
deny(fn()=>sendText($p,6,1,'Hai','a'));pass(7);
need(sendText($p,3,1,'Hai','b')===sendText($p,3,1,'Hai','b'));
need(val("SELECT COUNT(*) FROM notifications WHERE event_type='message'")==1);pass(8);
deny(fn()=>bid($p,5,6,100001,1,'high'));deny(fn()=>bid($p,5,6,0,1,'low'));pass(9);
decide($p,3,3,'cancel','Jadwal berubah');need(val("SELECT sale_status FROM items WHERE id=2")==='available');pass(17);
deny(fn()=>bid($p,3,3,90000,1,'fixed'));pass(10);
$o=bid($p,5,6,76000,1,'ok');answerBid($p,2,$o,'accepted');
need(val('SELECT price FROM items WHERE id=6')==100000 && val('SELECT sale_status FROM items WHERE id=6')==='available');pass(11);
$x=requestItem($p,5,6,1,1,$o,'new');need($x===requestItem($p,5,6,1,1,$o,'new'));
deny(fn()=>requestItem($p,5,6,1,1,$o,'again'));pass(13);
reprice($p,2,6,1,95000);
need(val("SELECT COUNT(*) FROM transactions WHERE id=? AND status='closed' AND final_price=76000",$x)==1 && val("SELECT status FROM offers WHERE id=?",$o)==='superseded');pass(12);
deny(fn()=>decide($p,2,5,'complete'));deny(fn()=>decide($p,2,5,'cancel','Ulang'));pass(19);
deny(fn()=>requestItem($p,4,5,1,1,null,'sold'));pass(20);
deny(fn()=>reviewSL($p,3,1,5));pass(21);deny(fn()=>reviewSL($p,2,5,4));pass(22);
need(!val('SELECT id FROM notifications WHERE id=1 AND recipient_id=6'));pass(23);
deny(fn()=>q($p,"INSERT INTO reports(reporter_id,item_id,reason) VALUES(3,5,'misleading')"));pass(24);
deny(fn()=>q($p,"INSERT INTO item_methods(item_id,method_id) VALUES(1,9999)"));pass(28);
deny(fn()=>moderate($p,2,'item',1,'Uji'));
deny(fn()=>decide($p,2,9,'complete'));decide($p,1,9,'admin_cancel','Pemeriksaan');
need(val("SELECT COUNT(*) FROM items WHERE id=7 AND publication_status='moderated' AND sale_status='available'")==1);
$z=requestItem($p,5,6,1,2,null,'hold');decide($p,2,$z,'approve');
$other=openRoom($p,5,2);$y=requestItem($p,5,$other,1,1,null,'pending');
moderate($p,1,'user',5,'Uji suspensi');
need(val('SELECT held_at FROM transactions WHERE id=?',$z) && val('SELECT status FROM transactions WHERE id=?',$y)==='closed');
deny(fn()=>decide($p,2,$z,'complete'));pass(25);
moderate($p,1,'item',3,'Tinjau');need(val("SELECT COUNT(*) FROM items JOIN transactions t ON t.item_id=items.id WHERE items.id=3 AND publication_status='moderated' AND t.status='completed'")==1);pass(26);
need(val("SELECT SUM(final_price) FROM transactions WHERE status='completed'")==100000 && val("SELECT COUNT(*) FROM items WHERE sale_status='sold'")==1);pass(27);
$room=openRoom($p,6,1);bid($p,6,$room,75000,1,'loser');
$r=requestItem($p,3,3,1,1,null,'finish');decide($p,2,$r,'approve');decide($p,2,$r,'complete');
need(val("SELECT sale_status FROM items WHERE id=2")==='sold');pass(16);
deny(fn()=>sendText($p,4,4,'Tidak boleh','loser'));sendText($p,3,3,'Terima kasih','winner');

deny(fn()=>restoreSL($p,1,'item',6,'Masih ditangguhkan'));
restoreSL($p,1,'user',5,'Selesai ditinjau');
restoreSL($p,1,'item',6,'Layak dipulihkan');
need(!val('SELECT held_at FROM transactions WHERE id=?',$z));
deny(fn()=>reportSL($p,2,'item',1,'fraud',null));
$rid=reportSL($p,3,'user',4,'other','Keterangan uji');
deny(fn()=>reportSL($p,3,'user',4,'other','Keterangan uji'));
resolveSL($p,1,$rid,'dismissed','Sudah diperiksa');
deny(fn()=>resolveSL($p,1,$rid,'resolved','Ulang'));
echo "OK pemulihan dan laporan\n";

// Benturkan notifikasi terakhir agar rollback juga membatalkan penutupan pesaing.
$p->beginTransaction();
try {
    q($p,"UPDATE transactions SET status='reserved',approved_at=UTC_TIMESTAMP(6) WHERE id=1");
    deny(fn()=>q($p,"UPDATE transactions SET status='reserved',approved_at=UTC_TIMESTAMP(6) WHERE id=2"));
} finally {$p->rollBack();}
q($p,"INSERT INTO notifications(recipient_id,event_key,event_type,title,body,transaction_id) VALUES(3,'transaction_id.1.reserved.','test','Uji','Konflik sengaja',1)");
deny(fn()=>decide($p,2,1,'approve'));
need(val("SELECT COUNT(*) FROM transactions WHERE item_id=1 AND status='pending_seller'")==2);
need(val("SELECT sale_status FROM items WHERE id=1")==='available');
need(val("SELECT status FROM offers WHERE request_key='loser'")==='pending');
q($p,"DELETE FROM notifications WHERE recipient_id=3 AND event_key='transaction_id.1.reserved.' AND event_type='test'");
echo "OK slot unik dan rollback. Lanjutkan race.py\n";
