
<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';

wajibLogin(['admin']);

// Mengambil data kategori dan menghitung jumlah menu
$query = "
    SELECT
        k.id_kategori,
        k.nama_kategori,
        k.prefix_id,
        k.created_at,
        COUNT(m.id_menu) AS jumlah_menu
    FROM kategori_menu AS k
    LEFT JOIN menu AS m
        ON m.kategori COLLATE utf8mb4_unicode_ci
        = k.nama_kategori COLLATE utf8mb4_unicode_ci
    GROUP BY
        k.id_kategori,
        k.nama_kategori,
        k.prefix_id,
        k.created_at
    ORDER BY k.nama_kategori ASC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Kategori | SEMPAT</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px;
            background: #f8f4ed;
            color: #3e2b20;
            font-family: Arial, sans-serif;
        }

        .wrap {
            max-width: 1000px;
            margin: auto;
        }

        .card {
            padding: 26px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 18px #4c311e12;
        }

        h1 {
            margin-top: 0;
            color: #4a3021;
        }

        .muted {
            color: #927963;
            font-size: 13px;
        }

        a {
            color: #805b43;
            font-weight: 600;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 10px 14px;
            border: none;
            border-radius: 7px;
            background: #805b43;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        .btn:hover {
            background: #684832;
        }

        .btn-danger {
            background: #f2d9d3;
            color: #963f35;
        }

        .btn-danger:hover {
            background: #eac5bd;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 13px;
            border-bottom: 1px solid #eee5dc;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #5a3c2b;
            color: #fff;
        }

        .aksi {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .form-hapus {
            display: inline;
            margin: 0;
        }

        @media (max-width: 650px) {
            body {
                padding: 15px;
            }

            .card {
                padding: 16px;
                overflow-x: auto;
            }

            .top {
                align-items: flex-start;
                flex-direction: column;
            }

            table {
                min-width: 650px;
            }
        }
    </style>
</head>

<body>

    <main class="wrap">

        <div class="top">
            <div>
                <a href="../menu/kelola_menu.php">
                    &larr; Kembali ke Kelola Menu
                </a>

                <h1>Kelola Kategori</h1>

                <p class="muted">
                    Atur kategori produk SEMPAT Coffee.
                </p>
            </div>

            <a class="btn" href="tambah_kategori.php">
                + Tambah Kategori
            </a>
        </div>

        <section class="card">

            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Prefix ID Menu</th>
                        <th>Jumlah Menu</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e($row['nama_kategori']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($row['prefix_id']); ?>
                                </td>

                                <td>
                                    <?= (int) $row['jumlah_menu']; ?> menu
                                </td>

                                <td>
                                    <?= e(date(
                                        'd M Y',
                                        strtotime($row['created_at'])
                                    )); ?>
                                </td>

                                <td>
                                    <div class="aksi">

                                        <a href="edit_kategori.php?id=<?= (int) $row['id_kategori']; ?>">
                                            Edit
                                        </a>

                                        <?php if ((int) $row['jumlah_menu'] === 0): ?>

                                            <form
                                                method="POST"
                                                action="hapus_kategori.php"
                                                class="form-hapus"
                                                onsubmit="return confirm('Hapus kategori ini?')"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="id_kategori"
                                                    value="<?= (int) $row['id_kategori']; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger"
                                                >
                                                    Hapus
                                                </button>
                                            </form>

                                        <?php else: ?>

                                            <span class="muted">
                                                Hapus terkunci
                                            </span>

                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" style="text-align: center;">
                                Belum ada kategori yang tersedia.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </section>

    </main>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
