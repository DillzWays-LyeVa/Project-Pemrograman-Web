<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: kelola_kategori.php');exit;}
$id=(int)($_POST['id_kategori']??0);
$stmt=mysqli_prepare($conn,"SELECT nama_kategori FROM kategori_menu WHERE id_kategori=?");
mysqli_stmt_bind_param($stmt,"i",$id);mysqli_stmt_execute($stmt);$row=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$row) exit('Kategori tidak ditemukan.');
$cek=mysqli_prepare($conn,"SELECT COUNT(*) AS jumlah FROM menu WHERE kategori=?");
mysqli_stmt_bind_param($cek,"s",$row['nama_kategori']);mysqli_stmt_execute($cek);$jumlah=(int)mysqli_fetch_assoc(mysqli_stmt_get_result($cek))['jumlah'];
if($jumlah>0) exit('Kategori tidak dapat dihapus karena masih digunakan oleh '.$jumlah.' menu. Pindahkan menu terlebih dahulu.');
$del=mysqli_prepare($conn,"DELETE FROM kategori_menu WHERE id_kategori=?");
mysqli_stmt_bind_param($del,"i",$id);
if(!mysqli_stmt_execute($del)) exit('Gagal menghapus kategori.');
header('Location: kelola_kategori.php');exit;
