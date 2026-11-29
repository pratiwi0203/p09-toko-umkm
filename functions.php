<?php
declare(strict_types=1);

// functions.php - logika bisnis (tanpa HTML)
function formatRupiah(int $angka): string
{
    return "Rp" . number_format($angka, 0, ',', '.');
}

// match(true): lengan PERTAMA yang bernilai true dipilih
function statusStok(int $stok): string
{
    return match (true) {
    $stok === 0 => "Habis",
    $stok <= 5 => "Menipis",
    default     => "Tersedia",
    };
}

// Nama kelas CSS untuk badge, diturunkan dari status
function kelasBadge(string $status): string
{
    return match ($status) {
        "Habis" => "badge badge--habis",
        "Menipis" => "badge badge--menipis",
        default => "badge badge--aman",
    };
}

function hitungNilaiStok(array $produk): int
{
    $total = 0;
    foreach ($produk as $item) {
        $total += $item["harga"] * $item["stok"];
    }
    return $total;
}

// Wajib dipakai setiap kali mencetak data ke HTML (cegah XSS)
function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

// Menambahkan label promo
function labelPromo(int $harga): string
{
    if ($harga >= 100000) {
        return "Gratis Ongkir";
    }

    return "";
}

// HO-4: validasi form pesanan
// Mengembalikan array kesalahan: ["nama_kolom" => "pesan"]. Kosong = valid.
function validasiPesanan(array $input, ?array $produk): array
{
    $kesalahan = [];

    // Nama: wajib, 3-50 karakter
    $panjangNama = mb_strlen($input["nama"]);
    if ($panjangNama === 0) {
        $kesalahan["nama"] = "Nama wajib diisi.";
    } elseif ($panjangNama < 3 || $panjangNama > 50) {
        $kesalahan["nama"] = "Nama harus 3-50 karakter.";
    }

    // WhatsApp: diawali 08 atau 628, total 10-15 digit
    $waValid = filter_var($input["whatsapp"], FILTER_VALIDATE_REGEXP, [ 
        "options" => ["regexp" => "/^(08|628)[0-9]{8,12}$/"],
    ]);
    if ($input["whatsapp"] === "") {
        $kesalahan["whatsapp"] = "Nomor WhatsApp wajib diisi.";
    } elseif ($waValid === false) {
        $kesalahan["whatsapp"] = "Gunakan format 08xxxxxxxxxx (angka saja).";
    }

    // Menambahkan alamat: 10-150 karakter
    $panjangAlamat = mb_strlen($input["alamat"]);
    if ($panjangAlamat === 0) {
        $kesalahan["alamat"] = "Alamat pengiriman wajib diisi.";
    } elseif ($panjangAlamat < 10 || $panjangAlamat > 150) {
        $kesalahan["alamat"] = "Alamat harus 10-150 karakter.";
    }

    // menambahkan validasi metode pengambilan
    $daftarMetodePengambilan = ["Ambil di toko", "Kirim kurir"];
    if (!in_array($input["metode_pengambilan"], $daftarMetodePengambilan, true)) {
        $kesalahan["metode_pengambilan"] = "Pilih metode pengambilan yang tersedia.";
    }

    // Validasi produk berdasarkan database
    if ($produk === null) {
        $kesalahan["kode_produk"] = "Pilih produk dari daftar.";
    } elseif ($produk["stok"] === 0) {
        $kesalahan["kode_produk"] = "Maaf, stok produk ini habis.";
    }

    // Jumlah: bilangan bulat 1-20 dan tidak melebihi stok
    $jumlah = filter_var($input["jumlah"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1, "max_range" => 20],
    ]);
    if ($jumlah === false) {
        $kesalahan["jumlah"] = "Jumlah harus angka 1-20.";
    } elseif ($produk !== null && $produk["stok"] > 0 && $jumlah > $produk["stok"]) {
        $kesalahan["jumlah"] = "Jumlah melebihi stok (tersisa {$produk['stok']}).";
    }

    // Catatan: opsional, maksimal 200 karakter
    if (mb_strlen($input["catatan"]) > 200) {
        $kesalahan["catatan"] = "Catatan maksimal 200 karakter.";
    }
    return $kesalahan;
}

