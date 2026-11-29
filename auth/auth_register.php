<?php
require 'config/koneksi.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $no_hp    = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
    $password = $_POST['password'];

    // Cek apakah email sudah terdaftar
    $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE email = '$email'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Email sudah digunakan, silakan gunakan email lain.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "INSERT INTO users (nama, email, no_hp, password, role) 
                  VALUES ('$nama', '$email', '$no_hp', '$hashed_password', 'pelanggan')";

        if (mysqli_query($conn, $query)) {
            header("Location: login.php?pesan=daftar_sukses");
            exit;
        } else {
            $error = "Terjadi kesalahan sistem: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Kopken Coffee</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div style="min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px;">
        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 14px; padding: 32px; width: 100%; max-width: 420px;">
            <div style="text-align: center; margin-bottom: 20px;">
                <a href="index.php" class="logo">☕ KOPKEN</a>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 6px;">Buat akun pelanggan baru</p>
            </div>

            <?php if (!empty($error)): ?>
                <div style="background: #FFEBEE; color: var(--danger); padding: 10px; border-radius: 8px; margin-bottom: 14px; font-size: 0.9rem;">
                    <?= $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Contoh: Budi Santoso" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                </div>

                <div class="form-group">
                    <label>Nomor WhatsApp / HP</label>
                    <input type="text" name="no_hp" class="form-control" placeholder="08123456789" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                    Daftar Sekarang
                </button>
            </form>

            <p style="text-align: center; margin-top: 18px; font-size: 0.9rem; color: var(--text-muted);">
                Sudah punya akun? <a href="login.php" style="color: var(--caramel); font-weight: 600;">Login di sini</a>
            </p>
        </div>
    </div>

</body>
</html>