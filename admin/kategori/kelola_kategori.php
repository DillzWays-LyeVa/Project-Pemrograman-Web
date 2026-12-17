
<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';

wajibLogin(['admin']);

// Mengambil data kategori dan menghitung jumlah menu
$query = "
    SELECT
        m.id_kategori,
        MAX(m.kategori) AS kategori,
        MAX(m.prefix_id) AS prefix_id,
        SUM(
            CASE
                WHEN m.id_menu = CONCAT(m.prefix_id, '-000')
                     AND m.nama_menu LIKE '[Kategori %'
                THEN 0
                ELSE 1
            END
        ) AS jumlah_menu
    FROM menu AS m
    WHERE m.id_kategori IS NOT NULL
      AND m.id_kategori > 0
    GROUP BY m.id_kategori
    ORDER BY MAX(m.kategori) ASC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Kategori | SEMPAT Coffee</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--charcoal:#242124;--cherry:#C52E50;--ivory:#F5F2EF;--blush:#F3DDE2;--white:#FFFCFA;--stone:#D9D5D2;--muted:#82777C;--line:#E8E1E2}
*{box-sizing:border-box}body{margin:0;min-height:100vh;padding:38px 24px 56px;background:var(--ivory);color:var(--charcoal);font-family:'Open Sans',sans-serif}
.page{width:min(100%,1120px);margin:auto}.topbar{display:flex;justify-content:space-between;align-items:flex-end;gap:22px;margin-bottom:26px}
.back{display:inline-flex;margin-bottom:17px;color:var(--muted);font-size:12px;font-weight:700;text-decoration:none}.back:hover{color:var(--cherry)}
.eyebrow{margin:0 0 7px;color:var(--cherry);font-size:11px;font-weight:800;letter-spacing:2.2px}
h1{margin:0;font-family:'Bebas Neue',sans-serif;font-size:clamp(42px,6vw,56px);font-weight:400;letter-spacing:.8px;line-height:1}
.subtitle{margin:10px 0 0;color:var(--muted);font-size:13px;line-height:1.6}
.btn{display:inline-flex;justify-content:center;align-items:center;gap:8px;min-height:44px;padding:11px 20px;border:0;border-radius:999px;background:var(--cherry);color:#fff;font:700 12px 'Open Sans',sans-serif;text-decoration:none;cursor:pointer;transition:.2s;white-space:nowrap}
.btn:hover{background:#a92343;transform:translateY(-1px)}.danger{min-height:36px;padding:8px 15px;background:var(--blush);color:var(--cherry)}.danger:hover{background:#ebc8d1;color:#9e1f3d}
.panel{padding:22px;border:1px solid var(--line);border-radius:22px;background:var(--white);box-shadow:0 14px 38px #2421240d}
.panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 16px;padding:2px 2px 15px;border-bottom:1px solid var(--line)}
.panel-title{margin:0;font-size:13px;font-weight:800}.panel-note{color:var(--muted);font-size:11px}
.table-wrap{width:100%;overflow-x:auto}table{width:100%;border-collapse:separate;border-spacing:0}
th,td{padding:16px 15px;border-bottom:1px solid #eee9e8;text-align:left;font-size:12px;vertical-align:middle}
th{background:var(--blush);color:#684b54;font-size:10px;font-weight:800;letter-spacing:.8px;text-transform:uppercase;white-space:nowrap}
th:first-child{border-radius:11px 0 0 11px}th:last-child{border-radius:0 11px 11px 0}
tbody tr:hover{background:#fff8f9}tbody tr:last-child td{border-bottom:0}
.category{font-weight:800}.prefix{display:inline-flex;justify-content:center;min-width:42px;padding:6px 10px;border-radius:999px;background:#f1eeec;color:#655b60;font-size:11px;font-weight:800}
.count{font-weight:700}.actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.edit{display:inline-flex;align-items:center;min-height:36px;padding:8px 14px;border:1px solid var(--line);border-radius:999px;color:var(--charcoal);font-size:11px;font-weight:800;text-decoration:none}
.edit:hover{border-color:var(--cherry);color:var(--cherry);background:#fff8f9}
.locked{display:inline-flex;align-items:center;min-height:32px;padding:6px 11px;border-radius:999px;background:#f4f1ef;color:var(--muted);font-size:10px;font-weight:700}
.form-hapus{display:inline;margin:0}.empty{padding:34px 15px;color:var(--muted);text-align:center}
@media(max-width:700px){body{padding:25px 14px 40px}.topbar{align-items:flex-start;flex-direction:column}.topbar>.btn{width:100%}.panel{padding:15px;border-radius:18px}table{min-width:660px}th,td{padding:13px 12px}}
</style></head><body><main class="page">
<header class="topbar"><div>
<a class="back" href="../menu/kelola_menu.php">← Kembali ke Kelola Menu</a>
<p class="eyebrow">SEMPAT COFFEE · ADMIN</p><h1>Kelola Kategori</h1>
<p class="subtitle">Atur dan kelola pengelompokan produk SEMPAT Coffee.</p>
</div><a class="btn" href="tambah_kategori.php">＋ Tambah Kategori</a></header>
<section class="panel"><div class="panel-head"><h2 class="panel-title">Daftar Kategori</h2><span class="panel-note">Kelola nama, prefix, dan jumlah produk</span></div>
<div class="table-wrap"><table><thead><tr><th>Kategori</th><th>Prefix ID Menu</th><th>Jumlah Menu</th><th>Aksi</th></tr></thead><tbody>
<?php if (mysqli_num_rows($result) > 0): ?>
<?php while ($row = mysqli_fetch_assoc($result)): ?>
<tr>
<td><span class="category"><?= e($row['kategori']); ?></span></td>
<td><span class="prefix"><?= e($row['prefix_id']); ?></span></td>
<td><span class="count"><?= (int) $row['jumlah_menu']; ?> menu</span></td>
<td><div class="actions">
<a class="edit" href="edit_kategori.php?id=<?= (int) $row['id_kategori']; ?>">Edit</a>
<?php if ((int) $row['jumlah_menu'] === 0): ?>
<form method="POST" action="hapus_kategori.php" class="form-hapus" onsubmit="return confirm('Hapus kategori ini?')">
<input type="hidden" name="id_kategori" value="<?= (int) $row['id_kategori']; ?>">
<button type="submit" class="btn danger">Hapus</button></form>
<?php else: ?><span class="locked">Hapus terkunci</span><?php endif; ?>
</div></td></tr>
<?php endwhile; ?>
<?php else: ?><tr><td colspan="4" class="empty">Belum ada kategori yang tersedia.</td></tr><?php endif; ?>
</tbody></table></div></section></main></body></html>

<?php
mysqli_stmt_close($stmt);
?>
