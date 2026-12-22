<?php
declare(strict_types=1);

// ---------- Helper Tampilan (P7-P10) ----------
function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, "UTF-8");
}

function formatRupiah(int $angka): string
{
    return "Rp" . number_format($angka, 0, ",", ".");
}

function statusStok(int $stok): string
{
    return match (true) {
        $stok <= 0 => "Habis",
        $stok <= 5 => "Menipis",
        default    => "Tersedia",
    };
}

function kelasBadge(string $status): string
{
    return match ($status) {
        "Habis"   => "badge badge--habis",
        "Menipis" => "badge badge--menipis",
        default   => "badge badge--aman",
    };
}

// ---------- Baca Data dari Database (P10) ----------
function ambilSemuaKategori(PDO $pdo): array
{
    return $pdo->query("SELECT id, nama FROM kategori ORDER BY nama ASC")->fetchAll();
}

function hitungProdukKategori(PDO $pdo, int $idKategori): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM produk WHERE id_kategori = :id"
    );

    $stmt->execute(["id" => $idKategori]);

    return (int) $stmt->fetchColumn();
}

function hapusKategori(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        "DELETE FROM kategori WHERE id = :id"
    );

    $stmt->execute(["id" => $id]);

    return $stmt->rowCount() === 1;
}

// ---------- HO-5: Tambah Kategori ----------
function kategoriSudahDipakai(PDO $pdo, string $nama): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM kategori WHERE nama = :nama"
    );
    $stmt->execute(["nama" => $nama]);

    return (int) $stmt->fetchColumn() > 0;
}

function tambahKategori(PDO $pdo, string $nama): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO kategori (nama) VALUES (:nama)"
    );
    $stmt->execute(["nama" => $nama]);
}

