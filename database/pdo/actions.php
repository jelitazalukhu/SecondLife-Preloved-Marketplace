<?php
declare(strict_types=1);
require_once __DIR__ . "/core.php";
function visibleItem(PDO $p, int $actor, int $id, bool $reserved = false): array
{
    $i = itemLock($p, $id);
    account($p, $actor);
    account($p, $i["seller_id"]);
    need(
        $actor != $i["seller_id"] &&
            $i["publication_status"] === "active" &&
            ($i["sale_status"] === "available" || ($reserved && $i["sale_status"] === "reserved")),
    );
    return $i;
}
function bookmark(PDO $p, int $actor, int $id): void
{
    atomic($p, function () use ($p, $actor, $id) {
        visibleItem($p, $actor, $id, true);
        q(
            $p,
            "INSERT INTO wishlists(user_id,item_id) VALUES(?,?) ON DUPLICATE KEY UPDATE user_id=user_id",
            $actor,
            $id,
        );
    });
}
function openRoom(PDO $p, int $actor, int $id): int
{
    return atomic($p, function () use ($p, $actor, $id) {
        visibleItem($p, $actor, $id);
        q(
            $p,
            "INSERT INTO conversations(item_id,buyer_id) VALUES(?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",
            $id,
            $actor,
        );
        return (int) $p->lastInsertId();
    });
}
function sendText(PDO $p, int $actor, int $room, string $body, string $key): int
{
    return atomic($p, function () use ($p, $actor, $room, $body, $key) {
        need(trim($body) !== "" && preg_match('//u',$body) && preg_match_all('/./us',$body)<=4000, "Pesan kosong atau terlalu panjang.");
        $c = row($p, "SELECT * FROM conversations WHERE id=?", $room);
        $i = itemLock($p, $c["item_id"]);
        $b = $c["buyer_id"];
        $s = $i["seller_id"];
        need(($actor == $b || $actor == $s) && $i["publication_status"] === "active");
        account($p, $b);
        account($p, $s);
        if ($i["sale_status"] !== "available") {
            row(
                $p,
                "SELECT id FROM transactions WHERE conversation_id=? AND winner_slot=1 AND held_at IS NULL FOR UPDATE",
                $room,
            );
        }
        $old = q(
            $p,
            "SELECT * FROM messages WHERE sender_id=? AND request_key=? FOR UPDATE",
            $actor,
            $key,
        )->fetch();
        if ($old) {
            need($old["conversation_id"] == $room && $old["body"] === $body);
            return $old["id"];
        }
        q(
            $p,
            "INSERT INTO messages(conversation_id,sender_id,body,request_key) VALUES(?,?,?,?)",
            $room,
            $actor,
            $body,
            $key,
        );
        $id = (int) $p->lastInsertId();
        notice($p, $actor == $b ? $s : $b, "message", "message_id", $id);
        return $id;
    });
}
function bid(
    PDO $p,
    int $actor,
    int $room,
    int $amount,
    int $revision,
    string $key,
    ?int $replace = null,
): int {
    return atomic($p, function () use ($p, $actor, $room, $amount, $revision, $key, $replace) {
        $c = row($p, "SELECT * FROM conversations WHERE id=? AND buyer_id=?", $room, $actor);
        $i = visibleItem($p, $actor, $c["item_id"]);
        need($i["negotiable"] && $amount > 0 && $amount <= $i["price"] && $revision == $i["revision"]);
        $old = q(
            $p,
            "SELECT * FROM offers WHERE conversation_id=? AND request_key=? FOR UPDATE",
            $room,
            $key,
        )->fetch();
        if ($old) {
            need($old["amount"] == $amount && $old["revision"] == $revision);
            return $old["id"];
        }
        need(
            !q(
                $p,
                "SELECT id FROM transactions WHERE conversation_id=? AND room_slot=1 FOR UPDATE",
                $room,
            )->fetch(),
        );
        $live = q(
            $p,
            "SELECT id FROM offers WHERE conversation_id=? AND live_slot=1 FOR UPDATE",
            $room,
        )->fetchColumn();
        need(($live ?: null) === $replace);
        if ($live) {
            q($p, "UPDATE offers SET status='superseded',ended_reason='Negosiasi ulang' WHERE id=?", $live);
            foreach ([$actor, $i["seller_id"]] as $u) {
                notice($p, $u, "superseded", "offer_id", $live);
            }
        }
        q(
            $p,
            "INSERT INTO offers(conversation_id,request_key,amount,listing_price,revision) VALUES(?,?,?,?,?)",
            $room,
            $key,
            $amount,
            $i["price"],
            $revision,
        );
        $id = (int) $p->lastInsertId();
        notice($p, $i["seller_id"], "offer_new", "offer_id", $id);
        return $id;
    });
}
function answerBid(PDO $p, int $actor, int $id, string $state): void
{
    atomic($p, function () use ($p, $actor, $id, $state) {
        $c = row(
            $p,
            "SELECT c.* FROM conversations c JOIN offers o ON o.conversation_id=c.id WHERE o.id=?",
            $id,
        );
        $i = visibleItem($p, $c["buyer_id"], $c["item_id"]);
        $o = row($p, "SELECT * FROM offers WHERE id=? AND status='pending' FOR UPDATE", $id);
        need($i["negotiable"] && $o["revision"] == $i["revision"] && $o["listing_price"] == $i["price"]);
        $withdraw = $state === "withdrawn";
        need(
            $withdraw
                ? $actor == $c["buyer_id"]
                : $actor == $i["seller_id"] && in_array($state, ["accepted", "rejected"], true),
        );
        q(
            $p,
            "UPDATE offers SET status=?,accepted_at=IF(?='accepted',UTC_TIMESTAMP(6),NULL) WHERE id=?",
            $state,
            $state,
            $id,
        );
        notice($p, $withdraw ? $i["seller_id"] : $c["buyer_id"], $state, "offer_id", $id);
    });
}
function reprice(PDO $p, int $actor, int $id, int $revision, int $price): void
{
    atomic($p, function () use ($p, $actor, $id, $revision, $price) {
        $i = itemLock($p, $id);
        account($p, $actor);
        need(
            $actor == $i["seller_id"] &&
                $i["sale_status"] === "available" &&
                $i["publication_status"] !== "moderated" &&
                $revision == $i["revision"] &&
                $price > 0 &&
                $price != $i["price"],
        );
        invalidate($p, $id, "Harga berubah");
        q($p, "UPDATE items SET price=?,revision=revision+1 WHERE id=?", $price, $id);
    });
}
function reviewSL(PDO $p, int $actor, int $id, int $stars, ?string $comment = null): void
{
    atomic($p, function () use ($p, $actor, $id, $stars, $comment) {
        account($p, $actor);
        need($stars>=1 && $stars<=5, "Rating harus 1–5.");
        $t = row($p, "SELECT * FROM transactions WHERE id=? AND status='completed' FOR UPDATE", $id);
        need($actor == $t["buyer_id"] || $actor == $t["seller_id"]);
        $u = $actor == $t["buyer_id"] ? $t["seller_id"] : $t["buyer_id"];
        q(
            $p,
            "INSERT INTO reviews(transaction_id,reviewer_id,reviewed_id,rating,comment_text) VALUES(?,?,?,?,?)",
            $id,
            $actor,
            $u,
            $stars,
            $comment,
        );
        notice($p, $u, "review_new", "review_id", (int) $p->lastInsertId());
    });
}
// Dipanggil dalam transaksi admin. Satu log per objek terdampak.
function hideLocked(PDO $p, int $admin, int $id, string $reason): void
{
    $i = itemLock($p, $id);
    invalidate($p, $id, "Moderasi");
    if ($i["publication_status"] !== "moderated") {
        q(
            $p,
            "UPDATE items SET restore_status=publication_status,publication_status='moderated',revision=revision+1 WHERE id=?",
            $id,
        );
        q(
            $p,
            "INSERT INTO admin_logs(admin_id,action,reason,item_id) VALUES(?,'hide',?,?)",
            $admin,
            $reason,
            $id,
        );
        notice($p, $i["seller_id"], "moderated", "item_id", $id, $p->lastInsertId());
    }
    $t = q(
        $p,
        "SELECT * FROM transactions WHERE item_id=? AND status='reserved' AND held_at IS NULL FOR UPDATE",
        $id,
    )->fetch();
    if ($t) {
        q($p, "UPDATE transactions SET held_at=UTC_TIMESTAMP(6),hold_reason=? WHERE id=?", $reason, $t["id"]);
        q(
            $p,
            "INSERT INTO admin_logs(admin_id,action,reason,transaction_id) VALUES(?,'hold',?,?)",
            $admin,
            $reason,
            $t["id"],
        );
        $event = $p->lastInsertId();
        foreach (["buyer_id", "seller_id"] as $k) {
            notice($p, $t[$k], "held", "transaction_id", $t["id"], $event);
        }
    }
}
function moderate(PDO $p, int $admin, string $target, int $id, string $reason): void
{
    atomic($p, function () use ($p, $admin, $target, $id, $reason) {
        account($p, $admin, "admin");
        need(trim($reason) !== "");
        if ($target === "item") {
            hideLocked($p, $admin, $id, $reason);
            return;
        }
        need($target === "user");
        account($p, $id);
        q($p, "UPDATE users SET status='suspended',session_version=session_version+1 WHERE id=?", $id);
        q(
            $p,
            "INSERT INTO admin_logs(admin_id,action,reason,user_id) VALUES(?,'suspend',?,?)",
            $admin,
            $reason,
            $id,
        );
        notice($p, $id, "suspended", "user_id", $id, $p->lastInsertId());
        // Kunci akun menahan penulis lain. Baca kondisi terkini, termasuk ruang pembeli.
        $ids = q($p, "SELECT id FROM items WHERE seller_id=? FOR UPDATE", $id)->fetchAll(PDO::FETCH_COLUMN);
        $rooms = q($p, "SELECT item_id FROM conversations WHERE buyer_id=? FOR UPDATE", $id)->fetchAll(
            PDO::FETCH_COLUMN,
        );
        $all = array_unique(array_merge($ids, $rooms));
        sort($all, SORT_NUMERIC);
        foreach ($all as $item) {
            $i = itemLock($p, $item);
            if (
                $i["seller_id"] == $id ||
                q(
                    $p,
                    "SELECT id FROM transactions WHERE item_id=? AND buyer_id=? AND status='reserved' FOR UPDATE",
                    $item,
                    $id,
                )->fetch()
            ) {
                hideLocked($p, $admin, $item, $reason);
            } else {
                invalidate($p, $item, "Akun ditangguhkan", 0, $id);
            }
        }
    });
}
function restoreSL(PDO $p, int $admin, string $target, int $id, string $reason): void
{
    atomic($p, function () use ($p, $admin, $target, $id, $reason) {
        account($p, $admin, "admin");
        need(trim($reason) !== "");
        if ($target === "user") {
            need(
                q(
                    $p,
                    "UPDATE users SET status='active',session_version=session_version+1 WHERE id=? AND role='user' AND status='suspended'",
                    $id,
                )->rowCount() === 1,
            );
            q(
                $p,
                "INSERT INTO admin_logs(admin_id,action,reason,user_id) VALUES(?,'reactivate',?,?)",
                $admin,
                $reason,
                $id,
            );
            notice($p, $id, "reactivated", "user_id", $id, $p->lastInsertId());
            return;
        }
        need($target === "item");
        $i = itemLock($p, $id);
        need($i["publication_status"] === "moderated");
        account($p, $i["seller_id"]);
        $t = q(
            $p,
            "SELECT * FROM transactions WHERE item_id=? AND status='reserved' FOR UPDATE",
            $id,
        )->fetch();
        if ($t) {
            account($p, $t["buyer_id"]);
            need($t["held_at"] !== null);
            q($p, "UPDATE transactions SET held_at=NULL,hold_reason=NULL WHERE id=?", $t["id"]);
            q(
                $p,
                "INSERT INTO admin_logs(admin_id,action,reason,transaction_id) VALUES(?,'release_hold',?,?)",
                $admin,
                $reason,
                $t["id"],
            );
            $event = $p->lastInsertId();
            foreach (["buyer_id", "seller_id"] as $k) {
                notice($p, $t[$k], "released", "transaction_id", $t["id"], $event);
            }
        }
        q(
            $p,
            "UPDATE items SET publication_status=?,restore_status=NULL,revision=revision+1 WHERE id=?",
            $i["restore_status"],
            $id,
        );
        q(
            $p,
            "INSERT INTO admin_logs(admin_id,action,reason,item_id) VALUES(?,'restore',?,?)",
            $admin,
            $reason,
            $id,
        );
        notice($p, $i["seller_id"], "restored", "item_id", $id, $p->lastInsertId());
    });
}
function reportSL(PDO $p, int $actor, string $target, int $id, string $reason, ?string $details): int
{
    return atomic($p, function () use ($p, $actor, $target, $id, $reason, $details) {
        account($p, $actor);
        if ($target === "item") {
            need(itemLock($p, $id)["seller_id"] != $actor);
            $col = "item_id";
        } else {
            need($target === "user" && $id !== $actor);
            $col = "user_id";
        }
        q(
            $p,
            "INSERT INTO reports(reporter_id,$col,reason,details) VALUES(?,?,?,?)",
            $actor,
            $id,
            $reason,
            $details,
        );
        return (int) $p->lastInsertId();
    });
}
function resolveSL(PDO $p, int $admin, int $id, string $state, string $note): void
{
    atomic($p, function () use ($p, $admin, $id, $state, $note) {
        account($p, $admin, "admin");
        need(in_array($state, ["resolved", "dismissed"], true) && trim($note) !== "");
        $r = row($p, "SELECT reporter_id FROM reports WHERE id=? AND status='pending' FOR UPDATE", $id);
        q(
            $p,
            "UPDATE reports SET status=?,admin_id=?,resolution=?,resolved_at=UTC_TIMESTAMP(6) WHERE id=?",
            $state,
            $admin,
            $note,
            $id,
        );
        q(
            $p,
            "INSERT INTO admin_logs(admin_id,action,reason,report_id) VALUES(?,?,?,?)",
            $admin,
            $state,
            $note,
            $id,
        );
        notice($p, $r["reporter_id"], $state, "report_id", $id);
    });
}
