<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';

// Membatasi akses hanya untuk admin (atau ['kasir', 'admin'] jika digabung)
wajibLogin(['admin']); 
?>
<!-- Di bagian <head> -->
<link rel="stylesheet" href="../css/style.css">


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Kasir & Admin - Kopken Coffee</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <div class="admin-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <h2>☕ KOPKEN PANEL</h2>
            <a href="#" class="active">Dashboard & Antrean</a>
            <a href="#">Kelola Menu & Stok</a>
            <a href="#">Laporan Pemasukan</a>
            <a href="#">Catat Pengeluaran</a>
            <a href="#">Keluhan Pelanggan (1)</a>
            <a href="logout.php" style="margin-top: 30px; color: #FFCDD2;">Logout</a>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="admin-main">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>Dashboard & Antrean Pesanan</h2>
                <button class="btn btn-primary">+ Input Pesanan Walk-in</button>
            </div>

            <!-- RINGKASAN HARIAN -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Pesanan Hari Ini</h3>
                    <p>42 Transaksi</p>
                </div>
                <div class="stat-card">
                    <h3>Total Pemasukan</h3>
                    <p>Rp 1.450.000</p>
                </div>
                <div class="stat-card">
                    <h3>Antrean Aktif</h3>
                    <p>3 Pesanan</p>
                </div>
            </div>

            <!-- TABEL ANTREAN PESANAN -->
            <h3 style="margin-bottom: 12px;">Antrean Pesanan Masuk</h3>
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pemesan & Tipe</th>
                        <th>Detail Item</th>
                        <th>Total & Metode</th>
                        <th>Verifikasi Bayar</th>
                        <th>Progres Barista</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>#KPK-014</strong></td>
                        <td>Budi<br><small>Dine-in (Meja A12)</small></td>
                        <td>1x Kopi Susu (L) - Less Sugar<br>1x Butter Croissant</td>
                        <td>Rp 36.000<br><small>Transfer (<a href="#" style="color: blue;">Lihat Bukti</a>)</small></td>
                        <td>
                            <button class="btn" style="background: var(--success); color: #fff; padding: 6px 10px;">Terima</button>
                            <button class="btn" style="background: var(--danger); color: #fff; padding: 6px 10px;">Tolak</button>
                        </td>
                        <td>
                            <select class="form-control" style="padding: 6px;">
                                <option>Menunggu Verifikasi</option>
                                <option>Diproses</option>
                                <option>Siap Diambil</option>
                                <option>Selesai</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>#KPK-013</strong></td>
                        <td>Siti<br><small>Pickup</small></td>
                        <td>2x Iced Americano (R)</td>
                        <td>Rp 30.000<br><small>Bayar di Kasir (Tunai)</small></td>
                        <td>
                            <button class="btn btn-dark" style="padding: 6px 10px;">Terima Tunai</button>
                        </td>
                        <td>
                            <select class="form-control" style="padding: 6px;">
                                <option>Menunggu Bayar</option>
                                <option selected>Diproses</option>
                                <option>Siap Diambil</option>
                                <option>Selesai</option>
                            </select>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- KONTROL CEPAT STOK MENU -->
            <h3 style="margin: 28px 0 12px;">Kontrol Cepat Ketersediaan Menu</h3>
            <table>
                <thead>
                    <tr>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga Dasar</th>
                        <th>Status Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Es Kopi Susu Gula Aren</td>
                        <td>Kopi Susu</td>
                        <td>Rp 18.000</td>
                        <td><span style="color: var(--success); font-weight: bold;">● Tersedia</span> (Ubah ke Habis)</td>
                    </tr>
                    <tr>
                        <td>Butter Croissant</td>
                        <td>Snack</td>
                        <td>Rp 15.000</td>
                        <td><span style="color: var(--danger); font-weight: bold;">● Habis</span> (Ubah ke Tersedia)</td>
                    </tr>
                </tbody>
            </table>
        </main>
    </div>

</body>
</html>