function ambilProduk(PDO $pdo, string $katakunci = "", string $kategori = "Semua"): array
{
    $sql = "SELECT p.id, p.kode, p.nama, p.harga, p.stok, k.nama AS kategori
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori
            WHERE 1=1";
    $params = [];

    if ($katakunci !== "") {
        $sql .= " AND (p.nama LIKE :q OR p.kode LIKE :q2)";
        $params["q"] = "%$katakunci%";
        $params["q2"] = "%$katakunci%";
    }

    if ($kategori !== "Semua") {
        $sql .= " AND k.nama = :kategori";
        $params["kategori"] = $kategori;
    }

    $sql .= " ORDER BY p.nama ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function ambilProdukByKode(PDO $pdo, string $kode): ?array
{
    $stmt = $pdo->prepare(
        "SELECT p.id, p.kode, p.nama, p.id_kategori, p.harga, p.stok, p.deskripsi, k.nama AS kategori
         FROM produk AS p
         JOIN kategori AS k ON k.id = p.id_kategori
         WHERE p.kode = :kode"
    );
    $stmt->execute(["kode" => $kode]);
    $produk = $stmt->fetch();
    return $produk === false ? null : $produk;
}

function ambilProdukSerupa(PDO $pdo, int $idKategori, string $kodeKecuali): array
{
    $stmt = $pdo->prepare(
        "SELECT kode, nama, harga FROM produk
         WHERE id_kategori = :id_kategori AND kode <> :kode
         LIMIT 3"
    );
    $stmt->execute(["id_kategori" => $idKategori, "kode" => $kodeKecuali]);
    return $stmt->fetchAll();
}

// ---------- Validasi Form Pesanan (P9-P10) ----------
function validasiPesanan(array $input, ?array $produk): array
{
    $kesalahan = [];

    if (mb_strlen($input["nama"]) < 3) {
        $kesalahan["nama"] = "Nama minimal 3 karakter.";
    }
    if (!preg_match("/^08[0-9]{8,12}$/", $input["whatsapp"])) {
        $kesalahan["whatsapp"] = "Nomor WhatsApp tidak valid (contoh: 08123456789).";
    }
    if (isset($input["alamat"]) && mb_strlen($input["alamat"]) < 5) {
        $kesalahan["alamat"] = "Alamat pengiriman minimal 5 karakter.";
    }
    if (isset($input["metode_pengambilan"]) && !in_array($input["metode_pengambilan"], ["Ambil di toko", "Kirim kurir"], true)) {
        $kesalahan["metode_pengambilan"] = "Pilih metode pengambilan.";
    }

    if ($produk === null) {
        $kesalahan["kode_produk"] = "Pilih produk yang tersedia.";
    } else {
        $jumlah = filter_var($input["jumlah"], FILTER_VALIDATE_INT, [
            "options" => ["min_range" => 1, "max_range" => 20]
        ]);
        if ($jumlah === false) {
            $kesalahan["jumlah"] = "Jumlah harus 1–20.";
        } elseif ($jumlah > $produk["stok"]) {
            $kesalahan["jumlah"] = "Jumlah melebihi stok (tersisa {$produk['stok']}).";
        }
    }

    return $kesalahan;
}

// ---------- Baru P11 (HO-2): Transaksi Simpan Pesanan ----------
function buatKodePesanan(): string
{
    // Contoh hasil: PSN-3FA9C1 (6 karakter heksadesimal acak)
    return "PSN-" . strtoupper(bin2hex(random_bytes(3)));
}

// Menyimpan pesanan DAN mengurangi stok sebagai satu paket (transaksi).
// Mengembalikan kode pesanan; melempar RuntimeException jika stok tidak cukup.
function simpanPesanan(PDO $pdo, array $produk, array $input): string
{
    $kode = buatKodePesanan();
    $jumlah = (int) $input["jumlah"];

    $pdo->beginTransaction();
    try {
        // 1. CREATE: catat pesanan
        $stmt = $pdo->prepare(
            "INSERT INTO pesanan (kode, waktu, nama, whatsapp, id_produk, jumlah, harga_satuan, catatan)
             VALUES (:kode, :waktu, :nama, :whatsapp, :id_produk, :jumlah, :harga_satuan, :catatan)"
        );
        $stmt->execute([
            "kode"         => $kode,
            "waktu"        => date("Y-m-d H:i:s"), // jam WIB dari PHP (config.php)
            "nama"         => $input["nama"],
            "whatsapp"     => $input["whatsapp"],
            "id_produk"    => $produk["id"],
            "jumlah"       => $jumlah,
            "harga_satuan" => $produk["harga"],
            "catatan"      => $input["catatan"] === "" ? null : $input["catatan"],
        ]);

        // 2. UPDATE: kurangi stok, hanya jika stok masih cukup
        $stmt = $pdo->prepare(
            "UPDATE produk SET stok = stok - :jumlah
             WHERE id = :id AND stok >= :jumlah_cek"
        );
        $stmt->execute([
            "jumlah"     => $jumlah,
            "id"         => $produk["id"],
            "jumlah_cek" => $jumlah,
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException("Stok tidak mencukupi.");
        }

        $pdo->commit(); // keduanya berhasil: simpan permanen
        return $kode;
    } catch (Throwable $e) {
        $pdo->rollBack(); // salah satu gagal: batalkan semuanya
        throw $e;
    }
}

// Baru P11: dipakai halaman edit (parameter URL ?id=3)
function ambilProdukById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, kode, nama, id_kategori, harga, stok, deskripsi
         FROM produk
         WHERE id = :id"
    );
    $stmt->execute(["id" => $id]);
    $produk = $stmt->fetch();
    return $produk === false ? null : $produk;
}

// Baru P11: daftar pesanan dari tabel (menggantikan file JSON)
function ambilSemuaPesanan(PDO $pdo): array
{
    $sql = "SELECT ps.kode, ps.waktu, ps.nama, ps.whatsapp, ps.jumlah,
                   ps.harga_satuan, ps.jumlah * ps.harga_satuan AS total,
                   ps.catatan, ps.status, pr.nama AS produk
            FROM pesanan AS ps
            JOIN produk AS pr ON pr.id = ps.id_produk
            ORDER BY ps.waktu DESC, ps.id DESC";
    return $pdo->query($sql)->fetchAll();
}

// Baru P11: menangkap isian form produk (dipakai halaman tambah DAN edit)
function ambilInputProduk(): array
{
    return [
        "kode"        => strtoupper(trim((string) filter_input(INPUT_POST, "kode"))),
        "nama"        => trim((string) filter_input(INPUT_POST, "nama")),
        "id_kategori" => (string) filter_input(INPUT_POST, "id_kategori"),
        "harga"       => trim((string) filter_input(INPUT_POST, "harga")),
        "stok"        => trim((string) filter_input(INPUT_POST, "stok")),
        "deskripsi"   => trim((string) filter_input(INPUT_POST, "deskripsi")),
    ];
}

