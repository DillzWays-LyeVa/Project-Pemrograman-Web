
<?php
require '../config/koneksi.php';

// Pengalihan berdasarkan role
function redirectRole($role)
{
    if ($role === 'admin') {
        header("Location: ../admin/admin_dashboard.php");
    } elseif ($role === 'kasir') {
        header("Location: ../kasir/kasir_dashboard.php");
    } elseif ($role === 'pelanggan') {
        header("Location: ../customer/cust_dashboard.php");
    } else {
        header("Location: auth_login.php?error=role");
    }

    exit;
}

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['role'])) {
    redirectRole($_SESSION['role']);
}

$error = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $query = mysqli_prepare(
        $conn,
        "SELECT * FROM users WHERE email = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($query, "s", $email);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);

    if ($result && mysqli_num_rows($result) === 1) {

        $user = mysqli_fetch_assoc($result);

        // Verifikasi password
        if (
            password_verify($password, $user['password']) ||
            $password === $user['password']
        ) {

            session_regenerate_id(true);

            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            redirectRole($user['role']);

        } else {
            $error = 'Password yang Anda masukkan salah!';
        }

    } else {
        $error = 'Email tidak terdaftar!';
    }

    mysqli_stmt_close($query);

    header("Location: auth_login.php?error=" . urlencode($error));
    exit;
}

// Pesan dari URL
$errorMessage = '';

if (isset($_GET['error'])) {

    if ($_GET['error'] === 'akses') {
        $errorMessage = 'Anda tidak memiliki akses ke halaman tersebut.';
    } elseif ($_GET['error'] === 'role') {
        $errorMessage = 'Role akun tidak dikenali.';
    } else {
        $errorMessage = $_GET['error'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SEMPAT Coffee</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>

        :root {
            --cream: #f3e9dc;
            --paper: #fcf8f2;
            --brown: #493329;
            --dark: #30211c;
            --caramel: #b97852;
            --muted: #88766a;
            --border: #e7d9cb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--cream);
            font-family: 'DM Sans', sans-serif;
            color: var(--brown);
        }

        a {
            text-decoration: none;
        }

        /* MAIN LAYOUT */

        .login-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            padding: 25px;
            gap: 25px;
        }

        /* LEFT SIDE */

        .login-visual {
            min-height: calc(100vh - 50px);
            position: relative;
            overflow: hidden;
            border-radius: 5px;
            background:
                linear-gradient(
                    180deg,
                    rgba(40, 26, 20, .15),
                    rgba(40, 26, 20, .78)
                ),
                url('../assets/image/kopikenangan.jpg')
                center/cover no-repeat;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 45px;
            color: white;
        }

        .visual-logo {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: 3px;
            color: white;
        }

        .visual-logo span {
            color: #d69a73;
        }

        .visual-content {
            max-width: 490px;
            padding-bottom: 25px;
        }

        .visual-label {
            display: inline-block;
            font-size: 10px;
            letter-spacing: 3px;
            font-weight: 700;
            color: #e4b38e;
            margin-bottom: 18px;
        }

        .visual-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(36px, 4vw, 58px);
            line-height: 1.2;
            font-weight: 500;
            margin: 0 0 18px;
            color: white;
        }

        .visual-content p {
            max-width: 390px;
            color: #eee0d4;
            font-size: 13px;
            line-height: 1.9;
        }

        .visual-bottom {
            font-size: 11px;
            color: #e5d3c5;
            letter-spacing: 1px;
        }

        /* RIGHT SIDE */

        .login-content {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 35px;
        }

        .login-box {
            width: 100%;
            max-width: 410px;
        }

        .mobile-logo {
            display: none;
        }

        .login-heading {
            margin-bottom: 34px;
        }

        .login-heading .eyebrow {
            color: var(--caramel);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 3px;
        }

        .login-heading h2 {
            margin: 14px 0 10px;
            color: var(--dark);
            font-family: 'Playfair Display', serif;
            font-size: 43px;
            font-weight: 500;
        }

        .login-heading p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
            margin: 0;
        }

        /* ALERT */

        .alert-error {
            padding: 13px 15px;
            margin-bottom: 22px;
            border: 1px solid #e9b7ae;
            background: #fff0ed;
            color: #9c493c;
            border-radius: 4px;
            font-size: 12px;
            line-height: 1.6;
        }

        .alert-success {
            padding: 13px 15px;
            margin-bottom: 22px;
            border: 1px solid #b7d5b5;
            background: #f0f8ed;
            color: #477044;
            border-radius: 4px;
            font-size: 12px;
            line-height: 1.6;
        }

        /* FORM */

        .form-group {
            margin-bottom: 23px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--brown);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .form-control {
            display: block;
            width: 100%;
            height: 49px;
            padding: 0 15px;
            border: 1px solid var(--border);
            border-radius: 4px;
            background: var(--paper);
            color: var(--brown);
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s ease;
        }

        .form-control::placeholder {
            color: #b2a397;
        }

        .form-control:focus {
            border-color: var(--caramel);
            box-shadow: 0 0 0 3px rgba(185, 120, 82, .10);
        }

        /* BUTTON */

        .login-button {
            width: 100%;
            height: 49px;
            margin-top: 8px;
            border: none;
            border-radius: 4px;
            background: var(--brown);
            color: white;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            cursor: pointer;
            transition: .25s ease;
        }

        .login-button:hover {
            background: var(--caramel);
        }

        /* FOOTER */

        .login-footer {
            margin-top: 28px;
            text-align: center;
        }

        .login-footer p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .login-footer a {
            color: var(--caramel);
            font-weight: 700;
        }

        .login-footer a:hover {
            color: var(--brown);
        }

        .back-home {
            display: inline-block;
            margin-top: 12px;
            color: var(--brown) !important;
            font-size: 11px;
        }

        .login-divider {
            width: 45px;
            height: 1px;
            margin: 23px auto;
            background: #d9c7b6;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {

            .login-page {
                grid-template-columns: 1fr;
                padding: 15px;
            }

            .login-visual {
                min-height: 300px;
                padding: 30px;
            }

            .visual-content h1 {
                font-size: 37px;
            }

            .login-content {
                padding: 45px 25px;
            }

        }

        @media (max-width: 500px) {

            .login-page {
                padding: 0;
                gap: 0;
            }

            .login-visual {
                display: none;
            }

            .login-content {
                min-height: 100vh;
                padding: 35px 25px;
                background: var(--cream);
            }

            .mobile-logo {
                display: block;
                margin-bottom: 55px;
                text-align: center;
                font-family: 'Playfair Display', serif;
                font-size: 28px;
                font-weight: 700;
                letter-spacing: 3px;
            }

            .mobile-logo span {
                color: var(--caramel);
            }

            .login-heading h2 {
                font-size: 37px;
            }

        }

    </style>

