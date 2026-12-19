<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#062B59">
    <title>Login | WEB KASIR INDOMARET</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/login.css?v=20261211') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/indomaret-theme.css?v=20261211-redesign-1') ?>">
</head>
<body>

<div class="login-wrapper">

    <section class="login-brand">
        <div class="brand-logo">
            <span class="brand-red">INDO</span><span class="brand-blue">MARET</span>
        </div>

        <div class="brand-content">
            <span class="brand-label">POINT OF SALE SYSTEM</span>
            <h1>Selamat Datang<br>di Sistem Kasir</h1>
            <p>
                Sistem pengelolaan minimarket terintegrasi
                untuk transaksi, persediaan, dan laporan penjualan.
            </p>
        </div>

        <div class="brand-footer">
            WEB KASIR INDOMARET · APLIKASI SIMULASI AKADEMIK
        </div>
    </section>

    <section class="login-panel">
        <div class="login-box">

            <div class="mobile-logo">
                <span class="brand-red">INDO</span><span class="brand-blue">MARET</span>
            </div>

            <div class="login-heading">
                <span class="login-tag">SECURE LOGIN</span>
                <h2>Masuk ke Akun</h2>
                <p>Gunakan akun yang telah didaftarkan.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="login-alert" role="alert">
                    <?= esc($error) ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('login') ?>" method="post">
                <?= csrf_field() ?>

                <div class="input-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Masukkan username"
                        value="<?= esc($oldUsername) ?>"
                        maxlength="50"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            maxlength="100"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            class="toggle-password"
                            aria-label="Tampilkan password"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-button">
                    Masuk ke Dashboard
                    <span>→</span>
                </button>
            </form>

            <div class="login-info">
                <span class="status-dot"></span>
                Sistem siap digunakan
            </div>

        </div>
    </section>

</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const password = document.getElementById('password');
    const visible = password.type === 'password';

    password.type = visible ? 'text' : 'password';
    this.textContent = visible ? 'Sembunyikan' : 'Lihat';
    this.setAttribute(
        'aria-label',
        visible ? 'Sembunyikan password' : 'Tampilkan password'
    );
});
</script>

</body>
</html>
