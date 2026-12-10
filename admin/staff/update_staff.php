<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kelola_staff.php');
    exit;
}

$id_user = filter_var($_POST['id_user'] ?? null, FILTER_VALIDATE_INT);
$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if (
    !$id_user
    || $id_user <= 0
    || $nama === ''
    || strlen($nama) > 100
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 100
    || strlen($no_hp) > 20
    || ($password !== '' && strlen($password) < 8)
    || !in_array($role, ['admin', 'kasir'], true)
) {
    die('Data staff tidak valid. Silakan periksa kembali.');
}

// Pastikan akun yang akan diubah merupakan akun admin atau kasir.
$sqlCek = "
    SELECT id_user
    FROM users
    WHERE id_user = ?
      AND role IN ('admin', 'kasir')
";

$stmtCek = mysqli_prepare($conn, $sqlCek);

if (!$stmtCek) {
    die('Gagal menyiapkan query: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
}

mysqli_stmt_bind_param($stmtCek, 'i', $id_user);
mysqli_stmt_execute($stmtCek);

$staffAda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCek));

mysqli_stmt_close($stmtCek);

if (!$staffAda) {
    die('Data staff tidak ditemukan.');
}

// Pastikan email belum digunakan akun lain.
$sqlEmail = "
    SELECT id_user
    FROM users
    WHERE email = ?
      AND id_user <> ?
    LIMIT 1
";

$stmtEmail = mysqli_prepare($conn, $sqlEmail);

if (!$stmtEmail) {
    die('Gagal menyiapkan query: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
}

mysqli_stmt_bind_param($stmtEmail, 'si', $email, $id_user);
mysqli_stmt_execute($stmtEmail);

$emailAda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtEmail));

mysqli_stmt_close($stmtEmail);

if ($emailAda) {
    die('Email sudah digunakan oleh akun lain.');
}

// Perbarui password hanya jika kolom password diisi.
if ($password !== '') {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "
        UPDATE users
        SET nama = ?, email = ?, no_hp = ?, password = ?, role = ?
        WHERE id_user = ?
          AND role IN ('admin', 'kasir')
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die('Gagal menyiapkan query: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
    }

    mysqli_stmt_bind_param(
        $stmt,
        'sssssi',
        $nama,
        $email,
        $no_hp,
        $passwordHash,
        $role,
        $id_user
    );
} else {
    $sql = "
        UPDATE users
        SET nama = ?, email = ?, no_hp = ?, role = ?
        WHERE id_user = ?
          AND role IN ('admin', 'kasir')
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die('Gagal menyiapkan query: ' . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, 'UTF-8'));
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ssssi',
        $nama,
        $email,
        $no_hp,
        $role,
        $id_user
    );
}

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

die('Gagal memperbarui staff: ' . htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'));
?>
