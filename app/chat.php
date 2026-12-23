<?php
function txCard($t, $full = false)
{
    global $uid;
    $id = $t["id"];
    $seller = $uid == $t["seller_id"];
    $st = $t["status"];
    $s =
        '<article class="box stack deal"><div class="row">' .
        media($t["cover_path"]) .
        "<div><small>Transaksi #" .
        $id .
        " · " .
        dt($t["created_at"]) .
        "</small><h3>" .
        h($t["item_name"]) .
        "</h3><strong>" .
        rup($t["final_price"]) .
        '</strong></div></div><div class="row">' .
        badge($st) .
        ($t["held_at"] ? badge("held") : "") .
        "</div><p>Pembeli · " .
        h($t["buyer"]) .
        "<br>Penjual · " .
        h($t["seller"]) .
        "<br>Penyerahan · " .
        h($t["method"]) .
        "</p>";
    foreach (
        ["approved_at" => "Dipesan", "completed_at" => "Selesai", "cancelled_at" => "Dibatalkan"]
        as $k => $l
    ) {
        if ($t[$k]) {
            $s .= "<small>" . $l . " · " . dt($t[$k]) . "</small>";
        }
    }
    if ($t["cancel_reason"] || $t["closed_reason"]) {
        $s .=
            "<p>" .
            h(
                ($t["canceller"] ? $t["canceller"] . " · " : "") .
                    ($t["cancel_reason"] ?: $t["closed_reason"]),
            ) .
            "</p>";
    }
    if ($t["held_at"]) {
        $s .= "<p>Admin sedang meninjau reservasi. Hubungi admin untuk meminta pembatalan.</p>";
    } elseif ($st === "pending_seller") {
        $s .=
            '<div class="row">' .
            ($seller
                ? act(
                        "decide",
                        $id,
                        "Terima permintaan",
                        ["action" => "approve"],
                        "check",
                        "primary",
                        "Pesan barang untuk pembeli ini dan tutup permintaan lain?",
                    ) .
                    act("decide", $id, "Tolak", ["action" => "reject"], "", "soft", "Tolak permintaan ini?")
                : act(
                    "decide",
                    $id,
                    "Tarik permintaan",
                    ["action" => "withdraw"],
                    "",
                    "soft",
                    "Tarik permintaan ini?",
                )) .
            "</div>";
    } elseif ($st === "reserved") {
        $s .=
            '<p>Atur serah terima melalui chat. Pilih tempat umum dan periksa barang sebelum membayar.</p><div class="row">' .
            ($seller
                ? act(
                    "decide",
                    $id,
                    "Selesaikan transaksi",
                    ["action" => "complete"],
                    "check",
                    "primary",
                    "Pembayaran dan serah terima sudah selesai? Barang akan ditandai Terjual secara permanen.",
                )
                : "") .
            modal(
                "Batalkan reservasi",
                form("decide", $id, ["action" => "cancel"]) .
                    field("Alasan pembatalan", "reason", "", "area", true, 'maxlength="255"') .
                    btn("Ya, batalkan reservasi", "", "danger") .
                    "</form>",
                "Batalkan reservasi",
                "",
                "plain",
            ) .
            "</div>";
    } elseif ($st === "completed") {
        $r = all("SELECT * FROM reviews WHERE transaction_id=? AND reviewer_id=?", $id, $uid)[0] ?? null;
        $s .= $r
            ? "<p>Ulasanmu · " .
                str_repeat("★", $r["rating"]) .
                " " .
                h($r["comment_text"]) .
                " " .
                badge($r["status"]) .
                "</p>"
            : modal(
                "Ulas transaksi #" . $id,
                form("review", $id) .
                    "<p>" .
                    h($t["item_name"]) .
                    " · " .
                    h($seller ? $t["buyer"] : $t["seller"]) .
                    '</p><fieldset><legend>Penilaian</legend><div class="stars">' .
                    implode(
                        "",
                        array_map(
                            fn($n) => '<label><input type="radio" name="stars" value="' .
                                $n .
                                '" required><span>' .
                                $n .
                                " ★</span></label>",
                            range(1, 5),
                        ),
                    ) .
                    "</div></fieldset>" .
                    field("Komentar (opsional)", "comment", "", "area", false, 'maxlength="1000"') .
                    btn("Kirim ulasan") .
                    "</form>",
                "Beri ulasan",
                "star",
            );
    }
    return $s .
        '<div class="row">' .
        linkto(url("chat", $t["conversation_id"]), "Buka chat", "message-circle", "text") .
        (!$full ? linkto(url("transaction", $id), "Detail transaksi", "receipt", "text") : "") .
        "</div></article>";
}
const TX = "SELECT t.*,b.display_name buyer,s.display_name seller,h.name method,x.display_name canceller FROM transactions t JOIN users b ON b.id=t.buyer_id JOIN users s ON s.id=t.seller_id JOIN handover_methods h ON h.id=t.method_id LEFT JOIN users x ON x.id=t.cancelled_by ";
function historySL($id)
{
    global $uid, $pg;
    if ($id) {
        echo '<div class="narrow"><h1>Detail transaksi</h1>' .
            txCard(one(TX . " WHERE t.id=? AND ? IN(t.buyer_id,t.seller_id)", $id, $uid), true) .
            "</div>";
        return;
    }
    $sell = getv("side") === "sell";
    $st = getv("status");
    $where = " WHERE t." . ($sell ? "seller_id" : "buyer_id") . '=? AND (?="" OR t.status=?)';
    $args = [$uid, $st, $st];
    echo '<h1>Riwayat transaksi</h1><nav class="row">' .
        linkto("?p=history", "Pembelian", "", "chip " . (!$sell ? "chosen" : "")) .
        linkto("?p=history&side=sell", "Penjualan", "", "chip " . ($sell ? "chosen" : "")) .
        '</nav><form class="compact">' .
        hidden("p", "history") .
        hidden("side", $sell ? "sell" : "buy") .
        selectSL(
            "Status",
            "status",
            ["" => "Semua status"] +
                array_intersect_key(
                    ST,
                    array_flip([
                        "pending_seller",
                        "reserved",
                        "completed",
                        "cancelled",
                        "rejected",
                        "withdrawn",
                        "closed",
                    ]),
                ),
            $st,
            "data-auto",
        ) .
        '</form><div class="tiles">';
    $rows = all(TX . $where . " ORDER BY t.id DESC LIMIT 20 OFFSET " . ($pg - 1) * 20, ...$args);
    foreach ($rows as $t) {
        echo txCard($t);
    }
    echo (!$rows ? blank("Belum ada transaksi.") : "") .
        "</div>" .
        pager(val("SELECT COUNT(*) FROM transactions t" . $where, ...$args));
}
function roomInfo($id)
{
    global $uid;
    return one(
        "SELECT i.*,c.id room,c.buyer_id,u.display_name,u.avatar_path,u.status peer_status,s.display_name seller,f.file_path cover FROM conversations c JOIN items i ON i.id=c.item_id JOIN users s ON s.id=i.seller_id JOIN users u ON u.id=IF(c.buyer_id=?,i.seller_id,c.buyer_id) LEFT JOIN item_photos f ON f.item_id=i.id AND f.position_no=1 WHERE c.id=? AND ? IN(c.buyer_id,i.seller_id)",
        $uid,
        $id,
        $uid,
    );
}
function writable($i)
{
    return $i["publication_status"] === "active" && $i["peer_status"] === "active" &&
        ($i["sale_status"] === "available" ||
            val(
                "SELECT id FROM transactions WHERE conversation_id=? AND winner_slot=1 AND held_at IS NULL",
                $i["room"],
            ));
}
function roomHead($i)
{
    $show = $i["publication_status"] === "active";
    return '<div class="roomhead">' .
        linkto("?p=chat", "Pesan", "arrow-left", "text mobile") .
        avatar($i) .
        '<div class="grow"><b>' .
        h($i["display_name"]) .
        "</b><small>" .
        ($show ? rup($i["price"]) : "Barang tidak tersedia") .
        "</small></div>" .
        ($show
            ? '<a class="row" href="' .
                url("item", $i["id"]) .
                '">' .
                media($i["cover"]) .
                "<b>" .
                h($i["name"]) .
                "</b></a>"
            : "") .
        badge($i["sale_status"]) .
        "</div>";
}
function negotiations($i)
{
    global $uid;
    $room = $i["room"];
    $buyer = $i["buyer_id"] == $uid;
    $offers = all("SELECT * FROM offers WHERE conversation_id=? ORDER BY id DESC", $room);
    $tx = all(TX . " WHERE t.conversation_id=? ORDER BY t.id DESC", $room);
    $active = $offers[0] ?? null;
    if (empty($active["live_slot"])) {
        $active = null;
    }
    $ready = writable($i) && $i["sale_status"] === "available" && empty($tx[0]["room_slot"]);
    $s = '<div class="row">';
    if ($buyer && $ready) {
        if ($i["negotiable"]) {
            $s .= modal(
                "Ajukan penawaran",
                form("bid", $room, ["rev" => $i["revision"], "replace" => $active["id"] ?? 0]) .
                    "<p>Harga barang " .
                    rup($i["price"]) .
                    ". " .
                    ($active ? "Tawaran atau kesepakatan sebelumnya akan digantikan." : "") .
                    "</p>" .
                    field(
                        "Tawaranmu (Rp)",
                        "amount",
                        "",
                        "number",
                        true,
                        'min="1" max="' . $i["price"] . '"',
                    ) .
                    btn($active ? "Ganti dan kirim tawaran" : "Kirim tawaran") .
                    "</form>",
                $active ? "Tawar ulang" : "Ajukan penawaran",
                "tag",
            );
        }
        $o = ($active["status"] ?? "") === "accepted" ? $active : null;
        $s .= modal(
            "Konfirmasi ambil barang",
            form("take", $room, ["rev" => $i["revision"], "offer" => $o["id"] ?? 0]) .
                '<div class="row">' .
                media($i["cover"]) .
                "<div>" .
                h($i["name"]) .
                "<small>Penjual · " .
                h($i["seller"]) .
                '</small></div></div><strong class="price">' .
                rup($o["amount"] ?? $i["price"]) .
                "</strong>" .
                selectSL("Cara penyerahan", "method", methods($i["id"]), "", "required") .
                "<p>Barang tetap tersedia sampai penjual menyetujui permintaanmu. " .
                (!$o && $active ? "Tawaran yang menunggu akan ditutup." : "") .
                " Pembayaran dilakukan langsung.</p>" .
                btn("Konfirmasi ambil barang", "heart") .
                btn("Kembali", "", "plain", 'type="button" data-close') .
                "</form>",
            "Ambil Barang",
            "heart",
            "primary",
        );
    }
    $s .= "</div>";
    if (!$ready && $i["sale_status"] === "reserved" && !writable($i)) {
        $s .= "<p>Reservasi sedang berlangsung. Ruang ini hanya bisa dibaca.</p>";
    }
    $events = [];
    foreach ($offers as $o) {
        $x =
            '<article class="box offer"><div class="between"><b>' .
            ($o["status"] === "accepted" ? "Harga disepakati" : "Penawaran") .
            " · " .
            rup($o["amount"]) .
            "</b>" .
            badge($o["status"]) .
            "</div><small>Harga listing " .
            rup($o["listing_price"]) .
            " · " .
            dt($o["created_at"]) .
            "</small>";
        if ($ready && $o["status"] === "pending") {
            $x .=
                '<div class="row">' .
                ($buyer
                    ? act("answer", $o["id"], "Tarik penawaran", ["state" => "withdrawn"])
                    : act("answer", $o["id"], "Terima", ["state" => "accepted"], "check", "primary") .
                        act("answer", $o["id"], "Tolak", ["state" => "rejected"])) .
                "</div>";
        }
        $events[] = [$o["created_at"], $x . "</article>"];
    }
    foreach ($tx as $t) {
        $events[] = [$t["created_at"], txCard($t)];
    }
    usort($events, fn($a, $b) => strcmp($b[0], $a[0]));
    if ($events) {
        $s .= $events[0][1];
        if (count($events) > 1) {
            $s .=
                "<details><summary>Riwayat penawaran dan permintaan (" .
                (count($events) - 1) .
                ")</summary>" .
                implode("", array_column(array_slice($events, 1), 1)) .
                "</details>";
        }
    }
    return $s;
}
function messages($room, $last = 0, $before = 0)
{
    global $uid;
    $rows = $last
        ? all("SELECT * FROM messages WHERE conversation_id=? AND id>? ORDER BY id LIMIT 50", $room, $last)
        : array_reverse(
            all(
                "SELECT * FROM messages WHERE conversation_id=? AND id<? ORDER BY id DESC LIMIT 50",
                $room,
                $before ?: PHP_INT_MAX,
            ),
        );
    $s = "";
    foreach ($rows as $m) {
        $own = $m["sender_id"] == $uid;
        $s .=
            '<div data-mid="' .
            $m["id"] .
            '" data-day="' .
            explode(" · ", dt($m["created_at"]))[0] .
            '" class="bubble ' .
            ($own ? "own" : "") .
            '"><p class="pre">' .
            h($m["body"]) .
            "</p><small>" .
            substr(dt($m["created_at"]), -5) .
            ($own ? " · <span>" . ($m["read_at"] ? "Dibaca" : "Terkirim") . "</span>" : "") .
            "</small></div>";
    }
    return $s;
}
function roomList($id)
{
    global $uid;
    $term = getv("q");
    $s = "";
    $rows = all(
        "SELECT c.id,u.display_name,IF(i.publication_status='active',i.name,'Barang tidak tersedia') title,IF(i.publication_status='active',f.file_path,NULL) photo,i.sale_status,m.body,m.created_at,(SELECT COUNT(*) FROM messages z WHERE z.conversation_id=c.id AND z.read_at IS NULL AND z.sender_id<>?) unread,(SELECT status FROM transactions WHERE conversation_id=c.id ORDER BY id DESC LIMIT 1) deal,(SELECT status FROM offers WHERE conversation_id=c.id AND live_slot=1) offer FROM conversations c JOIN items i ON i.id=c.item_id JOIN users u ON u.id=IF(c.buyer_id=?,i.seller_id,c.buyer_id) LEFT JOIN item_photos f ON f.item_id=i.id AND f.position_no=1 LEFT JOIN messages m ON m.id=(SELECT MAX(id) FROM messages WHERE conversation_id=c.id) WHERE ? IN(c.buyer_id,i.seller_id) ORDER BY COALESCE(m.created_at,c.created_at) DESC",
        $uid,
        $uid,
        $uid,
    );
    foreach ($rows as $r) {
        if ($term !== "" && stripos($r["display_name"] . " " . $r["title"], $term) === false) {
            continue;
        }
        $s .=
            '<a class="thread ' .
            ($r["id"] == $id ? "selected" : "") .
            '" href="' .
            url("chat", $r["id"]) .
            '">' .
            media($r["photo"]) .
            "<div><b>" .
            h($r["display_name"]) .
            "</b> " .
            ($r["unread"] ? '<b class="count">' . $r["unread"] . "</b>" : "") .
            "<small>" .
            h($r["title"]) .
            " · " .
            ST[$r["sale_status"]] .
            "</small><p>" .
            h($r["body"] ?? "Mulai percakapan") .
            "</p><small>" .
            ($r["created_at"] ? dt($r["created_at"]) : "") .
            "</small>" .
            ($r["offer"] ? "Tawaran · " . badge($r["offer"]) : ($r["deal"] ? badge($r["deal"]) : "")) .
            "</div></a>";
    }
    return $s ?: blank("Belum ada percakapan yang cocok.", "messages-square");
}
function chatPage($id)
{
    global $uid;
    echo '<div class="inbox ' .
        ($id ? "opened" : "") .
        '"><aside><h2>Pesan</h2><form>' .
        hidden("p", "chat") .
        field("Cari percakapan", "q", getv("q"), "search", false, 'placeholder="Nama atau barang"') .
        '</form><div id="threads">' .
        roomList($id) .
        "</div></aside>";
    if (!$id) {
        echo '<section class="welcome">' .
            blank("Pilih percakapan untuk mulai berbincang.", "messages-square") .
            "</section></div>";
        return;
    }
    $i = roomInfo($id);
    echo '<section class="room" data-room="' .
        $id .
        '"><div id="roomhead">' .
        roomHead($i) .
        '</div><div class="scrollchat"><div class="system">Sepakati harga dan penyerahan di sini. Jaga informasi pribadimu.</div><button class="text" id="older">Pesan sebelumnya</button><div id="messages">' .
        messages($id) .
        '</div><div id="deals">' .
        negotiations($i) .
        '</div></div><div class="compose"><div id="locked" ' .
        (writable($i) ? "hidden" : "") .
        ">Ruang ini hanya bisa dibaca.</div>" .
        form("send", $id, [], "send") .
        '<input aria-label="Tulis pesan" name="body" maxlength="4000" required placeholder="Tulis pesan…" autocomplete="off">' .
        btn("Kirim", "send", "primary icon") .
        "</form>" .
        reportButton("user", $uid == $i["buyer_id"] ? $i["seller_id"] : $i["buyer_id"], $i["display_name"]) .
        "</div></section></div>";
}
