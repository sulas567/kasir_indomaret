<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<section class="md-page-intro">
    <div>
        <span class="md-kicker">MASTER DATA</span>
        <h2>Ubah Data Cabang</h2>
        <p>Perbarui informasi lokasi dan kontak cabang.</p>
    </div>
    <a class="md-button md-button-light" href="<?= site_url('admin/cabang') ?>">Kembali</a>
</section>

<?php if (!empty($errors)): ?>
    <div class="md-alert md-alert-error" role="alert">
        <strong>Periksa kembali data berikut:</strong>
        <ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div><?php endif; ?>

<section class="md-card">
    <div class="md-card-heading">
        <div><span class="md-kicker">FORMULIR CABANG</span><h3><?= esc($branch['nama_cabang']) ?></h3></div>
        <span class="md-status <?= $branch['status'] === 'aktif' ? 'md-status-active' : 'md-status-inactive' ?>"><?= esc(ucfirst($branch['status'])) ?></span>
    </div>

    <form action="<?= site_url('admin/cabang/perbarui/' . rawurlencode($branch['kode_cabang'])) ?>" method="post" class="md-form">
        <?= csrf_field() ?>
        <div class="md-form-grid">
            <div class="md-field">
                <label for="kode_cabang">Kode Cabang</label>
                <input id="kode_cabang" value="<?= esc($branch['kode_cabang']) ?>" readonly>
                <small>Kode cabang tidak dapat diubah agar relasi data tetap stabil.</small>
            </div>
            <div class="md-field">
                <label for="nama_cabang">Nama Cabang *</label>
                <input id="nama_cabang" name="nama_cabang" required maxlength="100" value="<?= esc(old('nama_cabang', $branch['nama_cabang'])) ?>">
            </div>
            <div class="md-field md-field-full">
                <label for="jalan">Alamat Jalan *</label>
                <input id="jalan" name="jalan" required maxlength="200" value="<?= esc(old('jalan', $branch['jalan'])) ?>">
            </div>
            <div class="md-field">
                <label for="kecamatan">Kecamatan</label>
                <input id="kecamatan" name="kecamatan" maxlength="100" value="<?= esc(old('kecamatan', $branch['kecamatan'])) ?>">
            </div>
            <div class="md-field">
                <label for="kota">Kota / Kabupaten</label>
                <input id="kota" name="kota" maxlength="100" value="<?= esc(old('kota', $branch['kota'])) ?>">
            </div>
            <div class="md-field">
                <label for="kode_pos">Kode Pos</label>
                <input id="kode_pos" name="kode_pos" maxlength="10" value="<?= esc(old('kode_pos', $branch['kode_pos'])) ?>">
            </div>
            <div class="md-field">
                <label for="no_telepon">Nomor Telepon Cabang</label>
                <input id="no_telepon" name="no_telepon" maxlength="30" value="<?= esc(old('no_telepon', $branch['no_telepon'])) ?>">
            </div>
        </div>
        <div class="md-form-actions">
            <a class="md-button md-button-light" href="<?= site_url('admin/cabang') ?>">Batal</a>
            <button class="md-button md-button-primary" type="submit">Simpan Perubahan</button>
        </div>
    </form>
</section>

<?= $this->endSection() ?>
