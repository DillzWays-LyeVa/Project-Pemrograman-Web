<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Kopken Coffee</title>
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
                <a href="index.php" class="logo">☕ KOPKEN</a>
                <p>Buat akun pelanggan baru</p>
            </div>

            <form action="proses_register.php" method="POST">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control" placeholder="Contoh: Budi Santoso" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="nama@email.com" required>
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor WhatsApp / HP</label>
                    <input type="tel" id="no_hp" name="no_hp" class="form-control" placeholder="08123456789" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 12px;">
                    Daftar Sekarang
                </button>
            </form>

            <div class="auth-footer">
                <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
                <p style="margin-top: 10px; font-size: 0.85rem;">
                    <a href="index.php" style="color: var(--espresso);">&larr; Kembali ke Beranda</a>
                </p>
            </div>
        </div>
    </div>

</body>
</html>