<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';

wajibLogin(['admin']);

// ==========================================
// FILTER DAN PENCARIAN RIWAYAT
// ==========================================

$filter = $_GET['status'] ?? '';
$search = trim($_GET['cari'] ?? '');

$allowedStatuses = ['selesai', 'dibatalkan'];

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
    WHERE p.status_pesanan IN ('selesai', 'dibatalkan')
";

$params = [];
$types = '';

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

$queryCounts = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_riwayat,
        SUM(CASE WHEN status_pesanan = 'selesai' THEN 1 ELSE 0 END) AS total_selesai,
        SUM(CASE WHEN status_pesanan = 'dibatalkan' THEN 1 ELSE 0 END) AS total_dibatalkan
    FROM pesanan
    WHERE status_pesanan IN ('selesai', 'dibatalkan')
");

if (!$queryCounts) {
    die('Gagal mengambil ringkasan riwayat: ' . mysqli_error($conn));
}

$historyCounts = mysqli_fetch_assoc($queryCounts);
$totalRiwayat = (int) ($historyCounts['total_riwayat'] ?? 0);
$totalSelesai = (int) ($historyCounts['total_selesai'] ?? 0);
$totalDibatalkan = (int) ($historyCounts['total_dibatalkan'] ?? 0);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">

    <style>
        :root {
            --coffee: #4b3026;
            --coffee-light: #684638;
            --caramel: #b78662;
            --cream: #f7f2eb;
            --paper: #fffdf9;
            --line: #eadfd3;
            --muted: #927f70;
            --shadow: 0 8px 26px rgba(69, 45, 31, .07);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f6f2ed;
            color: #49352c;
            font-family: 'DM Sans', Arial, sans-serif;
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
            font-family: 'Playfair Display', serif;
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
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 34px;
        }

        .page-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        .history-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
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
            font-family: 'Playfair Display', serif;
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
            color: #49352c;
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
            font: 600 12px 'DM Sans', sans-serif;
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
    </style>
</head>
<body>


<div class="admin-layout">

    <?php renderCashierSidebar('kasir_dashboard.php'); ?>

    <main class="admin-main">

        <div class="page-heading">
            <span class="eyebrow">ARSIP TRANSAKSI</span>
            <h1>Riwayat Transaksi</h1>
            <p>Daftar transaksi yang sudah selesai atau dibatalkan.</p>
        </div>

        <section class="history-summary">
            <div class="summary-card">
                <span>Total Riwayat</span>
                <strong><?= $totalRiwayat; ?></strong>
            </div>

            <div class="summary-card">
                <span>Pesanan Selesai</span>
                <strong><?= $totalSelesai; ?></strong>
            </div>

            <div class="summary-card">
                <span>Pesanan Dibatalkan</span>
                <strong><?= $totalDibatalkan; ?></strong>
            </div>
        </section>

        <form method="GET" class="queue-filter">
            <input
                class="form-control"
                type="search"
                name="cari"
                value="<?= e($search); ?>"
                placeholder="Cari id pesanan atau nama pelanggan..."
            >

            <select class="form-control" name="status">
                <option value="">Semua Riwayat</option>
                <option value="selesai" <?= $filter === 'selesai' ? 'selected' : ''; ?>>
                    Selesai
                </option>
                <option value="dibatalkan" <?= $filter === 'dibatalkan' ? 'selected' : ''; ?>>
                    Dibatalkan
                </option>
            </select>

            <button class="btn btn-dark" type="submit">Cari</button>
            <a class="btn btn-outline" href="riwayat_transaksi.php">Reset</a>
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

                                    <?php if (($order['metode'] ?? '') === 'tunai'): ?>
                                        <br>
                                        <small>Uang: <?= rupiah($order['uang_diterima'] ?? 0); ?></small>
                                        <br>
                                        <small>Kembali: <?= rupiah($order['kembalian'] ?? 0); ?></small>
                                    <?php endif; ?>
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
