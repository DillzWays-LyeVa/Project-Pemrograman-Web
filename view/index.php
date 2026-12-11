<?php
include '../config/koneksi.php';

$bestSeller = [
    [
        'nama' => 'Kopi Kenangan Mantan',
        'deskripsi' => 'Espresso, susu segar, dan gula aren dengan perpaduan rasa yang istimewa.',
        'harga' => 18000,
        'foto' => 'kopikenangan.jpg',
        'label' => 'BEST SELLER'
    ],
    [
        'nama' => 'Signature Coffee',
        'deskripsi' => 'Racikan kopi khas SEMPAT untuk menemani waktu santaimu.',
        'harga' => 20000,
        'foto' => 'kopikenangan1.jpg',
        'label' => 'OUR FAVORITE'
    ],
    [
        'nama' => 'Caramel Coffee',
        'deskripsi' => 'Kopi dengan sentuhan karamel yang lembut dan nikmat.',
        'harga' => 22000,
        'foto' => 'kopikenangan2.jpg',
        'label' => 'RECOMMENDED'
    ]
];

function hargaHome($harga) {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>SEMPAT Coffee — Sejenak Melepas Penat</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../css/style.css">

<style>
:root {
    --cream: #f3e9dc;
    --paper: #fcf8f2;
    --brown: #493329;
    --dark: #30211c;
    --caramel: #b97852;
    --muted: #88766a;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--cream);
    color: var(--brown);
    font-family: 'DM Sans', sans-serif;
}

a {
    text-decoration: none;
}

.sem-container {
    width: min(1180px, 90%);
    margin: auto;
}

/* NAVBAR */

.sem-nav {
    padding: 22px 0;
    background: var(--cream);
}

.sem-nav-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.sem-logo {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 2px;
    color: var(--brown);
}

.sem-logo span {
    color: var(--caramel);
}

.sem-nav-links {
    display: flex;
    align-items: center;
    gap: 32px;
}

.sem-nav-links a {
    color: var(--brown);
    font-size: 13px;
    font-weight: 600;
}

.sem-nav-links a:hover,
.sem-nav-links a.active {
    color: var(--caramel);
}

.sem-nav-links .nav-login {
    padding: 11px 22px;
    background: var(--brown);
    color: white;
    border-radius: 3px;
}

/* HERO */

.sem-hero {
    min-height: 510px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: var(--paper);
    margin-top: 18px;
}

.sem-hero-content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    padding: 65px 10%;
}

.sem-overline {
    color: var(--caramel);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 3px;
}

.sem-hero h1 {
    max-width: 490px;
    margin: 22px 0;
    color: var(--dark);
    font-family: 'Playfair Display', serif;
    font-size: clamp(42px, 5vw, 66px);
    line-height: 1.12;
    font-weight: 500;
}

.sem-hero h1 em {
    color: var(--caramel);
    font-weight: 500;
}

.sem-hero-content p {
    max-width: 400px;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.9;
    margin: 0 0 30px;
}

.sem-button {
    display: inline-block;
    padding: 15px 25px;
    background: var(--brown);
    color: white;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    transition: .2s;
}

.sem-button:hover {
    background: var(--caramel);
}

.sem-hero-image {
    min-height: 510px;
    overflow: hidden;
    background: #e1d0bd;
}

.sem-hero-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* INTRO STRIP */

.sem-intro {
    padding: 38px 10px;
    text-align: center;
    border-bottom: 1px solid #dfd0c1;
}

.sem-intro p {
    margin: 0;
    color: var(--brown);
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    font-style: italic;
}

/* SECTION */

.sem-section {
    padding: 90px 0;
}

.sem-section-heading {
    text-align: center;
    margin-bottom: 42px;
}

.sem-section-heading span {
    color: var(--caramel);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 3px;
}

.sem-section-heading h2 {
    margin: 12px 0;
    font-family: 'Playfair Display', serif;
    color: var(--dark);
    font-size: 39px;
    font-weight: 500;
}

.sem-section-heading p {
    color: var(--muted);
    font-size: 13px;
}

/* PRODUCTS */

.sem-products {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

.sem-product {
    background: var(--paper);
}

.sem-product-image {
    height: 310px;
    position: relative;
    overflow: hidden;
    background: #e5d8ca;
}

.sem-product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .5s ease;
}

.sem-product:hover .sem-product-image img {
    transform: scale(1.06);
}

.sem-product-label {
    position: absolute;
    top: 15px;
    left: 15px;
    background: var(--paper);
    padding: 8px 11px;
    color: var(--brown);
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 1px;
}

.sem-product-body {
    padding: 22px;
}

.sem-product-body h3 {
    margin: 0 0 9px;
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    font-weight: 600;
    color: var(--dark);
}

.sem-product-body p {
    min-height: 57px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.8;
}

.sem-product-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding-top: 14px;
    border-top: 1px solid #e8ddd1;
}

.sem-price {
    color: var(--caramel);
    font-size: 15px;
    font-weight: 700;
}

