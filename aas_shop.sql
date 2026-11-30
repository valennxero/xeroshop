-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 05:37 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `aas_shop`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id_log` bigint(20) UNSIGNED NOT NULL,
  `id_user` int(10) UNSIGNED DEFAULT NULL,
  `aksi` varchar(60) NOT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id_log`, `id_user`, `aksi`, `detail`, `ip_address`, `created_at`) VALUES
(1, 1, 'LOGIN_FAIL', 'admin@toko.test', '127.0.0.1', '2026-11-26 17:43:13'),
(2, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 17:43:22'),
(3, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 17:43:41'),
(4, 2, 'LOGIN_OK', 'pegawai@toko.test', '127.0.0.1', '2026-11-26 17:44:15'),
(5, 2, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 17:44:34'),
(6, 3, 'LOGIN_OK', 'customer@toko.test', '127.0.0.1', '2026-11-26 17:44:54'),
(7, 3, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 17:46:09'),
(8, 4, 'REGISTER', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:46:55'),
(9, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:47:39'),
(10, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 17:48:18'),
(11, 4, 'LOGIN_FAIL', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:48:30'),
(12, 4, 'LOGIN_FAIL', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:48:35'),
(13, 4, 'LOGIN_FAIL', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:48:39'),
(14, 4, 'LOGIN_FAIL', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:48:43'),
(15, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 17:48:49'),
(16, NULL, 'LOGIN_FAIL', 'admin@mail.test', '127.0.0.1', '2026-11-26 18:34:34'),
(17, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 18:35:00'),
(18, 1, 'CREATE_BARANG', 'id=5 NYK06', '127.0.0.1', '2026-11-26 18:37:24'),
(19, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 18:38:45'),
(20, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 18:38:56'),
(21, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 19:12:47'),
(22, 4, 'CREATE_PO', 'PO-20261126-FD6F06 total=120000.00', '127.0.0.1', '2026-11-26 19:14:21'),
(23, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 19:14:33'),
(24, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 19:15:39'),
(25, 1, 'APPROVE_PO', 'PO-20261126-FD6F06 -> INV-20261126-3A9AF0', '127.0.0.1', '2026-11-26 19:15:57'),
(26, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 19:16:27'),
(27, 4, 'LOGIN_FAIL', 'jevon@mail.test', '127.0.0.1', '2026-11-26 19:16:38'),
(28, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 19:16:43'),
(29, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 19:21:46'),
(30, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 19:22:06'),
(31, 1, 'UPDATE_BARANG', 'id=5', '127.0.0.1', '2026-11-26 19:27:14'),
(32, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 19:37:16'),
(33, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 19:37:27'),
(34, 4, 'UPLOAD_BUKTI', 'INV-20261126-3A9AF0 bayar_id=1', '127.0.0.1', '2026-11-26 19:37:52'),
(35, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 19:38:23'),
(36, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 19:38:39'),
(37, 1, 'PAYMENT_ACCEPTED', 'INV-20261126-3A9AF0 bayar_id=1', '127.0.0.1', '2026-11-26 19:39:08'),
(38, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 19:49:27'),
(39, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 19:49:37'),
(40, 4, 'CREATE_PO', 'PO-20261126-54F1A1 total=360000.00', '127.0.0.1', '2026-11-26 20:00:01'),
(41, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 20:00:26'),
(42, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 20:00:41'),
(43, 1, 'APPROVE_PO', 'PO-20261126-54F1A1 -> INV-20261126-685F12', '127.0.0.1', '2026-11-26 20:02:49'),
(44, 1, 'ACCESS_DENIED', '/xeroshop/customer/pesanan.php role=administrator', '127.0.0.1', '2026-11-26 20:06:04'),
(45, 1, 'ACCESS_DENIED', '/xeroshop/customer/pembayaran.php?id=1 role=administrator', '127.0.0.1', '2026-11-26 20:06:06'),
(46, 1, 'ACCESS_DENIED', '/xeroshop/customer/pembayaran.php?id=1 role=administrator', '127.0.0.1', '2026-11-26 20:06:10'),
(47, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 20:07:09'),
(48, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 20:07:26'),
(49, 4, 'UPLOAD_BUKTI', 'INV-20261126-685F12 bayar_id=2', '127.0.0.1', '2026-11-26 20:09:04'),
(50, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 20:09:13'),
(51, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 20:09:24'),
(52, 1, 'PAYMENT_REJECTED', 'INV-20261126-685F12 bayar_id=2', '127.0.0.1', '2026-11-26 20:09:57'),
(53, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 20:11:08'),
(54, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-26 20:16:37'),
(55, 4, 'UPLOAD_BUKTI', 'INV-20261126-685F12 bayar_id=3', '127.0.0.1', '2026-11-26 20:16:48'),
(56, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-26 20:16:51'),
(57, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-26 20:17:02'),
(58, 1, 'PAYMENT_ACCEPTED', 'INV-20261126-685F12 bayar_id=3', '127.0.0.1', '2026-11-26 20:17:11'),
(59, 4, 'LOGIN_FAIL', 'jevon@mail.test', '::1', '2026-11-26 22:13:00'),
(60, 4, 'LOGIN_FAIL', 'jevon@mail.test', '::1', '2026-11-26 22:13:11'),
(61, 4, 'LOGIN_OK', 'jevon@mail.test', '::1', '2026-11-26 22:13:26'),
(62, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-28 10:13:46'),
(63, 1, 'LOGOUT', NULL, '127.0.0.1', '2026-11-28 10:14:26'),
(64, 4, 'LOGIN_OK', 'jevon@mail.test', '127.0.0.1', '2026-11-28 10:14:41'),
(65, 4, 'LOGOUT', NULL, '127.0.0.1', '2026-11-28 10:26:21'),
(66, 1, 'LOGIN_OK', 'admin@toko.test', '127.0.0.1', '2026-11-28 10:26:35'),
(67, 4, 'LOGIN_OK', 'jevon@mail.test', '::1', '2026-11-28 15:35:52'),
(68, 4, 'CREATE_PO', 'PO-20261128-C00120 total=75000.00', '::1', '2026-11-28 15:36:22'),
(69, 4, 'LOGOUT', NULL, '::1', '2026-11-28 15:36:29'),
(70, 2, 'LOGIN_OK', 'pegawai@toko.test', '::1', '2026-11-28 15:36:42'),
(71, 2, 'APPROVE_PO', 'PO-20261128-C00120 -> INV-20261128-8AC7C5', '::1', '2026-11-28 15:37:03'),
(72, 2, 'LOGOUT', NULL, '::1', '2026-11-28 15:37:34'),
(73, 4, 'LOGIN_OK', 'jevon@mail.test', '::1', '2026-11-28 15:37:46'),
(74, 4, 'UPLOAD_BUKTI', 'INV-20261128-8AC7C5 bayar_id=4', '::1', '2026-11-28 15:37:59'),
(75, 4, 'LOGOUT', NULL, '::1', '2026-11-28 15:38:04'),
(76, 2, 'LOGIN_OK', 'pegawai@toko.test', '::1', '2026-11-28 15:38:17'),
(77, 2, 'LOGOUT', NULL, '::1', '2026-11-28 15:38:53'),
(78, 1, 'LOGIN_FAIL', 'admin@toko.test', '::1', '2026-11-28 15:39:04'),
(79, 1, 'LOGIN_OK', 'admin@toko.test', '::1', '2026-11-28 15:39:11'),
(80, 1, 'PAYMENT_ACCEPTED', 'INV-20261128-8AC7C5 bayar_id=4', '::1', '2026-11-28 15:39:18'),
(81, 1, 'CREATE_SUPPLIER', 'PT Komputer Cerah', '::1', '2026-11-28 15:40:20'),
(82, 1, 'LOGOUT', NULL, '::1', '2026-11-28 15:40:43'),
(83, 2, 'LOGIN_OK', 'pegawai@toko.test', '::1', '2026-11-28 15:40:54'),
(84, 2, 'CREATE_PEMBELIAN', 'PB-20261128-82341F total=500000.00', '::1', '2026-11-28 15:43:49'),
(85, 2, 'LOGOUT', NULL, '::1', '2026-11-28 15:44:08'),
(86, 1, 'LOGIN_OK', 'admin@toko.test', '::1', '2026-11-28 15:44:18'),
(87, 1, 'EXPORT_LAPORAN', '2026-11-01..2026-11-28 dibayar n=3', '::1', '2026-11-28 15:58:09'),
(88, 1, 'EXPORT_LAPORAN', '2026-11-01..2026-11-28 belum_bayar n=0', '::1', '2026-11-28 15:58:24'),
(89, 1, 'EXPORT_LAPORAN', '2026-11-01..2026-11-26 dibayar n=2', '::1', '2026-11-28 15:58:50'),
(90, 1, 'LOGOUT', NULL, '::1', '2026-11-28 16:00:23'),
(91, 4, 'LOGIN_OK', 'jevon@mail.test', '::1', '2026-11-28 16:00:31'),
(92, 4, 'UPDATE_PROFIL', 'id=4', '::1', '2026-11-28 16:00:42'),
(93, 4, 'UPDATE_PROFIL', 'id=4', '::1', '2026-11-28 16:00:54');

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(10) UNSIGNED NOT NULL,
  `id_kategori` int(10) UNSIGNED NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00 CHECK (`harga_beli` >= 0),
  `harga_jual` decimal(12,2) NOT NULL DEFAULT 0.00 CHECK (`harga_jual` >= 0),
  `stok` int(11) NOT NULL DEFAULT 0 CHECK (`stok` >= 0),
  `gambar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `kode_barang`, `nama_barang`, `deskripsi`, `harga_beli`, `harga_jual`, `stok`, `gambar`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'ELK-001', 'Mouse Wireless', 'Mouse nirkabel 2.4GHz', 60000.00, 85000.00, 50, NULL, 1, '2026-11-25 20:05:50', '2026-11-25 20:05:50'),
(2, 1, 'ELK-002', 'Keyboard Mekanik', 'Keyboard mekanik blue switch', 250000.00, 350000.00, 20, NULL, 1, '2026-11-25 20:05:50', '2026-11-25 20:05:50'),
(3, 2, 'FSH-001', 'Kaos Polos Hitam', 'Katun combed 30s', 40000.00, 65000.00, 99, NULL, 1, '2026-11-25 20:05:50', '2026-11-28 15:37:03'),
(4, 3, 'ATK-001', 'Buku Tulis A5', 'Isi 40 lembar', 3000.00, 5000.00, 198, NULL, 1, '2026-11-25 20:05:50', '2026-11-28 15:37:03'),
(5, 1, 'NYK06', 'keyboard Gaming Nemesis NYK K06', 'Keyboard gaming murah wired untuk gaming', 100000.00, 120000.00, 51, '5e263d8b09c79fe4b1d195c95b149e28.png', 1, '2026-11-26 18:37:24', '2026-11-28 15:43:49');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pembelian`
--

CREATE TABLE `detail_pembelian` (
  `id_detail` int(10) UNSIGNED NOT NULL,
  `id_pembelian` int(10) UNSIGNED NOT NULL,
  `id_barang` int(10) UNSIGNED NOT NULL,
  `jumlah` int(11) NOT NULL CHECK (`jumlah` > 0),
  `harga_beli` decimal(12,2) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pembelian`
--

INSERT INTO `detail_pembelian` (`id_detail`, `id_pembelian`, `id_barang`, `jumlah`, `harga_beli`, `subtotal`) VALUES
(1, 1, 5, 5, 100000.00, 500000.00);

-- --------------------------------------------------------

--
-- Table structure for table `detail_pemesanan`
--

CREATE TABLE `detail_pemesanan` (
  `id_detail` int(10) UNSIGNED NOT NULL,
  `id_pemesanan` int(10) UNSIGNED NOT NULL,
  `id_barang` int(10) UNSIGNED NOT NULL,
  `jumlah` int(11) NOT NULL CHECK (`jumlah` > 0),
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pemesanan`
--

INSERT INTO `detail_pemesanan` (`id_detail`, `id_pemesanan`, `id_barang`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 5, 1, 120000.00, 120000.00),
(2, 2, 5, 3, 120000.00, 360000.00),
(3, 3, 3, 1, 65000.00, 65000.00),
(4, 3, 4, 2, 5000.00, 10000.00);

-- --------------------------------------------------------

--
-- Table structure for table `detail_penjualan`
--

CREATE TABLE `detail_penjualan` (
  `id_detail` int(10) UNSIGNED NOT NULL,
  `id_penjualan` int(10) UNSIGNED NOT NULL,
  `id_barang` int(10) UNSIGNED NOT NULL,
  `jumlah` int(11) NOT NULL CHECK (`jumlah` > 0),
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_penjualan`
--

INSERT INTO `detail_penjualan` (`id_detail`, `id_penjualan`, `id_barang`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 5, 1, 120000.00, 120000.00),
(2, 2, 5, 3, 120000.00, 360000.00),
(3, 3, 3, 1, 65000.00, 65000.00),
(4, 3, 4, 2, 5000.00, 10000.00);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(10) UNSIGNED NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Elektronik', 'Perangkat elektronik dan aksesori'),
(2, 'Fashion', 'Pakaian dan aksesori'),
(3, 'Alat Tulis', 'Perlengkapan kantor dan sekolah');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id_attempt` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id_attempt`, `email`, `ip_address`, `success`, `attempted_at`) VALUES
(1, 'admin@toko.test', '127.0.0.1', 0, '2026-11-26 17:43:13'),
(2, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 17:43:22'),
(3, 'pegawai@toko.test', '127.0.0.1', 1, '2026-11-26 17:44:15'),
(4, 'customer@toko.test', '127.0.0.1', 1, '2026-11-26 17:44:54'),
(5, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 17:47:39'),
(6, 'jevon@mail.test', '127.0.0.1', 0, '2026-11-26 17:48:30'),
(7, 'jevon@mail.test', '127.0.0.1', 0, '2026-11-26 17:48:35'),
(8, 'jevon@mail.test', '127.0.0.1', 0, '2026-11-26 17:48:39'),
(9, 'jevon@mail.test', '127.0.0.1', 0, '2026-11-26 17:48:43'),
(10, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 17:48:49'),
(11, 'admin@mail.test', '127.0.0.1', 0, '2026-11-26 18:34:34'),
(12, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 18:35:00'),
(13, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 18:38:56'),
(14, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 19:12:47'),
(15, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 19:15:39'),
(16, 'jevon@mail.test', '127.0.0.1', 0, '2026-11-26 19:16:38'),
(17, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 19:16:43'),
(18, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 19:22:06'),
(19, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 19:37:27'),
(20, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 19:38:39'),
(21, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 19:49:37'),
(22, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 20:00:41'),
(23, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 20:07:26'),
(24, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 20:09:24'),
(25, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-26 20:16:37'),
(26, 'admin@toko.test', '127.0.0.1', 1, '2026-11-26 20:17:02'),
(27, 'jevon@mail.test', '::1', 0, '2026-11-26 22:13:00'),
(28, 'jevon@mail.test', '::1', 0, '2026-11-26 22:13:11'),
(29, 'jevon@mail.test', '::1', 1, '2026-11-26 22:13:26'),
(30, 'admin@toko.test', '127.0.0.1', 1, '2026-11-28 10:13:46'),
(31, 'jevon@mail.test', '127.0.0.1', 1, '2026-11-28 10:14:41'),
(32, 'admin@toko.test', '127.0.0.1', 1, '2026-11-28 10:26:35'),
(33, 'jevon@mail.test', '::1', 1, '2026-11-28 15:35:52'),
(34, 'pegawai@toko.test', '::1', 1, '2026-11-28 15:36:42'),
(35, 'jevon@mail.test', '::1', 1, '2026-11-28 15:37:46'),
(36, 'pegawai@toko.test', '::1', 1, '2026-11-28 15:38:17'),
(37, 'admin@toko.test', '::1', 0, '2026-11-28 15:39:04'),
(38, 'admin@toko.test', '::1', 1, '2026-11-28 15:39:11'),
(39, 'pegawai@toko.test', '::1', 1, '2026-11-28 15:40:54'),
(40, 'admin@toko.test', '::1', 1, '2026-11-28 15:44:18'),
(41, 'jevon@mail.test', '::1', 1, '2026-11-28 16:00:31');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_penjualan` int(10) UNSIGNED NOT NULL,
  `metode` enum('transfer','tunai','e_wallet') NOT NULL,
  `jumlah_bayar` decimal(14,2) NOT NULL CHECK (`jumlah_bayar` > 0),
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `status` enum('menunggu_verifikasi','diterima','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `tanggal_bayar` datetime NOT NULL DEFAULT current_timestamp(),
  `id_verifikator` int(10) UNSIGNED DEFAULT NULL,
  `catatan_verifikasi` varchar(255) DEFAULT NULL,
  `tanggal_verifikasi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_penjualan`, `metode`, `jumlah_bayar`, `bukti_bayar`, `status`, `tanggal_bayar`, `id_verifikator`, `catatan_verifikasi`, `tanggal_verifikasi`) VALUES
(1, 1, 'transfer', 120000.00, '5d327f1f4ef524783520b0af19a9da3f.png', 'diterima', '2026-11-26 19:37:52', 1, NULL, '2026-11-26 19:39:08'),
(2, 2, 'transfer', 360000.00, '675010261a5c754cf288ad81f41f7ba8.jpg', 'ditolak', '2026-11-26 20:09:04', 1, 'Gambar palsu', '2026-11-26 20:09:57'),
(3, 2, 'transfer', 360000.00, 'e0a4c1b9531474f481a1328f21f4318f.jpg', 'diterima', '2026-11-26 20:16:48', 1, NULL, '2026-11-26 20:17:11'),
(4, 3, 'transfer', 75000.00, 'c3d1f5d6f5cc84bd44a6bda00ccd0228.jpg', 'diterima', '2026-11-28 15:37:59', 1, NULL, '2026-11-28 15:39:18');

-- --------------------------------------------------------

--
-- Table structure for table `pembelian`
--

CREATE TABLE `pembelian` (
  `id_pembelian` int(10) UNSIGNED NOT NULL,
  `no_pembelian` varchar(30) NOT NULL,
  `id_supplier` int(10) UNSIGNED NOT NULL,
  `id_pegawai` int(10) UNSIGNED DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembelian`
--

INSERT INTO `pembelian` (`id_pembelian`, `no_pembelian`, `id_supplier`, `id_pegawai`, `tanggal`, `total`, `catatan`) VALUES
(1, 'PB-20261128-82341F', 3, 2, '2026-11-28 15:43:49', 500000.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pemesanan`
--

CREATE TABLE `pemesanan` (
  `id_pemesanan` int(10) UNSIGNED NOT NULL,
  `no_pemesanan` varchar(30) NOT NULL,
  `id_customer` int(10) UNSIGNED NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('menunggu','disetujui','ditolak','dibatalkan','selesai') NOT NULL DEFAULT 'menunggu',
  `alamat_kirim` text NOT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemesanan`
--

INSERT INTO `pemesanan` (`id_pemesanan`, `no_pemesanan`, `id_customer`, `tanggal`, `status`, `alamat_kirim`, `catatan`, `total`) VALUES
(1, 'PO-20261126-FD6F06', 4, '2026-11-26 19:14:21', 'selesai', 'Ubaya lantai 1', NULL, 120000.00),
(2, 'PO-20261126-54F1A1', 4, '2026-11-26 20:00:01', 'selesai', 'Ubaya Teknik', NULL, 360000.00),
(3, 'PO-20261128-C00120', 4, '2026-11-28 15:36:22', 'selesai', 'Jl jemursari no 100', NULL, 75000.00);

-- --------------------------------------------------------

--
-- Table structure for table `penjualan`
--

CREATE TABLE `penjualan` (
  `id_penjualan` int(10) UNSIGNED NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `id_pemesanan` int(10) UNSIGNED DEFAULT NULL,
  `id_customer` int(10) UNSIGNED NOT NULL,
  `id_pegawai` int(10) UNSIGNED DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('belum_bayar','dibayar','batal') NOT NULL DEFAULT 'belum_bayar',
  `total` decimal(14,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penjualan`
--

INSERT INTO `penjualan` (`id_penjualan`, `no_faktur`, `id_pemesanan`, `id_customer`, `id_pegawai`, `tanggal`, `status`, `total`) VALUES
(1, 'INV-20261126-3A9AF0', 1, 4, 1, '2026-11-26 19:15:57', 'dibayar', 120000.00),
(2, 'INV-20261126-685F12', 2, 4, 1, '2026-11-26 20:02:49', 'dibayar', 360000.00),
(3, 'INV-20261128-8AC7C5', 3, 4, 2, '2026-11-28 15:37:03', 'dibayar', 75000.00);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_role` tinyint(3) UNSIGNED NOT NULL,
  `nama_role` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_role`, `nama_role`) VALUES
(1, 'administrator'),
(3, 'customer'),
(2, 'pegawai');

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `id_supplier` int(10) UNSIGNED NOT NULL,
  `nama_supplier` varchar(120) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `no_hp`, `alamat`) VALUES
(1, 'PT Sumber Makmur', '081200000001', 'Surabaya'),
(2, 'CV Jaya Abadi', '081200000002', 'Sidoarjo'),
(3, 'PT Komputer Cerah', '081212344321', 'Ngawi');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(10) UNSIGNED NOT NULL,
  `id_role` tinyint(3) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `id_role`, `nama`, `email`, `password_hash`, `no_hp`, `alamat`, `foto_profil`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Administrator', 'admin@toko.test', '$2y$10$.kl5Yhj3GV2AOdVEyN7uSOzIRVx7fUnkHRNbZGkvG2vUg1ncqULJS', NULL, NULL, NULL, 1, '2026-11-25 20:05:50', '2026-11-25 20:05:50'),
(2, 2, 'Pegawai Toko', 'pegawai@toko.test', '$2y$10$ukFvYnxQ9pSYBWpbk7QVhuGTKQ1Cvbl/Xw4O7HEuoqPn8riS6BYO6', NULL, NULL, NULL, 1, '2026-11-25 20:05:50', '2026-11-25 20:05:50'),
(3, 3, 'Customer Uji', 'customer@toko.test', '$2y$10$QlKOLpv6cyddtkTVp3v.Au.eCatMBojvkh7HdOpGQxBDjRSKi9dgC', NULL, NULL, NULL, 1, '2026-11-25 20:05:50', '2026-11-25 20:05:50'),
(4, 3, 'valentino', 'jevon@mail.test', '$2y$10$w3M9i0ECu4/yWtInuMjMTuzqu0/A5nKq95XO86SkL2r1cYKvcvMYe', NULL, NULL, 'ed0af6a633cb17a4723ae6d5d1fde430.jpg', 1, '2026-11-26 17:46:55', '2026-11-28 16:00:42');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_laporan_penjualan`
-- (See below for the actual view)
--
CREATE TABLE `v_laporan_penjualan` (
`id_penjualan` int(10) unsigned
,`no_faktur` varchar(30)
,`tanggal` datetime
,`status` enum('belum_bayar','dibayar','batal')
,`total` decimal(14,2)
,`customer` varchar(100)
,`pegawai` varchar(100)
);

-- --------------------------------------------------------

--
-- Structure for view `v_laporan_penjualan`
--
DROP TABLE IF EXISTS `v_laporan_penjualan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_laporan_penjualan`  AS SELECT `p`.`id_penjualan` AS `id_penjualan`, `p`.`no_faktur` AS `no_faktur`, `p`.`tanggal` AS `tanggal`, `p`.`status` AS `status`, `p`.`total` AS `total`, `c`.`nama` AS `customer`, `pg`.`nama` AS `pegawai` FROM ((`penjualan` `p` join `users` `c` on(`c`.`id_user` = `p`.`id_customer`)) left join `users` `pg` on(`pg`.`id_user` = `p`.`id_pegawai`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_log_user` (`id_user`),
  ADD KEY `idx_log_aksi` (`aksi`,`created_at`);

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `idx_barang_nama` (`nama_barang`),
  ADD KEY `fk_barang_kategori` (`id_kategori`);

--
-- Indexes for table `detail_pembelian`
--
ALTER TABLE `detail_pembelian`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_dpb_pembelian` (`id_pembelian`),
  ADD KEY `fk_dpb_barang` (`id_barang`);

--
-- Indexes for table `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_dp_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_dp_barang` (`id_barang`);

--
-- Indexes for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_dj_penjualan` (`id_penjualan`),
  ADD KEY `fk_dj_barang` (`id_barang`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id_attempt`),
  ADD KEY `idx_attempt_email` (`email`,`attempted_at`),
  ADD KEY `idx_attempt_ip` (`ip_address`,`attempted_at`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `fk_bayar_penjualan` (`id_penjualan`),
  ADD KEY `fk_bayar_verifikator` (`id_verifikator`);

--
-- Indexes for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD PRIMARY KEY (`id_pembelian`),
  ADD UNIQUE KEY `no_pembelian` (`no_pembelian`),
  ADD KEY `fk_pembelian_supplier` (`id_supplier`),
  ADD KEY `fk_pembelian_pegawai` (`id_pegawai`);

--
-- Indexes for table `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD PRIMARY KEY (`id_pemesanan`),
  ADD UNIQUE KEY `no_pemesanan` (`no_pemesanan`),
  ADD KEY `idx_pemesanan_customer` (`id_customer`);

--
-- Indexes for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD PRIMARY KEY (`id_penjualan`),
  ADD UNIQUE KEY `no_faktur` (`no_faktur`),
  ADD KEY `idx_penjualan_tanggal` (`tanggal`),
  ADD KEY `idx_penjualan_customer` (`id_customer`),
  ADD KEY `fk_penjualan_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_penjualan_pegawai` (`id_pegawai`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `nama_role` (`nama_role`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`id_supplier`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_role` (`id_role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id_log` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `detail_pembelian`
--
ALTER TABLE `detail_pembelian`
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id_attempt` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pembelian`
--
ALTER TABLE `pembelian`
  MODIFY `id_pembelian` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pemesanan`
--
ALTER TABLE `pemesanan`
  MODIFY `id_pemesanan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `penjualan`
--
ALTER TABLE `penjualan`
  MODIFY `id_penjualan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `id_supplier` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Constraints for table `detail_pembelian`
--
ALTER TABLE `detail_pembelian`
  ADD CONSTRAINT `fk_dpb_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  ADD CONSTRAINT `fk_dpb_pembelian` FOREIGN KEY (`id_pembelian`) REFERENCES `pembelian` (`id_pembelian`) ON DELETE CASCADE;

--
-- Constraints for table `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  ADD CONSTRAINT `fk_dp_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  ADD CONSTRAINT `fk_dp_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE CASCADE;

--
-- Constraints for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  ADD CONSTRAINT `fk_dj_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
  ADD CONSTRAINT `fk_dj_penjualan` FOREIGN KEY (`id_penjualan`) REFERENCES `penjualan` (`id_penjualan`) ON DELETE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_bayar_penjualan` FOREIGN KEY (`id_penjualan`) REFERENCES `penjualan` (`id_penjualan`),
  ADD CONSTRAINT `fk_bayar_verifikator` FOREIGN KEY (`id_verifikator`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD CONSTRAINT `fk_pembelian_pegawai` FOREIGN KEY (`id_pegawai`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pembelian_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`);

--
-- Constraints for table `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD CONSTRAINT `fk_pemesanan_customer` FOREIGN KEY (`id_customer`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD CONSTRAINT `fk_penjualan_customer` FOREIGN KEY (`id_customer`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `fk_penjualan_pegawai` FOREIGN KEY (`id_pegawai`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_penjualan_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
