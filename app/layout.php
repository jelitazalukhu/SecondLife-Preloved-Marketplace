<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,interactive-widget=resizes-content"><meta name="theme-color" content="#641f32"><meta name="csrf" content="<?= h(
    $_SESSION["csrf"],
) ?>"><title>SecondLife · Marketplace Preloved</title><link rel="icon" href="assets/mark.svg"><link rel="stylesheet" href="assets/style.css"><script defer src="assets/icons.js"></script><script defer src="assets/app.js"></script></head>
<body class="<?= ($page === "chat" && $id ? "chatting " : "") .
    ($admin ? "staff" : "") ?>" data-user="<?= $uid && !$admin ? $uid : 0 ?>" data-page="<?= h($page) ?>">
<a class="skip" href="#main">Ke konten</a>
<header><div class="wrap top"><?= brand() ?>
<?php if ($admin):
    echo linkto("?p=admin", "Administrasi", "layout-dashboard", "text");
else:
     ?>
<a class="explore desktop" href="?p=catalog">Jelajahi</a>
<form class="search" role="search"><input type="hidden" name="p" value="catalog"><button aria-label="Cari"><?= ico(
    "search",
) ?></button><input aria-label="Cari barang" type="search" name="q" value="<?= h(
    in_array($page, ["catalog", "home"]) ? getv("q") : "",
) ?>" placeholder="Cari barang preloved…"></form>
<nav class="actions">
<?php if ($uid): ?>
<a class="desktop icon btn plain" href="?p=saved" aria-label="Tersimpan" title="Tersimpan"><?= ico(
    "bookmark",
) ?></a>
<a class="desktop icon btn plain" href="?p=chat" aria-label="Pesan" title="Pesan"><?= ico(
    "message-circle",
) ?></a>
<a class="bell icon btn plain" href="?p=notices" aria-label="Notifikasi"><?= ico(
    "bell",
) ?><span id="unread" class="count" <?= $count ? "" : "hidden" ?>><?= $count ?></span></a>
<?= linkto("?p=sell", "Jual Barang", "plus", "btn primary desktop") ?>
<a href="?p=profile" aria-label="Profil saya"><?= avatar($me) ?></a>
<?php else:echo linkto("?p=login", "Masuk", "", "btn plain") .
        linkto("?p=register", "Daftar", "", "btn primary");endif; ?>
</nav><?php
endif; ?></div></header>
<main class="wrap" id="main"><?= $content ?></main>
<footer><div class="wrap between"><?= brand() ?><span>Give things a second chance.</span><?php if (!$admin) {
    echo linkto("?p=catalog", "Jelajahi barang", "arrow-up-right", "text");
} ?></div></footer>
<?php if (!$admin): ?><nav class="bottom" aria-label="Menu utama"><?php foreach (
    [
        "home" => ["Beranda", "house"],
        "saved" => ["Tersimpan", "bookmark"],
        "sell" => ["Jual", "plus"],
        "chat" => ["Pesan", "message-circle"],
        "profile" => ["Profil", "user"],
    ]
    as $k => [$l, $ic]
) {
    echo linkto("?p=" . $k, $l, $ic, $k . " " . ($page === $k ? "current" : ""));
} ?></nav><?php endif; ?>
<dialog id="confirm"><h2>Konfirmasi</h2><p></p><div class="row"><button class="btn soft" data-close>Kembali</button><button class="btn primary" id="yes">Lanjutkan</button></div></dialog>
<div id="toast" role="status" aria-live="polite" hidden></div></body></html>
