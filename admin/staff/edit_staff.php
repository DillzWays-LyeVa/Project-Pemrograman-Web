<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';

wajibLogin(['admin']);

function eEditStaff($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$id_user = trim($_GET['id_user'] ?? '');

if ($id_user === '' || strlen($id_user) > 10) {
    header('Location: kelola_staff.php');
    exit;
}

$sql = "
    SELECT id_user, nama, email, no_hp, role
    FROM users
    WHERE id_user = ?
      AND role IN ('admin', 'kasir')
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Gagal menyiapkan query: ' . eEditStaff(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, 's', $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$row) {
    die('Data staff tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Staff | SEMPAT Coffee</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap');
    :root{
      --ink:#242124;--cherry:#C52E50;--ivory:#F5F2EF;--blush:#F3DDE2;
      --white:#FFFCFA;--stone:#D9D5D2;--muted:#82777C;
      --line:#E9E1DE;--shadow:0 14px 38px rgba(36,33,36,.07);
    }
    *{box-sizing:border-box}
    body{margin:0;padding:34px 24px;background:var(--ivory);color:var(--ink);font-family:'Open Sans',sans-serif;font-size:14px}
    .container{width:min(1160px,100%);margin:0 auto}
    h1,h2,h3{font-family:'Bebas Neue',sans-serif!important;font-weight:400!important;letter-spacing:.7px;color:var(--ink);margin-top:0}
    h1{font-size:42px;line-height:1.05;margin-bottom:8px}
    .back,.back-button{display:inline-flex;align-items:center;gap:9px;min-height:42px;padding:0 18px;margin:0 0 25px;border:1.5px solid var(--cherry);border-radius:999px;background:transparent;color:var(--cherry);font:700 12px 'Open Sans',sans-serif;text-decoration:none;transition:.2s}
    .back:hover,.back-button:hover{background:var(--cherry);color:#fff}
    .header{margin:0 0 28px;text-align:left}
    .header:before{content:'SEMPAT COFFEE  /  ADMINISTRATION';display:block;margin-bottom:10px;color:var(--cherry);font-size:10px;font-weight:800;letter-spacing:2px}
    .subtitle{margin:0;color:var(--muted);font-size:13px;line-height:1.7}
    .toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:13px;margin-bottom:18px}
    .search{display:flex;flex:1;max-width:610px;gap:9px}
    .search input{flex:1;min-width:160px}
    .input,.control{display:block;width:100%;min-height:44px;padding:11px 14px;border:1px solid var(--stone);border-radius:10px;background:var(--white);color:var(--ink);font:13px 'Open Sans',sans-serif;outline:none;transition:.2s}
    .input:focus,.control:focus{border-color:var(--cherry);box-shadow:0 0 0 3px rgba(197,46,80,.1)}
    .btn,.submit{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:41px;padding:0 17px;border:1px solid transparent;border-radius:999px;font:700 12px 'Open Sans',sans-serif;text-align:center;text-decoration:none;cursor:pointer;transition:.2s}
    .search-btn,.add,.submit{background:var(--cherry);border-color:var(--cherry);color:white}
    .search-btn:hover,.add:hover,.submit:hover{background:#A92343;border-color:#A92343;transform:translateY(-1px)}
    .reset{background:var(--white);border-color:var(--stone);color:var(--muted)}
    .reset:hover{border-color:var(--cherry);color:var(--cherry)}
    .table-wrap{overflow-x:auto;background:var(--white);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow)}
    table{width:100%;min-width:900px;border-collapse:collapse}
    thead{background:var(--blush);color:var(--ink)}
    th,td{padding:15px 14px;font-size:12px;text-align:left}
    th{color:#68404C;font-weight:800;letter-spacing:.7px;text-transform:uppercase;font-size:10px}
    tbody tr{border-bottom:1px solid var(--line);transition:background .15s}
    tbody tr:last-child{border-bottom:0}
    tbody tr:hover{background:#FFF7F8}
    td{color:#51474A}
    td strong{color:var(--ink)}
    .role{display:inline-flex;padding:6px 11px;border-radius:999px;font-size:10px;font-weight:800}
    .admin{background:#F3DDE2;color:#A32345}
    .kasir{background:#EEE9E6;color:#5F5558}
    .actions{display:flex;gap:7px;white-space:nowrap}
    .edit{background:#FFF6F8;border-color:#EAC5D0;color:var(--cherry)}
    .edit:hover{background:var(--cherry);color:#fff}
    .delete{background:#FFF0F0;border-color:#EBCACA;color:#A83B45}
    .delete:hover{background:#A83B45;color:#fff}
    .empty{padding:32px;color:var(--muted);text-align:center}
    .card,.box{width:100%;max-width:700px;margin:0 auto;padding:34px;background:var(--white);border:1px solid var(--line);border-radius:20px;box-shadow:var(--shadow)}
    .card h1,.box h1{font-size:40px}
    .group{margin-bottom:19px}
    label{display:block;margin-bottom:8px;color:var(--ink);font-size:12px;font-weight:800}
    small,.help{display:block;margin-top:7px;color:var(--muted);font-size:11px}
    .footer{display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-top:27px;padding-top:21px;border-top:1px solid var(--line)}
    .footer .submit,.footer .back-button{height:44px;min-height:44px;margin:0;align-self:center;line-height:1;vertical-align:middle}
    .footer .back-button{display:inline-flex;align-items:center;justify-content:center;padding:0 20px;box-sizing:border-box}
    .footer .submit{box-sizing:border-box}
    .back:not([href="../admin_dashboard.php"]){cursor:pointer}
    .description{margin:0 0 20px;color:var(--muted);font-size:13px;line-height:1.7}
    .icon{display:grid;place-items:center;width:62px;height:62px;margin:0 auto 18px;border-radius:18px;background:var(--blush);color:var(--cherry);font-size:27px;font-weight:800}
    .box{text-align:center;max-width:470px}
    .box h1{margin-bottom:10px}
    .name{padding:15px;margin:0 0 18px;border:1px solid var(--line);border-radius:12px;background:var(--ivory);color:var(--ink);font-weight:800}
    .warning{margin:0 0 24px;color:var(--cherry);font-size:11px;font-weight:700}
    .actions{align-items:center}
    .cancel{background:var(--white);border-color:var(--cherry);color:var(--cherry)}
    .cancel:hover{background:var(--cherry);color:white}
    .error{padding:13px;margin-bottom:20px;border:1px solid #EBCACA;border-radius:11px;background:#FFF0F0;color:#A83B45;font-size:12px;line-height:1.6}
    @media(max-width:700px){
      body{padding:22px 14px}
      .card,.box{padding:24px 19px}
      h1{font-size:36px}
      .header{margin-bottom:22px}
      .toolbar,.search{width:100%}
      .search{max-width:none;flex-wrap:wrap}
      .search .input{flex-basis:100%}
      .search .btn{flex:1}
    }
    </style>
</head>
<body>
    <div class="container">
        <a class="back-button" href="kelola_staff.php">← Kembali ke Kelola Staff</a>
        <div class="card">
            <h1>Edit Staff</h1>
            <p class="subtitle">Perbarui informasi akun staff SEMPAT Coffee.</p>

            <form action="update_staff.php" method="POST">
                <input
                    type="hidden"
                    name="id_user"
                    value="<?= eEditStaff($row['id_user']); ?>"
                >

                <div class="group">
                    <label for="id_user_display">ID User</label>
                    <input
                        class="control"
                        type="text"
                        id="id_user_display"
                        value="<?= eEditStaff($row['id_user']); ?>"
                        readonly
                    >
                </div>

                <div class="group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        class="control"
                        type="text"
                        id="nama"
                        name="nama"
                        maxlength="100"
                        value="<?= eEditStaff($row['nama']); ?>"
                        required
                    >
                </div>

                <div class="group">
                    <label for="email">Email</label>
                    <input
                        class="control"
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        value="<?= eEditStaff($row['email']); ?>"
                        required
                    >
                </div>

                <div class="group">
                    <label for="no_hp">Nomor HP</label>
                    <input
                        class="control"
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        maxlength="20"
                        value="<?= eEditStaff($row['no_hp']); ?>"
                    >
                </div>

                <div class="group">
                    <label for="password">Password Baru</label>
                    <input
                        class="control"
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                    >
                    <small class="help">Kosongkan jika tidak ingin mengubah password.</small>
                </div>

                <div class="group">
                    <label for="role">Role Staff</label>
                    <select class="control" id="role" name="role" required>
                        <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : ''; ?>>
                            Admin
                        </option>
                        <option value="kasir" <?= $row['role'] === 'kasir' ? 'selected' : ''; ?>>
                            Kasir
                        </option>
                    </select>
                </div>

                <div class="footer">
                    <button class="submit" type="submit">Update Staff</button>
                    <a class="back-button" href="kelola_staff.php">Batal</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
