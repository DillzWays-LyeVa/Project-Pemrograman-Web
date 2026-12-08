<?php
require '../../config/cek_akses.php';

wajibLogin(['admin']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Staff | SEMPAT Coffee</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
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

        .card {
            padding: 35px;
            background: #fffdf9;
            border: 1px solid #e8dbcb;
            border-radius: 15px;
            box-shadow: 0 5px 20px #38251c0d;
        }

        h1 {
            margin: 0 0 8px;
            font: 700 28px 'Playfair Display', serif;
        }

        .subtitle {
            margin: 0 0 28px;
            color: #89796d;
        }

        .group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .control {
            display: block;
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #e8dbcb;
            border-radius: 8px;
            background: white;
            color: #38251c;
            font: 14px 'DM Sans', sans-serif;
            outline: none;
        }

        .control:focus {
            border-color: #b98555;
        }

        small {
            display: block;
            margin-top: 7px;
            color: #927963;
        }

        .footer {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-top: 25px;
        }

        .submit {
            padding: 13px 22px;
            border: 0;
            border-radius: 8px;
            background: #38251c;
            color: white;
            font: 600 14px 'DM Sans', sans-serif;
            cursor: pointer;
        }

        .back {
            color: #654735;
            font-weight: 600;
            text-decoration: none;
        }

        @media (max-width: 600px) {
            .card {
                padding: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Tambah Staff</h1>
            <p class="subtitle">Daftarkan akun staff baru SEMPAT Coffee.</p>

            <form action="simpan_staff.php" method="POST">
                <div class="group">
                    <label for="nama">Nama Lengkap</label>
                    <input
                        class="control"
                        type="text"
                        id="nama"
                        name="nama"
                        maxlength="100"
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
                    >
                </div>

                <div class="group">
                    <label for="password">Password</label>
                    <input
                        class="control"
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        required
                    >
                    <small>Password minimal 8 karakter.</small>
                </div>

                <div class="group">
                    <label for="role">Role Staff</label>
                    <select class="control" id="role" name="role" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="admin">Admin</option>
                        <option value="kasir">Kasir</option>
                    </select>
                </div>

                <div class="footer">
                    <button class="submit" type="submit">Simpan Staff</button>
                    <a class="back" href="kelola_staff.php">Batal</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
