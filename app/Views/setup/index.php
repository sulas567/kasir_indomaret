<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Awal | Web Kasir Indomaret</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/setup.css?v=20261211') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/indomaret-theme.css?v=20261211-redesign-1') ?>">
</head>
<body>

<header class="topbar">
    <div class="brand">
        <span class="brand-red">INDO</span><span class="brand-blue">MARET</span>
    </div>
    <span class="topbar-label">WEB KASIR · SISTEM MINIMARKET</span>
</header>

<main class="container">

    <section class="intro">
        <div class="step-tag">INITIAL SETUP</div>
        <h1>Persiapan Sistem</h1>
        <p>
            Lengkapi identitas perusahaan, cabang pertama,
            dan akun administrator sebelum mulai menggunakan aplikasi.
        </p>
    </section>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-error"><?= esc($errorMessage) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>Periksa kembali isian berikut:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('setup') ?>" method="post">
        <?= csrf_field() ?>

        <section class="form-card">
            <div class="section-heading">
                <span class="section-number">01</span>
                <div>
                    <h2>Identitas Perusahaan</h2>
                    <p>Informasi perusahaan untuk identitas struk.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label>NPWP / ID Perusahaan *</label>
                    <input name="npwp" value="<?= esc(old('npwp')) ?>" required
                           maxlength="30" placeholder="Contoh: SIMULASI-001">
                    <small>Gunakan kode simulasi jika belum memasukkan data pajak resmi.</small>
                </div>

                <div class="field">
                    <label>Nama Perusahaan *</label>
                    <input name="nama_perusahaan"
                           value="<?= esc(old('nama_perusahaan')) ?>"
                           required maxlength="150">
                </div>

                <div class="field">
                    <label>Nama Gedung</label>
                    <input name="gedung" value="<?= esc(old('gedung')) ?>">
                </div>

                <div class="field">
                    <label>Alamat Pusat</label>
                    <input name="alamat_pusat" value="<?= esc(old('alamat_pusat')) ?>">
                </div>

                <div class="field">
                    <label>Layanan SMS / WhatsApp</label>
                    <input name="layanan_sms_wa" value="<?= esc(old('layanan_sms_wa')) ?>">
                </div>

                <div class="field">
                    <label>Nomor Layanan Telepon</label>
                    <input name="layanan_telp" value="<?= esc(old('layanan_telp')) ?>">
                </div>

                <div class="field">
                    <label>Email Konsumen</label>
                    <input type="email" name="email_konsumen"
                           value="<?= esc(old('email_konsumen')) ?>">
                </div>

                <div class="field">
                    <label>Website</label>
                    <input name="website" value="<?= esc(old('website')) ?>">
                </div>
            </div>
        </section>

        <section class="form-card">
            <div class="section-heading">
                <span class="section-number">02</span>
                <div>
                    <h2>Cabang Pertama</h2>
                    <p>Toko pertama yang akan dikelola oleh sistem.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label>Kode Cabang *</label>
                    <input name="kode_cabang" value="<?= esc(old('kode_cabang')) ?>"
                           required maxlength="20" placeholder="Contoh: KOYA001">
                </div>

                <div class="field">
                    <label>Nama Cabang *</label>
                    <input name="nama_cabang" value="<?= esc(old('nama_cabang')) ?>"
                           required maxlength="100">
                </div>

                <div class="field full">
                    <label>Alamat Jalan *</label>
                    <input name="jalan" value="<?= esc(old('jalan')) ?>"
                           required maxlength="200">
                </div>

                <div class="field">
                    <label>Kecamatan</label>
                    <input name="kecamatan" value="<?= esc(old('kecamatan')) ?>">
                </div>

                <div class="field">
                    <label>Kota / Kabupaten</label>
                    <input name="kota" value="<?= esc(old('kota')) ?>">
                </div>

                <div class="field">
                    <label>Kode Pos</label>
                    <input name="kode_pos" value="<?= esc(old('kode_pos')) ?>">
                </div>

                <div class="field">
                    <label>Nomor Telepon Cabang</label>
                    <input name="no_telepon" value="<?= esc(old('no_telepon')) ?>">
                </div>
            </div>
        </section>

        <section class="form-card">
            <div class="section-heading">
                <span class="section-number">03</span>
                <div>
                    <h2>Akun Administrator</h2>
                    <p>Buat akun utama untuk mengelola seluruh cabang.</p>
                </div>
            </div>

            <div class="form-grid">
                <div class="field full">
                    <label>Nama Lengkap *</label>
                    <input name="nama_lengkap" value="<?= esc(old('nama_lengkap')) ?>"
                           required maxlength="120">
                </div>

                <div class="field full">
                    <label>Username *</label>
                    <input name="username" value="<?= esc(old('username')) ?>"
                           required minlength="4" maxlength="50">
                    <small>Gunakan huruf dan angka tanpa spasi.</small>
                </div>

                <div class="field">
                    <label>Password *</label>
                    <input type="password" name="password"
                           required minlength="8" maxlength="100">
                </div>

                <div class="field">
                    <label>Konfirmasi Password *</label>
                    <input type="password" name="password_confirm"
                           required minlength="8" maxlength="100">
                </div>
            </div>
        </section>

        <div class="form-footer">
            <p>Pastikan seluruh informasi sudah benar sebelum menyimpan.</p>
            <button type="submit">Simpan Setup Awal <span>→</span></button>
        </div>

    </form>

    <footer>WEB KASIR INDOMARET · APLIKASI SIMULASI AKADEMIK</footer>

</main>
</body>
</html>
