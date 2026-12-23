<?php
function savedBtn($i)
{
    global $uid, $admin;
    $id = $i["id"];
    if ($admin || $uid == $i["seller_id"]) {
        return "";
    }
    $on = $uid && val("SELECT id FROM wishlists WHERE user_id=? AND item_id=?", $uid, $id);
    if (!$uid) {
        return '<a class="btn icon save" aria-label="Masuk untuk menyimpan" href="?p=login">' .
            ico("bookmark") .
            "</a>";
    }
    if (!$on && ($i["sale_status"] ?? "sold") === "sold") {
        return "";
    }
    return act(
        $on ? "unsave" : "save",
        $id,
        $on ? "Hapus dari Tersimpan" : "Simpan",
        [],
        "bookmark",
        "icon save" . ($on ? " marked" : ""),
    );
}
function cards($items, $mine = false)
{
    if (!$items) {
        return blank("Belum ada barang di sini.");
    }
    $s = '<div class="grid products">';
    foreach ($items as $i) {
        if (empty($i["name"])) {
            $s .=
                '<article class="box">Barang tidak tersedia.' .
                act("unsave", $i["id"], "Hapus dari Tersimpan") .
                "</article>";
            continue;
        }
        $id = $i["id"];
        $photo =
            $i["cover"] ?? val("SELECT file_path FROM item_photos WHERE item_id=? AND position_no=1", $id);
        $s .=
            '<article class="product'.($mine ? ' managed-product' : '').'"><a href="?p=item&id=' .
            $id .
            '"><div class="cover">' .
            media($photo, $i["name"], "photo") .
            ($i["sale_status"] !== "available" ? badge($i["sale_status"]) : "") .
            '</div><div class="meta">' .
            h(COND[$i["item_condition"]]) .
            ($i["negotiable"] ? " · Bisa nego" : " · Harga pas") .
            '</div><h3 title="' . h($i["name"]) . '">' .
            h($i["name"]) .
            "</h3><strong>" .
            rup($i["price"]) .
            '</strong><small class="product-location" title="' . h($i["location"]) . '">' .
            ico("map-pin") .
            h($i["location"]) .
            "</small></a>" .
            savedBtn($i);
        if ($mine) {
            $s .=
                '<div class="row">' .
                badge($i["publication_status"]) .
                badge($i["sale_status"]) .
                "</div><small>" .
                dt($i["published_at"]) .
                "</small>" .
                manage($i);
        }
        $s .= "</article>";
    }
    return $s . "</div>";
}
function manage($i)
{
    if ($i["sale_status"] !== "available" || $i["publication_status"] === "moderated") {
        return "";
    }
    $a = $i["publication_status"] === "active";
    return '<div class="row">' .
        linkto(url("sell", $i["id"]), "Edit", "pencil") .
        act(
            $a ? "archive" : "relist",
            $i["id"],
            $a ? "Arsipkan" : "Aktifkan",
            ["rev" => $i["revision"]],
            "",
            "plain",
            $a
                ? "Arsipkan barang dan tutup penawaran serta permintaan yang masih aktif?"
                : "Terbitkan kembali barang ini?",
        ) .
        "</div>";
}
function catalog($home)
{
    global $cats, $pg, $uid;
    $cat = (int) getv("cat");
    $term = getv("q");
    $sort = getv("sort", "new");
    $st = getv("status") === "reserved" ? "reserved" : "available";
    $where = ["publication_status='active'", "sale_status=?"];
    $params = [$st];
    $chips = [];
    if ($term !== "") {
        $where[] = "(name LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')";
        $like = "%" . strtr($term, ["!" => "!!", "%" => "!%", "_" => "!_"]) . "%";
        array_push($params, $like, $like);
        $chips[] = "“" . $term . "”";
    }
    foreach (
        [
            "cat" => "category_id =",
            "condition" => "item_condition =",
            "min" => "price >=",
            "max" => "price <=",
            "location" => "location LIKE",
        ]
        as $k => $expr
    ) {
        $v = getv($k);
        if ($v === "") {
            continue;
        }
        if (in_array($k, ["min", "max"])) {
            need(preg_match('/^[0-9]+$/D', $v), "Gunakan angka untuk rentang harga.");
        }
        $where[] = $expr . " ?";
        $params[] = $k === "location" ? "%" . $v . "%" : $v;
        $chips[] = match ($k) {
            "cat" => $cats[$cat] ?? "Kategori",
            "condition" => COND[$v] ?? $v,
            "min" => "Mulai " . rup($v),
            "max" => "Hingga " . rup($v),
            default => $v,
        };
    }
    if ($st === "reserved") {
        $chips[] = "Sedang dipesan";
    }
    $order = ["low" => "price,id", "high" => "price DESC,id DESC"][$sort] ?? "published_at DESC,id DESC";
    $where = implode(" AND ", $where);
    $n = val("SELECT COUNT(*) FROM items WHERE $where", ...$params);
    $items = all(
        "SELECT * FROM items WHERE $where ORDER BY $order LIMIT 20 OFFSET " . ($pg - 1) * 20,
        ...$params,
    );
    if ($home && $pg === 1) {
        echo '<section class="hero"><div><div class="eyebrow">Give things a second chance</div><h1>Barang lama,<br><em>cerita baru.</em></h1><p>Temukan barang preloved pilihan dan beri kesempatan kedua untuk barang yang kamu punya.</p><div class="row">' .
            linkto("#koleksi", "Jelajahi Barang", "arrow-down", "btn primary") .
            linkto("?p=sell", "Jual Barang", "plus", "btn outline") .
            "</div></div></section>";
    }
    echo '<section id="koleksi"><nav class="categories" aria-label="Kategori">';
    foreach ([0 => "Semua"] + $cats as $k => $c) {
        $ic =
            [
                "layout-grid",
                "shirt",
                "footprints",
                "shopping-bag",
                "headphones",
                "book-open",
                "lamp-desk",
                "shapes",
            ][$k] ?? "tag";
        $u = $_GET;
        unset($u["page"], $u["cat"]);
        $u["p"] = "catalog";
        if ($k) {
            $u["cat"] = $k;
        }
        echo linkto("?" . http_build_query($u), $c, $ic, "chip " . ($cat === $k ? "chosen" : ""));
    }
    echo '</nav><div class="between heading"><div><h2>' .
        ($home ? "Barang terbaru" : ($term ? "Hasil pencarian" : "Jelajahi barang")) .
        "</h2>" .
        (!$home ? "<small>" . $n . " barang ditemukan</small>" : "") .
        '</div><div class="row tools">';
    $filters =
        '<form method="get" class="stack">' .
        hidden("p", "catalog") .
        hidden("q", $term) .
        hidden("sort", $sort) .
        selectSL("Kategori", "cat", ["" => "Semua kategori"] + $cats, $cat) .
        selectSL("Kondisi", "condition", ["" => "Semua kondisi"] + COND, getv("condition")) .
        '<div class="pair">' .
        field("Harga minimum", "min", getv("min"), "number", false, 'min="0"') .
        field("Harga maksimum", "max", getv("max"), "number", false, 'min="0"') .
        "</div>" .
        field("Lokasi umum", "location", getv("location"), "text", false) .
        selectSL("Ketersediaan", "status", ["available" => "Tersedia", "reserved" => "Sedang dipesan"], $st) .
        btn("Terapkan filter") .
        linkto("?p=catalog", "Atur ulang") .
        "</form>";
    echo modal("Filter barang", $filters, "Filter", "sliders-horizontal", "outline") .
        '<form method="get" class="sort">' .
        hidden("p", "catalog");
    foreach (["q", "cat", "condition", "min", "max", "location", "status"] as $k) {
        if (getv($k) !== "") {
            echo hidden($k, getv($k));
        }
    }
    echo '<select aria-label="Urutkan barang" name="sort" data-auto>' .
        opts(["new" => "Terbaru", "low" => "Termurah", "high" => "Termahal"], $sort) .
        "</select></form></div></div>";
    if ($chips) {
        echo '<div class="row filters">' .
            implode("", array_map(fn($c) => '<span class="badge">' . h($c) . "</span>", $chips)) .
            linkto("?p=catalog", "Hapus filter", "x", "text") .
            "</div>";
    }
    echo $items
        ? cards($items) . pager($n)
        : blank("Tidak ada barang yang cocok. Coba kata lain atau ubah filter.", "search") .
            linkto("?p=catalog", "Lihat semua barang");
    echo "</section>";
}
function rating($id)
{
    $r = one(
        "SELECT AVG(rating) score,COUNT(*) n FROM reviews WHERE reviewed_id=? AND status='visible'",
        $id,
    );
    return $r["n"]
        ? "★ " . number_format($r["score"], 1, ",", ".") . " · " . $r["n"] . " ulasan"
        : "Belum ada ulasan";
}
function detail($id)
{
    global $uid, $admin;
    $i = allowedItem($id);
    $own = $uid == $i["seller_id"];
    $photos = all("SELECT file_path FROM item_photos WHERE item_id=? ORDER BY position_no", $id);
    echo linkto(
        $admin ? "?p=admin&tab=items" : "?p=catalog",
        $admin ? "Moderasi barang" : "Jelajahi barang",
        "arrow-left",
        "text back",
    ) .
        '<div class="detail"><div class="gallery">' .
        media($photos[0]["file_path"] ?? null, $i["name"], "mainphoto") .
        '<div class="row">';
    foreach ($photos as $k => $f) {
        echo '<button class="pick" aria-label="Foto ' .
            ($k + 1) .
            '">' .
            media($f["file_path"]) .
            "</button>";
    }
    echo '</div></div><section class="stack"><div class="row">' .
        badge($i["sale_status"]) .
        ($own || $admin ? badge($i["publication_status"]) : "") .
        "<small>" .
        h($i["category"]) .
        "</small></div><h1>" .
        h($i["name"]) .
        '</h1><div class="row"><b class="price">' .
        rup($i["price"]) .
        "</b>" .
        ($i["negotiable"] ? "Bisa nego" : "Harga pas") .
        "</div><small>" .
        ico("map-pin") .
        h($i["location"]) .
        " · " .
        dt($i["published_at"]) .
        "</small>";
    if ($uid && !$admin && $i["sale_status"] !== "available") {
        $winner = val(
            "SELECT conversation_id FROM transactions WHERE item_id=? AND winner_slot=1 AND ? IN(buyer_id,seller_id)",
            $id,
            $uid,
        );
        if ($winner) {
            echo linkto(url("chat", $winner), "Buka percakapan transaksi", "message-circle");
        }
    }
    if ($own) {
        echo linkto("?p=mine", "Kelola Barang", "package", "btn primary") . manage($i);
    } elseif (!$admin) {
        echo '<div class="row buybar">';
        if ($i["sale_status"] === "available") {
            echo $uid
                ? act("room", $id, "Saya Tertarik", [], "message-circle", "primary")
                : linkto("?p=login", "Saya Tertarik", "message-circle", "btn primary");
        } else {
            echo "<b>" .
                ($i["sale_status"] === "sold" ? "Barang sudah terjual." : "Barang sedang dipesan.") .
                "</b>";
        }
        echo savedBtn($i) . "</div>";
    }
    echo '<div class="box stack"><h3>Tentang barang</h3><p class="pre">' . h($i["description"]) . "</p><dl>";
    foreach (
        [
            "Kondisi" => COND[$i["item_condition"]],
            "Pemakaian" => $i["usage_duration"],
            "Kekurangan" => $i["defects"],
            "Merek" => $i["brand"],
            "Ukuran" => $i["size_label"],
            "Alasan dijual" => $i["sale_reason"],
            "Penyerahan" => implode(", ", methods($id)),
        ]
        as $k => $v
    ) {
        if ($v !== null) {
            echo "<dt>" . $k . "</dt><dd>" . h($v) . "</dd>";
        }
    }
    echo '</dl></div><a class="box row" href="' .
        url("profile", $i["seller_id"]) .
        '">' .
        avatar($i) .
        "<div><b>" .
        h($i["display_name"]) .
        "</b><small>" .
        rating($i["seller_id"]) .
        "</small></div>" .
        ico("chevron-right") .
        "</a>";
    if (!$own) {
        echo reportButton("item", $id, $i["name"]);
    }
    echo '</section></div><h2 class="section">Lainnya dari penjual</h2>' .
        cards(
            all(
                "SELECT * FROM items WHERE seller_id=? AND id<>? AND publication_status='active' AND sale_status='available' ORDER BY id DESC LIMIT 4",
                $i["seller_id"],
                $id,
            ),
        );
}
function sell($id)
{
    global $uid, $cats, $me;
    $i = [];
    $photos = [];
    $ms = [];
    if ($id) {
        $i = allowedItem($id);
        need(
            $i["seller_id"] == $uid &&
                $i["sale_status"] === "available" &&
                $i["publication_status"] !== "moderated",
        );
        $photos = all("SELECT * FROM item_photos WHERE item_id=? ORDER BY position_no", $id);
        $ms = methods($id);
    }
    echo '<div class="narrow"><h1>' .
        ($id ? "Edit barang" : "Jual barang") .
        "</h1><p>" .
        ($id
            ? "Menyimpan perubahan akan menutup tawaran dan permintaan yang masih aktif."
            : "Saatnya memberi ruang untuk hal baru. Ceritakan kondisi barangmu dengan jujur.") .
        "</p>" .
        form(
            "publish",
            $id,
            ["rev" => $i["revision"] ?? 1],
            "stack editor",
            $id ? "Simpan perubahan dan tutup negosiasi aktif?" : "",
        ) .
        '<section class="box stack"><h2>Foto barang</h2><p>Gunakan 1–5 foto asli. Foto pertama menjadi sampul. JPEG, PNG atau WebP, maksimal 5 MB dan 16 MP per foto.</p><div id="previews">';
    foreach ($photos as $f) {
        echo '<div data-photo="' . $f["id"] . '">' . media($f["file_path"]) . "</div>";
    }
    echo '</div><label class="upload">' .
        ico("image-plus") .
        ' Tambah foto<input type="file" id="photos" multiple accept="image/jpeg,image/png,image/webp"></label><progress hidden max="100"></progress></section><section class="box stack"><h2>Informasi barang</h2>' .
        field("Nama barang", "name", $i["name"] ?? "", "text", true, 'maxlength="150"') .
        '<div class="pair">' .
        selectSL(
            "Kategori",
            "category_id",
            ["" => "Pilih kategori"] + $cats,
            $i["category_id"] ?? "",
            "required",
        ) .
        selectSL(
            "Kondisi",
            "item_condition",
            ["" => "Pilih kondisi"] + COND,
            $i["item_condition"] ?? "",
            "required",
        ) .
        "</div>" .
        field(
            "Lama pemakaian",
            "usage_duration",
            $i["usage_duration"] ?? "",
            "text",
            true,
            'maxlength="80" placeholder="Misalnya 6 bulan atau tidak diketahui"',
        ) .
        '<div class="pair">' .
        field("Merek (opsional)", "brand", $i["brand"] ?? "", "text", false, 'maxlength="80"') .
        field("Ukuran (opsional)", "size_label", $i["size_label"] ?? "", "text", false, 'maxlength="50"') .
        "</div>" .
        field("Deskripsi", "description", $i["description"] ?? "", "area", true, 'maxlength="5000"') .
        field(
            "Kekurangan",
            "defects",
            $i["defects"] ?? "",
            "area",
            true,
            'maxlength="500" placeholder="Jelaskan minus atau tulis tidak ada kekurangan yang diketahui"',
        ) .
        field("Alasan dijual (opsional)", "sale_reason", $i["sale_reason"] ?? "", "text", false, 'maxlength="255"') .
        '</section><section class="box stack"><h2>Harga dan penyerahan</h2>' .
        field("Harga (Rp)", "price", $i["price"] ?? "", "number", true, 'min="1" max="99999999999999"') .
        selectSL("Negosiasi", "negotiable", [0 => "Harga pas", 1 => "Bisa nego"], $i["negotiable"] ?? 0) .
        field("Kota atau area umum, tanpa alamat rumah", "location", $i["location"] ?? $me["location"], "text", true, 'maxlength="100"') .
        "<fieldset><legend>Pilih minimal satu cara penyerahan</legend>";
    foreach (all("SELECT * FROM handover_methods") as $m) {
        echo '<label class="check"><input type="checkbox" name="methods[]" value="' .
            $m["id"] .
            '" ' .
            (isset($ms[$m["id"]]) ? "checked" : "") .
            ">" .
            h($m["name"]) .
            "</label>";
    }
    echo '</fieldset><label class="check"><input type="checkbox" name="ownership" value="yes" required>Saya berhak menjual barang ini dan informasinya benar.</label></section>' .
        btn($id ? "Simpan perubahan" : "Publikasikan Barang", "check") .
        linkto("?p=mine", "Batalkan") .
        "</form></div>";
}
