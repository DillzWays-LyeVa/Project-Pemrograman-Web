<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

// Fungsi untuk mengamankan output
function eMenu($data) {
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}

// Fungsi format rupiah
function rupiahMenu($angka) {
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

// Pencarian menu
$cari = trim($_GET['cari'] ?? '');
$filterKategori = trim($_GET['kategori'] ?? '');
$stmtDaftarKategori = mysqli_prepare(
    $conn,
    "SELECT DISTINCT kategori
     FROM menu
     WHERE aktif = 1
     ORDER BY kategori ASC"
);
mysqli_stmt_execute($stmtDaftarKategori);
$resultDaftarKategori = mysqli_stmt_get_result($stmtDaftarKategori);
$daftarKategori = [];
while ($kategoriRow = mysqli_fetch_assoc($resultDaftarKategori)) {
    $daftarKategori[] = $kategoriRow['kategori'];
}
mysqli_stmt_close($stmtDaftarKategori);

$sql = "SELECT * FROM menu
        WHERE (nama_menu LIKE ? OR kategori LIKE ?)
        AND (? = '' OR kategori = ?)
        ORDER BY id_menu DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

$keyword = "%$cari%";

mysqli_stmt_bind_param($stmt, "ssss", $keyword, $keyword, $filterKategori, $filterKategori);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Menghitung total seluruh menu
$queryTotal = mysqli_query($conn, "SELECT COUNT(*) AS total FROM menu");
$dataTotal = mysqli_fetch_assoc($queryTotal);

$totalMenu = $dataTotal['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    
    <style>
    :root {
        --cherry: #C52E50;
        --cherry-dark: #A92342;
        --charcoal: #242124;
        --ivory: #F5F2EF;
        --white: #FFFCFA;
        --blush: #F3DDE2;
        --muted: #81777A;
        --line: #E9E1E2;
        --shadow: 0 10px 30px rgba(36, 33, 36, .06);
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: 'Open Sans', sans-serif;
        background: var(--ivory);
        color: var(--charcoal);
        padding: 34px;
    }
    .container { max-width: 1320px; margin: 0 auto; }
    .back-link {
        display: inline-flex; align-items: center; gap: 9px;
        margin-bottom: 26px; padding: 10px 15px;
        border: 1px solid var(--line); border-radius: 999px;
        background: var(--white); color: var(--charcoal);
        text-decoration: none; font-size: 13px; font-weight: 700;
        transition: .2s ease;
    }
    .back-link:hover { color: var(--cherry); border-color: var(--cherry); transform: translateX(-2px); }
    .header { text-align: left; margin-bottom: 30px; }
    .eyebrow {
        color: var(--cherry); font-size: 11px; font-weight: 800;
        letter-spacing: 2.2px; text-transform: uppercase; margin-bottom: 7px;
    }
    .title {
        font-family: 'Bebas Neue', sans-serif; font-size: clamp(38px, 5vw, 54px);
        line-height: .98; letter-spacing: .7px; color: var(--charcoal); margin-bottom: 9px;
    }
    .subtitle { color: var(--muted); font-size: 13px; line-height: 1.7; }
    .toolbar {
        display: flex; justify-content: space-between; align-items: center;
        gap: 16px; flex-wrap: wrap; margin-bottom: 18px;
        padding: 18px; background: var(--white); border: 1px solid var(--line);
        border-radius: 18px; box-shadow: var(--shadow);
    }
    .search-form { display: flex; gap: 9px; flex: 1; max-width: 650px; }
    .search-form input {
        flex: 1; min-width: 180px; padding: 12px 15px;
        border: 1px solid var(--line); border-radius: 11px; outline: none;
        font: 13px 'Open Sans', sans-serif; background: #fff; color: var(--charcoal);
    }
    .search-form input:focus, .form-control:focus, select:focus {
        border-color: var(--cherry); box-shadow: 0 0 0 3px rgba(197,46,80,.10);
    }
    .menu-action { display: flex; align-items: center; gap: 16px; }
    .total-menu { color: var(--muted); font-size: 12px; white-space: nowrap; }
    .total-menu strong { color: var(--charcoal); font-size: 16px; }
    .btn {
        display: inline-flex; justify-content: center; align-items: center; gap: 7px;
        padding: 11px 16px; border: 0; border-radius: 10px;
        text-decoration: none; font: 700 12px 'Open Sans', sans-serif;
        cursor: pointer; text-align: center; transition: .2s ease;
    }
    .btn:hover { transform: translateY(-1px); filter: brightness(.97); }
    .btn-search, .btn-add { background: var(--cherry); color: #fff; }
    .btn-reset { background: var(--blush); color: var(--cherry-dark); }
    .btn-edit { background: #F7E8EC; color: var(--cherry-dark); }
    .btn-delete { background: #FCE8E8; color: #A83242; }
    .category-filter { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 20px; }
    .category-btn {
        display: inline-flex; align-items: center; padding: 9px 14px;
        border: 1px solid #E5DADD; border-radius: 999px; background: var(--white);
        color: #5E5559; text-decoration: none; font-size: 11px; font-weight: 700;
        transition: .2s ease;
    }
    .category-btn:hover { border-color: var(--cherry); color: var(--cherry); }
    .category-btn.active { background: var(--charcoal); border-color: var(--charcoal); color: #fff; }
    .category-btn.manage-category { background: var(--blush); border-color: #E9C6D0; color: var(--cherry-dark); }
    .table-container {
        background: var(--white); border: 1px solid var(--line); border-radius: 18px;
        overflow: hidden; box-shadow: var(--shadow);
    }
    .table-scroll { overflow-x: auto; }
    table { width: 100%; min-width: 1100px; border-collapse: collapse; }
    thead { background: var(--charcoal); color: #fff; }
    th, td { padding: 15px 13px; text-align: left; font-size: 12px; vertical-align: middle; }
    th { font-size: 10px; font-weight: 800; letter-spacing: .8px; text-transform: uppercase; white-space: nowrap; }
    tbody tr { border-bottom: 1px solid var(--line); }
    tbody tr:last-child { border-bottom: 0; }
    tbody tr:hover { background: #FFF7F8; }
    .foto-menu { width: 62px; height: 62px; object-fit: cover; border-radius: 12px; border: 1px solid var(--line); }
    .deskripsi { max-width: 220px; line-height: 1.6; color: #70666A; }
    .status { display: inline-block; padding: 6px 11px; border-radius: 999px; font-size: 10px; font-weight: 800; }
    .tersedia { background: #E4F2E9; color: #35734A; }
    .habis { background: var(--blush); color: var(--cherry-dark); }
    .actions { display: flex; gap: 7px; white-space: nowrap; }
    .empty { text-align: center; padding: 38px; color: var(--muted); }
    @media (max-width: 700px) {
        body { padding: 18px 13px; }
        .toolbar { padding: 14px; }
        .search-form { max-width: 100%; flex-wrap: wrap; }
        .search-form input { flex-basis: 100%; }
        .menu-action { width: 100%; justify-content: space-between; }
        .title { font-size: 42px; }
    }
    </style>

</head>

<body>

<div class="container">

    <a href="../admin_dashboard.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <div class="header">
        <p class="eyebrow">SEMPAT COFFEE · ADMIN</p>
        <h1 class="title">Kelola Menu</h1>
        <p class="subtitle">
            Atur dan kelola daftar menu SEMPAT Coffee.
        </p>
    </div>

    <div class="toolbar">

        <form action="" method="GET" class="search-form">
            <input
                type="text"
                name="cari"
                placeholder="Cari nama menu atau kategori..."
                value="<?= eMenu($cari); ?>"
            >

            <button type="submit" class="btn btn-search">
                Cari
            </button>

            <a href="kelola_menu.php" class="btn btn-reset">
                Reset
            </a>
        </form>

    <div class="menu-action">
        <a href="tambah_menu.php" class="btn btn-add">+ Tambah Menu</a>

        <p class="total-menu">
            Total Menu : <strong><?= number_format($totalMenu, 0, ',', '.'); ?></strong>
        </p>
    </div>

    </div>

    <div class="category-filter">
        <a class="category-btn <?= $filterKategori === '' ? 'active' : ''; ?>" href="kelola_menu.php">Semua</a>
        <?php foreach ($daftarKategori as $namaKategori): ?>
            <a class="category-btn <?= $filterKategori === $namaKategori ? 'active' : ''; ?>"
               href="?kategori=<?= rawurlencode($namaKategori); ?>&cari=<?= rawurlencode($cari); ?>">
                <?= eMenu($namaKategori); ?>
            </a>
        <?php endforeach; ?>
        <a class="category-btn manage-category" href="../kategori/kelola_kategori.php">+ Kelola Kategori</a>
    </div>

    <div class="table-container">
      <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Foto</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Deskripsi</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($result) > 0): ?>

                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($row['id_menu'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        </td>

                        <td>
                            <?php if (!empty($row['foto'])): ?>
                                <img
                                    src="../../assets/image/<?= rawurlencode($row['foto']); ?>"
                                    alt="<?= eMenu($row['nama_menu']); ?>"
                                    class="foto-menu"
                                >
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <strong><?= eMenu($row['nama_menu']); ?></strong>
                        </td>

                        <td><?= eMenu($row['kategori']); ?></td>

                        <td class="deskripsi">
                            <?= !empty($row['deskripsi'])
                                ? eMenu($row['deskripsi'])
                                : '-'; ?>
                        </td>

                        <td><?= rupiahMenu($row['harga']); ?></td>

                        <td><?= (int) $row['stok']; ?></td>

                        <td>
                            <?php if ($row['status'] === 'tersedia'): ?>
                                <span class="status tersedia">Tersedia</span>
                            <?php else: ?>
                                <span class="status habis">Habis</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div class="actions">
                                <a
                                    href="edit_menu.php?id_menu=<?=rawurlencode($row['id_menu']); ?>"
                                    class="btn btn-edit"
                                >
                                    Edit
                                </a>

                                <a
                                    href="hapus_menu.php?id_menu=<?=rawurlencode($row['id_menu']); ?>"
                                    class="btn btn-delete"
                                >
                                    Hapus
                                </a>
                            </div>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" class="empty">
                        <?php if ($cari !== ''): ?>
                            Menu dengan kata kunci
                            "<?= eMenu($cari); ?>" tidak ditemukan.
                        <?php else: ?>
                            Belum ada data menu.
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
      </div>
    </div>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
