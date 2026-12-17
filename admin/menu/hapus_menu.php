
<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

$pesan_error = '';
$nama_menu = '';
$id_menu = '';

// Jika tombol konfirmasi hapus ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil ID menu dari POST
    $id_menu = trim($_POST['id_menu'] ?? '');

    if (
        $id_menu === '' ||
        strlen($id_menu) > 10 ||
        !preg_match('/^[A-Z]{2}-[0-9]+$/', $id_menu)
    ) {
        header("Location: kelola_menu.php");
        exit;
    }

    // Pastikan menu belum pernah digunakan pada detail pesanan.
    // Menu yang memiliki riwayat transaksi tidak diarsipkan dan tidak dihapus,
    // agar data pesanan lama tetap utuh.
    $cekRiwayat = mysqli_prepare(
        $conn,
        "SELECT 1 FROM detail_pesanan WHERE id_menu = ? LIMIT 1"
    );

    if (!$cekRiwayat) {
        $pesan_error = "Gagal memeriksa riwayat pesanan.";
    } else {
        mysqli_stmt_bind_param($cekRiwayat, "s", $id_menu);
        mysqli_stmt_execute($cekRiwayat);
        $riwayat = mysqli_stmt_get_result($cekRiwayat);
        $pernahDipesan = mysqli_num_rows($riwayat) > 0;
        mysqli_stmt_close($cekRiwayat);

        if ($pernahDipesan) {
            $pesan_error = "Menu tidak dapat dihapus karena sudah digunakan dalam riwayat pesanan. Hapus data detail pesanan terkait terlebih dahulu jika memang ingin menghapus riwayat transaksinya.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM menu WHERE id_menu = ?");

            if (!$stmt) {
                $pesan_error = "Gagal menyiapkan query penghapusan.";
            } else {
                mysqli_stmt_bind_param($stmt, "s", $id_menu);

                if (mysqli_stmt_execute($stmt)) {
                    $terhapus = mysqli_stmt_affected_rows($stmt);
                    mysqli_stmt_close($stmt);

                    if ($terhapus > 0) {
                        header("Location: kelola_menu.php");
                        exit;
                    }

                    $pesan_error = "Data menu tidak ditemukan.";
                } else {
                    $errorDb = mysqli_stmt_error($stmt);
                    mysqli_stmt_close($stmt);
                    $pesan_error = "Menu gagal dihapus: " . $errorDb;
                }
            }
        }
    }

} else {

    // Mengambil ID menu dari URL
    $id_menu = trim($_GET['id_menu'] ?? '');

    if (
        $id_menu === '' ||
        strlen($id_menu) > 10 ||
        !preg_match('/^[A-Z]{2}-[0-9]+$/', $id_menu)
    ) {
        header("Location: kelola_menu.php");
        exit;
    }

    // Mengambil nama menu untuk konfirmasi
    $sql = "SELECT nama_menu FROM menu WHERE id_menu = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Gagal menyiapkan query: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $id_menu);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$row) {
        header("Location: kelola_menu.php");
        exit;
    }

    $nama_menu = $row['nama_menu'];
}

// Fungsi mengamankan output
function eHapus($data) {
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Hapus | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    
    <style>
    :root {
        --cherry: #C52E50; --cherry-dark: #A92342; --charcoal: #242124;
        --ivory: #F5F2EF; --white: #FFFCFA; --blush: #F3DDE2;
        --muted: #81777A; --line: #E9E1E2;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        min-height: 100vh; display: flex; align-items: center; justify-content: center;
        padding: 22px; background: var(--ivory); color: var(--charcoal);
        font-family: 'Open Sans', sans-serif;
    }
    .confirmation-box {
        width: 100%; max-width: 490px; padding: clamp(25px, 5vw, 42px);
        background: var(--white); border: 1px solid var(--line); border-radius: 20px;
        text-align: center; box-shadow: 0 12px 35px rgba(36,33,36,.08);
    }
    .icon {
        width: 62px; height: 62px; margin: 0 auto 19px; display: flex;
        align-items: center; justify-content: center; border-radius: 50%;
        background: var(--blush); color: var(--cherry); font-size: 28px; font-weight: 800;
    }
    .eyebrow { margin-bottom: 8px; color: var(--cherry); font-size: 10px; font-weight: 800; letter-spacing: 2px; }
    h1 { margin-bottom: 12px; color: var(--charcoal); font: 42px/1 'Bebas Neue', sans-serif; letter-spacing: .5px; }
    .description { margin-bottom: 20px; color: var(--muted); font-size: 13px; line-height: 1.7; }
    .menu-name { margin-bottom: 17px; padding: 15px; border: 1px solid var(--line); border-radius: 12px; background: #FAF5F6; color: var(--charcoal); font-size: 14px; font-weight: 800; }
    .warning { margin-bottom: 24px; color: var(--cherry-dark); font-size: 11px; line-height: 1.6; }
    .actions { display: flex; gap: 10px; }
    .btn {
        flex: 1; display: inline-flex; justify-content: center; align-items: center;
        padding: 12px 14px; border: 0; border-radius: 11px;
        font: 800 12px 'Open Sans', sans-serif; text-decoration: none; cursor: pointer;
        transition: .2s ease;
    }
    .btn:hover { transform: translateY(-1px); }
    .btn-cancel { border: 1px solid var(--line); background: #fff; color: var(--charcoal); }
    .btn-delete { background: var(--cherry); color: #fff; }
    .btn-delete:hover { background: var(--cherry-dark); }
    .error { margin-bottom: 20px; padding: 13px; border-radius: 11px; background: var(--blush); color: var(--cherry-dark); font-size: 12px; line-height: 1.6; }
    @media (max-width: 420px) { .actions { flex-direction: column; } }
    </style>

</head>

<body>

<div class="confirmation-box">

    <?php if ($pesan_error !== ''): ?>

        <div class="icon">!</div>

        <h1>Gagal Menghapus</h1>

        <div class="error">
            <?= eHapus($pesan_error); ?>
        </div>

        <a href="kelola_menu.php" class="btn btn-cancel">
            ← Kembali ke Kelola Menu
        </a>

    <?php else: ?>

        <div class="icon">!</div>

        <h1>Konfirmasi Hapus</h1>

        <p class="description">
            Apakah kamu yakin ingin menghapus menu berikut?
        </p>

        <div class="menu-name">
            <?= eHapus($nama_menu); ?>
        </div>

        <p class="warning">
            Data menu yang dihapus tidak dapat dikembalikan.
        </p>

        <div class="actions">

            <a href="kelola_menu.php" class="btn btn-cancel">
                ← Kembali
            </a>

            <form action="hapus_menu.php" method="POST" style="flex: 1;">

                <input
                    type="hidden"
                    name="id_menu"
                    value="<?= eHapus($id_menu); ?>"
                >

                <button type="submit" class="btn btn-delete" style="width: 100%;">
                    Ya, Hapus
                </button>

            </form>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
