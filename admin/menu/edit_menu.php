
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


// Mengambil ID menu dari URL.
$id_menu = trim($_GET['id_menu'] ?? '');

if (
    $id_menu === '' ||
    strlen($id_menu) > 10 ||
    !preg_match('/^[A-Z]{2}-[0-9]+$/', $id_menu)
) {
    header("Location: kelola_menu.php");
    exit;
}

// Mengambil data menu.
$sql = "SELECT * FROM menu WHERE id_menu = ?";
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $id_menu);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$row) {
    die("Data menu tidak ditemukan.");
}

// Fungsi mengamankan output.
function eEditMenu($data) {
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu | SEMPAT Coffee</title>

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

        .id-display {
            background: #f5eee3;
            font-weight: 700;
            color: #805b43;
        }

        .current-photo {
            display: block;
            width: 130px;
            height: 130px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #e8dbcb;
            margin-top: 10px;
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
    </style>
</head>

<body>

<div class="container">

    <div class="form-card">

        <h1 class="form-title">Edit Menu</h1>

        <p class="form-description">
            Perbarui informasi menu SEMPAT Coffee.
        </p>

        <form action="update_menu.php" method="POST"
              enctype="multipart/form-data">

            <!-- ID menu dipertahankan sebagai teks -->
            <input
                type="hidden"
                name="id_menu"
                value="<?= eEditMenu($row['id_menu']); ?>"
            >

            <div class="form-group">
                <label>ID Menu</label>
                <input
                    type="text"
                    class="form-control id-display"
                    value="<?= eEditMenu($row['id_menu']); ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label for="nama_menu">Nama Menu</label>
                <input
                    type="text"
                    id="nama_menu"
                    name="nama_menu"
                    class="form-control"
                    value="<?= eEditMenu($row['nama_menu']); ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="kategori">Kategori</label>

                <select
                    name="kategori"
                    id="kategori"
                    class="form-control"
                    required
                >
                    <option value="">-- Pilih Kategori --</option>

                    <?php
                    $kategoriMenu = [
                        'Coffee',
                        'Non-Coffee',
                        'Tea',
                        'Snack',
                        'Food',
                        'Dessert',
                        'Signature'
                    ];

                    foreach ($kategoriMenu as $kategori):
                    ?>

                        <option
                            value="<?= eEditMenu($kategori); ?>"
                            <?= $row['kategori'] === $kategori ? 'selected' : ''; ?>
                        >
                            <?= eEditMenu($kategori); ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    class="form-control"
                ><?= eEditMenu($row['deskripsi']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="harga">Harga (Rp)</label>
                <input
                    type="number"
                    id="harga"
                    name="harga"
                    class="form-control"
                    value="<?= (int) $row['harga']; ?>"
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
                    value="<?= (int) $row['stok']; ?>"
                    min="0"
                    required
                >
            </div>

            <div class="form-group">
                <label for="status">Status Menu</label>

                <select
                    id="status"
                    name="status"
                    class="form-control"
                    required
                >
                    <option value="tersedia"
                        <?= $row['status'] === 'tersedia' ? 'selected' : ''; ?>>
                        Tersedia
                    </option>

                    <option value="habis"
                        <?= $row['status'] === 'habis' ? 'selected' : ''; ?>>
                        Habis
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>Foto Saat Ini</label>

                <?php if (!empty($row['foto'])): ?>
                    <img
                        src="../../assets/image/<?= rawurlencode($row['foto']); ?>"
                        class="current-photo"
                        alt="<?= eEditMenu($row['nama_menu']); ?>"
                    >
                <?php else: ?>
                    <p>Belum ada foto menu.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="foto">Ganti Foto (Opsional)</label>
                <input
                    type="file"
                    id="foto"
                    name="foto"
                    class="form-control"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>

            <div class="form-footer">
                <button type="submit" class="btn-submit">
                    Update Menu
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
