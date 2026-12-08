<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value)
{
    return 'Rp ' . number_format((int) $value, 0, ',', '.');
}

function bindParams(mysqli_stmt $stmt, string $types, array &$params)
{
    if ($types === '' || !$params) {
        return true;
    }

    $bindValues = [$stmt, $types];
    foreach ($params as $key => &$value) {
        $bindValues[] = &$value;
    }
    unset($value);

    return call_user_func_array('mysqli_stmt_bind_param', $bindValues);
}

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf()
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Permintaan tidak valid atau sesi formulir telah berakhir. Silakan kembali dan coba lagi.');
    }
}

function redirectWithMessage($url, $type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $url);
    exit;
}

function showFlash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $class = $flash['type'] === 'success' ? 'alert-success' : 'alert-error';
    echo '<div class="' . $class . '">' . e($flash['message']) . '</div>';
}

function restoreOrderStock(mysqli $conn, int $orderId)
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_menu, SUM(jumlah) AS total_jumlah
         FROM detail_pesanan
         WHERE id_pesanan = ?
         GROUP BY id_menu"
    );
    mysqli_stmt_bind_param($stmt, 'i', $orderId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }
    mysqli_stmt_close($stmt);

    foreach ($items as $item) {
        $idMenu = (int) $item['id_menu'];
        $jumlah = (int) $item['total_jumlah'];

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE menu
             SET stok = stok + ?,
                 status = 'tersedia'
             WHERE id_menu = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $jumlah, $idMenu);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function expirePendingOrders(mysqli $conn)
{
    mysqli_begin_transaction($conn);

    try {
        $result = mysqli_query(
            $conn,
            "SELECT id_pesanan
             FROM pesanan
             WHERE status_pesanan = 'menunggu_pembayaran'
               AND batas_waktu IS NOT NULL
               AND batas_waktu <= NOW()
             FOR UPDATE"
        );

        $expiredIds = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $expiredIds[] = (int) $row['id_pesanan'];
        }

        foreach ($expiredIds as $orderId) {
            restoreOrderStock($conn, $orderId);

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE pesanan
                 SET status_pesanan = 'kadaluarsa'
                 WHERE id_pesanan = ?
                   AND status_pesanan = 'menunggu_pembayaran'"
            );
            mysqli_stmt_bind_param($stmt, 'i', $orderId);
            mysqli_stmt_execute($stmt);
            $changed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($changed === 1) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE pembayaran
                     SET status_bayar = 'dibatalkan'
                     WHERE id_pesanan = ? AND status_bayar = 'menunggu'"
                );
                mysqli_stmt_bind_param($stmt, 'i', $orderId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

function renderAdminSidebar($active = '')
{
    $links = [
        'admin/admin_dashboard.php' => 'Dashboard',
        'menu/kelola_menu.php' => 'Kelola Menu & Stok',
        'laporan.php' => 'Laporan'
    ];

    echo '<aside class="sidebar"><h2>☕ SEMPAT COFFEE</h2><p>Panel Admin</p>';
    foreach ($links as $file => $label) {
        $class = $active === $file ? ' class="active"' : '';
        echo '<a' . $class . ' href="' . e($file) . '">' . e($label) . '</a>';
    }
    echo '<a href="../auth/logout.php" class="logout-link">Logout</a></aside>';
}

function renderCashierSidebar($active = '')
{
    $links = [
        'kasir_dashboard.php' => 'Dashboard',
        'transaksi_baru.php' => 'Transaksi Baru',
        'antrean_pesanan.php' => 'Antrean Pesanan',
        'riwayat_transaksi.php' => 'Riwayat Transaksi'
    ];

    echo '<aside class="sidebar"><h2>☕ SEMPAT COFFEE</h2><p>Panel Kasir</p>';
    foreach ($links as $file => $label) {
        $class = $active === $file ? ' class="active"' : '';
        echo '<a' . $class . ' href="' . e($file) . '">' . e($label) . '</a>';
    }
    echo '<a href="../auth/logout.php" class="logout-link">Logout</a></aside>';
}
