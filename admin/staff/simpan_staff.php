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

// Prefix ID mengikuti format yang sudah digunakan pada sistem SEMPAT.
$prefix = ($role === 'admin') ? 'AD' : 'KS';
$namaKunci = 'sempat_user_id_' . $prefix;
$kunciDidapat = false;
$stmt = null;

try {
    // Mencegah dua proses membuat nomor ID yang sama secara bersamaan.
    $stmtKunci = mysqli_prepare($conn, 'SELECT GET_LOCK(?, 10) AS berhasil');
    if (!$stmtKunci) {
        throw new Exception('Gagal menyiapkan pengunci ID: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmtKunci, 's', $namaKunci);
    mysqli_stmt_execute($stmtKunci);
    $hasilKunci = mysqli_stmt_get_result($stmtKunci);
    $dataKunci = mysqli_fetch_assoc($hasilKunci);
    mysqli_stmt_close($stmtKunci);

    if (!$dataKunci || (int) $dataKunci['berhasil'] !== 1) {
        throw new Exception('Tidak dapat membuat ID staff saat ini. Silakan coba lagi.');
    }
    $kunciDidapat = true;

    // Ambil nomor terbesar berdasarkan prefix role.
    $pola = $prefix . '-%';
    $sqlNomor = "
        SELECT MAX(CAST(SUBSTRING(id_user, 4) AS UNSIGNED)) AS nomor
        FROM users
        WHERE id_user LIKE ?
    ";

    $stmtNomor = mysqli_prepare($conn, $sqlNomor);
    if (!$stmtNomor) {
        throw new Exception('Gagal menyiapkan query ID: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmtNomor, 's', $pola);
    if (!mysqli_stmt_execute($stmtNomor)) {
        $pesan = mysqli_stmt_error($stmtNomor);
        mysqli_stmt_close($stmtNomor);
        throw new Exception('Gagal mengambil nomor ID: ' . $pesan);
    }

    $hasilNomor = mysqli_stmt_get_result($stmtNomor);
    $dataNomor = mysqli_fetch_assoc($hasilNomor);
    mysqli_stmt_close($stmtNomor);

    $nomorBaru = (int) ($dataNomor['nomor'] ?? 0) + 1;
    $idUser = $prefix . '-' . str_pad((string) $nomorBaru, 3, '0', STR_PAD_LEFT);

    // Simpan staff dengan ID yang sudah dibuat.
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "
        INSERT INTO users (id_user, nama, email, no_hp, password, role)
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new Exception('Gagal menyiapkan query penyimpanan: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ssssss',
        $idUser,
        $nama,
        $email,
        $no_hp,
        $passwordHash,
        $role
    );

    if (!mysqli_stmt_execute($stmt)) {
        $errorCode = mysqli_stmt_errno($stmt);
        $errorMessage = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        $stmt = null;

        if ($errorCode === 1062) {
            throw new Exception('Email sudah digunakan oleh akun lain atau ID staff sudah terdaftar.');
        }

        throw new Exception('Gagal menyimpan staff: ' . $errorMessage);
    }

    mysqli_stmt_close($stmt);
    $stmt = null;

    if ($kunciDidapat) {
        $stmtLepas = mysqli_prepare($conn, 'SELECT RELEASE_LOCK(?)');
        if ($stmtLepas) {
            mysqli_stmt_bind_param($stmtLepas, 's', $namaKunci);
            mysqli_stmt_execute($stmtLepas);
            mysqli_stmt_close($stmtLepas);
        }
        $kunciDidapat = false;
    }

    header('Location: kelola_staff.php');
    exit;

} catch (Throwable $e) {
    if ($stmt instanceof mysqli_stmt) {
        mysqli_stmt_close($stmt);
    }

    if ($kunciDidapat) {
        $stmtLepas = mysqli_prepare($conn, 'SELECT RELEASE_LOCK(?)');
        if ($stmtLepas) {
            mysqli_stmt_bind_param($stmtLepas, 's', $namaKunci);
            mysqli_stmt_execute($stmtLepas);
            mysqli_stmt_close($stmtLepas);
        }
    }

    die(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>
