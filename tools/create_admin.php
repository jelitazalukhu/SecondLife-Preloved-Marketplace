<?php
if (PHP_SAPI !== "cli") {
    exit();
}
[$dsn, $user, $pass] = require __DIR__ . "/../config/database.php";
$p = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$p->exec("SET time_zone='+00:00'");
echo "Nama admin: ";
$name = trim(fgets(STDIN));
echo "Email admin: ";
$email = strtolower(trim(fgets(STDIN)));
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Nama atau email tidak valid.\n");
}
$secret = bin2hex(random_bytes(14));
$p->prepare("INSERT INTO users(display_name,email,password_hash,role) VALUES(?,?,?,'admin')")->execute([
    $name,
    $email,
    password_hash($secret, PASSWORD_DEFAULT),
]);
echo "Simpan sandi ini di pengelola kata sandi. Jangan bagikan tangkapan layar.\n" . $secret . "\n";
