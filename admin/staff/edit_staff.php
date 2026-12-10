<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

function eEditStaff($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$id_user = filter_input(INPUT_GET, 'id_user', FILTER_VALIDATE_INT);

if (!$id_user || $id_user <= 0) {
    header('Location: kelola_staff.php');
    exit;
}

$sql = "
    SELECT id_user, nama, email, no_hp, role
    FROM users
    WHERE id_user = ?
      AND role IN ('admin', 'kasir')
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Gagal menyiapkan query: ' . eEditStaff(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$row) {
    die('Data staff tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Staff | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px 15px;
            background: #f5eee3;
            color: #38251c;
            font-family: 'DM Sans', sans-serif;
        }

        .container {
            max-width: 700px;
            margin: auto;
        }

        .card {
            padding: 35px;
            background: #fffdf9;
            border: 1px solid #e8dbcb;
            border-radius: 15px;
            box-shadow: 0 5px 20px #38251c0d;
        }

        h1 {
            margin: 0 0 8px;
            font: 700 28px 'Playfair Display', serif;
        }

        .subtitle {
            margin: 0 0 28px;
            color: #89796d;
        }

        .group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .control {
            display: block;
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #e8dbcb;
            border-radius: 8px;
            background: white;
            color: #38251c;
            font: 14px 'DM Sans', sans-serif;
            outline: none;
        }

        .control:focus {
            border-color: #b98555;
        }

        .help {
            display: block;
            margin-top: 7px;
            color: #927963;
        }

        .footer {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-top: 25px;
        }

        .submit {
            padding: 13px 22px;
            border: 0;
            border-radius: 8px;
            background: #38251c;
            color: white;
            font: 600 14px 'DM Sans', sans-serif;
            cursor: pointer;
        }

        .back {
            color: #654735;
            font-weight: 600;
            text-decoration: none;
        }

        @media (max-width: 600px) {
            .card {
                padding: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Edit Staff</h1>
            <p class="subtitle">Perbarui informasi akun staff SEMPAT Coffee.</p>

            <form action="update_staff.php" method="POST">
                <input
                    type="hidden"
                    name="id_user"
                    value="<?= (int) $row['id_user']; ?>"
                >

                <div class="group">
                    <label for="id_user_display">ID User</label>
                    <input
                        class="control"
                        type="text"
                        id="id_user_display"
                        value="<?= (int) $row['id_user']; ?>"
                        readonly
                    >
                </div>

                <div class="group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        class="control"
                        type="text"
                        id="nama"
                        name="nama"
                        maxlength="100"
                        value="<?= eEditStaff($row['nama']); ?>"
                        required
                    >
                </div>

                <div class="group">
                    <label for="email">Email</label>
                    <input
                        class="control"
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        value="<?= eEditStaff($row['email']); ?>"
                        required
                    >
                </div>

                <div class="group">
                    <label for="no_hp">Nomor HP</label>
                    <input
                        class="control"
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        maxlength="20"
                        value="<?= eEditStaff($row['no_hp']); ?>"
                    >
                </div>

                <div class="group">
                    <label for="password">Password Baru</label>
                    <input
                        class="control"
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                    >
                    <small class="help">Kosongkan jika tidak ingin mengubah password.</small>
                </div>

                <div class="group">
                    <label for="role">Role Staff</label>
                    <select class="control" id="role" name="role" required>
                        <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : ''; ?>>
                            Admin
                        </option>
                        <option value="kasir" <?= $row['role'] === 'kasir' ? 'selected' : ''; ?>>
                            Kasir
                        </option>
                    </select>
                </div>

                <div class="footer">
                    <button class="submit" type="submit">Update Staff</button>
                    <a class="back" href="kelola_staff.php">Batal</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
