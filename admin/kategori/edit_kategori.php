<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';
wajibLogin(['admin']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    exit('ID kategori tidak valid. Silakan kembali ke halaman Kelola Kategori.');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, kategori, prefix_id
     FROM menu
     WHERE id_kategori IS NOT NULL AND id_kategori = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    exit('Kategori tidak ditemukan. Periksa data id_kategori pada tabel menu.');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Kategori | SEMPAT Coffee</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --charcoal: #242124;
            --cherry: #C52E50;
            --ivory: #F5F2EF;
            --blush: #F3DDE2;
            --white: #FFFCFA;
            --stone: #D9D5D2;
            --muted: #82777C;
            --line: #E8E1E2;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            padding: 42px 24px;
            background: var(--ivory);
            color: var(--charcoal);
            font-family: 'Open Sans', sans-serif;
        }
        .page { width: min(100%, 860px); margin: 0 auto; }
        .back-link {
            display: inline-flex; align-items: center; gap: 9px;
            margin-bottom: 22px; padding: 11px 18px;
            border: 1px solid var(--line); border-radius: 999px;
            background: var(--white); color: var(--charcoal);
            font-size: 13px; font-weight: 700; text-decoration: none;
            transition: .2s ease;
        }
        .back-link:hover { border-color: var(--cherry); color: var(--cherry); transform: translateX(-2px); }
        .panel {
            padding: clamp(25px, 5vw, 48px);
            border: 1px solid var(--line); border-radius: 26px;
            background: var(--white);
            box-shadow: 0 14px 38px rgba(36,33,36,.055);
        }
        .eyebrow {
            margin: 0 0 8px; color: var(--cherry);
            font-size: 11px; font-weight: 800; letter-spacing: 2.2px;
            text-transform: uppercase;
        }
        h1 {
            margin: 0; color: var(--charcoal);
            font-family: 'Bebas Neue', sans-serif; font-size: clamp(42px, 7vw, 58px);
            font-weight: 400; letter-spacing: .8px; line-height: 1;
        }
        .intro { margin: 12px 0 30px; color: var(--muted); font-size: 14px; line-height: 1.7; }
        .form-group { margin-bottom: 22px; }
        label { display: block; margin-bottom: 9px; font-size: 13px; font-weight: 700; }
        input {
            display: block; width: 100%; min-height: 49px; padding: 13px 16px;
            border: 1px solid var(--stone); border-radius: 13px;
            background: #fff; color: var(--charcoal);
            font: 14px 'Open Sans', sans-serif; outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        input:focus { border-color: var(--cherry); box-shadow: 0 0 0 4px rgba(197,46,80,.10); }
        .hint {
            display: flex; gap: 9px; align-items: flex-start;
            margin: -3px 0 25px; padding: 13px 15px;
            border: 1px solid #F0D7DE; border-radius: 12px;
            background: #FBF1F3; color: #765E65; font-size: 12px; line-height: 1.6;
        }
        .hint strong { color: var(--cherry); }
        .actions { display: flex; flex-wrap: wrap; gap: 11px; margin-top: 28px; }
        .btn {
            display: inline-flex; justify-content: center; align-items: center;
            min-height: 46px; padding: 12px 22px; border: 0;
            border-radius: 999px; background: var(--cherry); color: #fff;
            font: 700 13px 'Open Sans', sans-serif; text-decoration: none;
            cursor: pointer; transition: .2s ease;
        }
        .btn:hover { background: #A92343; transform: translateY(-1px); }
        .btn-secondary { border: 1px solid var(--line); background: var(--white); color: var(--charcoal); }
        .btn-secondary:hover { border-color: var(--cherry); background: var(--blush); color: var(--cherry); }
        @media (max-width: 600px) {
            body { padding: 24px 14px; }
            .panel { border-radius: 20px; }
            .actions .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <main class="page">
        <a class="back-link" href="kelola_kategori.php">← Kembali ke Kelola Kategori</a>
        <section class="panel">
            <p class="eyebrow">SEMPAT COFFEE · ADMIN</p>
            <h1>Edit Kategori</h1>
            <p class="intro">Perbarui nama kategori produk. Prefix ID tetap dipertahankan agar ID menu yang sudah ada tidak berubah.</p>

            <form method="post" action="update_kategori.php">
                <input type="hidden" name="id_kategori" value="<?= (int)$row['id_kategori']; ?>">
                <div class="form-group">
                    <label for="kategori">Nama Kategori</label>
                    <input id="kategori" name="kategori" maxlength="50" required value="<?= e($row['kategori']); ?>" placeholder="Masukkan nama kategori">
                </div>

                <div class="hint">
                    <span aria-hidden="true">♡</span>
                    <span><strong>Prefix ID: <?= e($row['prefix_id']); ?></strong><br>Prefix tidak diubah agar format ID menu lama tetap konsisten.</span>
                </div>

                <div class="actions">
                    <button class="btn" type="submit">Simpan Perubahan</button>
                    <a class="btn btn-secondary" href="kelola_kategori.php">Batal</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
