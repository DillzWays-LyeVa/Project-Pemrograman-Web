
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>Edit Menu | SEMPAT Coffee</title>

    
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
                    ← Kembali
                </a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
