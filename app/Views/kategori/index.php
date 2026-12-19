<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
$openModal = $openModal ?? null;
$editCategory = $editCategory ?? null;
$errors = $errors ?? [];
$editAction = $editCategory ? site_url('admin/kategori/perbarui/' . (int) $editCategory['id_kategori']) : site_url('admin/kategori');
?>

<?php if (!empty($success)): ?>
    <div class="md-alert md-alert-success" role="status"><?= esc($success) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div>
<?php endif; ?>

<section class="md-page-intro md-animate-in">
    <div>
        <span class="md-kicker">MASTER DATA BARANG</span>
        <h2>Kategori Barang</h2>
        <p>Kelompokkan produk agar pencarian, pengelolaan inventaris, dan laporan lebih teratur.</p>
    </div>
    <button class="md-button md-button-primary" type="button" data-modal-open="categoryAddModal">
        <span aria-hidden="true">＋</span> Tambah Kategori
    </button>
</section>

<section class="md-summary-grid category-summary-grid">
    <article class="md-summary-card"><span class="md-summary-label">TOTAL KATEGORI</span><strong><?= number_format((int) $totalCategories, 0, ',', '.') ?></strong><small>Seluruh kategori terdaftar</small></article>
    <article class="md-summary-card"><span class="md-summary-label">TOTAL PRODUK</span><strong><?= number_format((int) $totalProducts, 0, ',', '.') ?></strong><small>Produk dalam database</small></article>
    <article class="md-summary-card"><span class="md-summary-label">KATEGORI DIGUNAKAN</span><strong><?= number_format((int) $usedCategories, 0, ',', '.') ?></strong><small>Kategori yang sudah memiliki produk</small></article>
</section>

<section class="md-card category-list-card md-animate-in">
    <div class="md-card-heading">
        <div><span class="md-kicker">DAFTAR MASTER</span><h3>Seluruh Kategori</h3></div>
        <span class="md-count"><?= count($categories) ?> kategori ditampilkan</span>
    </div>

    <form action="<?= site_url('admin/kategori') ?>" method="get" class="category-filter-bar">
        <div class="category-search-field">
            <label for="categorySearch">Cari kategori</label>
            <input id="categorySearch" type="search" name="q" value="<?= esc($query) ?>" placeholder="Nama atau deskripsi kategori">
        </div>
        <div class="category-filter-actions">
            <button class="md-button md-button-primary" type="submit">Cari</button>
            <a class="md-button md-button-light" href="<?= site_url('admin/kategori') ?>">Reset</a>
        </div>
    </form>

    <?php if (empty($categories)): ?>
        <div class="md-empty">
            <span class="md-empty-icon" aria-hidden="true">▤</span>
            <strong><?= $query !== '' ? 'Kategori tidak ditemukan' : 'Belum ada kategori barang' ?></strong>
            <p><?= $query !== '' ? 'Coba kata kunci lain atau reset pencarian.' : 'Buat kategori pertama untuk mulai mengelompokkan produk.' ?></p>
            <?php if ($query === ''): ?><button class="md-button md-button-primary" type="button" data-modal-open="categoryAddModal">Tambah Kategori</button><?php endif; ?>
        </div>
    <?php else: ?>
        <div class="md-table-wrap">
            <table class="md-table category-table">
                <thead><tr><th>KATEGORI</th><th>DESKRIPSI</th><th>JUMLAH PRODUK</th><th class="md-actions-heading">TINDAKAN</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><div class="category-identity"><span class="category-symbol" aria-hidden="true">▤</span><span><strong><?= esc($category['nama_kategori']) ?></strong><small>ID #<?= (int) $category['id_kategori'] ?></small></span></div></td>
                        <td><span class="category-description"><?= esc($category['deskripsi'] ?: 'Belum ada deskripsi') ?></span></td>
                        <td><span class="category-product-count"><?= number_format((int) $category['jumlah_produk'], 0, ',', '.') ?> produk</span></td>
                        <td class="md-row-actions">
                            <button class="md-button md-button-small md-button-light" type="button" data-modal-open="categoryEditModal" data-edit-category data-id="<?= (int) $category['id_kategori'] ?>" data-name="<?= esc($category['nama_kategori'], 'attr') ?>" data-description="<?= esc($category['deskripsi'] ?? '', 'attr') ?>">Edit</button>
                            <button class="md-button md-button-small md-button-danger-light" type="button" data-modal-open="categoryDeleteModal" data-delete-category data-id="<?= (int) $category['id_kategori'] ?>" data-name="<?= esc($category['nama_kategori'], 'attr') ?>" data-products="<?= (int) $category['jumlah_produk'] ?>" <?= (int) $category['jumlah_produk'] > 0 ? 'disabled title="Kategori masih digunakan produk"' : '' ?>>Hapus</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="md-note md-animate-in category-info-note">
    <strong>Catatan pengelolaan kategori</strong>
    <p>Kategori yang masih digunakan oleh produk tidak dapat dihapus. Ini menjaga hubungan data produk tetap aman. Jika ingin mengganti pengelompokan, ubah kategori produk terlebih dahulu.</p>
