<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';
require '../config/functions.php';

wajibLogin(['pelanggan']);

$idUser = (string) ($_SESSION['id_user'] ?? '');
$namaPelanggan = $_SESSION['nama'] ?? 'Pelanggan';

if ($idUser === '') {
    header('Location: ../view/login.php');
    exit;
}

// Ambil notifikasi checkout satu kali agar popup tidak muncul lagi saat refresh.
$popupPesananBerhasil = $_SESSION['popup_pesanan_berhasil'] ?? null;
unset($_SESSION['popup_pesanan_berhasil']);

/*
 * Ringkasan member:
 * - Poin dihitung dari poin_didapat dikurangi poin_digunakan.
 * - Belanja dan jumlah produk hanya menghitung pesanan selesai.
 */
$sqlRingkasan = "
    SELECT
        COALESCE(SUM(CASE WHEN status_pesanan = 'selesai' THEN 1 ELSE 0 END), 0) AS total_pembelian,
        COALESCE(SUM(CASE WHEN status_pesanan = 'selesai' THEN total_harga ELSE 0 END), 0) AS total_belanja,
        COALESCE(SUM(CASE WHEN status_pesanan = 'selesai' THEN poin_didapat ELSE 0 END), 0) AS total_poin_didapat,
        COALESCE(SUM(poin_digunakan), 0) AS total_poin_digunakan
    FROM pesanan
    WHERE id_user = ?
";
$stmtRingkasan = mysqli_prepare($conn, $sqlRingkasan);
if (!$stmtRingkasan) {
    die('Gagal mengambil ringkasan member: ' . e(mysqli_error($conn)));
}
mysqli_stmt_bind_param($stmtRingkasan, 's', $idUser);
mysqli_stmt_execute($stmtRingkasan);
$dataRingkasan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRingkasan));
mysqli_stmt_close($stmtRingkasan);

$totalPembelian = (int) ($dataRingkasan['total_pembelian'] ?? 0);
$totalBelanja = (int) ($dataRingkasan['total_belanja'] ?? 0);
$totalPoin = max(0, (int) ($dataRingkasan['total_poin_didapat'] ?? 0) - (int) ($dataRingkasan['total_poin_digunakan'] ?? 0));

$sqlProduk = "
    SELECT COALESCE(SUM(dp.jumlah), 0) AS total_produk
    FROM detail_pesanan dp
    INNER JOIN pesanan p ON p.id_pesanan = dp.id_pesanan
    WHERE p.id_user = ? AND p.status_pesanan = 'selesai'
";
$stmtProduk = mysqli_prepare($conn, $sqlProduk);
if (!$stmtProduk) {
    die('Gagal menghitung produk: ' . e(mysqli_error($conn)));
}
mysqli_stmt_bind_param($stmtProduk, 's', $idUser);
mysqli_stmt_execute($stmtProduk);
$dataProduk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtProduk));
mysqli_stmt_close($stmtProduk);
$totalProduk = (int) ($dataProduk['total_produk'] ?? 0);

