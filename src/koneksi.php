<?php
$host = "mysql-21d1be3d-henkkytc-8bbc.f.aivencloud.com";
$port = 17810;
$user = "avnadmin";
$pass = "AVNS_2xlsldcrdVN4TROv3nR";
$db   = "defaultdb";

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, // lebih aman untuk query bind parameter
    ]);
} catch (PDOException $e) {
    die("<h3 style='color:red;'>❌ Koneksi ke database gagal:</h3><p>" . $e->getMessage() . "</p>");
}
?>
