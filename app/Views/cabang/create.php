<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<section class="md-page-intro">
    <div>
        <span class="md-kicker">MASTER DATA</span>
        <h2>Tambah Cabang</h2>
        <p>Masukkan identitas dan alamat cabang baru.</p>
    </div>
    <a class="md-button md-button-light" href="<?= site_url('admin/cabang') ?>">Kembali</a>
</section>

<?php if (!empty($errors)): ?>
    <div class="md-alert md-alert-error" role="alert">
        <strong>Periksa kembali data berikut:</strong>
        <ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
<?php if ($error ?? false): ?><div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div><?php endif; ?>

<section class="md-card">
    <div class="md-card-heading">
        <div><span class="md-kicker">FORMULIR CABANG</span><h3>Informasi Cabang Baru</h3></div>
        <span class="md-status md-status-active">Status awal: Aktif</span>
    </div>

    <form action="<?= site_url('admin/cabang/simpan') ?>" method="post" class="md-form">
        <?= csrf_field() ?>
        <div class="md-form-grid">
            <div class="md-field">
                <label for="kode_cabang">Kode Cabang *</label>
                <input id="kode_cabang" name="kode_cabang" required maxlength="20" pattern="[A-Za-z0-9]+" value="<?= esc(old('kode_cabang')) ?>" placeholder="Contoh: JAYAPURA01">
                <small>Gunakan huruf dan angka tanpa spasi.</small>
            </div>
            <div class="md-field">
                <label for="nama_cabang">Nama Cabang *</label>
                <input id="nama_cabang" name="nama_cabang" required maxlength="100" value="<?= esc(old('nama_cabang')) ?>" placeholder="Contoh: JAYAPURA">
            </div>
            <div class="md-field md-field-full">
                <label for="jalan">Alamat Jalan *</label>
                <input id="jalan" name="jalan" required maxlength="200" value="<?= esc(old('jalan')) ?>" placeholder="Nama jalan dan nomor lokasi">
            </div>
            <div class="md-field">
                <label for="kecamatan">Kecamatan</label>
                <input id="kecamatan" name="kecamatan" maxlength="100" value="<?= esc(old('kecamatan')) ?>">
            </div>
            <div class="md-field">
                <label for="kota">Kota / Kabupaten</label>
                <input id="kota" name="kota" maxlength="100" value="<?= esc(old('kota')) ?>">
            </div>
            <div class="md-field">
                <label for="kode_pos">Kode Pos</label>
                <input id="kode_pos" name="kode_pos" maxlength="10" value="<?= esc(old('kode_pos')) ?>">
            </div>
            <div class="md-field">
                <label for="no_telepon">Nomor Telepon Cabang</label>
                <input id="no_telepon" name="no_telepon" maxlength="30" value="<?= esc(old('no_telepon')) ?>">
            </div>
        </div>
        <div class="md-form-actions">
            <a class="md-button md-button-light" href="<?= site_url('admin/cabang') ?>">Batal</a>
            <button class="md-button md-button-primary" type="submit">Simpan Cabang</button>
        </div>
    </form>
</section>

<?= $this->endSection() ?>
