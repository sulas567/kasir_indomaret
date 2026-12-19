# 🏪 WEB KASIR INDOMARET

Aplikasi web kasir dan manajemen toko berbasis **CodeIgniter 4** dan **MySQL**. Aplikasi ini dikembangkan untuk membantu proses pengelolaan toko, mulai dari manajemen produk, persediaan barang, transaksi penjualan, hingga laporan penjualan.

> **Catatan:** Proyek ini dibuat untuk keperluan pembelajaran dan simulasi akademik. Proyek ini bukan aplikasi resmi dan tidak berafiliasi dengan Indomaret maupun PT Indomarco Prismatama.

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.7.6-EF4223?logo=codeigniter&logoColor=white)
![MySQL](https://img.shields.io/badge/Database-MySQL-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green.svg)

---

## 📑 Daftar Isi

- [Tentang Proyek](#-tentang-proyek)
- [Fitur Aplikasi](#-fitur-aplikasi)
- [Teknologi](#-teknologi-yang-digunakan)
- [Persyaratan Sistem](#-persyaratan-sistem)
- [Struktur Proyek](#-struktur-proyek)
- [Instalasi](#-instalasi-dan-konfigurasi)
- [Menjalankan Aplikasi](#-menjalankan-aplikasi)
- [Hak Akses Pengguna](#-hak-akses-pengguna)
- [Struktur Database](#-struktur-database)
- [Keamanan](#-catatan-keamanan)
- [Lisensi](#-lisensi)

---

## 📌 Tentang Proyek

**WEB KASIR INDOMARET** merupakan aplikasi berbasis web yang dikembangkan untuk menyimulasikan aktivitas operasional toko.

Aplikasi ini menyediakan fasilitas pengelolaan data perusahaan, cabang, produk, kategori, stok, pengguna, transaksi penjualan, serta laporan.

Sistem memiliki dua jenis pengguna utama, yaitu Administrator dan Kasir, dengan hak akses yang disesuaikan berdasarkan perannya.

## ✨ Fitur Aplikasi

### 👨‍💼 Administrator

- Dashboard administrator.
- Pengelolaan profil perusahaan.
- Pengelolaan data cabang atau toko.
- Pengelolaan kategori produk.
- Pengelolaan data produk.
- Pengaturan status produk aktif dan nonaktif.
- Pengelolaan persediaan barang.
- Pencatatan stok masuk dan stok keluar.
- Penyesuaian stok.
- Pengelolaan akun dan hak akses pengguna.
- Pengelolaan transaksi penjualan.
- Melihat riwayat transaksi.
- Melihat dan mencetak struk transaksi.
- Melihat laporan penjualan.

### 🧾 Kasir

- Dashboard kasir.
- Melakukan transaksi penjualan.
- Mengelola barang dalam transaksi.
- Menyelesaikan transaksi penjualan.
- Melihat riwayat transaksi.
- Melihat dan mencetak struk transaksi.

## 💻 Teknologi yang Digunakan

| Teknologi | Keterangan |
|---|---|
| PHP | Bahasa pemrograman backend |
| CodeIgniter 4 | Framework aplikasi web |
| MySQL | Sistem manajemen database |
| Composer | Manajemen dependensi PHP |
| HTML | Struktur halaman web |
| CSS | Tampilan antarmuka |
| JavaScript | Interaksi halaman web |
| Git & GitHub | Version control dan penyimpanan source code |

## ⚙️ Persyaratan Sistem

Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:

- PHP 8.2 atau lebih baru.
- Composer.
- MySQL Server.
- MySQL Workbench (opsional).
- Web browser.
- Ekstensi PHP yang diperlukan CodeIgniter 4, seperti `intl`, `mbstring`, `mysqli`, dan `curl`.

Periksa instalasi PHP dan Composer melalui terminal:

```bash
php -v
composer --version
