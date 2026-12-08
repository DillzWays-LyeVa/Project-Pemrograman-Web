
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

    // Query menghapus menu
    $sql = "DELETE FROM menu WHERE id_menu = ?";
    $stmt = mysqli_prepare($conn, $sql);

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
            } else {
                $pesan_error = "Data menu tidak ditemukan.";
            }

        } else {

            mysqli_stmt_close($stmt);

            $pesan_error = "Menu tidak dapat dihapus karena mungkin sudah digunakan dalam transaksi.";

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

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f8f4ed;
            color: #3e2b20;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .confirmation-box {
            width: 100%;
            max-width: 450px;
            background: white;
            padding: 40px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 25px rgba(76, 49, 30, 0.08);
        }

        .icon {
            width: 65px;
            height: 65px;
            background: #f8e7e2;
            color: #a33d32;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin: 0 auto 20px;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #4a3021;
            margin-bottom: 12px;
        }

        .description {
            color: #927963;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .menu-name {
            background: #f8f4ed;
            padding: 14px;
            border-radius: 8px;
            color: #5a3c2b;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .warning {
            font-size: 12px;
            color: #a33d32;
            margin-bottom: 25px;
        }

        .actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            text-align: center;
        }

        .btn-cancel {
            background: #e9dfd3;
            color: #5c4030;
        }

        .btn-delete {
            background: #a33d32;
            color: white;
        }

        .btn:hover {
            opacity: 0.85;
        }

        .error {
            background: #f8e7e2;
            color: #a33d32;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        @media (max-width: 450px) {
            .confirmation-box {
                padding: 28px 20px;
            }
        }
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
            Kembali ke Kelola Menu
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
                Batal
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
