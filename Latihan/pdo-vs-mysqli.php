<?php
declare(strict_types=1);

// =====================================================================
// pdo-vs-mysqli.php - membandingkan dua cara membaca data yang sama
// Mencari produk dengan nama mengandung "kopi"
// =====================================================================
$cari = "%kopi%";

echo "<pre>";

// ---------- Cara 1: PDO (dipakai di toko-umkm) ----------
$pdo = new PDO("mysql:host=localhost;dbname=toko_umkm;charset=utf8mb4", "praktikum", "praktikum123", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$stmt = $pdo->prepare("SELECT kode, nama FROM produk WHERE nama LIKE :cari");
$stmt->execute(["cari" => $cari]);
echo "PDO : ";
print_r($stmt->fetchAll());

// ---------- Cara 2: MySQLi (gaya berorientasi objek) ----------
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli("localhost", "praktikum", "praktikum123", "toko_umkm");
$db->set_charset("utf8mb4");
$stmt2 = $db->prepare("SELECT kode, nama FROM produk WHERE nama LIKE ?");
$stmt2->bind_param("s", $cari); // "s" = string
$stmt2->execute();
echo "MySQLi : ";
print_r($stmt2->get_result()->fetch_all(MYSQLI_ASSOC));

echo "</pre>";