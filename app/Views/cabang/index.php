<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php if (!empty($success)): ?>
    <div class="md-alert md-alert-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (!empty($error) && $openModal === null): ?>
    <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<section class="md-page-intro md-animate-in">
    <div>
        <span class="md-kicker">MASTER DATA</span>
        <h2>Data Cabang</h2>
        <p>Kelola daftar toko, alamat, dan status operasional setiap cabang.</p>
    </div>
    <button class="md-button md-button-primary" type="button" data-modal-open="branchAddModal">
        <span aria-hidden="true">＋</span> Tambah Cabang
    </button>
</section>

<section class="md-summary-grid">
    <article class="md-summary-card">
        <span class="md-summary-label">TOTAL CABANG</span>
        <strong><?= number_format(count($branches), 0, ',', '.') ?></strong>
        <small>Seluruh cabang terdaftar</small>
    </article>
    <article class="md-summary-card">
        <span class="md-summary-label">CABANG AKTIF</span>
        <strong><?= number_format(count(array_filter($branches, static fn($item) => $item['status'] === 'aktif')), 0, ',', '.') ?></strong>
        <small>Dapat digunakan untuk operasional</small>
    </article>
    <article class="md-summary-card">
        <span class="md-summary-label">CABANG NONAKTIF</span>
        <strong><?= number_format(count(array_filter($branches, static fn($item) => $item['status'] === 'nonaktif')), 0, ',', '.') ?></strong>
        <small>Tidak dapat digunakan sementara</small>
    </article>
</section>

