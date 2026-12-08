<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';
require '../config/functions.php';
wajibLogin(['kasir']);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $orderId = trim($_POST['id_pesanan'] ?? '');
    if ($orderId === '') {
        redirectWithMessage('antrean_pesanan.php', 'error', 'ID pesanan tidak valid.');
    }
    $action = $_POST['action'] ?? '';

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "SELECT status_pesanan, batas_waktu FROM pesanan WHERE id_pesanan=? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 's', $orderId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) throw new Exception('Pesanan tidak ditemukan.');

        if ($action === 'status') {
            $newStatus = $_POST['status_baru'] ?? '';
            $allowed = [
                'diproses' => ['siap_diambil'],
                'siap_diambil' => ['selesai']
            ];
            $current = $order['status_pesanan'];
            if (!isset($allowed[$current]) || !in_array($newStatus, $allowed[$current], true)) {
                throw new Exception('Perubahan status tidak diizinkan.');
            }
            $stmt = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan=? WHERE id_pesanan=?");
            mysqli_stmt_bind_param($stmt, 'ss', $newStatus, $orderId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $message = 'Status pesanan berhasil diperbarui.';
        } else {
            throw new Exception('Aksi tidak dikenal.');
        }

        mysqli_commit($conn);
        redirectWithMessage('antrean_pesanan.php', 'success', $message);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        redirectWithMessage('antrean_pesanan.php', 'error', $e->getMessage());
    }
}

$queueSearch = trim($_GET['cari'] ?? '');
$queueStatus = $_GET['status'] ?? '';
$queueStatuses = ['diproses','siap_diambil'];

$sql = "SELECT p.*, b.metode, b.jenis AS jenis_transfer, b.jumlah_bayar, b.uang_diterima, b.kembalian, b.status_bayar
        FROM pesanan p
        LEFT JOIN pembayaran b ON b.id_pesanan=p.id_pesanan
        WHERE p.status_pesanan IN ('diproses','siap_diambil')";
$params = [];
$types = '';

if (in_array($queueStatus, $queueStatuses, true)) {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $queueStatus;
    $types .= 's';
}
if ($queueSearch !== '') {
    $sql .= " AND (p.id_pesanan LIKE ? OR p.nama_pemesan LIKE ?)";
    $keyword = '%' . $queueSearch . '%';
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= 'ss';
}
$sql .= " ORDER BY FIELD(p.status_pesanan,'diproses','siap_diambil'), p.tgl_pesan ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    bindParams($stmt, $types, $params);
}
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

