<?php
include '../config/koneksi.php';

$bestSeller = [
    [
        'nama' => 'Matcha Latte',
        'deskripsi' => 'Perpaduan matcha lembut dan susu segar untuk menemani jeda kecilmu.',
        'harga' => 18000,
        'foto' => 'matcha_latte.jpg',
        'label' => 'BEST SELLER'
    ],
    [
        'nama' => 'Salted Caramel Milk',
        'deskripsi' => 'Susu creamy dengan perpaduan karamel manis dan sedikit sentuhan rasa asin.',
        'harga' => 20000,
        'foto' => 'menu_6b214c6ec55e15.95579642.jpg',
        'label' => 'SEMPAT FAVORITE'
    ],
    [
        'nama' => 'Creamy Latte',
        'deskripsi' => 'Espresso dan susu creamy dengan rasa lembut di setiap tegukan.',
        'harga' => 22000,
        'foto' => 'menu_6b2157b7432b12.38806437.jpg',
        'label' => 'MUST TRY'
    ]
];

function hargaHome($harga) {
    return 'Rp ' . number_format((int) $harga, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#242124">
    <meta name="description" content="SEMPAT Coffee — Sejenak Melepas Penat. Temukan kopi dan menu favorit untuk menemani waktumu.">
    <title>SEMPAT Coffee — Sejenak Melepas Penat</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

@import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap');

:root {
    --cn-charcoal: #242124;
    --cn-cherry: #C52E50;
    --cn-ivory: #F5F2EF;
    --cn-blush: #F3DDE2;
    --cn-white: #FFFCFA;
    --cn-stone: #D9D5D2;
    --cn-muted: #82777C;
    --cn-shadow: 0 16px 42px rgba(36, 33, 36, .09);
    --cn-radius: 22px;
}

* { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body {
    margin: 0;
    background: var(--cn-ivory);
    color: var(--cn-charcoal);
    font-family: 'Open Sans', sans-serif;
    -webkit-font-smoothing: antialiased;
}
a { color: inherit; text-decoration: none; transition: color .2s ease, background .2s ease, transform .2s ease; }
img { max-width: 100%; }
.sem-container { width: min(1160px, 92%); margin-inline: auto; }

h1, h2, h3, h4, .section-title {
    font-family: 'Bebas Neue', sans-serif;
    font-weight: 400;
    letter-spacing: .035em;
}
button, input, select, textarea { font-family: 'Open Sans', sans-serif; }
:focus-visible { outline: 3px solid rgba(197, 46, 80, .25); outline-offset: 3px; }

/* NAVBAR */
.sem-nav {
    position: sticky;
    top: 0;
    z-index: 50;
    background: rgba(36, 33, 36, .97);
    backdrop-filter: blur(14px);
    box-shadow: 0 8px 26px rgba(36, 33, 36, .14);
}
.sem-nav-inner {
    min-height: 78px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 26px;
}
.sem-logo {
    color: var(--cn-white);
    font: 400 34px 'Bebas Neue', sans-serif;
    letter-spacing: .09em;
    white-space: nowrap;
}
.sem-logo span { color: #F3A6B8; }
.sem-nav-links { display: flex; align-items: center; gap: 30px; }
.sem-nav-links a {
    color: #FFFCFA;
    font-size: 13px;
    font-weight: 700;
}
.sem-nav-links a:hover, .sem-nav-links a.active { color: #F3A6B8; }
.sem-nav-links .nav-login {
    padding: 11px 22px;
    border-radius: 999px;
    background: var(--cn-cherry);
    color: white;
    box-shadow: 0 7px 18px rgba(197, 46, 80, .2);
}
.sem-nav-links .nav-login:hover {
    color: white;
    background: #A92342;
    transform: translateY(-2px);
}

/* HERO */
.sem-hero {
    display: grid;
    grid-template-columns: 1.02fr .98fr;
    min-height: 550px;
    margin-top: 28px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,.85);
    border-radius: 30px;
    background: linear-gradient(125deg, var(--cn-white), #F9E9ED);
    box-shadow: var(--cn-shadow);
}
.sem-hero-content {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    padding: clamp(34px, 5.5vw, 72px);
}
.sem-hero-content::before {
    content: '';
    position: absolute;
    width: 180px;
    height: 180px;
    right: -90px;
    bottom: -110px;
    border-radius: 50%;
    background: rgba(197, 46, 80, .07);
}
.sem-overline {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: var(--cn-cherry);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2.5px;
    text-transform: uppercase;
}
.sem-overline::before {
    content: '';
    width: 26px;
    height: 2px;
    background: var(--cn-cherry);
}
.sem-hero h1 {
    position: relative;
    max-width: 560px;
    margin: 22px 0 18px;
    color: var(--cn-charcoal);
    font: 400 clamp(52px, 6vw, 82px)/.98 'Bebas Neue', sans-serif;
    letter-spacing: .015em;
}
.sem-hero h1 em { color: var(--cn-cherry); font-style: normal; }
.sem-hero-content p {
    max-width: 440px;
    margin: 0 0 30px;
    color: var(--cn-muted);
    font-size: 14px;
    line-height: 1.9;
}
.sem-hero-actions { display: flex; flex-wrap: wrap; gap: 12px; }
.sem-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 49px;
    padding: 0 24px;
    border: 1px solid var(--cn-cherry);
    border-radius: 999px;
    background: var(--cn-cherry);
    color: white;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .7px;
    transition: transform .2s ease, background .2s ease, box-shadow .2s ease;
}
.sem-button:hover {
    transform: translateY(-3px);
    background: #A92342;
    border-color: #A92342;
    color: white;
    box-shadow: 0 10px 22px rgba(197, 46, 80, .2);
}
.sem-button-outline {
    background: transparent;
    color: var(--cn-charcoal);
    border-color: var(--cn-stone);
}
.sem-button-outline:hover { color: white; border-color: var(--cn-cherry); }
.sem-hero-image { position: relative; min-height: 550px; background: var(--cn-blush); }
.sem-hero-image img { display: block; width: 100%; height: 100%; min-height: 550px; object-fit: cover; }
.sem-image-note {
    position: absolute;
    right: 22px;
    bottom: 22px;
    padding: 13px 18px;
    border: 1px solid rgba(255,255,255,.7);
    border-radius: 16px;
    background: rgba(255,252,250,.93);
    color: var(--cn-charcoal);
    box-shadow: 0 8px 25px rgba(36,33,36,.12);
    font: 600 12px 'Open Sans', sans-serif;
}

/* INTRO */
.sem-intro {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 18px;
    padding: 36px 10px;
    text-align: center;
}
.sem-intro::before, .sem-intro::after {
    content: '';
    width: min(100px, 12vw);
    height: 1px;
    background: var(--cn-stone);
}
.sem-intro p {
    margin: 0;
    color: var(--cn-charcoal);
    font: 400 25px 'Bebas Neue', sans-serif;
    letter-spacing: .06em;
}

/* SECTIONS */
.sem-section { padding: 76px 0; }
.sem-section-heading { margin-bottom: 38px; text-align: center; }
.sem-section-heading span {
    color: var(--cn-cherry);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2.6px;
}
.sem-section-heading h2 {
    margin: 12px 0 9px;
    color: var(--cn-charcoal);
    font: 400 clamp(39px, 4.5vw, 56px)/1 'Bebas Neue', sans-serif;
    letter-spacing: .04em;
}
.sem-section-heading p { margin: 0; color: var(--cn-muted); font-size: 13px; }

/* PRODUCT CARDS */
.sem-products { display: grid; grid-template-columns: repeat(3, 1fr); gap: 23px; }
.sem-product {
    overflow: hidden;
    border: 1px solid #E9E3E2;
    border-radius: var(--cn-radius);
    background: var(--cn-white);
    box-shadow: 0 8px 24px rgba(36,33,36,.055);
    transition: transform .25s ease, box-shadow .25s ease;
}
.sem-product:hover { transform: translateY(-7px); box-shadow: var(--cn-shadow); }
.sem-product-image { position: relative; height: 285px; overflow: hidden; background: var(--cn-blush); }
.sem-product-image img {
    display: block; width: 100%; height: 100%; object-fit: cover;
    transition: transform .55s ease;
}
.sem-product:hover .sem-product-image img { transform: scale(1.06); }
.sem-product-label {
    position: absolute; top: 16px; left: 16px;
    padding: 8px 12px; border-radius: 999px;
    background: var(--cn-cherry); color: white;
    font: 700 10px 'Open Sans', sans-serif; letter-spacing: .8px;
}
.sem-product-body { padding: 22px; }
.sem-product-body h3 {
    margin: 0 0 9px; color: var(--cn-charcoal);
    font: 400 27px 'Bebas Neue', sans-serif; letter-spacing: .04em;
}
.sem-product-body p { min-height: 48px; margin: 0 0 18px; color: var(--cn-muted); font-size: 12px; line-height: 1.8; }
.sem-product-bottom {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding-top: 15px; border-top: 1px solid #ECE6E5;
}
.sem-price { color: var(--cn-cherry); font-size: 15px; font-weight: 800; }
.sem-product-bottom a {
    color: var(--cn-charcoal); font-size: 10px; font-weight: 800; letter-spacing: .5px;
    border-bottom: 2px solid var(--cn-blush); padding-bottom: 4px;
}
.sem-product-bottom a:hover { color: var(--cn-cherry); }

/* STORY */
.sem-story {
    display: grid; grid-template-columns: 1fr 1fr; align-items: center; gap: 50px;
    padding: 24px; border: 1px solid #E9E3E2;
    border-radius: 28px; background: var(--cn-white); box-shadow: var(--cn-shadow);
}
.sem-story-image { height: 420px; overflow: hidden; border-radius: 21px; background: var(--cn-blush); }
.sem-story-image img { display: block; width: 100%; height: 100%; object-fit: cover; }
.sem-story-content { padding: 25px 28px 25px 0; }
.sem-story-content h2 {
    margin: 18px 0; color: var(--cn-charcoal);
    font: 400 clamp(40px, 4.4vw, 56px)/1 'Bebas Neue', sans-serif;
    letter-spacing: .035em;
}
.sem-story-content p { color: var(--cn-muted); font-size: 13px; line-height: 2; }
.sem-signature { margin-top: 24px; color: var(--cn-cherry); font: 700 13px 'Open Sans', sans-serif; letter-spacing: .4px; }

/* VALUES */
.sem-values {
    display: grid; grid-template-columns: repeat(3,1fr);
    overflow: hidden; border: 1px solid var(--cn-stone); border-radius: 22px; background: var(--cn-white);
}
.sem-value { padding: 34px 25px; text-align: center; }
.sem-value + .sem-value { border-left: 1px solid #E9E3E2; }
.sem-value-icon {
    display: grid; place-items: center; width: 56px; height: 56px; margin: 0 auto 16px;
    border-radius: 18px; background: var(--cn-blush); color: var(--cn-cherry); font-size: 25px;
}
.sem-value h3 { margin: 0 0 9px; color: var(--cn-charcoal); font: 400 27px 'Bebas Neue', sans-serif; letter-spacing: .04em; }
.sem-value p { max-width: 260px; margin: auto; color: var(--cn-muted); font-size: 12px; line-height: 1.8; }

/* CTA */
.sem-cta {
    position: relative; overflow: hidden; margin-top: 28px; padding: 82px 20px;
    background: var(--cn-charcoal); color: white; text-align: center;
}
.sem-cta::before, .sem-cta::after {
    content: ''; position: absolute; width: 240px; height: 240px; border-radius: 50%;
    border: 1px solid rgba(243,221,226,.2);
}
.sem-cta::before { top: -145px; left: -60px; }
.sem-cta::after { right: -70px; bottom: -165px; width: 310px; height: 310px; }
.sem-cta span { color: #F3A6B8; font-size: 10px; font-weight: 800; letter-spacing: 2.8px; }
.sem-cta h2 { margin: 17px 0 12px; color: white; font: 400 clamp(40px,4.5vw,58px)/1 'Bebas Neue',sans-serif; letter-spacing: .04em; }
.sem-cta p { margin: 0 0 27px; color: #D9D5D2; font-size: 13px; }
.sem-cta .sem-button { position: relative; z-index: 1; }

/* FOOTER */
.sem-footer { padding: 55px 0 20px; background: #1D1B1E; color: white; }
.sem-footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 40px; margin-bottom: 35px; }
.sem-footer h3 { margin: 0 0 12px; color: #F3A6B8; font: 400 38px 'Bebas Neue',sans-serif; letter-spacing: .08em; }
.sem-footer h4 { margin: 7px 0 14px; color: #F3DDE2; font: 400 21px 'Bebas Neue',sans-serif; letter-spacing: .06em; }
.sem-footer p { margin: 0; color: #C8C1C4; font-size: 12px; line-height: 2; }
.sem-footer-bottom { padding-top: 20px; border-top: 1px solid #494448; text-align: center; color: #A9A1A5; font-size: 11px; }

@media (max-width: 850px) {
    .sem-hero { grid-template-columns: 1fr 1fr; min-height: 470px; }
    .sem-hero-image, .sem-hero-image img { min-height: 470px; }
    .sem-hero-content { padding: 34px; }
    .sem-story { gap: 28px; }
    .sem-story-image { height: 360px; }
}
@media (max-width: 680px) {
    .sem-nav-inner { min-height: auto; padding: 17px 0; flex-direction: column; gap: 14px; }
    .sem-nav-links { flex-wrap: wrap; justify-content: center; gap: 13px 20px; }
    .sem-nav-links a { font-size: 12px; }
    .sem-hero { display: flex; flex-direction: column; margin-top: 18px; border-radius: 22px; }
    .sem-hero-content { padding: 34px 27px 38px; }
    .sem-hero h1 { font-size: clamp(54px, 13vw, 70px); }
    .sem-hero-image, .sem-hero-image img { min-height: 300px; height: 300px; }
    .sem-intro { padding: 28px 0; gap: 10px; }
    .sem-intro p { font-size: 21px; }
    .sem-section { padding: 52px 0; }
    .sem-products { grid-template-columns: 1fr; gap: 18px; }
    .sem-product-image { height: 270px; }
    .sem-story { grid-template-columns: 1fr; gap: 12px; padding: 14px; }
    .sem-story-image { height: 280px; }
    .sem-story-content { padding: 18px 12px 22px; }
    .sem-values { grid-template-columns: 1fr; }
    .sem-value + .sem-value { border-left: 0; border-top: 1px solid #E9E3E2; }
    .sem-footer-grid { grid-template-columns: 1fr; gap: 24px; }
    .sem-cta { padding: 65px 20px; }
}
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
}

</style>
</head>
<body>

<nav class="sem-nav">
    <div class="sem-container sem-nav-inner">
        <a href="index.php" class="sem-logo">SEMPAT</a>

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
    <section class="sem-container sem-hero">
        <div class="sem-hero-content">
            <span class="sem-overline">A LITTLE MOMENT FOR YOURSELF</span>
            <h1>Take a break.<br>Enjoy your <em>coffee.</em></h1>
            <p>
                Di tengah kesibukan, selalu ada waktu untuk berhenti sejenak.
                Nikmati secangkir kopi dan temukan kembali momen terbaikmu
                bersama SEMPAT Coffee.
            </p>
            <div class="sem-hero-actions">
                <a href="menu.php" class="sem-button">EXPLORE OUR MENU <span aria-hidden="true">↗</span></a>
                <a href="../customer/buat_pesanan.php" class="sem-button sem-button-outline">ORDER NOW <span aria-hidden="true">↗</span></a>
            </div>
        </div>

        <div class="sem-hero-image">
            <img src="../assets/image/menu_6b214cf73cae00.41827830.jpg" alt="Minuman pilihan SEMPAT Coffee">
            <div class="sem-image-note">A little pause, a better day.</div>
        </div>
    </section>

    <div class="sem-container sem-intro">
        <p>“Sejenak Melepas Penat.”</p>
    </div>

    <section class="sem-container sem-section">
        <div class="sem-section-heading">
            <span>FRESHLY MADE FOR YOU</span>
            <h2>Our Favorites</h2>
            <p>Little treats to make your day feel warmer.</p>
        </div>

        <div class="sem-products">
            <?php foreach ($bestSeller as $menu): ?>
                <article class="sem-product">
                    <div class="sem-product-image">
                        <span class="sem-product-label"><?= htmlspecialchars($menu['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <img
                            src="../assets/image/<?= htmlspecialchars($menu['foto'], ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?= htmlspecialchars($menu['nama'], ENT_QUOTES, 'UTF-8'); ?>"
                            loading="lazy"
                        >
                    </div>
                    <div class="sem-product-body">
                        <h3><?= htmlspecialchars($menu['nama'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p><?= htmlspecialchars($menu['deskripsi'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="sem-product-bottom">
                            <span class="sem-price"><?= hargaHome($menu['harga']); ?></span>
                            <a href="menu.php">DISCOVER MENU ↗</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="sem-container sem-section">
        <div class="sem-story">
            <div class="sem-story-image">
                <img src="../assets/image/menu_6b2157b7432b12.38806437.jpg" alt="Latte hangat SEMPAT Coffee" loading="lazy">
            </div>
            <div class="sem-story-content">
                <span class="sem-overline">A STORY BEHIND EVERY CUP</span>
                <h2>More than coffee, it's a moment for you.</h2>
                <p>
                    SEMPAT hadir dari sebuah pemikiran sederhana:
                    setiap orang membutuhkan waktu untuk dirinya sendiri.
                </p>
                <p>
                    Bukan hanya tentang kopi, tetapi juga tentang menikmati waktu,
                    mengistirahatkan pikiran, dan memulai kembali dengan semangat baru.
                </p>
                <div class="sem-signature">Sejenak Melepas Penat.</div>
            </div>
        </div>
    </section>

    <section class="sem-container sem-section">
        <div class="sem-section-heading">
            <span>THE SEMPAT EXPERIENCE</span>
            <h2>Made for Your Moments</h2>
            <p>Small details, thoughtfully made for your everyday pause.</p>
        </div>

        <div class="sem-values">
            <div class="sem-value">
                <br>
                <h3>Good Coffee</h3>
                <p>Minuman pilihan dengan cita rasa yang menyenangkan.</p>
            </div>
            <div class="sem-value">
                <br>
                <h3>Made with Care</h3>
                <p>Setiap pesanan disiapkan dengan perhatian dan sepenuh hati.</p>
            </div>
            <div class="sem-value">
                <br>
                <h3>Your Own Moment</h3>
                <p>Tempat untuk menikmati jeda kecil di tengah kesibukan.</p>
            </div>
        </div>
    </section>

    <section class="sem-cta">
        <span>YOUR NEXT COFFEE MOMENT</span>
        <h2>Make time for something good.</h2>
        <p>Your day deserves a little coffee break.</p>
        <a href="menu.php" class="sem-button">FIND YOUR FAVORITE <span aria-hidden="true">↗</span></a>
    </section>
</main>

<footer class="sem-footer">
    <div class="sem-container">
        <div class="sem-footer-grid">
            <div>
                <h3>SEMPAT</h3>
                <p>Sejenak Melepas Penat.<br>Take a moment. Breathe. Begin again.</p>
            </div>
            <div>
                <h4>VISIT US</h4>
                <p>Jl. Jend. Sudirman No. 123,<br>Palembang</p>
            </div>
            <div>
                <h4>OPENING HOURS</h4>
                <p>Monday – Sunday<br>07.00 – 22.00 WIB</p>
            </div>
        </div>
        <div class="sem-footer-bottom">
            &copy; <?= date('Y'); ?> SEMPAT Coffee. UAS Pemrograman Web 
        </div>
    </div>
</footer>

</body>
</html>
