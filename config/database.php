<?php
// XAMPP lokal. Gunakan variabel lingkungan atau ubah nilai lokal ini.
if (is_file(__DIR__ . "/local.php")) {
    return require __DIR__ . "/local.php";
}
return [
    getenv("SL_DSN") ?: "mysql:host=127.0.0.1;port=3306;dbname=secondlife;charset=utf8mb4",
    getenv("SL_USER") ?: "root",
    getenv("SL_PASS") ?: "",
];
