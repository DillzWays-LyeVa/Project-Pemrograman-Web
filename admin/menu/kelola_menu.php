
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
$stmtDaftarKategori = mysqli_prepare($conn, "SELECT nama_kategori FROM kategori_menu WHERE aktif = 1 ORDER BY nama_kategori");
mysqli_stmt_execute($stmtDaftarKategori);
$resultDaftarKategori = mysqli_stmt_get_result($stmtDaftarKategori);
$daftarKategori = [];
while ($kategoriRow = mysqli_fetch_assoc($resultDaftarKategori)) {
    $daftarKategori[] = $kategoriRow['nama_kategori'];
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

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f8f4ed;
            color: #3e2b20;
            padding: 35px;
        }

        .container {
            max-width: 1250px;
            margin: auto;
        }

        .back-link {
            display: inline-block;
            color: #805b43;
            text-decoration: none;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            color: #4a3021;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .title {
            font-family: 'Playfair Display', serif;
            font-size: 34px;
            color: #4a3021;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #927963;
            font-size: 14px;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .search-form {
            display: flex;
            gap: 8px;
            flex: 1;
            max-width: 450px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 11px 14px;
            border: 1px solid #d8c7b5;
            border-radius: 8px;
            outline: none;
            font-family: inherit;
            background: #fff;
        }

        .search-form input:focus {
            border-color: #a87950;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
        }

        .btn-search {
            background: #805b43;
            color: white;
        }

        .btn-reset {
            background: #e9dfd3;
            color: #5c4030;
        }

        .btn-add {
            background: #a87950;
            color: white;
        }

        .btn-edit {
            background: #e8d4b8;
            color: #60442e;
        }

        .btn-delete {
            background: #f2d9d3;
            color: #a33d32;
        }

        .btn:hover {
            opacity: 0.85;
        }

        .category-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 22px;
        }
        .category-btn {
            display: inline-block;
            padding: 9px 14px;
            border: 1px solid #d8c7b5;
            border-radius: 20px;
            color: #654735;
            background: #fff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
        }
        .category-btn.active {
            background: #5a3c2b;
            border-color: #5a3c2b;
            color: #fff;
        }
        .category-btn.manage-category {
            background: #f1e5d6;
            border-color: #b98555;
            color: #5a3c2b;
        }

        .table-container {
            background: white;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 4px 15px rgba(76, 49, 30, 0.07);
        }

        table {
            width: 100%;
            min-width: 1100px;
            border-collapse: collapse;
        }

        thead {
            background: #5a3c2b;
            color: white;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            font-size: 13px;
            vertical-align: middle;
        }

        th {
            font-weight: 600;
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid #eee5dc;
        }

        tbody tr:hover {
            background: #fcf9f5;
        }

        .foto-menu {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
        }

        .deskripsi {
            max-width: 200px;
            line-height: 1.5;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .tersedia {
            background: #e1efdf;
            color: #39713a;
        }

        .habis {
            background: #f5dfdc;
            color: #a33d32;
        }

        .actions {
            display: flex;
            gap: 6px;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #927963;
        }

        @media (max-width: 600px) {
            body {
                padding: 18px;
            }

            .title {
                font-size: 28px;
            }

            .search-form {
                max-width: 100%;
            }
        }

    </style>
</head>

<body>

<div class="container">

    <a href="../admin_dashboard.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <div class="header">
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
        <a href="tambah_menu.php" class="btn">+ Tambah Menu</a>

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

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
