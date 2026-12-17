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

// Ringkasan pembelian hari ini — mengikuti status pada riwayat_penjualan.php
$query_pembelian = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE DATE(tgl_pesan) = CURDATE()
      AND status_pesanan IN ('diproses', 'siap_diambil', 'selesai')
");
$pembelian_hari_ini = $query_pembelian
    ? (int) (mysqli_fetch_assoc($query_pembelian)['total'] ?? 0)
    : 0;

// Pemasukan hari ini — mengikuti perhitungan penjualan pada riwayat_penjualan.php
$query_pemasukan = mysqli_query($conn, "
    SELECT COALESCE(SUM(total_harga), 0) AS total
    FROM pesanan
    WHERE DATE(tgl_pesan) = CURDATE()
      AND status_pesanan IN ('diproses', 'siap_diambil', 'selesai')
");
$pemasukan_hari_ini = $query_pemasukan
    ? (float) (mysqli_fetch_assoc($query_pemasukan)['total'] ?? 0)
    : 0;

// Total akun staff
$query_total_staff = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM users
    WHERE role IN ('admin', 'kasir')
");
$total_staff = $query_total_staff
    ? (int) (mysqli_fetch_assoc($query_total_staff)['total'] ?? 0)
    : 0;

// Total akun pelanggan/member
$query_total_member = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'pelanggan'
");
$total_member = $query_total_member
    ? (int) (mysqli_fetch_assoc($query_total_member)['total'] ?? 0)
    : 0;

// Jumlah menu tersedia
$query_menu = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM menu
    WHERE status = 'tersedia'
    AND stok > 0
");

$total_menu = mysqli_fetch_assoc($query_menu)['total'] ?? 0;

// Jumlah menu aktif yang perlu disiapkan (stok 0 sampai 5).
// Baris penanda kategori seperti KP-000 tidak dihitung sebagai produk.
$query_stok_menipis = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM menu
    WHERE stok <= 5
      AND aktif = 1
      AND id_menu NOT LIKE '%-000'
");

$total_stok_menipis = $query_stok_menipis
    ? (int) (mysqli_fetch_assoc($query_stok_menipis)['total'] ?? 0)
    : 0;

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
        'diproses',
        'siap_diambil',
        'selesai'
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

// Daftar produk yang stoknya perlu disiapkan.
// Baris penanda kategori (akhiran -000) dikecualikan.
$query_peringatan = mysqli_query($conn, "
    SELECT id_menu, nama_menu, kategori, stok, harga, status
    FROM menu
    WHERE stok <= 5
      AND aktif = 1
      AND id_menu NOT LIKE '%-000'
    ORDER BY stok ASC, nama_menu ASC
    LIMIT 999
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

<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
    padding: 0 12px 25px;
    border-bottom: 1px solid rgba(243,221,226,.16);
    margin-bottom: 25px;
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
        position: relative;
        width: 100%;
        flex: 0 0 auto;
        min-height: auto;
        padding: 20px 16px;
    }

    .sidebar-brand {
        padding-bottom: 15px;
        margin-bottom: 14px;
    }

    .sidebar-label {
        margin-top: 10px;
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



/* =========================================
   SEMPAT COFFEE — CUTE MODERN CHERRY NOIR
   Bebas Neue + Open Sans
========================================= */
:root {
    --cream: #F5F2EF;
    --paper: #FFFCFA;
    --brown: #242124;
    --dark: #242124;
    --caramel: #C52E50;
    --muted: #82777C;
    --border: #D9D5D2;
    --green: #64866F;
    --red: #C52E50;
    --yellow: #B58A3B;
    --cherry: #C52E50;
    --blush: #F3DDE2;
}
body {
    background: var(--cream);
    color: var(--brown);
    font-family: 'Open Sans', Arial, sans-serif;
}
.sidebar {
    position: sticky;
    top: 0;
    align-self: flex-start;
    width: 258px;
    flex: 0 0 258px;
    min-height: 100vh;
    padding: 30px 19px 24px;
    background: #242124;
    color: #FFFCFA;
    box-shadow: 8px 0 28px rgba(36,33,36,.10);
    border-right: 1px solid rgba(243,221,226,.10);
}
.sidebar-brand h2,
.page-heading h1,
.section-heading h2 {
    font-family: 'Bebas Neue', sans-serif;
    font-weight: 400;
    letter-spacing: .045em;
}
.sidebar-brand h2 { font-size: 31px; letter-spacing: .08em; }
.sidebar-brand span { color: #F3DDE2; }
.sidebar-brand p {
    margin: 7px 0 0;
    color: #BDB4B7;
    font-family: 'Open Sans', sans-serif;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 2px;
}
.sidebar-label {
    padding: 0 12px;
    margin: 13px 0 9px;
    color: #A99EA2;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.8px;
}
.sidebar a {
    display: flex;
    align-items: center;
    min-height: 45px;
    margin: 4px 0;
    padding: 11px 14px;
    border: 1px solid transparent;
    border-radius: 13px;
    color: #E8E1E3;
    font-family: 'Open Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background .2s ease, color .2s ease, transform .2s ease, border-color .2s ease;
}
.sidebar a:hover,
.sidebar a.active {
    background: var(--cherry);
    border-color: rgba(255,252,250,.12);
    color: #fff;
    transform: translateX(2px);
    box-shadow: 0 7px 18px rgba(197,46,80,.22);
}
.sidebar a.logout {
    margin-top: auto;
    border-color: rgba(243,221,226,.15);
    color: #F3DDE2;
}
.sidebar a.logout:hover {
    background: rgba(197,46,80,.16);
    border-color: rgba(197,46,80,.5);
    color: #fff;
    box-shadow: none;
}
.admin-main { padding: 38px clamp(20px, 3vw, 48px) 50px; }
.page-heading { margin-bottom: 27px; }
.page-heading span {
    color: var(--cherry);
    font-family: 'Open Sans', sans-serif;
    font-weight: 800;
    letter-spacing: 2.2px;
}
.page-heading h1 {
    color: var(--brown);
    font-size: 42px;
    margin: 7px 0 5px;
}
.page-heading p { color: var(--muted); font-size: 13px; }
.date-label {
    border: 1px solid #E8DDE0;
    border-radius: 999px;
    background: var(--paper);
    color: #69565D;
    padding: 11px 17px;
}
.stats-grid {
    gap: 16px;
    margin-bottom: 36px;
}
.stat-card {
    position: relative;
    display: block;
    min-width: 0;
    padding: 21px 22px 20px;
    border: 1px solid var(--border);
    border-radius: 18px;
    background: var(--paper);
    box-shadow: 0 9px 26px rgba(65,24,37,.055);
    text-decoration: none;
    color: inherit;
    overflow: hidden;
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.stat-card::before {
    content: "";
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 5px;
    background: var(--cherry);
}
.stat-card-link:hover {
    transform: translateY(-4px);
    border-color: #E5B9C5;
    box-shadow: 0 14px 30px rgba(65,24,37,.10);
}
.stat-top { align-items: center; }
.stat-card h3 {
    margin: 0;
    color: #766970;
    font: 700 12px 'Open Sans', sans-serif;
}
.stat-icon {
    width: 39px; height: 39px;
    border-radius: 13px;
    background: var(--blush);
    color: var(--cherry);
    font-size: 18px;
}
.stat-card p {
    margin: 17px 0 5px;
    color: var(--brown);
    font: 400 35px 'Bebas Neue', sans-serif;
    letter-spacing: .025em;
    line-height: 1.05;
}
.stat-card p.stat-value-money {
    font-size: clamp(20px, 1.7vw, 29px);
    letter-spacing: 0;
    overflow-wrap: anywhere;
}
.stat-card small {
    margin-top: 8px;
    color: var(--muted);
    font: 500 10px 'Open Sans', sans-serif;
}
.stat-card-arrow {
    position: absolute;
    right: 20px;
    bottom: 17px;
    color: #C52E50;
    font-size: 17px;
    opacity: .75;
}
.stat-card-member::before { background: #8B7890; }
.stat-card-staff::before { background: #8A9A83; }
.dashboard-section { margin-bottom: 32px; }
.section-heading { margin-bottom: 15px; }
.section-heading h2 { font-size: 28px; color: var(--brown); }
.section-heading a {
    color: var(--cherry);
    text-decoration: none;
    font: 700 11px 'Open Sans', sans-serif;
}
.section-heading a:hover { text-decoration: underline; }
.table-wrapper, .stock-card, .quick-link {
    border: 1px solid var(--border);
    border-radius: 17px;
    background: var(--paper);
    box-shadow: 0 8px 24px rgba(65,24,37,.045);
}
thead { background: var(--blush); }
th {
    color: #633747;
    font: 800 10px 'Open Sans', sans-serif;
    letter-spacing: .7px;
}
td {
    color: #554A4F;
    font: 500 11px 'Open Sans', sans-serif;
}
tbody tr:hover { background: #FFF7F8; }
.status { border-radius: 999px; padding: 7px 11px; }
.status-diproses { background: #FCE9EE; color: #A92D4B; }
.status-siap_diambil { background: #E9EEF5; color: #526F91; }
.status-selesai { background: #E7F1E9; color: #39734D; }
.stock-card { padding: 22px; }
.stock-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding-bottom: 17px;
    margin-bottom: 4px;
    border-bottom: 1px solid #F0E7E9;
}
.stock-card-title {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.stock-card-title h3 {
    margin: 0;
    color: var(--brown);
    font: 400 27px 'Bebas Neue', sans-serif;
    letter-spacing: .045em;
}
.stock-alert-count {
    display: inline-flex;
    align-items: center;
    padding: 7px 11px;
    border-radius: 999px;
    background: var(--blush);
    color: var(--cherry);
    font: 700 10px 'Open Sans', sans-serif;
}
.stock-update-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 15px;
    border-radius: 999px;
    background: var(--cherry);
    color: #fff;
    text-decoration: none;
    font: 700 11px 'Open Sans', sans-serif;
    transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
}
.stock-update-link:hover {
    background: #A92342;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 7px 16px rgba(197,46,80,.2);
}
.stock-item {
    border-color: #F0E7E9;
    padding: 16px 0;
}
.stock-item strong { color: var(--brown); font-family: 'Open Sans', sans-serif; }
.stock-item small { color: var(--muted); }
.stock-current {
    display: block;
    margin-top: 5px;
    color: var(--muted);
    font: 500 10px 'Open Sans', sans-serif;
}
.stock-current b { color: var(--brown); font-weight: 800; }
.stock-count {
    padding: 7px 11px;
    border-radius: 999px;
    background: #FFF0F1;
}
.stock-low {
    color: #A66B16;
    background: #FFF2DF;
}
.stock-empty {
    color: var(--cherry);
    background: var(--blush);
}
.stock-empty-state {
    padding: 24px 10px;
    color: var(--muted);
    text-align: center;
    font: 500 12px 'Open Sans', sans-serif;
}
@media(max-width: 520px) {
    .stock-card-header { align-items: flex-start; flex-direction: column; }
    .stock-card-title { align-items: flex-start; flex-direction: column; gap: 7px; }
    .stock-card-title h3 { font-size: 25px; }
    .stock-update-link { width: 100%; }
    .stock-item { align-items: flex-start; }
    .stock-count { font-size: 10px; }
}
.quick-link {
    border-radius: 14px;
    text-decoration: none;
    transition: .2s ease;
}
.quick-link:hover {
    border-color: #E5B9C5;
    background: #FFF7F8;
    transform: translateY(-3px);
}
.quick-link strong { color: var(--brown); font-family: 'Open Sans', sans-serif; }
.quick-link .quick-icon { color: var(--cherry); }
@media(max-width: 800px) {
    .sidebar { border-radius: 0 0 18px 18px; }
    .admin-main { padding: 25px 18px 38px; }
}
@media(max-width: 500px) {
    .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
    .stat-card { padding: 16px 14px; border-radius: 14px; }
    .stat-card h3 { font-size: 10px; }
    .stat-card p { font-size: 29px; }
    .stat-card p.stat-value-money { font-size: 19px; }
    .stat-card-arrow { right: 12px; bottom: 12px; }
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

            <a href="laporan/riwayat_penjualan.php?periode=hari_ini" class="stat-card stat-card-link stat-card-sales">
                <div class="stat-top">
                    <h3>Pembelian Hari Ini</h3>
                    <div class="stat-icon">🛍</div>
                </div>
                <p><?= number_format($pembelian_hari_ini); ?></p>
                <small>Lihat transaksi hari ini</small>
                <span class="stat-card-arrow">↗</span>
            </a>

            <a href="laporan/riwayat_penjualan.php?periode=hari_ini" class="stat-card stat-card-link stat-card-income">
                <div class="stat-top">
                    <h3>Pemasukan Hari Ini</h3>
                    <div class="stat-icon">♥</div>
                </div>
                <p class="stat-value-money"><?= rupiahAdmin($pemasukan_hari_ini); ?></p>
                <small>Nilai penjualan hari ini</small>
                <span class="stat-card-arrow">↗</span>
            </a>

            <a href="staff/kelola_staff.php" class="stat-card stat-card-link stat-card-staff">
                <div class="stat-top">
                    <h3>Total Staff</h3>
                    <div class="stat-icon">♙</div>
                </div>
                <p><?= number_format($total_staff); ?></p>
                <small>Kelola akun staff</small>
                <span class="stat-card-arrow">↗</span>
            </a>

            <div class="stat-card stat-card-member">
                <div class="stat-top">
                    <h3>Total Member</h3>
                    <div class="stat-icon">♡</div>
                </div>
                <p><?= number_format($total_member); ?></p>
                <small>Pengguna dengan role pelanggan</small>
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

                                    <span class="status status-<?= eAdmin($row['status_pesanan']); ?>">
                                        <?= eAdmin(ucwords(str_replace('_', ' ', $row['status_pesanan']))); ?>
                                    </span>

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

                    <div class="stock-card-header">
                        <div class="stock-card-title">
                            <h3>Stok Perlu Disiapkan</h3>
                            <span class="stock-alert-count">
                                <?= number_format($total_stok_menipis); ?> menu perlu perhatian
                            </span>
                        </div>

                        <a href="menu/kelola_menu.php" class="stock-update-link">
                            Perbarui Stok <span aria-hidden="true">→</span>
                        </a>
                    </div>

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
                                    <span class="stock-current">
                                        Stok saat ini: <b><?= number_format((int)$stok['stok']); ?> unit</b>
                                    </span>
                                </div>

                                <span class="stock-count <?= (int)$stok['stok'] === 0 ? 'stock-empty' : 'stock-low'; ?>">
                                    <?= (int)$stok['stok'] === 0 ? 'Habis' : 'Menipis'; ?>
                                </span>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="stock-empty-state">
                            Semua stok dalam kondisi aman. Tidak ada menu yang perlu disiapkan.
                        </div>

                    <?php endif; ?>

                </div>



            </div>

        </section>

    </main>

</div>

</body>
</html>