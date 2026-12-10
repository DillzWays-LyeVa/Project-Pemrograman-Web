-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 07, 2026 at 10:31 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sempatcoffee`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int(10) UNSIGNED NOT NULL,
  `id_pesanan` int(10) UNSIGNED NOT NULL,
  `id_menu` varchar(10) NOT NULL,
  `ukuran` enum('regular','large') NOT NULL DEFAULT 'regular',
  `level_gula` enum('normal','less_sugar','no_sugar') NOT NULL DEFAULT 'normal',
  `level_es` enum('normal','less_ice','no_ice','hot') NOT NULL DEFAULT 'normal',
  `catatan` varchar(255) DEFAULT NULL,
  `jumlah` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_menu`, `ukuran`, `level_gula`, `level_es`, `catatan`, `jumlah`, `subtotal`) VALUES
(1, 1, 'KP-003', 'large', 'normal', 'normal', '', 1, 24000),
(2, 2, 'KP-002', 'large', 'less_sugar', 'hot', '', 1, 15000),
(3, 2, 'KP-001', 'large', 'less_sugar', 'hot', '', 1, 18000),
(4, 3, 'NK-001', 'large', 'less_sugar', 'normal', '', 2, 44000),
(5, 3, 'KP-002', 'large', 'less_sugar', 'no_ice', '', 1, 15000),
(6, 4, 'NK-001', 'regular', 'normal', 'normal', '', 2, 44000),
(7, 5, 'KP-001', 'regular', 'normal', 'normal', 'qsqs', 13, 234000),
(8, 6, 'KP-002', 'regular', 'normal', 'no_ice', '', 1, 15000),
(9, 7, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000),
(10, 8, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000),
(11, 9, 'NK-001', 'regular', 'normal', 'normal', '', 2, 44000);

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` varchar(10) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` int(10) UNSIGNED NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('tersedia','habis') NOT NULL DEFAULT 'tersedia',
  `stok` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `kategori`, `deskripsi`, `harga`, `foto`, `status`, `stok`) VALUES
