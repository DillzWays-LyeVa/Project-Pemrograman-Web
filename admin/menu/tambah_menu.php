<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

$stmtKategori = mysqli_prepare($conn, "SELECT kategori FROM menu WHERE aktif = 1 ORDER BY kategori");
mysqli_stmt_execute($stmtKategori);
$resultKategori = mysqli_stmt_get_result($stmtKategori);
$daftarKategori = [];
while ($kategoriRow = mysqli_fetch_assoc($resultKategori)) {
    $daftarKategori[] = $kategoriRow['kategori'];
}
mysqli_stmt_close($stmtKategori);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>Tambah Menu | SEMPAT Coffee</title>

    
    <style>
    :root {
        --cherry: #C52E50; --cherry-dark: #A92342; --charcoal: #242124;
        --ivory: #F5F2EF; --white: #FFFCFA; --blush: #F3DDE2;
        --muted: #81777A; --line: #E9E1E2;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 34px 16px; min-height: 100vh;
        background: var(--ivory); color: var(--charcoal);
        font-family: 'Open Sans', sans-serif;
    }
    .container { max-width: 760px; margin: 0 auto; }
    .back-link {
        display: inline-flex; align-items: center; gap: 9px;
        margin: 0 0 20px; padding: 10px 15px;
        border: 1px solid var(--line); border-radius: 999px;
        background: var(--white); color: var(--charcoal);
        text-decoration: none; font-size: 13px; font-weight: 700;
        transition: .2s ease;
    }
    .back-link:hover { color: var(--cherry); border-color: var(--cherry); transform: translateX(-2px); }
    .form-card {
        padding: clamp(23px, 5vw, 40px); background: var(--white);
        border: 1px solid var(--line); border-radius: 20px;
        box-shadow: 0 12px 35px rgba(36,33,36,.07);
    }
    .eyebrow {
        margin: 0 0 8px; color: var(--cherry); font-size: 10px;
        font-weight: 800; letter-spacing: 2px; text-transform: uppercase;
    }
    .form-title {
        margin: 0 0 8px; font-family: 'Bebas Neue', sans-serif !important;
        font-size: 42px;
        font-weight: 400; line-height: 1; letter-spacing: .6px;
        color: var(--charcoal);
    }
    .form-description { margin: 0 0 30px; color: var(--muted); font-size: 13px; line-height: 1.7; }
    .form-group { margin-bottom: 19px; }
    label { display: block; margin-bottom: 8px; font-size: 12px; font-weight: 800; color: #393337; }
    .form-control, select {
        display: block; width: 100%; padding: 13px 14px;
        border: 1px solid var(--line); border-radius: 11px;
        background: #fff; color: var(--charcoal);
        font: 13px 'Open Sans', sans-serif; outline: none; transition: .2s ease;
    }
    .form-control:focus, select:focus { border-color: var(--cherry); box-shadow: 0 0 0 3px rgba(197,46,80,.10); }
    textarea.form-control { min-height: 115px; resize: vertical; }
    input[type="file"].form-control { padding: 9px; }
    .id-display { background: #F8F3F4; color: var(--cherry-dark); font-weight: 800; }
    .current-photo {
        display: block; width: 135px; height: 135px; object-fit: cover;
        border-radius: 14px; border: 1px solid var(--line); margin-top: 10px;
    }
    .form-footer { display: flex; align-items: center; gap: 10px; margin-top: 28px; flex-wrap: wrap; }
    .btn-submit {
        padding: 13px 21px; border: 0; border-radius: 11px;
        background: var(--cherry); color: #fff; font: 800 12px 'Open Sans', sans-serif;
        cursor: pointer; transition: .2s ease;
    }
    .btn-submit:hover { background: var(--cherry-dark); transform: translateY(-1px); }
    .btn-back {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 12px 18px; border: 1px solid var(--line); border-radius: 11px;
        background: #fff; color: var(--charcoal); text-decoration: none;
        font-size: 12px; font-weight: 800;
    }
    .btn-back:hover { border-color: var(--cherry); color: var(--cherry); }
    @media (max-width: 600px) { body { padding: 20px 13px; } .form-title { font-size: 36px; } }
    </style>

</head>

<body>

<div class="container">

    <a href="kelola_menu.php" class="back-link">← Kembali ke Kelola Menu</a>

    <div class="form-card">

        <p class="eyebrow">SEMPAT COFFEE · MENU</p>
        <h1 class="form-title">Tambah Menu Baru</h1>

        <p class="form-description">
            Lengkapi informasi produk yang ingin ditambahkan ke menu SEMPAT Coffee.
        </p>

        <form action="simpan_menu.php" method="post"
              enctype="multipart/form-data">

            <div class="form-group">
                <label for="nama_menu">Nama Menu</label>
                <input
                    type="text"
                    id="nama_menu"
                    name="nama_menu"
                    class="form-control"
                    placeholder="Contoh: Caramel Macchiato"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="kategori">Kategori Menu</label>

                <select name="kategori" id="kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Coffee">Coffee</option>
                    <option value="Non-Coffee">Non-Coffee</option>
                    <option value="Tea">Tea</option>
                    <option value="Snack">Snack</option>
                    <option value="Food">Food</option>
                    <option value="Dessert">Dessert</option>
                    <option value="Signature">Signature</option>
                </select>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    class="form-control"
                    placeholder="Masukkan deskripsi menu"
                ></textarea>
            </div>

            <div class="form-group">
                <label for="harga">Harga (Rp)</label>
                <input
                    type="number"
                    id="harga"
                    name="harga"
                    class="form-control"
                    placeholder="Contoh: 18000"
                    min="0"
                    required
                >
            </div>

            <div class="form-group">
                <label for="stok">Jumlah Stok</label>
                <input
                    type="number"
                    id="stok"
                    name="stok"
                    class="form-control"
                    placeholder="Masukkan jumlah stok"
                    min="0"
                    required
                >
            </div>

            <div class="form-group">
                <label for="status">Status Menu</label>
                <select id="status" name="status"
                        class="form-control" required>
                    <option value="tersedia">Tersedia</option>
                    <option value="habis">Habis</option>
                </select>
            </div>

            <div class="form-group">
                <label for="foto">Foto Menu</label>
                <input
                    type="file"
                    id="foto"
                    name="foto"
                    class="form-control"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >
            </div>

            <div class="form-footer">
                <button type="submit" class="btn-submit">
                    Simpan Menu
                </button>

                <a href="kelola_menu.php" class="btn-back">
                    ← Kembali
                </a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
