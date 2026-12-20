<?php
declare(strict_types=1);

require __DIR__ . "/includes/init.php";

// Daftar produk untuk dropdown (P10)
$daftarProduk = ambilProduk($pdo);

// ---------- 1. Nilai awal form ----------
// Produk bisa sudah terpilih dari tombol "Pesan" di katalog (pesan.php?produk=P03)
$input = [
    "nama" => "",
    "whatsapp" => "",
    "alamat" => "",
    "metode_pengambilan" => "",
    "kode_produk" => (string) filter_input(INPUT_GET, "produk"),
    "jumlah" => "1",
    "catatan" => "",
];
$kesalahan = [];

// ---------- 2. Proses hanya jika form dikirim dengan POST ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 2a. Tangkap dan rapikan (trim) semua isian
    $input = [
        "nama" => trim((string) filter_input(INPUT_POST, "nama")),
        "whatsapp" => trim((string) filter_input(INPUT_POST, "whatsapp")),
        "alamat" => trim((string) filter_input(INPUT_POST, "alamat")),
        "metode_pengambilan" => trim((string) filter_input(INPUT_POST, "metode_pengambilan")),
        "kode_produk" => (string) filter_input(INPUT_POST, "kode_produk"),
        "jumlah" => trim((string) filter_input(INPUT_POST, "jumlah")),
        "catatan" => trim((string) filter_input(INPUT_POST, "catatan")),
    ];

    // 2b. Validasi: cari produk yang dipilih di database, lalu periksa
    $produk = ambilProdukByKode($pdo, $input["kode_produk"]);
    $kesalahan = validasiPesanan($input, $produk);

    // 2c. Lolos validasi: INSERT ke database + kurangi stok, lalu PRG
    if (count($kesalahan) === 0) {
        try {
            $kode = simpanPesanan($pdo, $produk, $input);
            header("Location: pesan.php?status=berhasil&kode=" . urlencode($kode), true, 303);
            exit;
        } catch (RuntimeException $e) {
            // Stok habis duluan karena pembeli lain (antara validasi dan simpan)
            $kesalahan["jumlah"] = "Maaf, stok baru saja berubah. Silakan periksa lagi.";
        }
    }
}

// ---------- 3. Setelah redirect: baca status dari URL (GET) ----------
$status = filter_input(INPUT_GET, "status");
$kodeBaru = filter_input(INPUT_GET, "kode", FILTER_VALIDATE_REGEXP, [
    "options" => ["regexp" => "/^PSN-[0-9A-F]{4,6}$/"],
]);
$berhasil = ($status === "berhasil" && is_string($kodeBaru));

// ---------- 4. Tampilan ----------
$judulHalaman = "Pesan";
$menuAktif = "pesan";
require __DIR__ . "/includes/header.php";

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan · <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<main class="wadah sempit">
    <h2>Form Pemesanan</h2>

    <?php if ($berhasil): ?>
        <p class="alert alert--sukses">
            Terima kasih! Pesanan <strong><?= e($kodeBaru) ?></strong> sudah kami terima.
            Admin akan menghubungi Anda lewat WhatsApp.
        </p>
    <?php endif; ?>

    <?php if (count($kesalahan) > 0): ?>
        <p class="alert alert--gagal">Periksa kembali isian yang ditandai merah.</p>
    <?php endif; ?>

    <form action="pesan.php" method="post" class="form">
        <div class="isian">
            <label for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama" value="<?= e($input["nama"]) ?>">
            <?php if (isset($kesalahan["nama"])): ?>
                <small class="galat"><?= e($kesalahan["nama"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="whatsapp">Nomor WhatsApp</label>
            <input type="tel" id="whatsapp" name="whatsapp" placeholder="08xxxxxxxxxx"
                    value="<?= e($input["whatsapp"]) ?>">
            <?php if (isset($kesalahan["whatsapp"])): ?>
                <small class="galat"><?= e($kesalahan["whatsapp"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="alamat">Alamat pengiriman</label>
            <textarea id="alamat" name="alamat" rows="3"><?= e($input["alamat"]) ?></textarea>

            <?php if (isset($kesalahan["alamat"])): ?>
                <small class="galat"><?= e($kesalahan["alamat"]) ?></small>
            <?php endif; ?>
        </div>

    <div class="isian pilihan-metode">
        <label>Metode pengambilan</label>

        <div>
            <label>
                <input type="radio"
                    name="metode_pengambilan"
                    value="Ambil di toko"
                    <?= $input["metode_pengambilan"] === "Ambil di toko" ? "checked" : "" ?>>
                Ambil di toko
            </label>
         </div>

        <div>
            <label>
                <input type="radio"
                    name="metode_pengambilan"
                    value="Kirim kurir"
                    <?= $input["metode_pengambilan"] === "Kirim kurir" ? "checked" : "" ?>>
                Kirim kurir
            </label>
        </div>

        <?php if (isset($kesalahan["metode_pengambilan"])): ?>
            <small class="galat">
                <?= e($kesalahan["metode_pengambilan"]) ?>
            </small>
        <?php endif; ?>
    </div>

        <div class="isian">
            <label for="kode_produk">Produk</label>
            <select id="kode_produk" name="kode_produk">
                <option value="">-- pilih produk --</option>
                <?php foreach ($daftarProduk as $produk): ?>
                    <option value="<?= e($produk["kode"]) ?>"
                        <?= $produk["kode"] === $input["kode_produk"] ? "selected" : "" ?>
                        <?= $produk["stok"] === 0 ? "disabled" : "" ?>>
                        <?= e($produk["nama"]) ?> · <?= formatRupiah($produk["harga"]) ?>
                        <?= $produk["stok"] === 0 ? "(habis)" : "" ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($kesalahan["kode_produk"])): ?>
                <small class="galat"><?= e($kesalahan["kode_produk"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="jumlah">Jumlah</label>
            <input type="number" id="jumlah" name="jumlah" min="1" max="20"
                value="<?= e($input["jumlah"]) ?>">
            <?php if (isset($kesalahan["jumlah"])): ?>
                <small class="galat"><?= e($kesalahan["jumlah"]) ?></small>
            <?php endif; ?>
        </div>

        <div class="isian">
            <label for="catatan">Catatan (opsional)</label>
            <textarea id="catatan" name="catatan" rows="3"><?= e($input["catatan"]) ?></textarea>
            <?php if (isset($kesalahan["catatan"])): ?>
                <small class="galat"><?= e($kesalahan["catatan"]) ?></small>
            <?php endif; ?>
        </div>

        <button type="submit" class="tombol">Kirim Pesanan</button>
    </form>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>