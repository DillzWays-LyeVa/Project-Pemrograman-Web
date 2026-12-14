-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 13, 2026 at 12:28 PM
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
  `id_menu` varchar(10) NOT NULL,
  `ukuran` enum('regular','large') NOT NULL DEFAULT 'regular',
  `level_gula` enum('normal','less_sugar','no_sugar') NOT NULL DEFAULT 'normal',
  `level_es` enum('normal','less_ice','no_ice','hot') NOT NULL DEFAULT 'normal',
  `catatan` varchar(255) DEFAULT NULL,
  `jumlah` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `id_pesanan` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_menu`, `ukuran`, `level_gula`, `level_es`, `catatan`, `jumlah`, `subtotal`, `id_pesanan`) VALUES
(1, 'KP-003', 'large', 'normal', 'normal', '', 1, 24000, 'SP-2612'),
(2, 'KP-002', 'large', 'less_sugar', 'hot', '', 1, 15000, 'SP-2612'),
(3, 'KP-001', 'large', 'less_sugar', 'hot', '', 1, 18000, 'SP-2612'),
(4, 'NK-001', 'large', 'less_sugar', 'normal', '', 2, 44000, 'SP-2612'),
(5, 'KP-002', 'large', 'less_sugar', 'no_ice', '', 1, 15000, 'SP-2612'),
(6, 'NK-001', 'regular', 'normal', 'normal', '', 2, 44000, 'SP-2612'),
(7, 'KP-001', 'regular', 'normal', 'normal', 'qsqs', 13, 234000, 'SP-2612'),
(8, 'KP-002', 'regular', 'normal', 'no_ice', '', 1, 15000, 'SP-2612'),
(9, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000, 'SP-2612'),
(10, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000, 'SP-2612'),
(11, 'NK-001', 'regular', 'normal', 'normal', '', 2, 44000, 'SP-2612'),
(32, 'NK-001', 'regular', 'normal', 'normal', '', 2, 44000, 'UB-7041'),
(33, 'KP-002', 'regular', 'normal', 'normal', '', 1, 15000, 'UB-7041'),
(34, 'KP-005', 'regular', 'normal', 'normal', '', 1, 16000, 'ZB-7078'),
(35, 'NK-002', 'large', 'normal', 'normal', '', 1, 23000, 'FL-7849'),
(36, 'KP-003', 'regular', 'normal', 'normal', '', 1, 24000, 'OY-4495'),
(37, 'KP-001', 'regular', 'normal', 'normal', '', 1, 18000, 'AZ-2160'),
(38, 'NK-002', 'regular', 'normal', 'normal', '', 1, 23000, 'HX-5038'),
(39, 'NK-002', 'large', 'no_sugar', 'hot', '', 1, 23000, 'HX-5038'),
(40, 'NK-002', 'regular', 'normal', 'normal', '', 1, 23000, 'OB-0140'),
(41, 'KP-003', 'regular', 'normal', 'normal', '', 1, 24000, 'KG-4077'),
(42, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000, 'AI-7648'),
(43, 'KP-001', 'regular', 'normal', 'normal', '', 1, 18000, 'MX-3521'),
(44, 'KP-001', 'regular', 'normal', 'normal', '', 1, 18000, 'HJ-5209');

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
('KP-001', 'Kopi Kenangan Mantan', 'Coffee', 'Perpaduan espresso pilihan, susu segar, dan gula aren asli.', 18000, 'kopikenangan.jpg', 'tersedia', 35),
('KP-002', 'Iced Americano', 'Coffee', 'Double shot espresso dengan air mineral dingin yang menyegarkan.', 15000, 'kopikenangan1.jpg', 'tersedia', 38),
('KP-003', 'Caramel Macchiato', 'Coffee', 'Espresso lembut dengan susu vanilla dan saus karamel.', 24000, 'kopikenangan2.jpg', 'tersedia', 29),
('KP-005', 'Butter Croissant', 'Coffee', 'Pastry renyah hangat dengan aroma mentega premium.', 16000, 'kopikenangan5.jpg', 'tersedia', 1),
('NK-001', 'Iced Matcha Latte', 'Non-Coffee', 'Bubuk matcha autentik Jepang dengan susu segar creamy.', 22000, 'kopikenangan3.jpg', 'tersedia', 16),
('NK-002', 'Choco Hazelnut', 'Non-Coffee', 'Cokelat premium dipadukan dengan aroma kacang hazelnut.', 23000, 'kopikenangan4.jpg', 'tersedia', 18);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` varchar(20) NOT NULL,
  `metode` enum('transfer','tunai') NOT NULL,
  `jumlah_bayar` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status_bayar` enum('menunggu','diterima','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `tanggal_bayar` datetime NOT NULL DEFAULT current_timestamp(),
  `id_pesanan` varchar(7) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `metode`, `jumlah_bayar`, `status_bayar`, `bukti_pembayaran`, `tanggal_bayar`, `id_pesanan`) VALUES
('1', 'tunai', 24000, 'diterima', NULL, '2026-12-05 00:37:24', 'SP-2612'),
('2', 'transfer', 33000, 'dibatalkan', NULL, '2026-12-05 00:38:26', 'SP-2612'),
('3', 'tunai', 59000, 'diterima', NULL, '2026-12-07 13:12:31', 'SP-2612'),
('4', 'tunai', 44000, 'diterima', NULL, '2026-12-07 13:21:03', 'SP-2612'),
('5', 'transfer', 234000, 'diterima', NULL, '2026-12-07 13:47:43', 'SP-2612'),
('6', 'transfer', 15000, 'diterima', NULL, '2026-12-07 14:07:15', 'SP-2612'),
('7', 'tunai', 22000, 'diterima', NULL, '2026-12-07 14:14:39', 'SP-2612'),
('8', 'tunai', 22000, 'diterima', NULL, '2026-12-07 14:16:10', 'SP-2612'),
('9', 'transfer', 44000, 'diterima', NULL, '2026-12-07 14:17:33', 'SP-2612'),
('N-11122602', 'transfer', 16000, 'diterima', 'assets/bukti_pembayaran/bukti_20261211203609_498355b41b.jpg', '2026-12-12 02:36:09', 'ZB-7078'),
('N-11122604', 'transfer', 24000, 'diterima', NULL, '2026-12-12 02:50:02', 'OY-4495'),
('N-11122611', 'transfer', 18000, 'diterima', 'assets/bukti_pembayaran/bukti_20261211221123_b03a0f681a.png', '2026-12-12 04:11:23', 'HJ-5209'),
('T-11122601', 'tunai', 59000, 'diterima', NULL, '2026-12-12 02:34:01', 'UB-7041'),
('T-11122603', 'tunai', 23000, 'diterima', NULL, '2026-12-12 02:49:10', 'FL-7849'),
('T-11122605', 'tunai', 18000, 'diterima', NULL, '2026-12-12 02:52:37', 'AZ-2160'),
('T-11122606', 'tunai', 46000, 'menunggu', NULL, '2026-12-12 03:45:17', 'HX-5038'),
('T-11122607', 'tunai', 23000, 'menunggu', NULL, '2026-12-12 03:46:41', 'OB-0140'),
('T-11122608', 'tunai', 24000, 'diterima', NULL, '2026-12-12 03:47:37', 'KG-4077'),
('T-11122609', 'tunai', 22000, 'menunggu', NULL, '2026-12-12 03:48:33', 'AI-7648'),
('T-11122610', 'tunai', 18000, 'diterima', NULL, '2026-12-12 03:55:49', 'MX-3521');

--
-- Triggers `pembayaran`
--
DELIMITER $$
CREATE TRIGGER `update_status_diproses` AFTER UPDATE ON `pembayaran` FOR EACH ROW BEGIN
    IF NEW.status_bayar = 'diterima'
       AND OLD.status_bayar <> 'diterima' THEN

        UPDATE pesanan
        SET status_pesanan = 'diproses'
        WHERE id_pesanan = NEW.id_pesanan
        AND status_pesanan = 'menunggu_konfirmasi';

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` varchar(7) NOT NULL,
  `id_user` varchar(10) DEFAULT NULL,
  `nama_pemesan` varchar(100) NOT NULL,
  `no_hp_pemesan` varchar(20) DEFAULT NULL,
  `tipe_pesanan` enum('pickup','dine_in') NOT NULL,
  `total_harga` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status_pesanan` enum('menunggu_konfirmasi','diproses','siap_diambil','selesai','dibatalkan') DEFAULT 'menunggu_konfirmasi',
  `tgl_pesan` datetime NOT NULL DEFAULT current_timestamp(),
  `poin_didapat` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `poin_digunakan` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_user`, `nama_pemesan`, `no_hp_pemesan`, `tipe_pesanan`, `total_harga`, `status_pesanan`, `tgl_pesan`, `poin_didapat`, `poin_digunakan`) VALUES