// HO-5: penyimpanan sementara ke file JSON (diganti database di P10)
function bacaPesanan(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $isi = json_decode((string) file_get_contents($file), true);
    return is_array($isi) ? $isi : [];
}

function simpanPesanan(string $file, array $pesananBaru): void
{
    $semua = bacaPesanan($file);
    $semua[] = $pesananBaru;
    $json = json_encode($semua, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents($file, $json, LOCK_EX);
}

function buatKodePesanan(int $nomorUrut): string
{
    return sprintf("PSN-%04d", $nomorUrut);
}

// HO-5: mengambil kategori dari database
function ambilSemuaKategori(PDO $pdo): array
{
    $sql = "SELECT id, nama FROM kategori ORDER BY nama";
    return $pdo->query($sql)->fetchAll();
}

// mengambil produk dari database dengan pencarian,
// filter kategori, dan pengurutan
function ambilProduk(
    PDO $pdo,
    string $kataKunci = "",
    string $kategori = "Semua",
    string $urut = "nama"
): array {
    $sql = "SELECT p.kode, p.nama, p.harga, p.stok, k.nama AS kategori
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori";

    $kondisi = [];
    $parameter = [];

    if ($kataKunci !== "") {
        $kondisi[] = "(p.nama LIKE :cari OR p.deskripsi LIKE :cari2)";
        $parameter["cari"] = "%" . $kataKunci . "%";
        $parameter["cari2"] = "%" . $kataKunci . "%";
    }

    if ($kategori !== "Semua") {
        $kondisi[] = "k.nama = :kategori";
        $parameter["kategori"] = $kategori;
    }

    if (count($kondisi) > 0) {
        $sql .= " WHERE " . implode(" AND ", $kondisi);
    }

    // Daftar putih pengurutan katalog
    $daftarUrut = [
        "termurah" => "p.harga ASC",
        "termahal" => "p.harga DESC",
        "nama" => "p.nama ASC",
    ];

    // Jika pilihan tidak valid, gunakan urutan nama
    $urutanSql = $daftarUrut[$urut] ?? $daftarUrut["nama"];

    $sql .= " ORDER BY " . $urutanSql;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameter);
    return $stmt->fetchAll();
}

// HO-5: menghitung jumlah produk per kategori
function hitungProdukPerKategori(PDO $pdo): array
{
    $sql = "SELECT k.nama, COUNT(p.id) AS jumlah
            FROM kategori AS k
            LEFT JOIN produk AS p ON p.id_kategori = k.id
            GROUP BY k.id, k.nama
            ORDER BY k.nama";

    return $pdo->query($sql)->fetchAll();
}

// HO-6: mengambil satu produk berdasarkan kode
function ambilProdukByKode(PDO $pdo, string $kode): ?array
{
    $sql = "SELECT p.id, p.kode, p.nama, p.harga, p.stok, p.deskripsi,
               p.berat_gram, p.id_kategori, k.nama AS kategori
        FROM produk AS p
        JOIN kategori AS k ON k.id = p.id_kategori
        WHERE p.kode = :kode";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(["kode" => $kode]);
    $produk = $stmt->fetch();

    return $produk === false ? null : $produk;
}

function ambilProdukSerupa(PDO $pdo, int $kategoriId, string $kodeProduk): array
{
    $sql = "SELECT * FROM produk
            WHERE id_kategori = :kategori_id
            AND kode != :kode
            LIMIT 3";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kategori_id" => $kategoriId,
        "kode" => $kodeProduk,
    ]);

    return $stmt->fetchAll();
}