.sem-product-bottom a {
    color: var(--brown);
    font-size: 11px;
    font-weight: 700;
    border-bottom: 1px solid var(--caramel);
    padding-bottom: 4px;
}

/* BRAND STORY */

.sem-story {
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    gap: 65px;
    align-items: center;
    background: var(--paper);
    padding: 35px;
}

.sem-story-image {
    height: 420px;
    overflow: hidden;
}

.sem-story-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sem-story-content {
    padding: 25px;
}

.sem-story-content h2 {
    font-family: 'Playfair Display', serif;
    font-size: 43px;
    font-weight: 500;
    line-height: 1.2;
    color: var(--dark);
    margin: 18px 0;
}

.sem-story-content p {
    color: var(--muted);
    font-size: 13px;
    line-height: 2;
}

.sem-signature {
    margin-top: 25px;
    color: var(--caramel);
    font-family: 'Playfair Display', serif;
    font-style: italic;
    font-size: 22px;
}

/* VALUES */

.sem-values {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    border-top: 1px solid #ddcbbb;
    border-bottom: 1px solid #ddcbbb;
}

.sem-value {
    padding: 35px 25px;
    text-align: center;
}

.sem-value + .sem-value {
    border-left: 1px solid #ddcbbb;
}

.sem-value-icon {
    font-size: 27px;
    margin-bottom: 15px;
}

.sem-value h3 {
    font-family: 'Playfair Display', serif;
    font-size: 20px;
    color: var(--dark);
}

.sem-value p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.8;
}

/* CTA */

.sem-cta {
    padding: 85px 20px;
    text-align: center;
    background: var(--brown);
    color: white;
}

.sem-cta span {
    color: #d8a17e;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 3px;
}

.sem-cta h2 {
    margin: 17px 0;
    color: white;
    font-family: 'Playfair Display', serif;
    font-size: clamp(32px, 4vw, 47px);
    font-weight: 500;
}

.sem-cta p {
    color: #dfd0c4;
    font-size: 13px;
    margin-bottom: 28px;
}

.sem-cta a {
    display: inline-block;
    padding: 14px 25px;
    background: var(--caramel);
    color: white;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}

/* FOOTER */

.sem-footer {
    padding: 55px 0 20px;
    background: var(--dark);
    color: white;
}

.sem-footer-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr 1fr;
    gap: 40px;
    margin-bottom: 35px;
}

.sem-footer h3 {
    font-family: 'Playfair Display', serif;
    font-size: 25px;
}

.sem-footer h4 {
    font-size: 13px;
}

.sem-footer p {
    color: #cbb9aa;
    font-size: 12px;
    line-height: 1.9;
}

.sem-footer-bottom {
    padding-top: 20px;
    border-top: 1px solid #58443a;
    text-align: center;
    color: #bba99b;
    font-size: 11px;
}

/* RESPONSIVE */

