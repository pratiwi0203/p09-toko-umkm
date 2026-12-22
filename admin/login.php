<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// Sudah login? Tidak perlu melihat form lagi.
if (adminLogin() !== null) {
    header("Location: index.php", true, 303);
    exit;
}

// Pengaturan batas percobaan login
$_SESSION["login_gagal"] = $_SESSION["login_gagal"] ?? 0;
$_SESSION["login_diblokir_sampai"] = $_SESSION["login_diblokir_sampai"] ?? 0;

$sisaWaktuBlokir = max(
    0,
    $_SESSION["login_diblokir_sampai"] - time()
);

// Nilai awal username dari cookie.
$username = $_COOKIE[COOKIE_USERNAME] ?? "";
$ingat = $username !== "";
$pesanGagal = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $sisaWaktuBlokir > 0) {
    $pesanGagal = "Login diblokir. Coba lagi dalam " . $sisaWaktuBlokir . " detik.";
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim((string) filter_input(INPUT_POST, "username"));
    $password = (string) filter_input(INPUT_POST, "password");
    $ingat = filter_input(INPUT_POST, "ingat") === "1";

    if ($username === "" || $password === "") {
        $pesanGagal = "Username dan password wajib diisi.";
    } else {
        $admin = cobaLogin($pdo, $username, $password);

            if ($admin === null) {
                $_SESSION["login_gagal"]++;
                $pesanGagal = "Username atau password salah.";

                if ($_SESSION["login_gagal"] >= 3) {
                    $_SESSION["login_diblokir_sampai"] = time() + 60;
                    $pesanGagal = "Login gagal 3 kali. Silakan coba lagi dalam 60 detik.";
                }
            } else {
                $_SESSION["login_gagal"] = 0;
                $_SESSION["login_diblokir_sampai"] = 0;
                simpanLogin($admin);

            if ($ingat) {
                ingatUsername($admin["username"]);
            } else {
                lupakanUsername();
            }

            setFlash("sukses", "Selamat datang, {$admin['nama']}.");
            header("Location: index.php", true, 303);
            exit;
        }
    }
}

$sudahKeluar = filter_input(INPUT_GET, "keluar") === "1";

$judulHalaman = "Login Admin";
$menuAktif = "login";
$akar = "../";

require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sangat-sempit">
    <?php require __DIR__ . "/../includes/flash.php"; ?>
    
    <h2>Login Admin</h2>

    <?php require __DIR__ . "/../includes/flash.php"; ?>

    <?php if ($sudahKeluar): ?>
        <p class="alert alert--sukses">
            Anda sudah keluar. Sampai jumpa.
        </p>
    <?php endif; ?>

    <?php if ($pesanGagal !== ""): ?>
    <p class="alert alert--gagal">
        <?= e($pesanGagal) ?>
    </p>
    <?php endif; ?>

    <?php if ($sisaWaktuBlokir > 0): ?>
        <p class="alert alert--gagal">
            Login diblokir. Coba lagi dalam
            <?= $sisaWaktuBlokir ?> detik.
        </p>
    <?php endif; ?>

    <form action="login.php" method="post" class="form" novalidate>
        <div class="isian">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="30"
                autocomplete="username"
                value="<?= e($username) ?>"
            >
        </div>

        <div class="isian">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
            >
        </div>

        <label class="centang">
            <input
                type="checkbox"
                name="ingat"
                value="1"
                <?= $ingat ? "checked" : "" ?>
            >
            Ingat username saya di komputer ini
        </label>

        <button type="submit" class="tombol">Masuk</button>
    </form>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>
