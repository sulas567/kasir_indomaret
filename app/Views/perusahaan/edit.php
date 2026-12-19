<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<section class="md-page-intro">
    <div>
        <span class="md-kicker">PENGATURAN MASTER</span>
        <h2>Ubah Identitas Perusahaan</h2>
        <p>Perbarui informasi perusahaan yang digunakan pada identitas struk dan seluruh cabang.</p>
    </div>
    <a class="md-button md-button-light" href="<?= site_url('admin/perusahaan') ?>">Kembali</a>
</section>

<?php if (!empty($errors)): ?>
    <div class="md-alert md-alert-error" role="alert">
        <strong>Periksa kembali data berikut:</strong>
        <ul>
            <?php foreach ($errors as $message): ?>
                <li><?= esc($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<section class="md-card">
    <div class="md-card-heading">
        <div>
            <span class="md-kicker">FORMULIR PERUSAHAAN</span>
            <h3><?= esc($company['nama_perusahaan']) ?></h3>
        </div>
        <span class="md-status md-status-active">Terdaftar</span>
    </div>

    <form action="<?= site_url('admin/perusahaan/update') ?>" method="post" class="md-form">
        <?= csrf_field() ?>

        <div class="md-form-grid">
            <div class="md-field md-field-full">
                <label for="npwp">NPWP / ID Perusahaan</label>
                <input id="npwp" value="<?= esc($company['npwp']) ?>" readonly>
                <small>NPWP menjadi kunci relasi cabang dan tidak diubah melalui formulir ini.</small>
            </div>

            <div class="md-field md-field-full">
                <label for="nama_perusahaan">Nama Perusahaan *</label>
                <input id="nama_perusahaan" name="nama_perusahaan" required maxlength="150" value="<?= esc(old('nama_perusahaan', $company['nama_perusahaan'])) ?>">
            </div>

            <div class="md-field">
                <label for="gedung">Nama Gedung</label>
                <input id="gedung" name="gedung" maxlength="150" value="<?= esc(old('gedung', $company['gedung'])) ?>">
            </div>

            <div class="md-field">
                <label for="alamat_pusat">Alamat Pusat</label>
                <input id="alamat_pusat" name="alamat_pusat" maxlength="255" value="<?= esc(old('alamat_pusat', $company['alamat_pusat'])) ?>">
            </div>

            <div class="md-field">
                <label for="layanan_sms_wa">Layanan SMS / WhatsApp</label>
                <input id="layanan_sms_wa" name="layanan_sms_wa" maxlength="30" value="<?= esc(old('layanan_sms_wa', $company['layanan_sms_wa'])) ?>">
            </div>

            <div class="md-field">
                <label for="layanan_telp">Nomor Layanan Telepon</label>
                <input id="layanan_telp" name="layanan_telp" maxlength="30" value="<?= esc(old('layanan_telp', $company['layanan_telp'])) ?>">
            </div>

            <div class="md-field">
                <label for="email_konsumen">Email Konsumen</label>
                <input id="email_konsumen" type="email" name="email_konsumen" maxlength="120" value="<?= esc(old('email_konsumen', $company['email_konsumen'])) ?>">
            </div>

            <div class="md-field">
                <label for="website">Website</label>
                <input id="website" name="website" maxlength="150" value="<?= esc(old('website', $company['website'])) ?>">
            </div>
        </div>

        <div class="md-form-actions">
            <a class="md-button md-button-light" href="<?= site_url('admin/perusahaan') ?>">Batal</a>
            <button class="md-button md-button-primary" type="submit">Simpan Perubahan</button>
        </div>
    </form>
</section>

<section class="md-note">
    <strong>Catatan</strong>
    <p>Perubahan informasi perusahaan akan digunakan bersama oleh seluruh cabang. NPWP dikunci pada formulir ini untuk menjaga hubungan data perusahaan dan cabang.</p>
</section>

<?= $this->endSection() ?>
