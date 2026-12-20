<?php
declare(strict_types=1);

// =====================================================================
// koneksi.php - satu-satunya tempat pengaturan database
// Saat deploy (P15) cukup file ini yang disesuaikan.
// =====================================================================

const DB_HOST = "localhost";
const DB_NAME = "toko_umkm";
const DB_USER = "praktikum";
const DB_PASS = "praktikum123";          // Laragon & XAMPP: password root kosong

function buatKoneksi(): PDO
{
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    $opsi = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // error = exception
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // hasil = array asosiatif
        PDO::ATTR_EMULATE_PREPARES   => false, // prepared statement asli
    ];

    return new PDO($dsn, DB_USER, DB_PASS, $opsi);
}

try {
    $pdo = buatKoneksi();
} catch (PDOException $e) {

// Detail error dicatat untuk developer, pengunjung cukup melihat pesan umum
    error_log("Koneksi database gagal: " . $e->getMessage());
    http_response_code(500);
    exit("Maaf, database belum dapat diakses. Pastikan MySQL di Laragon sudah berjalan.");
}