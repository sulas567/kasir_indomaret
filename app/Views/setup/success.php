<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Berhasil</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/setup.css?v=20261211') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/indomaret-theme.css?v=20261211-redesign-1') ?>">
</head>
<body>
    <main class="container">
        <div class="notice-page">
            <div class="step-tag">SETUP COMPLETE</div>
            <h1>Persiapan Sistem Berhasil!</h1>
            <p>Perusahaan, cabang pertama, dan akun administrator berhasil disimpan.</p>

            <?php if (!empty($username)): ?>
                <p style="margin-top:15px">
                    Username administrator:
                    <strong><?= esc($username) ?></strong>
                </p>
            <?php endif; ?>

            <p style="margin-top:20px">
                Langkah selanjutnya adalah membuat halaman login.
            </p>
        </div>
    </main>
</body>
</html>
