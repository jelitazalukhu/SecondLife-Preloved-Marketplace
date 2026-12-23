<?php
ini_set("display_errors", "0");
header(
    "Content-Security-Policy: default-src 'self'; img-src 'self' blob:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
);
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");
header("X-Frame-Options: DENY");
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
header("Cache-Control: no-store");
$sessionDir = __DIR__ . '/../storage/sessions';
if (!is_dir($sessionDir)) @mkdir($sessionDir, 0700, true);
if (!is_dir($sessionDir) || !is_writable($sessionDir)) { http_response_code(503); exit('Folder sesi tidak dapat ditulis. Periksa storage/sessions.'); }
session_save_path($sessionDir);
ini_set('session.use_only_cookies','1');
ini_set("session.use_strict_mode", "1");
// Nama cookie unik untuk instalasi berbeda di localhost yang sama.
session_name('secondlife_' . substr(hash('sha256', str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/'))),0,12));
session_set_cookie_params([
    "httponly" => true,
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "samesite" => "Lax",
]);
if (!session_start()) { http_response_code(503); exit('Sesi tidak tersedia.'); }
if (isset($_SESSION['uid']) && time() - (int)($_SESSION['last_activity'] ?? time()) > 7200) {
    $_SESSION=[];
    session_regenerate_id(true);
}
if (!isset($_GET['poll']) && !isset($_GET['media'])) $_SESSION['last_activity']=time();
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
foreach (["base", "write", "market", "chat", "account", "admin"] as $file) {
    require __DIR__ . "/../app/" . $file . ".php";
}
function jsonSL($data, $code = 200)
{
    http_response_code($code);
    header("Content-Type: application/json");
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}
function brand()
{
    return '<a class="brand" href="./"><img src="assets/mark.svg" alt="">SecondLife</a>';
}
$post = $_SERVER["REQUEST_METHOD"] === "POST";
$api = isset($_GET["poll"]);
$me = null;
$uid = 0;
$admin = false;
$page = "home";
$id = 0;
$count = 0;
$code = 200;
ob_start();
try {
    [$dsn, $user, $pass] = require ROOT . "/config/database.php";
    $p = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $p->exec("SET time_zone='+00:00',sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    if (isset($_SESSION["uid"])) {
        $me = all("SELECT * FROM users WHERE id=?", $_SESSION["uid"])[0] ?? null;
        if (!$me || $me["status"] !== "active" || $me["session_version"] != $_SESSION["ver"]) {
            unset($_SESSION["uid"], $_SESSION["ver"]);
            $me = null;
        }
    }
    $uid = (int) ($me["id"] ?? 0);
    $admin = ($me["role"] ?? "") === "admin";
    if (isset($_GET["media"])) {
        session_write_close();
        serve(getv("media"));
    }
    if ($post) {
        need((int)($_SERVER['CONTENT_LENGTH'] ?? 0) <= 32*1024*1024, 'Ukuran permintaan melebihi batas 32 MB.');
        [$go, $msg] = mutate();
        jsonSL(compact("go", "msg"));
    }
    $page = getv("p", $admin ? "admin" : "home");
    $id = max(0, (int) getv("id"));
    $pg = max(1, min(100000, (int) getv("page", 1)));
    if ($api) {
        need($uid && !$admin, "Sesi berakhir. Masuk kembali.");
        session_write_close();
        $out = ["count" => unread()];
        if ($page === "chat") {
            if (!$id) {
                $out["threads"] = roomList(0);
            } else {
                if (getv("threads") === "1") {
                    $out["threads"] = roomList($id);
                }
                $i = roomInfo($id);
                $before = (int) getv("before");
                $out["messages"] = messages($id, (int) getv("last"), $before);
                $out["read"] = (int) val(
                    "SELECT MAX(id) FROM messages WHERE conversation_id=? AND sender_id=? AND read_at IS NOT NULL",
                    $id,
                    $uid,
                );
                $signature = hash(
                    "sha256",
                    serialize([
                        $i,
                        one(
                            "SELECT COUNT(*) n,MAX(updated_at) changed FROM offers WHERE conversation_id=?",
                            $id,
                        ),
                        one(
                            "SELECT COUNT(*) n,MAX(updated_at) changed FROM transactions WHERE conversation_id=?",
                            $id,
                        ),
                        val(
                            "SELECT COUNT(*) FROM reviews r JOIN transactions t ON t.id=r.transaction_id WHERE t.conversation_id=?",
                            $id,
                        ),
                    ]),
                );
                $out["version"] = $signature;
                if (getv("version") !== $signature) {
                    $out["head"] = roomHead($i);
                    $out["deals"] = negotiations($i);
                    $out["write"] = writable($i);
                }
            }
        }
        jsonSL($out);
    }
    if (
        !in_array(
            $page,
            [
                "home",
                "catalog",
                "login",
                "register",
                "item",
                "profile",
                "chat",
                "history",
                "transaction",
                "sell",
                "saved",
                "mine",
                "notices",
                "settings",
                "reports",
                "admin",
            ],
            true,
        )
    ) {
        $code = 404;
        throw new DomainException("Halaman tidak ditemukan.");
    }
    if ($page === "item" && !val("SELECT id FROM items WHERE id=?", $id)) {
        $code = 404;
        throw new DomainException("Barang tidak ditemukan.");
    }
    if (
        !$uid &&
        !in_array($page, ["home", "catalog", "item", "login", "register"], true) &&
        !($page === "profile" && $id)
    ) {
        $_SESSION["return"] = "?" . http_build_query($_GET);
        header("Location: ?p=login");
        exit();
    }
    if (!$uid && in_array($page, ["home", "catalog", "item", "profile"])) {
        $_SESSION["return"] = "?" . http_build_query($_GET);
    }
    if ($uid && in_array($page, ["login", "register"])) {
        header("Location: ./");
        exit();
    }
    if ($admin && $page === "home") {
        $page = "admin";
    }
    need(
        $admin ? in_array($page, ["admin", "item", "profile"], true) : $page !== "admin",
        "Halaman ini tidak tersedia untuk akunmu.",
    );
    $cats = array_column(
        all("SELECT id,name FROM categories WHERE status='active' ORDER BY id"),
        "name",
        "id",
    );
    $count = $uid && !$admin ? unread() : 0;
    switch ($page) {
        case "home":
        case "catalog":
            catalog($page === "home");
            break;
        case "login":
        case "register":
            authPage($page === "register");
            break;
        case "item":
            detail($id);
            break;
        case "sell":
            sell($id);
            break;
        case "profile":
            profilePage($id);
            break;
        case "chat":
            chatPage($id);
            break;
        case "history":
        case "transaction":
            historySL($page === "transaction" ? $id : 0);
            break;
        case "saved":
        case "mine":
        case "notices":
        case "settings":
        case "reports":
            personal($page);
            break;
        case "admin":
            adminPage();
            break;
        default:
            $code = 404;
            throw new DomainException("Halaman yang kamu cari tidak ditemukan.");
    }
    $content = ob_get_clean();
} catch (Throwable $e) {
    ob_end_clean();
    $known = $e instanceof DomainException;
    $code = $code === 404 ? 404 : ($known ? 403 : 500);
    $message = $known
        ? $e->getMessage()
        : "Permintaan belum berhasil. Coba lagi. Jika baru memasang aplikasi, periksa koneksi dan impor database.";
    if ($e instanceof PDOException && in_array($e->errorInfo[1] ?? 0, [1062, 1406, 3819, 4025, 1265, 1452])) {
        $code = 422;
        $message = "Data sudah ada, terlalu panjang, atau tidak sesuai. Periksa isian dan status terbaru.";
    }
    if (!$known) {
        error_log(
            "SecondLife " .
                get_class($e) .
                " " .
                $e->getCode() .
                " " .
                basename($e->getFile()) .
                ":" .
                $e->getLine(),
        );
    }
    if ($post || $api) {
        jsonSL(["error" => $message], $code);
    }
    if (isset($_GET['media'])) { http_response_code($known ? 404 : 500); exit(); }
    http_response_code($code);
    $content =
        '<section class="narrow box"><h1>' .
        $code .
        "</h1><p>" .
        h($message) .
        "</p>" .
        linkto("./", "Kembali ke beranda") .
        "</section>";
}
require ROOT . "/app/layout.php";