</head>

<body>

<div class="login-page">

    <!-- LEFT: BRAND VISUAL -->
    <section class="login-visual">

        <a href="../view/index.php" class="visual-logo">
            SEMPAT<span>.</span>
        </a>

        <div class="visual-content">

            <span class="visual-label">
                YOUR LITTLE COFFEE BREAK
            </span>

            <h1>
                Take a moment.<br>
                Breathe. Begin again.
            </h1>

            <p>
                Sometimes, all you need is a cup of coffee
                and a little time for yourself.
                Welcome to your little escape.
            </p>

        </div>

        <div class="visual-bottom">
            SEJENAK MELEPAS PENAT.
        </div>

    </section>


    <!-- RIGHT: LOGIN FORM -->
    <main class="login-content">

        <div class="login-box">

            <div class="mobile-logo">
                SEMPAT<span>.</span>
            </div>

            <div class="login-heading">

                <span class="eyebrow">
                    WELCOME BACK
                </span>

                <h2>Sign In.</h2>

                <p>
                    Senang melihatmu kembali.
                    Masuk untuk menikmati layanan SEMPAT Coffee.
                </p>

            </div>


            <?php if ($errorMessage !== ''): ?>

                <div class="alert-error">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['pesan']) &&
                $_GET['pesan'] === 'daftar_sukses'
            ): ?>

                <div class="alert-success">
                    Registrasi berhasil! Silakan masuk menggunakan akunmu.
                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <div class="form-group">

                    <label for="email">
                        EMAIL ADDRESS
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="password">
                        PASSWORD
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                </div>


                <button type="submit" class="login-button">
                    SIGN IN &nbsp; →
                </button>

            </form>


            <div class="login-footer">

                <p>
                    Belum punya akun?
                    <a href="auth_register.php">
                        Daftar Pelanggan
                    </a>
                </p>

                <div class="login-divider"></div>

                <a href="../view/index.php" class="back-home">
                    ← Kembali ke Beranda
                </a>

            </div>

        </div>

    </main>

</div>

</body>
</html>