</section>

<!-- POPUP TAMBAH KATEGORI -->
<div class="md-modal" id="categoryAddModal" aria-hidden="true" data-auto-open="<?= $openModal === 'categoryAddModal' ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-compact" role="dialog" aria-modal="true" aria-labelledby="categoryAddTitle" tabindex="-1">
        <header class="md-modal-header"><div><span class="md-kicker">MASTER DATA BARANG</span><h2 id="categoryAddTitle">Tambah Kategori</h2><p>Buat kelompok baru untuk mengatur produk toko.</p></div><button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button></header>
        <form action="<?= site_url('admin/kategori/simpan') ?>" method="post" class="md-modal-form">
            <?= csrf_field() ?>
            <?php if ($openModal === 'categoryAddModal' && !empty($errors)): ?><div class="md-alert md-alert-error" role="alert"><ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <div class="md-form-grid category-form-grid">
                <div class="md-field md-field-full"><label for="addCategoryName">Nama kategori *</label><input id="addCategoryName" name="nama_kategori" maxlength="100" minlength="2" required value="<?= esc(old('nama_kategori')) ?>" placeholder="Contoh: Makanan dan Minuman"></div>
                <div class="md-field md-field-full"><label for="addCategoryDescription">Deskripsi</label><textarea id="addCategoryDescription" name="deskripsi" maxlength="255" rows="3" placeholder="Keterangan singkat kategori (opsional)"><?= esc(old('deskripsi')) ?></textarea><small>Maksimal 255 karakter.</small></div>
            </div>
            <footer class="md-modal-footer"><button class="md-button md-button-light" type="button" data-modal-close>Batal</button><button class="md-button md-button-primary" type="submit">Simpan Kategori</button></footer>
        </form>
    </section>
</div>

<!-- POPUP EDIT KATEGORI -->
<?php $editingId = (int) ($editCategory['id_kategori'] ?? 0); ?>
<div class="md-modal" id="categoryEditModal" aria-hidden="true" data-auto-open="<?= $openModal === 'categoryEditModal' && $editCategory !== null ? 'true' : 'false' ?>">
    <section class="md-modal-dialog md-modal-dialog-compact" role="dialog" aria-modal="true" aria-labelledby="categoryEditTitle" tabindex="-1">
        <header class="md-modal-header"><div><span class="md-kicker">PEMBARUAN MASTER DATA</span><h2 id="categoryEditTitle">Edit Kategori</h2><p>Perbarui nama atau deskripsi kategori barang.</p></div><button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button></header>
        <form action="<?= $editingId > 0 ? site_url('admin/kategori/perbarui/' . $editingId) : site_url('admin/kategori') ?>" method="post" class="md-modal-form" data-category-edit-form data-action-base="<?= esc(site_url('admin/kategori/perbarui'), 'attr') ?>">
            <?= csrf_field() ?>
            <?php if ($openModal === 'categoryEditModal' && !empty($errors)): ?><div class="md-alert md-alert-error" role="alert"><ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <div class="md-form-grid category-form-grid">
                <div class="md-field md-field-full"><label for="editCategoryName">Nama kategori *</label><input id="editCategoryName" name="nama_kategori" maxlength="100" minlength="2" required value="<?= esc(old('nama_kategori', $editCategory['nama_kategori'] ?? '')) ?>" data-edit-category-name></div>
                <div class="md-field md-field-full"><label for="editCategoryDescription">Deskripsi</label><textarea id="editCategoryDescription" name="deskripsi" maxlength="255" rows="3" data-edit-category-description><?= esc(old('deskripsi', $editCategory['deskripsi'] ?? '')) ?></textarea></div>
            </div>
            <footer class="md-modal-footer"><button class="md-button md-button-light" type="button" data-modal-close>Batal</button><button class="md-button md-button-primary" type="submit">Simpan Perubahan</button></footer>
        </form>
    </section>
</div>

<!-- POPUP KONFIRMASI HAPUS -->
<div class="md-modal" id="categoryDeleteModal" aria-hidden="true">
    <section class="md-modal-dialog md-modal-dialog-compact" role="dialog" aria-modal="true" aria-labelledby="categoryDeleteTitle" tabindex="-1">
        <header class="md-modal-header"><div><span class="md-kicker">KONFIRMASI PENGHAPUSAN</span><h2 id="categoryDeleteTitle">Hapus Kategori?</h2><p data-category-delete-message>Apakah kamu yakin ingin menghapus kategori ini?</p></div><button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button></header>
        <form action="<?= site_url('admin/kategori') ?>" method="post" class="md-modal-form" data-category-delete-form data-action-base="<?= esc(site_url('admin/kategori/hapus'), 'attr') ?>">
            <?= csrf_field() ?>
            <footer class="md-modal-footer"><button class="md-button md-button-light" type="button" data-modal-close>Batal</button><button class="md-button md-button-danger" type="submit" data-category-delete-submit>Hapus Kategori</button></footer>
        </form>
    </section>
</div>

<?= $this->endSection() ?>
