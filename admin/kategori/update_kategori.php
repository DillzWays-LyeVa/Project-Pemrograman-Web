<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: kelola_kategori.php');exit;}
$id=(int)($_POST['id_kategori']??0); $nama=trim($_POST['nama_kategori']??'');
if($id<1||$nama===''||mb_strlen($nama)>50) exit('Data kategori tidak valid.');
$cek=mysqli_prepare($conn,"SELECT id_kategori FROM kategori_menu WHERE LOWER(nama_kategori)=LOWER(?) AND id_kategori<>? LIMIT 1");
mysqli_stmt_bind_param($cek,"si",$nama,$id);mysqli_stmt_execute($cek);
if(mysqli_stmt_get_result($cek)->num_rows) exit('Nama kategori sudah digunakan.');
$lamaStmt=mysqli_prepare($conn,"SELECT nama_kategori FROM kategori_menu WHERE id_kategori=?");
mysqli_stmt_bind_param($lamaStmt,"i",$id); mysqli_stmt_execute($lamaStmt);
$lama=mysqli_fetch_assoc(mysqli_stmt_get_result($lamaStmt));
if(!$lama) exit('Kategori tidak ditemukan.');
mysqli_begin_transaction($conn);
try {
    $stmt=mysqli_prepare($conn,"UPDATE kategori_menu SET nama_kategori=? WHERE id_kategori=?");
    mysqli_stmt_bind_param($stmt,"si",$nama,$id);
    if(!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_stmt_error($stmt));
    $menu=mysqli_prepare($conn,"UPDATE menu SET kategori=? WHERE kategori=?");
    mysqli_stmt_bind_param($menu,"ss",$nama,$lama['nama_kategori']);
    if(!mysqli_stmt_execute($menu)) throw new Exception(mysqli_stmt_error($menu));
    mysqli_commit($conn);
} catch(Throwable $e) {
    mysqli_rollback($conn);
    exit('Gagal memperbarui kategori: '.e($e->getMessage()));
}
header('Location: kelola_kategori.php');exit;
