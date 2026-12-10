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
      AND p.status_pesanan IN ('menunggu_pembayaran', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan')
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
    'menunggu_pembayaran' => [],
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
        'menunggu_pembayaran' => 'Menunggu Konfirmasi',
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
        :root{--coffee:#493329;--dark:#30211c;--caramel:#b97852;--cream:#f5eee6;--paper:#fffdf9;--line:#eadfd3;--muted:#8c7b70;--green:#39765a;--red:#a94e43;--shadow:0 12px 32px rgba(69,45,31,.07)}
        *{box-sizing:border-box} body{margin:0;background:var(--cream);color:var(--coffee);font-family:'DM Sans',Arial,sans-serif;font-size:14px}
        a{color:inherit;text-decoration:none}.topbar{height:76px;background:var(--paper);border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 max(calc((100% - 1160px)/2),5%)}
        .brand{font-family:'Playfair Display',serif;font-size:25px;font-weight:700;letter-spacing:2px;color:var(--dark)}.brand span{color:var(--caramel)}.brand-caption{font-family:'DM Sans',sans-serif;display:block;font-size:9px;letter-spacing:2px;color:var(--muted);font-weight:600;margin-top:2px}
        .logout{border:1px solid #d9c6b6;border-radius:7px;padding:10px 17px;color:var(--coffee);font-size:12px;font-weight:700;transition:.2s}.logout:hover{background:var(--coffee);color:white;border-color:var(--coffee)}
        .container{width:min(1160px,90%);margin:34px auto 60px}.welcome{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:20px;padding:34px 38px;border-radius:13px;background:linear-gradient(115deg,#493329,#76513d);color:#fffaf5;box-shadow:var(--shadow)}
        .welcome-label{font-size:10px;letter-spacing:2.5px;font-weight:700;color:#e8c4a6}.welcome h1{font-family:'Playfair Display',serif;font-size:clamp(27px,4vw,39px);font-weight:600;margin:10px 0}.welcome p{margin:0;color:#eadbd0;line-height:1.7;font-size:13px}.welcome-art{font-size:76px;opacity:.23;padding-right:22px}
        .action-row{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:22px 0 18px}.section-kicker{font-size:10px;letter-spacing:2px;color:var(--caramel);font-weight:700;text-transform:uppercase}.section-title{font-family:'Playfair Display',serif;font-size:24px;margin:6px 0 0;color:var(--dark)}.order-button{display:inline-flex;align-items:center;justify-content:center;gap:9px;background:var(--caramel);color:white;border-radius:7px;padding:14px 21px;font-size:12px;font-weight:700;letter-spacing:.4px;box-shadow:0 6px 16px rgba(185,120,82,.2);transition:.2s}.order-button:hover{background:var(--coffee)}
        .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:38px}.stat-card{background:var(--paper);border:1px solid var(--line);border-radius:11px;padding:22px 23px;box-shadow:var(--shadow)}.stat-top{display:flex;align-items:center;justify-content:space-between;color:var(--muted);font-size:11px;font-weight:600}.stat-icon{width:35px;height:35px;display:grid;place-items:center;background:#f4e8dc;border-radius:9px;font-size:17px}.stat-value{font-family:'Playfair Display',serif;font-size:29px;font-weight:700;color:var(--dark);margin:15px 0 5px}.stat-note{font-size:11px;color:var(--muted);line-height:1.5}.points-card{background:#fff8ee;border-color:#ead2b9}.points-card .stat-value{color:#9b633f}
        .activity-head{margin:0 0 18px}.activity-head p{margin:7px 0 0;color:var(--muted);font-size:12px}.status-section{margin:22px 0 28px}.status-heading{display:flex;align-items:center;gap:10px;margin-bottom:12px}.status-heading h3{font-size:13px;margin:0;font-weight:700}.count{min-width:23px;height:23px;display:grid;place-items:center;padding:0 7px;border-radius:20px;background:#eee4da;color:var(--coffee);font-size:10px;font-weight:700}.status-line{height:1px;background:var(--line);flex:1}
        .orders{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:13px}.order-card{background:var(--paper);border:1px solid var(--line);border-radius:10px;padding:18px 19px;box-shadow:0 5px 18px rgba(69,45,31,.04)}.order-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.order-id{font-size:12px;font-weight:700;color:var(--dark)}.order-date{font-size:10px;color:var(--muted);margin-top:5px}.status-pill{white-space:nowrap;border-radius:20px;padding:6px 10px;font-size:10px;font-weight:700;background:#f3eadf;color:#80583d}.status-menunggu_pembayaran{background:#fff2d9;color:#93651f}.status-diproses{background:#eaf0f6;color:#587894}.status-siap_diambil{background:#fff2d9;color:#93651f}.status-selesai{background:#e8f2eb;color:var(--green)}.status-dibatalkan{background:#faeae7;color:var(--red)}.product-list{font-size:11px;color:var(--muted);line-height:1.7;margin:14px 0}.order-bottom{display:flex;justify-content:space-between;align-items:center;border-top:1px solid #f0e8e0;padding-top:12px}.order-type{font-size:10px;color:var(--muted)}.order-total{font-size:13px;font-weight:700;color:var(--dark)}.empty{padding:19px;border:1px dashed #ddcdbf;border-radius:8px;color:var(--muted);font-size:12px;background:rgba(255,253,249,.6)}
        .footer-note{text-align:center;color:#a29184;font-size:10px;margin-top:44px;letter-spacing:.4px}
        @media(max-width:760px){.container{width:92%;margin-top:22px}.topbar{height:68px;padding:0 4%}.welcome{padding:27px 24px}.welcome-art{font-size:55px;padding:0}.stats{grid-template-columns:1fr;gap:11px}.stat-card{padding:18px 20px}.stat-value{font-size:25px}.orders{grid-template-columns:1fr}.action-row{align-items:flex-start;flex-direction:column}.order-button{width:100%}}
        @media(max-width:420px){.welcome-art{display:none}.welcome{padding:25px 21px}.welcome h1{font-size:28px}.brand{font-size:22px}.order-top{flex-direction:column}}
    </style>
</head>
<body>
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
        'menunggu_pembayaran' => 'Menunggu Konfirmasi Kasir',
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
