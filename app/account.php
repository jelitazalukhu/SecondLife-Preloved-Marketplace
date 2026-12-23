<?php
function authPage($reg)
{
    echo '<section class="auth"><div class="art"><span>Give things a<br>second chance.</span></div><div class="stack"><div class="eyebrow">SecondLife</div><h1>' .
        ($reg ? "Buat akun" : "Selamat datang") .
        "</h1><p>" .
        ($reg
            ? "Satu akun untuk membeli dan menjual barang preloved."
            : "Masuk untuk melanjutkan ceritamu.") .
        "</p>" .
        form($reg ? "register" : "login");
    if ($reg) {
        echo field("Nama tampilan", "display_name", "", "text", true, 'maxlength="80" autocomplete="name"') .
            field(
                "Lokasi umum (opsional)",
                "location",
                "",
                "text",
                false,
                'maxlength="100" placeholder="Misalnya Medan Baru"',
            );
    }
    echo field("Email", "email", "", "email", true, 'autocomplete="email"') .
        field(
            "Kata sandi",
            "password",
            "",
            "password",
            true,
            $reg ? 'minlength="8" autocomplete="new-password"' : 'autocomplete="current-password"',
        );
    if ($reg) {
        echo "<small>Minimal 8 karakter, maksimal 72 byte.</small>" .
            field("Konfirmasi kata sandi", "repeat", "", "password", true, 'autocomplete="new-password"');
    }
    echo btn($reg ? "Daftar" : "Masuk", "arrow-right") .
        "</form>" .
        linkto(
            $reg ? "?p=login" : "?p=register",
            $reg ? "Sudah punya akun? Masuk" : "Belum punya akun? Daftar",
            "",
            "text",
        ) .
        "</div></section>";
}
function profilePage($id)
{
    global $uid, $admin;
    $id = $id ?: $uid;
    $own = $id === $uid;
    $u = one(
        "SELECT id,display_name,bio,location,avatar_path,created_at FROM users WHERE id=? AND role='user' AND (status='active' OR ?=1)",
        $id,
        (int) $admin,
    );
    $sold = val("SELECT COUNT(*) FROM transactions WHERE seller_id=? AND status='completed'", $id);
    echo '<section class="box stack profile"><div class="row">' .
        avatar($u) .
        "<div><h1>" .
        h($u["display_name"]) .
        "</h1><small>" .
        h($u["location"] ?: "Lokasi belum diisi") .
        " · Bergabung " .
        explode(" · ", dt($u["created_at"]))[0] .
        "</small></div></div><p>" .
        h($u["bio"]) .
        '</p><div class="row"><b>' .
        rating($id) .
        "</b> · " .
        $sold .
        ' barang terjual</div><nav class="row">';
    if ($own) {
        echo linkto("?p=mine", "Barang Saya", "package") .
            linkto("?p=history", "Pembelian", "shopping-bag") .
            linkto("?p=history&side=sell", "Penjualan", "receipt") .
            linkto("?p=reports", "Laporan saya", "flag") .
            linkto("?p=settings", "Pengaturan", "settings");
    }
    echo linkto("#reviews", "Ulasan", "star") .
        ($own
            ? act("logout", 0, "Keluar", [], "log-out", "plain", "Keluar dari akun ini?")
            : reportButton("user", $id, $u["display_name"])) .
        '</nav></section><h2 class="section">Barang tersedia</h2>' .
        cards(
            all(
                "SELECT * FROM items WHERE seller_id=? AND sale_status='available' AND publication_status='active' ORDER BY published_at DESC",
                $id,
            ),
        );
    echo '<h2 class="section" id="reviews">Ulasan</h2><div class="tiles">';
    $rows = all(
        "SELECT r.*,u.display_name FROM reviews r JOIN users u ON u.id=r.reviewer_id WHERE reviewed_id=? AND r.status='visible' ORDER BY r.id DESC",
        $id,
    );
    foreach ($rows as $r) {
        echo '<article class="box"><b>' .
            h($r["display_name"]) .
            " · " .
            str_repeat("★", $r["rating"]) .
            "</b><p>" .
            h($r["comment_text"]) .
            "</p><small>" .
            dt($r["created_at"]) .
            "</small></article>";
    }
    echo (!$rows ? blank("Belum ada ulasan.", "star") : "") . "</div>";
}
function personal($page)
{
    global $uid, $me, $pg;
    if ($page === "settings") {
        echo '<div class="narrow stack"><h1>Pengaturan akun</h1>' .
            form("profile", 0, [], "box stack") .
            avatar($me) .
            '<label>Ganti foto profil (maks. 5 MB)<input type="file" name="avatar" accept="image/png,image/jpeg,image/webp"></label>' .
            field("Nama tampilan", "display_name", $me["display_name"], "text", true, 'maxlength="80"') .
            field("Lokasi umum", "location", $me["location"], "text", false, 'maxlength="100"') .
            field("Bio", "bio", $me["bio"], "area", false, 'maxlength="500"') .
            btn("Simpan profil") .
            "</form>" .
            form("password", 0, [], "box stack") .
            "<h2>Ubah kata sandi</h2>" .
            field("Sandi lama", "old", "", "password") .
            field("Sandi baru (minimal 8 karakter)", "password", "", "password") .
            field("Konfirmasi sandi baru", "repeat", "", "password") .
            btn("Ubah kata sandi") .
            "</form></div>";
    }
    if ($page === "saved") {
        $r = all(
            "SELECT i.*,w.item_id id FROM wishlists w LEFT JOIN items i ON i.id=w.item_id AND i.publication_status='active' WHERE w.user_id=? ORDER BY w.id DESC",
            $uid,
        );
        echo '<h1>Barang tersimpan</h1><p class="intro">Simpan untuk dilihat lagi. Barang tetap bisa dipesan orang lain.</p>' .
            ($r
                ? cards($r)
                : blank("Belum ada barang yang kamu simpan.", "bookmark") .
                    linkto("?p=catalog", "Jelajahi barang"));
    }
    if ($page === "mine") {
        $st = getv("status");
        echo '<div class="between"><h1>Barang Saya</h1>' .
            linkto("?p=sell", "Jual Barang", "plus", "btn primary") .
            '</div><nav class="categories">';
        foreach (
            [
                "" => "Semua",
                "available" => "Tersedia",
                "reserved" => "Dipesan",
                "sold" => "Terjual",
                "archived" => "Diarsipkan",
                "moderated" => "Dimoderasi",
            ]
            as $k => $l
        ) {
            echo linkto(url("mine", 0, ["status" => $k]), $l, "", "chip " . ($st === $k ? "chosen" : ""));
        }
        echo "</nav>" .
            cards(
                all(
                    "SELECT * FROM items WHERE seller_id=? AND (?='' OR publication_status=? OR (publication_status='active' AND sale_status=?)) ORDER BY id DESC",
                    $uid,
                    $st,
                    $st,
                    $st,
                ),
                true,
            );
    }
    if ($page === "reports") {
        echo '<div class="narrow stack"><h1>Laporan saya</h1>';
        $rows = all(
            "SELECT r.*,u.display_name FROM reports r LEFT JOIN users u ON u.id=r.user_id WHERE reporter_id=? ORDER BY r.id DESC",
            $uid,
        );
        foreach ($rows as $r) {
            echo '<article class="box stack"><b>' .
                ($r["item_id"] ? "Barang #" . $r["item_id"] : "Akun " . h($r["display_name"])) .
                " · " .
                WHY[$r["reason"]] .
                "</b>" .
                badge($r["status"]) .
                "<p>" .
                h($r["details"]) .
                "</p><small>" .
                dt($r["created_at"]) .
                "</small>" .
                ($r["resolved_at"] ? "<p>Ditinjau pada " . dt($r["resolved_at"]) . ".</p>" : "") .
                "</article>";
        }
        echo (!$rows ? blank("Belum ada laporan.", "flag") : "") . "</div>";
    }
    if ($page === "notices") {
        $n = val("SELECT COUNT(*) FROM notifications WHERE recipient_id=?", $uid);
        echo '<div class="narrow stack"><div class="between"><h1>Notifikasi</h1>' .
            act("read", 0, "Baca semua", [], "check-check") .
            "</div>";
        foreach (
            all(
                "SELECT * FROM notifications WHERE recipient_id=? ORDER BY id DESC LIMIT 20 OFFSET " .
                    ($pg - 1) * 20,
                $uid,
            )
            as $r
        ) {
            $ic = $r["message_id"]
                ? "message-circle"
                : ($r["offer_id"]
                    ? "tag"
                    : ($r["review_id"]
                        ? "star"
                        : ($r["report_id"]
                            ? "flag"
                            : ($r["transaction_id"]
                                ? "receipt"
                                : "bell"))));
            echo '<article class="box notice ' .
                (!$r["read_at"] ? "fresh" : "") .
                '">' .
                ico($ic) .
                '<div class="grow"><strong>' .
                h($r["title"]) .
                "</strong><p>" .
                h($r["body"]) .
                "</p><small>" .
                dt($r["created_at"]) .
                " · " .
                ($r["read_at"] ? "Dibaca" : "Belum dibaca") .
                '</small><div class="row">' .
                act("openNotice", $r["id"], "Buka", [], "arrow-right", "plain") .
                (!$r["read_at"] ? act("read", $r["id"], "Tandai dibaca", [], "check", "plain") : "") .
                "</div></div></article>";
        }
        echo (!$n ? blank("Belum ada notifikasi.", "bell") : "") . pager($n) . "</div>";
    }
}
