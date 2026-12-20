<?php
declare(strict_types=1);

require __DIR__ . "/includes/init.php";

// ---------- 1. Ambil kode dari URL: produk.php?kode=P03 ----------
$kode = (string) filter_input(INPUT_GET, "kode");

// ---------- 2. Baca SATU produk dari database ----------
$produk = ambilProdukByKode($pdo, $kode);
$produkSerupa = [];

// ---------- 3. Tidak ditemukan: kirim status 404 ----------
if ($produk === null) {
    http_response_code(404);
} else {
    $produkSerupa = ambilProdukSerupa($pdo, (int) $produk["id_kategori"], $produk["kode"]);
}

// ---------- 4. Tampilan: header bersama ----------
$judulHalaman = $produk ? $produk["nama"] : "Produk tidak ditemukan";
$menuAktif = "katalog";

require __DIR__ . "/includes/header.php";
?>

<main class="wadah sempit">
    <?php if ($produk === null): ?>
        <h2>Produk tidak ditemukan</h2>
        <p class="kosong">Kode produk "<?= e($kode) ?>" tidak ada di katalog.</p>
        <a class="tombol" href="index.php">Kembali ke katalog</a>
    <?php else: ?>

        <?php $status = statusStok($produk["stok"]); ?>

        <article class="kartu detail">
            <span class="<?= kelasBadge($status) ?>"><?= $status ?></span>
            <h2><?= e($produk["nama"]) ?></h2>
            <p class="kategori"><?= e($produk["kategori"]) ?> · <?= e($produk["kode"]) ?></p>
            <p class="harga"><?= formatRupiah($produk["harga"]) ?></p>
            <p><?= nl2br(e($produk["deskripsi"] ?? "")) ?></p>
            <?php if (isset($produk["berat_gram"]) && $produk["berat_gram"] !== null): ?>
                <p>Berat: <?= e((string) $produk["berat_gram"]) ?> gram</p>
            <?php endif; ?>
            <p class="info">Stok tersedia: <?= $produk["stok"] ?></p>

            <?php if ($produk["stok"] > 0): ?>
                <a class="tombol" href="pesan.php?produk=<?= urlencode($produk["kode"]) ?>">Pesan Sekarang</a>
            <?php endif; ?>

            <a href="index.php">← Kembali ke katalog</a>
        </article>
        
        <?php if (!empty($produkSerupa)): ?>
            <section class="produk-serupa">
                <h2>Produk lain di kategori ini</h2>

                <div class="grid-produk">
                    <?php foreach ($produkSerupa as $item): ?>
                        <div class="card-produk">
                            <h3><?= e($item["nama"]) ?></h3>
                            <p><?= formatRupiah($item["harga"]) ?></p>
                            <a href="produk.php?kode=<?= e($item["kode"]) ?>">
                                Lihat Produk
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        
    <?php endif; ?>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>