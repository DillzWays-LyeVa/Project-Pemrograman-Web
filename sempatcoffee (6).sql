-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 17, 2026 at 07:38 AM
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
(46, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000, 'YO-9406'),
(47, 'NK-001', 'regular', 'normal', 'normal', '', 1, 22000, 'NI-8196'),
(48, 'KP-001', 'regular', 'normal', 'normal', '', 1, 18000, 'BW-6951'),
(49, 'KP-005', 'regular', 'normal', 'normal', 'anterin ya', 1, 16000, 'PY-6029'),
(50, 'KP-006', 'large', 'no_sugar', 'normal', 'kasih topping oreo', 9, 225000, 'BX-9621'),
(51, 'KP-014', 'regular', 'less_sugar', 'hot', '', 10, 300000, 'HN-0994'),
(52, 'KP-022', 'regular', 'normal', 'normal', '', 1, 28000, 'EE-0279'),
(53, 'NK-002', 'regular', 'normal', 'normal', 'jangan pakai air', 2, 46000, 'ZD-4800'),
(54, 'KP-026', 'large', 'less_sugar', 'no_ice', 'banyakin gulanya', 5, 100000, 'ZD-4800'),
(55, 'TH-003', 'regular', 'normal', 'normal', '', 1, 17500, 'IC-3363'),
(56, 'TH-004', 'regular', 'normal', 'normal', '', 1, 18500, 'YJ-6924'),
(57, 'KP-013', 'regular', 'normal', 'normal', '', 1, 30000, 'SM-3303'),
(58, 'KP-016', 'regular', 'normal', 'normal', '', 1, 28000, 'UP-5890'),
(59, 'NK-005', 'regular', 'normal', 'normal', '', 1, 20000, 'TX-6837'),
(60, 'SN-004', 'regular', 'normal', 'normal', '', 1, 1000, 'TD-0632'),
(61, 'KP-016', 'regular', 'no_sugar', 'normal', 'Banyakin gula', 1, 28000, 'OZ-6609'),
(62, '-001', 'regular', 'normal', 'normal', '', 10, 170000, 'DY-0494'),
(63, '-001', 'regular', 'normal', 'normal', '', 1, 17000, 'KY-6879'),
(64, 'NK-007', 'regular', 'normal', 'normal', '', 1, 20000, 'KY-6879'),
(65, 'DS-002', 'regular', 'normal', 'normal', '', 1, 20000, 'SX-1812'),
(66, 'FD-001', 'regular', 'normal', 'normal', '', 1, 35000, 'SX-1812');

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
  `stok` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `id_kategori` int(10) UNSIGNED DEFAULT NULL,
  `prefix_id` char(2) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `kategori`, `deskripsi`, `harga`, `foto`, `status`, `stok`, `id_kategori`, `prefix_id`, `aktif`, `created_at`) VALUES
