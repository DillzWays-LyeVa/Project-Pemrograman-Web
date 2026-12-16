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

function restoreOrderStock(mysqli $conn, string $orderId): void
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_menu, SUM(jumlah) AS total_jumlah
         FROM detail_pesanan
         WHERE id_pesanan = ?
         GROUP BY id_menu"
    );
    mysqli_stmt_bind_param($stmt, 's', $orderId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $items = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }

    mysqli_stmt_close($stmt);

    foreach ($items as $item) {
        $idMenu = (string) $item['id_menu'];
        $jumlah = (int) $item['total_jumlah'];

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE menu
             SET stok = stok + ?,
                 status = 'tersedia'
             WHERE id_menu = ?"
        );
        mysqli_stmt_bind_param($stmt, 'is', $jumlah, $idMenu);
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
            $expiredIds[] = (string) $row['id_pesanan'];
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
            mysqli_stmt_bind_param($stmt, 's', $orderId);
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
                mysqli_stmt_bind_param($stmt, 's', $orderId);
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
    echo '<a href="/Project-Pemrograman-Web/auth/logout.php" class="logout-link">Logout</a></aside>';
}

function renderCashierSidebar($active = '')
{
    $links = [
        'kasir_dashboard.php' => 'Dashboard',
        'transaksi_baru.php' => 'Transaksi Baru',
        'antrean_pesanan.php' => 'Antrean Pesanan'
    ];

    echo '<aside class="sidebar"><h2>☕ SEMPAT COFFEE</h2><p>Panel Kasir</p>';
    foreach ($links as $file => $label) {
        $class = $active === $file ? ' class="active"' : '';
        echo '<a' . $class . ' href="' . e($file) . '">' . e($label) . '</a>';
    }
    echo '<a href="/Project-Pemrograman-Web/auth/logout.php" class="logout-link">Logout</a></aside>';
}

//id_menu

function prefixKategoriMenu($conn, $kategori) {
    $stmt = mysqli_prepare($conn, "SELECT prefix_id FROM kategori_menu WHERE nama_kategori = ? AND aktif = 1 LIMIT 1");
    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "s", $kategori);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$row) {
        throw new Exception("Kategori menu tidak ditemukan atau tidak aktif.");
    }
    return $row['prefix_id'];
}

// Mengunci pembuatan ID berdasarkan kategori.
function kunciIdMenu($conn, $kategori) {

    $prefix = prefixKategoriMenu($conn, $kategori);
    $namaKunci = 'sempat_menu_' . $prefix;

    $sql = "SELECT GET_LOCK(?, 10) AS berhasil";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $namaKunci);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$row || (int) $row['berhasil'] !== 1) {
        throw new Exception(
            "Gagal mendapatkan kunci ID menu. Silakan coba lagi."
        );
    }

    return [
        'prefix' => $prefix,
        'nama_kunci' => $namaKunci
    ];
}


// Membuat ID menu otomatis.
function buatIdMenu($conn, $prefix) {

    $pola = $prefix . '-%';

    $sql = "SELECT MAX(
                CAST(SUBSTRING(id_menu, 4) AS UNSIGNED)
            ) AS nomor
            FROM menu
            WHERE id_menu LIKE ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $pola);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($error);
    }

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $nomorTerakhir = (int) ($row['nomor'] ?? 0);
    $nomorBaru = $nomorTerakhir + 1;

    return $prefix . '-' .
        str_pad($nomorBaru, 3, '0', STR_PAD_LEFT);
}


