<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php if (!empty($success)): ?>
    <div class="md-alert md-alert-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<section class="md-page-intro md-animate-in">
    <div>
        <span class="md-kicker">PENGATURAN MASTER</span>
        <h2>Identitas Perusahaan</h2>
        <p>Informasi perusahaan yang menjadi identitas utama pada struk dan pengelolaan cabang.</p>
    </div>
    <button class="md-button md-button-primary" type="button" data-modal-open="companyEditModal">
        <span aria-hidden="true">✎</span> Ubah Identitas
    </button>
</section>

<section class="md-summary-grid">
    <article class="md-summary-card">
        <span class="md-summary-label">JUMLAH CABANG</span>
        <strong><?= number_format((int) $branchCount, 0, ',', '.') ?></strong>
        <small>Cabang terdaftar</small>
    </article>
    <article class="md-summary-card">
        <span class="md-summary-label">CABANG AKTIF</span>
        <strong><?= number_format((int) $activeBranchCount, 0, ',', '.') ?></strong>
        <small>Siap digunakan untuk operasional</small>
    </article>
    <article class="md-summary-card md-summary-card-wide">
        <span class="md-summary-label">STATUS PERUSAHAAN</span>
        <strong class="md-positive">Terdaftar</strong>
        <small>Identitas utama telah tersimpan di database</small>
    </article>
</section>

<section class="md-card md-animate-in">
    <div class="md-card-heading">
        <div>
            <span class="md-kicker">PROFIL PERUSAHAAN</span>
            <h3><?= esc($company['nama_perusahaan']) ?></h3>
        </div>
        <span class="md-status md-status-active">Tersimpan</span>
    </div>

    <div class="md-detail-grid">
        <div class="md-detail-item"><span>NPWP / ID Perusahaan</span><strong><?= esc($company['npwp']) ?></strong></div>
        <div class="md-detail-item"><span>Nama Gedung</span><strong><?= esc($company['gedung'] ?: '-') ?></strong></div>
        <div class="md-detail-item md-detail-full"><span>Alamat Pusat</span><strong><?= esc($company['alamat_pusat'] ?: '-') ?></strong></div>
        <div class="md-detail-item"><span>Layanan SMS / WhatsApp</span><strong><?= esc($company['layanan_sms_wa'] ?: '-') ?></strong></div>
        <div class="md-detail-item"><span>Nomor Layanan Telepon</span><strong><?= esc($company['layanan_telp'] ?: '-') ?></strong></div>
        <div class="md-detail-item"><span>Email Konsumen</span><strong><?= esc($company['email_konsumen'] ?: '-') ?></strong></div>
        <div class="md-detail-item"><span>Website</span><strong><?= esc($company['website'] ?: '-') ?></strong></div>
    </div>
</section>

<section class="md-note md-animate-in">
    <strong>Catatan pengelolaan</strong>
    <p>Identitas perusahaan digunakan bersama oleh seluruh cabang. NPWP menjadi kunci relasi cabang dan dikelola secara terbatas agar hubungan data tetap terjaga.</p>
</section>

<div class="md-modal" id="companyEditModal" aria-hidden="true" data-auto-open="<?= $openModal === 'company-edit' ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-wide" role="dialog" aria-modal="true" aria-labelledby="companyEditTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">PENGATURAN MASTER</span>
                <h2 id="companyEditTitle">Ubah Identitas Perusahaan</h2>
                <p>Perubahan akan digunakan oleh seluruh cabang dan ditampilkan pada struk.</p>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>

        <form action="<?= site_url('admin/perusahaan/update') ?>" method="post" class="md-modal-form">
            <?= csrf_field() ?>

            <?php if (!empty($errors)): ?>
                <div class="md-alert md-alert-error" role="alert">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <div class="md-form-grid">
                <div class="md-field md-field-full">
                    <label for="company_npwp">NPWP / ID Perusahaan</label>
                    <input id="company_npwp" value="<?= esc($company['npwp']) ?>" readonly>
                    <small>NPWP dikunci agar relasi perusahaan dan cabang tetap aman.</small>
                </div>
                <div class="md-field md-field-full">
                    <label for="company_nama">Nama Perusahaan *</label>
                    <input id="company_nama" name="nama_perusahaan" required maxlength="150" value="<?= esc(old('nama_perusahaan', $company['nama_perusahaan'])) ?>">
                </div>
                <div class="md-field">
                    <label for="company_gedung">Nama Gedung</label>
                    <input id="company_gedung" name="gedung" maxlength="150" value="<?= esc(old('gedung', $company['gedung'])) ?>">
                </div>
                <div class="md-field">
                    <label for="company_alamat">Alamat Pusat</label>
                    <input id="company_alamat" name="alamat_pusat" maxlength="255" value="<?= esc(old('alamat_pusat', $company['alamat_pusat'])) ?>">
                </div>
                <div class="md-field">
                    <label for="company_wa">Layanan SMS / WhatsApp</label>
                    <input id="company_wa" name="layanan_sms_wa" maxlength="30" value="<?= esc(old('layanan_sms_wa', $company['layanan_sms_wa'])) ?>">
                </div>
                <div class="md-field">
                    <label for="company_telp">Nomor Layanan Telepon</label>
                    <input id="company_telp" name="layanan_telp" maxlength="30" value="<?= esc(old('layanan_telp', $company['layanan_telp'])) ?>">
                </div>
                <div class="md-field">
                    <label for="company_email">Email Konsumen</label>
                    <input id="company_email" type="email" name="email_konsumen" maxlength="120" value="<?= esc(old('email_konsumen', $company['email_konsumen'])) ?>">
                </div>
                <div class="md-field">
                    <label for="company_website">Website</label>
                    <input id="company_website" name="website" maxlength="150" value="<?= esc(old('website', $company['website'])) ?>">
                </div>
            </div>

            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-primary" type="submit">Simpan Perubahan</button>
            </footer>
        </form>
    </section>
</div>

<?= $this->endSection() ?>