('', '', 'Snack', NULL, 0, NULL, 'tersedia', 0, 4, 'SN', 1, '2026-12-17 03:22:29'),
('-001', 'chocolate cake', 'Dessert', 'Kue cokelat lembut dengan rasa manis dan aroma cokelat yang kaya.', 17000, 'menu_6b22f92dd9af66.11506191.jpg', 'tersedia', 20489, 6, 'DS', 1, '2026-12-17 03:48:45'),
('DS-001', 'Strawberry Cheese Cake', 'Dessert', 'Kue keju dengan tekstur creamy dan perpaduan rasa manis serta sedikit asam.', 56000, 'menu_6b22e1e89b73f9.87861028.jpg', 'tersedia', 10, 6, 'DS', 1, '2026-12-17 02:09:28'),
('DS-002', 'Cheese Cake', 'Dessert', 'Kue keju dengan tekstur creamy dan perpaduan rasa manis serta sedikit asam.', 20000, 'menu_6b22f9bb807075.91381933.jpg', 'tersedia', 39, NULL, NULL, 1, '2026-12-17 03:51:07'),
('DS-003', 'Tiramisu', 'Dessert', 'Dessert berlapis dengan perpaduan krim lembut, kopi, dan taburan kakao.', 19000, 'menu_6b22fa071f8283.72847771.jpg', 'tersedia', 35, NULL, NULL, 1, '2026-12-17 03:52:23'),
('DS-004', 'Brownies', 'Dessert', 'Kue cokelat padat dengan tekstur lembut dan rasa cokelat yang pekat', 23000, 'menu_6b22fa6b5741a8.09775177.jpg', 'tersedia', 45, NULL, NULL, 1, '2026-12-17 03:54:03'),
('DS-005', 'Panna Cotta', 'Dessert', 'Dessert khas Italia dengan tekstur lembut seperti puding dan rasa susu yang creamy.', 23000, 'menu_6b22fad7a84853.80790782.jpg', 'tersedia', 45, NULL, NULL, 1, '2026-12-17 03:55:51'),
('FD-001', 'Nasi Goreng SEMPAT', 'Food', 'Nasi goreng dengan racikan bumbu khas SEMPAT yang gurih dan nikmat, cocok untuk mengisi waktu istirahat.', 35000, 'menu_6b22ea2ccb32d4.07454858.jpg', 'tersedia', 39, 5, 'FD', 1, '2026-12-15 20:30:39'),
('FD-002', 'Spaghetti Bolognese', 'Food', 'Spaghetti dengan saus bolognese bercita rasa tomat dan daging yang gurih.', 40000, 'menu_6b22e9e8892963.03433573.jpg', 'tersedia', 60, 5, 'FD', 1, '2026-12-15 20:30:39'),
('FD-003', 'Spaghetti Carbonara', 'Food', 'Pasta dengan saus creamy bercampur keju dan bumbu gurih yang lembut', 37500, 'menu_6b22ec9b816338.46790120.jpg', 'tersedia', 55, 5, 'FD', 1, '2026-12-17 02:55:07'),
('FD-004', 'Chicken steak', 'Food', 'Sajian ayam dengan bumbu pilihan yang disajikan bersama pelengkap lezat', 35000, 'menu_6b22edbf6b45e2.74230700.jpg', 'tersedia', 25, 5, 'FD', 1, '2026-12-17 02:59:59'),
('FD-005', 'rice bowl chicken teriyaki', 'Food', 'Nasi hangat dengan potongan ayam bersaus teriyaki yang manis dan gurih', 24500, 'menu_6b22ef07674d30.84665875.jpg', 'tersedia', 30, 5, 'FD', 1, '2026-12-17 03:05:27'),
('KP-001', 'Ube Matcha Latte', 'Non-Coffee', 'minuman kekinian yang memadukan manis-gurih ube dengan susu dan seduhan matcha.', 18000, 'menu_6b2378a9081b10.85804695.jpg', 'tersedia', 33, 1, 'KP', 0, '2026-12-15 20:30:39'),
('KP-002', 'Americano', 'Coffee', 'Double shot espresso dengan air mineral dingin yang menyegarkan.', 15000, 'menu_6b2378190ed586.29452814.jpg', 'tersedia', 38, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-003', 'Caramel Macchiato', 'Coffee', 'Espresso lembut dengan susu vanilla dan saus karamel.', 24000, 'menu_6b23763f02cdf1.19245619.jpg', 'tersedia', 29, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-005', 'Butter Croissant', 'Coffee', 'Pastry renyah hangat dengan aroma mentega premium.', 16000, 'menu_6b215ba95080b8.95117514.jpg', 'habis', 0, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-006', 'Spanish Latte', 'Coffee', 'Espresso dengan susu creamy dan sentuhan susu kental manis yang menghasilkan rasa lembut dan manis.', 25000, 'menu_6b215ae983fb57.98478248.jpg', 'tersedia', 1, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-010', 'cappuccino', 'Coffee', 'Kombinasi espresso, susu steamed, dan foam susu lembut dengan cita rasa kopi yang khas.', 24000, 'menu_6b2157b7432b12.38806437.jpg', 'tersedia', 100, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-011', 'Mocca', 'Coffee', 'Perpaduan espresso, cokelat, dan susu yang menghasilkan rasa kopi dengan sentuhan cokelat manis', 27000, 'menu_6b215719f3e6e8.74807775.jpg', 'tersedia', 10, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-013', 'Butterscotch Latte', 'Coffee', 'Perpaduan espresso dan susu dengan saus butterscotch bercita rasa karamel dan mentega.', 30000, 'menu_6b2156d54a44e1.82781271.jpg', 'habis', 0, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-014', 'Brown Sugar Latte', 'Coffee', 'Espresso dan susu creamy yang dipadukan dengan manisnya brown sugar.', 30000, 'menu_6b21568d7c3ca1.01970861.jpg', 'habis', 0, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-015', 'Sea Salt Latte', 'Coffee', 'Latte lembut dengan sentuhan krim asin yang memberikan perpaduan rasa manis dan gurih.', 29000, 'menu_6b2156139ea2c1.16625325.jpg', 'tersedia', 100, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-016', 'Almond Latte', 'Coffee', 'Espresso dan susu dengan sentuhan rasa almond yang lembut dan aroma kacang yang khas.', 28000, 'menu_6b2155b0a01202.08716870.jpg', 'tersedia', 8, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-017', 'Honey Latte', 'Coffee', 'Perpaduan espresso, susu, dan madu yang menghasilkan rasa manis alami dan aroma lembut.', 27000, 'menu_6b215569728a68.32555941.jpg', 'tersedia', 10, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-018', 'Coconut Latte', 'Coffee', 'spresso creamy dengan perpaduan susu dan aroma kelapa yang memberikan sensasi berbeda.', 28000, 'menu_6b215309b22037.57549926.jpg', 'tersedia', 99, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-021', 'Pistachio Latte', 'Coffee', 'Latte dengan sentuhan pistachio yang memberikan rasa kacang lembut dan creamy.', 29000, 'menu_6b21528294a059.39156561.jpg', 'tersedia', 1, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-022', 'Affogato', 'Coffee', 'Sajian espresso panas yang dituangkan di atas es krim vanilla dengan perpaduan pahit dan manis.', 28000, 'menu_6b2151cfd13ec2.87851031.jpg', 'habis', 0, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-023', 'Flat White', 'Coffee', 'Espresso dengan susu steamed bertekstur halus yang menghasilkan rasa kopi lebih terasa.', 28000, 'menu_6b215185e6f877.50170177.jpg', 'tersedia', 9, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-025', 'Macchiato', 'Coffee', 'Espresso dengan sedikit foam susu yang memberikan sentuhan lembut pada rasa kopi.', 27000, 'menu_6b21507f2cbdd0.11330993.jpg', 'tersedia', 90, 1, 'KP', 1, '2026-12-15 20:30:39'),
('KP-026', 'Espresso', 'Coffee', 'Ekstraksi kopi pekat dengan aroma kuat dan cita rasa khas biji kopi pilihan.', 20000, 'menu_6b215048a0cdc3.28868247.jpg', 'tersedia', 3, 1, 'KP', 1, '2026-12-15 20:30:39'),
('NK-001', 'Matcha Latte', 'Non-Coffee', 'Bubuk matcha autentik Jepang dengan susu segar creamy.', 22000, 'menu_6b22eba1ea1105.99957572.jpg', 'tersedia', 14, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-002', 'Choco Hazelnut', 'Non-Coffee', 'Cokelat premium dipadukan dengan aroma kacang hazelnut.', 23000, 'menu_6b214f719795d7.02777306.jpg', 'tersedia', 16, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-003', 'Chocolate', 'Non-Coffee', 'Minuman cokelat creamy dengan rasa manis dan aroma cokelat yang nikmat.', 24000, 'menu_6b214ed2e4afa6.07707549.jpg', 'tersedia', 1, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-004', 'Taro Latte', 'Non-Coffee', 'Minuman taro dengan susu lembut yang menghasilkan rasa manis dan aroma khas talas', 25000, 'menu_6b214e7575ed16.41617837.jpg', 'tersedia', 10, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-005', 'Vanilla Milk', 'Non-Coffee', 'Susu segar dengan tambahan vanilla yang memberikan aroma harum dan rasa manis lembut.', 20000, 'menu_6b214d86b63729.98606998.jpg', 'tersedia', 9, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-006', 'Strawberry Milk', 'Non-Coffee', 'Perpaduan susu creamy dan stroberi dengan rasa manis serta sedikit asam yang menyegarkan', 20000, 'menu_6b214cf73cae00.41827830.jpg', 'tersedia', 10, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-007', 'Brown Sugar Milk', 'Non-Coffee', 'Susu creamy dengan tambahan brown sugar yang menghasilkan rasa manis karamel khas', 20000, 'menu_6b214ca854a1b4.44088353.jpg', 'tersedia', 8, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-008', 'Salted Caramel Milk', 'Non-Coffee', 'Susu creamy dengan perpaduan karamel manis dan sedikit sentuhan rasa asin.', 25000, 'menu_6b214c6ec55e15.95579642.jpg', 'tersedia', 10, 2, 'NK', 1, '2026-12-15 20:30:39'),
('NK-009', 'Thai Tea', 'Non-Coffee', 'Thai Tea', 22000, 'menu_6b237f31928408.99471480.jpg', 'tersedia', 100, NULL, NULL, 1, '2026-12-17 13:20:33'),
('SN-001', 'Onion RIng', 'Snack', 'Irisan bawang bombai berbalut tepung renyah dengan rasa gurih yang nikmat.', 19000, 'menu_6b22f31c974994.55532465.jpg', 'tersedia', 30, 4, 'SN', 1, '2026-12-17 03:22:52'),
('SN-002', 'Chicken nugget', 'Snack', 'Potongan olahan ayam berbentuk nugget dengan tekstur renyah di luar dan lembut di dalam.', 16500, 'menu_6b22f3f0eceee8.52404090.jpg', 'tersedia', 25, 4, 'SN', 1, '2026-12-17 03:26:24'),
('SN-003', 'Chicken popcorn', 'Snack', 'Potongan ayam kecil berbumbu yang digoreng hingga renyah dan gurih', 17500, 'menu_6b22f46f4b5a48.68179130.jpg', 'tersedia', 30, 4, 'SN', 1, '2026-12-17 03:28:31'),
('SN-004', 'Cireng rujak', 'Snack', 'Cireng dengan tekstur kenyal dan renyah yang disajikan bersama bumbu rujak bercita rasa pedas manis.', 1000, 'menu_6b22f5d3670e21.74713154.jpg', 'tersedia', 99, 4, 'SN', 1, '2026-12-17 03:34:27'),
('TH-001', 'Lemon tea', 'Tea', 'Teh pilihan dengan perasan lemon yang memberikan rasa segar dan sedikit asam.', 12500, 'menu_6b214b7cac7237.11658247.jpg', 'tersedia', 15, 3, 'TH', 1, '2026-12-15 20:30:39'),
('TH-002', 'Lychee Tea', 'Tea', 'Teh harum dengan tambahan rasa leci yang manis dan menyegarkan.', 16000, 'menu_6b2147e25d72f4.39959556.jpg', 'tersedia', 20, 3, 'TH', 1, '2026-12-15 20:30:39'),
('TH-003', 'Peach Tea', 'Tea', 'Perpaduan teh dan buah peach dengan aroma harum serta rasa manis yang ringan.', 17500, 'menu_6b2147c54ca101.15937865.jpg', 'tersedia', 16, 3, 'TH', 1, '2026-12-15 20:30:39'),
('TH-004', 'Jasmine Tea', 'Tea', 'Teh dengan aroma bunga melati yang khas dan cita rasa ringan serta menenangkan.', 18500, 'menu_6b21472228a4a5.28606146.jpg', 'tersedia', 14, 3, 'TH', 1, '2026-12-15 20:30:39');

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
('N-05122602', 'transfer', 33000, 'dibatalkan', NULL, '2026-12-05 00:38:26', 'ads132'),
('N-07122603', 'transfer', 234000, 'diterima', NULL, '2026-12-07 13:47:43', 'xxz009'),
('N-07122604', 'transfer', 15000, 'diterima', NULL, '2026-12-07 14:07:15', 'hjg112'),
('N-07122607', 'transfer', 44000, 'diterima', NULL, '2026-12-07 14:17:33', 'juh778'),
('N-11122602', 'transfer', 16000, 'diterima', 'assets/bukti_pembayaran/bukti_20261211203609_498355b41b.jpg', '2026-12-12 02:36:09', 'ZB-7078'),
('N-11122604', 'transfer', 24000, 'diterima', NULL, '2026-12-12 02:50:02', 'OY-4495'),
('N-11122611', 'transfer', 18000, 'diterima', 'assets/bukti_pembayaran/bukti_20261211221123_b03a0f681a.png', '2026-12-12 04:11:23', 'HJ-5209'),
('N-14122606', 'transfer', 225000, 'diterima', 'assets/bukti_pembayaran/bukti_20261214135040_9dc801dcb4.jpg', '2026-12-14 19:50:40', 'BX-9621'),
('N-14122607', 'transfer', 300000, 'diterima', 'assets/bukti_pembayaran/bukti_20261214142842_e8126de53b.png', '2026-12-14 20:28:42', 'HN-0994'),
('N-17122601', 'transfer', 28000, 'diterima', 'assets/bukti_pembayaran/bukti_20261217043149_a353c07385.jpg', '2026-12-17 10:31:49', 'OZ-6609'),
('N-17122603', 'transfer', 37000, 'menunggu', 'assets/bukti_pembayaran/bukti_20261217051227_7949413618.png', '2026-12-17 11:12:27', 'KY-6879'),
('T-05122601', 'tunai', 24000, 'diterima', NULL, '2026-12-05 00:37:24', 'asd123'),
('T-07122601', 'tunai', 59000, 'diterima', NULL, '2026-12-07 13:12:31', 'tyg989'),
('T-07122602', 'tunai', 44000, 'diterima', NULL, '2026-12-07 13:21:03', 'sse880'),
('T-07122605', 'tunai', 22000, 'diterima', NULL, '2026-12-07 14:14:39', 'tye113'),
('T-07122606', 'tunai', 22000, 'diterima', NULL, '2026-12-07 14:16:10', 'kjl432'),
('T-11122601', 'tunai', 59000, 'diterima', NULL, '2026-12-12 02:34:01', 'UB-7041'),
('T-11122603', 'tunai', 23000, 'diterima', NULL, '2026-12-12 02:49:10', 'FL-7849'),
('T-11122605', 'tunai', 18000, 'diterima', NULL, '2026-12-12 02:52:37', 'AZ-2160'),
('T-11122606', 'tunai', 46000, 'menunggu', NULL, '2026-12-12 03:45:17', 'HX-5038'),
('T-11122607', 'tunai', 23000, 'menunggu', NULL, '2026-12-12 03:46:41', 'OB-0140'),
('T-11122608', 'tunai', 24000, 'diterima', NULL, '2026-12-12 03:47:37', 'KG-4077'),
('T-11122609', 'tunai', 22000, 'menunggu', NULL, '2026-12-12 03:48:33', 'AI-7648'),
('T-11122610', 'tunai', 18000, 'diterima', NULL, '2026-12-12 03:55:49', 'MX-3521'),
('T-14122601', 'tunai', 18000, 'diterima', NULL, '2026-12-14 08:13:16', 'EY-3600'),
('T-14122602', 'tunai', 21000, 'diterima', NULL, '2026-12-14 08:15:13', 'YO-9406'),
('T-14122603', 'tunai', 21500, 'diterima', NULL, '2026-12-14 08:25:33', 'NI-8196'),
('T-14122604', 'tunai', 15600, 'diterima', NULL, '2026-12-14 08:35:05', 'BW-6951'),
('T-14122605', 'tunai', 16000, 'diterima', NULL, '2026-12-14 15:06:12', 'PY-6029'),
('T-14122608', 'tunai', 27999, 'diterima', NULL, '2026-12-14 20:59:31', 'EE-0279'),
('T-14122609', 'tunai', 137000, 'diterima', NULL, '2026-12-14 21:08:49', 'ZD-4800'),
('T-15122601', 'tunai', 17500, 'diterima', NULL, '2026-12-15 21:03:26', 'IC-3363'),
('T-15122602', 'tunai', 18499, 'diterima', NULL, '2026-12-15 21:11:19', 'YJ-6924'),
('T-15122603', 'tunai', 30000, 'diterima', NULL, '2026-12-15 21:39:23', 'SM-3303'),
('T-16122601', 'tunai', 28000, 'diterima', NULL, '2026-12-17 02:41:09', 'UP-5890'),
('T-16122602', 'tunai', 20000, 'diterima', NULL, '2026-12-17 02:51:17', 'TX-6837'),
('T-16122603', 'tunai', 1000, 'diterima', NULL, '2026-12-17 05:40:44', 'TD-0632'),
('T-17122602', 'tunai', 170000, 'menunggu', NULL, '2026-12-17 10:33:13', 'DY-0494'),
('T-17122604', 'tunai', 55000, 'menunggu', NULL, '2026-12-17 12:03:08', 'SX-1812');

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
('BW-6951', 'US-004', 'ian', NULL, 'pickup', 15600, 'selesai', '2026-12-14 08:35:05', 1560, 2400),
('BX-9621', 'US-005', 'Budi santoso', '', 'pickup', 225000, 'selesai', '2026-12-14 19:50:40', 22500, 0),
('DY-0494', 'US-004', 'ian', '', 'pickup', 170000, 'menunggu_konfirmasi', '2026-12-17 10:33:13', 17000, 0),
('EE-0279', 'US-004', 'ian', NULL, 'pickup', 27999, 'selesai', '2026-12-14 20:59:31', 2799, 1),
('EY-3600', 'US-004', 'ian', NULL, 'pickup', 18000, 'selesai', '2026-12-14 08:13:16', 1800, 0),
('FL-7849', 'US-003', 'adil keren', NULL, 'pickup', 23000, 'selesai', '2026-12-12 02:49:10', 0, 0),
('HJ-5209', NULL, 'umha badass', '1111111111111', 'pickup', 18000, 'selesai', '2026-12-12 04:11:23', 0, 0),
('hjg112', NULL, 'aasa', NULL, 'pickup', 15000, 'selesai', '2026-12-07 14:07:15', 0, 0),
('HN-0994', 'US-003', 'adil keren', '', 'pickup', 300000, 'selesai', '2026-12-14 20:28:42', 30000, 0),
('HX-5038', 'US-004', 'ian', NULL, 'pickup', 46000, '', '2026-12-12 03:45:17', 0, 0),
('IC-3363', NULL, 'ripank', '081296651447', 'pickup', 17500, 'selesai', '2026-12-15 21:03:26', 0, 0),
('juh778', NULL, 'dcxz', NULL, 'pickup', 44000, 'selesai', '2026-12-07 14:17:33', 0, 0),
('KG-4077', NULL, 'nelcup', NULL, 'pickup', 24000, 'selesai', '2026-12-12 03:47:37', 0, 0),
('kjl432', NULL, 'Rehan', NULL, 'pickup', 22000, 'selesai', '2026-12-07 14:16:10', 0, 0),
('KY-6879', NULL, 'alma padil', '08123456', 'pickup', 37000, 'menunggu_konfirmasi', '2026-12-17 11:12:27', 0, 0),
('MX-3521', 'US-004', 'ian', NULL, 'pickup', 18000, 'selesai', '2026-12-12 03:55:49', 0, 0),
('NI-8196', 'US-004', 'ian', '', 'pickup', 21500, 'selesai', '2026-12-14 08:25:33', 2150, 500),
('OB-0140', 'US-004', 'ian', NULL, 'pickup', 23000, '', '2026-12-12 03:46:41', 0, 0),
('OY-4495', NULL, 'alma', NULL, 'pickup', 24000, 'selesai', '2026-12-12 02:50:02', 0, 0),
('OZ-6609', 'US-003', 'adil keren', '', 'pickup', 28000, 'selesai', '2026-12-17 10:31:49', 2800, 0),
('PY-6029', 'US-003', 'adil keren', '', 'pickup', 16000, 'selesai', '2026-12-14 15:06:11', 1600, 0),
('SM-3303', 'US-002', 'padil', NULL, 'pickup', 30000, 'siap_diambil', '2026-12-15 21:39:23', 3000, 0),
('sse880', NULL, 'Rehan', NULL, 'pickup', 44000, 'selesai', '2026-12-07 13:21:03', 0, 0),
('SX-1812', NULL, 'alma padil', '08123456', 'pickup', 55000, 'menunggu_konfirmasi', '2026-12-17 12:03:08', 0, 0),
('TD-0632', NULL, 'jmhngfd', NULL, 'pickup', 1000, 'diproses', '2026-12-17 05:40:44', 0, 0),
('TX-6837', NULL, 'ADhil', '081234567890', 'pickup', 20000, 'diproses', '2026-12-17 02:51:17', 0, 0),
('tye113', NULL, 'asaa', NULL, 'pickup', 22000, 'selesai', '2026-12-07 14:14:39', 0, 0),
('tyg989', NULL, 'Rehan', NULL, 'pickup', 59000, 'selesai', '2026-12-07 13:12:31', 0, 0),
('UB-7041', 'US-003', 'adil keren', NULL, 'pickup', 59000, 'selesai', '2026-12-12 02:34:01', 0, 0),
('UP-5890', 'US-004', 'ian', NULL, 'pickup', 28000, 'siap_diambil', '2026-12-17 02:41:09', 2800, 0),
('xxz009', NULL, 'padil imut', NULL, 'pickup', 234000, 'selesai', '2026-12-07 13:47:43', 0, 0),
('YJ-6924', 'US-003', 'adil keren', '', 'pickup', 18499, 'selesai', '2026-12-15 21:11:19', 1849, 1),
('YO-9406', 'US-004', 'ian', '', 'pickup', 21000, 'selesai', '2026-12-14 08:15:13', 2100, 1000),
('ZB-7078', 'US-003', 'adil keren', NULL, 'pickup', 16000, 'selesai', '2026-12-12 02:36:09', 0, 0),
('ZD-4800', 'US-005', 'Budi santoso', '', 'pickup', 137000, 'selesai', '2026-12-14 21:08:49', 13700, 9000);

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
  `poin` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `no_hp`, `password`, `role`, `poin`, `created_at`) VALUES
('AD-001', 'admin', 'admin@sempat.com', '091234567890', '$2y$10$6mOU5r39m8tbyaUpjhlPAOvzCoyGRye8MTq2cPOJeg7CphQns5s0m', 'admin', 0, '2026-12-06 23:51:20'),
('AD-002', 'sarang', 'sarang@sempat.com', '00000000000', '$2y$10$z5rUM67kEJ3oSJXoJAjAbOKShOGpPiZf/sI9G4OK1bAr9lo53GPkS', 'admin', 0, '2026-12-15 19:50:43'),
('KS-002', 'ajenk lucu', 'ajenk@sempat.com', '00000000000', '$2y$10$4aY6GFz0LRYYeckZvSMz...bvRgkqmV2bTIpzHu12oqlxrq58JtVO', 'kasir', 0, '2026-12-07 12:07:30'),
('KS-003', 'llingling', 'lingling@sempat.com', '00000000000', '$2y$10$PcwzD9vWitfdEM5ft4lRbOIGRfHUnwQ9F6RDu1gTwFsJhZ2lR13p6', 'kasir', 0, '2026-12-15 20:02:17'),
('KS-004', 'dedepiaa', 'dedepia@sempat.com', '00000000000', '$2y$10$ZdmEw67vDgGqolz8zu6PMe72mNxBAg2Af401Q5i.wEb1VTulw2Tbe', 'kasir', 0, '2026-12-17 10:45:17'),
('US-002', 'padil', 'padil@sempat.com', '00000000000', '$2y$10$wffouBfplIz4DgEORy4VoOnjhIF9Bn39z5P05zlOf/GHWiqfIti9q', 'pelanggan', 0, '2026-12-08 15:44:46'),
('US-003', 'adil keren', 'adil@sempat.com', '00000000000', '$2y$10$QIHh3A2dD6o8hOSZacfQ5uLRxLgRATGsSonmyU.6J80tY2cikv0nu', 'pelanggan', 36248, '2026-12-08 16:26:43'),
('US-004', 'ian', 'ian@sempat.com', '00000000000', '$2y$10$kWxfGerNUXqC/6FjAi2u3.HZYOneZrsDWvrX4Te/uI4iBzMGZ2oQa', 'pelanggan', 6508, '2026-12-12 02:51:11'),
('US-005', 'Budi santoso', 'budi@sempat.com', '081273410951', 'password', 'pelanggan', 27200, '2026-12-14 16:46:53');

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
  MODIFY `id_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
