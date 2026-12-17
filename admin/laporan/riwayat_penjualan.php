<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';

date_default_timezone_set('Asia/Jakarta');

wajibLogin(['admin']);

// ==========================================
// FILTER DAN PENCARIAN RIWAYAT
// ==========================================

$filter = $_GET['status'] ?? '';
$search = trim($_GET['cari'] ?? '');
$periode = $_GET['periode'] ?? '';
$allowedStatuses = ['diproses', 'siap_diambil', 'selesai'];
$allowedPeriods = ['hari_ini', 'minggu_ini', 'bulan', 'tahun'];

if (!in_array($periode, $allowedPeriods, true)) {
    $periode = '';
}

$bulan = filter_input(INPUT_GET, 'bulan', FILTER_VALIDATE_INT);
$tahun = filter_input(INPUT_GET, 'tahun', FILTER_VALIDATE_INT);
$tahunSekarang = (int) date('Y');
$bulan = ($bulan >= 1 && $bulan <= 12) ? $bulan : (int) date('n');
$tahun = ($tahun >= 2018 && $tahun <= $tahunSekarang + 1) ? $tahun : $tahunSekarang;

$dateStart = null;
$dateEnd = null;
$today = new DateTimeImmutable('today');

switch ($periode) {
    case 'hari_ini':
        $dateStart = $today->format('Y-m-d');
        $dateEnd = $today->modify('+1 day')->format('Y-m-d');
        break;
    case 'minggu_ini':
        // Minggu berjalan dimulai pada hari Senin.
        $dateStart = $today->modify('monday this week')->format('Y-m-d');
        $dateEnd = $today->modify('monday next week')->format('Y-m-d');
        break;
    case 'bulan':
        $monthStart = new DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan));
        $dateStart = $monthStart->format('Y-m-d');
        $dateEnd = $monthStart->modify('+1 month')->format('Y-m-d');
        break;
    case 'tahun':
        $dateStart = sprintf('%04d-01-01', $tahun);
        $dateEnd = sprintf('%04d-01-01', $tahun + 1);
        break;
}

$sql = "
    SELECT
        p.id_pesanan,
        p.tgl_pesan,
        p.nama_pemesan,
        p.id_user,
        p.tipe_pesanan,
        p.total_harga,
        p.status_pesanan,
        b.metode,
        b.jumlah_bayar,
        b.status_bayar
    FROM pesanan AS p
    LEFT JOIN pembayaran AS b ON b.id_pesanan = p.id_pesanan
    WHERE p.status_pesanan IN ('diproses', 'siap_diambil', 'selesai')
";

$params = [];
$types = '';

if ($dateStart !== null && $dateEnd !== null) {
    $sql .= " AND p.tgl_pesan >= ? AND p.tgl_pesan < ?";
    $params[] = $dateStart;
    $params[] = $dateEnd;
    $types .= 'ss';
}

if (in_array($filter, $allowedStatuses, true)) {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $filter;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (
        p.id_pesanan LIKE ?
        OR p.nama_pemesan LIKE ?
    )";

    $keyword = '%' . $search . '%';
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= 'ss';
}

$sql .= " ORDER BY p.tgl_pesan DESC, p.id_pesanan DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Gagal menyiapkan riwayat transaksi: ' . mysqli_error($conn));
}

if (!empty($params)) {
    bindParams($stmt, $types, $params);
}

mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

// ==========================================
// RINGKASAN RIWAYAT
// ==========================================

$countSql = "
    SELECT
        COUNT(*) AS total_riwayat,
        SUM(CASE WHEN status_pesanan = 'diproses' THEN 1 ELSE 0 END) AS total_diproses,
        SUM(CASE WHEN status_pesanan = 'siap_diambil' THEN 1 ELSE 0 END) AS total_siap_diambil,
        SUM(CASE WHEN status_pesanan = 'selesai' THEN 1 ELSE 0 END) AS total_selesai
    FROM pesanan
    WHERE status_pesanan IN ('diproses', 'siap_diambil', 'selesai')
