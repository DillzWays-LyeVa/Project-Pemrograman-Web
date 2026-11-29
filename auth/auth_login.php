<?php
require '../config/koneksi.php';

// Jika sudah login, langsung arahkan sesuai role
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'kasir') {
        header("Location: ../admin/admin_dashboard.php");
    } else {
        header("Location: ../view/index.php");
    }
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];

    $query  = "SELECT * FROM users WHERE email = '$email' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);

        // Cek password (mendukung format password_hash maupun teks biasa)
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];

            // Pengalihan otomatis sesuai role
            if ($user['role'] === 'admin' || $user['role'] === 'kasir') {
                header("Location: ../admin/admin_dashboard.php");
            } else {
                header("Location: ../view/index.php");
            }
            exit;
        } else {
            $error = "Password yang Anda masukkan salah!";
        }
    } else {
        $error = "Email tidak terdaftar!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sempat Coffee</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .auth-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 32px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 8px 24px rgba(62, 39, 35, 0.08);
        }
        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .auth-header p {
            color: var(--text-muted);
            font-size: 0.92rem;
            margin-top: 6px;
        }
        .alert-error {
            background: #FFEBEE;
            color: var(--danger);
            border: 1px solid #EF9A9A;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }
        .alert-success {
            background: #E8F5E9;
            color: var(--success);
            border: 1px solid #A5D6A7;
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }
        .auth-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        .auth-footer a {
            color: var(--caramel);
            font-weight: 600;
        }
    </style>
</head>
<body>

    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <a href="../view/index.php" class="logo">☕ SEMPAT COFFEE</a>
                <p>Masuk untuk mulai memesan atau mengelola gerai</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['pesan']) && $_GET['pesan'] === 'daftar_sukses'): ?>
                <div class="alert-success">Registrasi berhasil! Silakan login dengan akun Anda.</div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 12px;">
                    Masuk Sekarang
                </button>
            </form>

            <div class="auth-footer">
                <p>Belum punya akun? <a href="auth_register.php">Daftar Pelanggan</a></p>
                <p style="margin-top: 10px; font-size: 0.85rem;">
                    <a href="../view/index.php" style="color: var(--espresso);">&larr; Kembali ke Beranda</a>
                </p>
            </div>
        </div>
    </div>

</body>
</html>