<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

$stmtKategori = mysqli_prepare($conn, "SELECT nama_kategori FROM kategori_menu WHERE aktif = 1 ORDER BY nama_kategori");
mysqli_stmt_execute($stmtKategori);
$resultKategori = mysqli_stmt_get_result($stmtKategori);
$daftarKategori = [];
while ($kategoriRow = mysqli_fetch_assoc($resultKategori)) {
    $daftarKategori[] = $kategoriRow['nama_kategori'];
}
mysqli_stmt_close($stmtKategori);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Menu | SEMPAT Coffee</title>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap');

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px 15px;
            background: #f5eee3;
            color: #38251c;
            font-family: 'DM Sans', sans-serif;
        }

        .container {
            max-width: 700px;
            margin: auto;
        }

        .form-card {
            padding: 35px;
            background: #fffdf9;
            border: 1px solid #e8dbcb;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(56,37,28,.05);
        }

        .form-title {
            margin: 0 0 8px;
            font-family: 'Playfair Display', serif;
            font-size: 28px;
        }

        .form-description {
            margin: 0 0 28px;
            color: #89796d;
        }

        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-control {
            display: block;
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #e8dbcb;
            border-radius: 8px;
            background: white;
            color: #38251c;
            font-family: inherit;
            font-size: 14px;
            outline: none;
        }

        .form-control:focus {
            border-color: #b98555;
            box-shadow: 0 0 0 3px rgba(185,133,85,.12);
        }

        textarea.form-control {
            min-height: 110px;
            resize: vertical;
        }

        input[type="file"].form-control {
            padding: 9px;
        }

        .form-footer {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-top: 25px;
        }

        .btn-submit {
            padding: 13px 22px;
            border: none;
            border-radius: 8px;
            background: #38251c;
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-submit:hover {
            background: #b98555;
        }

        .btn-back {
            color: #654735;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .form-card {
                padding: 22px;
            }

            .form-title {
                font-size: 24px;
            }
        }
        select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d8c7b5;
            border-radius: 8px;
            background-color: #fff;
            color: #3e2b20;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            outline: none;
            cursor: pointer;
        }

        select:focus {
            border-color: #a87950;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="form-card">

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
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
