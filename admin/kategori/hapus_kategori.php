<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: kelola_kategori.php');exit;}
$id=(int)($_POST['id_kategori']??0);
// Ambil identitas kategori dan prefix penanda kategorinya.
$stmt = mysqli_prepare(
    $conn,
    "SELECT kategori, prefix_id FROM menu WHERE id_kategori = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    exit('Kategori tidak ditemukan.');
}

// Baris penanda kategori menggunakan ID berakhiran -000 (contoh: BA-000).
// Baris tersebut bukan produk, sehingga tidak boleh dihitung sebagai menu.
$cek = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS jumlah
     FROM menu
     WHERE id_kategori = ?
       AND id_menu NOT LIKE CONCAT(?, '-000')"
);
mysqli_stmt_bind_param($cek, "is", $id, $row['prefix_id']);
mysqli_stmt_execute($cek);
$jumlah = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($cek))['jumlah'];
mysqli_stmt_close($cek);

if ($jumlah > 0) {
    exit(
        'Kategori tidak dapat dihapus karena masih digunakan oleh ' .
        $jumlah .
        ' menu. Pindahkan menu terlebih dahulu.'
    );
}

// Hapus hanya baris penanda kategori; kategori yang memiliki produk nyata
// tetap dilindungi oleh pemeriksaan di atas.
$del = mysqli_prepare(
    $conn,
    "DELETE FROM menu WHERE id_kategori = ?"
);
mysqli_stmt_bind_param($del, "i", $id);

if (!mysqli_stmt_execute($del)) {
    exit('Gagal menghapus kategori.');
}

header('Location: kelola_kategori.php');
exit;
