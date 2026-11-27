<?php
declare(strict_types=1);

// data.php - sumber data toko
// P9 : produk masih array, pesanan disimpan ke file JSON
// P10: keduanya dipindah ke database MySQL

// Zona waktu WIB agar jam pesanan sesuai
date_default_timezone_set("Asia/Jakarta");

$namaToko = "UMKM Sekar Jagad Solo";

// Lokasi file penyimpanan pesanan sementara
const FILE_PESANAN = __DIR__ . "/data/pesanan.json";