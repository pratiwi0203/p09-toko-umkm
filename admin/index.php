<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

wajibLogin();

// Proses penambahan stok
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if (is_int($id) && $id > 0) {
        $stmt = $pdo->prepare(
            "UPDATE produk SET stok = stok + 10 WHERE id = :id"
        );
        $stmt->execute(["id" => $id]);
    }

    header("Location: index.php", true, 303);
    exit;
}

$daftarProduk = ambilProduk($pdo);

$judulHalaman = "Admin: Produk";
$menuAktif = "produk";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">
    <div class="baris-judul">
        <h2>Kelola Produk</h2>
        <a class="tombol" href="produk-tambah.php">+ Tambah Produk</a>
    </div>

   <?php require __DIR__ . "/../includes/flash.php"; ?>

    <table class="tabel">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($daftarProduk as $produk): ?>
                <tr>
                    <td><?= e($produk["kode"]) ?></td>
                    <td><?= e($produk["nama"]) ?></td>
                    <td><?= e($produk["kategori"]) ?></td>
                    <td><?= formatRupiah($produk["harga"]) ?></td>
                    <td><?= $produk["stok"] ?></td>
                    <td>
                        <a class="tombol tombol--kecil"
                        href="produk-edit.php?id=<?= $produk["id"] ?>">
                            Edit
                        </a>

                        <a class="tombol tombol--kecil tombol--bahaya"
                        href="produk-hapus.php?id=<?= $produk["id"] ?>">
                            Hapus
                        </a>

                        <form method="post" action="index.php" style="display: inline;">
                            <input type="hidden" name="id" value="<?= $produk["id"] ?>">
                            <button type="submit" class="tombol--kecil">+10 stok</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>