<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

$judulHalaman = "Kelola Kategori";
$menuAktif = "kategori";
$akar = "../";

$nama = "";
$kesalahan = "";

// Proses tambah kategori
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim((string) filter_input(INPUT_POST, "nama"));

    if ($nama === "") {
        $kesalahan = "Nama kategori wajib diisi.";
    } elseif (mb_strlen($nama) < 3) {
        $kesalahan = "Nama kategori minimal 3 karakter.";
    } elseif (kategoriSudahDipakai($pdo, $nama)) {
        $kesalahan = "Nama kategori sudah tersedia.";
    } else {
        tambahKategori($pdo, $nama);

        header("Location: kategori.php?status=berhasil", true, 303);
        exit;
    }
}

// Ambil daftar kategori
$daftarKategori = ambilSemuaKategori($pdo);

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">
    <h2>Kelola Kategori</h2>

    <?php if (($_GET["status"] ?? "") === "berhasil"): ?>
        <div class="alert alert--sukses">
            Kategori berhasil ditambahkan.
        </div>
    <?php endif; ?>

    <?php if (($_GET["status"] ?? "") === "dihapus"): ?>
        <div class="alert alert--sukses">
            Kategori berhasil dihapus.
        </div>
    <?php endif; ?>

    <?php if ($kesalahan !== ""): ?>
        <div class="alert alert--gagal">
            <?= e($kesalahan) ?>
        </div>
    <?php endif; ?>

    <section class="form">
        <h3>Tambah Kategori</h3>

        <form method="post" action="kategori.php">
            <div class="isian">
                <label for="nama">Nama Kategori</label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="<?= e($nama) ?>"
                    placeholder="Contoh: Makanan"
                    required
                >
            </div>

            <button type="submit">Tambah Kategori</button>
        </form>
    </section>

    <h3 style="margin-top: 24px;">Daftar Kategori</h3>

    <?php if (count($daftarKategori) > 0): ?>
        <table class="tabel">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Kategori</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarKategori as $nomor => $kategori): ?>
                    <tr>
                        <td><?= $nomor + 1 ?></td>
                        <td><?= e($kategori["nama"]) ?></td>
                        <td>
                            <a
                                href="kategori-hapus.php?id=<?= (int) $kategori['id'] ?>"
                                class="tombol tombol--kecil"
                            >
                                Hapus
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="kosong">Belum ada kategori.</p>
    <?php endif; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>