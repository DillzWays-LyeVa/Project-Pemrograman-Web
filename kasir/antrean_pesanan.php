<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';
require '../config/functions.php';

wajibLogin(['kasir']);

/*
|--------------------------------------------------------------------------
| PROSES PERUBAHAN STATUS PESANAN
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $orderId = trim((string) ($_POST['id_pesanan'] ?? ''));
    $action = $_POST['action'] ?? '';

    if ($orderId === '') {
        redirectWithMessage(
            'antrean_pesanan.php',
            'error',
            'ID pesanan tidak valid.'
        );
    }

    mysqli_begin_transaction($conn);

    try {
        // Ambil pesanan dan kunci data sementara
        $stmt = mysqli_prepare(
            $conn,
            "SELECT status_pesanan, id_user, poin_didapat, poin_digunakan
             FROM pesanan
             WHERE id_pesanan = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, 's', $orderId);
        mysqli_stmt_execute($stmt);

        $order = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$order) {
            throw new Exception('Pesanan tidak ditemukan.');
        }

        // ACC pesanan pelanggan setelah pembayaran diperiksa kasir
        if ($action === 'approve') {
            $cashReceivedInput = trim($_POST['uang_diterima'] ?? '');

            $paymentStmt = mysqli_prepare(
                $conn,
                "SELECT metode, jumlah_bayar, status_bayar, bukti_pembayaran
                 FROM pembayaran WHERE id_pesanan = ? FOR UPDATE"
            );
            mysqli_stmt_bind_param($paymentStmt, 's', $orderId);
            mysqli_stmt_execute($paymentStmt);
            $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($paymentStmt));
            mysqli_stmt_close($paymentStmt);

            if (!$payment || $order['status_pesanan'] !== 'menunggu_konfirmasi') {
                throw new Exception('Pesanan tidak sedang menunggu verifikasi.');
            }

            $received = null;
            $change = null;
            if ($payment['metode'] === 'tunai') {
                if ($cashReceivedInput === '' || !ctype_digit($cashReceivedInput)) {
                    throw new Exception('Masukkan jumlah uang tunai yang diterima.');
                }
                $received = (int) $cashReceivedInput;
                if ($received < (int) $payment['jumlah_bayar']) {
                    throw new Exception('Uang yang diterima kurang dari total pesanan.');
                }
                $change = $received - (int) $payment['jumlah_bayar'];
            } elseif (empty($payment['bukti_pembayaran'])) {
                throw new Exception('Bukti pembayaran belum tersedia.');
            }

            // Cukup ubah status pembayaran.
            // Trigger trg_update_status_diproses akan mengubah pesanan menjadi diproses.
            // uang_diterima dan kembalian hanya dihitung di halaman ini, tidak disimpan ke DB.
            $paymentStatus = 'diterima';
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE pembayaran SET status_bayar = ? WHERE id_pesanan = ?"
            );
            mysqli_stmt_bind_param($stmt, 'ss', $paymentStatus, $orderId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $message = 'Pembayaran berhasil diverifikasi. Pesanan masuk ke antrean.';
        } elseif ($action === 'status') {
            $newStatus = $_POST['status_baru'] ?? '';

            $allowed = [
                'diproses' => ['siap_diambil'],
                'siap_diambil' => ['selesai']
            ];

            $currentStatus = $order['status_pesanan'];

            if (
                !isset($allowed[$currentStatus]) ||
                !in_array($newStatus, $allowed[$currentStatus], true)
            ) {
                throw new Exception(
                    'Perubahan status tidak diizinkan.'
                );
            }

            // Perbarui status pesanan
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE pesanan
                 SET status_pesanan = ?
                 WHERE id_pesanan = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                'ss',
                $newStatus,
                $orderId
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            /*
             * Tambahkan poin member hanya saat pesanan benar-benar selesai.
             * Baris pesanan sudah dikunci FOR UPDATE dan transisi hanya
             * diizinkan dari siap_diambil ke selesai, sehingga poin tidak
             * akan ditambahkan berulang kali melalui submit yang sama.
             */
            if ($newStatus === 'selesai' && !empty($order['id_user'])) {
                $poinDidapat = max(0, (int) ($order['poin_didapat'] ?? 0));

                if ($poinDidapat > 0) {
                    $memberStmt = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET poin = poin + ?
                         WHERE id_user = ?
                         AND role = 'pelanggan'"
                    );

                    mysqli_stmt_bind_param(
                        $memberStmt,
                        'is',
                        $poinDidapat,
                        $order['id_user']
                    );

                    mysqli_stmt_execute($memberStmt);

                    if (mysqli_stmt_affected_rows($memberStmt) !== 1) {
                        mysqli_stmt_close($memberStmt);
                        throw new Exception('Saldo poin member gagal diperbarui.');
                    }

                    mysqli_stmt_close($memberStmt);
                }
            }

            $message = 'Status pesanan berhasil diperbarui.';
            if ($newStatus === 'selesai' && !empty($order['id_user'])) {
                $message .= ' Poin member berhasil ditambahkan.';
            }
        } else {
            throw new Exception('Aksi tidak dikenal.');
        }

        mysqli_commit($conn);

        redirectWithMessage(
            'antrean_pesanan.php',
            'success',
            $message
        );

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        redirectWithMessage(
            'antrean_pesanan.php',
            'error',
            $e->getMessage()
        );
    }
}


