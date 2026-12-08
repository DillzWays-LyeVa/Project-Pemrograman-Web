
<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';

wajibLogin(['admin']);

// Format rupiah
function rupiahAdmin($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Escape HTML
function eAdmin($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Ringkasan pembelian hari ini
$query_pembelian = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE DATE(tgl_pesan) = CURDATE()
");

$pembelian_hari_ini = mysqli_fetch_assoc($query_pembelian)['total'] ?? 0;

// Total pemasukan hari ini
// Hanya transaksi selesai dengan pembayaran diterima
$query_pemasukan = mysqli_query($conn, "
    SELECT COALESCE(SUM(p.total_harga), 0) AS total
    FROM pesanan p
    INNER JOIN pembayaran b ON p.id_pesanan = b.id_pesanan
    WHERE DATE(p.tgl_pesan) = CURDATE()
    AND p.status_pesanan = 'selesai'
    AND b.status_bayar = 'diterima'
");

$pemasukan_hari_ini = mysqli_fetch_assoc($query_pemasukan)['total'] ?? 0;

// Jumlah pembelian selesai hari ini
$query_selesai = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE DATE(tgl_pesan) = CURDATE()
    AND status_pesanan = 'selesai'
");

$total_selesai = mysqli_fetch_assoc($query_selesai)['total'] ?? 0;

// Jumlah menu tersedia
$query_menu = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM menu
    WHERE status = 'tersedia'
    AND stok > 0
");

$total_menu = mysqli_fetch_assoc($query_menu)['total'] ?? 0;

// Jumlah stok menipis (1 sampai 5)
$query_stok_menipis = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM menu
    WHERE stok BETWEEN 1 AND 5
");

$total_stok_menipis = mysqli_fetch_assoc($query_stok_menipis)['total'] ?? 0;

// Riwayat pembelian dengan status akhir
$query_riwayat = mysqli_query($conn, "
    SELECT
        p.id_pesanan,
        p.nama_pemesan,
        p.tipe_pesanan,
        p.total_harga,
        p.status_pesanan,
        p.tgl_pesan,
        GROUP_CONCAT(
            CONCAT(d.jumlah, 'x ', m.nama_menu)
            SEPARATOR ', '
        ) AS detail_menu
    FROM pesanan p
    LEFT JOIN detail_pesanan d
        ON p.id_pesanan = d.id_pesanan
    LEFT JOIN menu m
        ON d.id_menu = m.id_menu
    WHERE p.status_pesanan IN (
        'selesai',
        'dibatalkan',
        'kadaluarsa'
    )
    GROUP BY
        p.id_pesanan,
        p.nama_pemesan,
        p.tipe_pesanan,
        p.total_harga,
        p.status_pesanan,
        p.tgl_pesan
    ORDER BY p.tgl_pesan DESC
    LIMIT 8
");

// Daftar stok menipis dan habis
$query_peringatan = mysqli_query($conn, "
    SELECT id_menu, nama_menu, kategori, stok, harga, status
    FROM menu
    WHERE stok <= 5
    ORDER BY stok ASC
    LIMIT 5
");

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin | SEMPAT Coffee</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<style>

:root {
    --cream: #f3e9dc;
    --paper: #fcf8f2;
    --brown: #493329;
    --dark: #30211c;
    --caramel: #b97852;
    --muted: #88766a;
    --border: #e7d9cb;
    --green: #547b58;
    --red: #ae5a50;
    --yellow: #b58a3b;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--cream);
    color: var(--brown);
    font-family: 'DM Sans', sans-serif;
}

/* LAYOUT */

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 255px;
    flex-shrink: 0;
    min-height: 100vh;
    padding: 30px 20px;
    background: var(--dark);
    color: white;
    display: flex;
    flex-direction: column;
}

.sidebar-brand {
    padding: 0 12px 30px;
    border-bottom: 1px solid #574239;
    margin-bottom: 30px;
}

.sidebar-brand h2 {
    margin: 0;
    color: white;
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    letter-spacing: 2px;
}

.sidebar-brand span {
    color: #d69a73;
}

.sidebar-brand p {
    color: #bba99b;
    font-size: 10px;
    letter-spacing: 2px;
    margin-top: 8px;
}

.sidebar-label {
    padding: 0 12px;
    margin: 12px 0;
    color: #a99688;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 2px;
}

.sidebar a {
    display: block;
    padding: 13px 14px;
    margin-bottom: 5px;
    border-radius: 5px;
    color: #e0d0c4;
    font-size: 12px;
    font-weight: 600;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #64493b;
    color: white;
}

.sidebar a.logout {
    margin-top: auto;
    color: #e5a69e;
}

/* MAIN */

.admin-main {
    flex: 1;
    min-width: 0;
    padding: 35px;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.page-heading span {
    color: var(--caramel);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 2px;
}

.page-heading h1 {
    margin: 8px 0;
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: 34px;
    font-weight: 500;
}

.page-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
}

/* DATE */

.date-label {
    padding: 12px 16px;
    border: 1px solid var(--border);
    border-radius: 5px;
    background: var(--paper);
    color: var(--brown);
    font-size: 12px;
}

/* STATS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 35px;
}

.stat-card {
    padding: 23px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--paper);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}

.stat-icon {
    width: 37px;
    height: 37px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--cream);
    font-size: 17px;
}

.stat-card h3 {
    margin: 17px 0 8px;
    color: var(--muted);
    font-size: 11px;
    font-weight: 600;
}

.stat-card p {
    margin: 0;
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 600;
}

.stat-card small {
    display: block;
    margin-top: 8px;
    color: var(--muted);
    font-size: 10px;
}

/* SECTION */

.dashboard-section {
    margin-bottom: 30px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
    gap: 10px;
}

.section-heading h2 {
    margin: 0;
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    font-weight: 600;
}

.section-heading a {
    color: var(--caramel);
    font-size: 11px;
    font-weight: 700;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--paper);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

thead {
    background: #eee3d7;
}

th {
    padding: 15px;
    text-align: left;
    color: var(--brown);
    font-size: 10px;
    letter-spacing: .5px;
    white-space: nowrap;
}

td {
    padding: 16px 15px;
    border-top: 1px solid #eee5dc;
    color: var(--brown);
    font-size: 11px;
    vertical-align: middle;
}

td small {
    display: block;
    margin-top: 5px;
    color: var(--muted);
    font-size: 10px;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.status-selesai {
    background: #e6f0e5;
    color: var(--green);
}

.status-dibatalkan {
    background: #f9e8e5;
    color: var(--red);
}

.status-kadaluarsa {
    background: #f8efd9;
    color: var(--yellow);
}

/* STOCK */

.stock-layout {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 20px;
}

.stock-card {
    padding: 22px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--paper);
}

.stock-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #eee5dc;
}

.stock-item:last-child {
    border-bottom: 0;
}

.stock-item strong {
    display: block;
    color: var(--brown);
    font-size: 12px;
}

.stock-item small {
    display: block;
    margin-top: 5px;
    color: var(--muted);
    font-size: 10px;
}

.stock-count {
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.stock-low {
    color: var(--yellow);
}

.stock-empty {
    color: var(--red);
}

/* QUICK LINKS */

.quick-links {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.quick-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 17px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: var(--paper);
    color: var(--brown);
    transition: .2s;
}

.quick-link:hover {
    border-color: var(--caramel);
    transform: translateY(-2px);
}

.quick-link .quick-icon {
    font-size: 22px;
}

.quick-link strong {
    display: block;
    font-size: 12px;
}

.quick-link small {
    display: block;
    margin-top: 5px;
    color: var(--muted);
    font-size: 10px;
}

/* EMPTY */

.empty-data {
    padding: 25px;
    color: var(--muted);
    text-align: center;
    font-size: 12px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 800px) {
    .admin-layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
    }

    .sidebar a.logout {
        margin-top: 10px;
    }

    .admin-main {
        padding: 25px 18px;
    }

    .stock-layout {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 500px) {
    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .stat-card {
        padding: 15px;
    }

    .stat-card p {
        font-size: 21px;
    }

    .page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-heading h1 {
        font-size: 29px;
    }

    .quick-links {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <h2>SEMPAT<span>.</span></h2>
            <p>ADMINISTRATION PANEL</p>
        </div>

        <div class="sidebar-label">MENU UTAMA</div>

        <a href="admin_dashboard.php" class="active">
            ◈ &nbsp; Dashboard
        </a>

        <a href="menu/kelola_menu.php">
            ☕ &nbsp; Kelola Menu
        </a>

        <a href="staff/kelola_staff.php">
            ▦ &nbsp; Kelola Staff
        </a>

        <div class="sidebar-label">LAPORAN</div>

        <a href="laporan/riwayat_penjualan.php">
            ◷ &nbsp; Riwayat Penjualan
        </a>

        <a href="laporan/catatan_pengeluaran.php">
            ▤ &nbsp; Catatan Pengeluaran
        </a>

        <a href="../auth/logout.php" class="logout">
            ↪ &nbsp; Logout
        </a>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <!-- HEADER -->
        <div class="page-heading">

            <div>
                <span>ADMINISTRATION OVERVIEW</span>
                <h1>Dashboard</h1>
                <p>Selamat datang kembali! Berikut ringkasan aktivitas SEMPAT Coffee.</p>
            </div>

            <div class="date-label">
                ◷ &nbsp; <?= date('d F Y'); ?>
            </div>

        </div>


        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-top">
                    <h3>Pembelian Hari Ini</h3>
                    <div class="stat-icon">🛍️</div>
                </div>

                <p><?= number_format($pembelian_hari_ini); ?></p>
                <small>Total transaksi masuk hari ini</small>

            </div>


            <div class="stat-card">

                <div class="stat-top">
                    <h3>Pemasukan Hari Ini</h3>
                    <div class="stat-icon">💰</div>
                </div>

                <p style="font-size: 22px;">
                    <?= rupiahAdmin($pemasukan_hari_ini); ?>
                </p>

                <small>Transaksi selesai dan dibayar</small>

            </div>


            <div class="stat-card">

                <div class="stat-top">
                    <h3>Pembelian Selesai</h3>
                    <div class="stat-icon">✓</div>
                </div>

                <p><?= number_format($total_selesai); ?></p>
                <small>Transaksi selesai hari ini</small>

            </div>


            <div class="stat-card">

                <div class="stat-top">
                    <h3>Stok Menipis</h3>
                    <div class="stat-icon">⚠</div>
                </div>

                <p><?= number_format($total_stok_menipis); ?></p>
                <small>Menu dengan stok 1–5 unit</small>

            </div>

        </section>


        <!-- PURCHASE HISTORY -->
        <section class="dashboard-section">

            <div class="section-heading">
                <h2>Riwayat Pembelian</h2>
                <a href="laporan/riwayat_penjualan.php">Lihat Selengkapnya →</a>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>KODE PEMBELIAN</th>
                            <th>PEMESAN</th>
                            <th>DETAIL MENU</th>
                            <th>TOTAL</th>
                            <th>TANGGAL</th>
                            <th>STATUS PEMBELIAN</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($query_riwayat && mysqli_num_rows($query_riwayat) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($query_riwayat)): ?>

                            <tr>

                                <td>
                                    <strong>
                                        #<?= eAdmin($row['id_pesanan']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= eAdmin($row['nama_pemesan']); ?>
                                    <small>
                                        <?= $row['tipe_pesanan'] === 'dine_in' ? 'Dine-in' : 'Pickup'; ?>
                                    </small>
                                </td>

                                <td>
                                    <?= eAdmin($row['detail_menu'] ?? '-'); ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= rupiahAdmin($row['total_harga']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= date('d/m/Y H:i', strtotime($row['tgl_pesan'])); ?>
                                </td>

                                <td>

                                    <?php if ($row['status_pesanan'] === 'selesai'): ?>

                                        <span class="status status-selesai">
                                            Selesai
                                        </span>

                                    <?php elseif ($row['status_pesanan'] === 'dibatalkan'): ?>

                                        <span class="status status-dibatalkan">
                                            Dibatalkan
                                        </span>

                                    <?php else: ?>

                                        <span class="status status-kadaluarsa">
                                            Kadaluarsa
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada riwayat pembelian.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- STOCK AND QUICK ACCESS -->
        <section class="dashboard-section">

            <div class="stock-layout">

                <!-- STOCK ALERT -->
                <div class="stock-card">

                    <?php if ($query_peringatan && mysqli_num_rows($query_peringatan) > 0): ?>

                        <?php while ($stok = mysqli_fetch_assoc($query_peringatan)): ?>

                            <div class="stock-item">

                                <div>
                                    <strong>
                                        <?= eAdmin($stok['nama_menu']); ?>
                                    </strong>

                                    <small>
                                        <?= eAdmin($stok['kategori']); ?>
                                    </small>
                                </div>

                                <span class="stock-count <?= $stok['stok'] == 0 ? 'stock-empty' : 'stock-low'; ?>">

                                    <?= $stok['stok'] == 0 ? 'Habis' : 'Sisa ' . $stok['stok']; ?>

                                </span>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="empty-data">
                            Semua stok dalam kondisi aman.
                        </div>

                    <?php endif; ?>

                </div>


                <!-- QUICK ACCESS -->
                <div class="quick-links">

                    <a href="menu/kelola_menu.php" class="quick-link">
                        <span class="quick-icon">☕</span>
                        <div>
                            <strong>Kelola Menu</strong>
                            <small>Tambah dan edit menu</small>
                        </div>
                    </a>

                    <a href="
                    staff/kelola_staff.php" class="quick-link">
                        <span class="quick-icon">▦</span>
                        <div>
                            <strong>Kelola Staff</strong>
                            <small>CRUD Akun Staff</small>
                        </div>
                    </a>


                    <a href="laporan/riwayat_penjualan.php" class="quick-link">
                        <span class="quick-icon">◷</span>
                        <div>
                            <strong>Riwayat Penjualan</strong>
                            <small>Periksa Riwayat Penjualan</small>
                        </div>
                    </a>

                    <a href="laporan/catatan_pengeluaran.php" class="quick-link">
                        <span class="quick-icon">▤</span>
                        <div>
                            <strong>Catatan Pengeluaran</strong>
                            <small>Catat biaya operasional</small>
                        </div>
                    </a>

                </div>

            </div>

        </section>

    </main>

</div>

</body>
</html>
