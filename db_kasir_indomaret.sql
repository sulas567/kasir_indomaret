-- =============================================================
-- DATABASE WEB KASIR INDOMARET (SIMULASI AKADEMIK)
-- Referensi normalisasi: sheet 3NF pada _Basis_Data_Struk_Indomaret.xlsx
-- Teknologi: MySQL / MySQL Workbench
-- Catatan: Skrip ini TIDAK menghapus database atau data yang sudah ada.
-- =============================================================

CREATE DATABASE IF NOT EXISTS db_kasir_indomaret
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_kasir_indomaret;

-- -------------------------------------------------------------
-- 1. PERUSAHAAN
-- Berdasarkan entitas Tabel Perusahaan pada sheet 3NF.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS perusahaan (
    npwp              VARCHAR(30)  NOT NULL,
    nama_perusahaan   VARCHAR(150) NOT NULL,
    gedung            VARCHAR(150) NULL,
    alamat_pusat      VARCHAR(255) NULL,
    layanan_sms_wa    VARCHAR(30)  NULL,
    layanan_telp      VARCHAR(30)  NULL,
    email_konsumen    VARCHAR(120) NULL,
    website           VARCHAR(150) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (npwp)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 2. ALAMAT TOKO
-- Dipisahkan dari cabang agar mengikuti struktur 3NF Excel.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS alamat_toko (
    id_alamat  VARCHAR(20)  NOT NULL,
    jalan      VARCHAR(200) NOT NULL,
    kecamatan  VARCHAR(100) NULL,
    kota       VARCHAR(100) NULL,
    kode_pos   VARCHAR(10)  NULL,
    PRIMARY KEY (id_alamat)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 3. CABANG / TOKO
-- Berasal dari entitas Tabel Toko pada sheet 3NF.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cabang (
    kode_cabang     VARCHAR(20)  NOT NULL,
    npwp            VARCHAR(30)  NOT NULL,
    id_alamat       VARCHAR(20)  NOT NULL,
    nama_cabang     VARCHAR(100) NOT NULL,
    no_telepon      VARCHAR(30)  NULL,
    status          ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (kode_cabang),
    KEY idx_cabang_npwp (npwp),
    KEY idx_cabang_alamat (id_alamat),
    CONSTRAINT fk_cabang_perusahaan
      FOREIGN KEY (npwp) REFERENCES perusahaan(npwp)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_cabang_alamat
      FOREIGN KEY (id_alamat) REFERENCES alamat_toko(id_alamat)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 4. KATEGORI
-- Tabel tambahan untuk pengelompokan produk di aplikasi.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori (
    id_kategori    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_kategori  VARCHAR(100) NOT NULL,
    deskripsi      VARCHAR(255) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_kategori),
    UNIQUE KEY uq_kategori_nama (nama_kategori)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 5. USERS
-- Menggabungkan entitas Kasir dari Excel dengan akun Admin.
-- Password disimpan sebagai HASH dari aplikasi CodeIgniter 4.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id_user        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_user      VARCHAR(20)  NOT NULL,
    nama_lengkap   VARCHAR(120) NOT NULL,
    username       VARCHAR(50)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('admin', 'kasir') NOT NULL,
    kode_cabang    VARCHAR(20)  NULL,
    status         ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_users_kode (kode_user),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_cabang (kode_cabang),
    CONSTRAINT fk_users_cabang
      FOREIGN KEY (kode_cabang) REFERENCES cabang(kode_cabang)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 6. PRODUK / BARANG
-- Berdasarkan entitas Tabel Barang pada sheet 3NF.
-- harga_modal dibuat NULL karena tidak tersedia pada Excel sumber.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS produk (
    kode_barang    VARCHAR(30)  NOT NULL,
    id_kategori    INT UNSIGNED NULL,
    barcode        VARCHAR(60)  NULL,
    nama_barang    VARCHAR(150) NOT NULL,
    harga_modal    DECIMAL(15,2) NULL,
    harga_jual     DECIMAL(15,2) NOT NULL,
    satuan         VARCHAR(30) NOT NULL DEFAULT 'pcs',
    status         ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (kode_barang),
    UNIQUE KEY uq_produk_barcode (barcode),
    KEY idx_produk_kategori (id_kategori),
    KEY idx_produk_nama (nama_barang),
    CONSTRAINT fk_produk_kategori
      FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 7. STOK
-- Tabel tambahan: jumlah stok disimpan per produk per cabang.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS stok (
    id_stok        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode_cabang    VARCHAR(20) NOT NULL,
    kode_barang    VARCHAR(30) NOT NULL,
    jumlah_stok    INT UNSIGNED NOT NULL DEFAULT 0,
    stok_minimum   INT UNSIGNED NOT NULL DEFAULT 5,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_stok),
    UNIQUE KEY uq_stok_cabang_barang (kode_cabang, kode_barang),
    CONSTRAINT fk_stok_cabang
      FOREIGN KEY (kode_cabang) REFERENCES cabang(kode_cabang)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stok_produk
      FOREIGN KEY (kode_barang) REFERENCES produk(kode_barang)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;


-- Riwayat perubahan persediaan (stok awal, masuk, keluar, penyesuaian).
CREATE TABLE IF NOT EXISTS riwayat_stok (
 id_riwayat BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 kode_cabang VARCHAR(20) NOT NULL,
 kode_barang VARCHAR(30) NOT NULL,
 jenis_perubahan ENUM('stok_awal','masuk','keluar','penyesuaian') NOT NULL,
 jumlah_perubahan INT NOT NULL,
 stok_sebelum INT UNSIGNED NOT NULL,
 stok_sesudah INT UNSIGNED NOT NULL,
 keterangan VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id_riwayat), KEY idx_riwayat_cabang_tanggal (kode_cabang, created_at), KEY idx_riwayat_barang (kode_barang),
 CONSTRAINT fk_riwayat_stok_cabang FOREIGN KEY (kode_cabang) REFERENCES cabang(kode_cabang) ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_riwayat_stok_produk FOREIGN KEY (kode_barang) REFERENCES produk(kode_barang) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 8. TRANSAKSI HEADER
-- Berdasarkan entitas Transaksi Header pada sheet 3NF.
-- DPP dan PPN boleh NULL sampai rumus pajaknya dipastikan.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS transaksi (
    no_transaksi    VARCHAR(60) NOT NULL,
    kode_cabang     VARCHAR(20) NOT NULL,
    id_user         BIGINT UNSIGNED NOT NULL,
    tanggal_waktu   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_belanja   DECIMAL(15,2) NOT NULL DEFAULT 0,
    dpp             DECIMAL(15,2) NULL,
    ppn             DECIMAL(15,2) NULL,
    status          ENUM('selesai', 'batal') NOT NULL DEFAULT 'selesai',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (no_transaksi),
    KEY idx_transaksi_cabang_tanggal (kode_cabang, tanggal_waktu),
    KEY idx_transaksi_user (id_user),
    CONSTRAINT fk_transaksi_cabang
      FOREIGN KEY (kode_cabang) REFERENCES cabang(kode_cabang)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transaksi_user
      FOREIGN KEY (id_user) REFERENCES users(id_user)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 9. DETAIL TRANSAKSI
-- Harga satuan disimpan sebagai snapshot saat transaksi dilakukan.
-- voucher adalah nilai potongan untuk baris barang tersebut.
-- subtotal = (qty x harga_satuan) - voucher.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id_detail       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    no_transaksi    VARCHAR(60) NOT NULL,
    kode_barang     VARCHAR(30) NOT NULL,
    qty             INT UNSIGNED NOT NULL,
    harga_satuan    DECIMAL(15,2) NOT NULL,
    voucher         DECIMAL(15,2) NOT NULL DEFAULT 0,
    subtotal        DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (id_detail),
    KEY idx_detail_transaksi (no_transaksi),
    KEY idx_detail_barang (kode_barang),
    CONSTRAINT fk_detail_transaksi_header
      FOREIGN KEY (no_transaksi) REFERENCES transaksi(no_transaksi)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_detail_produk
      FOREIGN KEY (kode_barang) REFERENCES produk(kode_barang)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -------------------------------------------------------------
-- 10. PEMBAYARAN
-- Berdasarkan entitas Tabel Pembayaran pada sheet 3NF.
-- Satu transaksi sederhana memiliki satu catatan pembayaran.
-- Untuk non-tunai: nominal_dibayar = total_belanja, kembalian = 0.
-- -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pembayaran (
    id_pembayaran   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    no_transaksi    VARCHAR(60) NOT NULL,
    metode          ENUM('TUNAI', 'QRIS', 'DEBIT', 'TRANSFER') NOT NULL,
    nominal_dibayar DECIMAL(15,2) NOT NULL,
    kembalian       DECIMAL(15,2) NOT NULL DEFAULT 0,
    tanggal_bayar   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status          ENUM('berhasil', 'gagal', 'dibatalkan') NOT NULL DEFAULT 'berhasil',
    PRIMARY KEY (id_pembayaran),
    UNIQUE KEY uq_pembayaran_transaksi (no_transaksi),
    CONSTRAINT fk_pembayaran_transaksi
      FOREIGN KEY (no_transaksi) REFERENCES transaksi(no_transaksi)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================================
-- DATA AWAL BERDASARKAN FILE EXCEL DAN FOTO STRUK
-- =============================================================

-- Perusahaan dan informasi layanan konsumen dari data sumber.
INSERT INTO perusahaan
(npwp, nama_perusahaan, gedung, alamat_pusat,
 layanan_sms_wa, layanan_telp, email_konsumen, website)
VALUES
('001.337.994.6-092.000',
 'PT INDOMARCO PRISMATAMA',
 'GEDUNG MENARA INDOMARET',
 'BOULEVARD PANTAI INDAH KAPUK, JAKARTA UTARA',
 '0811.1500.280',
 '1500280',
 'KONTAK@INDOMARET.CO.ID',
 'KLIKINDOMARET')
ON DUPLICATE KEY UPDATE
 nama_perusahaan = VALUES(nama_perusahaan),
 gedung = VALUES(gedung),
 alamat_pusat = VALUES(alamat_pusat),
 layanan_sms_wa = VALUES(layanan_sms_wa),
 layanan_telp = VALUES(layanan_telp),
 email_konsumen = VALUES(email_konsumen),
 website = VALUES(website);

-- Alamat toko KOYA dari sheet 3NF.
INSERT INTO alamat_toko
(id_alamat, jalan, kecamatan, kota, kode_pos)
VALUES
('ALM01', 'JL. POROS JAYAPURA', 'KEC. KOYA TENGAH', 'KOTA JAYAPURA', '99313')
ON DUPLICATE KEY UPDATE
 jalan = VALUES(jalan),
 kecamatan = VALUES(kecamatan),
 kota = VALUES(kota),
 kode_pos = VALUES(kode_pos);

-- Cabang KOYA sesuai kode toko pada sheet 3NF.
INSERT INTO cabang
(kode_cabang, npwp, id_alamat, nama_cabang, status)
VALUES
('TKO01', '001.337.994.6-092.000', 'ALM01', 'KOYA', 'aktif')
ON DUPLICATE KEY UPDATE
 npwp = VALUES(npwp),
 id_alamat = VALUES(id_alamat),
 nama_cabang = VALUES(nama_cabang),
 status = VALUES(status);

-- Kategori tambahan untuk kebutuhan aplikasi; dapat diedit admin.
INSERT INTO kategori (id_kategori, nama_kategori, deskripsi)
VALUES
(1, 'Makanan', 'Makanan dan mi instan'),
(2, 'Minuman', 'Air mineral dan minuman'),
(3, 'Perawatan', 'Produk perawatan diri'),
(4, 'Kebutuhan Rumah Tangga', 'Produk kebutuhan rumah tangga')
ON DUPLICATE KEY UPDATE
 nama_kategori = VALUES(nama_kategori),
 deskripsi = VALUES(deskripsi);

-- Produk dan harga jual berdasarkan sheet 3NF.
-- Barcode dan harga modal dikosongkan karena tidak tersedia di sumber.
INSERT INTO produk
(kode_barang, id_kategori, barcode, nama_barang, harga_modal, harga_jual, satuan, status)
VALUES
('BRG01', 3, NULL, 'ELECTION KAPAS 50GR', NULL, 13400, 'pcs', 'aktif'),
('BRG02', 1, NULL, 'SEDAAP MIE AYM KR 88', NULL, 3400, 'pcs', 'aktif'),
('BRG03', 1, NULL, 'INDOMI SOTO MIE 70GR', NULL, 3100, 'pcs', 'aktif'),
('BRG04', 1, NULL, 'INDOMI KARI AYAM 72G', NULL, 3500, 'pcs', 'aktif')
ON DUPLICATE KEY UPDATE
 id_kategori = VALUES(id_kategori),
 nama_barang = VALUES(nama_barang),
 harga_jual = VALUES(harga_jual),
 satuan = VALUES(satuan),
 status = VALUES(status);

-- Buat catatan stok awal bernilai 0 untuk seluruh kombinasi
-- cabang dan produk yang sudah terdaftar. Admin dapat mengisi stoknya.
INSERT IGNORE INTO stok (kode_cabang, kode_barang, jumlah_stok, stok_minimum)
SELECT c.kode_cabang, p.kode_barang, 0, 5
FROM cabang c
CROSS JOIN produk p;

-- =============================================================
-- PEMERIKSAAN HASIL PEMBUATAN DATABASE
-- =============================================================
SHOW TABLES;

SELECT * FROM perusahaan;
SELECT * FROM alamat_toko;
SELECT * FROM cabang;
SELECT * FROM kategori;
SELECT * FROM produk;

SELECT
    c.kode_cabang,
    c.nama_cabang,
    p.kode_barang,
    p.nama_barang,
    s.jumlah_stok,
    s.stok_minimum
FROM stok s
JOIN cabang c ON c.kode_cabang = s.kode_cabang
JOIN produk p ON p.kode_barang = s.kode_barang
ORDER BY c.kode_cabang, p.kode_barang;

-- Catatan penting:
-- 1. Akun admin/kasir dibuat melalui CodeIgniter 4 agar password di-hash.
-- 2. Data cabang KOYA dan empat produk di atas berasal dari file Excel.
-- 3. Stok awal 0 adalah nilai awal sistem, bukan angka dari struk.
-- 4. DPP dan PPN belum dihitung otomatis karena angka contoh pada struk
--    perlu dikonfirmasi terlebih dahulu.
-- 5. Penambahan cabang berikutnya dilakukan lewat aplikasi admin.