/*
|--------------------------------------------------------------------------
| FILTER PENCARIAN DAN STATUS
|--------------------------------------------------------------------------
*/

$queueSearch = trim($_GET['cari'] ?? '');
$queueStatus = $_GET['status'] ?? '';

$queueStatuses = [
    'diproses',
    'siap_diambil'
];


/*
|--------------------------------------------------------------------------
| QUERY DATA ANTREAN PESANAN
|--------------------------------------------------------------------------
*/

// Pesanan pelanggan yang menunggu ACC pembayaran
$pendingStmt = mysqli_prepare(
    $conn,
    "SELECT p.id_pesanan, p.nama_pemesan, p.tipe_pesanan,
            p.total_harga, p.tgl_pesan,
            b.metode, b.status_bayar, b.bukti_pembayaran,
            b.jumlah_bayar
     FROM pesanan p
     LEFT JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
     WHERE p.status_pesanan = 'menunggu_konfirmasi'
     ORDER BY p.tgl_pesan ASC"
);
mysqli_stmt_execute($pendingStmt);
$pendingOrders = mysqli_stmt_get_result($pendingStmt);

$sql = "
    SELECT
        p.*,
        b.metode,
        b.jumlah_bayar,
        b.status_bayar

    FROM pesanan p

    LEFT JOIN pembayaran b
        ON b.id_pesanan = p.id_pesanan

    WHERE p.status_pesanan IN (
        'diproses',
        'siap_diambil'
    )
";

$params = [];
$types = '';


// Filter berdasarkan status
if (in_array($queueStatus, $queueStatuses, true)) {
    $sql .= " AND p.status_pesanan = ?";

    $params[] = $queueStatus;
    $types .= 's';
}


// Filter berdasarkan ID pesanan atau nama pelanggan
if ($queueSearch !== '') {
    $sql .= "
        AND (
            p.id_pesanan LIKE ?
            OR p.nama_pemesan LIKE ?
        )
    ";

    $keyword = '%' . $queueSearch . '%';

    $params[] = $keyword;
    $params[] = $keyword;

    $types .= 'ss';
}


// Urutan antrean
$sql .= "
    ORDER BY
        FIELD(
            p.status_pesanan,
            'diproses',
            'siap_diambil'
        ),
        p.tgl_pesan ASC
";

$stmt = mysqli_prepare($conn, $sql);

if ($params) {
    bindParams($stmt, $types, $params);
}

mysqli_stmt_execute($stmt);

$orders = mysqli_stmt_get_result($stmt);


/*
|--------------------------------------------------------------------------
| RINGKASAN JUMLAH PESANAN
|--------------------------------------------------------------------------
*/

$queueCounts = [];

$countResult = mysqli_query(
    $conn,
    "
    SELECT
        status_pesanan,
        COUNT(*) AS total

    FROM pesanan

    WHERE status_pesanan IN (
        'menunggu_konfirmasi',
        'diproses',
        'siap_diambil',
        'selesai'
    )

    GROUP BY status_pesanan
    "
);

