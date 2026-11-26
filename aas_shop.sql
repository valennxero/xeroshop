-- =====================================================================
-- Database: aas_shop  (UAS - Web Penjualan & Pembelian, OWASP Top 10) 
-- Target  : MySQL / MariaDB (XAMPP), utf8mb4, InnoDB
-- Import  : phpMyAdmin > Import, atau: mysql -u root < aas_shop.sql
-- =====================================================================

DROP DATABASE IF EXISTS aas_shop;
CREATE DATABASE aas_shop
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE aas_shop;

-- ---------------------------------------------------------------------
-- 1. ROLES & USERS
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id_role   TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nama_role VARCHAR(20) NOT NULL UNIQUE          -- administrator | pegawai | customer
) ENGINE=InnoDB;

CREATE TABLE users (
  id_user       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_role       TINYINT UNSIGNED NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,           -- hasil password_hash(), BUKAN plaintext
  no_hp         VARCHAR(20)  NULL,
  alamat        TEXT         NULL,
  foto_profil   VARCHAR(255) NULL,               -- nama file acak hasil upload
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (id_role) REFERENCES roles(id_role)
) ENGINE=InnoDB;

-- Pembatasan percobaan login (brute force, A07 Authentication Failures)
CREATE TABLE login_attempts (
  id_attempt   BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  email        VARCHAR(150) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  success      TINYINT(1)   NOT NULL DEFAULT 0,
  attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_email (email, attempted_at),
  INDEX idx_attempt_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

-- Audit log (A09 Security Logging & Alerting Failures)
CREATE TABLE audit_log (
  id_log     BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_user    INT UNSIGNED NULL,
  aksi       VARCHAR(60)  NOT NULL,              -- LOGIN, LOGOUT, CREATE_BARANG, DELETE_USER, ...
  detail     VARCHAR(255) NULL,
  ip_address VARCHAR(45)  NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_user (id_user),
  INDEX idx_log_aksi (aksi, created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. MASTER DATA: KATEGORI, SUPPLIER, BARANG
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
  id_kategori   INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL UNIQUE,
  deskripsi     VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE supplier (
  id_supplier   INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  nama_supplier VARCHAR(120) NOT NULL,
  no_hp         VARCHAR(20)  NULL,
  alamat        TEXT         NULL
) ENGINE=InnoDB;

CREATE TABLE barang (
  id_barang    INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_kategori  INT UNSIGNED NOT NULL,
  kode_barang  VARCHAR(30)  NOT NULL UNIQUE,
  nama_barang  VARCHAR(150) NOT NULL,
  deskripsi    TEXT         NULL,
  harga_beli   DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (harga_beli >= 0),
  harga_jual   DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (harga_jual >= 0),
  stok         INT          NOT NULL DEFAULT 0 CHECK (stok >= 0),
  gambar       VARCHAR(255) NULL,                -- nama file acak hasil upload
  is_active    TINYINT(1)   NOT NULL DEFAULT 1,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_barang_nama (nama_barang),
  CONSTRAINT fk_barang_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. PEMESANAN (PO dari customer)
--    status: menunggu -> disetujui -> selesai | ditolak | dibatalkan
-- ---------------------------------------------------------------------
CREATE TABLE pemesanan (
  id_pemesanan  INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  no_pemesanan  VARCHAR(30)  NOT NULL UNIQUE,    -- contoh: PO-20261201-0001
  id_customer   INT UNSIGNED NOT NULL,
  tanggal       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status        ENUM('menunggu','disetujui','ditolak','dibatalkan','selesai')
                NOT NULL DEFAULT 'menunggu',
  alamat_kirim  TEXT         NOT NULL,
  catatan       VARCHAR(255) NULL,
  total         DECIMAL(14,2) NOT NULL DEFAULT 0, -- dihitung SERVER, bukan dari form
  INDEX idx_pemesanan_customer (id_customer),
  CONSTRAINT fk_pemesanan_customer FOREIGN KEY (id_customer) REFERENCES users(id_user)
) ENGINE=InnoDB;

CREATE TABLE detail_pemesanan (
  id_detail     INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_pemesanan  INT UNSIGNED NOT NULL,
  id_barang     INT UNSIGNED NOT NULL,
  jumlah        INT          NOT NULL CHECK (jumlah > 0),
  harga_satuan  DECIMAL(12,2) NOT NULL,          -- snapshot harga saat order
  subtotal      DECIMAL(14,2) NOT NULL,
  CONSTRAINT fk_dp_pemesanan FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON DELETE CASCADE,
  CONSTRAINT fk_dp_barang    FOREIGN KEY (id_barang)    REFERENCES barang(id_barang)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PENJUALAN (transaksi penjualan, dari PO atau langsung oleh pegawai)
--    status: belum_bayar -> dibayar | batal
-- ---------------------------------------------------------------------
CREATE TABLE penjualan (
  id_penjualan  INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  no_faktur     VARCHAR(30)  NOT NULL UNIQUE,    -- contoh: INV-20261201-0001
  id_pemesanan  INT UNSIGNED NULL,               -- NULL = penjualan langsung
  id_customer   INT UNSIGNED NOT NULL,
  id_pegawai    INT UNSIGNED NULL,               -- pegawai yang memproses
  tanggal       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status        ENUM('belum_bayar','dibayar','batal') NOT NULL DEFAULT 'belum_bayar',
  total         DECIMAL(14,2) NOT NULL DEFAULT 0,
  INDEX idx_penjualan_tanggal (tanggal),
  INDEX idx_penjualan_customer (id_customer),
  CONSTRAINT fk_penjualan_pemesanan FOREIGN KEY (id_pemesanan) REFERENCES pemesanan(id_pemesanan) ON DELETE SET NULL,
  CONSTRAINT fk_penjualan_customer  FOREIGN KEY (id_customer)  REFERENCES users(id_user),
  CONSTRAINT fk_penjualan_pegawai   FOREIGN KEY (id_pegawai)   REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detail_penjualan (
  id_detail     INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_penjualan  INT UNSIGNED NOT NULL,
  id_barang     INT UNSIGNED NOT NULL,
  jumlah        INT          NOT NULL CHECK (jumlah > 0),
  harga_satuan  DECIMAL(12,2) NOT NULL,
  subtotal      DECIMAL(14,2) NOT NULL,
  CONSTRAINT fk_dj_penjualan FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE CASCADE,
  CONSTRAINT fk_dj_barang    FOREIGN KEY (id_barang)    REFERENCES barang(id_barang)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. PEMBAYARAN (untuk penjualan)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_penjualan  INT UNSIGNED NOT NULL,
  metode        ENUM('transfer','tunai','e_wallet') NOT NULL,
  jumlah_bayar  DECIMAL(14,2) NOT NULL CHECK (jumlah_bayar > 0),
  bukti_bayar   VARCHAR(255) NULL,               -- file bukti transfer (upload)
  status        ENUM('menunggu_verifikasi','diterima','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  tanggal_bayar DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_verifikator INT UNSIGNED NULL,              -- pegawai/admin yang memverifikasi
  CONSTRAINT fk_bayar_penjualan   FOREIGN KEY (id_penjualan)   REFERENCES penjualan(id_penjualan),
  CONSTRAINT fk_bayar_verifikator FOREIGN KEY (id_verifikator) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. PEMBELIAN (restock barang dari supplier, menambah stok)
-- ---------------------------------------------------------------------
CREATE TABLE pembelian (
  id_pembelian INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  no_pembelian VARCHAR(30)  NOT NULL UNIQUE,     -- contoh: PB-20261201-0001
  id_supplier  INT UNSIGNED NOT NULL,
  id_pegawai   INT UNSIGNED NULL,
  tanggal      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total        DECIMAL(14,2) NOT NULL DEFAULT 0,
  catatan      VARCHAR(255) NULL,
  CONSTRAINT fk_pembelian_supplier FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier),
  CONSTRAINT fk_pembelian_pegawai  FOREIGN KEY (id_pegawai)  REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detail_pembelian (
  id_detail    INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  id_pembelian INT UNSIGNED NOT NULL,
  id_barang    INT UNSIGNED NOT NULL,
  jumlah       INT          NOT NULL CHECK (jumlah > 0),
  harga_beli   DECIMAL(12,2) NOT NULL,
  subtotal     DECIMAL(14,2) NOT NULL,
  CONSTRAINT fk_dpb_pembelian FOREIGN KEY (id_pembelian) REFERENCES pembelian(id_pembelian) ON DELETE CASCADE,
  CONSTRAINT fk_dpb_barang    FOREIGN KEY (id_barang)    REFERENCES barang(id_barang)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. VIEW untuk laporan penjualan (dipakai halaman cetak PDF)
-- ---------------------------------------------------------------------
CREATE VIEW v_laporan_penjualan AS
SELECT p.id_penjualan, p.no_faktur, p.tanggal, p.status, p.total,
       c.nama AS customer, pg.nama AS pegawai
FROM penjualan p
JOIN users c        ON c.id_user  = p.id_customer
LEFT JOIN users pg  ON pg.id_user = p.id_pegawai;

-- =====================================================================
-- SEED DATA (hanya untuk development / demo)
-- Password awal (GANTI setelah demo):
--   admin@toko.test    -> Admin#2026
--   pegawai@toko.test  -> Pegawai#2026
--   customer@toko.test -> Customer#2026
-- =====================================================================
INSERT INTO roles (nama_role) VALUES ('administrator'), ('pegawai'), ('customer');

INSERT INTO users (id_role, nama, email, password_hash) VALUES
(1, 'Administrator', 'admin@toko.test',    '$2y$10$.kl5Yhj3GV2AOdVEyN7uSOzIRVx7fUnkHRNbZGkvG2vUg1ncqULJS'),
(2, 'Pegawai Toko',  'pegawai@toko.test',  '$2y$10$ukFvYnxQ9pSYBWpbk7QVhuGTKQ1Cvbl/Xw4O7HEuoqPn8riS6BYO6'),
(3, 'Customer Uji',  'customer@toko.test', '$2y$10$QlKOLpv6cyddtkTVp3v.Au.eCatMBojvkh7HdOpGQxBDjRSKi9dgC');

INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Elektronik', 'Perangkat elektronik dan aksesori'),
('Fashion',    'Pakaian dan aksesori'),
('Alat Tulis', 'Perlengkapan kantor dan sekolah');

INSERT INTO supplier (nama_supplier, no_hp, alamat) VALUES
('PT Sumber Makmur', '081200000001', 'Surabaya'),
('CV Jaya Abadi',    '081200000002', 'Sidoarjo');

INSERT INTO barang (id_kategori, kode_barang, nama_barang, deskripsi, harga_beli, harga_jual, stok) VALUES
(1, 'ELK-001', 'Mouse Wireless',     'Mouse nirkabel 2.4GHz', 60000, 85000, 50),
(1, 'ELK-002', 'Keyboard Mekanik',   'Keyboard mekanik blue switch', 250000, 350000, 20),
(2, 'FSH-001', 'Kaos Polos Hitam',   'Katun combed 30s', 40000, 65000, 100),
(3, 'ATK-001', 'Buku Tulis A5',      'Isi 40 lembar', 3000, 5000, 200);