/* Ambil seluruh pesanan yang ditampilkan pada aktivitas member. */
$sqlAktivitas = "
    SELECT
        p.id_pesanan,
        p.tipe_pesanan,
        p.total_harga,
        p.status_pesanan,
        p.tgl_pesan,
        COALESCE(SUM(dp.jumlah), 0) AS jumlah_produk,
        GROUP_CONCAT(CONCAT(m.nama_menu, ' (', dp.jumlah, 'x)') ORDER BY m.nama_menu SEPARATOR ', ') AS daftar_produk
    FROM pesanan p
    LEFT JOIN detail_pesanan dp ON dp.id_pesanan = p.id_pesanan
    LEFT JOIN menu m ON m.id_menu = dp.id_menu
    WHERE p.id_user = ?
      AND p.status_pesanan IN ('menunggu_konfirmasi', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan')
    GROUP BY p.id_pesanan, p.tipe_pesanan, p.total_harga, p.status_pesanan, p.tgl_pesan
    ORDER BY p.tgl_pesan DESC
";
$stmtAktivitas = mysqli_prepare($conn, $sqlAktivitas);
if (!$stmtAktivitas) {
    die('Gagal mengambil aktivitas pesanan: ' . e(mysqli_error($conn)));
}
mysqli_stmt_bind_param($stmtAktivitas, 's', $idUser);
mysqli_stmt_execute($stmtAktivitas);
$hasilAktivitas = mysqli_stmt_get_result($stmtAktivitas);

$aktivitas = [
    'menunggu_konfirmasi' => [],
    'diproses' => [],
    'siap_diambil' => [],
    'selesai' => [],
    'dibatalkan' => []
];
while ($row = mysqli_fetch_assoc($hasilAktivitas)) {
    $aktivitas[$row['status_pesanan']][] = $row;
}
mysqli_stmt_close($stmtAktivitas);

function labelStatusMember($status)
{
    $label = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'diproses' => 'Diproses',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan'
    ];
    return $label[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function rupiahMember($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Member | SEMPAT Coffee</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>

:root {
    --primary: #e51b32;
    --primary-dark: #c8102e;
    --pink: #f8b6c5;
    --pink-light: #fff0f2;
    --pink-soft: #fde4e9;
    --dark: #302126;
    --text: #49343a;
    --muted: #927d82;
    --white: #ffffff;
    --line: #f3dce1;
    --green: #39835d;
    --red: #c93636;
    --shadow: 0 8px 25px rgba(190, 35, 65, .08);
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--white);
    color: var(--text);
    font-family: 'DM Sans', Arial, sans-serif;
    font-size: 14px;
}

a {
    color: inherit;
    text-decoration: none;
}

/* HEADER */
.topbar {
    min-height: 70px;
    background: var(--primary);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 max(calc((100% - 1160px)/2), 5%);
    box-shadow: 0 3px 12px rgba(180, 20, 45, .12);
}

.brand {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 2px;
    color: var(--white);
}

.brand span:first-child {
    color: #ffd0d9;
}

.brand .brand-caption {
    font-family: 'DM Sans', sans-serif;
    display: block;
    font-size: 9px;
    letter-spacing: 2px;
    color: #ffe2e8;
    font-weight: 600;
    margin-top: 2px;
}

.logout {
    border: 1px solid rgba(255,255,255,.6);
    border-radius: 25px;
    padding: 10px 19px;
    color: white;
    font-size: 12px;
    font-weight: 700;
    transition: .2s;
}

.logout:hover {
    background: white;
    color: var(--primary);
}

/* MAIN CONTAINER */
.container {
    width: min(1160px, 90%);
    margin: 32px auto 60px;
}

/* WELCOME BANNER */
.welcome {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 48px 45px;
    border-radius: 18px;
    background: linear-gradient(115deg, #e51b32, #f47b91);
    color: white;
    box-shadow: var(--shadow);
}

.welcome::before {
    content: "";
    position: absolute;
    width: 240px;
    height: 240px;
    border-radius: 50%;
    background: rgba(255,255,255,.12);
    right: 120px;
    top: -130px;
}

.welcome::after {
    content: "";
    position: absolute;
    width: 170px;
    height: 170px;
    border-radius: 50%;
    background: rgba(255,255,255,.12);
    right: -40px;
    bottom: -100px;
}

.welcome > div {
    position: relative;
    z-index: 1;
}

.welcome-label {
    font-size: 10px;
    letter-spacing: 2.5px;
    font-weight: 700;
    color: #ffe0e6;
}

.welcome h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(27px, 4vw, 39px);
    font-weight: 700;
    margin: 12px 0;
}

.welcome p {
    margin: 0;
    color: #fff0f3;
    line-height: 1.7;
    font-size: 13px;
}

.welcome-art {
    font-size: 85px;
    opacity: .8;
    padding-right: 22px;
}

/* ACTION SECTION */
.action-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin: 35px 0 22px;
}

.section-kicker {
    font-size: 10px;
    letter-spacing: 2px;
    color: var(--primary);
    font-weight: 700;
    text-transform: uppercase;
}

.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
    margin: 6px 0 0;
    color: var(--dark);
}

.order-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    background: var(--primary);
    color: white;
    border-radius: 25px;
    padding: 14px 23px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .4px;
    box-shadow: 0 6px 16px rgba(229, 27, 50, .2);
    transition: .25s;
}

.order-button:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
}

/* STATISTICS */
.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 42px;
}

.stat-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 17px;
    padding: 24px;
    box-shadow: var(--shadow);
    transition: .25s;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(190, 35, 65, .12);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: var(--muted);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .5px;
}

.stat-icon {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    background: var(--pink-light);
    color: var(--primary);
    border-radius: 12px;
    font-size: 18px;
}

.stat-value {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    font-weight: 700;
    color: var(--dark);
    margin: 17px 0 7px;
}

.stat-note {
    font-size: 11px;
    color: var(--muted);
    line-height: 1.6;
}

.points-card {
    background: linear-gradient(135deg, #fff0f3, #ffffff);
    border-color: #f5c4cf;
}

.points-card .stat-value {
    color: var(--primary);
}

/* ORDER TRACKER */
.activity-head {
    margin: 0 0 20px;
}

.activity-head p {
    margin: 7px 0 0;
    color: var(--muted);
    font-size: 12px;
}

.status-section {
    margin: 25px 0 30px;
}

.status-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
}