while ($countRow = mysqli_fetch_assoc($countResult)) {
    $queueCounts[$countRow['status_pesanan']] =
        (int) $countRow['total'];
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Antrean Pesanan - SEMPAT Coffee</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap');

        :root {
            --coffee: #4b3026;
            --coffee2: #684638;
            --caramel: #b78662;
            --cream: #f7f2eb;
            --paper: #fffdf9;
            --line: #eadfd3;
            --muted: #8c7b70;
            --green: #34765a;
            --amber: #a56b22;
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

        .admin-layout { display: block; min-height: 100vh; width: 100%; }

        .admin-main {
            width: 100%;
            flex: 1;
            min-width: 0;
            max-width: 1600px;
            margin: 0 auto;
            padding: 34px 38px 50px;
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

        /* JUDUL HALAMAN */

        .page-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 23px;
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

        /* INFORMASI */

        .notice {
            margin-bottom: 20px;
            padding: 15px 18px;
            border: 1px solid #e6d6c3;
            border-left: 4px solid var(--caramel);
            border-radius: 11px;
            background: #f2e9dc;
            color: #654b3c;
            font-size: 13px;
            line-height: 1.65;
        }

        .notice strong {
            color: #493128;
        }

        /* RINGKASAN */

        .queue-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .queue-summary-item {
            position: relative;
            overflow: hidden;
            padding: 18px 20px;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }

        .queue-summary-item::after {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 5px;
            background: #66866f;
            content: '';
        }

        .queue-summary-item:nth-child(2)::after {
            background: #b78662;
        }

        .queue-summary-item:nth-child(3)::after {
            background: #7891a6;
        }

        .queue-summary-item span {
            display: block;
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .queue-summary-item strong {
            color: var(--coffee);
            font-family: 'Playfair Display', serif;
            font-size: 30px;
        }

        /* FILTER */

        .queue-filter {
            display: flex;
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
            background: white;
            color: #49352c;
            font: inherit;
        }

        .form-control:focus {
            border-color: #a17a60;
            box-shadow: 0 0 0 3px rgba(161, 122, 96, .13);
        }

        .queue-filter input {
            flex: 1;
            min-width: 180px;
        }

        .queue-filter select {
            min-width: 190px;
        }

        /* BUTTON */

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 0 15px;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font: 600 12px 'DM Sans', sans-serif;
            white-space: nowrap;
            transition: .2s;
        }

        .btn-dark,
        .btn-primary {
            background: var(--coffee2);
            color: #fff;
        }

        .btn-dark:hover,
        .btn-primary:hover {
            transform: translateY(-1px);
            background: #493128;
        }

        .btn-outline {
            border: 1px solid #d8c7b8;
            background: #fff;
            color: #654b3c;
        }

        .btn-outline:hover {
            background: #f5eee6;
        }

        .btn-small {
            min-height: 32px;
            padding: 0 11px;
            font-size: 11px;
        }

        /* TABEL */

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }

        table {
            width: 100%;
            min-width: 980px;
            border-collapse: separate;
            border-spacing: 0;
        }

        thead th {
            padding: 15px 14px;
            border-bottom: 1px solid var(--line);
            background: #f0e8de;
            color: #604638;
            font-size: 11px;
            letter-spacing: .6px;
            text-align: left;
            text-transform: uppercase;
            white-space: nowrap;
        }

        thead th:first-child {
            border-top-left-radius: 13px;
        }

        thead th:last-child {
            border-top-right-radius: 13px;
        }

        tbody td {
            padding: 15px 14px;
            border-bottom: 1px solid #eee6de;
            color: #59463b;
            font-size: 12px;
            line-height: 1.55;
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        tbody tr:hover {
            background: #fdf9f4;
        }

        tbody td strong {
            color: #493128;
        }

        tbody td small {
            color: #968477;
            font-size: 10px;
        }

        .muted {
            color: #968477;
        }

        /* STATUS */

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 30px;
            background: #f5ead9;
            color: #93611f;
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

        .actions-cell {
            min-width: 135px;
        }

        .actions-cell form {
            margin: 0 0 6px;
        }

        .text-center {
            padding: 30px !important;
            color: var(--muted);
            text-align: center;
        }

        .flash,
        .alert {
            margin: 0 0 16px;
            padding: 12px 15px;
            border-radius: 9px;
        }

        .pending-section {
            margin: 0 0 26px;
            padding: 22px;
            border: 1px solid var(--line);
            border-radius: 15px;
            background: var(--paper);
            box-shadow: var(--shadow);
        }
        .pending-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 17px;
        }
        .pending-heading h2 {
            margin: 0 0 5px;
            color: var(--coffee);
            font-family: 'Playfair Display', serif;
        }
        .pending-heading p, .pending-card .muted {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
        }
        .pending-count {
            padding: 7px 11px;
            border-radius: 20px;
            background: #f5ead9;
            color: #93611f;
            font-weight: 700;
            white-space: nowrap;
        }
        .pending-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
        }
        .pending-card {
            padding: 17px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fffdfa;
        }
        .pending-card-top, .pending-total, .pending-payment {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .pending-card h3 { margin: 14px 0 4px; color: var(--coffee); }
        .pending-payment { margin-top: 16px; font-size: 12px; }
        .pending-total {
            margin: 12px 0;
            padding-top: 12px;
            border-top: 1px solid var(--line);
        }
        .pending-total strong { color: var(--coffee); font-size: 17px; }
        .approve-form { display: grid; gap: 9px; margin-top: 13px; }
        .approve-form label { font-size: 12px; font-weight: 700; }
        .pending-empty, .proof-missing {
            padding: 14px;
            border-radius: 9px;
            background: #f8f2e9;
            color: var(--muted);
            font-size: 12px;
        }
        .proof-missing { margin: 10px 0; color: #9b4b3f; }
        .btn:disabled { opacity: .45; cursor: not-allowed; }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
            .admin-main {
                padding: 25px 20px;
            }

            .admin-sidebar,
            .cashier-sidebar,
            .sidebar {
                width: 215px;
                flex-basis: 215px;
            }

            .queue-filter {
                flex-wrap: wrap;
            }

            .queue-filter input {
                flex-basis: 100%;
            }
        }

        @media (max-width: 700px) {
            .admin-layout {
                display: block;
            }

            .admin-sidebar,
            .cashier-sidebar,
            .sidebar {
                width: 100%;
                min-height: auto;
                padding: 15px;
            }

            .admin-main {
                padding: 22px 14px;
            }

            .page-heading h1 {
                font-size: 28px;
            }

            .queue-summary {
                gap: 9px;
            }

            .queue-summary-item {
                padding: 14px 12px;
            }

            .queue-summary-item strong {
                font-size: 25px;
            }

            .queue-filter > * {
                width: 100%;
            }

            .queue-filter input {
                flex-basis: 100%;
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

        .queue-summary { grid-template-columns:repeat(auto-fit,minmax(180px,1fr))!important; }
        .pending-card { border-color:var(--line)!important; border-radius:14px!important; }
        .pending-count { background:#fbedf1!important; color:var(--cherry)!important; }
        .status { background:#fbedf1; color:var(--cherry); }
        .status-diproses { background:#e8f0ea!important; color:#47745b!important; }
        .status-siap_diambil { background:#e9edf4!important; color:#526c8c!important; }
    
        /* SEMPAT — SIDEBAR KASIR | CUTE MODERN CHERRY NOIR */
        .cashier-sidebar,
        .admin-sidebar,
        .sidebar {
            position: sticky !important;
            top: 0;
            align-self: flex-start;
            display: flex !important;
            flex-direction: column !important;
            flex: 0 0 258px !important;
            width: 258px !important;
            min-height: 100vh !important;
            padding: 30px 19px 24px !important;
            background: #242124 !important;
            color: #FFFCFA !important;
            border-right: 1px solid rgba(243,221,226,.10);
            box-shadow: 8px 0 28px rgba(36,33,36,.10) !important;
        }
        .cashier-sidebar h2,
        .admin-sidebar h2,
        .sidebar h2,
        .cashier-sidebar h3,
        .admin-sidebar h3,
        .sidebar h3 {
            margin: 0 0 6px !important;
            color: #FFFCFA !important;
            font-family: 'Bebas Neue', sans-serif !important;
            font-size: 31px !important;
            font-weight: 400 !important;
            letter-spacing: .08em;
        }
        .cashier-sidebar p,
        .admin-sidebar p,
        .sidebar p {
            color: #BDB4B7;
            font-family: 'Open Sans', sans-serif !important;
        }
        .cashier-sidebar a,
        .admin-sidebar a,
        .sidebar a {
            display: flex !important;
            align-items: center;
            gap: 11px;
            min-height: 45px;
            margin: 4px 0 !important;
            padding: 11px 14px !important;
            border: 1px solid transparent;
            border-radius: 13px !important;
            background: transparent;
            color: #E8E1E3 !important;
            font-family: 'Open Sans', sans-serif !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            text-decoration: none;
            transition: background .2s ease, color .2s ease, transform .2s ease, border-color .2s ease;
        }
        .cashier-sidebar a:hover,
        .admin-sidebar a:hover,
        .sidebar a:hover {
            background: rgba(255,252,250,.08) !important;
            border-color: rgba(243,221,226,.12);
            color: #FFFFFF !important;
            transform: translateX(2px);
        }
        .cashier-sidebar a.active,
        .admin-sidebar a.active,
        .sidebar a.active {
            background: #C52E50 !important;
            border-color: rgba(255,252,250,.12);
            color: #FFFFFF !important;
            box-shadow: 0 7px 18px rgba(197,46,80,.22);
        }
        .cashier-sidebar .sidebar-brand,
        .admin-sidebar .sidebar-brand,
        .sidebar .brand {
            padding: 0 12px 25px !important;
            margin: 0 0 25px !important;
            border-bottom: 1px solid rgba(243,221,226,.16) !important;
        }
        .cashier-sidebar .sidebar-brand p,
        .admin-sidebar .sidebar-brand p,
        .sidebar .brand p {
            margin-top: 7px;
            color: #BDB4B7 !important;
            font-size: 9px !important;
            font-weight: 700;
            letter-spacing: 2px;
            line-height: 1.6;
        }
        .cashier-sidebar .menu-label,
        .admin-sidebar .menu-label,
        .sidebar .menu-label,
        .cashier-sidebar .sidebar-label,
        .admin-sidebar .sidebar-label,
        .sidebar .sidebar-label {
            margin: 13px 10px 9px !important;
            padding: 0 2px;
            color: #A99EA2 !important;
            font-family: 'Open Sans', sans-serif !important;
            font-size: 9px !important;
            font-weight: 800 !important;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }
        .cashier-sidebar .sidebar-menu,
        .admin-sidebar .sidebar-menu,
        .sidebar .sidebar-menu,
        .cashier-sidebar nav,
        .admin-sidebar nav,
        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .cashier-sidebar .menu-icon,
        .admin-sidebar .menu-icon,
        .sidebar .menu-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            min-width: 22px;
            color: #F3DDE2;
            font-size: 16px;
        }
        .cashier-sidebar .sidebar-bottom,
        .admin-sidebar .sidebar-bottom,
        .sidebar .sidebar-bottom {
            margin-top: auto !important;
            padding-top: 20px !important;
            border-top: 1px solid rgba(243,221,226,.16) !important;
        }
        .cashier-sidebar a.logout,
        .admin-sidebar a.logout,
        .sidebar a.logout {
            color: #F3DDE2 !important;
        }
        @media (max-width: 700px) {
            .cashier-sidebar,
            .admin-sidebar,
            .sidebar {
                position: relative !important;
                width: 100% !important;
                flex: 0 0 auto !important;
                min-height: auto !important;
                padding: 20px 16px !important;
            }
            .cashier-sidebar .sidebar-brand,
            .admin-sidebar .sidebar-brand,
            .sidebar .brand {
                padding-bottom: 15px !important;
                margin-bottom: 14px !important;
            }
            .cashier-sidebar .sidebar-bottom,
            .admin-sidebar .sidebar-bottom,
            .sidebar .sidebar-bottom {
                margin-top: 12px !important;
                padding-top: 10px !important;
            }
        }

    </style>
</head>

<body>

<div class="admin-layout">
<main class="admin-main">
        <div class="back-row"><a class="back-button" href="kasir_dashboard.php">← Kembali ke Dashboard Kasir</a></div>

        <!-- JUDUL HALAMAN -->
        <div class="page-heading">
            <div>
                <span class="eyebrow">OPERASIONAL</span>

                <h1>Antrean Pesanan</h1>

                <p>
                    Pantau pesanan yang sudah dikonfirmasi
                    dan perbarui progresnya.
                </p>
            </div>
        </div>


        <!-- NOTIFIKASI -->
        <?php showFlash(); ?>

        <div class="notice">
            <strong>Informasi pesanan:</strong>
            Pembayaran yang disimpan dari halaman kasir
            sudah dikonfirmasi. Perbarui status pesanan
            dari Diproses menjadi Siap Diambil, lalu Selesai.
        </div>


        <!-- VERIFIKASI PESANAN PELANGGAN -->
        <section class="pending-section">
            <div class="pending-heading">
                <div>
                    <span class="eyebrow">PERLU TINDAKAN</span>
                    <h2>Pesanan Menunggu ACC</h2>
                    <p>Periksa pembayaran pelanggan sebelum menerima pesanan.</p>
                </div>
                <span class="pending-count"><?= mysqli_num_rows($pendingOrders); ?> pesanan</span>
            </div>
            <?php if (mysqli_num_rows($pendingOrders) === 0): ?>
                <div class="pending-empty">Belum ada pesanan yang menunggu konfirmasi.</div>
            <?php else: ?>
                <div class="pending-grid">
                    <?php while ($pending = mysqli_fetch_assoc($pendingOrders)): ?>
                        <article class="pending-card">
                            <div class="pending-card-top">
                                <strong><?= e($pending['id_pesanan']); ?></strong>
                                <span class="status">Menunggu ACC</span>
                            </div>
                            <h3><?= e($pending['nama_pemesan']); ?></h3>
                            <p class="muted"><?= e($pending['tipe_pesanan']); ?> · <?= e($pending['tgl_pesan']); ?></p>
                            <div class="pending-payment">
                                <span>Metode pembayaran</span>
                                <strong><?= e(strtoupper($pending['metode'] ?? '-')); ?>
                                    <?= !empty($pending['jenis']) ? ' · ' . e(strtoupper($pending['jenis'])) : ''; ?>
                                </strong>
                            </div>
                            <div class="pending-total">
                                <span>Total tagihan</span>
                                <strong><?= rupiah($pending['total_harga']); ?></strong>
                            </div>
                            <?php if (($pending['metode'] ?? '') === 'transfer'): ?>
                                <?php if (!empty($pending['bukti_pembayaran'])): ?>
                                    <a class="btn btn-outline btn-small" target="_blank"
                                       href="../<?= e($pending['bukti_pembayaran']); ?>">Lihat Bukti Pembayaran</a>
                                <?php else: ?>
                                    <p class="proof-missing">Bukti pembayaran belum diunggah.</p>
                                <?php endif; ?>
                            <?php endif; ?>
                            <form method="POST" class="approve-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()); ?>">
                                <input type="hidden" name="id_pesanan" value="<?= e($pending['id_pesanan']); ?>">
                                <input type="hidden" name="action" value="approve">
                                <?php if (($pending['metode'] ?? '') === 'tunai'): ?>
                                    <label>Uang tunai diterima</label>
                                    <input class="form-control" type="number" name="uang_diterima"
                                           min="<?= (int)$pending['total_harga']; ?>" step="1"
                                           placeholder="Masukkan uang yang diterima" required>
                                <?php endif; ?>
                                <button class="btn btn-primary" type="submit"
                                    <?= (($pending['metode'] ?? '') === 'transfer' && empty($pending['bukti_pembayaran'])) ? 'disabled' : ''; ?>>
                                    ACC Pesanan
                                </button>
                            </form>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- RINGKASAN PESANAN -->
        <section class="queue-summary">

            <div class="queue-summary-item">
                <span>Pesanan Selesai</span>

                <strong>
                    <?= (int) ($queueCounts['selesai'] ?? 0); ?>
                </strong>
            </div>

            <div class="queue-summary-item">
                <span>Menunggu Konfirmasi</span>

                <strong>
                    <?= (int) ($queueCounts['menunggu_konfirmasi'] ?? 0); ?>
                </strong>
            </div>


            <div class="queue-summary-item">
                <span>Diproses</span>

                <strong>
                    <?= (int) ($queueCounts['diproses'] ?? 0); ?>
                </strong>
            </div>

            <div class="queue-summary-item">
                <span>Siap Diambil</span>

                <strong>
                    <?= (int) ($queueCounts['siap_diambil'] ?? 0); ?>
                </strong>
            </div>

        </section>


        <!-- FILTER PESANAN -->
        <form method="GET" class="queue-filter">

            <input
                class="form-control"
                type="search"
                name="cari"
                value="<?= e($queueSearch); ?>"
                placeholder="Cari ID pesanan atau nama pelanggan..."
            >

            <select class="form-control" name="status">

                <option value="">Semua Status</option>

                <option
                    value="diproses"
                    <?= $queueStatus === 'diproses' ? 'selected' : ''; ?>
                >
                    Diproses
                </option>

                <option
                    value="siap_diambil"
                    <?= $queueStatus === 'siap_diambil' ? 'selected' : ''; ?>
                >
                    Siap Diambil
                </option>

            </select>

            <button class="btn btn-dark" type="submit">
                Terapkan
            </button>

            <a
                class="btn btn-outline"
                href="antrean_pesanan.php"
            >
                Reset
            </a>

        </form>


        <!-- TABEL ANTREAN -->
        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>ID Pesanan / Waktu</th>
                        <th>Pelanggan</th>
                        <th>Pesanan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($orders) === 0): ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada antrean aktif.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php while ($order = mysqli_fetch_assoc($orders)): ?>

                            <?php
                            // ID pesanan sekarang berbentuk VARCHAR
                            $id = (string) $order['id_pesanan'];

                            // Ambil detail setiap pesanan
                            $detailStmt = mysqli_prepare(
                                $conn,
                                "
                                SELECT
                                    d.*,
                                    m.nama_menu

                                FROM detail_pesanan d

                                JOIN menu m
                                    ON m.id_menu = d.id_menu

                                WHERE d.id_pesanan = ?
                                "
                            );

                            mysqli_stmt_bind_param(
                                $detailStmt,
                                's',
                                $id
                            );

                            mysqli_stmt_execute($detailStmt);

                            $details = mysqli_stmt_get_result(
                                $detailStmt
                            );
                            ?>

                            <tr>

                                <!-- ID DAN WAKTU -->
                                <td>
                                    <strong>
                                        <?= e($order['id_pesanan']); ?>
                                    </strong>

                                    <br>

                                    <small>
                                        <?= e($order['tgl_pesan']); ?>
                                    </small>
                                </td>


                                <!-- PELANGGAN -->
                                <td>
                                    <?= e($order['nama_pemesan']); ?>

                                    <br>

                                    <small>
                                        <?= $order['tipe_pesanan'] === 'dine_in'
                                            ? 'Dine-in'
                                            : 'Pickup'; ?>
                                    </small>
                                </td>


                                <!-- DETAIL MENU -->
                                <td>

                                    <?php while ($d = mysqli_fetch_assoc($details)): ?>

                                        <div>
                                            <?= (int) $d['jumlah']; ?>×
                                            <?= e($d['nama_menu']); ?>
                                            (<?= e($d['ukuran']); ?>)
                                        </div>

                                        <small class="muted">
                                            <?= e($d['level_gula']); ?>
                                            ·
                                            <?= e($d['level_es']); ?>

                                            <?= !empty($d['catatan'])
                                                ? ' · ' . e($d['catatan'])
                                                : ''; ?>
                                        </small>

                                    <?php endwhile; ?>

                                    <?php mysqli_stmt_close($detailStmt); ?>

                                </td>


                                <!-- TOTAL HARGA -->
                                <td>
                                    <strong>
                                        <?= rupiah($order['total_harga']); ?>
                                    </strong>
                                </td>


                                <!-- PEMBAYARAN -->
                                <td>

                                    <?= e(strtoupper($order['metode'] ?? '-')); ?>

                                    <br>

                                    <small>
                                        <?= e($order['status_bayar'] ?? '-'); ?>
                                    </small>

                                </td>


                                <!-- STATUS PESANAN -->
                                <td>

                                    <span class="status status-<?= e($order['status_pesanan']); ?>">
                                        <?= e(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $order['status_pesanan']
                                            )
                                        ); ?>
                                    </span>

                                </td>


                                <!-- TINDAKAN -->
                                <td class="actions-cell">

                                    <?php if ($order['status_pesanan'] === 'diproses'): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_pesanan"
                                                value="<?= e($id); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="status"
                                            >

                                            <input
                                                type="hidden"
                                                name="status_baru"
                                                value="siap_diambil"
                                            >

                                            <button
                                                class="btn btn-primary btn-small"
                                                type="submit"
                                            >
                                                Tandai Siap
                                            </button>

                                        </form>

                                    <?php elseif ($order['status_pesanan'] === 'siap_diambil'): ?>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="id_pesanan"
                                                value="<?= e($id); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="status"
                                            >

                                            <input
                                                type="hidden"
                                                name="status_baru"
                                                value="selesai"
                                            >

                                            <button
                                                class="btn btn-primary btn-small"
                                                type="submit"
                                            >
                                                Selesaikan
                                            </button>

                                        </form>

                                    <?php endif; ?>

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

<style>
.admin-layout{display:block!important;width:100%;}.admin-main{width:100%;max-width:1600px;margin:0 auto;}
</style>
