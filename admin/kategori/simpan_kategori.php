<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: tambah_kategori.php'); exit; }
$nama = trim($_POST['nama_kategori'] ?? '');
if ($nama === '' || mb_strlen($nama) > 50) { exit('Nama kategori tidak valid.'); }
$cek = mysqli_prepare($conn, "SELECT id_kategori FROM kategori_menu WHERE LOWER(nama_kategori)=LOWER(?) LIMIT 1");
mysqli_stmt_bind_param($cek, "s", $nama); mysqli_stmt_execute($cek);
if (mysqli_stmt_get_result($cek)->num_rows) { exit('Kategori sudah ada.'); }
mysqli_stmt_close($cek);
$letters = preg_replace('/[^A-Z]/', '', strtoupper(iconv('UTF-8','ASCII//TRANSLIT',$nama)));
$prefix = substr($letters, 0, 2);
if (strlen($prefix) < 2) { $prefix = str_pad($prefix, 2, 'X'); }
$cek = mysqli_prepare($conn, "SELECT id_kategori FROM kategori_menu WHERE prefix_id=? LIMIT 1");
mysqli_stmt_bind_param($cek, "s", $prefix); mysqli_stmt_execute($cek);
if (mysqli_stmt_get_result($cek)->num_rows) { exit('Prefix ID bentrok dengan kategori lain. Ubah nama kategori agar memiliki dua huruf awal yang berbeda.'); }
mysqli_stmt_close($cek);
$stmt=mysqli_prepare($conn,"INSERT INTO kategori_menu(nama_kategori,prefix_id,aktif) VALUES(?,?,1)");
mysqli_stmt_bind_param($stmt,"ss",$nama,$prefix);
if(!mysqli_stmt_execute($stmt)){exit('Gagal menyimpan kategori: '.e(mysqli_stmt_error($stmt)));}
header('Location: kelola_kategori.php'); exit;
