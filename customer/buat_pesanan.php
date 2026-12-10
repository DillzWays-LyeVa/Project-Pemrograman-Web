<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';
require '../config/functions.php';

wajibLogin(['pelanggan']);

$cartKey = 'cart_customer';
if (!isset($_SESSION[$cartKey])) {
    $_SESSION[$cartKey] = [];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $idMenu = trim($_POST['id_menu'] ?? '');
        $jumlah = (int) ($_POST['jumlah'] ?? 0);
        $ukuran = $_POST['ukuran'] ?? '';
        $gula = $_POST['level_gula'] ?? '';
        $es = $_POST['level_es'] ?? '';
        $catatan = trim($_POST['catatan'] ?? '');

        if (
            $idMenu === '' || $jumlah < 1 ||
            !in_array($ukuran, ['regular', 'large'], true) ||
            !in_array($gula, ['normal', 'less_sugar', 'no_sugar'], true) ||
            !in_array($es, ['normal', 'less_ice', 'no_ice', 'hot'], true) ||
            strlen($catatan) > 255
        ) {
            $error = 'Data menu atau pilihan varian tidak valid.';
        } else {
            $stmt = mysqli_prepare($conn,
                "SELECT stok, status FROM menu WHERE id_menu = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $idMenu);
            mysqli_stmt_execute($stmt);
            $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            $qtyInCart = 0;
            foreach ($_SESSION[$cartKey] as $cartItem) {
                if ((string)$cartItem['id_menu'] === $idMenu) {
                    $qtyInCart += (int)$cartItem['jumlah'];
                }
            }

            if (!$menu || $menu['status'] !== 'tersedia' ||
                $qtyInCart + $jumlah > (int)$menu['stok']) {
                $error = 'Stok menu tidak mencukupi.';
            } else {
                $_SESSION[$cartKey][] = [
                    'id_menu' => $idMenu,
                    'jumlah' => $jumlah,
                    'ukuran' => $ukuran,
                    'level_gula' => $gula,
                    'level_es' => $es,
                    'catatan' => $catatan
                ];
                header('Location: buat_pesanan.php');
                exit;
            }
        }
    } elseif ($action === 'remove') {
        $index = (int)($_POST['index'] ?? -1);
        if (isset($_SESSION[$cartKey][$index])) {
            unset($_SESSION[$cartKey][$index]);
            $_SESSION[$cartKey] = array_values($_SESSION[$cartKey]);
        }
        header('Location: buat_pesanan.php');
        exit;
    } elseif ($action === 'checkout') {
        $idUser = (string)($_SESSION['id_user'] ?? '');
        $namaPemesan = trim($_SESSION['nama'] ?? '');
        $tipePesanan = $_POST['tipe_pesanan'] ?? '';
        $metodePilihan = $_POST['metode'] ?? '';
        $jenisTransfer = $_POST['jenis_transfer'] ?? '';
        $proofPath = null;
        $uploadedAbsolutePath = null;

        if ($idUser === '' || $namaPemesan === '') {
            $error = 'Sesi akun tidak lengkap. Silakan login kembali.';
        } elseif (empty($_SESSION[$cartKey])) {
            $error = 'Keranjang masih kosong.';
        } elseif (!in_array($tipePesanan, ['pickup', 'dine_in'], true)) {
            $error = 'Tipe pesanan tidak valid.';
        } elseif (!in_array($metodePilihan, ['tunai', 'non_tunai'], true)) {
            $error = 'Metode pembayaran tidak valid.';
        } elseif ($metodePilihan === 'non_tunai' &&
            !in_array($jenisTransfer, ['qris', 'bank', 'e_wallet'], true)) {
            $error = 'Pilih jenis pembayaran non-tunai.';
        }

        // Bukti pembayaran wajib untuk semua pembayaran non-tunai.
        if ($error === '' && $metodePilihan === 'non_tunai') {
            if (!isset($_FILES['bukti_pembayaran']) ||
                $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Wajib unggah bukti pembayaran.';
            } elseif ($_FILES['bukti_pembayaran']['size'] > 3 * 1024 * 1024) {
                $error = 'Ukuran bukti pembayaran maksimal 3 MB.';
            } else {
                $tmp = $_FILES['bukti_pembayaran']['tmp_name'];
                $mime = mime_content_type($tmp);
                $allowedMime = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedMime[$mime])) {
                    $error = 'Bukti harus berupa gambar JPG, PNG, atau WEBP.';
                } else {
                    $uploadDir = '../assets/bukti_pembayaran/';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                        $error = 'Folder penyimpanan bukti pembayaran gagal dibuat.';
                    } else {
                        $fileName = 'BUKTI-' . date('YmdHis') . '-' .
                            bin2hex(random_bytes(5)) . '.' . $allowedMime[$mime];
                        $uploadedAbsolutePath = $uploadDir . $fileName;
                        $proofPath = 'assets/bukti_pembayaran/' . $fileName;

                        if (!move_uploaded_file($tmp, $uploadedAbsolutePath)) {
                            $error = 'Bukti pembayaran gagal diunggah.';
                            $uploadedAbsolutePath = null;
                        }
                    }
                }
            }
        }

        if ($error === '') {
            mysqli_begin_transaction($conn);
            $namaKunciPembayaran = null;

            try {
                $quantities = [];
                foreach ($_SESSION[$cartKey] as $item) {
                    $id = (string)$item['id_menu'];
                    $quantities[$id] = ($quantities[$id] ?? 0) + (int)$item['jumlah'];
                }
                ksort($quantities);

                $menuData = [];
                foreach ($quantities as $id => $qty) {
                    $stmt = mysqli_prepare($conn,
                        "SELECT nama_menu, harga, stok, status
                         FROM menu WHERE id_menu = ? FOR UPDATE");
                    mysqli_stmt_bind_param($stmt, 's', $id);
                    mysqli_stmt_execute($stmt);
                    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    mysqli_stmt_close($stmt);

                    if (!$menu || $menu['status'] !== 'tersedia' ||
                        (int)$menu['stok'] < $qty) {
                        throw new Exception('Stok menu ' .
                            ($menu['nama_menu'] ?? $id) . ' tidak mencukupi.');
                    }
                    $menuData[$id] = $menu;
                }

                $details = [];
                $total = 0;
                foreach ($_SESSION[$cartKey] as $item) {
                    $id = (string)$item['id_menu'];
                    $qty = (int)$item['jumlah'];
                    $subtotal = (int)$menuData[$id]['harga'] * $qty;
                    $total += $subtotal;
                    $details[] = [
                        $id, $item['ukuran'], $item['level_gula'],
                        $item['level_es'], $item['catatan'], $qty, $subtotal
                    ];
                }

                // id_pesanan adalah VARCHAR, sehingga kode dibuat langsung di PHP.
                $idPesanan = 'SP-' . date('ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));
                $metodeDb = $metodePilihan === 'tunai' ? 'tunai' : 'transfer';
                $jenisDb = $metodePilihan === 'tunai' ? null : $jenisTransfer;
                $statusPesanan = 'menunggu_pembayaran';
                $statusBayar = 'menunggu';

                $stmt = mysqli_prepare($conn,
                    "INSERT INTO pesanan
                     (id_pesanan, id_user, nama_pemesan, tipe_pesanan,
                      total_harga, status_pesanan)
                     VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, 'ssssiss',
                    $idPesanan, $idUser, $namaPemesan, $tipePesanan,
                    $total, $statusPesanan);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                foreach ($details as $d) {
                    [$id, $size, $sugar, $ice, $note, $qty, $subtotal] = $d;
                    $stmt = mysqli_prepare($conn,
                        "INSERT INTO detail_pesanan
                         (id_pesanan, id_menu, ukuran, level_gula, level_es,
                          catatan, jumlah, subtotal)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, 'ssssssii',
                        $idPesanan, $id, $size, $sugar, $ice, $note, $qty, $subtotal);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                // Stok ditahan sejak pesanan dikirim agar tidak dipesan berlebihan.
                foreach ($quantities as $id => $qty) {
                    $stmt = mysqli_prepare($conn,
                        "UPDATE menu SET stok = stok - ? WHERE id_menu = ? AND stok >= ?");
                    mysqli_stmt_bind_param($stmt, 'isi', $qty, $id, $qty);
                    mysqli_stmt_execute($stmt);
                    if (mysqli_stmt_affected_rows($stmt) !== 1) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Stok berubah. Silakan ulangi pesanan.');
                    }
                    mysqli_stmt_close($stmt);

                    $stmt = mysqli_prepare($conn,
                        "UPDATE menu SET status = IF(stok = 0, 'habis', 'tersedia')
                         WHERE id_menu = ?");
                    mysqli_stmt_bind_param($stmt, 's', $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                // Buat ID pembayaran berformat T/N + tanggal + nomor urut harian.
                $hasilIDPembayaran = buatIdPembayaran($conn, $metodeDb);
                $idPembayaran = $hasilIDPembayaran['id'];
                $namaKunciPembayaran = $hasilIDPembayaran['lock'];

                $nullInt = null;
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO pembayaran
                     (id_pembayaran, id_pesanan, metode, jenis, jumlah_bayar,
                      uang_diterima, kembalian, status_bayar, bukti_pembayaran)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, 'ssssiiiss',
                    $idPembayaran, $idPesanan, $metodeDb, $jenisDb, $total,
                    $nullInt, $nullInt, $statusBayar, $proofPath);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_commit($conn);

                if ($namaKunciPembayaran !== null) {
                    lepasKunciPembayaran($conn, $namaKunciPembayaran);
                    $namaKunciPembayaran = null;
                }

                $_SESSION[$cartKey] = [];
                redirectWithMessage('cust_dashboard.php', 'success',
                    'Pesanan ' . $idPesanan . ' berhasil dikirim dan menunggu konfirmasi kasir.');
            } catch (Throwable $e) {
                mysqli_rollback($conn);

                if ($namaKunciPembayaran !== null) {
                    lepasKunciPembayaran($conn, $namaKunciPembayaran);
                    $namaKunciPembayaran = null;
                }

                if ($uploadedAbsolutePath && file_exists($uploadedAbsolutePath)) {
                    unlink($uploadedAbsolutePath);
                }
                $error = $e->getMessage();
            }
        }
    }
}

// Menu tersedia untuk dipilih.
$menuResult = mysqli_query($conn,
    "SELECT id_menu, nama_menu, kategori, deskripsi, harga, stok, foto
     FROM menu WHERE status = 'tersedia' AND stok > 0
     ORDER BY kategori, nama_menu");

$cartRows = [];
$total = 0;
foreach ($_SESSION[$cartKey] as $index => $item) {
    $id = (string)$item['id_menu'];
    $stmt = mysqli_prepare($conn,
        "SELECT nama_menu, harga, foto FROM menu WHERE id_menu = ?");
    mysqli_stmt_bind_param($stmt, 's', $id);
    mysqli_stmt_execute($stmt);
    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($menu) {
        $subtotal = (int)$menu['harga'] * (int)$item['jumlah'];
        $total += $subtotal;
        $cartRows[] = ['index' => $index, 'menu' => $menu,
            'item' => $item, 'subtotal' => $subtotal];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Buat Pesanan | SEMPAT Coffee</title>
<link rel="stylesheet" href="../css/style.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<style>
body{background:#f8f4ed;color:#3e2b20;font-family:'DM Sans',sans-serif}
.customer-main{max-width:1450px;margin:auto;padding:32px}\n.customer-nav{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;padding:12px 15px;background:#3e2b20;border-radius:12px}\n.customer-nav a{color:#f8eee5;text-decoration:none;padding:8px 11px;border-radius:7px;font-size:12px}\n.customer-nav a.active,.customer-nav a:hover{background:#684638}
.heading{margin-bottom:24px}.heading h1{font:700 32px 'Playfair Display',serif;margin:5px 0;color:#3e2b20}
.heading p,.muted{color:#927963;font-size:13px}
.eyebrow{color:#a87950;font-size:11px;font-weight:700;letter-spacing:1.7px}
.layout{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(330px,.8fr);gap:22px;align-items:start}
.panel{background:#fffdf9;border:1px solid #eee3d6;border-radius:15px;padding:22px;margin-bottom:20px}
.panel h2{font:600 21px 'Playfair Display',serif;margin:0 0 18px}
.menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:14px}
.menu-card{border:1px solid #eee3d6;border-radius:12px;overflow:hidden;background:#fff}
.menu-card img,.no-image{width:100%;height:135px;object-fit:cover;background:#f1e8dc}
.no-image{display:grid;place-items:center;color:#8b6549;font:20px 'Playfair Display',serif}
.menu-info{padding:13px}.menu-info h3{font-size:14px;margin:0 0 5px}
.menu-info p{font-size:11px;color:#927963;margin:0 0 8px}
.price{font-weight:700;color:#9a6945}
.form-control{width:100%;padding:11px 12px;border:1px solid #e5d8c9;border-radius:8px;background:#fff;font:13px 'DM Sans',sans-serif}
.form-group{margin:12px 0}.form-group label{display:block;font-size:12px;font-weight:700;margin-bottom:7px}
.btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border:0;border-radius:8px;background:#65452f;color:#fff;text-decoration:none;font:600 12px 'DM Sans',sans-serif;cursor:pointer}
.btn-light{background:#f1e8dc;color:#65452f}.btn-block{width:100%}
.cart-item{padding:13px 0;border-bottom:1px solid #eee3d6}
.cart-top,.cart-bottom,.total-row{display:flex;justify-content:space-between;gap:10px;align-items:center}
.cart-item small{display:block;color:#927963;margin-top:4px;font-size:11px}
.total-row{font-size:18px;font-weight:700;padding:17px 0;color:#4b3026}
.alert{padding:12px 14px;border-radius:9px;margin-bottom:15px;background:#f8e9e5;color:#934b3d;font-size:13px}
.notice{padding:12px;border-radius:9px;background:#f5eee4;color:#76583f;font-size:12px;line-height:1.6;margin:12px 0}
.payment-choice{display:flex;gap:15px;flex-wrap:wrap}
.payment-choice label{font-size:13px}
@media(max-width:850px){.layout{grid-template-columns:1fr}.customer-main{padding:20px 14px}}
</style>
</head>
<body>
<main class="customer-main">
    <nav class="customer-nav">
        <a href="cust_dashboard.php">Dashboard</a>
        <a href="menu.php">Menu</a>
        <a href="buat_pesanan.php" class="active">Buat Pesanan</a>
        <a href="riwayat_transaksi.php">Riwayat Pesanan</a>
        <a href="../auth/logout.php">Logout</a>
    </nav>
    <div class="heading">
        <span class="eyebrow">SEMPAT COFFEE · CUSTOMER</span>
        <h1>Buat Pesanan Baru</h1>
        <p>Pilih menu favoritmu, atur pesanan, lalu kirim untuk dikonfirmasi kasir.</p>
    </div>

    <?php if ($error !== ''): ?><div class="alert"><?= e($error); ?></div><?php endif; ?>
    <?php showFlash(); ?>

    <div class="layout">
        <section class="panel">
            <h2>Pilih Menu</h2>
            <?php if (mysqli_num_rows($menuResult) === 0): ?>
                <p class="muted">Belum ada menu yang tersedia.</p>
            <?php else: ?>
                <div class="menu-grid">
                <?php while ($menu = mysqli_fetch_assoc($menuResult)): ?>
                    <article class="menu-card">
                        <?php if (!empty($menu['foto'])): ?>
                            <img src="../<?= e($menu['foto']); ?>" alt="<?= e($menu['nama_menu']); ?>">
                        <?php else: ?>
                            <div class="no-image">SEMPAT</div>
                        <?php endif; ?>
                        <div class="menu-info">
                            <h3><?= e($menu['nama_menu']); ?></h3>
                            <p><?= e($menu['kategori']); ?> · Stok <?= (int)$menu['stok']; ?></p>
                            <div class="price"><?= rupiah($menu['harga']); ?></div>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()); ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="id_menu" value="<?= e($menu['id_menu']); ?>">
                                <div class="form-group">
                                    <label>Jumlah</label>
                                    <input class="form-control" type="number" name="jumlah" min="1" max="<?= (int)$menu['stok']; ?>" value="1" required>
                                </div>
                                <div class="form-group">
                                    <label>Ukuran</label>
                                    <select class="form-control" name="ukuran">
                                        <option value="regular">Regular</option><option value="large">Large</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Gula</label>
                                    <select class="form-control" name="level_gula">
                                        <option value="normal">Normal</option><option value="less_sugar">Less Sugar</option><option value="no_sugar">No Sugar</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Es</label>
                                    <select class="form-control" name="level_es">
                                        <option value="normal">Normal</option><option value="less_ice">Less Ice</option><option value="no_ice">No Ice</option><option value="hot">Hot</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Catatan</label>
                                    <input class="form-control" name="catatan" maxlength="255" placeholder="Opsional">
                                </div>
                                <button class="btn btn-block" type="submit">Tambah ke Keranjang</button>
                            </form>
                        </div>
                    </article>
                <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </section>

        <div>
            <section class="panel">
                <h2>Keranjang Pesanan</h2>
                <?php if (!$cartRows): ?>
                    <p class="muted">Keranjang masih kosong. Pilih menu terlebih dahulu.</p>
                <?php else: ?>
                    <?php foreach ($cartRows as $row): ?>
                        <div class="cart-item">
                            <div class="cart-top">
                                <strong><?= e($row['menu']['nama_menu']); ?></strong>
                                <strong><?= rupiah($row['subtotal']); ?></strong>
                            </div>
                            <small><?= (int)$row['item']['jumlah']; ?> × <?= rupiah($row['menu']['harga']); ?> · <?= e($row['item']['ukuran']); ?></small>
                            <small><?= e($row['item']['level_gula']); ?> · <?= e($row['item']['level_es']); ?></small>
                            <?php if ($row['item']['catatan'] !== ''): ?><small>Catatan: <?= e($row['item']['catatan']); ?></small><?php endif; ?>
                            <form method="POST" style="margin-top:8px">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()); ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="index" value="<?= (int)$row['index']; ?>">
                                <button class="btn btn-light" type="submit">Hapus</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    <div class="total-row"><span>Total</span><span><?= rupiah($total); ?></span></div>
                <?php endif; ?>
            </section>

            <section class="panel">
                <h2>Checkout</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()); ?>">
                    <input type="hidden" name="action" value="checkout">
                    <div class="form-group">
                        <label>Tipe Pesanan</label>
                        <select class="form-control" name="tipe_pesanan" required>
                            <option value="pickup">Pickup</option><option value="dine_in">Dine-in</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <div class="payment-choice">
                            <label><input type="radio" name="metode" value="tunai" required checked> Tunai di Kasir</label>
                            <label><input type="radio" name="metode" value="non_tunai" required> Non-tunai</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jenis Non-tunai (jika dipilih)</label>
                        <select class="form-control" name="jenis_transfer">
                            <option value="">Pilih kanal pembayaran</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Upload Bukti Pembayaran</label>
                        <input class="form-control" type="file" name="bukti_pembayaran" accept="image/jpeg,image/png,image/webp">
                        <small class="muted">Wajib untuk pembayaran non-tunai. Format JPG, PNG, WEBP, maksimal 3 MB.</small>
                    </div>
                    <div class="notice">
                        Pesanan tunai maupun non-tunai akan menunggu ACC kasir. Untuk non-tunai, kasir akan memeriksa bukti pembayaran sebelum pesanan diproses.
                    </div>
                    <div class="total-row"><span>Total tagihan</span><span><?= rupiah($total); ?></span></div>
                    <button class="btn btn-block" type="submit" <?= !$cartRows ? 'disabled' : ''; ?>>Kirim Pesanan</button>
                </form>
            </section>
        </div>
    </div>
</main>
</body>
</html>
