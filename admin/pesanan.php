<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

// Proses perubahan status pesanan
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $kode = filter_input(INPUT_POST, "kode");
    $status = filter_input(INPUT_POST, "status");

    $daftarStatus = ["Diproses", "Selesai"];

    if (
        is_string($kode) &&
        $kode !== "" &&
        is_string($status) &&
        in_array($status, $daftarStatus, true)
    ) {
        $stmt = $pdo->prepare(
            "UPDATE pesanan SET status = :status WHERE kode = :kode"
        );

        $stmt->execute([
            "status" => $status,
            "kode" => $kode,
        ]);
    }

    header("Location: pesanan.php", true, 303);
    exit;
}

// Dulu dibaca dari file JSON (P9-P10), kini dari tabel pesanan
$daftarPesanan = ambilSemuaPesanan($pdo);
$totalOmzet = array_sum(array_column($daftarPesanan, "total"));

$judulHalaman = "Admin: Pesanan";
$menuAktif = "pesanan";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>
<main class="wadah">
    <h2>Daftar Pesanan</h2>
    <p class="info"><?= count($daftarPesanan) ?> pesanan &middot; Total <?= formatRupiah((int) $totalOmzet) ?></p>

    <?php if (count($daftarPesanan) === 0): ?>
        <p class="kosong">Belum ada pesanan.</p>
    <?php else: ?>
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Waktu</th>
                    <th>Nama</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarPesanan as $pesanan): ?>
                    <tr>
                        <td><?= e($pesanan["kode"]) ?></td>
                        <td><?= e(substr($pesanan["waktu"], 0, 16)) ?></td>
                        <td><?= e($pesanan["nama"]) ?></td>
                        <td><?= e($pesanan["produk"]) ?></td>
                        <td><?= $pesanan["jumlah"] ?></td>
                        <td><?= formatRupiah((int) $pesanan["total"]) ?></td>
                        <td><?= e($pesanan["catatan"] ?? "") ?></td>
                        <td><?= e($pesanan["status"]) ?></td>
                        <td>
                            <form method="post" action="pesanan.php">
                                <input type="hidden" name="kode" value="<?= e($pesanan["kode"]) ?>">

                                <select name="status">
                                    <option value="Diproses">Diproses</option>
                                    <option value="Selesai">Selesai</option>
                                </select>

                                <button type="submit" class="tombol--kecil">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>