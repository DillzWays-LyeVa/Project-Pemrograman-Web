<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tambah Kategori | SEMPAT Coffee</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--charcoal:#242124;--cherry:#C52E50;--ivory:#F5F2EF;--blush:#F3DDE2;--white:#FFFCFA;--stone:#D9D5D2;--muted:#82777C;--line:#E8E1E2}
*{box-sizing:border-box}body{margin:0;min-height:100vh;padding:42px 24px;background:var(--ivory);color:var(--charcoal);font-family:'Open Sans',sans-serif}
.page{width:min(100%,860px);margin:auto}.back{display:inline-flex;margin-bottom:22px;padding:11px 18px;border:1px solid var(--line);border-radius:999px;background:var(--white);color:var(--charcoal);font-size:13px;font-weight:700;text-decoration:none;transition:.2s}
.back:hover{border-color:var(--cherry);color:var(--cherry);transform:translateX(-2px)}
.panel{padding:clamp(25px,5vw,48px);border:1px solid var(--line);border-radius:26px;background:var(--white);box-shadow:0 14px 38px #2421240e}
.eyebrow{margin:0 0 8px;color:var(--cherry);font-size:11px;font-weight:800;letter-spacing:2.2px}
h1{margin:0;font-family:'Bebas Neue',sans-serif;font-size:clamp(42px,7vw,58px);font-weight:400;letter-spacing:.8px;line-height:1}
.intro{margin:12px 0 30px;color:var(--muted);font-size:14px;line-height:1.7}
label{display:block;margin-bottom:9px;font-size:13px;font-weight:700}
input{display:block;width:100%;min-height:50px;padding:13px 16px;border:1px solid var(--stone);border-radius:13px;background:#fff;color:var(--charcoal);font:14px 'Open Sans',sans-serif;outline:none;transition:.2s}
input:focus{border-color:var(--cherry);box-shadow:0 0 0 4px #c52e501a}
.hint{margin:18px 0 26px;padding:14px 16px;border:1px solid #f0d7de;border-radius:12px;background:#fbf1f3;color:#765e65;font-size:12px;line-height:1.65}
.hint strong{color:var(--cherry)}.actions{display:flex;flex-wrap:wrap;gap:11px;margin-top:28px}
.btn{display:inline-flex;justify-content:center;align-items:center;min-height:46px;padding:12px 22px;border:0;border-radius:999px;background:var(--cherry);color:white;font:700 13px 'Open Sans',sans-serif;text-decoration:none;cursor:pointer;transition:.2s}
.btn:hover{background:#a92343;transform:translateY(-1px)}.secondary{border:1px solid var(--line);background:var(--white);color:var(--charcoal)}
.secondary:hover{border-color:var(--cherry);background:var(--blush);color:var(--cherry)}
@media(max-width:600px){body{padding:24px 14px}.panel{border-radius:20px}.actions .btn{width:100%}}
</style></head>
<body><main class="page">
<a class="back" href="kelola_kategori.php">← Kembali ke Kelola Kategori</a>
<section class="panel">
<p class="eyebrow">SEMPAT COFFEE · ADMIN</p><h1>Tambah Kategori</h1>
<p class="intro">Buat kategori baru untuk membantu mengelompokkan produk SEMPAT Coffee.</p>
<form method="post" action="simpan_kategori.php">
<label for="kategori">Nama Kategori</label>
<input id="kategori" name="kategori" maxlength="50" required placeholder="Contoh: Bakery">
<div class="hint"><strong>Informasi prefix ID</strong><br>Prefix ID akan dibuat otomatis berdasarkan dua huruf awal nama kategori. Pastikan nama kategori belum digunakan.</div>
<div class="actions"><button class="btn" type="submit">Simpan Kategori</button><a class="btn secondary" href="kelola_kategori.php">Batal</a></div>
</form></section></main></body></html>