";

$countParams = [];
$countTypes = '';
if ($dateStart !== null && $dateEnd !== null) {
    $countSql .= " AND tgl_pesan >= ? AND tgl_pesan < ?";
    $countParams = [$dateStart, $dateEnd];
    $countTypes = 'ss';
}

$countStmt = mysqli_prepare($conn, $countSql);
if (!$countStmt) {
    die('Gagal menyiapkan ringkasan riwayat: ' . mysqli_error($conn));
}
if (!empty($countParams)) {
    bindParams($countStmt, $countTypes, $countParams);
}
mysqli_stmt_execute($countStmt);
$queryCounts = mysqli_stmt_get_result($countStmt);

if (!$queryCounts) {
    die('Gagal mengambil ringkasan riwayat: ' . mysqli_error($conn));
}

$historyCounts = mysqli_fetch_assoc($queryCounts);
$totalRiwayat = (int) ($historyCounts['total_riwayat'] ?? 0);
$totalDiproses = (int) ($historyCounts['total_diproses'] ?? 0);
$totalSiapDiambil = (int) ($historyCounts['total_siap_diambil'] ?? 0);
$totalSelesai = (int) ($historyCounts['total_selesai'] ?? 0);
mysqli_stmt_close($countStmt);

// ==========================================
// RINGKASAN PENJUALAN BERDASARKAN PERIODE
// Kartu penjualan selalu menampilkan periode masing-masing,
// tidak terpengaruh filter periode pada tabel di bawahnya.
// ==========================================

$todayStart = $today->format('Y-m-d');
$todayEnd = $today->modify('+1 day')->format('Y-m-d');
$weekStart = $today->modify('monday this week')->format('Y-m-d');
$weekEnd = $today->modify('monday next week')->format('Y-m-d');
$monthStart = $today->modify('first day of this month')->format('Y-m-d');
$monthEnd = $today->modify('first day of next month')->format('Y-m-d');

$salesSql = "
    SELECT
        COALESCE(SUM(total_harga), 0) AS total_penjualan,
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(CASE WHEN tgl_pesan >= ? AND tgl_pesan < ? THEN total_harga ELSE 0 END), 0) AS penjualan_hari_ini,
        SUM(CASE WHEN tgl_pesan >= ? AND tgl_pesan < ? THEN 1 ELSE 0 END) AS transaksi_hari_ini,
        COALESCE(SUM(CASE WHEN tgl_pesan >= ? AND tgl_pesan < ? THEN total_harga ELSE 0 END), 0) AS penjualan_minggu_ini,
        SUM(CASE WHEN tgl_pesan >= ? AND tgl_pesan < ? THEN 1 ELSE 0 END) AS transaksi_minggu_ini,
        COALESCE(SUM(CASE WHEN tgl_pesan >= ? AND tgl_pesan < ? THEN total_harga ELSE 0 END), 0) AS penjualan_bulan_ini,
        SUM(CASE WHEN tgl_pesan >= ? AND tgl_pesan < ? THEN 1 ELSE 0 END) AS transaksi_bulan_ini
    FROM pesanan
    WHERE status_pesanan IN ('diproses', 'siap_diambil', 'selesai')
";

$salesStmt = mysqli_prepare($conn, $salesSql);
if (!$salesStmt) {
    die('Gagal menyiapkan ringkasan penjualan: ' . mysqli_error($conn));
}

$salesParams = [
    $todayStart, $todayEnd,
    $todayStart, $todayEnd,
    $weekStart, $weekEnd,
    $weekStart, $weekEnd,
    $monthStart, $monthEnd,
    $monthStart, $monthEnd
];
bindParams($salesStmt, str_repeat('s', count($salesParams)), $salesParams);
mysqli_stmt_execute($salesStmt);
$salesResult = mysqli_stmt_get_result($salesStmt);

