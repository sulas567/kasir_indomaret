<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

$routes->get('/', 'Auth::index');
$routes->get('setup', 'Setup::index');
$routes->post('setup', 'Setup::store');
$routes->get('setup/selesai', 'Setup::success');
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::authenticate');
$routes->post('logout', 'Auth::logout', ['filter' => 'auth']);
$routes->get('dashboard', 'Auth::dashboardRedirect', ['filter' => 'auth']);
$routes->get('admin/dashboard', 'Dashboard::admin', ['filter' => 'role:admin']);
$routes->get('kasir/dashboard', 'Dashboard::kasir', ['filter' => 'role:kasir']);

$routes->group('admin', ['filter' => 'role:admin'], static function (RouteCollection $routes): void {
    $routes->get('perusahaan', 'Perusahaan::index');
    $routes->get('perusahaan/edit', 'Perusahaan::edit');
    $routes->post('perusahaan/update', 'Perusahaan::update');
    $routes->get('cabang', 'Cabang::index');
    $routes->get('cabang/tambah', 'Cabang::create');
    $routes->post('cabang/simpan', 'Cabang::store');
    $routes->get('cabang/ubah/(:segment)', 'Cabang::edit/$1');
    $routes->post('cabang/perbarui/(:segment)', 'Cabang::update/$1');
    $routes->post('cabang/status/(:segment)', 'Cabang::toggleStatus/$1');
    $routes->get('kategori', 'Kategori::index');
    $routes->post('kategori/simpan', 'Kategori::store');
    $routes->post('kategori/perbarui/(:num)', 'Kategori::update/$1');
    $routes->post('kategori/hapus/(:num)', 'Kategori::delete/$1');
    $routes->get('produk', 'Produk::index');
    $routes->post('produk/simpan', 'Produk::store');
    $routes->post('produk/perbarui/(:segment)', 'Produk::update/$1');
    $routes->post('produk/status/(:segment)', 'Produk::toggleStatus/$1');
    $routes->post('produk/kategori-massal', 'Produk::assignCategory');
    $routes->get('stok', 'Stok::index');
    $routes->post('stok/masuk', 'Stok::masuk');
    $routes->post('stok/keluar', 'Stok::keluar');
    $routes->post('stok/penyesuaian', 'Stok::penyesuaian');
    $routes->get('pengguna', 'Users::index');
    $routes->post('pengguna/simpan', 'Users::store');
    $routes->post('pengguna/perbarui/(:num)', 'Users::update/$1');
    $routes->post('pengguna/status/(:num)', 'Users::toggleStatus/$1');
    $routes->get('transaksi', 'Transaksi::index');
    $routes->post('transaksi/simpan', 'Transaksi::store');
    $routes->get('transaksi/riwayat', 'Transaksi::riwayat');
    $routes->get('transaksi/struk/(:segment)', 'Transaksi::struk/$1');
    $routes->get('laporan', 'Laporan::index');
});

$routes->group('kasir', ['filter' => 'role:kasir'], static function (RouteCollection $routes): void {
    $routes->get('transaksi', 'Transaksi::index');
    $routes->post('transaksi/simpan', 'Transaksi::store');
    $routes->get('transaksi/riwayat', 'Transaksi::riwayat');
    $routes->get('transaksi/struk/(:segment)', 'Transaksi::struk/$1');
});
