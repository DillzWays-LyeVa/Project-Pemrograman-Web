<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tambah_staff.php');
    exit;
}

$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if (
    $nama === ''
    || strlen($nama) > 100
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100
    || strlen($no_hp) > 20
    || strlen($password) < 8
    || !in_array($role, ['admin', 'kasir'], true)
) {
    die('Data staff tidak valid. Periksa kembali seluruh isian.');
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "
    INSERT INTO users (nama, email, no_hp, password, role)
    VALUES (?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Gagal menyiapkan query: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
}

mysqli_stmt_bind_param(
    $stmt,
    'sssss',
    $nama,
    $email,
    $no_hp,
    $passwordHash,
    $role
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: kelola_staff.php');
    exit;
}

$errorCode = mysqli_stmt_errno($stmt);
$errorMessage = mysqli_stmt_error($stmt);

mysqli_stmt_close($stmt);

if ($errorCode === 1062) {
    die('Email sudah digunakan oleh akun lain.');
}

die('Gagal menyimpan staff: ' . htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'));
?>
