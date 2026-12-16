
<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';

// Membatasi akses hanya untuk kasir
wajibLogin(['kasir']);

$namaKasir = htmlspecialchars(
    $_SESSION['nama'] ?? 'Kasir',
    ENT_QUOTES,
    'UTF-8'
);

// ==========================================
// RINGKASAN TRANSAKSI HARI INI
// ==========================================

// Menghitung transaksi, penjualan, dan pelanggan hari ini.
// Pesanan yang dibatalkan tidak ikut dihitung.
$queryRingkasan = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_harga), 0) AS total_penjualan,
        COUNT(DISTINCT CASE
            WHEN id_user IS NOT NULL THEN id_user
        END) AS total_member,
        COALESCE(SUM(CASE
            WHEN id_user IS NULL THEN 1
            ELSE 0
        END), 0) AS total_non_member
    FROM pesanan
    WHERE DATE(tgl_pesan) = CURDATE()
      AND status_pesanan IN (
          'diproses',
          'siap_diambil',
          'selesai'
      )
");

if (!$queryRingkasan) {
    die('Gagal mengambil ringkasan transaksi: ' . mysqli_error($conn));
}

$dataRingkasan = mysqli_fetch_assoc($queryRingkasan);

$totalTransaksi = (int) ($dataRingkasan['total_transaksi'] ?? 0);
$totalPenjualan = (int) ($dataRingkasan['total_penjualan'] ?? 0);
$totalMember = (int) ($dataRingkasan['total_member'] ?? 0);
$totalNonMember = (int) ($dataRingkasan['total_non_member'] ?? 0);


// ==========================================
// MENGHITUNG PESANAN YANG SEDANG DIPROSES
// ==========================================

$queryDiproses = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan = 'diproses'
");

if (!$queryDiproses) {
    die('Gagal mengambil jumlah pesanan diproses: ' . mysqli_error($conn));
}

$dataDiproses = mysqli_fetch_assoc($queryDiproses);
$totalDiproses = (int) ($dataDiproses['total'] ?? 0);

// ==========================================
// MENGHITUNG PESANAN MENUNGGU ACC
// ==========================================

$queryMenungguACC = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status_pesanan = 'menunggu_konfirmasi'
");

if (!$queryMenungguACC) {
    die('Gagal mengambil jumlah pesanan menunggu ACC: ' . mysqli_error($conn));
}

$dataMenungguACC = mysqli_fetch_assoc($queryMenungguACC);
$totalMenungguACC = (int) ($dataMenungguACC['total'] ?? 0);


// ==========================================
// FORMAT TOTAL PENJUALAN
// ==========================================

$formatPenjualan = 'Rp ' . number_format(
    $totalPenjualan,
    0,
    ',',
    '.'
);


// ==========================================
// PESANAN TERBARU UNTUK DASHBOARD
// ==========================================

