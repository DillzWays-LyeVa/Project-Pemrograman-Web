
<?php
require '../config/koneksi.php';

$error = '';

// Menyimpan input agar tidak hilang ketika validasi gagal
$nama = '';
$email = '';
$no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input
    if ($nama === '' || $email === '' || $no_hp === '' || $password === '') {

        $error = 'Semua kolom wajib diisi.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Format email tidak valid.';

    } elseif (strlen($password) < 6) {

        $error = 'Password minimal harus terdiri dari 6 karakter.';

    } else {

        // Cek apakah email sudah terdaftar
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE email = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {

            $error = 'Email sudah digunakan, silakan gunakan email lain.';

        } else {

            // Membuat ID pelanggan otomatis dengan format US-001, US-002, dan seterusnya
            $ambilNomor = mysqli_prepare(
                $conn,
                "SELECT MAX(CAST(SUBSTRING(id_user, 4) AS UNSIGNED)) AS nomor
                 FROM users
                 WHERE id_user LIKE 'US-%'"
            );

            mysqli_stmt_execute($ambilNomor);
            $hasilNomor = mysqli_stmt_get_result($ambilNomor);
            $dataNomor = mysqli_fetch_assoc($hasilNomor);

            $nomorBaru = (int) ($dataNomor['nomor'] ?? 0) + 1;
            $idUser = 'US-' . str_pad($nomorBaru, 3, '0', STR_PAD_LEFT);

            mysqli_stmt_close($ambilNomor);

            // Enkripsi password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Simpan akun pelanggan beserta ID yang sudah dibuat
            $query = mysqli_prepare(
                $conn,
                "INSERT INTO users (id_user, nama, email, no_hp, password, role)
                 VALUES (?, ?, ?, ?, ?, 'pelanggan')"
            );

            mysqli_stmt_bind_param(
                $query,
                "sssss",
                $idUser,
                $nama,
                $email,
                $no_hp,
                $hashed_password
            );

            if (mysqli_stmt_execute($query)) {

                mysqli_stmt_close($query);
                mysqli_stmt_close($cek);

                header("Location: auth_login.php?pesan=daftar_sukses");
                exit;

            } else {

                $error = 'Terjadi kesalahan saat membuat akun. Silakan coba lagi.';

            }

            mysqli_stmt_close($query);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun | SEMPAT Coffee</title>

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
            color: var(--brown);
            font-family: 'DM Sans', sans-serif;
        }

        a {
            text-decoration: none;
        }

        /* MAIN LAYOUT */

        .register-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            padding: 25px;
            gap: 25px;
        }

        /* LEFT VISUAL */

        .register-visual {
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
                url('../assets/image/kopikenangan1.jpg')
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
            color: #e4b38e;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 3px;
            margin-bottom: 18px;
        }

        .visual-content h1 {
            margin: 0 0 18px;
            color: white;
            font-family: 'Playfair Display', serif;
            font-size: clamp(36px, 4vw, 58px);
            font-weight: 500;
            line-height: 1.2;
        }

        .visual-content p {
            max-width: 390px;
            color: #eee0d4;
            font-size: 13px;
            line-height: 1.9;
        }

        .visual-bottom {
            color: #e5d3c5;
            font-size: 11px;
            letter-spacing: 1px;
        }

        /* RIGHT CONTENT */

        .register-content {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px;
        }

        .register-box {
            width: 100%;
            max-width: 410px;
        }

        .mobile-logo {
            display: none;
        }

        .register-heading {
            margin-bottom: 27px;
        }

        .register-heading .eyebrow {
            color: var(--caramel);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 3px;
        }

        .register-heading h2 {
            margin: 14px 0 10px;
            color: var(--dark);
            font-family: 'Playfair Display', serif;
            font-size: 43px;
            font-weight: 500;
        }

        .register-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        /* ERROR */

        .alert-error {
            padding: 13px 15px;
            margin-bottom: 20px;
            border: 1px solid #e9b7ae;
            border-radius: 4px;
            background: #fff0ed;
            color: #9c493c;
            font-size: 12px;
            line-height: 1.6;
        }

        /* FORM */

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: var(--brown);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .5px;
        }

        .form-control {
            display: block;
            width: 100%;
            height: 47px;
            padding: 0 15px;
            border: 1px solid var(--border);
            border-radius: 4px;
            outline: none;
            background: var(--paper);
            color: var(--brown);
            font-family: inherit;
            font-size: 13px;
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

        .register-button {
            width: 100%;
            height: 49px;
            margin-top: 9px;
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

        .register-button:hover {
            background: var(--caramel);
        }

        /* FOOTER */

        .register-footer {
            margin-top: 25px;
            text-align: center;
        }

        .register-footer p {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .register-footer a {
            color: var(--caramel);
            font-weight: 700;
        }

        .register-footer a:hover {
            color: var(--brown);
        }

        .back-home {
            display: inline-block;
            margin-top: 10px;
            color: var(--brown) !important;
            font-size: 11px;
        }

        .register-divider {
            width: 45px;
            height: 1px;
            margin: 20px auto;
            background: #d9c7b6;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {

            .register-page {
                grid-template-columns: 1fr;
                padding: 15px;
            }

            .register-visual {
                min-height: 300px;
                padding: 30px;
            }

            .visual-content h1 {
                font-size: 37px;
            }

            .register-content {
                padding: 45px 25px;
            }

        }

        @media (max-width: 500px) {

            .register-page {
                padding: 0;
                gap: 0;
            }

            .register-visual {
                display: none;
            }

            .register-content {
                min-height: 100vh;
                padding: 35px 25px;
            }

            .mobile-logo {
                display: block;
                margin-bottom: 40px;
                text-align: center;
                font-family: 'Playfair Display', serif;
                font-size: 28px;
                font-weight: 700;
                letter-spacing: 3px;
            }

            .mobile-logo span {
                color: var(--caramel);
            }

            .register-heading h2 {
                font-size: 37px;
            }

        }

    </style>

</head>

<body>

<div class="register-page">

    <!-- LEFT: BRAND VISUAL -->
    <section class="register-visual">

        <a href="../view/index.php" class="visual-logo">
            SEMPAT<span>.</span>
        </a>

        <div class="visual-content">

            <span class="visual-label">
                YOUR LITTLE COFFEE BREAK
            </span>

            <h1>
                A new day.<br>
                A new beginning.
            </h1>

            <p>
                Mulai perjalanan kecilmu bersama SEMPAT Coffee.
                Buat akun dan nikmati kemudahan memesan
                minuman favoritmu.
            </p>

        </div>

        <div class="visual-bottom">
            SEJENAK MELEPAS PENAT.
        </div>

    </section>


    <!-- RIGHT: REGISTER FORM -->
    <main class="register-content">

        <div class="register-box">

            <div class="mobile-logo">
                SEMPAT<span>.</span>
            </div>

            <div class="register-heading">

                <span class="eyebrow">
                    JOIN OUR LITTLE COMMUNITY
                </span>

                <h2>Create Account.</h2>

                <p>
                    Senang bisa mengenalmu.
                    Lengkapi informasi berikut untuk membuat akun SEMPAT.
                </p>

            </div>


            <?php if (!empty($error)): ?>

                <div class="alert-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <div class="form-group">

                    <label for="nama">
                        FULL NAME
                    </label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        class="form-control"
                        placeholder="Contoh: Budi Santoso"
                        value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                        autocomplete="name"
                        required
                    >

                </div>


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
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                        autocomplete="email"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="no_hp">
                        PHONE NUMBER
                    </label>

                    <input
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        class="form-control"
                        placeholder="08123456789"
                        value="<?= htmlspecialchars($no_hp, ENT_QUOTES, 'UTF-8'); ?>"
                        autocomplete="tel"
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
                        placeholder="Minimal 6 karakter"
                        minlength="6"
                        autocomplete="new-password"
                        required
                    >

                </div>


                <button type="submit" class="register-button">
                    CREATE ACCOUNT &nbsp; →
                </button>

            </form>


            <div class="register-footer">

                <p>
                    Sudah punya akun?
                    <a href="auth_login.php">
                        Sign In
                    </a>
                </p>

                <div class="register-divider"></div>

                <a href="../view/index.php" class="back-home">
                    ← Kembali ke Beranda
                </a>

            </div>

        </div>

    </main>

</div>

</body>
</html>
