<?php
declare(strict_types=1);

$password = (string) filter_input(INPUT_POST, "password");

$hash1 = "";
$hash2 = "";
$hashMd5 = "";
$hasil = [];

if ($password !== "") {
    $hash1 = password_hash($password, PASSWORD_DEFAULT);
    $hash2 = password_hash($password, PASSWORD_DEFAULT);
    $hashMd5 = md5($password);

    $hasil = [
        ["Hash ke-1", $hash1],
        ["Hash ke-2", $hash2],
        ["password_verify(password, hash ke-1)",
            password_verify($password, $hash1) ? "true (cocok)" : "false (tidak cocok)"],
        ["password_verify(password, hash ke-2)",
            password_verify($password, $hash2) ? "true (cocok)" : "false (tidak cocok)"],
        ['password_verify("salah123", hash ke-1)',
            password_verify("salah123", $hash1) ? "true (cocok)" : "false (tidak cocok)"],
        ["md5 (JANGAN dipakai)", $hashMd5 . " selalu sama, mudah ditebak"],
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Percobaan Password Hash</title>
    <link rel="stylesheet" href="hash.css">
</head>
<body>

<div class="wadah">
    <h2>password_hash() dan password_verify()</h2>

    <div class="form-box">
        <form method="post">
            <label for="password">Password percobaan</label>

            <input
                type="text"
                id="password"
                name="password"
                value="<?= htmlspecialchars($password, ENT_QUOTES, "UTF-8") ?>"
                placeholder="Masukkan password"
                required
            >

            <button type="submit">Buat hash</button>
        </form>
    </div>

    <?php if ($password !== ""): ?>
        <table>
            <thead>
                <tr>
                    <th>Percobaan</th>
                    <th>Hasil</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($hasil as [$percobaan, $nilai]): ?>
                    <tr>
                        <td><?= htmlspecialchars($percobaan) ?></td>
                        <td class="hasil">
                            <?= htmlspecialchars($nilai) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
