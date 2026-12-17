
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

    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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

        .admin-layout { display: block; min-height: 100vh; }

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
            width: 100%;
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

        /* SEMPAT COFFEE — CHERRY NOIR VISUAL SYSTEM */
        :root { --cherry:#b93456; --cherry-dark:#922943; --ink:#211d1f; --cream:#f7f3f0; --paper:#fffdfb; --line:#eadfe0; --muted:#8d8183; --shadow:0 10px 28px rgba(49,25,32,.06); }
        body { background:var(--cream)!important; color:var(--ink)!important; font-family:'DM Sans',sans-serif!important; }
        .page-heading h1,.page-title h1 { color:var(--ink)!important; font-family:'Oswald','Arial Narrow',sans-serif!important; font-weight:600!important; letter-spacing:.4px; text-transform:uppercase; }
        .eyebrow { color:var(--cherry)!important; letter-spacing:2.2px!important; font-weight:700; }
        .page-heading p,.page-title p,.muted { color:var(--muted)!important; }
        .panel,.pending-section,.queue-summary-item,.queue-filter,.table-wrap,.table-card,.stat-card,.quick-card,.profile { border-color:var(--line)!important; background:var(--paper)!important; box-shadow:var(--shadow)!important; }
        .panel h2,.pending-heading h2,.pending-card h3,.section-heading h3,.table-header h3,.welcome-content h2,.queue-summary-item strong,.pending-total strong { color:var(--ink)!important; }
        .panel h2,.pending-heading h2,.section-heading h3,.table-header h3,.welcome-content h2 { font-family:'Oswald','Arial Narrow',sans-serif!important; letter-spacing:.2px; }
        .form-control,input,select,textarea { border-color:#dfd2d5!important; border-radius:10px!important; font-family:'DM Sans',sans-serif!important; }
        .form-control:focus,input:focus,select:focus,textarea:focus { border-color:var(--cherry)!important; box-shadow:0 0 0 3px rgba(185,52,86,.10)!important; outline:none; }
        .btn,button.btn { min-height:40px; border-radius:999px!important; font-family:'DM Sans',sans-serif!important; font-weight:700!important; transition:.2s ease; }
        .btn-dark,.btn-primary,.btn:not(.btn-outline) { background:var(--cherry)!important; color:#fff!important; border:1px solid var(--cherry)!important; }
        .btn-dark:hover,.btn-primary:hover,.btn:not(.btn-outline):hover { background:var(--cherry-dark)!important; border-color:var(--cherry-dark)!important; transform:translateY(-1px); }
        .btn-outline { border:1px solid #d9a4b2!important; background:#fffdfb!important; color:var(--cherry)!important; }
        .btn-outline:hover { background:#fbedf1!important; }
        .back-row { margin:0 0 22px; }
        .back-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:44px; padding:0 20px; border:1px solid var(--cherry)!important; border-radius:999px!important; background:transparent!important; color:var(--cherry)!important; text-decoration:none!important; font:700 13px 'DM Sans',sans-serif!important; letter-spacing:.1px; transition:.2s ease; }
        .back-button:hover { background:#fbedf1!important; color:var(--cherry-dark)!important; transform:translateY(-1px); }
        .status { border-radius:999px!important; }
        thead th { background:#f4e4e9!important; color:#68404b!important; }
        tbody tr:hover { background:#fff7f8!important; }
        .alert,.flash,.notice { border-radius:12px!important; }
        @media(max-width:700px) { .back-row{margin-bottom:17px;} .back-button{min-height:42px;padding:0 17px;} }

        .sidebar,.cashier-sidebar,.admin-sidebar { background:#211d1f!important; color:#f9eef1!important; box-shadow:5px 0 22px rgba(30,17,21,.08); }
        .brand h2 { color:#f2b8c7!important; font-family:'Oswald',sans-serif!important; letter-spacing:1.5px; }
        .brand p,.menu-label { color:#c8aeb5!important; }
        .sidebar-menu a { color:#eadde1!important; border-radius:10px!important; }
        .sidebar-menu a.active { background:var(--cherry)!important; color:#fff!important; }
        .sidebar-menu a:hover { background:#ffffff14!important; }
        .welcome-card { background:linear-gradient(115deg,#2a2024,#7f2c45)!important; border-radius:18px!important; }
        .welcome-content span { color:#f3b9c8!important; }
        .welcome-decoration { color:#ffffff25!important; }
        .stat-icon,.quick-icon,.profile-avatar { background:#f8e8ed!important; color:var(--cherry)!important; }
        .stat-card h2,.quick-card h4 { color:var(--ink)!important; }
        .quick-link,.table-header a { color:var(--cherry)!important; }
        .table-card thead { background:#f4e4e9!important; }
        .table-card th { color:#68404b!important; }
        .status-diproses,.status-selesai { background:#e8f0ea!important; color:#47745b!important; }
        .status-siap_diambil { background:#e9edf4!important; color:#526c8c!important; }
        .status-dibatalkan { background:#fbedf1!important; color:var(--cherry)!important; }
    
        /* SEMPAT — SIDEBAR KASIR | CUTE MODERN CHERRY NOIR */
        .sidebar {
            position: sticky !important;
            top: 0;
            align-self: flex-start;
            display: flex;
            flex-direction: column;
            flex: 0 0 258px;
            width: 258px;
            min-height: 100vh;
            padding: 30px 19px 24px;
            background: #242124 !important;
            color: #FFFCFA !important;
            border-right: 1px solid rgba(243,221,226,.10);
            box-shadow: 8px 0 28px rgba(36,33,36,.10);
        }
        .brand {
            padding: 0 12px 25px;
            margin: 0 0 25px;
            border-bottom: 1px solid rgba(243,221,226,.16);
        }
        .brand h2 {
            color: #FFFCFA !important;
            font-family: 'Bebas Neue', sans-serif !important;
            font-size: 31px;
            font-weight: 400;
            letter-spacing: .08em;
        }
        .brand p {
            margin-top: 7px;
            color: #BDB4B7 !important;
            font-family: 'Open Sans', sans-serif;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2px;
        }
        .menu-label {
            margin: 13px 10px 9px;
            color: #A99EA2 !important;
            font-family: 'Open Sans', sans-serif;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.8px;
        }
        .sidebar-menu { gap: 4px; }
        .sidebar-menu a,
        .logout {
            min-height: 45px;
            margin: 4px 0;
            padding: 11px 14px;
            border: 1px solid transparent;
            border-radius: 13px;
            color: #E8E1E3 !important;
            font-family: 'Open Sans', sans-serif;
            font-size: 12px;
            font-weight: 700;
            transition: background .2s ease, color .2s ease, transform .2s ease, border-color .2s ease;
        }
        .sidebar-menu a:hover {
            background: rgba(255,252,250,.08) !important;
            border-color: rgba(243,221,226,.12);
            color: #FFFFFF !important;
            transform: translateX(2px);
        }
        .sidebar-menu a.active {
            background: #C52E50 !important;
            border-color: rgba(255,252,250,.12);
            color: #FFFFFF !important;
            box-shadow: 0 7px 18px rgba(197,46,80,.22);
        }
        .menu-icon { color: #F3DDE2; }
        .sidebar-bottom {
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid rgba(243,221,226,.16);
        }
        .logout { color: #F3DDE2 !important; }
        .logout:hover {
            background: rgba(197,46,80,.16);
            border-color: rgba(197,46,80,.5);
            color: #FFFFFF !important;
        }
        @media (max-width: 800px) {
            .sidebar {
                position: relative !important;
                width: 100%;
                flex: 0 0 auto;
                min-height: auto;
                padding: 20px 16px;
            }
            .brand { padding-bottom: 15px; margin-bottom: 14px; }
            .sidebar-bottom { margin-top: 12px; padding-top: 10px; }
        }
.cashier-logout-wrap {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 14px;
}

.cashier-logout-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border: 1px solid #C52E50;
    border-radius: 999px;
    background: #FFFCFA;
    color: #C52E50;
    font-family: 'Open Sans', sans-serif;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s ease;
}

.cashier-logout-btn:hover {
    background: #C52E50;
    color: #FFFCFA;
}
.user-logout-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    margin-bottom: 20px;
}

.user-logout-container .user-info {
    flex: 1;
    min-width: 0;
}

.cashier-logout-btn {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 18px;
    border: 1px solid #C52E50;
    border-radius: 999px;
    background: #FFFCFA;
    color: #C52E50;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.cashier-logout-btn:hover {
    background: #C52E50;
    color: #FFFCFA;
}
    </style>
</head>

<body>

<div class="admin-layout">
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

                <div class="cashier-logout-wrap">
                    <a href="../auth/logout.php" class="cashier-logout-btn">
                        ↪ Logout
                    </a>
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

<style>
.admin-layout{display:block!important;width:100%;}.admin-main{width:100%;max-width:none;margin:0 auto;}
</style>