if (!$salesResult) {
    die('Gagal mengambil ringkasan penjualan: ' . mysqli_error($conn));
}

$salesSummary = mysqli_fetch_assoc($salesResult) ?: [];
mysqli_stmt_close($salesStmt);

$totalPenjualan = (float) ($salesSummary['total_penjualan'] ?? 0);
$totalTransaksiPenjualan = (int) ($salesSummary['total_transaksi'] ?? 0);
$penjualanHariIni = (float) ($salesSummary['penjualan_hari_ini'] ?? 0);
$transaksiHariIni = (int) ($salesSummary['transaksi_hari_ini'] ?? 0);
$penjualanMingguIni = (float) ($salesSummary['penjualan_minggu_ini'] ?? 0);
$transaksiMingguIni = (int) ($salesSummary['transaksi_minggu_ini'] ?? 0);
$penjualanBulanIni = (float) ($salesSummary['penjualan_bulan_ini'] ?? 0);
$transaksiBulanIni = (int) ($salesSummary['transaksi_bulan_ini'] ?? 0);

$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$preservedFilters = [];
if ($filter !== '') $preservedFilters['status'] = $filter;
if ($search !== '') $preservedFilters['cari'] = $search;


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">

    <style>
        :root {
            --coffee: #242124;
            --coffee-light: #C52E50;
            --caramel: #C52E50;
            --cream: #F5F2EF;
            --paper: #FFFCFA;
            --line: #D9D5D2;
            --muted: #82777C;
            --shadow: 0 8px 26px rgba(69, 45, 31, .07);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #F5F2EF;
            color: #242124;
            font-family: 'Open Sans', Arial, sans-serif;
            font-size: 14px;
        }

        /* SIDEBAR */

        .admin-sidebar,
        .cashier-sidebar,
        .sidebar {
            width: 250px;
            flex: 0 0 250px;
            min-height: 100vh;
            padding: 25px 18px;
            background: #38251f;
            color: #f8eee5;
            box-shadow: 5px 0 22px rgba(40, 25, 18, .08);
        }

        .admin-sidebar h2,
        .cashier-sidebar h2,
        .sidebar h2,
        .admin-sidebar h3,
        .cashier-sidebar h3,
        .sidebar h3 {
            margin: 0 0 6px;
            color: #fff8f0;
            font-family: 'Bebas Neue', sans-serif;
        }

        .admin-sidebar a,
        .cashier-sidebar a,
        .sidebar a {
            display: block;
            margin: 4px 0;
            padding: 11px 13px;
            border-radius: 9px;
            color: #eadbd0;
            text-decoration: none;
            font-size: 13px;
            transition: .2s;
        }

        .admin-sidebar a:hover,
        .cashier-sidebar a:hover,
        .sidebar a:hover,
        .admin-sidebar a.active,
        .cashier-sidebar a.active,
        .sidebar a.active {
            background: #684638;
            color: #fff;
        }


        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        .admin-sidebar {
            position: sticky;
            top: 0;
            align-self: flex-start;
            width: 258px;
            flex: 0 0 258px;
            min-height: 100vh;
            padding: 30px 19px 24px;
            background: #242124;
            color: #FFFCFA;
            border-right: 1px solid rgba(243,221,226,.10);
            box-shadow: 8px 0 28px rgba(36,33,36,.10);
        }
        .admin-sidebar .sidebar-brand {
            padding: 0 12px 25px;
            margin-bottom: 25px;
            border-bottom: 1px solid rgba(243,221,226,.16);
        }
        .admin-sidebar .sidebar-brand h2 {
            margin: 0;
            color: #FFFCFA;
            font: 400 31px 'Bebas Neue', sans-serif;
            letter-spacing: .08em;
        }
        .admin-sidebar .sidebar-brand h2 span { color: #F3DDE2; }
        .admin-sidebar .sidebar-brand p {
            margin: 7px 0 0;
            color: #BDB4B7;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2px;
        }
        .admin-sidebar .sidebar-label {
            padding: 0 12px;
            margin: 13px 0 9px;
            color: #A99EA2;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.8px;
        }
        .admin-sidebar a {
            display: flex;
            align-items: center;
            min-height: 45px;
            margin: 4px 0;
            padding: 11px 14px;
            border: 1px solid transparent;
            border-radius: 13px;
            color: #E8E1E3;
            font: 700 12px 'Open Sans', sans-serif;
            text-decoration: none;
            transition: .2s ease;
        }
        .admin-sidebar a:hover,
        .admin-sidebar a.active {
            background: #C52E50;
            border-color: rgba(255,252,250,.12);
            color: #fff;
            transform: translateX(2px);
            box-shadow: 0 7px 18px rgba(197,46,80,.22);
        }
        .admin-sidebar a.logout {
            margin-top: auto;
            border-color: rgba(243,221,226,.15);
            color: #F3DDE2;
        }
        .admin-sidebar a.logout:hover {
            background: rgba(197,46,80,.16);
            border-color: rgba(197,46,80,.5);
            box-shadow: none;
        }

        .admin-main {
            flex: 1;
            min-width: 0;
            max-width: 1600px;
            margin: 0 auto;
            padding: 34px 38px 50px;
        }

        .page-heading {
            margin-bottom: 24px;
        }

        .back-dashboard-wrap {
            margin-bottom: 20px;
        }

        .back-dashboard-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 41px;
            padding: 0 17px;
            border: 1px solid #C52E50;
            border-radius: 999px;
            background: #FFFCFA;
            color: #C52E50;
            font: 700 12px 'Open Sans', sans-serif;
            text-decoration: none;
            transition: background .2s ease, color .2s ease, transform .2s ease;
        }

        .back-dashboard-btn:hover {
            background: #C52E50;
            color: #FFFCFA;
            transform: translateY(-1px);
        }

        .back-dashboard-btn:focus-visible {
            outline: 3px solid rgba(197, 46, 80, .2);
            outline-offset: 3px;
        }

        .eyebrow {
            display: inline-block;
            margin-bottom: 8px;
            color: #a17a60;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .page-heading h1 {
            margin: 0 0 7px;
            color: var(--coffee);
            font-family: 'Bebas Neue', sans-serif;
            font-size: 34px;
        }

        .page-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        .history-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .summary-card {
            position: relative;
            overflow: hidden;
            padding: 19px 21px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }

        .summary-card::before {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 5px;
            background: var(--caramel);
            content: '';
        }

        .summary-card:nth-child(2)::before {
            background: #66866f;
        }

        .summary-card:nth-child(3)::before {
            background: #b66a5e;
        }

        .summary-card span {
            display: block;
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .summary-card strong {
            color: var(--coffee);
            font-family: 'Bebas Neue', sans-serif;
            font-size: 29px;
        }

        .queue-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 13px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }

        .form-control {
            height: 42px;
            padding: 0 13px;
            border: 1px solid #dfd2c5;
            border-radius: 8px;
            outline: none;
            background: #fff;
            color: #242124;
            font: inherit;
        }

        .form-control:focus {
            border-color: #a17a60;
            box-shadow: 0 0 0 3px rgba(161, 122, 96, .13);
        }

        .queue-filter input {
            flex: 1;
            min-width: 220px;
        }

        .queue-filter select {
            min-width: 180px;
        }

        .btn {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            padding: 0 16px;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            font: 700 12px 'Open Sans', sans-serif;
            text-decoration: none;
            white-space: nowrap;
            transition: .2s ease;
        }

        .btn-dark {
            background: var(--coffee-light);
            color: #fff;
        }

        .btn-dark:hover {
            background: var(--coffee);
            transform: translateY(-1px);
        }

        .btn-outline {
            border: 1px solid #d8c7b8;
            background: #fff;
            color: #654b3c;
        }

        .btn-outline:hover {
            background: #f5eee6;
        }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: separate;
            border-spacing: 0;
        }

        thead th {
            padding: 15px 14px;
            border-bottom: 1px solid var(--line);
            background: #f0e8de;
            color: #604638;
            font-size: 11px;
            letter-spacing: .5px;
            text-align: left;
            text-transform: uppercase;
            white-space: nowrap;
        }

        tbody td {
            padding: 15px 14px;
            border-bottom: 1px solid #eee6de;
            color: #59463b;
            font-size: 12px;
            line-height: 1.6;
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: #fdf9f4;
        }

        tbody td strong {
            color: var(--coffee);
        }

        small {
            color: #968477;
            font-size: 10px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 30px;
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

        .text-center {
            padding: 35px !important;
            color: var(--muted);
            text-align: center;
        }

        @media (max-width: 1000px) {
            .admin-main {
                padding: 25px 20px;
            }
        }

        @media (max-width: 700px) {
            .admin-layout {
                display: block;
            }
            .admin-sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
                padding: 20px 16px;
            }
            .admin-sidebar .sidebar-brand {
                padding-bottom: 15px;
                margin-bottom: 14px;
            }
            .admin-sidebar a.logout { margin-top: 10px; }

            .admin-main {
                padding: 22px 14px;
            }

            .page-heading h1 {
                font-size: 28px;
            }

            .history-summary {
                gap: 9px;
            }

            .summary-card {
                padding: 15px 13px;
            }

            .summary-card strong {
                font-size: 24px;
            }

            .queue-filter > * {
                width: 100%;
            }

            .queue-filter input {
                min-width: 0;
            }
        }

        @media (max-width: 420px) {
            .history-summary {
                grid-template-columns: 1fr;
            }
        }
    