('ads132', NULL, 'adil keram', NULL, 'pickup', 33000, '', '2026-12-05 00:38:26', 0, 0),
('AI-7648', 'US-004', 'ian', NULL, 'pickup', 22000, '', '2026-12-12 03:48:33', 0, 0),
('asd123', NULL, 'Rehan', NULL, 'dine_in', 24000, 'selesai', '2026-12-05 00:37:24', 0, 0),
('AZ-2160', 'US-004', 'ian', NULL, 'pickup', 18000, 'selesai', '2026-12-12 02:52:37', 0, 0),
('FL-7849', 'US-003', 'adil keren', NULL, 'pickup', 23000, 'selesai', '2026-12-12 02:49:10', 0, 0),
('HJ-5209', NULL, 'umha badass', '1111111111111', 'pickup', 18000, 'selesai', '2026-12-12 04:11:23', 0, 0),
('hjg112', NULL, 'aasa', NULL, 'pickup', 15000, 'selesai', '2026-12-07 14:07:15', 0, 0),
('HX-5038', 'US-004', 'ian', NULL, 'pickup', 46000, '', '2026-12-12 03:45:17', 0, 0),
('juh778', NULL, 'dcxz', NULL, 'pickup', 44000, 'selesai', '2026-12-07 14:17:33', 0, 0),
('KG-4077', NULL, 'nelcup', NULL, 'pickup', 24000, 'selesai', '2026-12-12 03:47:37', 0, 0),
('kjl432', NULL, 'Rehan', NULL, 'pickup', 22000, 'selesai', '2026-12-07 14:16:10', 0, 0),
('MX-3521', 'US-004', 'ian', NULL, 'pickup', 18000, 'selesai', '2026-12-12 03:55:49', 0, 0),
('OB-0140', 'US-004', 'ian', NULL, 'pickup', 23000, '', '2026-12-12 03:46:41', 0, 0),
('OY-4495', NULL, 'alma', NULL, 'pickup', 24000, 'selesai', '2026-12-12 02:50:02', 0, 0),
('sse880', NULL, 'Rehan', NULL, 'pickup', 44000, 'selesai', '2026-12-07 13:21:03', 0, 0),
('tye113', NULL, 'asaa', NULL, 'pickup', 22000, 'selesai', '2026-12-07 14:14:39', 0, 0),
('tyg989', NULL, 'Rehan', NULL, 'pickup', 59000, 'selesai', '2026-12-07 13:12:31', 0, 0),
('UB-7041', 'US-003', 'adil keren', NULL, 'pickup', 59000, 'selesai', '2026-12-12 02:34:01', 0, 0),
('xxz009', NULL, 'padil imut', NULL, 'pickup', 234000, 'selesai', '2026-12-07 13:47:43', 0, 0),
('ZB-7078', 'US-003', 'adil keren', NULL, 'pickup', 16000, 'selesai', '2026-12-12 02:36:09', 0, 0);