('KP-001', 'Kopi Kenangan Mantan', 'Coffee', 'Perpaduan espresso pilihan, susu segar, dan gula aren asli.', 18000, 'kopikenangan.jpg', 'tersedia', 38),
('KP-002', 'Iced Americano', 'Coffee', 'Double shot espresso dengan air mineral dingin yang menyegarkan.', 15000, 'kopikenangan1.jpg', 'tersedia', 39),
('KP-003', 'Caramel Macchiato', 'Coffee', 'Espresso lembut dengan susu vanilla dan saus karamel.', 24000, 'kopikenangan2.jpg', 'tersedia', 31),
('KP-005', 'Butter Croissant', 'Coffee', 'Pastry renyah hangat dengan aroma mentega premium.', 16000, 'kopikenangan5.jpg', 'tersedia', 2),
('NK-001', 'Iced Matcha Latte', 'Non-Coffee', 'Bubuk matcha autentik Jepang dengan susu segar creamy.', 22000, 'kopikenangan3.jpg', 'tersedia', 19),
('NK-002', 'Choco Hazelnut', 'Non-Coffee', 'Cokelat premium dipadukan dengan aroma kacang hazelnut.', 23000, 'kopikenangan4.jpg', 'tersedia', 22);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_pesanan` int(10) UNSIGNED NOT NULL,
  `metode` enum('transfer','tunai') NOT NULL,
  `jenis` enum('qris','bank') DEFAULT NULL,
  `jumlah_bayar` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uang_diterima` int(10) UNSIGNED DEFAULT NULL,
  `kembalian` int(10) UNSIGNED DEFAULT NULL,
  `status_bayar` enum('menunggu','diterima','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `tanggal_bayar` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `metode`, `jenis`, `jumlah_bayar`, `uang_diterima`, `kembalian`, `status_bayar`, `tanggal_bayar`) VALUES
(1, 1, 'tunai', NULL, 24000, NULL, NULL, 'diterima', '2026-12-05 00:37:24'),
(2, 2, 'transfer', NULL, 33000, NULL, NULL, 'dibatalkan', '2026-12-05 00:38:26'),
(3, 3, 'tunai', NULL, 59000, 60000, 1000, 'diterima', '2026-12-07 13:12:31'),
(4, 4, 'tunai', NULL, 44000, 190000, 146000, 'diterima', '2026-12-07 13:21:03'),
(5, 5, 'transfer', 'qris', 234000, NULL, NULL, 'diterima', '2026-12-07 13:47:43'),
(6, 6, 'transfer', 'qris', 15000, NULL, NULL, 'diterima', '2026-12-07 14:07:15'),
(7, 7, 'tunai', NULL, 22000, 24000, 2000, 'diterima', '2026-12-07 14:14:39'),
(8, 8, 'tunai', NULL, 22000, 24500, 2500, 'diterima', '2026-12-07 14:16:10'),
(9, 9, 'transfer', 'qris', 44000, NULL, NULL, 'diterima', '2026-12-07 14:17:33');

-- --------------------------------------------------------

--
-- Table structure for table `pengeluaran`
--

CREATE TABLE `pengeluaran` (
  `id_pengeluaran` int(10) UNSIGNED NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `kategori_biaya` enum('bahan_baku','operasional') NOT NULL,
  `jumlah` int(10) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(10) UNSIGNED NOT NULL,
  `kode_pesanan` varchar(20) NOT NULL,
  `id_user` int(10) UNSIGNED DEFAULT NULL,
  `nama_pemesan` varchar(100) NOT NULL,
  `tipe_pesanan` enum('pickup','dine_in') NOT NULL,
  `total_harga` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `batas_waktu` datetime DEFAULT NULL,
  `status_pesanan` enum('menunggu_pembayaran','diproses','siap_diambil','selesai','dibatalkan') DEFAULT 'menunggu_pembayaran',
  `tgl_pesan` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `id_user`, `nama_pemesan`, `tipe_pesanan`, `total_harga`, `batas_waktu`, `status_pesanan`, `tgl_pesan`) VALUES
(1, 'SP-261204-7EB3', 11, 'Rehan', 'dine_in', 24000, NULL, 'selesai', '2026-12-05 00:37:24'),
(2, 'SP-261204-8AFB', NULL, 'adil keram', 'pickup', 33000, '2026-12-04 19:08:26', '', '2026-12-05 00:38:26'),
(3, 'SP-261207-52E5F1', 11, 'Rehan', 'pickup', 59000, NULL, 'selesai', '2026-12-07 13:12:31'),
(4, 'SP-261207-D76ECC', 11, 'Rehan', 'pickup', 44000, NULL, 'selesai', '2026-12-07 13:21:03'),
(5, 'SP-261207-491BCC', NULL, 'padil imut', 'pickup', 234000, NULL, 'selesai', '2026-12-07 13:47:43'),
(6, 'SP-261207-407F2E', NULL, 'aasa', 'pickup', 15000, NULL, 'selesai', '2026-12-07 14:07:15'),
(7, 'SP-261207-F48F76', NULL, 'asaa', 'pickup', 22000, NULL, 'selesai', '2026-12-07 14:14:39'),
(8, 'SP-261207-3576C9', 11, 'Rehan', 'pickup', 22000, NULL, 'siap_diambil', '2026-12-07 14:16:10'),
(9, 'SP-261207-8A0DBF', NULL, 'dcxz', 'pickup', 44000, NULL, 'selesai', '2026-12-07 14:17:33');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(10) UNSIGNED NOT NULL,
  `kode_user` varchar(10) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir','pelanggan') NOT NULL DEFAULT 'pelanggan',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `kode_user`, `nama`, `email`, `no_hp`, `password`, `role`, `created_at`) VALUES
(11, NULL, 'Rehan', 'rehan@sempat.com', '0821345678910', 'password', 'pelanggan', '2026-11-23 16:45:11'),
(13, NULL, 'kasir', 'kasir@sempat.com', '081200000002', 'password', 'kasir', '2026-11-25 14:35:07'),
(14, NULL, 'admin', 'admin@sempat.com', '091234567890', '$2y$10$6mOU5r39m8tbyaUpjhlPAOvzCoyGRye8MTq2cPOJeg7CphQns5s0m', 'admin', '2026-12-06 23:51:20'),
(15, NULL, 'ajenk', 'ajenk@sempat.com', '00000000000', '$2y$10$4aY6GFz0LRYYeckZvSMz...bvRgkqmV2bTIpzHu12oqlxrq58JtVO', 'kasir', '2026-12-07 12:07:30');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_detail_pesanan` (`id_pesanan`),
  ADD KEY `idx_detail_menu` (`id_menu`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`),
  ADD KEY `idx_menu_kategori` (`kategori`),
  ADD KEY `idx_menu_status` (`status`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `idx_bayar_pesanan` (`id_pesanan`),
  ADD KEY `idx_bayar_status_tgl` (`status_bayar`,`tanggal_bayar`);

--
-- Indexes for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD PRIMARY KEY (`id_pengeluaran`),
  ADD KEY `idx_pengeluaran_tanggal` (`tanggal`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `uq_pesanan_kode` (`kode_pesanan`),
  ADD KEY `idx_pesanan_user` (`id_user`),
  ADD KEY `idx_pesanan_status` (`status_pesanan`),
  ADD KEY `idx_pesanan_tgl` (`tgl_pesan`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `kode_user` (`kode_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  MODIFY `id_pengeluaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_bayar_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