.status-heading h3 {
    font-size: 14px;
    margin: 0;
    font-weight: 700;
    color: var(--dark);
}

.count {
    min-width: 24px;
    height: 24px;
    display: grid;
    place-items: center;
    padding: 0 7px;
    border-radius: 20px;
    background: var(--pink-soft);
    color: var(--primary);
    font-size: 10px;
    font-weight: 700;
}

.status-line {
    height: 1px;
    background: var(--line);
    flex: 1;
}

/* ORDER CARDS */
.orders {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 15px;
}

.order-card {
    background: white;
    border: 1px solid var(--line);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 5px 18px rgba(190, 35, 65, .05);
    transition: .25s;
}

.order-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow);
}

.order-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
}

.order-id {
    font-size: 12px;
    font-weight: 700;
    color: var(--dark);
}

.order-date {
    font-size: 10px;
    color: var(--muted);
    margin-top: 5px;
}

.status-pill {
    white-space: nowrap;
    border-radius: 20px;
    padding: 7px 11px;
    font-size: 10px;
    font-weight: 700;
    background: var(--pink-light);
    color: var(--primary);
}

.status-menunggu_konfirmasi {
    background: #fff3d9;
    color: #a57922;
}

.status-diproses {
    background: #eaf0ff;
    color: #5874a7;
}

.status-siap_diambil {
    background: #fff0dc;
    color: #b47b27;
}

.status-selesai {
    background: #e8f5ec;
    color: var(--green);
}

.status-dibatalkan {
    background: #ffe9e9;
    color: var(--red);
}

.product-list {
    font-size: 11px;
    color: var(--muted);
    line-height: 1.8;
    margin: 17px 0;
}

.order-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid var(--line);
    padding-top: 14px;
    gap: 10px;
}

.order-type {
    font-size: 10px;
    color: var(--muted);
}

.order-total {
    font-size: 14px;
    font-weight: 700;
    color: var(--primary);
}

/* EMPTY STATE */
.empty {
    padding: 22px;
    border: 1px dashed #efb9c5;
    border-radius: 12px;
    color: var(--muted);
    font-size: 12px;
    background: var(--pink-light);
    text-align: center;
}

/* FOOTER */
.footer-note {
    text-align: center;
    color: #b59da3;
    font-size: 10px;
    margin-top: 50px;
    letter-spacing: 1px;
    padding: 20px;
    border-top: 1px solid var(--line);
}

/* POPUP PESANAN BERHASIL */
.popup-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(48, 33, 38, .55);
}
.popup-card {
    width: min(420px, 100%);
    padding: 32px 28px;
    border: 1px solid var(--line);
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 18px 55px rgba(48, 33, 38, .2);
    text-align: center;
}
.popup-icon {
    display: grid;
    place-items: center;
    width: 64px;
    height: 64px;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: #e8f5ec;
    color: var(--green);
    font-size: 30px;
    font-weight: 700;
}
.popup-card h2 {
    margin: 0 0 10px;
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}
.popup-card p {
    margin: 0 0 12px;
    color: var(--muted);
    line-height: 1.7;
    font-size: 13px;
}
.popup-order-id {
    display: inline-block;
    margin: 4px 0 20px;
    padding: 8px 13px;
    border-radius: 20px;
    background: var(--pink-light);
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
}
.popup-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 45px;
    border-radius: 25px;
    background: var(--primary);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
}
.popup-button:hover {
    background: var(--primary-dark);
}

/* RESPONSIVE */
@media(max-width:760px) {
    .container {
        width: 92%;
        margin-top: 22px;
    }

    .topbar {
        min-height: 65px;
        padding: 0 4%;
    }

    .welcome {
        padding: 30px 25px;
    }

    .welcome-art {
        font-size: 60px;
        padding: 0;
    }

    .stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .stat-card {
        padding: 20px;
    }

    .orders {
        grid-template-columns: 1fr;
    }

    .action-row {
        align-items: flex-start;
        flex-direction: column;
    }

    .order-button {
        width: 100%;
    }
}

@media(max-width:420px) {
    .welcome-art {
        display: none;
    }

    .welcome {
        padding: 27px 21px;
    }

    .welcome h1 {
        font-size: 28px;
    }

    .brand {
        font-size: 22px;
    }

    .order-top {
        flex-direction: column;
    }
}
    </style>
</head>
<body>
<?php if ($popupPesananBerhasil): ?>
    <div class="popup-overlay" role="dialog" aria-modal="true" aria-labelledby="popup-title">
        <div class="popup-card">
            <div class="popup-icon">✓</div>
            <h2 id="popup-title">Pesanan Berhasil!</h2>
            <p><?= e($popupPesananBerhasil['pesan']); ?></p>
            <span class="popup-order-id">
                ID Pesanan: <?= e($popupPesananBerhasil['id_pesanan']); ?>
            </span>
            <a class="popup-button" href="cust_dashboard.php">Oke</a>
        </div>
    </div>