--
-- Triggers `pesanan`
--
DELIMITER $$
CREATE TRIGGER `restore_stok_pesanan` AFTER UPDATE ON `pesanan` FOR EACH ROW BEGIN
    IF NEW.status_pesanan = 'dibatalkan'
       AND OLD.status_pesanan <> 'dibatalkan' THEN

        UPDATE menu m
        JOIN detail_pesanan d
        ON m.id_menu = d.id_menu

        SET m.stok = m.stok + d.jumlah

        WHERE d.id_pesanan = NEW.id_pesanan;

    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` varchar(10) NOT NULL,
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

INSERT INTO `users` (`id_user`, `nama`, `email`, `no_hp`, `password`, `role`, `created_at`) VALUES
('AD-001', 'admin', 'admin@sempat.com', '091234567890', '$2y$10$6mOU5r39m8tbyaUpjhlPAOvzCoyGRye8MTq2cPOJeg7CphQns5s0m', 'admin', '2026-12-06 23:51:20'),
('KS-002', 'ajenk', 'ajenk@sempat.com', '00000000000', '$2y$10$4aY6GFz0LRYYeckZvSMz...bvRgkqmV2bTIpzHu12oqlxrq58JtVO', 'kasir', '2026-12-07 12:07:30'),
('US-002', 'padil', 'padil@sempat.com', '00000000000', '$2y$10$wffouBfplIz4DgEORy4VoOnjhIF9Bn39z5P05zlOf/GHWiqfIti9q', 'pelanggan', '2026-12-08 15:44:46'),
('US-003', 'adil keren', 'adil@sempat.com', '00000000000', '$2y$10$QIHh3A2dD6o8hOSZacfQ5uLRxLgRATGsSonmyU.6J80tY2cikv0nu', 'pelanggan', '2026-12-08 16:26:43'),
('US-004', 'ian', 'ian@sempat.com', '00000000000', '$2y$10$kWxfGerNUXqC/6FjAi2u3.HZYOneZrsDWvrX4Te/uI4iBzMGZ2oQa', 'pelanggan', '2026-12-12 02:51:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_detail_menu` (`id_menu`),
  ADD KEY `id_pesanan` (`id_pesanan`);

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
  ADD KEY `idx_bayar_status_tgl` (`status_bayar`,`tanggal_bayar`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `idx_pesanan_user` (`id_user`),
  ADD KEY `idx_pesanan_status` (`status_pesanan`),
  ADD KEY `idx_pesanan_tgl` (`tgl_pesan`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
