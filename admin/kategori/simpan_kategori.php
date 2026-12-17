<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tambah_kategori.php');
    exit;
}

$nama = trim($_POST['kategori'] ?? '');
if ($nama === '' || mb_strlen($nama) > 50) {
    exit('Nama kategori tidak valid.');
}

mysqli_begin_transaction($conn);

try {
    // Cegah nama kategori ganda, termasuk baris produk dan baris penanda.
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_kategori
         FROM menu
         WHERE LOWER(kategori) = LOWER(?)
         LIMIT 1"
    );
    mysqli_stmt_bind_param($cek, "s", $nama);
    mysqli_stmt_execute($cek);
    $sudahAda = mysqli_stmt_get_result($cek)->num_rows > 0;
    mysqli_stmt_close($cek);

    if ($sudahAda) {
        throw new Exception('Kategori sudah ada.');
    }

    // Bentuk prefix dua huruf dari nama kategori.
    $asciiNama = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nama);
    if ($asciiNama === false) {
        $asciiNama = $nama;
    }
    $letters = preg_replace('/[^A-Z]/', '', strtoupper($asciiNama));
    $prefix = substr($letters, 0, 2);
    if (strlen($prefix) < 2) {
        $prefix = str_pad($prefix, 2, 'X');
    }

    // Prefix harus unik agar ID produk dan ID penanda tidak bertabrakan.
    $cekPrefix = mysqli_prepare(
        $conn,
        "SELECT id_menu FROM menu WHERE prefix_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($cekPrefix, "s", $prefix);
    mysqli_stmt_execute($cekPrefix);
    $prefixDipakai = mysqli_stmt_get_result($cekPrefix)->num_rows > 0;
    mysqli_stmt_close($cekPrefix);

    if ($prefixDipakai) {
        throw new Exception(
            'Prefix ' . $prefix . ' sudah digunakan. Gunakan nama kategori dengan dua huruf awal yang berbeda.'
        );
    }

    // ID kategori berikutnya ditentukan dari ID terbesar yang sudah digunakan.
    $resultMax = mysqli_query(
        $conn,
        "SELECT COALESCE(MAX(id_kategori), 0) + 1 AS next_id
         FROM menu
         WHERE id_kategori IS NOT NULL"
    );
    if (!$resultMax) {
        throw new Exception(mysqli_error($conn));
    }
    $dataMax = mysqli_fetch_assoc($resultMax);
    $idKategoriBaru = (int) $dataMax['next_id'];

    // Baris penanda kategori disimpan di tabel menu yang sudah ada.
    // Harga 0, stok 0, dan status habis agar bukan produk yang dapat dijual.
    $idMenuPenanda = $prefix . '-000';
    $namaPenanda = '[Kategori ' . $nama . ']';
    $harga = 0;
    $stok = 0;
    $status = 'habis';
    $aktif = 1;

    $insert = mysqli_prepare(
        $conn,
        "INSERT INTO menu
            (id_menu, nama_menu, kategori, harga, status, stok, id_kategori, prefix_id, aktif)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $insert,
        "sssisiisi",
        $idMenuPenanda,
        $namaPenanda,
        $nama,
        $harga,
        $status,
        $stok,
        $idKategoriBaru,
        $prefix,
        $aktif
    );

    if (!mysqli_stmt_execute($insert)) {
        throw new Exception(mysqli_stmt_error($insert));
    }
    mysqli_stmt_close($insert);

    mysqli_commit($conn);
    header('Location: kelola_kategori.php');
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    exit('Gagal menyimpan kategori: ' . e($e->getMessage()));
}