<?php endif; ?>

<header class="topbar">
    <a href="cust_dashboard.php" class="brand">SEMPAT<span>.</span><span class="brand-caption">SEJENAK MELEPAS PENAT.</span></a>
    <a href="../auth/logout.php" class="logout">Logout &nbsp; ↗</a>
</header>

<main class="container">
    <section class="welcome">
        <div>
            <div class="welcome-label">MEMBER AREA · SEMPAT COFFEE</div>
            <h1>Hai, <?= e($namaPelanggan); ?>!</h1>
            <p>Selamat datang kembali. Saatnya menikmati jeda kecil dan minuman favoritmu.</p>
        </div>
        <div class="welcome-art">☕</div>
    </section>

    <section class="action-row">
        <div>
            <div class="section-kicker">YOUR NEXT LITTLE BREAK</div>
            <h2 class="section-title">Mau pesan apa hari ini?</h2>
        </div>
        <a href="buat_pesanan.php" class="order-button">＋ BUAT PESANAN BARU</a>
    </section>

    <section class="stats" aria-label="Ringkasan member">
        <article class="stat-card points-card">
            <div class="stat-top"><span>POIN MEMBER</span><span class="stat-icon">✦</span></div>
            <div class="stat-value"><?= number_format($totalPoin, 0, ',', '.'); ?> <small style="font:600 12px 'DM Sans';">poin</small></div>
            <div class="stat-note">Setiap pembelian Rp10 menghasilkan 1 poin. 1 poin dapat digunakan sebagai potongan Rp1.</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span>TOTAL BELANJA</span><span class="stat-icon">▤</span></div>
            <div class="stat-value"><?= rupiahMember($totalBelanja); ?></div>
            <div class="stat-note">Akumulasi nominal pesanan yang selesai sejak menjadi member.</div>
        </article>
        <article class="stat-card">
            <div class="stat-top"><span>PRODUK DIBELI</span><span class="stat-icon">☕</span></div>
            <div class="stat-value"><?= number_format($totalProduk, 0, ',', '.'); ?> <small style="font:600 12px 'DM Sans';">item</small></div>
            <div class="stat-note">Jumlah seluruh produk dari pesanan yang telah selesai.</div>
        </article>
    </section>

    <section class="activity-head">
        <div class="section-kicker">ORDER TRACKER</div>
        <h2 class="section-title">Aktivitas Pesanan</h2>
        <p>Pantau perkembangan pesananmu berdasarkan status terbaru.</p>
    </section>

    <?php
    $statusInfo = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi Kasir',
        'diproses' => 'Pesanan Diproses',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Pesanan Selesai',
        'dibatalkan' => 'Pesanan Dibatalkan'
    ];
    foreach ($statusInfo as $statusKey => $judulStatus):
    ?>
        <section class="status-section">
            <div class="status-heading">
                <h3><?= e($judulStatus); ?></h3>
                <span class="count"><?= count($aktivitas[$statusKey]); ?></span>
                <span class="status-line"></span>
            </div>
            <?php if (empty($aktivitas[$statusKey])): ?>
                <div class="empty">Belum ada pesanan pada bagian ini.</div>
            <?php else: ?>
                <div class="orders">
                    <?php foreach ($aktivitas[$statusKey] as $pesanan): ?>
                        <article class="order-card">
                            <div class="order-top">
                                <div>
                                    <div class="order-id">#<?= e($pesanan['id_pesanan']); ?></div>
                                    <div class="order-date"><?= e(date('d M Y, H:i', strtotime($pesanan['tgl_pesan']))); ?></div>
                                </div>
                                <span class="status-pill status-<?= e($pesanan['status_pesanan']); ?>"><?= e(labelStatusMember($pesanan['status_pesanan'])); ?></span>
                            </div>
                            <div class="product-list">
                                <?= e($pesanan['daftar_produk'] ?: 'Detail produk belum tersedia'); ?>
                            </div>
                            <div class="order-bottom">
                                <span class="order-type"><?= $pesanan['tipe_pesanan'] === 'dine_in' ? 'Makan di tempat' : 'Ambil pesanan'; ?> · <?= (int) $pesanan['jumlah_produk']; ?> item</span>
                                <span class="order-total"><?= rupiahMember($pesanan['total_harga']); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <div class="footer-note">SEMPAT COFFEE · SEJENAK MELEPAS PENAT.</div>
</main>
</body>
</html>
