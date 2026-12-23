<?php
require __DIR__ . "/../database/pdo/actions.php";
const ROOT = __DIR__ . "/..";
const ST = [
    "available" => "Tersedia",
    "reserved" => "Sedang dipesan",
    "sold" => "Terjual",
    "active" => "Aktif",
    "inactive" => "Nonaktif",
    "archived" => "Diarsipkan",
    "moderated" => "Dimoderasi",
    "suspended" => "Ditangguhkan",
    "pending" => "Menunggu",
    "pending_seller" => "Menunggu persetujuan penjual",
    "completed" => "Selesai",
    "cancelled" => "Dibatalkan",
    "closed" => "Ditutup",
    "withdrawn" => "Ditarik",
    "rejected" => "Ditolak",
    "accepted" => "Disetujui",
    "superseded" => "Tidak berlaku",
    "resolved" => "Ditindaklanjuti",
    "dismissed" => "Tidak ditindaklanjuti",
    "visible" => "Ditampilkan",
    "hidden" => "Disembunyikan",
    "held" => "Ditahan untuk ditinjau",
];
const COND = [
    "like_new" => "Seperti baru",
    "very_good" => "Sangat baik",
    "good" => "Baik",
    "fair" => "Cukup",
];
const WHY = [
    "misleading" => "Informasi menyesatkan",
    "prohibited" => "Barang terlarang",
    "fraud" => "Dugaan penipuan",
    "misconduct" => "Perilaku tidak pantas",
    "other" => "Lainnya",
];
function h($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
function all($s, ...$v)
{
    global $p;
    return q($p, $s, ...$v)->fetchAll();
}
function one($s, ...$v)
{
    global $p;
    return row($p, $s, ...$v);
}
function val($s, ...$v)
{
    global $p;
    return q($p, $s, ...$v)->fetchColumn();
}
function run($s, ...$v)
{
    global $p;
    return q($p, $s, ...$v);
}
function inp($k, $def = "")
{
    $v = $_POST[$k] ?? $def;
    need(is_string($v) || is_int($v), "Format isian tidak valid.");
    $v = trim((string)$v);
    need(strlen($v) <= 65535 && preg_match('//u', $v), "Isian terlalu panjang atau tidak valid.");
    return $v;
}
function req($k)
{
    $v = inp($k);
    need($v !== "", "Lengkapi semua kolom wajib.");
    return $v;
}
function textLimit($k, int $max, bool $required = false): string
{
    $v = $required ? req($k) : inp($k);
    $length = preg_match_all('/./us', $v);
    need($length !== false && $length <= $max, "Isian terlalu panjang (maksimal $max karakter).");
    return $v;
}
function passwordInput($k): string
{
    $v = $_POST[$k] ?? '';
    need(is_string($v) && strlen($v) <= 72 && !str_contains($v, chr(0)), "Kata sandi tidak valid.");
    return $v;
}
function num($k)
{
    $v = req($k);
    need(preg_match('/^[1-9][0-9]{0,13}$/D', $v), "Masukkan bilangan bulat positif.");
    return (int) $v;
}
function getv($k, $d = "")
{
    $v = $_GET[$k] ?? $d;
    need(is_string($v) || is_int($v), "Parameter tidak valid.");
    $v = trim((string)$v);
    need(strlen($v) <= 2048 && preg_match('//u', $v), "Parameter terlalu panjang atau tidak valid.");
    return $v;
}
function url($page, $id = 0, $extra = [])
{
    return "?" . http_build_query(["p" => $page] + ($id ? ["id" => $id] : []) + $extra);
}
function rup($n)
{
    return "Rp" . number_format((float) $n, 0, ",", ".");
}
function dt($s)
{
    if (!$s) {
        return "—";
    }
    $t = strtotime($s . " UTC") + 25200;
    return gmdate("j", $t) .
        " " .
        explode(" ", "Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des")[gmdate("n", $t) - 1] .
        gmdate(" Y · H:i", $t);
}
function ico($i)
{
    return '<i aria-hidden="true" data-lucide="' . h($i) . '"></i>';
}
function badge($s)
{
    return '<span class="badge ' . h($s) . '">' . h(ST[$s] ?? $s) . "</span>";
}
function linkto($u, $label, $ic = "", $cl = "btn soft")
{
    return '<a class="' . h($cl) . '" href="' . h($u) . '">' . ($ic ? ico($ic) : "") . h($label) . "</a>";
}
function hidden($k, $v)
{
    return '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
}
function form($op, $id = 0, $extra = [], $cl = "stack", $confirm = "")
{
    $s =
        '<form method="post" class="' .
        $cl .
        '" data-confirm="' .
        h($confirm) .
        '">' .
        hidden("op", $op) .
        hidden("id", $id) .
        hidden("key", bin2hex(random_bytes(16)));
    foreach ($extra as $k => $v) {
        $s .= hidden($k, $v);
    }
    return $s;
}
function btn($label, $ic = "", $cl = "primary", $attr = "")
{
    return '<button class="btn ' .
        $cl .
        '" aria-label="' .
        h($label) .
        '" ' .
        $attr .
        ">" .
        ($ic ? ico($ic) : "") .
        "<span>" .
        h($label) .
        "</span></button>";
}
function act($op, $id, $label, $extra = [], $ic = "", $cl = "soft", $confirm = "")
{
    return form($op, $id, $extra, "inline", $confirm) . btn($label, $ic, $cl) . "</form>";
}
function field($label, $name, $v = "", $type = "text", $required = true, $attr = "")
{
    $a = ' name="' . $name . '" ' . ($required ? "required " : "") . $attr;
    $x =
        $type === "area"
            ? "<textarea " . $a . ">" . h($v) . "</textarea>"
            : '<input type="' . $type . '" value="' . h($v) . '" ' . $a . ">";
    if ($type === "password") {
        $x =
            '<span class="password">' .
            $x .
            btn("Tampilkan sandi", "eye", "icon plain", 'type="button" data-password') .
            "</span>";
    }
    return "<label>" . h($label) . $x . "</label>";
}
function opts($a, $v)
{
    $s = "";
    foreach ($a as $k => $l) {
        $s .=
            '<option value="' .
            h($k) .
            '" ' .
            ((string) $k === (string) $v ? "selected" : "") .
            ">" .
            h($l) .
            "</option>";
    }
    return $s;
}
function selectSL($l, $n, $a, $v = "", $attr = "")
{
    return "<label>" .
        h($l) .
        '<select name="' .
        $n .
        '" ' .
        $attr .
        ">" .
        opts($a, $v) .
        "</select></label>";
}
function modal($title, $body, $label, $icon = "", $cl = "soft")
{
    $k = "d" . bin2hex(random_bytes(5));
    return btn($label, $icon, $cl, 'type="button" data-open="' . $k . '"') .
        '<dialog id="' .
        $k .
        '" aria-labelledby="' .
        $k .
        't"><div class="between"><h2 id="' .
        $k .
        't">' .
        h($title) .
        "</h2>" .
        btn("Tutup", "x", "icon plain", 'type="button" data-close') .
        "</div>" .
        $body .
        "</dialog>";
}
function blank($s, $ic = "package-open")
{
    return '<div class="empty">' . ico($ic) . "<p>" . h($s) . "</p></div>";
}
function media($path, $alt = "Foto barang", $class = "thumb")
{
    return '<img class="' .
        $class .
        '" loading="lazy" src="' .
        ($path ? "?media=" . rawurlencode($path) : "assets/mark.svg") .
        '" alt="' .
        h($alt) .
        '">';
}
function avatar($u)
{
    return $u["avatar_path"]
        ? media($u["avatar_path"], $u["display_name"], "avatar")
        : '<span class="avatar">' . h(preg_match("/^./u", $u["display_name"], $m) ? $m[0] : "S") . "</span>";
}
function pager($count, $size = 20)
{
    global $pg;
    $pages = ceil($count / $size);
    if ($pages < 2) {
        return "";
    }
    $s = '<nav class="pages">';
    foreach ([-1, 0, 1] as $n) {
        $v = $pg + $n;
        if ($v < 1 || $v > $pages) {
            continue;
        }
        $s .= $n
            ? linkto("?" . http_build_query(["page" => $v] + $_GET), $n < 0 ? "Sebelumnya" : "Berikutnya")
            : "<span>$pg / $pages</span>";
    }
    return $s . "</nav>";
}
function allowedItem($id)
{
    global $uid, $admin;
    $i = one(
        "SELECT i.*,u.display_name,u.avatar_path,c.name category FROM items i JOIN users u ON u.id=i.seller_id JOIN categories c ON c.id=i.category_id WHERE i.id=?",
        $id,
    );
    if (!$admin && $uid != $i["seller_id"]) {
        need($i["publication_status"] === "active", "Barang ini sedang disembunyikan.");
        if ($i["sale_status"] === "sold") {
            need(
                val("SELECT 1 FROM wishlists WHERE user_id=? AND item_id=?", $uid, $id) ||
                    val("SELECT 1 FROM conversations WHERE buyer_id=? AND item_id=?", $uid, $id),
                "Barang sudah terjual.",
            );
        }
    }
    return $i;
}
function serve($path)
{
    global $uid, $admin;
    need(preg_match('~^(fixtures|photos)/[a-zA-Z0-9_-]+\.(png|jpg|webp)$~D', $path));
    $ok = val('SELECT id FROM users WHERE avatar_path=? AND status="active"', $path);
    if (!$ok && $uid && !$admin) {
        // Snapshot boleh dibuka peserta, kecuali konten sedang dimoderasi.
        $ok = val("SELECT t.id FROM transactions t JOIN items i ON i.id=t.item_id WHERE t.cover_path=? AND ? IN(t.buyer_id,t.seller_id) AND i.publication_status<>'moderated'", $path, $uid);
    }
    if (!$ok) {
        $id = val("SELECT item_id FROM item_photos WHERE file_path=?", $path);
        need($id);
        allowedItem($id);
    }
    $f = ROOT . "/storage/" . $path;
    need(is_file($f));
    header("Content-Type: " . mime_content_type($f));
    header("Cache-Control: private,no-store");
    readfile($f);
    exit();
}
function reportButton($type, $id, $name)
{
    global $uid, $admin;
    if ($admin) {
        return "";
    }
    if (!$uid) {
        return linkto("?p=login", "Laporkan", "flag", "text");
    }
    return modal(
        "Laporkan " . $name,
        form("report", $id, ["target" => $type]) .
            selectSL("Alasan", "reason", WHY) .
            field("Keterangan (wajib jika memilih lainnya)", "details", "", "area", false, 'maxlength="2000"') .
            btn("Kirim laporan") .
            "</form>",
        "Laporkan",
        "flag",
        "plain",
    );
}
function methods(int $id)
{
    return array_column(
        all(
            "SELECT h.id,h.name FROM item_methods m JOIN handover_methods h ON h.id=m.method_id WHERE m.item_id=?",
            $id,
        ),
        "name",
        "id",
    );
}
function unread()
{
    global $uid;
    return (int) val("SELECT COUNT(*) FROM notifications WHERE recipient_id=? AND read_at IS NULL", $uid);
}
function guardRate($kind, $max, $seconds)
{
    $file = ROOT . "/storage/rate-" . hash("sha256", $kind . ($_SERVER["REMOTE_ADDR"] ?? "local"));
    $f = @fopen($file, "c+");
    need($f !== false, "Layanan sementara tidak tersedia.");
    need(flock($f, LOCK_EX), "Layanan sementara tidak tersedia.");
    $a = array_values(
        array_filter(json_decode(stream_get_contents($f), true) ?: [], fn($t) => $t > time() - $seconds),
    );
    if (count($a) >= $max) {
        fclose($f);
        need(false, "Terlalu banyak percobaan. Tunggu sebentar.");
    }
    $a[] = time();
    rewind($f);
    ftruncate($f, 0);
    fwrite($f, json_encode($a));
    fclose($f);
}