$queryPesananTerbaru = mysqli_query($conn, "
    SELECT
        p.id_pesanan,
        p.nama_pemesan,
        p.id_user,
        p.total_harga,
        p.status_pesanan,
        p.tgl_pesan
    FROM pesanan p
    ORDER BY p.tgl_pesan DESC, p.id_pesanan DESC
    LIMIT 5
");

if (!$queryPesananTerbaru) {
    die('Gagal mengambil pesanan terbaru: ' . mysqli_error($conn));
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Kasir | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: #f8f4ed;
            color: #3e2b20;
            font-family: 'DM Sans', sans-serif;
        }

        a {
            text-decoration: none;
        }

        /* =========================
           LAYOUT
        ========================= */

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* =========================
           SIDEBAR
        ========================= */

        .sidebar {
            display: flex;
            flex-direction: column;
            width: 255px;
            min-height: 100vh;
            padding: 30px 20px;
            background: #3e2b20;
            color: #fff;
        }

        .brand {
            padding: 5px 10px 30px;
            border-bottom: 1px solid #ffffff20;
        }

        .brand h2 {
            color: #f3d6b5;
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            letter-spacing: 1px;
        }

        .brand p {
            margin-top: 6px;
            color: #cbb6a3;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .menu-label {
            margin: 30px 10px 12px;
            color: #b9a391;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            border-radius: 9px;
            color: #e8ddd2;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s ease;
        }

        .sidebar-menu a:hover {
            background: #ffffff12;
            color: #fff;
        }

        .sidebar-menu a.active {
            background: #b98555;
            color: #fff;
            font-weight: 700;
        }

        .menu-icon {
            width: 22px;
            font-size: 17px;
            text-align: center;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 25px;
            border-top: 1px solid #ffffff20;
        }

        .logout {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            border-radius: 9px;
            color: #ffceca;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .logout:hover {
            background: #a33d3225;
            color: #fff;
        }

        /* =========================
           MAIN CONTENT
        ========================= */

        .admin-main {
            flex: 1;
            min-width: 0;
            padding: 35px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .page-title h1 {
            color: #4a3021;
            font-family: 'Playfair Display', serif;
            font-size: 30px;
        }

        .page-title p {
            margin-top: 7px;
            color: #927963;
            font-size: 14px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            border: 1px solid #e8dbcb;
            border-radius: 12px;
            background: #fffdf9;
        }

        .profile-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #ead7c2;
            color: #68472f;
            font-size: 17px;
            font-weight: 700;
        }

        .profile-info strong {
            display: block;
            color: #4a3021;
            font-size: 13px;
        }

        .profile-info span {
            display: block;
            margin-top: 3px;
            color: #a0846b;
            font-size: 11px;
        }

        /* =========================
           WELCOME SECTION
        ========================= */

        .welcome-card {
            position: relative;
            overflow: hidden;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 30px 35px;
            margin-bottom: 30px;
            border-radius: 16px;
            background: linear-gradient(115deg, #65452f, #9a6b46);
            color: white;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-content span {
            color: #f0d2b2;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .welcome-content h2 {
            margin: 10px 0;
            font-family: 'Playfair Display', serif;
            font-size: 27px;
        }

        .welcome-content p {
            color: #f0dfd0;
            font-size: 13px;
            line-height: 1.7;
        }

        .welcome-decoration {
            color: #ffffff25;
            font-size: 85px;
            line-height: 1;
        }

        /* =========================
           SECTION TITLE
        ========================= */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .section-heading h3 {
            color: #4a3021;
            font-family: 'Playfair Display', serif;
            font-size: 20px;
        }

        .section-heading p {
            color: #a0846b;
            font-size: 12px;
        }

        /* =========================
           STATISTICS
        ========================= */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 32px;
        }

        .stat-card {
            padding: 22px;
            border: 1px solid #eee3d6;
            border-radius: 13px;
            background: #fffdf9;
            box-shadow: 0 4px 15px #4c311e08;
            transition: 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px #4c311e12;
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .stat-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border-radius: 11px;
            background: #f3e7d9;
            font-size: 20px;
        }

        .stat-label {
            color: #927963;
            font-size: 12px;
            font-weight: 600;
        }

        .stat-card h2 {
            margin-top: 7px;
            color: #4a3021;
            font-size: 23px;
            font-weight: 700;
        }

        .stat-card small {
            display: block;
            margin-top: 6px;
            color: #a58f7b;
            font-size: 11px;
        }

        /* =========================
           QUICK ACCESS
        ========================= */

        .quick-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 32px;
        }

        .quick-card {
            display: block;
            padding: 23px;
            border: 1px solid #eee3d6;
            border-radius: 13px;
            background: #fffdf9;
            box-shadow: 0 4px 15px #4c311e08;
            transition: 0.2s ease;
        }

        .quick-card:hover {
            transform: translateY(-3px);
            border-color: #c49a73;
            box-shadow: 0 8px 20px #4c311e12;
        }

        .quick-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            margin-bottom: 17px;
            border-radius: 12px;
            background: #f3e7d9;
            font-size: 22px;
        }

        .quick-card h4 {
            margin-bottom: 7px;
            color: #4a3021;
            font-size: 15px;
        }

        .quick-card p {
            min-height: 38px;
            margin-bottom: 16px;
            color: #927963;
            font-size: 12px;
            line-height: 1.6;
        }

        .quick-link {
            color: #a87950;
            font-size: 12px;
            font-weight: 700;
        }

        /* =========================
           RECENT ORDERS
        ========================= */

        .table-card {
            overflow: hidden;
            border: 1px solid #eee3d6;
            border-radius: 13px;
            background: #fffdf9;
            box-shadow: 0 4px 15px #4c311e08;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 20px 23px;
            border-bottom: 1px solid #eee5dc;
        }

        .table-header h3 {
            color: #4a3021;
            font-family: 'Playfair Display', serif;
            font-size: 18px;
        }

        .table-header a {
            color: #a87950;
            font-size: 12px;
            font-weight: 700;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        thead {
            background: #f8f4ed;
        }

        th,
        td {
            padding: 16px 20px;
            text-align: left;
            font-size: 12px;
        }

        th {
            color: #80634d;
            font-weight: 700;
        }

        td {
            border-top: 1px solid #f0e8df;
            color: #684d3b;
        }

        .empty {
            padding: 35px;
            color: #a0846b;
            text-align: center;
        }

        .empty-icon {
            display: block;
            margin-bottom: 10px;
            font-size: 30px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #eee8df;
            color: #72563f;
            font-size: 10px;
            font-weight: 700;
            text-transform: capitalize;
            white-space: nowrap;
        }

        .status-diproses {
            background: #e8efe9;
            color: #3e7152;
        }

        .status-siap_diambil {
            background: #e8edf3;
            color: #4f6e8c;
        }

        .status-selesai {
            background: #e4f0e7;
            color: #34734b;
        }

        .status-dibatalkan {
            background: #f7e7e4;
            color: #a34d43;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 1100px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .admin-main {
                padding: 30px 25px;
            }
        }

        @media (max-width: 800px) {
            .admin-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
                padding: 20px;
            }

            .brand {
                padding-bottom: 18px;
            }

            .menu-label {
                margin-top: 20px;
            }

            .sidebar-menu {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .sidebar-bottom {
                margin-top: 15px;
                padding-top: 10px;
            }

            .admin-main {
                padding: 25px 20px;
            }
        }

        @media (max-width: 600px) {
            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-title h1 {
                font-size: 25px;
            }

            .welcome-card {
                padding: 25px;
            }

            .welcome-content h2 {
                font-size: 22px;
            }

            .welcome-decoration {
                font-size: 55px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-card h2 {
                font-size: 19px;
            }

            .quick-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .quick-card {
                padding: 19px;
            }
        }

        @media (max-width: 380px) {
            .sidebar-menu {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <h2>SEMPAT.</h2>
            <p>Sejenak Melepas Penat</p>
        </div>

        <p class="menu-label">Menu Utama</p>

        <nav class="sidebar-menu">

            <a href="kasir_dashboard.php" class="active">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="transaksi_baru.php">
                <span class="menu-icon">＋</span>
                Transaksi Baru
            </a>

            <a href="antrean_pesanan.php">
                <span class="menu-icon">☷</span>
                Antrean Pesanan
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php" class="logout">
                <span class="menu-icon">↪</span>
                Logout
            </a>
        </div>

    </aside>


    <!-- KONTEN UTAMA -->
    <main class="admin-main">

        <!-- HEADER -->
        <header class="topbar">

            <div class="page-title">
                <h1>Dashboard Kasir</h1>
                <p>Kelola transaksi dan pesanan pelanggan SEMPAT Coffee.</p>
            </div>

            <div class="profile">
                <div class="profile-avatar">
                    <?= strtoupper(substr($namaKasir, 0, 1)); ?>
                </div>

                <div class="profile-info">
                    <strong><?= $namaKasir; ?></strong>
                    <span>Kasir SEMPAT Coffee</span>
                </div>
            </div>

        </header>


        <!-- WELCOME -->
        <section class="welcome-card">

            <div class="welcome-content">
                <span>SEMPAT COFFEE · CASHIER PANEL</span>

                <h2>Selamat bekerja, <?= $namaKasir; ?>!</h2>

                <p>
                    Semoga hari ini berjalan lancar.
                    Berikan pelayanan terbaik dan buat setiap pelanggan
                    menikmati waktunya bersama SEMPAT.
                </p>
            </div>

            <div class="welcome-decoration">
                ☕
            </div>

        </section>


<!-- RINGKASAN TRANSAKSI -->
<section>

    <div class="section-heading">
        <h3>Ringkasan Hari Ini</h3>
        <p>Informasi aktivitas kasir</p>
    </div>


    <div class="stats-grid">

        <!-- PESANAN MENUNGGU ACC -->
            <a href="antrean_pesanan.php" class="stat-card" style="display: block; text-decoration: none;">
                <div class="stat-top">
                    <span class="stat-label">Pesanan Menunggu ACC</span>
                    <div class="stat-icon">📋</div>
                </div>

                <h2><?= $totalMenungguACC; ?></h2>

                <small>
                    Pesanan yang perlu dikonfirmasi
                </small>
            </a>


        <!-- TRANSAKSI HARI INI -->
        <div class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Transaksi Hari Ini</span>
                <div class="stat-icon">🧾</div>
            </div>

            <h2><?= $totalTransaksi; ?></h2>

            <small>
                Total transaksi tercatat hari ini
            </small>

        </div>


        <!-- TOTAL PENJUALAN -->
        <div class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Total Penjualan</span>
                <div class="stat-icon">💰</div>
            </div>

            <h2><?= $formatPenjualan; ?></h2>

            <small>
                Total pendapatan hari ini
            </small>

        </div>


        <!-- PESANAN DIPROSES -->
        <div class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Pesanan Diproses</span>
                <div class="stat-icon">☕</div>
            </div>

            <h2><?= $totalDiproses; ?></h2>

            <small>
                Pesanan yang sedang dikerjakan
            </small>

        </div>




        <!-- MEMBER / NON-MEMBER -->
        <div class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Member / Non-member</span>
                <div class="stat-icon">👥</div>
            </div>

            <h2><?= $totalMember; ?> / <?= $totalNonMember; ?></h2>

            <small>
                Member / non-member hari ini
            </small>

        </div>

    </div>

</section>


        <!-- AKSES CEPAT -->
        <section>

            <div class="section-heading">
                <h3>Akses Cepat</h3>
                <p>Pilih aktivitas yang ingin dilakukan</p>
            </div>

            <div class="quick-grid">

                <a href="transaksi_baru.php" class="quick-card">
                    <div class="quick-icon">＋</div>

                    <h4>Transaksi Baru</h4>

                    <p>
                        Buat pesanan baru dan catat transaksi pelanggan.
                    </p>

                    <span class="quick-link">
                        Mulai Transaksi →
                    </span>
                </a>


                <a href="antrean_pesanan.php" class="quick-card">
                    <div class="quick-icon">☷</div>

                    <h4>Antrean Pesanan</h4>

                    <p>
                        Pantau pesanan pelanggan dan periksa statusnya.
                    </p>

                    <span class="quick-link">
                        Lihat Antrean →
                    </span>
                </a>

            </div>

        </section>


        <!-- PESANAN TERBARU -->
        <section>

            <div class="table-card">

                <div class="table-header">
                    <h3>Pesanan Terbaru</h3>

                    <a href="antrean_pesanan.php">
                        Lihat Semua →
                    </a>
                </div>

                <div class="table-wrap">
                    <table>

                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Pelanggan</th>
                                <th>Jenis Pelanggan</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (mysqli_num_rows($queryPesananTerbaru) === 0): ?>
                                <tr>
                                    <td colspan="5" class="empty">
                                        <span class="empty-icon">☕</span>
                                        Belum ada pesanan terbaru.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php while ($pesanan = mysqli_fetch_assoc($queryPesananTerbaru)): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($pesanan['id_pesanan'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <br>
                                            <small><?= htmlspecialchars($pesanan['tgl_pesan'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($pesanan['nama_pemesan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <?= $pesanan['id_user'] !== null ? 'Member' : 'Non-member'; ?>
                                        </td>
                                        <td><?= 'Rp ' . number_format((int) $pesanan['total_harga'], 0, ',', '.'); ?></td>
                                        <td>
                                            <span class="status status-<?= htmlspecialchars($pesanan['status_pesanan'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?= htmlspecialchars(ucwords(str_replace('_', ' ', $pesanan['status_pesanan'])), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>

                    </table>
                </div>

            </div>

        </section>

    </main>

</div>

</body>
</html>
