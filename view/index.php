<?php
include '../config/koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kopken Coffee - Beranda</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="container nav-wrapper">
            <a href="index.php" class="logo">☕ Sempat Coffee</a>
            <ul class="nav-links">
                <li><a href="index.php" class="active">Beranda</a></li>
                <li><a href="menu.php">Katalog Menu</a></li>
                <li><a href="checkout.php">Keranjang (2)</a></li>
                <li><a href="login.php" class="btn btn-dark">Login</a></li>
            </ul>
        </div>
    </nav>

    <main class="container">
        <!-- HERO BANNER -->
        <section class="hero">
            <div>
                <h1>Segarnya Kopi Susu Gula Aren Setiap Hari</h1>
                <p>Pesan sekarang dari meja (Dine-in) atau ambil langsung tanpa antre (Pickup).</p>
                <a href="menu.php" class="btn btn-primary">Pesan Sekarang &rarr;</a>
            </div>
        </section>

        <!-- BEST SELLER -->
        <h2 class="section-title">Menu Best Seller</h2>
        <div class="menu-grid">
            <!-- Item 1 -->
            <div class="menu-card">
                <img src="https://via.placeholder.com/300x200?text=Kopi+Susu+Aren" alt="Kopi Susu" class="menu-img">
                <div class="menu-body">
                    <div class="menu-title">Kopi Kenangan Mantan</div>
                    <p class="menu-desc">Perpaduan espresso pilihan, susu segar, dan gula aren asli.</p>
                    <div class="menu-footer">
                        <span class="price">Rp 18.000</span>
                        <a href="menu.php" class="btn btn-primary">+ Tambah</a>
                    </div>
                </div>
            </div>

            <!-- Item 2 -->
            <div class="menu-card">
                <img src="https://via.placeholder.com/300x200?text=Matcha+Latte" alt="Matcha Latte" class="menu-img">
                <div class="menu-body">
                    <div class="menu-title">Iced Matcha Latte</div>
                    <p class="menu-desc">Bubuk matcha autentik Jepang dengan susu creamy.</p>
                    <div class="menu-footer">
                        <span class="price">Rp 22.000</span>
                        <a href="menu.php" class="btn btn-primary">+ Tambah</a>
                    </div>
                </div>
            </div>

            <!-- Item 3 (Stok Habis) -->
            <div class="menu-card">
                <span class="badge-habis">HABIS</span>
                <img src="https://via.placeholder.com/300x200?text=Butter+Croissant" alt="Croissant" class="menu-img">
                <div class="menu-body">
                    <div class="menu-title">Butter Croissant</div>
                    <p class="menu-desc">Pastry renyah hangat dengan aroma mentega premium.</p>
                    <div class="menu-footer">
                        <span class="price">Rp 15.000</span>
                        <button class="btn btn-disabled" disabled>Stok Habis</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER INFORMASI GERAI -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <h3>☕ KOPKEN COFFEE</h3>
                    <p>Nikmati kopi berkualitas kapan saja dengan layanan cepat.</p>
                </div>
                <div>
                    <h4>Lokasi Gerai</h4>
                    <p>📍 Jl. Jend. Sudirman No. 123, Palembang</p>
                </div>
                <div>
                    <h4>Jam Operasional</h4>
                    <p>🕒 Senin – Minggu: 07.00 – 22.00 WIB</p>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; 2026 Kopken Coffee Shop. Tugas Akhir Pemrograman Dasar Web.
            </div>
        </div>
    </footer>

</body>
</html>