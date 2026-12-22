<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

wajibLogin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!is_int($id) || $id <= 0) {
    http_response_code(400);
    exit("ID kategori tidak valid.");
}

// Cek apakah kategori tersedia
$stmt = $pdo->prepare(
    "SELECT id, nama FROM kategori WHERE id = :id"
);
$stmt->execute(["id" => $id]);
$kategori = $stmt->fetch();

if (!$kategori) {
    http_response_code(404);
    exit("Kategori tidak ditemukan.");
}

// Cek apakah kategori masih digunakan produk
$jumlahProduk = hitungProdukKategori($pdo, $id);
// Proses penghapusan kategori
if ($_SERVER["REQUEST_METHOD"] === "POST" && $jumlahProduk === 0) {
    if (hapusKategori($pdo, $id)) {
        header("Location: kategori.php?status=dihapus", true, 303);
        exit;
    }

    exit("Kategori gagal dihapus.");
}

$judulHalaman = "Hapus Kategori";
$menuAktif = "kategori";
$akar = "../";

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">
    <h2>Hapus Kategori</h2>

    <?php if ($jumlahProduk > 0): ?>
        <div class="alert alert--gagal">
            Kategori <?= e($kategori["nama"]) ?>
            tidak dapat dihapus karena masih digunakan oleh
            <?= $jumlahProduk ?> produk.
        </div>

        <a href="kategori.php" class="tombol-kembali">Kembali</a>

    <?php else: ?>
        <p>
            Apakah kamu yakin ingin menghapus kategori
            <strong><?= e($kategori["nama"]) ?></strong>?
        </p>

        <form method="post" action="kategori-hapus.php?id=<?= $id ?>">
            <button type="submit" name="hapus" value="1">
                Ya, Hapus
            </button>

            <a href="kategori.php">Batal</a>
        </form>
    <?php endif; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>