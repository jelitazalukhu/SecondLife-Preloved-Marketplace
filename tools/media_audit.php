<?php
if (PHP_SAPI !== "cli") {
    exit();
}
[$dsn, $user, $pass] = require __DIR__ . "/../config/database.php";
$p = new PDO($dsn, $user, $pass);
$refs = $p
    ->query(
        "SELECT file_path FROM item_photos UNION SELECT avatar_path FROM users WHERE avatar_path IS NOT NULL UNION SELECT cover_path FROM transactions WHERE cover_path IS NOT NULL",
    )
    ->fetchAll(PDO::FETCH_COLUMN);
$dir = __DIR__ . "/../storage/";
foreach ($refs as $f) {
    if (!is_file($dir . $f)) {
        echo "Hilang: $f\n";
    }
}
foreach (glob($dir . "photos/*.jpg") as $f) {
    if (filemtime($f) < time() - 86400 && !in_array("photos/" . basename($f), $refs, true)) {
        echo "Periksa berkas tanpa referensi: " . basename($f) . "\n";
    }
}
echo "Audit selesai. Tidak ada berkas yang dihapus.\n";
