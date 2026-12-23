<?php
function uploadPhoto($key)
{
    $f = $_FILES[$key] ?? [];
    need(($f["error"] ?? 1) === 0 && is_int($f["size"] ?? null) && $f["size"] > 0 && $f["size"] <= 5242880, "Foto gagal diunggah. Batas tiap foto 5 MB.");
    $tmp = $f["tmp_name"] ?? '';
    need(is_string($tmp) && is_uploaded_file($tmp), "Unggahan tidak valid.");
    need(function_exists('imagecreatefromstring'), "Aktifkan ekstensi GD pada PHP.");
    $size = @getimagesize($tmp);
    need(
        $size &&
            $size[0] * $size[1] <= 16000000 &&
            in_array(mime_content_type($tmp), ["image/jpeg", "image/png", "image/webp"], true),
        "Gunakan JPEG, PNG, atau WebP hingga 16 megapiksel.",
    );
    $im = @imagecreatefromstring(file_get_contents($tmp));
    need($im, "Foto tidak dapat dibaca.");
    if (function_exists("exif_read_data") && $size[2] === 2) {
        $o = @exif_read_data($tmp)["Orientation"] ?? 1;
        if (in_array($o, [3, 6, 8])) {
            $im = imagerotate($im, [3 => 180, 6 => -90, 8 => 90][$o], 0);
        }
    }
    if (max(imagesx($im), imagesy($im)) > 1600) {
        $im = imagescale($im, max(1, (int) ((1600 * imagesx($im)) / max(imagesx($im), imagesy($im)))));
    }
    $path = "photos/" . bin2hex(random_bytes(18)) . ".jpg";
    $dest = ROOT . "/storage/" . $path;
    if (!@imagejpeg($im, $dest, 88) || !is_file($dest) || filesize($dest) === 0) {
        @unlink($dest);
        need(false, "Penyimpanan foto gagal. Periksa izin folder storage/photos.");
    }
    imagedestroy($im);
    return $path;
}
function cleanNewPhotos(array $paths): void
{
    global $p;
    foreach ($paths as $path) {
        if (!preg_match('~^photos/[a-f0-9]{36}\.jpg$~D', $path)) continue;
        // Jika commit tidak pasti, jangan hapus file yang mungkin telah direferensikan.
        try {
            if (!val("SELECT 1 FROM item_photos WHERE file_path=? UNION ALL SELECT 1 FROM transactions WHERE cover_path=? UNION ALL SELECT 1 FROM users WHERE avatar_path=? LIMIT 1",$path,$path,$path)) @unlink(ROOT.'/storage/'.$path);
        } catch (Throwable $ignored) { error_log('SecondLife: media cleanup deferred'); }
    }
}
function saveItem($id)
{
    global $uid, $p;
    guardRate("uploads", 30, 300);
    need(inp("ownership") === "yes", "Konfirmasikan hak jual barang.");
    $order = $_POST["photos"] ?? [];
    need(
        is_array($order) &&
            count($order) >= 1 &&
            count($order) <= 5 &&
            count(array_filter($order, fn($k) => is_string($k) && preg_match('/^(?:new[a-f0-9]{32}|[1-9][0-9]{0,13})$/D', $k))) === count($order) &&
            count(array_unique($order)) === count($order),
        "Pilih satu sampai lima foto berbeda.",
    );
    $files = [];
    // Tolak edit tanpa hak akses sebelum melakukan operasi file yang mahal.
    if ($id) {
        $candidate = one("SELECT seller_id,sale_status,publication_status,revision FROM items WHERE id=?", $id);
        need($candidate['seller_id']==$uid && $candidate['sale_status']==='available' && $candidate['publication_status']!=='moderated' && $candidate['revision']==num('rev'));
    }
    try {
    foreach ($order as $key) {
        if (str_starts_with($key, "new")) {
            $files[$key] = uploadPhoto($key);
        }
    }
    return atomic($p, function () use ($p, $uid, $id, $order, $files) {
        $old = [];
        if ($id) {
            $i = itemLock($p, $id);
            need(
                $i["seller_id"] == $uid &&
                    $i["sale_status"] === "available" &&
                    $i["publication_status"] !== "moderated" &&
                    $i["revision"] == num("rev"),
            );
            $old = array_column(
                all("SELECT * FROM item_photos WHERE item_id=? FOR UPDATE", $id),
                "file_path",
                "id",
            );
        }
        account($p, $uid);
        $cat = num("category_id");
        one("SELECT id FROM categories WHERE id=? AND status='active' FOR UPDATE", $cat);
        $rawMethods = $_POST['methods'] ?? [];
        need(is_array($rawMethods) && count($rawMethods)>=1 && count($rawMethods)<=3, "Pilih metode penyerahan yang valid.");
        foreach ($rawMethods as $v) need(is_string($v) && preg_match('/^[1-9][0-9]{0,13}$/D',$v), "Metode penyerahan tidak valid.");
        $m = array_unique($rawMethods);
        need(isset(COND[inp("item_condition")]) && in_array(inp("negotiable"), ["0", "1"], true));
        $fields = [
            "category_id" => $cat,
            "name" => textLimit("name",150,true),
            "description" => textLimit("description",5000,true),
            "price" => num("price"),
            "negotiable" => inp("negotiable"),
            "item_condition" => req("item_condition"),
            "usage_duration" => textLimit("usage_duration",80,true),
            "defects" => textLimit("defects",500,true),
            "brand" => textLimit("brand",80) ?: null,
            "size_label" => textLimit("size_label",50) ?: null,
            "sale_reason" => textLimit("sale_reason",255) ?: null,
            "location" => textLimit("location",100,true),
        ];
        run(
            "UPDATE users SET location=? WHERE id=? AND (location IS NULL OR location='')",
            $fields["location"],
            $uid,
        );
        $set = implode("=?,", array_keys($fields)) . "=?";
        $args = array_values($fields);
        if ($id) {
            invalidate($p, $id, "Informasi barang berubah");
            run("UPDATE items SET $set,revision=revision+1 WHERE id=?", ...array_merge($args, [$id]));
            run("DELETE FROM item_photos WHERE item_id=?", $id);
            run("DELETE FROM item_methods WHERE item_id=?", $id);
        } else {
            run(
                "INSERT INTO items SET $set,seller_id=?,published_at=UTC_TIMESTAMP(6)",
                ...array_merge($args, [$uid]),
            );
            $id = (int) $p->lastInsertId();
        }
        foreach (array_values($order) as $j => $key) {
            $path = $files[$key] ?? ($old[$key] ?? null);
            need($path);
            run("INSERT INTO item_photos(item_id,position_no,file_path) VALUES(?,?,?)", $id, $j + 1, $path);
        }
        foreach ($m as $v) {
            run("INSERT INTO item_methods(item_id,method_id) VALUES(?,?)", $id, $v);
        }
        return $id;
    });
    } catch (Throwable $e) {
        cleanNewPhotos(array_values($files));
        throw $e;
    }
}
function adminWrite($op, $id)
{
    global $p, $uid;
    $reason = textLimit("reason", in_array($op,["hide","suspend","admin_cancel"],true)?255:500,true);
    if (in_array($op, ["hide", "suspend", "restore", "activate"], true)) {
        $type = in_array($op, ["suspend", "activate"]) ? "user" : "item";
        if (in_array($op, ["hide", "suspend"])) {
            moderate($p, $uid, $type, $id, $reason);
        } else {
            restoreSL($p, $uid, $type, $id, $reason);
        }
    } elseif ($op === "resolve") {
        resolveSL($p, $uid, $id, req("state"), $reason);
    } elseif ($op === "admin_cancel") {
        decide($p, $uid, $id, "admin_cancel", $reason);
    } else {
        atomic($p, function () use ($op, $id, $uid, $p, $reason) {
            account($p, $uid, "admin");
            if ($op === "category") {
                $col = "category_id";
                $state = req("state");
                need(in_array($state, ["active", "inactive"], true));
                if ($id) {
                    one("SELECT id FROM categories WHERE id=? FOR UPDATE",$id);
                    run("UPDATE categories SET name=?,status=? WHERE id=?", textLimit("name",80,true), $state, $id);
                } else {
                    run("INSERT INTO categories(name,status) VALUES(?,?)", textLimit("name",80,true), $state);
                    $id = (int) $p->lastInsertId();
                }
                $action = "category_" . $state;
            } else {
                need($op === "visibility");
                $col = "review_id";
                $r = one("SELECT * FROM reviews WHERE id=? FOR UPDATE", $id);
                $state = req("state");
                need(in_array($state, ["visible", "hidden"], true) && $r["status"] !== $state);
                run("UPDATE reviews SET status=? WHERE id=?", $state, $id);
                $action = "review_" . $state;
            }
            run(
                "INSERT INTO admin_logs(admin_id,action,reason,$col) VALUES(?,?,?,?)",
                $uid,
                $action,
                $reason,
                $id,
            );
            if (isset($r)) {
                $log = $p->lastInsertId();
                notice($p, $r["reviewer_id"], $state, "review_id", $id, $log);
            }
        });
    }
}
function newPassword()
{
    $s = $_POST["password"] ?? "";
    need(
        is_string($s) && preg_match('/^.{8,}$/usD', $s) && strlen($s) <= 72 && !str_contains($s, chr(0)),
        "Gunakan minimal 8 karakter dan maksimal 72 byte.",
    );
    need($s === ($_POST["repeat"] ?? null), "Konfirmasi sandi belum cocok.");
    return password_hash($s, PASSWORD_DEFAULT);
}
function mutate()
{
    global $p, $uid, $admin, $me;
    need(hash_equals($_SESSION["csrf"], inp("csrf")), "Sesi berubah. Muat ulang halaman lalu coba lagi.");
    $op = req("op");
    $id = (int) inp("id");
    $key = req("key");
    need(preg_match('/^[a-f0-9]{32}$/D', $key), "Kunci permintaan tidak valid.");
    $go = "";
    $msg = "Perubahan disimpan.";
    if (in_array($op, ["login", "register"])) {
        need(!$uid);
        guardRate("login", 30, 300);
        $email = strtolower(req("email"));
        need(filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 191, "Periksa alamat email.");
        if ($op === "register") {
            need(!val("SELECT id FROM users WHERE email=?", $email), "Email sudah digunakan.");
            run(
                "INSERT INTO users(display_name,email,password_hash,location) VALUES(?,?,?,?)",
                textLimit("display_name",80,true),
                $email,
                newPassword(),
                textLimit("location",100) ?: null,
            );
            $msg = "Akun berhasil dibuat. Selamat datang!";
        }
        $u = all("SELECT * FROM users WHERE email=?", $email)[0] ?? null;
        need(
            $u && password_verify(passwordInput("password"), $u["password_hash"]),
            "Email atau kata sandi kurang tepat.",
        );
        need(
            $u["status"] === "active",
            "Akun ditangguhkan. Hubungi administrator untuk peninjauan atau bantuan transaksi.",
        );
        $back = $_SESSION["return"] ?? "?p=home";
        session_regenerate_id(true);
        $_SESSION = ["uid" => $u["id"], "ver" => $u["session_version"], "last_activity" => time()];
        return [
            $u["role"] === "admin" ? "?p=admin" : $back,
            $op === "login" ? "Selamat datang kembali." : $msg,
        ];
    }
    need($uid, "Masuk kembali untuk melanjutkan.");
    if ($op === "logout") {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>$cookie['path'],'domain'=>$cookie['domain'],'secure'=>$cookie['secure'],'httponly'=>true,'samesite'=>'Lax']);
        session_destroy();
        return ["?p=home", "Kamu sudah keluar."];
    }
    if ($admin && $op !== "password") {
        adminWrite($op, $id);
        return ["", "Keputusan disimpan dalam log aktivitas."];
    }
    switch ($op) {
        case "profile":
            $photo = $me["avatar_path"];
            if (($_FILES["avatar"]["error"] ?? 4) !== 4) {
                $photo = uploadPhoto("avatar");
            }
            try {
                atomic($p, function() use ($p,$uid,$photo) {
                    account($p,$uid);
                    run("UPDATE users SET display_name=?,location=?,bio=?,avatar_path=? WHERE id=?",textLimit("display_name",80,true),textLimit("location",100) ?: null,textLimit("bio",500) ?: null,$photo,$uid);
                });
            } catch (Throwable $e) {
                if ($photo !== $me['avatar_path']) cleanNewPhotos([$photo]);
                throw $e;
            }
            $go = "?p=profile";
            break;
        case "password":
            need(password_verify(passwordInput("old"), $me["password_hash"]), "Sandi lama salah.");
            need(
                run(
                    "UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=? AND session_version=? AND status='active'",
                    newPassword(),
                    $uid,
                    $me["session_version"],
                )->rowCount() === 1,
            );
            $_SESSION["ver"]++;
            session_regenerate_id(true);
            break;
        case "save":
            bookmark($p, $uid, $id);
            $msg = "Masuk ke Barang Tersimpan.";
            break;
        case "unsave":
            run("DELETE FROM wishlists WHERE user_id=? AND item_id=?", $uid, $id);
            $msg = "Dihapus dari Tersimpan.";
            break;
        case "publish":
            need(preg_match('/^[a-f0-9]{32}$/D', $key), "Kunci publikasi tidak valid.");
            if (!isset($_SESSION["published"][$key])) {
                $_SESSION["published"][$key] = saveItem($id);
                $_SESSION["published"] = array_slice($_SESSION["published"], -50, null, true);
            }
            $go = url("item", $_SESSION["published"][$key]);
            break;
        case "archive":
        case "relist":
            atomic($p, function () use ($p, $uid, $id, $op) {
                $i = itemLock($p, $id);
                account($p, $uid);
                $archive = $op === "archive";
                need(
                    $i["seller_id"] == $uid &&
                        $i["sale_status"] === "available" &&
                        $i["publication_status"] === ($archive ? "active" : "archived") &&
                        $i["revision"] == num("rev"),
                );
                if ($archive) {
                    invalidate($p, $id, "Diarsipkan");
                } else {
                    one(
                        "SELECT id FROM categories WHERE id=? AND status='active' FOR UPDATE",
                        $i["category_id"],
                    );
                }
                run(
                    "UPDATE items SET publication_status=?,revision=revision+1 WHERE id=?",
                    $archive ? "archived" : "active",
                    $id,
                );
            });
            break;
        case "room":
            $go = url("chat", openRoom($p, $uid, $id));
            break;
        case "send":
            guardRate("chat", 90, 60);
            sendText($p, $uid, $id, textLimit("body",4000,true), $key);
            $msg = "";
            break;
        case "bid":
            bid($p, $uid, $id, num("amount"), num("rev"), $key, (int) inp("replace") ?: null);
            break;
        case "answer":
            answerBid($p, $uid, $id, req("state"));
            break;
        case "take":
            requestItem($p, $uid, $id, num("method"), num("rev"), (int) inp("offer") ?: null, $key);
            $msg = "Permintaan dikirim. Tunggu persetujuan penjual.";
            break;
        case "decide":
            $a = req("action");
            need(in_array($a, ["approve", "reject", "withdraw", "complete", "cancel"], true));
            decide($p, $uid, $id, $a, textLimit("reason",255));
            break;
        case "review":
            reviewSL($p, $uid, $id, num("stars"), textLimit("comment",1000) ?: null);
            break;
        case "report":
            $t = req("target");
            if ($t === "item") {
                allowedItem($id);
            } else {
                one("SELECT id FROM users WHERE id=? AND role='user'", $id);
            }
            need(isset(WHY[inp("reason")]));
            if (inp("reason") === "other") {
                req("details");
            }
            reportSL($p, $uid, $t, $id, req("reason"), textLimit("details",2000) ?: null);
            $go = "?p=reports";
            $msg = "Laporan diterima untuk ditinjau.";
            break;
        case "read":
            run(
                "UPDATE notifications SET read_at=UTC_TIMESTAMP(6) WHERE recipient_id=? AND read_at IS NULL AND (?=0 OR id=?)",
                $uid,
                $id,
                $id,
            );
            break;
        case "openNotice":
            $n = one("SELECT * FROM notifications WHERE id=? AND recipient_id=?", $id, $uid);
            run(
                "UPDATE notifications SET read_at=COALESCE(read_at,UTC_TIMESTAMP(6)) WHERE id=? AND recipient_id=?",
                $id,
                $uid,
            );
            $go = match (true) {
                !!$n["message_id"] => url(
                    "chat",
                    val("SELECT conversation_id FROM messages WHERE id=?", $n["message_id"]),
                ),
                !!$n["offer_id"] => url(
                    "chat",
                    val("SELECT conversation_id FROM offers WHERE id=?", $n["offer_id"]),
                ),
                !!$n["transaction_id"] => url("transaction", $n["transaction_id"]),
                !!$n["item_id"] => url("item", $n["item_id"]),
                !!$n["report_id"] => "?p=reports",
                !!$n["review_id"] => url(
                    "profile",
                    val("SELECT reviewed_id FROM reviews WHERE id=?", $n["review_id"]),
                ) . "#reviews",
                default => "?p=profile",
            };
            break;
        case "seen":
            run(
                "UPDATE messages m JOIN conversations c ON c.id=m.conversation_id JOIN items i ON i.id=c.item_id SET m.read_at=UTC_TIMESTAMP(6) WHERE c.id=? AND ? IN(c.buyer_id,i.seller_id) AND m.sender_id<>? AND m.id<=? AND m.read_at IS NULL",
                $id,
                $uid,
                $uid,
                num("last"),
            );
            break;
        default:
            need(false);
    }
    return [$go, $msg];
}