<section class="md-card md-animate-in">
    <div class="md-card-heading">
        <div>
            <span class="md-kicker">DAFTAR LOKASI</span>
            <h3>Seluruh Cabang</h3>
        </div>
        <span class="md-count"><?= count($branches) ?> cabang</span>
    </div>

    <?php if (empty($branches)): ?>
        <div class="md-empty">
            <span class="md-empty-icon">⌂</span>
            <strong>Belum ada data cabang</strong>
            <p>Tambahkan cabang pertama untuk mulai mengelola lokasi toko.</p>
            <button class="md-button md-button-primary" type="button" data-modal-open="branchAddModal">Tambah Cabang</button>
        </div>
    <?php else: ?>
        <div class="md-table-wrap">
            <table class="md-table">
                <thead>
                    <tr>
                        <th>KODE / NAMA CABANG</th>
                        <th>ALAMAT</th>
                        <th>TELEPON</th>
                        <th>STATUS</th>
                        <th class="md-actions-heading">TINDAKAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($branches as $branch): ?>
                        <tr>
                            <td>
                                <strong><?= esc($branch['nama_cabang']) ?></strong>
                                <small class="md-table-subtext"><?= esc($branch['kode_cabang']) ?></small>
                            </td>
                            <td>
                                <span><?= esc($branch['jalan']) ?></span>
                                <small class="md-table-subtext"><?= esc(trim(($branch['kecamatan'] ?? '') . ', ' . ($branch['kota'] ?? ''), ', ')) ?></small>
                            </td>
                            <td><?= esc($branch['no_telepon'] ?: '-') ?></td>
                            <td>
                                <span class="md-status <?= $branch['status'] === 'aktif' ? 'md-status-active' : 'md-status-inactive' ?>">
                                    <?= esc(ucfirst($branch['status'])) ?>
                                </span>
                            </td>
                            <td class="md-row-actions">
                                <button
                                    class="md-button md-button-small md-button-light"
                                    type="button"
                                    data-modal-open="branchEditModal"
                                    data-edit-branch
                                    data-code="<?= esc($branch['kode_cabang'], 'attr') ?>"
                                    data-name="<?= esc($branch['nama_cabang'], 'attr') ?>"
                                    data-jalan="<?= esc($branch['jalan'], 'attr') ?>"
                                    data-kecamatan="<?= esc($branch['kecamatan'] ?? '', 'attr') ?>"
                                    data-kota="<?= esc($branch['kota'] ?? '', 'attr') ?>"
                                    data-kode-pos="<?= esc($branch['kode_pos'] ?? '', 'attr') ?>"
                                    data-telepon="<?= esc($branch['no_telepon'] ?? '', 'attr') ?>"
                                >Edit</button>
                                <button
                                    class="md-button md-button-small <?= $branch['status'] === 'aktif' ? 'md-button-danger-light' : 'md-button-primary' ?>"
                                    type="button"
                                    data-modal-open="branchStatusModal"
                                    data-status-branch
                                    data-code="<?= esc($branch['kode_cabang'], 'attr') ?>"
                                    data-name="<?= esc($branch['nama_cabang'], 'attr') ?>"
                                    data-current-status="<?= esc($branch['status'], 'attr') ?>"
                                ><?= $branch['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="md-note md-animate-in">
    <strong>Catatan pengelolaan cabang</strong>
    <p>Cabang tidak dihapus permanen agar riwayat transaksi dan relasi stok tetap terjaga. Gunakan status nonaktif untuk menghentikan operasional cabang.</p>
</section>

<!-- Modal tambah cabang -->
<div class="md-modal" id="branchAddModal" aria-hidden="true" data-auto-open="<?= $openModal === 'branch-add' ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-wide" role="dialog" aria-modal="true" aria-labelledby="branchAddTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">MASTER DATA</span>
                <h2 id="branchAddTitle">Tambah Cabang</h2>
                <p>Masukkan identitas dan alamat cabang baru.</p>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>

        <form action="<?= site_url('admin/cabang/simpan') ?>" method="post" class="md-modal-form">
            <?= csrf_field() ?>
            <?php if ($openModal === 'branch-add' && !empty($errors)): ?>
                <div class="md-alert md-alert-error" role="alert">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <?php if ($openModal === 'branch-add' && !empty($error)): ?>
                <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>

            <div class="md-form-grid">
                <div class="md-field">
                    <label for="add_kode_cabang">Kode Cabang *</label>
                    <input id="add_kode_cabang" name="kode_cabang" required maxlength="20" pattern="[A-Za-z0-9]+" value="<?= esc(old('kode_cabang')) ?>" placeholder="Contoh: JAYAPURA01">
                    <small>Gunakan huruf dan angka tanpa spasi.</small>
                </div>
                <div class="md-field">
                    <label for="add_nama_cabang">Nama Cabang *</label>
                    <input id="add_nama_cabang" name="nama_cabang" required maxlength="100" value="<?= esc(old('nama_cabang')) ?>" placeholder="Contoh: JAYAPURA">
                </div>
                <div class="md-field md-field-full">
                    <label for="add_jalan">Alamat Jalan *</label>
                    <input id="add_jalan" name="jalan" required maxlength="200" value="<?= esc(old('jalan')) ?>" placeholder="Nama jalan dan nomor lokasi">
                </div>
                <div class="md-field">
                    <label for="add_kecamatan">Kecamatan</label>
                    <input id="add_kecamatan" name="kecamatan" maxlength="100" value="<?= esc(old('kecamatan')) ?>">
                </div>
                <div class="md-field">
                    <label for="add_kota">Kota / Kabupaten</label>
                    <input id="add_kota" name="kota" maxlength="100" value="<?= esc(old('kota')) ?>">
                </div>
                <div class="md-field">
                    <label for="add_kode_pos">Kode Pos</label>
                    <input id="add_kode_pos" name="kode_pos" maxlength="10" value="<?= esc(old('kode_pos')) ?>">
                </div>
                <div class="md-field">
                    <label for="add_no_telepon">Nomor Telepon Cabang</label>
                    <input id="add_no_telepon" name="no_telepon" maxlength="30" value="<?= esc(old('no_telepon')) ?>">
                </div>
            </div>

            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-primary" type="submit">Simpan Cabang</button>
            </footer>
        </form>
    </section>
</div>

<!-- Modal edit cabang -->
<?php $editingCode = $editBranch['kode_cabang'] ?? ''; ?>
<div class="md-modal" id="branchEditModal" aria-hidden="true" data-auto-open="<?= $openModal === 'branch-edit' && $editBranch !== null ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-wide" role="dialog" aria-modal="true" aria-labelledby="branchEditTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">MASTER DATA</span>
                <h2 id="branchEditTitle">Ubah Data Cabang</h2>
                <p>Perbarui informasi lokasi dan kontak cabang.</p>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>

        <form
            action="<?= $editingCode !== '' ? site_url('admin/cabang/perbarui/' . rawurlencode($editingCode)) : site_url('admin/cabang') ?>"
            method="post"
            class="md-modal-form"
            data-branch-edit-form
            data-action-base="<?= esc(site_url('admin/cabang/perbarui'), 'attr') ?>"
        >
            <?= csrf_field() ?>
            <?php if ($openModal === 'branch-edit' && !empty($errors)): ?>
                <div class="md-alert md-alert-error" role="alert">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <?php if ($openModal === 'branch-edit' && !empty($error)): ?>
                <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>

            <div class="md-form-grid">
                <div class="md-field">
                    <label for="edit_kode_cabang">Kode Cabang</label>
                    <input id="edit_kode_cabang" value="<?= esc($editingCode) ?>" readonly data-edit-code-field>
                    <small>Kode cabang tidak dapat diubah agar relasi data tetap stabil.</small>
                </div>
                <div class="md-field">
                    <label for="edit_nama_cabang">Nama Cabang *</label>
                    <input id="edit_nama_cabang" name="nama_cabang" required maxlength="100" value="<?= esc(old('nama_cabang', $editBranch['nama_cabang'] ?? '')) ?>" data-edit-name-field>
                </div>
                <div class="md-field md-field-full">
                    <label for="edit_jalan">Alamat Jalan *</label>
                    <input id="edit_jalan" name="jalan" required maxlength="200" value="<?= esc(old('jalan', $editBranch['jalan'] ?? '')) ?>" data-edit-jalan-field>
                </div>
                <div class="md-field">
                    <label for="edit_kecamatan">Kecamatan</label>
                    <input id="edit_kecamatan" name="kecamatan" maxlength="100" value="<?= esc(old('kecamatan', $editBranch['kecamatan'] ?? '')) ?>" data-edit-kecamatan-field>
                </div>
                <div class="md-field">
                    <label for="edit_kota">Kota / Kabupaten</label>
                    <input id="edit_kota" name="kota" maxlength="100" value="<?= esc(old('kota', $editBranch['kota'] ?? '')) ?>" data-edit-kota-field>
                </div>
                <div class="md-field">
                    <label for="edit_kode_pos">Kode Pos</label>
                    <input id="edit_kode_pos" name="kode_pos" maxlength="10" value="<?= esc(old('kode_pos', $editBranch['kode_pos'] ?? '')) ?>" data-edit-kode-pos-field>
                </div>
                <div class="md-field">
                    <label for="edit_no_telepon">Nomor Telepon Cabang</label>
                    <input id="edit_no_telepon" name="no_telepon" maxlength="30" value="<?= esc(old('no_telepon', $editBranch['no_telepon'] ?? '')) ?>" data-edit-telepon-field>
                </div>
            </div>

            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-primary" type="submit">Simpan Perubahan</button>
            </footer>
        </form>
    </section>
</div>

<!-- Modal konfirmasi perubahan status -->
<?php $statusCode = $statusBranch['kode_cabang'] ?? ''; ?>
<div class="md-modal" id="branchStatusModal" aria-hidden="true" data-auto-open="<?= $openModal === 'branch-status' && $statusBranch !== null ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-compact" role="dialog" aria-modal="true" aria-labelledby="branchStatusTitle" tabindex="-1">
        <header class="md-modal-header">
            <div>
                <span class="md-kicker">KONFIRMASI TINDAKAN</span>
                <h2 id="branchStatusTitle">Ubah Status Cabang</h2>
            </div>
            <button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button>
        </header>
        <div class="md-confirm-body">
            <div class="md-confirm-icon" aria-hidden="true">!</div>
            <p data-status-message>
                <?= $statusBranch !== null ? 'Konfirmasi perubahan status cabang ' . esc($statusBranch['nama_cabang']) . '.' : 'Pilih tindakan untuk cabang.' ?>
            </p>
            <?php if ($openModal === 'branch-status' && !empty($error)): ?>
                <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>
        </div>
        <form
            action="<?= $statusCode !== '' ? site_url('admin/cabang/status/' . rawurlencode($statusCode)) : site_url('admin/cabang') ?>"
            method="post"
            data-status-form
            data-action-base="<?= esc(site_url('admin/cabang/status'), 'attr') ?>"
        >
            <?= csrf_field() ?>
            <footer class="md-modal-footer">
                <button class="md-button md-button-light" type="button" data-modal-close>Batal</button>
                <button class="md-button md-button-danger" type="submit" data-status-submit>
                    <?= $statusBranch !== null && $statusBranch['status'] === 'aktif' ? 'Nonaktifkan Cabang' : 'Aktifkan Cabang' ?>
                </button>
            </footer>
        </form>
    </section>
</div>

<?= $this->endSection() ?>
