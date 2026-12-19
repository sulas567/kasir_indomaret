<?php
$currentRole = session()->get('role');
$dashboardPath = $currentRole === 'admin' ? 'admin/dashboard' : 'kasir/dashboard';
$fullName = session()->get('nama_lengkap') ?? 'Pengguna';
$username = session()->get('username') ?? '';
$roleLabel = $roleLabel ?? ($currentRole === 'admin' ? 'Administrator' : 'Kasir');
$pageTitle = $pageTitle ?? 'Dashboard';
$menus = $menus ?? [];
$currentPath = trim(uri_string(), '/');
$menuTargets = [
    'Kelola Perusahaan' => 'admin/perusahaan',
    'Data Cabang' => 'admin/cabang',
    'Manajemen Pengguna' => 'admin/pengguna',
    'Kategori Barang' => 'admin/kategori',
    'Data Produk' => 'admin/produk',
    'Manajemen Stok' => 'admin/stok',
    'Transaksi Penjualan' => $currentRole === 'admin' ? 'admin/transaksi' : 'kasir/transaksi',
    'Riwayat Transaksi' => $currentRole === 'admin' ? 'admin/transaksi/riwayat' : 'kasir/transaksi/riwayat',
    'Laporan Penjualan' => 'admin/laporan',
];
$isDashboardActive = $currentPath === $dashboardPath;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#062B59">
    <title><?= esc($pageTitle) ?> | WEB KASIR INDOMARET</title>
    <script>
    (function () {
        try {
            if (window.innerWidth > 850 && window.localStorage.getItem('wki-sidebar-collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed-pending');
            }
        } catch (error) {
            // Preferensi sidebar bersifat opsional.
        }
    })();
    </script>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/master-data.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/final-pos.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/ui-standard.css?v=20261205-standard-ui')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/indomaret-theme.css?v=20261211-redesign-1')) ?>">
    <script src="<?= esc(base_url('assets/js/app.js?v=20261205-rupiah')) ?>" defer></script>
</head>
<body>
<div class="app-shell">
    <button class="sidebar-backdrop" id="sidebarBackdrop" type="button" aria-label="Tutup menu"></button>

    <aside class="sidebar" id="appSidebar" aria-label="Navigasi utama">
        <a class="brand" href="<?= site_url($dashboardPath) ?>" aria-label="Dashboard WEB KASIR INDOMARET" title="WEB KASIR INDOMARET">
            <span class="brand-word"><span class="brand-red">INDO</span><span class="brand-blue">MARET</span></span>
            <span class="brand-caption">POINT OF SALE SYSTEM</span>
        </a>

        <div class="sidebar-store" title="<?= $currentRole === 'admin' ? 'Akses seluruh cabang' : 'Cabang kasir' ?>">
            <span class="store-indicator"></span>
            <span class="store-copy">
                <strong><?= $currentRole === 'admin' ? 'SEMUA CABANG' : 'CABANG KASIR' ?></strong>
                <small><?= esc(session()->get('kode_cabang') ?? 'Akses administrator') ?></small>
            </span>
        </div>

        <nav class="sidebar-navigation">
            <span class="nav-heading">MENU UTAMA</span>
            <a class="nav-link <?= $isDashboardActive ? 'is-active' : '' ?>" href="<?= site_url($dashboardPath) ?>" title="Dashboard" data-tooltip="Dashboard" aria-label="Dashboard" <?= $isDashboardActive ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon" aria-hidden="true">▦</span>
                <span class="nav-link-label">Dashboard</span>
            </a>

            <?php foreach ($menus as $menu): ?>
                <?php
                    $target = $menuTargets[$menu] ?? null;
                    $isActive = $target !== null && ($currentPath === $target || str_starts_with($currentPath, $target . '/'));
                ?>
                <?php if ($target !== null && ($currentRole === 'admin' || in_array($menu, ['Transaksi Penjualan','Riwayat Transaksi'], true))): ?>
                    <a class="nav-link <?= $isActive ? 'is-active' : '' ?>" href="<?= site_url($target) ?>" title="<?= esc($menu, 'attr') ?>" data-tooltip="<?= esc($menu, 'attr') ?>" aria-label="<?= esc($menu, 'attr') ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon" aria-hidden="true"><?= $menu === 'Kelola Perusahaan' ? '▤' : ($menu === 'Data Cabang' ? '⌂' : ($menu === 'Manajemen Pengguna' ? '♙' : ($menu === 'Data Produk' ? '▣' : ($menu === 'Manajemen Stok' ? '▤' : ($menu === 'Transaksi Penjualan' ? '▣' : ($menu === 'Riwayat Transaksi' ? '◷' : '▦'))) ))) ?></span>
                        <span class="nav-link-label"><?= esc($menu) ?></span>
                    </a>
                <?php else: ?>
                    <div class="nav-link nav-link-disabled" aria-disabled="true" title="<?= esc($menu, 'attr') ?>" data-tooltip="<?= esc($menu, 'attr') ?>" aria-label="<?= esc($menu, 'attr') ?>">
                        <span class="nav-icon" aria-hidden="true">○</span>
                        <span class="nav-link-label"><?= esc($menu) ?></span>
                        <span class="nav-soon">Segera</span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <span class="online-dot"></span>
            <span>
                <strong>Sistem aktif</strong>
                <small>Aplikasi lokal</small>
            </span>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar topbar-accent">
            <div class="topbar-left">
                <button
                    class="menu-toggle"
                    id="sidebarToggle"
                    type="button"
                    aria-label="Ciutkan navigasi"
                    aria-controls="appSidebar"
                    aria-expanded="true"
                    title="Ciutkan atau perluas navigasi"
                >
                    <span></span><span></span><span></span>
                </button>

                <div class="page-heading">
                    <div class="breadcrumb">WEB KASIR <span>/</span> RUANG KERJA</div>
                    <h1><?= esc($pageTitle) ?></h1>
                </div>
            </div>

            <div class="topbar-actions">
                <div class="user-summary">
                    <span class="avatar"><?= esc(strtoupper(substr($fullName, 0, 1))) ?></span>
                    <span class="user-summary-copy">
                        <strong><?= esc($fullName) ?></strong>
                        <small><?= esc($roleLabel) ?><?= $username !== '' ? ' · ' . esc($username) : '' ?></small>
                    </span>
                </div>
                <form action="<?= site_url('logout') ?>" method="post" class="logout-form">
                    <?= csrf_field() ?>
                    <button class="logout-button" type="submit">
                        <span aria-hidden="true">↗</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="page-content">
            <?= $this->renderSection('content') ?>
            <footer class="page-footer">
                <span>WEB KASIR INDOMARET</span>
                <span>APLIKASI SIMULASI AKADEMIK</span>
            </footer>
        </main>
    </div>
</div>
</body>
</html>