// Melepaskan kunci setelah proses selesai.
function lepaskanKunciIdMenu($conn, $namaKunci) {

    $sql = "SELECT RELEASE_LOCK(?)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $namaKunci);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

//id pembayaran

function buatIdPembayaran(mysqli $conn, string $metode): array
{
    if ($metode === 'tunai') {
        $prefix = 'T';
    } elseif ($metode === 'transfer') {
        $prefix = 'N';
    } else {
        throw new Exception("Metode pembayaran tidak valid.");
    }

    $tanggalKode = date('dmy');
    $namaKunci = 'urut_pembayaran_' . date('Ymd');

    // Kunci penomoran
    $stmt = $conn->prepare("SELECT GET_LOCK(?, 10)");
    $stmt->bind_param("s", $namaKunci);
    $stmt->execute();
    $stmt->bind_result($hasilKunci);
    $stmt->fetch();
    $stmt->close();

    if ((int) $hasilKunci !== 1) {
        throw new Exception("Gagal mendapatkan kunci nomor pembayaran.");
    }

    try {

        // Cari nomor urut terakhir
        $stmt = $conn->prepare("
            SELECT COALESCE(
                MAX(CAST(SUBSTRING(id_pembayaran, 9) AS UNSIGNED)),
                0
            )
            FROM pembayaran
            WHERE SUBSTRING(id_pembayaran, 3, 6) = ?
        ");

        $stmt->bind_param("s", $tanggalKode);
        $stmt->execute();
        $stmt->bind_result($nomorTerakhir);
        $stmt->fetch();
        $stmt->close();

        $nomorBaru = (int) $nomorTerakhir + 1;

        return [
            'id' => $prefix . '-' . $tanggalKode . sprintf('%02d', $nomorBaru),
            'lock' => $namaKunci
        ];

    } catch (Throwable $e) {
        lepasKunciPembayaran($conn, $namaKunci);
        throw $e;
    }
}


function lepasKunciPembayaran(mysqli $conn, string $namaKunci): void
{
    $stmt = $conn->prepare("SELECT RELEASE_LOCK(?)");
    $stmt->bind_param("s", $namaKunci);
    $stmt->execute();
    $stmt->close();
}
// Membuat ID pesanan dengan format 2 huruf acak dan 4 angka.
function buatIdPesanan(mysqli $conn): string
{
    $namaKunci = 'sempat_id_pesanan';

    $stmt = mysqli_prepare($conn, "SELECT GET_LOCK(?, 10)");
    if (!$stmt) {
        throw new Exception("Gagal menyiapkan pengunci ID pesanan: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 's', $namaKunci);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $hasilKunci);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ((int) $hasilKunci !== 1) {
        throw new Exception("Tidak dapat mengunci pembuatan ID pesanan. Silakan coba lagi.");
    }

    try {
        do {
            $huruf = chr(random_int(65, 90)) . chr(random_int(65, 90));
            $angka = str_pad(
                (string) random_int(0, 9999),
                4,
                '0',
                STR_PAD_LEFT
            );

            $idPesanan = $huruf . '-' . $angka;

            $stmt = mysqli_prepare(
                $conn,
                "SELECT 1 FROM pesanan WHERE id_pesanan = ? LIMIT 1"
            );

            if (!$stmt) {
                throw new Exception("Gagal memeriksa ID pesanan: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param($stmt, 's', $idPesanan);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            $sudahAda = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);

        } while ($sudahAda);

        return $idPesanan;

    } catch (Throwable $e) {
        lepasKunciIdPesanan($conn, $namaKunci);
        throw $e;
    }
}

function lepasKunciIdPesanan(mysqli $conn, string $namaKunci): void
{
    $stmt = mysqli_prepare($conn, "SELECT RELEASE_LOCK(?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $namaKunci);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}


// POIN -- Menghitung poin yang diperoleh pelanggan
function hitungPoinDiperoleh($totalBelanja, $idUser)
{
    // Non-member tidak mendapatkan poin
    if (empty($idUser)) {
        return 0;
    }

    // Setiap belanja Rp10 mendapatkan 1 poin
    return (int) floor($totalBelanja / 10);
}


// Menghitung potongan harga dari poin
function hitungPotonganPoin($poinDigunakan)
{
    // 1 poin = Rp1
    return max(0, (int) $poinDigunakan);
}


// Membatasi jumlah poin yang boleh digunakan
function batasiPoinDigunakan($poinDiminta, $saldoPoin, $totalBelanja)
{
    $poinDiminta = max(0, (int) $poinDiminta);

    return min(
        $poinDiminta,
        (int) $saldoPoin,
        (int) $totalBelanja
    );
}
?>