/* SEMPAT COFFEE — CUTE MODERN CHERRY NOIR */
body { background: #F5F2EF; color: #242124; font-family: 'Open Sans', sans-serif; }
.page-heading h1, .summary-card strong { font-family: 'Bebas Neue', sans-serif; font-weight: 400; letter-spacing: .035em; }
.eyebrow { color: #C52E50; }
.admin-sidebar, .cashier-sidebar, .sidebar { background: #242124; }
.admin-sidebar a:hover, .cashier-sidebar a:hover, .sidebar a:hover,
.admin-sidebar a.active, .cashier-sidebar a.active, .sidebar a.active { background: #C52E50; }
.period-filter {
    margin: 0 0 16px; padding: 17px 18px;
    border: 1px solid #E8DDE0; border-radius: 18px;
    background: #FFFCFA; box-shadow: 0 10px 28px rgba(65,24,37,.06);
}
.period-heading { display:flex; flex-direction:column; gap:4px; margin-bottom:12px; }
.period-heading strong { color:#242124; font:400 24px 'Bebas Neue',sans-serif; letter-spacing:.035em; }
.period-buttons { display:flex; flex-wrap:wrap; gap:9px; }
.period-btn {
    display:inline-flex; align-items:center; justify-content:center;
    min-height:38px; padding:0 17px; border:1px solid #E6D7DC;
    border-radius:999px; background:#FFFCFA; color:#66545A;
    font:700 12px 'Open Sans',sans-serif; text-decoration:none; transition:.2s ease;
}
.period-btn:hover { border-color:#C52E50; color:#C52E50; transform:translateY(-1px); }
.period-btn.active { border-color:#C52E50; background:#C52E50; color:#fff; }
.period-picker {
    display:flex; flex-wrap:wrap; align-items:end; gap:12px;
    margin-top:14px; padding:14px; border-radius:14px; background:#FDF3F5;
}
.period-picker label { display:flex; flex-direction:column; gap:6px; color:#5F4D53; font:700 11px 'Open Sans',sans-serif; }
.period-picker select { min-width:150px; }
.btn-dark { background:#C52E50; color:#fff; }
.btn-dark:hover { background:#9F2440; }
.btn-outline { border-color:#D9D5D2; background:#FFFCFA; color:#51464A; }
.form-control { border-radius:11px; font-family:'Open Sans',sans-serif; }
.form-control:focus { border-color:#C52E50; box-shadow:0 0 0 3px rgba(197,46,80,.11); }
.summary-card { border-radius:18px; }
.summary-card:nth-child(2)::before { background:#7C9A83; }
.summary-card:nth-child(3)::before { background:#C52E50; }
thead th { background:#F3DDE2; color:#5B303D; }
.status-selesai { background:#E7F1E9; color:#39734D; }
.status-dibatalkan { background:#FBE8EC; color:#A52D4B; }
@media (max-width:700px) {
    .period-filter { padding:14px; }
    .period-btn { flex:1 1 calc(50% - 9px); }
    .period-picker { align-items:stretch; }
    .period-picker label, .period-picker select, .period-picker button { width:100%; }
}


        @media (max-width: 640px) {
            .history-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        /* Dua baris ringkasan: penjualan di atas, status transaksi di bawah */
        .sales-summary { margin-bottom: 14px; }
        .status-summary { margin-bottom: 22px; }
        .summary-card {
            min-width: 0;
            min-height: 112px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 17px 20px 16px 22px;
            border-color: #E8DDE0;
            border-radius: 17px;
            background: #FFFCFA;
        }
        .summary-card span {
            margin-bottom: 5px;
            color: #82777C;
            font-size: 11px;
        }
        .summary-card strong {
            display: block;
            overflow-wrap: anywhere;
            color: #242124;
            font-size: clamp(22px, 2vw, 29px);
            line-height: 1.12;
        }
        .summary-card small {
            display: block;
            margin-top: 5px;
            color: #82777C;
            font-size: 10px;
        }
        .sales-card::before { background: #C52E50; }
        .status-summary .summary-card:nth-child(1)::before { background: #242124; }
        .status-summary .summary-card:nth-child(2)::before { background: #D6A34A; }
        .status-summary .summary-card:nth-child(3)::before { background: #7896B8; }
        .status-summary .summary-card:nth-child(4)::before { background: #7C9A83; }

        @media (max-width: 1000px) {
            .summary-card { padding: 15px 15px 14px 18px; }
        }
        @media (max-width: 640px) {
            .history-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .summary-card { min-height: 102px; padding: 13px 12px 12px 16px; }
            .summary-card strong { font-size: 23px; }
        }
        @media (max-width: 380px) {
            .history-summary { grid-template-columns: 1fr; }
        }
        </style>
</head>
<body>


<div class="admin-layout">

    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <h2>SEMPAT<span>.</span></h2>
            <p>ADMINISTRATION PANEL</p>
        </div>

        <div class="sidebar-label">MENU UTAMA</div>
        <a href="../admin_dashboard.php">◈ &nbsp; Dashboard</a>
        <a href="../menu/kelola_menu.php">☕ &nbsp; Kelola Menu</a>
        <a href="../staff/kelola_staff.php">▦ &nbsp; Kelola Staff</a>

        <div class="sidebar-label">LAPORAN</div>
        <a href="riwayat_penjualan.php" class="active">◷ &nbsp; Riwayat Penjualan</a>
        <a href="../../auth/logout.php" class="logout">↪ &nbsp; Logout</a>
    </aside>

    <main class="admin-main">

        <div class="back-dashboard-wrap">
            <a class="back-dashboard-btn" href="../admin_dashboard.php">
                <span aria-hidden="true">&larr;</span>
                Kembali ke Dashboard
            </a>
        </div>

        <div class="page-heading">
            <span class="eyebrow">ARSIP TRANSAKSI</span>
            <h1>Riwayat Transaksi</h1>
            <p>Pantau seluruh transaksi berdasarkan status pesanan.</p>
        </div>

        <section class="history-summary sales-summary" aria-label="Ringkasan penjualan">
            <div class="summary-card sales-card">
                <span>Total Penjualan</span>
                <strong><?= rupiah($totalPenjualan); ?></strong>
                <small><?= number_format($totalTransaksiPenjualan, 0, ',', '.'); ?> transaksi</small>
            </div>

            <div class="summary-card sales-card">
                <span>Penjualan Hari Ini</span>
                <strong><?= rupiah($penjualanHariIni); ?></strong>
                <small><?= number_format($transaksiHariIni, 0, ',', '.'); ?> transaksi</small>
            </div>

            <div class="summary-card sales-card">
                <span>Penjualan Minggu Ini</span>
                <strong><?= rupiah($penjualanMingguIni); ?></strong>
                <small><?= number_format($transaksiMingguIni, 0, ',', '.'); ?> transaksi</small>
            </div>

            <div class="summary-card sales-card">
                <span>Penjualan Bulan Ini</span>
                <strong><?= rupiah($penjualanBulanIni); ?></strong>
                <small><?= number_format($transaksiBulanIni, 0, ',', '.'); ?> transaksi</small>
            </div>
        </section>

        <section class="history-summary status-summary" aria-label="Ringkasan status transaksi">
            <div class="summary-card">
                <span>Total Transaksi</span>
                <strong><?= number_format($totalRiwayat, 0, ',', '.'); ?></strong>
                <small>seluruh transaksi</small>
            </div>

            <div class="summary-card">
                <span>Diproses</span>
                <strong><?= number_format($totalDiproses, 0, ',', '.'); ?></strong>
                <small>transaksi</small>
            </div>

            <div class="summary-card">
                <span>Siap Diambil</span>
                <strong><?= number_format($totalSiapDiambil, 0, ',', '.'); ?></strong>
                <small>transaksi</small>
            </div>

            <div class="summary-card">
                <span>Selesai</span>
                <strong><?= number_format($totalSelesai, 0, ',', '.'); ?></strong>
                <small>transaksi</small>
            </div>
        </section>

        <section class="period-filter" aria-label="Filter periode transaksi">
            <div class="period-heading">
                <span class="eyebrow">FILTER WAKTU</span>
                <strong>Pilih Periode Transaksi</strong>
            </div>
            <div class="period-buttons">
                <a class="period-btn period-reset <?= $periode === '' ? 'active' : ''; ?>" href="?<?= e(http_build_query($preservedFilters)); ?>">Semua Waktu</a>
                <?php
                $periodOptions = ['hari_ini' => 'Hari Ini', 'minggu_ini' => 'Minggu Ini', 'bulan' => 'Bulan', 'tahun' => 'Tahun'];
                foreach ($periodOptions as $periodKey => $periodLabel):
                    $periodUrl = array_merge($preservedFilters, ['periode' => $periodKey]);
                    if ($periodKey === 'bulan') {
                        $periodUrl['bulan'] = $bulan;
                        $periodUrl['tahun'] = $tahun;
                    } elseif ($periodKey === 'tahun') {
                        $periodUrl['tahun'] = $tahun;
                    }
                ?>
                    <a class="period-btn <?= $periode === $periodKey ? 'active' : ''; ?>" href="?<?= e(http_build_query($periodUrl)); ?>"><?= e($periodLabel); ?></a>
                <?php endforeach; ?>
            </div>
            <?php if ($periode === 'bulan'): ?>
                <form method="GET" class="period-picker">
                    <input type="hidden" name="periode" value="bulan">
                    <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= e($filter); ?>"><?php endif; ?>
                    <?php if ($search !== ''): ?><input type="hidden" name="cari" value="<?= e($search); ?>"><?php endif; ?>
                    <label>Bulan
                        <select class="form-control" name="bulan">
                            <?php foreach ($monthNames as $monthNumber => $monthName): ?>
                                <option value="<?= $monthNumber; ?>" <?= $bulan === $monthNumber ? 'selected' : ''; ?>><?= e($monthName); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Tahun
                        <select class="form-control" name="tahun">
                            <?php for ($yearOption = $tahunSekarang; $yearOption >= 2018; $yearOption--): ?>
                                <option value="<?= $yearOption; ?>" <?= $tahun === $yearOption ? 'selected' : ''; ?>><?= $yearOption; ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <button class="btn btn-dark" type="submit">Tampilkan Transaksi</button>
                </form>
            <?php elseif ($periode === 'tahun'): ?>
                <form method="GET" class="period-picker">
                    <input type="hidden" name="periode" value="tahun">
                    <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= e($filter); ?>"><?php endif; ?>
                    <?php if ($search !== ''): ?><input type="hidden" name="cari" value="<?= e($search); ?>"><?php endif; ?>
                    <label>Pilih Tahun
                        <select class="form-control" name="tahun">
                            <?php for ($yearOption = $tahunSekarang; $yearOption >= 2018; $yearOption--): ?>
                                <option value="<?= $yearOption; ?>" <?= $tahun === $yearOption ? 'selected' : ''; ?>><?= $yearOption; ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <button class="btn btn-dark" type="submit">Tampilkan Transaksi</button>
                </form>
            <?php endif; ?>
        </section>

        <form method="GET" class="queue-filter">
            <?php if ($periode !== ''): ?><input type="hidden" name="periode" value="<?= e($periode); ?>"><?php endif; ?>
            <?php if ($periode === 'bulan'): ?><input type="hidden" name="bulan" value="<?= $bulan; ?>"><input type="hidden" name="tahun" value="<?= $tahun; ?>"><?php elseif ($periode === 'tahun'): ?><input type="hidden" name="tahun" value="<?= $tahun; ?>"><?php endif; ?>
            <input
                class="form-control"
                type="search"
                name="cari"
                value="<?= e($search); ?>"
                placeholder="Cari id pesanan atau nama pelanggan..."
            >

            <select class="form-control" name="status">
                <option value="">Semua Status</option>
                <option value="diproses" <?= $filter === 'diproses' ? 'selected' : ''; ?>>
                    Diproses
                </option>
                <option value="siap_diambil" <?= $filter === 'siap_diambil' ? 'selected' : ''; ?>>
                    Siap Diambil
                </option>
                <option value="selesai" <?= $filter === 'selesai' ? 'selected' : ''; ?>>
                    Selesai
                </option>
            </select>

            <button class="btn btn-dark" type="submit">Cari</button>
            <a class="btn btn-outline" href="riwayat_penjualan.php">Reset</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Id / Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Tipe Pesanan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($orders) === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                Belum ada riwayat transaksi yang sesuai.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                            <tr>
                                <td>
                                    <strong><?= e($order['id_pesanan']); ?></strong>
                                    <br>
                                    <small><?= e($order['tgl_pesan']); ?></small>
                                </td>

                                <td>
                                    <?= e($order['nama_pemesan']); ?>
                                    <br>
                                    <small>
                                        <?= $order['id_user'] !== null ? 'Member' : 'Non-member'; ?>
                                    </small>
                                </td>

                                <td>
                                    <?= $order['tipe_pesanan'] === 'dine_in' ? 'Dine-in' : 'Pickup'; ?>
                                </td>

                                <td>
                                    <strong><?= rupiah($order['total_harga']); ?></strong>
                                </td>

                                <td>
                                    <?= e(strtoupper($order['metode'] ?? '-')); ?>
                                    <?php if (!empty($order['jenis_transfer'])): ?>
                                        <br>
                                        <small><?= e(strtoupper($order['jenis_transfer'])); ?></small>
                                    <?php endif; ?>
                                    <br>
                                    <small><?= e($order['status_bayar'] ?? '-'); ?></small>
                                </td>

                                <td>
                                    <span class="status status-<?= e($order['status_pesanan']); ?>">
                                        <?= e(ucwords(str_replace('_', ' ', $order['status_pesanan']))); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

</body>
</html>
