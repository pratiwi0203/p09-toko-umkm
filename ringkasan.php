<?php
declare(strict_types=1);

require __DIR__ . "/data.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";

$sql = "SELECT
            k.nama AS kategori,
            COUNT(p.id) AS jumlah_produk,
            SUM(p.harga * p.stok) AS total_nilai_stok
        FROM kategori AS k
        LEFT JOIN produk AS p ON p.id_kategori = k.id
        GROUP BY k.id, k.nama
        ORDER BY k.nama";

$stmt = $pdo->query($sql);
$ringkasan = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Kategori · <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="kepala">
    <h1><?= e($namaToko) ?></h1>
    <nav class="menu">
        <a href="index.php">Katalog</a>
        <a href="ringkasan.php">Ringkasan</a>
        <a href="pesan.php">Pesan</a>
        <a href="daftar-pesanan.php">Daftar Pesanan</a>
    </nav>
</header>

<main class="wadah">
    <section class="kartu ringkasan-kategori">
        <h2>Ringkasan Kategori Produk</h2>

        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Jumlah Produk</th>
                    <th>Total Nilai Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ringkasan as $row): ?>
                    <tr>
                        <td><?= e($row["kategori"]) ?></td>
                        <td><?= e((string) $row["jumlah_produk"]) ?></td>
                        <td><?= formatRupiah((int) ($row["total_nilai_stok"] ?? 0)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <a href="index.php">← Kembali ke katalog</a>
</main>

<footer class="kaki">
    <p>&copy; <?= date("Y") ?> Pemrograman Web · Informatika TSU</p>
</footer>

</body>
</html>