@media(max-width: 800px) {
    .sem-hero {
        grid-template-columns: 1fr;
    }

    .sem-hero-image {
        min-height: 350px;
        grid-row: 1;
    }

    .sem-hero-content {
        padding: 45px 8%;
    }

    .sem-products {
        grid-template-columns: repeat(2, 1fr);
    }

    .sem-story {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .sem-story-image {
        height: 330px;
    }
}

@media(max-width: 560px) {
    .sem-nav-inner {
        flex-direction: column;
        gap: 18px;
    }

    .sem-nav-links {
        flex-wrap: wrap;
        justify-content: center;
        gap: 15px;
    }

    .sem-products {
        grid-template-columns: 1fr;
    }

    .sem-product-image {
        height: 280px;
    }

    .sem-values {
        grid-template-columns: 1fr;
    }

    .sem-value + .sem-value {
        border-left: 0;
        border-top: 1px solid #ddcbbb;
    }

    .sem-story {
        padding: 18px;
    }

    .sem-story-content {
        padding: 12px;
    }

    .sem-story-content h2 {
        font-size: 34px;
    }

    .sem-footer-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="sem-nav">
    <div class="sem-container sem-nav-inner">

        <a href="index.php" class="sem-logo">
            SEMPAT<span>.</span>
        </a>

        <div class="sem-nav-links">
            <a href="index.php" class="active">Beranda</a>
            <a href="menu.php">Menu</a>
            <a href="../customer/buat_pesanan.php">Pesan Sekarang</a>

            <?php if (isset($_SESSION['id_user'])): ?>
                <a href="../auth/logout.php" class="nav-login">Logout</a>
            <?php else: ?>
                <a href="../auth/auth_login.php" class="nav-login">Login</a>
            <?php endif; ?>
        </div>

    </div>
</nav>


<main>

    <!-- HERO -->
    <section class="sem-container sem-hero">

        <div class="sem-hero-content">

            <span class="sem-overline">
                A LITTLE MOMENT FOR YOURSELF
            </span>

            <h1>
                Take a break.<br>
                Enjoy your <em>coffee.</em>
            </h1>

            <p>
                Di tengah kesibukan, selalu ada waktu untuk berhenti sejenak.
                Nikmati secangkir kopi dan temukan kembali momen terbaikmu
                bersama SEMPAT Coffee.
            </p>

            <a href="menu.php" class="sem-button">
                EXPLORE OUR MENU &nbsp; ↗
            </a>

            <a href="../customer/buat_pesanan.php" class="sem-button">
                ORDER NOW! &nbsp; ↗
            </a>

        </div>

        <div class="sem-hero-image">
            <img
                src="../assets/image/kopikenangan.jpg"
                alt="Signature Coffee SEMPAT"
            >
        </div>

    </section>


    <!-- INTRO -->
    <div class="sem-container sem-intro">
        <p>“Sejenak Melepas Penat.”</p>
    </div>


    <!-- BEST SELLER -->
    <section class="sem-container sem-section">

        <div class="sem-section-heading">
            <span>FRESHLY MADE FOR YOU</span>
            <h2>Our Favorites</h2>
            <p>Some little happiness in every cup.</p>
        </div>

        <div class="sem-products">

            <?php foreach ($bestSeller as $menu): ?>

                <article class="sem-product">

                    <div class="sem-product-image">

                        <span class="sem-product-label">
                            <?= htmlspecialchars($menu['label']); ?>
                        </span>

                        <img
                            src="../assets/image/<?= htmlspecialchars($menu['foto']); ?>"
                            alt="<?= htmlspecialchars($menu['nama']); ?>"
                        >

                    </div>

                    <div class="sem-product-body">

                        <h3>
                            <?= htmlspecialchars($menu['nama']); ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($menu['deskripsi']); ?>
                        </p>

                        <div class="sem-product-bottom">

                            <span class="sem-price">
                                <?= hargaHome($menu['harga']); ?>
                            </span>

                            <a href="menu.php">
                                DISCOVER MENU ↗
                            </a>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- BRAND STORY -->
    <section class="sem-container sem-section">

        <div class="sem-story">

            <div class="sem-story-image">
                <img
                    src="../assets/image/kopikenangan1.jpg"
                    alt="Coffee moment at SEMPAT"
                >
            </div>

            <div class="sem-story-content">

                <span class="sem-overline">A STORY BEHIND EVERY CUP</span>

                <h2>
                    More than coffee, it's a moment for you.
                </h2>

                <p>
                    SEMPAT hadir dari sebuah pemikiran sederhana:
                    setiap orang membutuhkan waktu untuk dirinya sendiri.
                </p>

                <p>
                    Bukan hanya tentang kopi, tetapi juga tentang
                    menikmati waktu, mengistirahatkan pikiran,
                    dan memulai kembali dengan semangat baru.
                </p>

                <div class="sem-signature">
                    Sejenak Melepas Penat.
                </div>

            </div>

        </div>

    </section>


    <!-- BRAND VALUES -->
    <section class="sem-container sem-section">

        <div class="sem-section-heading">
            <span>THE SEMPAT EXPERIENCE</span>
            <h2>Made for Your Moments</h2>
        </div>

        <div class="sem-values">

            <div class="sem-value">
                <div class="sem-value-icon">☕</div>
                <h3>Good Coffee</h3>
                <p>Minuman pilihan dengan cita rasa yang menyenangkan.</p>
            </div>

            <div class="sem-value">
                <div class="sem-value-icon">♡</div>
                <h3>Made with Care</h3>
                <p>Setiap pesanan disiapkan dengan perhatian dan sepenuh hati.</p>
            </div>

            <div class="sem-value">
                <div class="sem-value-icon">✳</div>
                <h3>Your Own Moment</h3>
                <p>Tempat untuk menikmati jeda kecil di tengah kesibukan.</p>
            </div>

        </div>

    </section>


    <!-- CTA -->
    <section class="sem-cta">

        <span>YOUR NEXT COFFEE MOMENT</span>

        <h2>Make time for something good.</h2>

        <p>
            Your day deserves a little coffee break.
        </p>

        <a href="menu.php">
            FIND YOUR FAVORITE &nbsp; ↗
        </a>

    </section>

</main>


<!-- FOOTER -->
<footer class="sem-footer">

    <div class="sem-container">

        <div class="sem-footer-grid">

            <div>
                <h3>SEMPAT.</h3>
                <p>
                    Sejenak Melepas Penat.<br>
                    Take a moment. Breathe. Begin again.
                </p>
            </div>

            <div>
                <h4>VISIT US</h4>
                <p>
                    Jl. Jend. Sudirman No. 123,<br>
                    Palembang
                </p>
            </div>

            <div>
                <h4>OPENING HOURS</h4>
                <p>
                    Monday – Sunday<br>
                    07.00 – 22.00 WIB
                </p>
            </div>

        </div>

        <div class="sem-footer-bottom">
            &copy; <?= date('Y'); ?> SEMPAT Coffee. All Rights Reserved.
        </div>

    </div>

</footer>

</body>
</html>
