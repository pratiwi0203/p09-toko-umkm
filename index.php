<?php
declare(strict_types=1);

require __DIR__ . "/data.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";

// ---------- 1. Tangkap parameter GET (sama seperti P9) ----------
$kataKunci = trim((string) filter_input(INPUT_GET, "q"));
$kategoriDipilih = (string) filter_input(INPUT_GET, "kategori");

// ---------- 2. Daftar kategori kini dibaca dari database ----------
$daftarKategori = hitungProdukPerKategori($pdo);

if (!in_array($kategoriDipilih, $daftarKategori, true)) {
    $kategoriDipilih = "Semua";
}

// ---------- 3. Pencarian dan filter dikerjakan oleh SQL ----------
$produkTampil = ambilProduk($pdo, $kataKunci, $kategoriDipilih);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog · <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="kepala">
    <h1><?= e($namaToko) ?></h1>
    <nav class="menu">
        <a href="index.php" class="aktif">Katalog</a>
        <a href="pesan.php">Pesan</a>
        <a href="daftar-pesanan.php">Daftar Pesanan</a>
    </nav>
</header>

<main class="wadah">
    <!-- Form pencarian: method GET agar hasilnya bisa di-bookmark dan dibagikan -->
    <form action="index.php" method="get" class="cari">
        <input type="search" name="q" placeholder="Cari produk..." value="<?= e($kataKunci) ?>">
        <select name="kategori">
            <option value="Semua">Semua</option>
            
            <?php foreach ($daftarKategori as $kategori): ?>
                <option value="<?= e($kategori['nama']) ?>"
                    <?= $kategoriDipilih === $kategori['nama'] ? 'selected' : '' ?>>
                    <?= e($kategori['nama']) ?> (<?= e((string) $kategori['jumlah']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <select name="urut">
            <option value="">Urutkan harga</option>
            <option value="termurah">Harga termurah</option>
            <option value="termahal">Harga termahal</option>
        </select>
        <button type="submit">Cari</button>
    </form>
    
    <?php if ($kataKunci !== ""): ?>
        <p class="info">Hasil pencarian "<?= e($kataKunci) ?>": <?= count($produkTampil) ?> produk.</p>
    <?php endif; ?>
    
    <section class="grid">
        <?php if (count($produkTampil) === 0): ?>
            <p class="kosong">Produk tidak ditemukan.</p>
    <?php endif; ?>
    
        <?php foreach ($produkTampil as $produk): ?>
            <?php $status = statusStok($produk["stok"]); ?>
            <article class="kartu">
                <span class="<?= kelasBadge($status) ?>"><?= $status ?></span>
                <h2><?= e($produk["nama"]) ?></h2>
                <p class="kategori"><?= e($produk["kategori"]) ?> · <?= e($produk["kode"]) ?></p>
                <p class="harga"><?= formatRupiah($produk["harga"]) ?></p>
                <?php if ($produk["stok"] > 0): ?>
                    <a class="tombol" href="pesan.php?produk=<?= urlencode($produk["kode"]) ?>">Pesan</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
</main>

<footer class="kaki">
    <p>&copy; <?= date("Y") ?> Pemrograman Web · Informatika TSU</p>
</footer>
</body>
</html>