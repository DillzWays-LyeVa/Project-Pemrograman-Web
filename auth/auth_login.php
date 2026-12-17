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

    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

:root{
  --ink:#242124;
  --cherry:#C52E50;
  --cherry-dark:#9F2440;
  --ivory:#F5F2EF;
  --blush:#F3DDE2;
  --white:#FFFCFA;
  --stone:#D9D5D2;
  --muted:#82777C;
  --shadow:0 18px 50px rgba(54,24,34,.11);
}
*{box-sizing:border-box}
html{min-height:100%;background:var(--ivory)}
body{
  margin:0!important;min-height:100vh;
  background:
    radial-gradient(circle at 8% 12%,rgba(243,221,226,.85),transparent 260px),
    var(--ivory)!important;
  color:var(--ink)!important;
  font-family:'Open Sans',sans-serif!important;
}
a{color:var(--cherry);text-decoration:none;transition:color .2s ease}
.login-page,.register-page{
  width:min(1440px,100%);min-height:100vh;margin:0 auto;
  padding:28px;display:grid;grid-template-columns:minmax(0, .92fr) minmax(440px,1.08fr);
  gap:24px;align-items:stretch;
}
.login-visual,.register-visual{
  min-height:calc(100vh - 56px);position:relative;isolation:isolate;overflow:hidden;
  display:flex;flex-direction:column;justify-content:space-between;
  padding:42px 44px;border-radius:30px;
  background:
    linear-gradient(180deg,rgba(36,33,36,.20) 0%,rgba(36,33,36,.32) 36%,rgba(36,33,36,.88) 100%),
    url('../assets/outlet.jpg') center/cover no-repeat;
  color:#fff!important;box-shadow:var(--shadow);
}
.register-visual{background-image:
  linear-gradient(180deg,rgba(36,33,36,.20) 0%,rgba(36,33,36,.32) 36%,rgba(36,33,36,.88) 100%),
  url('../assets/image/kopikenangan1.jpg');background-position:center;background-size:cover}
