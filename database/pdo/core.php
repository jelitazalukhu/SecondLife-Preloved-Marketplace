<?php
declare(strict_types=1);
// Panggil dari layanan setelah validasi sesi dan CSRF. Aktor berasal dari sesi.
function connectSL(): PDO
{
    $p = new PDO(getenv("SL_DSN"), getenv("SL_USER"), getenv("SL_PASS") ?: "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $p->exec("SET time_zone='+00:00', sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $p;
}
function q(PDO $p, string $sql, ...$args): PDOStatement
{
    $s = $p->prepare($sql);
    $s->execute($args);
    return $s;
}
function need($ok, string $why = "Aksi tidak diizinkan atau data sudah berubah"): void
{
    if (!$ok) {
        throw new DomainException($why);
    }
}
function row(PDO $p, string $sql, ...$args): array
{
    $r = q($p, $sql, ...$args)->fetch();
    need($r);
    return $r;
}
function atomic(PDO $p, callable $fn)
{
    for ($i = 0; ; $i++) {
        $p->beginTransaction();
        try {
            $v = $fn();
            $p->commit();
            return $v;
        } catch (Throwable $e) {
            if ($p->inTransaction()) {
                $p->rollBack();
            }
            if (
                $i < 2 &&
                $e instanceof PDOException &&
                in_array($e->errorInfo[1] ?? 0, [1020, 1205, 1213], true)
            ) {
                usleep(random_int(15000, 90000));
                continue;
            }
            throw $e;
        }
    }
}
function account(PDO $p, int $id, string $role = "user"): void
{
    $u = row($p, "SELECT role,status FROM users WHERE id=? FOR UPDATE", $id);
    need($u["role"] === $role && $u["status"] === "active");
}
function itemLock(PDO $p, int $id): array
{
    return row($p, "SELECT * FROM items WHERE id=? FOR UPDATE", $id);
}
function notice(PDO $p, int $u, string $type, string $col, int $id, string $suffix = ""): void
{
    need(
        in_array(
            $col,
            ["transaction_id", "offer_id", "item_id", "message_id", "user_id", "review_id", "report_id"],
            true,
        ),
    );
    $labels = [
        "visible" => "Ulasan ditampilkan kembali",
        "hidden" => "Ulasan disembunyikan",
        "reactivated" => "Akun aktif kembali",
        "released" => "Penahanan dicabut",
        "restored" => "Moderasi dicabut",
        "resolved" => "Laporan ditindaklanjuti",
        "dismissed" => "Laporan ditutup",
        "offer_new" => "Tawaran baru",
        "review_new" => "Ulasan baru",
        "sold" => "Barang terjual",
        "available" => "Barang tersedia kembali",
        "withdrawn" => "Pengajuan ditarik",
        "rejected" => "Pengajuan ditolak",
        "reserved" => "Reservasi disetujui",
        "completed" => "Transaksi selesai",
        "cancelled" => "Reservasi dibatalkan",
        "closed" => "Permintaan ditutup",
        "superseded" => "Tawaran tidak berlaku",
        "pending_seller" => "Permintaan baru",
        "message" => "Pesan baru",
        "accepted" => "Tawaran diterima",
        "held" => "Reservasi ditahan",
        "moderated" => "Barang disembunyikan",
        "suspended" => "Akun ditangguhkan",
    ];
    $summary = [
        "message" => "Ada pesan baru di percakapanmu.",
        "offer_new" => "Buka percakapan untuk meninjau harga yang diajukan.",
        "accepted" => "Harga sudah disepakati. Pembeli dapat mengajukan permintaan ambil.",
        "pending_seller" => "Tinjau harga dan cara penyerahan sebelum memberi keputusan.",
        "reserved" => "Barang sudah dipesan. Buka detail untuk melihat status terbaru.",
        "completed" => "Serah terima telah dikonfirmasi. Kamu bisa memberikan ulasan.",
        "cancelled" => "Buka riwayat untuk melihat alasan pembatalan.",
        "held" => "Reservasi dijeda selama peninjauan admin.",
        "closed" => "Permintaan tidak lagi aktif. Periksa riwayat untuk melihat alasannya.",
        "superseded" => "Syarat transaksi berubah atau ada keputusan baru.",
        "review_new" => "Lihat penilaian terbaru di profilmu.",
        "sold" => "Barang yang kamu simpan sudah terjual.",
        "available" => "Barang yang kamu simpan tersedia lagi.",
        "resolved" => "Admin telah menindaklanjuti laporanmu.",
        "dismissed" => "Peninjauan selesai tanpa tindakan lanjutan.",
    ];
    q(
        $p,
        "INSERT INTO notifications(recipient_id,event_key,event_type,title,body,$col) VALUES(?,?,?,?,?,?)",
        $u,
        "$col.$id.$type.$suffix",
        $type,
        $labels[$type] ?? $type,
        $summary[$type] ?? "Buka detail untuk melihat perubahan.",
        $id,
    );
}
// Dalam transaksi yang sudah mengunci barang. Filter peserta opsional untuk suspensi pembeli.
function invalidate(PDO $p, int $item, string $reason, int $except = 0, int $buyer = 0): void
{
    foreach (
        q(
            $p,
            "SELECT * FROM transactions WHERE item_id=? AND status='pending_seller' AND conversation_id<>? AND (?=0 OR buyer_id=?) FOR UPDATE",
            $item,
            $except,
            $buyer,
            $buyer,
        )
        as $t
    ) {
        q($p, "UPDATE transactions SET status='closed',closed_reason=? WHERE id=?", $reason, $t["id"]);
        foreach (["buyer_id", "seller_id"] as $k) {
            notice($p, $t[$k], "closed", "transaction_id", $t["id"]);
        }
    }
    foreach (
        q(
            $p,
            "SELECT o.id,c.buyer_id,i.seller_id FROM offers o JOIN conversations c ON c.id=o.conversation_id JOIN items i ON i.id=c.item_id WHERE i.id=? AND c.id<>? AND o.live_slot=1 AND (?=0 OR c.buyer_id=?) FOR UPDATE",
            $item,
            $except,
            $buyer,
            $buyer,
        )
        as $o
    ) {
        q($p, "UPDATE offers SET status='superseded',ended_reason=? WHERE id=?", $reason, $o["id"]);
        foreach (["buyer_id", "seller_id"] as $k) {
            notice($p, $o[$k], "superseded", "offer_id", $o["id"]);
        }
    }
}
function terms(PDO $p, array $i, int $room, int $method): array
{
    need($i["sale_status"] === "available" && $i["publication_status"] === "active");
    row($p, "SELECT id FROM item_methods WHERE item_id=? AND method_id=? FOR UPDATE", $i["id"], $method);
    $o = q(
        $p,
        "SELECT * FROM offers WHERE conversation_id=? AND status='accepted' FOR UPDATE",
        $room,
    )->fetch();
    if ($o) {
        need($i["negotiable"] && $o["revision"] == $i["revision"] && $o["listing_price"] == $i["price"]);
    }
    return [$o["id"] ?? null, $o["amount"] ?? $i["price"]];
}
function requestItem(
    PDO $p,
    int $actor,
    int $room,
    int $method,
    int $revision,
    ?int $expectedOffer,
    string $key,
): int {
    return atomic($p, function () use ($p, $actor, $room, $method, $revision, $expectedOffer, $key) {
        $c = row($p, "SELECT * FROM conversations WHERE id=? AND buyer_id=?", $room, $actor);
        $i = itemLock($p, $c["item_id"]);
        account($p, $actor);
        account($p, $i["seller_id"]);
        need($actor != $i["seller_id"]);
        $old = q(
            $p,
            "SELECT * FROM transactions WHERE buyer_id=? AND request_key=? FOR UPDATE",
            $actor,
            $key,
        )->fetch();
        if ($old) {
            need(
                $old["conversation_id"] == $room &&
                    $old["method_id"] == $method &&
                    $old["revision"] == $revision &&
                    ($old["offer_id"] ?? 0) === ($expectedOffer ?? 0),
            );
            return $old["id"];
        }
        [$offer, $price] = terms($p, $i, $room, $method);
        need($revision == $i["revision"] && $offer === $expectedOffer);
        $cover = row(
            $p,
            "SELECT file_path FROM item_photos WHERE item_id=? AND position_no=1 FOR UPDATE",
            $i["id"],
        );
        $o = q(
            $p,
            "SELECT id FROM offers WHERE conversation_id=? AND status='pending' FOR UPDATE",
            $room,
        )->fetchColumn();
        if ($o) {
            q($p, "UPDATE offers SET status='superseded',ended_reason='Ambil harga katalog' WHERE id=?", $o);
            foreach ([$actor, $i["seller_id"]] as $u) {
                notice($p, $u, "superseded", "offer_id", $o);
            }
        }
        q(
            $p,
            "INSERT INTO transactions(item_id,conversation_id,buyer_id,seller_id,offer_id,method_id,request_key,revision,item_name,cover_path,final_price) VALUES(?,?,?,?,?,?,?,?,?,?,?)",
            $i["id"],
            $room,
            $actor,
            $i["seller_id"],
            $offer,
            $method,
            $key,
            $revision,
            $i["name"],
            $cover["file_path"],
            $price,
        );
        $id = (int) $p->lastInsertId();
        notice($p, $i["seller_id"], "pending_seller", "transaction_id", $id);
        return $id;
    });
}
function decide(PDO $p, int $actor, int $id, string $action, string $reason = ""): void
{
    atomic($p, function () use ($p, $actor, $id, $action, $reason) {
        $i = itemLock($p, row($p, "SELECT item_id FROM transactions WHERE id=?", $id)["item_id"]);
        $t = row($p, "SELECT * FROM transactions WHERE id=? FOR UPDATE", $id);
        $b = (int) $t["buyer_id"];
        $s = (int) $t["seller_id"];
        $admin = $action === "admin_cancel";
        if ($admin) {
            account($p, $actor, "admin");
            need($t["held_at"] !== null && $i["publication_status"] === "moderated");
        } else {
            account($p, $s);
            account($p, $b);
            need(in_array($actor, [$s, $b], true) && !$t["held_at"] && $i["publication_status"] === "active");
        }
        $pending = $t["status"] === "pending_seller";
        need(
            $pending
                ? $i["sale_status"] === "available"
                : $t["status"] === "reserved" && $i["sale_status"] === "reserved",
        );
        $sale = null;
        if ($action === "approve") {
            need($pending && $actor === $s);
            [$o, $price] = terms($p, $i, $t["conversation_id"], $t["method_id"]);
            need($t["revision"] == $i["revision"] && $o === $t["offer_id"] && $price == $t["final_price"]);
            $state = $sale = "reserved";
            q($p, "UPDATE transactions SET status='reserved',approved_at=UTC_TIMESTAMP(6) WHERE id=?", $id);
            invalidate($p, $i["id"], "Reservasi lain", $t["conversation_id"]);
        } elseif ($action === "complete") {
            need(!$pending && $actor === $s);
            $state = "completed";
            $sale = "sold";
            q($p, "UPDATE transactions SET status='completed',completed_at=UTC_TIMESTAMP(6) WHERE id=?", $id);
        } elseif ($action === "cancel" || $admin) {
            need(!$pending && trim($reason) !== "");
            $state = "cancelled";
            $sale = "available";
            q(
                $p,
                "UPDATE transactions SET status='cancelled',cancelled_at=UTC_TIMESTAMP(6),cancelled_by=?,cancel_reason=?,held_at=NULL,hold_reason=NULL WHERE id=?",
                $actor,
                $reason,
                $id,
            );
            invalidate($p, $i["id"], "Reservasi dibatalkan");
            if ($admin) {
                q(
                    $p,
                    "INSERT INTO admin_logs(admin_id,action,reason,transaction_id) VALUES(?,'cancel',?,?)",
                    $actor,
                    $reason,
                    $id,
                );
            }
        } else {
            need(
                $pending &&
                    (($action === "reject" && $actor === $s) || ($action === "withdraw" && $actor === $b)),
            );
            $state = $action === "reject" ? "rejected" : "withdrawn";
            q($p, "UPDATE transactions SET status=? WHERE id=?", $state, $id);
        }
        if ($sale) {
            need(
                q(
                    $p,
                    "UPDATE items SET sale_status=? WHERE id=? AND sale_status=?",
                    $sale,
                    $i["id"],
                    $i["sale_status"],
                )->rowCount() === 1,
            );
            if ($i["publication_status"] === "active") {
                foreach (q($p, "SELECT user_id FROM wishlists WHERE item_id=? FOR UPDATE", $i["id"]) as $w) {
                    notice($p, $w["user_id"], $sale, "item_id", $i["id"], (string) $id);
                };
            }
        }
        foreach ([$s, $b] as $u) {
            notice($p, $u, $state, "transaction_id", $id);
        }
    });
}
