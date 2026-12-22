<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

wajibLogin();

$admin = adminLogin();
$pesanGagal = "";

// Ambil password lama dari database
$stmt = $pdo->prepare(
    "SELECT password_hash FROM admin WHERE id = :id"
);
$stmt->execute(["id" => $admin["id"]]);
$dataAdmin = $stmt->fetch();

// Proses form ganti password
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $passwordLama = (string) ($_POST["password_lama"] ?? "");
    $passwordBaru = (string) ($_POST["password_baru"] ?? "");
    $konfirmasi = (string) ($_POST["konfirmasi"] ?? "");

    if ($passwordLama === "" || $passwordBaru === "" || $konfirmasi === "") {
        $pesanGagal = "Semua kolom wajib diisi.";
    } elseif (!password_verify($passwordLama, $dataAdmin["password_hash"])) {
        $pesanGagal = "Password lama tidak sesuai.";
    } elseif (strlen($passwordBaru) < 8) {
        $pesanGagal = "Password baru minimal 8 karakter.";
    } elseif ($passwordBaru !== $konfirmasi) {
        $pesanGagal = "Konfirmasi password tidak sama.";
    } else {
        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "UPDATE admin
             SET password_hash = :hash
             WHERE id = :id"
        );

        $stmt->execute([
            "hash" => $hashBaru,
            "id" => $admin["id"],
        ]);

        setFlash("sukses", "Password berhasil diganti.");
        header("Location: index.php", true, 303);
        exit;
    }
}

$judulHalaman = "Ganti Password";
$menuAktif = "produk";
$akar = "../";

require __DIR__ . "/../includes/header.php";
?>
<main class="wadah sangat-sempit">
    <h2>Ganti Password Admin</h2>

    <?php if ($pesanGagal !== ""): ?>
        <p class="alert alert--gagal">
            <?= e($pesanGagal) ?>
        </p>
    <?php endif; ?>

    <form method="post" action="ganti-password.php" class="form-ganti-password">
        <label for="password_lama">Password Lama</label>
        <input
            type="password"
            id="password_lama"
            name="password_lama"
            required
        >

        <label for="password_baru">Password Baru</label>
        <input
            type="password"
            id="password_baru"
            name="password_baru"
            required
        >

        <label for="konfirmasi">Konfirmasi Password Baru</label>
        <input
            type="password"
            id="konfirmasi"
            name="konfirmasi"
            required
        >

        <div class="aksi-form">
            <button type="submit" class="tombol">Simpan Password</button>
            <a href="index.php" class="tombol-kembali">Kembali</a>
        </div>
    </form>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>