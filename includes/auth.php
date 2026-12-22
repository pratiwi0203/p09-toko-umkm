<?php
declare(strict_types=1);

// =====================================================================
// includes/auth.php - Pertemuan 12: login, logout, proteksi halaman,
// dan pesan flash (pesan sekali tampil yang disimpan di session).
// =====================================================================

const COOKIE_USERNAME = "ingat_username";

// ---------------------------------------------------------------------
// Login
// ---------------------------------------------------------------------
function cariAdminByUsername(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, username, password_hash, nama
         FROM admin
         WHERE username = :username"
    );

    $stmt->execute(["username" => $username]);
    $admin = $stmt->fetch();

    return $admin === false ? null : $admin;
}

function cobaLogin(PDO $pdo, string $username, string $password): ?array
{
    $admin = cariAdminByUsername($pdo, $username);

    if ($admin === null || !password_verify($password, $admin["password_hash"])) {
        return null;
    }

    return $admin;
}

function simpanLogin(array $admin): void
{
    session_regenerate_id(true);

    $_SESSION["admin"] = [
        "id"       => (int) $admin["id"],
        "username" => $admin["username"],
        "nama"     => $admin["nama"],
    ];

    $_SESSION["terakhir_aktif"] = time();
}

function adminLogin(): ?array
{
    return $_SESSION["admin"] ?? null;
}

// ---------------------------------------------------------------------
// Fungsi logout
// ---------------------------------------------------------------------
function keluar(): void
{
    $_SESSION = [];                              //kosongkan isi sesi

    $p = session_get_cookie_params();           //hapus cookie PHPSESSID di browser

    setcookie(session_name(), "", [
        "expires" => time() - 3600,
        "path" => $p["path"],
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_destroy();                          //hapus berkas sesi di server
}

// ---------------------------------------------------------------------
// Cookie "ingat username" (hanya username, TIDAK PERNAH password)
// ---------------------------------------------------------------------

function ingatUsername(string $username): void
{
    setcookie(COOKIE_USERNAME, $username, [
        "expires" => time() + 60 * 60 * 24 * 30,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
}

function lupakanUsername(): void
{
    setcookie(COOKIE_USERNAME, "", [
        "expires" => time() - 3600,
        "path" => "/",
    ]);
}

// ---------------------------------------------------------------------
// Pesan flash: disimpan sebelum redirect, tampil SEKALI di halaman tujuan
// ---------------------------------------------------------------------

function setFlash(string $jenis, string $pesan): void
{
    $_SESSION["flash"] = ["jenis" => $jenis, "pesan" => $pesan];
}

function ambilFlash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);                  // dibaca sekali lalu dibuang
    return $flash;
}

function wajibLogin(): void
{
    // Cek batas waktu sesi admin
    if (adminLogin() !== null) {
        $terakhirAktif = $_SESSION["terakhir_aktif"] ?? time();

        if (time() - $terakhirAktif > 1800) {
            keluar();
            session_start();

            setFlash("peringatan", "Sesi berakhir. Silakan login kembali.");
            header("Location: login.php", true, 303);
            exit;
        }

        // Perbarui waktu aktivitas terakhir
        $_SESSION["terakhir_aktif"] = time();
    }

    // Cek apakah admin sudah login
    if (adminLogin() === null) {
        setFlash("peringatan", "Silakan login terlebih dahulu.");
        header("Location: login.php", true, 303);
        exit;
    }
}