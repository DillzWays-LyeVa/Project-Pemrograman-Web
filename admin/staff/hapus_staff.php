<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

function eHapusStaff($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$pesan_error = '';
$nama_staff = '';
$id_user = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user = filter_var($_POST['id_user'] ?? null, FILTER_VALIDATE_INT);

    if (!$id_user || $id_user <= 0) {
        header('Location: kelola_staff.php');
        exit;
    }

    $sql = "
        DELETE FROM users
        WHERE id_user = ?
          AND role IN ('admin', 'kasir')
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        $pesan_error = 'Gagal menyiapkan query penghapusan.';
    } else {
        mysqli_stmt_bind_param($stmt, 'i', $id_user);

        if (mysqli_stmt_execute($stmt)) {
            $deleted = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($deleted > 0) {
                header('Location: kelola_staff.php');
                exit;
            }

            $pesan_error = 'Data staff tidak ditemukan.';
        } else {
            mysqli_stmt_close($stmt);
            $pesan_error = 'Staff tidak dapat dihapus. Akun mungkin masih terhubung dengan data transaksi.';
        }
    }
} else {
    $id_user = filter_input(INPUT_GET, 'id_user', FILTER_VALIDATE_INT);

    if (!$id_user || $id_user <= 0) {
        header('Location: kelola_staff.php');
        exit;
    }

    $sql = "
        SELECT nama
        FROM users
        WHERE id_user = ?
          AND role IN ('admin', 'kasir')
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die('Gagal menyiapkan query: ' . eHapusStaff(mysqli_error($conn)));
    }

    mysqli_stmt_bind_param($stmt, 'i', $id_user);
    mysqli_stmt_execute($stmt);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    if (!$row) {
        header('Location: kelola_staff.php');
        exit;
    }

    $nama_staff = $row['nama'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Hapus Staff | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            background: #f8f4ed;
            color: #3e2b20;
            font-family: 'DM Sans', sans-serif;
        }

        .box {
            width: 100%;
            max-width: 450px;
            padding: 40px;
            background: white;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 25px #4c311e14;
        }

        .icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 65px;
            height: 65px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #f8e7e2;
            color: #a33d32;
            font-size: 30px;
        }

        h1 {
            margin: 0 0 12px;
            color: #4a3021;
            font: 700 28px 'Playfair Display', serif;
        }

        .description {
            margin-bottom: 20px;
            color: #927963;
            font-size: 14px;
            line-height: 1.6;
        }

        .name {
            padding: 14px;
            margin-bottom: 18px;
            border-radius: 8px;
            background: #f8f4ed;
            color: #5a3c2b;
            font-weight: 700;
        }

        .warning {
            margin-bottom: 25px;
            color: #a33d32;
            font-size: 12px;
        }

        .actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: 0;
            border-radius: 8px;
            font: 700 13px 'DM Sans', sans-serif;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        .cancel {
            background: #e9dfd3;
            color: #5c4030;
        }

        .delete {
            background: #a33d32;
            color: white;
        }

        .error {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: #f8e7e2;
            color: #a33d32;
            font-size: 13px;
            line-height: 1.5;
        }

        @media (max-width: 450px) {
            .box {
                padding: 28px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="box">
        <?php if ($pesan_error !== ''): ?>
            <div class="icon">!</div>
            <h1>Gagal Menghapus</h1>

            <div class="error">
                <?= eHapusStaff($pesan_error); ?>
            </div>

            <a href="kelola_staff.php" class="btn cancel">
                Kembali ke Kelola Staff
            </a>
        <?php else: ?>
            <div class="icon">!</div>
            <h1>Konfirmasi Hapus</h1>

            <p class="description">
                Apakah kamu yakin ingin menghapus akun staff berikut?
            </p>

            <div class="name">
                <?= eHapusStaff($nama_staff); ?>
            </div>

            <p class="warning">
                Akun staff yang dihapus tidak dapat digunakan untuk login kembali.
            </p>

            <div class="actions">
                <a href="kelola_staff.php" class="btn cancel">Batal</a>

                <form action="hapus_staff.php" method="POST" style="flex: 1;">
                    <input
                        type="hidden"
                        name="id_user"
                        value="<?= (int) $id_user; ?>"
                    >

                    <button
                        type="submit"
                        class="btn delete"
                        style="width: 100%;"
                    >
                        Ya, Hapus
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
