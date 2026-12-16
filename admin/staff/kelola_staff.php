<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

function eStaff($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT id_user, nama, email, no_hp, role, created_at
    FROM users
    WHERE role IN ('admin', 'kasir')
      AND (
          CAST(id_user AS CHAR) LIKE ?
          OR nama LIKE ?
          OR email LIKE ?
      )
    ORDER BY id_user DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Gagal menyiapkan query: ' . eStaff(mysqli_error($conn)));
}

$keyword = "%{$cari}%";

mysqli_stmt_bind_param($stmt, 'sss', $keyword, $keyword, $keyword);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Staff | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px;
            background: #f8f4ed;
            color: #3e2b20;
            font-family: 'DM Sans', sans-serif;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .back {
            display: inline-block;
            margin-bottom: 24px;
            color: #805b43;
            font-weight: 600;
            text-decoration: none;
        }

        .header {
            margin-bottom: 30px;
            text-align: center;
        }

        h1 {
            margin: 0 0 8px;
            color: #4a3021;
            font-family: 'Playfair Display', serif;
        }

        .subtitle {
            margin: 0;
            color: #927963;
            font-size: 14px;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .search {
            display: flex;
            flex: 1;
            max-width: 520px;
            gap: 8px;
        }

        .search input {
            flex: 1;
            min-width: 150px;
        }

        .input {
            padding: 11px 13px;
            border: 1px solid #d8c7b5;
            border-radius: 8px;
            font: 14px 'DM Sans', sans-serif;
        }

        .btn {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
            border-radius: 7px;
            font: 600 13px 'DM Sans', sans-serif;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        .search-btn {
            background: #805b43;
            color: white;
        }

        .reset {
            background: #e9dfd3;
            color: #5c4030;
        }

        .add {
            background: #a87950;
            color: white;
        }

        .table-wrap {
            overflow-x: auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px #4c311e12;
        }

        table {
            width: 100%;
            min-width: 980px;
            border-collapse: collapse;
        }

        thead {
            background: #5a3c2b;
            color: white;
        }

        th,
        td {
            padding: 14px 12px;
            font-size: 13px;
            text-align: left;
        }

        tbody tr {
            border-bottom: 1px solid #eee5dc;
        }

        tbody tr:hover {
            background: #fcf9f5;
        }

        .role {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .admin {
            background: #e8dff3;
            color: #694b87;
        }

        .kasir {
            background: #e1efdf;
            color: #39713a;
        }

        .actions {
            display: flex;
            gap: 6px;
            white-space: nowrap;
        }

        .edit {
            background: #e8d4b8;
            color: #60442e;
        }

        .delete {
            background: #f2d9d3;
            color: #a33d32;
        }

        .empty {
            padding: 30px;
            color: #927963;
            text-align: center;
        }

        @media (max-width: 600px) {
            body {
                padding: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="../admin_dashboard.php" class="back">← Kembali ke Dashboard</a>

        <div class="header">
            <h1>Kelola Staff</h1>
            <p class="subtitle">Atur dan kelola akun staff SEMPAT Coffee.</p>
        </div>

        <div class="toolbar">
            <form method="GET" class="search">
                <input
                    class="input"
                    type="text"
                    name="cari"
                    placeholder="Cari ID, nama, atau email staff..."
                    value="<?= eStaff($cari); ?>"
                >
                <button class="btn search-btn" type="submit">Cari</button>
                <a class="btn reset" href="kelola_staff.php">Reset</a>
            </form>

            <a class="btn add" href="tambah_staff.php">+ Tambah Staff</a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>No. HP</th>
                        <th>Role</th>
                        <th>Bergabung Sejak</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><strong><?= eStaff($row['id_user']); ?></strong></td>
                                <td><?= eStaff($row['nama']); ?></td>
                                <td><?= eStaff($row['email']); ?></td>
                                <td><?= eStaff($row['no_hp'] ?: '-'); ?></td>
                                <td>
                                    <span class="role <?= $row['role'] === 'admin' ? 'admin' : 'kasir'; ?>">
                                        <?= ucfirst(eStaff($row['role'])); ?>
                                    </span>
                                </td>
                                <td><?= !empty($row['created_at']) ? eStaff(date('d M Y', strtotime($row['created_at']))) : '-'; ?></td>
                                <td>
                                    <div class="actions">
                                        <a
                                            class="btn edit"
                                            href="edit_staff.php?id_user=<?= rawurlencode((string) $row['id_user']); ?>"
                                        >Edit</a>

                                        <a
                                            class="btn delete"
                                            href="hapus_staff.php?id_user=<?= rawurlencode((string) $row['id_user']); ?>"
                                        >Hapus</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada data staff yang ditemukan.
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