// Baru P11: validasi form tambah/edit produk
function validasiProduk(array $input, array $idKategoriValid): array
{
    $kesalahan = [];

    if (!preg_match("/^[A-Z][A-Z0-9]{1,9}$/", $input["kode"])) {
        $kesalahan["kode"] = "Kode 2-10 karakter: huruf besar di depan, lalu huruf besar/angka (contoh P07).";
    }

    $panjangNama = mb_strlen($input["nama"]);
    if ($panjangNama < 3 || $panjangNama > 100) {
        $kesalahan["nama"] = "Nama produk harus 3-100 karakter.";
    }

    $idKategori = filter_var($input["id_kategori"], FILTER_VALIDATE_INT);
    if ($idKategori === false || !in_array($idKategori, $idKategoriValid, true)) {
        $kesalahan["id_kategori"] = "Pilih kategori dari daftar.";
    }

    $harga = filter_var($input["harga"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 500, "max_range" => 100000000],
    ]);
    if ($harga === false) {
        $kesalahan["harga"] = "Harga harus angka bulat, minimal 500.";
    }

    $stok = filter_var($input["stok"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 0, "max_range" => 10000],
    ]);
    if ($stok === false) {
        $kesalahan["stok"] = "Stok harus angka bulat 0-10000.";
    }

    if (mb_strlen($input["deskripsi"]) > 1000) {
        $kesalahan["deskripsi"] = "Deskripsi maksimal 1000 karakter.";
    }

    return $kesalahan;
}

function kodeProdukSudahDipakai(PDO $pdo, string $kode, int $kecualiId = 0): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE kode = :kode AND id <> :id");
    $stmt->execute(["kode" => $kode, "id" => $kecualiId]);
    return (int) $stmt->fetchColumn() > 0;
}

function tambahProduk(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO produk (kode, nama, id_kategori, harga, stok, deskripsi)
            VALUES (:kode, :nama, :id_kategori, :harga, :stok, :deskripsi)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kode"        => $data["kode"],
        "nama"        => $data["nama"],
        "id_kategori" => (int) $data["id_kategori"],
        "harga"       => (int) $data["harga"],
        "stok"        => (int) $data["stok"],
        "deskripsi"   => $data["deskripsi"] === "" ? null : $data["deskripsi"],
    ]);
    return (int) $pdo->lastInsertId();
}

// ---------- Baru P11 (HO-5): Fungsi UPDATE Produk ----------
function ubahProduk(PDO $pdo, int $id, array $data): void
{
    $sql = "UPDATE produk
            SET kode        = :kode,
                nama        = :nama,
                id_kategori = :id_kategori,
                harga       = :harga,
                stok        = :stok,
                deskripsi   = :deskripsi
            WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kode"        => $data["kode"],
        "nama"        => $data["nama"],
        "id_kategori" => (int) $data["id_kategori"],
        "harga"       => (int) $data["harga"],
        "stok"        => (int) $data["stok"],
        "deskripsi"   => $data["deskripsi"] === "" ? null : $data["deskripsi"],
        "id"          => $id,
    ]);
}

function pesanStatusProduk(string $status, string $kode): string
{
    return match ($status) {
        "ditambah" => "Produk {$kode} berhasil ditambahkan.",
        "diubah"   => "Produk {$kode} berhasil diperbarui.",
        default    => "",
    };
}

// ---------------------------------------------------------------------
// DELETE (baru di Pertemuan 12)
// ---------------------------------------------------------------------

// Berapa pesanan yang merujuk produk ini? (FOREIGN KEY ON DELETE RESTRICT)
function hitungPesananProduk(PDO $pdo, int $idProduk): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_produk = :id");
    $stmt->execute(["id" => $idProduk]);
    return (int) $stmt->fetchColumn();
}

// Mengembalikan true jika tepat satu baris terhapus.
function hapusProduk(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id = :id"); // WHERE wajib!
    $stmt->execute(["id" => $id]);
    return $stmt->rowCount() === 1;
}