$queueCounts = [];
$countResult = mysqli_query($conn, "SELECT status_pesanan, COUNT(*) AS total FROM pesanan WHERE status_pesanan IN ('diproses','siap_diambil','selesai') GROUP BY status_pesanan");
while ($countRow = mysqli_fetch_assoc($countResult)) {
    $queueCounts[$countRow['status_pesanan']] = (int)$countRow['total'];
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Antrean Pesanan - SEMPAT Coffee</title><link rel="stylesheet" href="../css/style.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap');
:root{--coffee:#4b3026;--coffee2:#684638;--caramel:#b78662;--cream:#f7f2eb;--paper:#fffdf9;--line:#eadfd3;--muted:#8c7b70;--green:#34765a;--amber:#a56b22;--shadow:0 8px 26px rgba(69,45,31,.07)}
*{box-sizing:border-box}body{margin:0;background:#f6f2ed;color:#49352c;font-family:'DM Sans',Arial,sans-serif;font-size:14px}
.admin-layout{display:flex;min-height:100vh}.admin-main{flex:1;min-width:0;padding:34px 38px 50px;max-width:1600px;margin:0 auto}
/* Sidebar helper supports the common sidebar class names used by the project */
.admin-sidebar,.cashier-sidebar,.sidebar{width:250px;flex:0 0 250px;min-height:100vh;background:#38251f;color:#f8eee5;padding:25px 18px;box-shadow:5px 0 22px rgba(40,25,18,.08)}
.admin-sidebar h2,.cashier-sidebar h2,.sidebar h2,.admin-sidebar h3,.cashier-sidebar h3,.sidebar h3{font-family:'Playfair Display',serif;color:#fff8f0;margin:0 0 6px}
.admin-sidebar a,.cashier-sidebar a,.sidebar a{display:block;padding:11px 13px;margin:4px 0;border-radius:9px;color:#eadbd0;text-decoration:none;font-size:13px;transition:.2s}
.admin-sidebar a:hover,.cashier-sidebar a:hover,.sidebar a:hover,.admin-sidebar a.active,.cashier-sidebar a.active,.sidebar a.active{background:#684638;color:#fff}
.page-heading{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:23px}.eyebrow{display:inline-block;color:#a17a60;font-size:10px;font-weight:700;letter-spacing:2px;margin-bottom:8px}.page-heading h1{font-family:'Playfair Display',Georgia,serif;font-size:34px;color:var(--coffee);margin:0 0 7px}.page-heading p{margin:0;color:var(--muted);font-size:13px}
.notice{padding:15px 18px;margin-bottom:20px;background:#f2e9dc;border:1px solid #e6d6c3;border-left:4px solid var(--caramel);border-radius:11px;color:#654b3c;line-height:1.65;font-size:13px}.notice strong{color:#493128}
.queue-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:22px}.queue-summary-item{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:18px 20px;box-shadow:var(--shadow);position:relative;overflow:hidden}.queue-summary-item:after{content:'';position:absolute;width:5px;left:0;top:0;bottom:0;background:#66866f}.queue-summary-item:nth-child(2):after{background:#b78662}.queue-summary-item:nth-child(3):after{background:#7891a6}.queue-summary-item span{display:block;color:var(--muted);font-size:12px;font-weight:600;margin-bottom:8px}.queue-summary-item strong{font-family:'Playfair Display',serif;font-size:30px;color:var(--coffee)}
.queue-filter{display:flex;gap:10px;align-items:center;background:var(--paper);border:1px solid var(--line);border-radius:13px;padding:14px;margin-bottom:18px;box-shadow:var(--shadow)}.form-control{height:42px;padding:0 13px;border:1px solid #dfd2c5;border-radius:8px;background:white;color:#49352c;font:inherit;outline:none}.form-control:focus{border-color:#a17a60;box-shadow:0 0 0 3px rgba(161,122,96,.13)}.queue-filter input{flex:1;min-width:180px}.queue-filter select{min-width:190px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:0 15px;border:0;border-radius:8px;text-decoration:none;font:600 12px 'DM Sans',sans-serif;cursor:pointer;white-space:nowrap;transition:.2s}.btn-dark,.btn-primary{background:var(--coffee2);color:#fff}.btn-dark:hover,.btn-primary:hover{background:#493128;transform:translateY(-1px)}.btn-outline{border:1px solid #d8c7b8;background:#fff;color:#654b3c}.btn-outline:hover{background:#f5eee6}.btn-danger{background:#a94e43;color:#fff}.btn-small{min-height:32px;padding:0 11px;font-size:11px}
.table-wrap{width:100%;overflow-x:auto;background:var(--paper);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow)}table{width:100%;border-collapse:separate;border-spacing:0;min-width:980px}thead th{background:#f0e8de;color:#604638;font-size:11px;text-transform:uppercase;letter-spacing:.6px;text-align:left;padding:15px 14px;white-space:nowrap;border-bottom:1px solid var(--line)}thead th:first-child{border-top-left-radius:13px}thead th:last-child{border-top-right-radius:13px}tbody td{padding:15px 14px;border-bottom:1px solid #eee6de;vertical-align:middle;font-size:12px;line-height:1.55;color:#59463b}tbody tr:last-child td{border-bottom:0}tbody tr:hover{background:#fdf9f4}tbody td strong{color:#493128}tbody td small{font-size:10px;color:#968477}.muted{color:#968477}.status{display:inline-block;padding:6px 10px;border-radius:30px;background:#f5ead9;color:#93611f;font-size:10px;font-weight:700;text-transform:capitalize;white-space:nowrap}.status-diproses{background:#e8efe9;color:#3e7152}.status-siap_diambil{background:#e8edf3;color:#4f6e8c}.actions-cell{min-width:135px}.actions-cell form{margin:0 0 6px}.inline-form{display:inline-block}.text-center{text-align:center;padding:30px!important;color:var(--muted)}
.flash,.alert{border-radius:9px;padding:12px 15px;margin:0 0 16px}
@media(max-width:1000px){.admin-main{padding:25px 20px}.admin-sidebar,.cashier-sidebar,.sidebar{width:215px;flex-basis:215px}.queue-filter{flex-wrap:wrap}.queue-filter input{flex-basis:100%}}
@media(max-width:700px){.admin-layout{display:block}.admin-sidebar,.cashier-sidebar,.sidebar{width:100%;min-height:auto;padding:15px}.admin-main{padding:22px 14px}.page-heading h1{font-size:28px}.queue-summary{gap:9px}.queue-summary-item{padding:14px 12px}.queue-summary-item strong{font-size:25px}.queue-filter>*{width:100%}.queue-filter input{flex-basis:100%}}
</style>
</head>
<body><div class="admin-layout"><?php renderCashierSidebar('antrean_pesanan.php'); ?><main class="admin-main">
    <div class="page-heading"><div><span class="eyebrow">OPERASIONAL</span><h1>Antrean Pesanan</h1><p>Pantau pesanan yang sudah dikonfirmasi dan perbarui progresnya.</p></div></div>
    <?php showFlash(); ?>
    <div class="notice"><strong>Informasi pesanan:</strong> pembayaran yang disimpan dari halaman kasir sudah dikonfirmasi. Perbarui status pesanan dari Diproses menjadi Siap Diambil, lalu Selesai.</div>
    <div class="queue-summary">
        <div class="queue-summary-item"><span>Pesanan Selesai</span><strong><?= (int)($queueCounts['selesai'] ?? 0); ?></strong></div>
        <div class="queue-summary-item"><span>Diproses</span><strong><?= (int)($queueCounts['diproses'] ?? 0); ?></strong></div>
        <div class="queue-summary-item"><span>Siap Diambil</span><strong><?= (int)($queueCounts['siap_diambil'] ?? 0); ?></strong></div>
    </div>
    <form method="GET" class="queue-filter">
        <input class="form-control" type="search" name="cari" value="<?= e($queueSearch); ?>" placeholder="Cari ID pesanan atau nama pelanggan...">
        <select class="form-control" name="status">
            <option value="">Semua Status</option>
            <option value="diproses" <?= $queueStatus==='diproses'?'selected':''; ?>>Diproses</option>
            <option value="siap_diambil" <?= $queueStatus==='siap_diambil'?'selected':''; ?>>Siap Diambil</option>
        </select>
        <button class="btn btn-dark" type="submit">Terapkan</button>
        <a class="btn btn-outline" href="antrean_pesanan.php">Reset</a>
    </form>
    <div class="table-wrap">
        <table><thead><tr><th>ID Pesanan / Waktu</th><th>Pelanggan</th><th>Pesanan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
    <?php if (mysqli_num_rows($orders) === 0): ?><tr><td colspan="7" class="text-center">Belum ada antrean aktif.</td></tr><?php endif; ?>
    <?php while ($order=mysqli_fetch_assoc($orders)): ?>
        <?php
        $id = (string)$order['id_pesanan'];
        $detailStmt = mysqli_prepare($conn, "SELECT d.*,m.nama_menu FROM detail_pesanan d JOIN menu m ON m.id_menu=d.id_menu WHERE d.id_pesanan=?");
        mysqli_stmt_bind_param($detailStmt, 's', $id);
        mysqli_stmt_execute($detailStmt);
        $details = mysqli_stmt_get_result($detailStmt);
        ?>
        <tr>
            <td><strong><?= e($order['id_pesanan']); ?></strong><br><small><?= e($order['tgl_pesan']); ?></small></td>
            <td><?= e($order['nama_pemesan']); ?><br><small><?= $order['tipe_pesanan']==='dine_in'?'Dine-in':'Pickup'; ?></small></td>
            <td><?php while ($d=mysqli_fetch_assoc($details)): ?><div><?= (int)$d['jumlah']; ?>× <?= e($d['nama_menu']); ?> (<?= e($d['ukuran']); ?>)</div><small class="muted"><?= e($d['level_gula']); ?> · <?= e($d['level_es']); ?><?= $d['catatan'] ? ' · '.e($d['catatan']) : ''; ?></small><?php endwhile; mysqli_stmt_close($detailStmt); ?></td>
            <td><strong><?= rupiah($order['total_harga']); ?></strong></td>
            <td><?= e(strtoupper($order['metode'] ?? '-')); ?><?= $order['jenis_transfer'] ? '<br><small>'.e(strtoupper($order['jenis_transfer'])).'</small>' : ''; ?><br><small><?= e($order['status_bayar'] ?? '-'); ?></small><?php if (($order['metode'] ?? '') === 'tunai'): ?><br><small>Uang: <?= rupiah($order['uang_diterima']); ?></small><br><small>Kembali: <?= rupiah($order['kembalian']); ?></small><?php endif; ?></td>
            <td><span class="status status-<?= e($order['status_pesanan']); ?>"><?= e(str_replace('_',' ',$order['status_pesanan'])); ?></span></td>
            <td class="actions-cell">
                <?php if ($order['status_pesanan']==='diproses'): ?>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()); ?>"><input type="hidden" name="id_pesanan" value="<?= $id; ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status_baru" value="siap_diambil"><button class="btn btn-primary btn-small" type="submit">Tandai Siap</button></form>
                <?php elseif ($order['status_pesanan']==='siap_diambil'): ?>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()); ?>"><input type="hidden" name="id_pesanan" value="<?= $id; ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="status_baru" value="selesai"><button class="btn btn-primary btn-small" type="submit">Selesaikan</button></form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody></table></div>
</main></div></body></html>
