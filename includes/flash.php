<?php
// =====================================================================
// includes/flash.php - menampilkan pesan flash (jika ada) satu kali.
// Dipasang di dalam <main> pada halaman yang perlu menampilkannya.
// =====================================================================

$flash = ambilFlash();
$jenisFlash = ["sukses", "gagal", "peringatan"];
?>
<?php if ($flash !== null && in_array($flash["jenis"], $jenisFlash, true)): ?>
    <p class="alert alert--<?= $flash["jenis"] ?>">
        <?= e($flash["pesan"]) ?>
    </p>
<?php endif; ?>
