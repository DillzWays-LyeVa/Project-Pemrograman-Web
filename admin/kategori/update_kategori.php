<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kelola_kategori.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id_kategori', FILTER_VALIDATE_INT);
$nama = trim($_POST['kategori'] ?? '');

if (!$id || $id < 1 || $nama === '' || mb_strlen($nama) > 50) {
    exit('Data kategori tidak valid.');
}

mysqli_begin_transaction($conn);

try {
    // Pastikan ID kategori memang tersedia.
    $lamaStmt = mysqli_prepare(
        $conn,
        "SELECT kategori
         FROM menu
         WHERE id_kategori = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($lamaStmt, "i", $id);
    mysqli_stmt_execute($lamaStmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($lamaStmt));
    mysqli_stmt_close($lamaStmt);

    if (!$lama) {
        throw new Exception('Kategori tidak ditemukan.');
    }

    // Tolak nama yang sudah dipakai oleh ID kategori lain.
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_kategori
         FROM menu
         WHERE LOWER(kategori) = LOWER(?)
           AND id_kategori <> ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($cek, "si", $nama, $id);
    mysqli_stmt_execute($cek);
    $namaDipakai = mysqli_stmt_get_result($cek)->num_rows > 0;
    mysqli_stmt_close($cek);

    if ($namaDipakai) {
        throw new Exception('Nama kategori sudah digunakan.');
    }

    // Ubah hanya baris yang terhubung dengan ID kategori ini.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE menu SET kategori = ? WHERE id_kategori = ?"
    );
    mysqli_stmt_bind_param($stmt, "si", $nama, $id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);

    // Perbarui nama baris penanda agar tetap selaras dengan nama kategori.
    $marker = mysqli_prepare(
        $conn,
        "UPDATE menu
         SET nama_menu = CONCAT('[Kategori ', ?, ']')
         WHERE id_kategori = ?
           AND id_menu = CONCAT(prefix_id, '-000')"
    );
    mysqli_stmt_bind_param($marker, "si", $nama, $id);

    if (!mysqli_stmt_execute($marker)) {
        throw new Exception(mysqli_stmt_error($marker));
    }
    mysqli_stmt_close($marker);

    mysqli_commit($conn);
    header('Location: kelola_kategori.php');
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    exit('Gagal memperbarui kategori: ' . e($e->getMessage()));
}
