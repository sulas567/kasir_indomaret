<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
$openModal = $openModal ?? null;
$editProduct = $editProduct ?? null;
$errors = $errors ?? [];
$editingCode = (string) ($editProduct['kode_barang'] ?? '');
?>
<?php if (!empty($success)): ?><div class="md-alert md-alert-success" role="status"><?= esc($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="md-alert md-alert-error" role="alert"><?= esc($error) ?></div><?php endif; ?>

<section class="md-page-intro md-animate-in">
    <div><span class="md-kicker">MASTER DATA BARANG</span><h2>Data Produk</h2><p>Kelola identitas barang, kategori, barcode, harga, dan status produk toko.</p></div>
    <button class="md-button md-button-primary" type="button" data-modal-open="productAddModal"><span aria-hidden="true">＋</span> Tambah Produk</button>
</section>

<section class="md-summary-grid product-summary-grid">
    <article class="md-summary-card"><span class="md-summary-label">TOTAL PRODUK</span><strong><?= number_format($summary['total'], 0, ',', '.') ?></strong><small>Seluruh barang terdaftar</small></article>
    <article class="md-summary-card"><span class="md-summary-label">PRODUK AKTIF</span><strong><?= number_format($summary['active'], 0, ',', '.') ?></strong><small>Dapat dipilih untuk transaksi</small></article>
    <article class="md-summary-card"><span class="md-summary-label">PRODUK NONAKTIF</span><strong><?= number_format($summary['inactive'], 0, ',', '.') ?></strong><small>Tersimpan tetapi tidak aktif</small></article>
    <article class="md-summary-card product-uncategorized-card"><span class="md-summary-label">BELUM DIKATEGORIKAN</span><strong><?= number_format($summary['uncategorized'], 0, ',', '.') ?></strong><small><a href="<?= site_url('admin/produk?kategori=belum') ?>">Lihat produk tanpa kategori</a></small></article>
</section>

<section class="md-card product-list-card md-animate-in">
    <div class="md-card-heading"><div><span class="md-kicker">INVENTARIS MASTER</span><h3>Seluruh Produk</h3></div><span class="md-count"><?= count($products) ?> produk ditampilkan</span></div>
    <form action="<?= site_url('admin/produk') ?>" method="get" class="product-filter-bar">
        <div class="product-filter-field product-search-field"><label for="productSearch">Cari produk</label><input id="productSearch" type="search" name="q" value="<?= esc($query) ?>" placeholder="Kode, barcode, atau nama barang"></div>
        <div class="product-filter-field"><label for="productCategoryFilter">Kategori</label><select id="productCategoryFilter" name="kategori"><option value="">Semua kategori</option><option value="belum" <?= $categoryFilter === 'belum' ? 'selected' : '' ?>>Belum dikategorikan</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_kategori'] ?>" <?= (string) $categoryFilter === (string) $category['id_kategori'] ? 'selected' : '' ?>><?= esc($category['nama_kategori']) ?></option><?php endforeach; ?></select></div>
        <div class="product-filter-field"><label for="productStatusFilter">Status</label><select id="productStatusFilter" name="status"><option value="">Semua status</option><option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="product-filter-actions"><button class="md-button md-button-primary" type="submit">Terapkan</button><a class="md-button md-button-light" href="<?= site_url('admin/produk') ?>">Reset</a></div>
    </form>
    <?php if (empty($products)): ?>
        <div class="md-empty"><span class="md-empty-icon" aria-hidden="true">▣</span><strong><?= ($query !== '' || $categoryFilter !== '' || $statusFilter !== '') ? 'Produk tidak ditemukan' : 'Belum ada produk' ?></strong><p>Tambahkan produk pertama atau ubah filter pencarian.</p><button class="md-button md-button-primary" type="button" data-modal-open="productAddModal">Tambah Produk</button></div>
    <?php else: ?>
        <form action="<?= site_url('admin/produk/kategori-massal') ?>" method="post" class="product-bulk-category-form"><?= csrf_field() ?>
        <div class="product-bulk-toolbar"><div><strong>Atur kategori beberapa produk</strong><small>Pilih produk di tabel, lalu tentukan kategori. Kosongkan pilihan untuk mengembalikan ke Belum Dikategorikan.</small></div><div class="product-bulk-controls"><select name="id_kategori" aria-label="Kategori tujuan"><option value="">Belum Dikategorikan</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_kategori'] ?>"><?= esc($category['nama_kategori']) ?></option><?php endforeach; ?></select><button class="md-button md-button-primary md-button-small" type="submit">Terapkan ke pilihan</button></div></div>
        <div class="md-table-wrap"><table class="md-table product-table"><thead><tr><th><input type="checkbox" aria-label="Pilih semua produk yang ditampilkan" data-select-all-products></th><th>PRODUK</th><th>KATEGORI</th><th>BARCODE</th><th>HARGA MODAL</th><th>HARGA JUAL</th><th>STATUS</th><th class="md-actions-heading">TINDAKAN</th></tr></thead><tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><input type="checkbox" name="kode_barang[]" value="<?= esc($product['kode_barang'], 'attr') ?>" aria-label="Pilih <?= esc($product['nama_barang'], 'attr') ?>" data-product-select></td>
                <td><div class="product-identity"><span class="product-symbol" aria-hidden="true">▣</span><span><strong><?= esc($product['nama_barang']) ?></strong><small><?= esc($product['kode_barang']) ?> · <?= esc($product['satuan']) ?></small></span></div></td>
                <td><span class="product-category-pill <?= empty($product['id_kategori']) ? 'is-uncategorized' : '' ?>"><?= esc($product['nama_kategori'] ?? 'Belum Dikategorikan') ?></span></td>
                <td><span class="product-barcode"><?= esc($product['barcode'] ?: '—') ?></span></td>
                <td><?= $product['harga_modal'] !== null ? 'Rp ' . number_format((float) $product['harga_modal'], 0, ',', '.') : '—' ?></td>
                <td><strong class="product-selling-price">Rp <?= number_format((float) $product['harga_jual'], 0, ',', '.') ?></strong></td>
                <td><span class="md-status-pill <?= $product['status'] === 'aktif' ? 'is-active' : 'is-inactive' ?>"><?= esc(ucfirst($product['status'])) ?></span></td>
                <td class="md-row-actions">
                    <button class="md-button md-button-small md-button-light" type="button" data-modal-open="productEditModal" data-edit-product data-code="<?= esc($product['kode_barang'], 'attr') ?>" data-name="<?= esc($product['nama_barang'], 'attr') ?>" data-category="<?= (int) $product['id_kategori'] ?>" data-barcode="<?= esc($product['barcode'] ?? '', 'attr') ?>" data-cost="<?= esc($product['harga_modal'] ?? '', 'attr') ?>" data-price="<?= esc($product['harga_jual'], 'attr') ?>" data-unit="<?= esc($product['satuan'], 'attr') ?>">Edit</button>
                    <button class="md-button md-button-small <?= $product['status'] === 'aktif' ? 'md-button-danger-light' : 'md-button-primary-light' ?>" type="button" data-modal-open="productStatusModal" data-product-status data-code="<?= esc($product['kode_barang'], 'attr') ?>" data-name="<?= esc($product['nama_barang'], 'attr') ?>" data-status="<?= esc($product['status'], 'attr') ?>"><?= $product['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div></form>
    <?php endif; ?>
</section>
<section class="md-note md-animate-in product-info-note"><strong>Catatan pengelolaan produk</strong><p>Kode barang menjadi identitas utama produk dan tidak dapat diubah setelah disimpan. Produk yang sudah pernah digunakan pada stok atau transaksi tidak dihapus permanen; gunakan status nonaktif agar riwayat tetap aman. Harga modal boleh dikosongkan jika belum tersedia.</p></section>

<!-- POPUP TAMBAH PRODUK -->
<div class="md-modal" id="productAddModal" aria-hidden="true" data-auto-open="<?= $openModal === 'productAddModal' ? 'true' : 'false' ?>"><section class="md-modal-dialog product-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="productAddTitle" tabindex="-1">
<header class="md-modal-header"><div><span class="md-kicker">MASTER DATA BARANG</span><h2 id="productAddTitle">Tambah Produk</h2><p>Masukkan informasi produk sekaligus stok awal pada cabang yang dipilih.</p></div><button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button></header>
<form action="<?= site_url('admin/produk/simpan') ?>" method="post" class="md-modal-form"><?= csrf_field() ?>
<?php if ($openModal === 'productAddModal' && !empty($errors)): ?><div class="md-alert md-alert-error" role="alert"><ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="md-form-grid product-form-grid">
<div class="md-field"><label for="addProductCode">Kode barang otomatis</label><input id="addProductCode" value="<?= esc(old('kode_barang', $nextProductCode)) ?>" readonly><small>Kode dibuat otomatis saat produk disimpan.</small></div>
<div class="md-field"><label for="addProductName">Nama barang *</label><input id="addProductName" name="nama_barang" maxlength="150" minlength="2" required value="<?= esc(old('nama_barang')) ?>" placeholder="Nama produk"></div>
<div class="md-field"><label for="addProductCategory">Kategori</label><select id="addProductCategory" name="id_kategori"><option value="" <?= old('id_kategori') === '' ? 'selected' : '' ?>>Belum Dikategorikan</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_kategori'] ?>" <?= old('id_kategori') == $category['id_kategori'] ? 'selected' : '' ?>><?= esc($category['nama_kategori']) ?></option><?php endforeach; ?></select></div>
<div class="md-field"><label for="addProductBarcode">Barcode</label><input id="addProductBarcode" name="barcode" maxlength="60" value="<?= esc(old('barcode')) ?>" placeholder="Opsional"></div>
<div class="md-field"><label for="addProductCost">Harga modal</label><input id="addProductCost" name="harga_modal" type="number" min="0" step="0.01" value="<?= esc(old('harga_modal')) ?>" placeholder="Opsional"></div>
<div class="md-field"><label for="addProductPrice">Harga jual *</label><input id="addProductPrice" name="harga_jual" type="text" inputmode="numeric" autocomplete="off" data-rupiah-input required value="<?= esc(old('harga_jual')) ?>" placeholder="Contoh: 10.000"><small>Masukkan nominal Rupiah, titik pemisah ribuan akan ditambahkan otomatis.</small></div>
<div class="md-field"><label for="addProductUnit">Satuan *</label><input id="addProductUnit" name="satuan" maxlength="30" required value="<?= esc(old('satuan', 'pcs')) ?>" placeholder="pcs, botol, dus"></div>
<div class="md-field"><label for="addProductBranch">Cabang stok awal *</label><select id="addProductBranch" name="kode_cabang" required><option value="">Pilih cabang</option><?php foreach ($branches as $branch): ?><option value="<?= esc($branch['kode_cabang'], 'attr') ?>" <?= old('kode_cabang') === $branch['kode_cabang'] ? 'selected' : '' ?>><?= esc($branch['nama_cabang']) ?> (<?= esc($branch['kode_cabang']) ?>)</option><?php endforeach; ?></select></div>
<div class="md-field"><label for="addProductStock">Jumlah stok awal *</label><input id="addProductStock" name="stok_awal" type="number" min="0" step="1" required value="<?= esc(old('stok_awal', '0')) ?>" placeholder="Contoh: 100"><small>Isi 0 jika produk belum memiliki persediaan.</small></div>
<div class="md-field"><label for="addProductMinStock">Batas stok minimum *</label><input id="addProductMinStock" name="stok_minimum" type="number" min="0" step="1" required value="<?= esc(old('stok_minimum', '5')) ?>"><small>Untuk peringatan ketika stok menipis.</small></div>
</div><footer class="md-modal-footer"><button class="md-button md-button-light" type="button" data-modal-close>Batal</button><button class="md-button md-button-primary" type="submit">Simpan Produk & Stok</button></footer></form></section></div>

<!-- POPUP EDIT PRODUK -->
<div class="md-modal" id="productEditModal" aria-hidden="true" data-auto-open="<?= $openModal === 'productEditModal' && $editProduct !== null ? 'true' : 'false' ?>"><section class="md-modal-dialog product-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="productEditTitle" tabindex="-1">
<header class="md-modal-header"><div><span class="md-kicker">PEMBARUAN MASTER DATA</span><h2 id="productEditTitle">Edit Produk</h2><p>Perbarui detail barang. Kode barang tetap.</p></div><button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button></header>
<form action="<?= $editingCode !== '' ? site_url('admin/produk/perbarui/' . rawurlencode($editingCode)) : site_url('admin/produk') ?>" method="post" class="md-modal-form" data-product-edit-form data-action-base="<?= esc(site_url('admin/produk/perbarui'), 'attr') ?>"><?= csrf_field() ?>
<?php if ($openModal === 'productEditModal' && !empty($errors)): ?><div class="md-alert md-alert-error" role="alert"><ul><?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="md-form-grid product-form-grid">
<div class="md-field"><label for="editProductCode">Kode barang</label><input id="editProductCode" value="<?= esc(old('kode_barang', $editProduct['kode_barang'] ?? '')) ?>" disabled><small>Kode barang tidak dapat diubah.</small></div>
<div class="md-field"><label for="editProductName">Nama barang *</label><input id="editProductName" name="nama_barang" maxlength="150" minlength="2" required value="<?= esc(old('nama_barang', $editProduct['nama_barang'] ?? '')) ?>" data-edit-product-name></div>
<div class="md-field"><label for="editProductCategory">Kategori</label><select id="editProductCategory" name="id_kategori" data-edit-product-category><option value="" <?= (string) old('id_kategori', $editProduct['id_kategori'] ?? '') === '' ? 'selected' : '' ?>>Belum Dikategorikan</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id_kategori'] ?>" <?= (string) old('id_kategori', $editProduct['id_kategori'] ?? '') === (string) $category['id_kategori'] ? 'selected' : '' ?>><?= esc($category['nama_kategori']) ?></option><?php endforeach; ?></select></div>
<div class="md-field"><label for="editProductBarcode">Barcode</label><input id="editProductBarcode" name="barcode" maxlength="60" value="<?= esc(old('barcode', $editProduct['barcode'] ?? '')) ?>" data-edit-product-barcode></div>
<div class="md-field"><label for="editProductCost">Harga modal</label><input id="editProductCost" name="harga_modal" type="number" min="0" step="0.01" value="<?= esc(old('harga_modal', $editProduct['harga_modal'] ?? '')) ?>" data-edit-product-cost></div>
<div class="md-field"><label for="editProductPrice">Harga jual *</label><input id="editProductPrice" name="harga_jual" type="text" inputmode="numeric" autocomplete="off" data-rupiah-input data-edit-product-price required value="<?= esc(old('harga_jual', $editProduct['harga_jual'] ?? '')) ?>" placeholder="Contoh: 10.000"><small>Format otomatis Rupiah, contoh 10.000.</small></div>
<div class="md-field"><label for="editProductUnit">Satuan *</label><input id="editProductUnit" name="satuan" maxlength="30" required value="<?= esc(old('satuan', $editProduct['satuan'] ?? 'pcs')) ?>" data-edit-product-unit></div>
</div><footer class="md-modal-footer"><button class="md-button md-button-light" type="button" data-modal-close>Batal</button><button class="md-button md-button-primary" type="submit">Simpan Perubahan</button></footer></form></section></div>

<!-- POPUP STATUS PRODUK -->
<div class="md-modal" id="productStatusModal" aria-hidden="true"><section class="md-modal-dialog md-modal-dialog-compact" role="dialog" aria-modal="true" aria-labelledby="productStatusTitle" tabindex="-1"><header class="md-modal-header"><div><span class="md-kicker">KONFIRMASI STATUS</span><h2 id="productStatusTitle">Ubah Status Produk?</h2><p data-product-status-message></p></div><button class="md-modal-close" type="button" data-modal-close aria-label="Tutup dialog">×</button></header><form action="<?= site_url('admin/produk') ?>" method="post" class="md-modal-form" data-product-status-form data-action-base="<?= esc(site_url('admin/produk/status'), 'attr') ?>"><?= csrf_field() ?><footer class="md-modal-footer"><button class="md-button md-button-light" type="button" data-modal-close>Batal</button><button class="md-button md-button-primary" type="submit" data-product-status-submit>Ya, Ubah Status</button></footer></form></section></div>
<?= $this->endSection() ?>