.login-visual:before,.register-visual:before{
  content:"";position:absolute;z-index:-1;width:290px;height:290px;right:-110px;top:18%;
  border:1px solid rgba(255,255,255,.25);border-radius:50%;
  box-shadow:0 0 0 28px rgba(243,221,226,.07),0 0 0 58px rgba(243,221,226,.045);
}
.login-visual:after,.register-visual:after{
  content:"";position:absolute;z-index:-1;width:105px;height:105px;right:13%;bottom:15%;
  border-radius:50%;background:rgba(197,46,80,.38);filter:blur(2px);
}
.visual-logo,.mobile-logo{
  color:#fff!important;font:400 39px/1 'Bebas Neue',sans-serif!important;
  letter-spacing:.09em!important;text-decoration:none!important;
}
.visual-logo span,.mobile-logo span{color:#F3A8B9!important}
.visual-content{
    max-width:510px;
    padding:0 0 24px;
    transform: translateY(160px);
}
.visual-label{
  display:inline-flex;
  align-items:center;
  gap:9px;
  margin-bottom:19px;
  transform: translateY(-30px);
  color:#FFD9E1!important;
  font:800 10px 'Open Sans',sans-serif!important;
  letter-spacing:.2em!important;
}
.visual-label:before{content:"";width:24px;height:2px;border-radius:3px;background:#F3A8B9}
.visual-content h1{
  margin:0 0 17px!important;color:#fff!important;
  font:400 clamp(48px,5.4vw,76px)/.98 'Bebas Neue',sans-serif!important;
  letter-spacing:.035em!important;
}
.visual-content p{
  max-width:390px;margin:0!important;color:rgba(255,252,250,.86)!important;
  font:400 13px/1.9 'Open Sans',sans-serif!important;
}
.visual-bottom{
  color:rgba(255,252,250,.78)!important;font:700 10px 'Open Sans',sans-serif!important;
  letter-spacing:.19em!important;
}
.login-content,.register-content{
  min-width:0;display:flex;justify-content:center;align-items:center;
  padding:35px 48px;border:1px solid rgba(217,213,210,.72);
  border-radius:30px;background:rgba(255,252,250,.88);box-shadow:var(--shadow);
}
.login-box,.register-box{width:100%;max-width:440px}
.mobile-logo{display:none}
.login-heading,.register-heading{margin:0 0 30px!important}
.login-heading .eyebrow,.register-heading .eyebrow{
  color:var(--cherry)!important;font:800 10px 'Open Sans',sans-serif!important;
  letter-spacing:.19em!important;
}
.login-heading h2,.register-heading h2{
  margin:12px 0 9px!important;color:var(--ink)!important;
  font:400 clamp(43px,4.4vw,58px)/.98 'Bebas Neue',sans-serif!important;
  letter-spacing:.035em!important;
}
.login-heading p,.register-heading p{
  margin:0!important;color:var(--muted)!important;
  font:400 13px/1.8 'Open Sans',sans-serif!important;
}
.alert-error,.alert-success{
  padding:13px 15px!important;margin:0 0 19px!important;border-radius:13px!important;
  font:600 12px/1.65 'Open Sans',sans-serif!important;
}
.alert-error{border:1px solid #F0C8D2!important;background:#FFF0F3!important;color:#9F2440!important}
.alert-success{border:1px solid #C7DEC5!important;background:#F1F8F0!important;color:#477044!important}
.form-group{margin:0 0 19px!important}
.form-group label{
  display:block;margin:0 0 8px!important;color:#51464A!important;
  font:800 10px 'Open Sans',sans-serif!important;letter-spacing:.12em!important;
}
.form-control{
  display:block;width:100%;height:49px!important;padding:0 15px!important;
  border:1px solid var(--stone)!important;border-radius:13px!important;
  outline:none!important;background:#fff!important;color:var(--ink)!important;
  font:400 13px 'Open Sans',sans-serif!important;
  transition:border-color .2s ease,box-shadow .2s ease,background .2s ease;
}
.form-control::placeholder{color:#A69A9F!important}
.form-control:focus{
  border-color:var(--cherry)!important;background:#fff!important;
  box-shadow:0 0 0 4px rgba(197,46,80,.10)!important;
}
.login-button,.register-button{
  display:block;width:100%;height:51px!important;margin:7px 0 0!important;
  border:0!important;border-radius:999px!important;background:var(--cherry)!important;
  color:#fff!important;cursor:pointer;
  font:800 11px 'Open Sans',sans-serif!important;letter-spacing:.1em!important;
  box-shadow:0 8px 18px rgba(197,46,80,.20)!important;
  transition:transform .2s ease,background .2s ease,box-shadow .2s ease;
}
.login-button:hover,.register-button:hover{
  background:var(--cherry-dark)!important;transform:translateY(-2px);
  box-shadow:0 11px 22px rgba(197,46,80,.24)!important;
}
.login-footer,.register-footer{margin:25px 0 0!important;text-align:center}
.login-footer p,.register-footer p{
  margin:0!important;color:var(--muted)!important;font:400 12px/1.8 'Open Sans',sans-serif!important;
}
.login-footer a,.register-footer a{color:var(--cherry)!important;font-weight:800!important}
.login-footer a:hover,.register-footer a:hover{color:var(--cherry-dark)!important}
.login-divider,.register-divider{
  width:46px;height:3px;margin:19px auto!important;border:0!important;
  border-radius:99px;background:var(--blush)!important;
}
.back-home{
  display:inline-flex!important;align-items:center;gap:7px;margin-top:0!important;
  color:var(--muted)!important;font:700 11px 'Open Sans',sans-serif!important;
}
.back-home:hover{color:var(--cherry)!important}
@media(max-width:1000px){
  .login-page,.register-page{grid-template-columns:minmax(0,.85fr) minmax(390px,1.15fr);padding:18px;gap:18px}
  .login-visual,.register-visual{min-height:calc(100vh - 36px);padding:32px}
  .login-content,.register-content{padding:30px}
}
@media(max-width:760px){
  .login-page,.register-page{grid-template-columns:1fr;padding:16px;gap:16px}
  .login-visual,.register-visual{min-height:300px;padding:28px;border-radius:24px}
  .visual-logo{font-size:32px!important}
  .visual-content{padding:18px 0 0}
  .visual-content h1{font-size:48px!important}
  .login-content,.register-content{min-height:auto;padding:34px 28px;border-radius:24px}
}
@media(max-width:500px){
  .login-page,.register-page{padding:0;gap:0}
  .login-visual,.register-visual{display:none}
  .login-content,.register-content{
    min-height:100vh;padding:35px 24px;border:0;border-radius:0;
    background:linear-gradient(160deg,#FFF8F9 0%,var(--ivory) 70%)!important;
  }
  .mobile-logo{display:block;margin:0 0 43px;text-align:center;color:var(--ink)!important;font-size:35px!important}
  .login-heading,.register-heading{margin-bottom:26px!important}
  .login-heading h2,.register-heading h2{font-size:47px!important}
  .form-group{margin-bottom:17px!important}
}

</style>

</head>

<body>

<div class="login-page">

    <!-- LEFT: BRAND VISUAL -->
    <section class="login-visual">

        <a href="../view/index.php" class="visual-logo">
            SEMPAT
        </a>
        <span class="visual-label">
                YOUR LITTLE COFFEE BREAK
        </span>


        <div class="visual-content">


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
            SEJENAK MELEPAS PENAT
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

                <h2>Sign In</h2>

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
                        Register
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
