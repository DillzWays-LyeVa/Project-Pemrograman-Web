<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

$id=(int)($_GET['id']??0); $stmt=mysqli_prepare($conn,"SELECT * FROM kategori_menu WHERE id_kategori=?");
mysqli_stmt_bind_param($stmt,"i",$id); mysqli_stmt_execute($stmt); $row=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$row){exit('Kategori tidak ditemukan.');}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit Kategori</title><style>
*{box-sizing:border-box}body{margin:0;padding:32px;background:#f8f4ed;color:#3e2b20;font-family:Arial,sans-serif}
.wrap{max-width:1000px;margin:auto}.card{background:#fff;padding:26px;border-radius:14px;box-shadow:0 4px 18px #4c311e12}
h1{margin-top:0;color:#4a3021}.muted{color:#927963;font-size:13px}
a{color:#805b43;text-decoration:none;font-weight:600}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}
.btn{display:inline-block;border:0;border-radius:7px;padding:10px 14px;background:#805b43;color:#fff;cursor:pointer;font-weight:600}
.btn-light{background:#eee4d8;color:#5c4030}.btn-danger{background:#f2d9d3;color:#963f35}
input{width:100%;padding:12px;border:1px solid #d8c7b5;border-radius:7px;margin:8px 0 16px}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:13px;border-bottom:1px solid #eee5dc;font-size:13px}
th{background:#5a3c2b;color:white}.alert{padding:12px;background:#fff0ed;color:#963f35;border-radius:7px;margin-bottom:15px}
@media(max-width:650px){body{padding:15px}.card{padding:16px}.top{align-items:flex-start;flex-direction:column}}
</style></head><body><main class="wrap"><section class="card"><a href="kelola_kategori.php">← Kembali</a><h1>Edit Kategori</h1><form method="post" action="update_kategori.php"><input type="hidden" name="id_kategori" value="<?= (int)$row['id_kategori']; ?>"><label>Nama Kategori</label><input name="nama_kategori" maxlength="50" required value="<?= e($row['nama_kategori']); ?>"><p class="muted">Prefix ID: <?= e($row['prefix_id']); ?> (tidak diubah agar format ID menu lama tetap konsisten).</p><button class="btn" type="submit">Simpan Perubahan</button></form></section></main></body></html>
