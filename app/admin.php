<?php
require_once __DIR__ . "/analytics.php";
const MENU = [
    "dashboard" => ["Dashboard", "layout-dashboard"],
    "users" => ["Pengguna", "users"],
    "categories" => ["Kategori", "tags"],
    "items" => ["Barang", "package"],
    "reports" => ["Laporan pelanggaran", "flag"],
    "reviews" => ["Ulasan", "star"],
    "logs" => ["Log aktivitas", "history"],
];
function reasonAction($op, $id, $label, $extra = [], $info = "")
{
    return modal(
        $label,
        $info .
            form($op, $id, $extra) .
            field(
                $op === "resolve" ? "Catatan keputusan" : "Alasan tindakan",
                "reason",
                "",
                "area",
                true,
                'maxlength="' .
                    ($op === "admin_cancel" || $op === "hide" || $op === "suspend" ? 255 : 500) .
                    '"',
            ) .
            btn("Konfirmasi") .
            "</form>",
        $label,
        "",
        "soft",
    );
}
function categoryDialog($r = [])
{
    return modal(
        "Kelola kategori",
        form("category", $r["id"] ?? 0) .
            field("Nama kategori", "name", $r["name"] ?? "", "text", true, 'maxlength="80"') .
            selectSL(
                "Status",
                "state",
                ["active" => "Aktif", "inactive" => "Nonaktif"],
                $r["status"] ?? "active",
            ) .
            field("Alasan", "reason", "", "text", true, 'maxlength="500"') .
            btn("Simpan") .
            "</form>",
        $r ? "Edit" : "Tambah kategori",
        $r ? "pencil" : "plus",
        $r ? "soft" : "primary",
    );
}
function adminPage()
{
    $tab = getv("tab", "dashboard");
    need(isset(MENU[$tab]));
    global $pg;
    echo '<div class="admin"><aside><div class="eyebrow">Administrasi</div>';
    foreach (MENU as $k => [$l, $ic]) {
        echo linkto("?p=admin&tab=" . $k, $l, $ic, $tab === $k ? "current" : "");
    }
    echo modal(
        "Ubah kata sandi",
        form("password") .
            field("Sandi lama", "old", "", "password") .
            field("Sandi baru (minimal 8 karakter)", "password", "", "password") .
            field("Konfirmasi sandi", "repeat", "", "password") .
            btn("Simpan") .
            "</form>",
        "Ubah sandi",
        "key-round",
        "plain",
    );
    echo act("logout", 0, "Keluar", [], "log-out", "plain", "Keluar dari akun admin?") .
        '</aside><section><div class="between"><h1>' .
        MENU[$tab][0] .
        "</h1>" .
        ($tab === "categories" ? categoryDialog() : "") .
        "</div>";
    if ($tab === "dashboard") {
        analyticsDashboard();
        echo '</section></div>';
        return;
    }
    [$sql, $states, $heads] = match ($tab) {
        "users" => [
            "SELECT id,display_name,email,role,status,location,bio,created_at,CONCAT(display_name,' ',email,' ',role) hay FROM users",
            ["active", "suspended"],
            ["Pengguna", "Peran", "Status", "Bergabung"],
        ],
        "categories" => ["SELECT *,name hay FROM categories", ["active", "inactive"], ["Kategori", "Status"]],
        "items" => [
            "SELECT i.*,u.display_name,c.name category,f.file_path,i.publication_status status,CONCAT(i.name,' ',u.display_name,' ',c.name,' ',i.sale_status) hay FROM items i JOIN users u ON u.id=i.seller_id JOIN categories c ON c.id=i.category_id LEFT JOIN item_photos f ON f.item_id=i.id AND f.position_no=1",
            ["active", "archived", "moderated", "available", "available_active", "reserved", "sold", "held"],
            ["Barang", "Penjual", "Kategori", "Status"],
        ],
        "reports" => [
            "SELECT r.*,u.display_name reporter,COALESCE(i.name,x.display_name) target,CONCAT(u.display_name,' ',COALESCE(i.name,x.display_name),' ',r.reason,' ',COALESCE(r.details,'')) hay FROM reports r JOIN users u ON u.id=r.reporter_id LEFT JOIN items i ON i.id=r.item_id LEFT JOIN users x ON x.id=r.user_id",
            ["pending", "resolved", "dismissed"],
            ["Pelapor", "Objek", "Alasan", "Status"],
        ],
        "reviews" => [
            "SELECT r.*,a.display_name author,b.display_name recipient,CONCAT(a.display_name,' ',b.display_name,' ',COALESCE(comment_text,'')) hay FROM reviews r JOIN users a ON a.id=r.reviewer_id JOIN users b ON b.id=r.reviewed_id",
            ["visible", "hidden"],
            ["Pemberi → penerima", "Ulasan", "Status"],
        ],
        "logs" => [
            "SELECT l.*,u.display_name,l.action status,CONCAT(u.display_name,' ',l.action,' ',l.reason) hay FROM admin_logs l JOIN users u ON u.id=l.admin_id",
            [],
            ["Admin", "Tindakan", "Objek", "Alasan", "Waktu"],
        ],
    };
    $choices = ["" => "Semua status"];
    foreach ($states as $s) {
        $choices[$s] = $s === "available_active" ? "Tersedia (aktif)" : ST[$s];
    }
    if ($tab === "logs") {
        $choices =
            ["" => "Semua tindakan"] +
            array_column(all("SELECT DISTINCT action FROM admin_logs"), "action", "action");
    }
    $st = getv("status");
    $term = getv("q");
    $where = " FROM ($sql) z WHERE (hay LIKE ? OR CAST(id AS CHAR)=?)";
    $v = ["%" . $term . "%", $term];
    if ($tab === "users" && getv("community") === "1") $where .= " AND role='user'";
    if ($st !== "") {
        if ($tab === "items" && $st === "available_active") {
            $where .= " AND publication_status='active' AND sale_status='available'";
        } elseif ($tab === "items" && $st === "held") {
            $where .=
                " AND EXISTS(SELECT 1 FROM transactions t WHERE t.item_id=z.id AND held_at IS NOT NULL)";
        } else {
            $where .=
                $tab === "items" && in_array($st, ["available", "reserved", "sold"])
                    ? " AND sale_status=?"
                    : " AND status=?";
            $v[] = $st;
        }
    }
    $n = val("SELECT COUNT(*)" . $where, ...$v);
    $rows = all("SELECT *" . $where . " ORDER BY id DESC LIMIT 15 OFFSET " . ($pg - 1) * 15, ...$v);
    echo '<form class="row compact">' .
        hidden("p", "admin") .
        hidden("tab", $tab) .
        ($tab === "users" && getv("community") === "1" ? hidden("community", "1") : "") .
        field("Pencarian", "q", $term, "search", false) .
        selectSL("Filter", "status", $choices, $st) .
        btn("Cari", "search") .
        linkto("?p=admin&tab=" . $tab, "Reset") .
        "</form><small>" .
        $n .
        " hasil</small>";
    if ($tab !== "logs") {
        $heads[] = "Tindakan";
    }
    echo '<div class="tablewrap"><table><thead><tr><th>' .
        implode("</th><th>", $heads) .
        "</th></tr></thead><tbody>";
    foreach ($rows as $r) {
        $id = $r["id"];
        $status = $r["status"];
        $b = badge($status);
        $a = "";
        switch ($tab) {
            case "users":
                $cells = [
                    "#" . $id . " " . h($r["display_name"]) . "<small>" . h($r["email"]) . "</small>",
                    $r["role"] === "admin" ? "Admin" : "Pengguna",
                    $b,
                    dt($r["created_at"]),
                ];
                $a = modal(
                    "Detail akun",
                    "<p>" .
                        h($r["display_name"]) .
                        " · " .
                        h($r["location"]) .
                        "</p><p>" .
                        h($r["bio"]) .
                        "</p>" .
                        ($r["role"] === "user" ? linkto(url("profile", $id), "Profil publik") : ""),
                    "Detail",
                );
                if ($r["role"] === "user") {
                    $a .=
                        $status === "active"
                            ? reasonAction(
                                "suspend",
                                $id,
                                "Tangguhkan",
                                [],
                                "<p>Aktivitas terbuka akan ditutup dan reservasi aktif ditahan.</p>",
                            )
                            : reasonAction("activate", $id, "Aktifkan");
                }
                break;
            case "categories":
                $cells = [h($r["name"]), $b];
                $a = categoryDialog($r);
                break;
            case "items":
                $t =
                    all(
                        "SELECT t.id,b.display_name buyer,t.held_at,t.hold_reason,t.final_price FROM transactions t JOIN users b ON b.id=t.buyer_id WHERE item_id=? AND held_at IS NOT NULL",
                        $id,
                    )[0] ?? null;
                $cells = [
                    media($r["file_path"]) . "<p>#" . $id . " " . h($r["name"]) . "</p>",
                    h($r["display_name"]),
                    h($r["category"]),
                    badge($r["sale_status"]) . $b . ($t ? badge("held") : ""),
                ];
                $a =
                    linkto(url("item", $id), "Detail") .
                    ($status === "moderated"
                        ? reasonAction("restore", $id, "Pulihkan")
                        : reasonAction("hide", $id, "Sembunyikan"));
                if ($t) {
                    $a .= reasonAction(
                        "admin_cancel",
                        $t["id"],
                        "Tinjau dan batalkan",
                        [],
                        "<p>Reservasi #" .
                            $t["id"] .
                            " · " .
                            h($t["buyer"]) .
                            " · " .
                            rup($t["final_price"]) .
                            "</p><p>" .
                            dt($t["held_at"]) .
                            " · " .
                            h($t["hold_reason"]) .
                            "</p><p>Barang tetap tersembunyi setelah pembatalan.</p>",
                    );
                }
                break;
            case "reports":
                $cells = [
                    h($r["reporter"]) . "<small>" . dt($r["created_at"]) . "</small>",
                    h($r["target"]) . " #" . ($r["item_id"] ?: $r["user_id"]),
                    WHY[$r["reason"]],
                    $b,
                ];
                $a = modal(
                    "Laporan #" . $id,
                    "<p>" .
                        h($r["details"] ?: "Tanpa keterangan tambahan.") .
                        "</p><p>" .
                        h($r["resolution"]) .
                        "</p>" .
                        linkto(
                            "?p=admin&tab=" .
                                ($r["item_id"] ? "items" : "users") .
                                "&q=" .
                                ($r["item_id"] ?: $r["user_id"]),
                            "Tinjau objek",
                        ),
                    "Detail",
                );
                if ($status === "pending") {
                    $a .=
                        reasonAction(
                            "resolve",
                            $id,
                            "Tandai ditindaklanjuti",
                            ["state" => "resolved"],
                            "<p>Jika perlu, lakukan moderasi pada objek sebelum menutup laporan.</p>",
                        ) . reasonAction("resolve", $id, "Tutup tanpa tindakan", ["state" => "dismissed"]);
                }
                break;
            case "reviews":
                $cells = [
                    h($r["author"]) . " → " . h($r["recipient"]),
                    "#" .
                    $r["transaction_id"] .
                    " · " .
                    $r["rating"] .
                    " ★<p>" .
                    h($r["comment_text"]) .
                    "</p>",
                    $b,
                ];
                $a = reasonAction("visibility", $id, $status === "visible" ? "Sembunyikan" : "Pulihkan", [
                    "state" => $status === "visible" ? "hidden" : "visible",
                ]);
                break;
            case "logs":
                $target = "";
                foreach (
                    [
                        "user" => "Akun",
                        "item" => "Barang",
                        "category" => "Kategori",
                        "transaction" => "Transaksi",
                        "review" => "Ulasan",
                        "report" => "Laporan",
                    ]
                    as $k => $l
                ) {
                    if ($r[$k . "_id"]) {
                        $target = $l . " #" . $r[$k . "_id"];
                    }
                }
                $cells = [
                    h($r["display_name"]),
                    h($r["action"]),
                    $target,
                    h($r["reason"]),
                    dt($r["created_at"]),
                ];
                break;
        }
        if ($tab !== "logs") {
            $cells[] = '<div class="row">' . $a . "</div>";
        }
        echo "<tr>";
        foreach ($cells as $j => $c) {
            echo '<td data-label="' . h($heads[$j]) . '">' . $c . "</td>";
        }
        echo "</tr>";
    }
    echo "</tbody></table></div>" .
        (!$n ? blank("Tidak ada data yang sesuai.") : pager($n, 15)) .
        "</section></div>";
}
