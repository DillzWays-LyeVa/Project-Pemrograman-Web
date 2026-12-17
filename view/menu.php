<?php
require '../config/koneksi.php';

// Ambil daftar kategori unik dari database untuk tombol filter
$query_kategori = mysqli_query($conn, "SELECT DISTINCT kategori FROM menu ORDER BY kategori ASC");

// Logika Filter Kategori & Pencarian
$where = [];
$kategori_aktif = isset($_GET['kategori']) ? mysqli_real_escape_string($conn, $_GET['kategori']) : '';
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, trim($_GET['cari'])) : '';

if (!empty($kategori_aktif) && $kategori_aktif !== 'Semua') {
    $where[] = "kategori = '$kategori_aktif'";
}
if (!empty($cari)) {
    $where[] = "nama_menu LIKE '%$cari%'";
}

$sql = "SELECT * FROM menu";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY id_menu ASC";
$query_menu = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Menu - Sempat Coffee</title>
    <link rel="stylesheet" href="../css/style.css">

<style id="sempat-cute-modern-cherry-noir">

@import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap');

:root{
  --cherry-charcoal:#242124;
  --cherry-red:#C52E50;
  --cherry-red-dark:#9F2440;
  --cherry-ivory:#F5F2EF;
  --cherry-blush:#F3DDE2;
  --cherry-white:#FFFCFA;
  --cherry-stone:#D9D5D2;
  --cherry-muted:#82777C;
  --cherry-shadow:0 14px 36px rgba(57,31,39,.09);
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{
  margin:0!important;
  min-height:100vh;
  background:
    radial-gradient(circle at 92% 18%,rgba(243,221,226,.72),transparent 250px),
    var(--cherry-ivory)!important;
  color:var(--cherry-charcoal)!important;
  font-family:'Open Sans',sans-serif!important;
  font-size:14px;
}
h1,h2,h3,h4,.section-title,.menu-title{
  font-family:'Bebas Neue',sans-serif!important;
  letter-spacing:.035em;
}
a{transition:color .2s ease,background .2s ease,transform .2s ease}
button,input,select,textarea{font-family:'Open Sans',sans-serif}
:focus-visible{outline:3px solid rgba(197,46,80,.24)!important;outline-offset:3px}

/* TOP NAVIGATION */
.navbar{
  position:sticky!important;
  top:0;
  z-index:50;
  width:100%;
  padding:0!important;
  background:var(--cherry-charcoal)!important;
  color:#fff!important;
  box-shadow:0 7px 24px rgba(36,33,36,.14);
}
.navbar .container,
.nav-wrapper{
  width:min(1240px,calc(100% - 56px))!important;
  max-width:1240px!important;
  min-height:76px;
  margin:0 auto!important;
  padding:0!important;
  display:flex!important;
  flex-direction:row!important;
  align-items:center!important;
  justify-content:space-between!important;
  gap:24px;
}
.logo{
  display:inline-flex!important;
  align-items:center;
  flex:0 0 auto;
  color:#fff!important;
  text-decoration:none!important;
  font-family:'Bebas Neue',sans-serif!important;
  font-size:30px!important;
  line-height:1;
  letter-spacing:.075em;
  white-space:nowrap;
}
.nav-links{
  display:flex!important;
  flex-direction:row!important;
  align-items:center!important;
  justify-content:flex-end!important;
  gap:30px!important;
  list-style:none!important;
  margin:0!important;
  padding:0!important;
}
.nav-links li{display:block!important;margin:0!important;padding:0!important}
.nav-links a{
  display:inline-flex!important;
  align-items:center;
  color:#F9F3F4!important;
  text-decoration:none!important;
  font-size:13px!important;
  font-weight:700!important;
  padding:10px 0!important;
}
.nav-links a:hover,.nav-links a.active{color:#F3A1B2!important}
.nav-links .btn{
  padding:10px 21px!important;
  border-radius:999px!important;
}
.nav-links .btn-dark{
  color:#fff!important;
  background:var(--cherry-red)!important;
  border:1px solid var(--cherry-red)!important;
}
.nav-links .btn-outline{
  color:#fff!important;
  border:1px solid rgba(255,255,255,.45)!important;
  background:transparent!important;
}

/* PAGE WIDTH AND HEADING */
main.container{
  width:min(1240px,calc(100% - 56px))!important;
  max-width:1240px!important;
  margin:0 auto!important;
  padding:34px 0 76px!important;
}
.section-title{
  position:relative;
  margin:10px 0 8px!important;
  text-align:center;
  color:var(--cherry-charcoal)!important;
  font-size:clamp(42px,5vw,58px)!important;
  line-height:1;
}
.section-title:after{
  content:"";
  display:block;
  width:54px;
  height:4px;
  margin:13px auto 0;
  border-radius:99px;
  background:var(--cherry-red);
}
main.container:before{
  content:"PILIH MINUMAN FAVORITMU";
  display:block;
  margin:0 auto 7px;
  text-align:center;
  color:var(--cherry-red);
  font-size:10px;
  font-weight:800;
  letter-spacing:.22em;
}

/* SEARCH AND CATEGORY FILTER */
.filter-bar{
  display:flex!important;
  flex-direction:column!important;
  align-items:stretch!important;
  gap:17px!important;
  width:100%;
  margin:27px auto 30px!important;
  padding:19px 22px!important;
  background:var(--cherry-white)!important;
  border:1px solid #EDE2E3!important;
  border-radius:22px!important;
  box-shadow:var(--cherry-shadow)!important;
}
.search-box{
  display:flex!important;
  align-items:center!important;
  gap:10px!important;
  width:100%!important;
  max-width:none!important;
  margin:0!important;
}
.search-box input[type="text"]{
  flex:1 1 auto;
  width:100%;
  min-width:0;
  min-height:46px!important;
  padding:0 17px!important;
  border:1px solid var(--cherry-stone)!important;
  border-radius:999px!important;
  background:#fff!important;
  color:var(--cherry-charcoal)!important;
  font-size:13px!important;
  box-shadow:none!important;
}
.search-box input::placeholder{color:#A49A9E}
.search-box button{
  flex:0 0 auto;
  min-height:44px;
  padding:0 23px!important;
  border:0!important;
  border-radius:999px!important;
  background:var(--cherry-red)!important;
  color:#fff!important;
  font-size:13px!important;
  font-weight:800!important;
  box-shadow:0 5px 13px rgba(197,46,80,.17);
}
.search-box button:hover{background:var(--cherry-red-dark)!important;transform:translateY(-1px)}
.category-tabs{
  display:flex!important;
  flex-direction:row!important;
  align-items:center!important;
  justify-content:center!important;
  flex-wrap:wrap!important;
  gap:9px!important;
  width:100%;
  margin:0!important;
}
.tab-btn{
  display:inline-flex!important;
  align-items:center;
  justify-content:center;
  min-height:37px;
  padding:8px 18px!important;
  border:1px solid #E8D9DD!important;
  border-radius:999px!important;
  background:#fff!important;
  color:#6E5960!important;
  text-decoration:none!important;
  font-size:12px!important;
  font-weight:700!important;
  transition:all .2s ease;
}
.tab-btn:hover,.tab-btn.active{
  border-color:var(--cherry-red)!important;
  background:var(--cherry-red)!important;
  color:#fff!important;
  box-shadow:0 5px 12px rgba(197,46,80,.15);
  transform:translateY(-1px);
}

/* PRODUCT CATALOGUE */
.menu-grid{
  display:grid!important;
  grid-template-columns:repeat(4,minmax(0,1fr))!important;
  align-items:stretch;
  gap:22px!important;
  width:100%;
  padding:0 0 40px!important;
}
.menu-card{
  position:relative;
  display:flex!important;
  flex-direction:column!important;
  min-width:0;
  overflow:hidden!important;
  border:1px solid #EDE2E3!important;
  border-radius:21px!important;
  background:var(--cherry-white)!important;
  box-shadow:0 7px 22px rgba(57,31,39,.065)!important;
  transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease;
}
.menu-card:hover{
  transform:translateY(-5px);
  border-color:#E7B9C5!important;
  box-shadow:var(--cherry-shadow)!important;
}
.menu-card > .menu-img{
  display:block!important;
  width:100%!important;
  height:218px!important;
  min-height:218px!important;
  margin:0!important;
  padding:0!important;
  object-fit:cover!important;
  object-position:center!important;
  background:var(--cherry-blush)!important;
  transition:transform .35s ease;
}
.menu-card:hover > .menu-img{transform:scale(1.025)}
.menu-card .menu-body{
  display:flex!important;
  flex:1 1 auto;
  flex-direction:column!important;
  align-items:stretch;
  padding:17px 18px 18px!important;
}
.menu-title{
  margin:0 0 7px!important;
  color:var(--cherry-charcoal)!important;
  font-size:25px!important;
  line-height:1.05!important;
}
.menu-desc{
  flex:1 1 auto;
  margin:0!important;
  color:var(--cherry-muted)!important;
  font-size:12px!important;
  line-height:1.65!important;
}
.menu-footer{
  display:flex!important;
  flex-direction:row!important;
  align-items:center!important;
  justify-content:space-between!important;
  gap:9px!important;
  margin-top:17px!important;
}
.price{
  color:var(--cherry-red)!important;
  font-size:14px!important;
  font-weight:800!important;
  white-space:nowrap;
}
.menu-footer .btn{
  min-height:35px;
  padding:8px 14px!important;
  border:1px solid var(--cherry-red)!important;
  border-radius:999px!important;
  background:var(--cherry-red)!important;
  color:#fff!important;
  font-size:11px!important;
  font-weight:800!important;
  white-space:nowrap;
}
.menu-footer .btn:hover{background:var(--cherry-red-dark)!important;border-color:var(--cherry-red-dark)!important}
.menu-footer .btn-disabled{
  cursor:not-allowed;
  border-color:#E6DADD!important;
  background:#F2EAEC!important;
  color:#9B858C!important;
  box-shadow:none!important;
}
.badge-habis{
  position:absolute;
  top:13px;
  left:13px;
  z-index:2;
  padding:7px 12px!important;
  border-radius:999px!important;
  background:var(--cherry-red)!important;
  color:#fff!important;
  font-size:10px!important;
  font-weight:800!important;
  letter-spacing:.08em;
  box-shadow:0 4px 12px rgba(197,46,80,.2);
}

/* EMPTY RESULT */
.menu-grid > div[style*="grid-column"]{
  grid-column:1/-1!important;
  padding:58px 20px!important;
  border:1px dashed #DCC8CE;
  border-radius:20px;
  background:rgba(255,252,250,.75);
  color:var(--cherry-muted)!important;
}

/* CUSTOMIZATION MODAL — preserve existing show/hide behavior */
.modal-overlay{
  background:rgba(36,33,36,.68)!important;
  backdrop-filter:blur(5px);
}
.modal-box{
  width:min(520px,calc(100% - 30px))!important;
  max-height:90vh;
  overflow-y:auto;
  padding:30px!important;
  border:1px solid #F0E1E5!important;
  border-radius:25px!important;
  background:var(--cherry-white)!important;
  color:var(--cherry-charcoal)!important;
  box-shadow:0 24px 70px rgba(25,14,18,.24)!important;
}
.modal-box h3{
  margin:4px 40px 8px 0!important;
  color:var(--cherry-charcoal)!important;
  font-size:34px!important;
}
.modal-box p{color:var(--cherry-muted)!important;line-height:1.6}
.modal-close{
  width:36px!important;
  height:36px!important;
  border:0!important;
  border-radius:50%!important;
  background:var(--cherry-blush)!important;
  color:var(--cherry-red)!important;
  font-size:24px!important;
}
.modal-box .form-group{margin:19px 0!important}
.modal-box .form-group > label{
  display:block;
  margin-bottom:9px;
  color:#51454A;
  font-size:12px;
  font-weight:800;
}
.modal-box .form-control,
.modal-box select,
.modal-box input[type="text"],
.modal-box input[type="number"]{
  width:100%;
  min-height:44px!important;
  padding:10px 13px!important;
  border:1px solid var(--cherry-stone)!important;
  border-radius:12px!important;
  background:#fff!important;
}
.modal-box .radio-group{display:flex;flex-wrap:wrap;gap:9px}
.modal-box .radio-pill{
  display:inline-flex;
  align-items:center;
  gap:7px;
  padding:10px 13px!important;
  border:1px solid #E8D9DD!important;
  border-radius:13px!important;
  background:#fff!important;
  color:#5D4A50!important;
  font-size:12px;
}
.modal-box .radio-pill:has(input:checked){
  border-color:var(--cherry-red)!important;
  background:#FFF3F5!important;
  color:var(--cherry-red-dark)!important;
}
#btnSubmitKeranjang{
  width:100%!important;
  min-height:47px;
  margin-top:10px!important;
  border:0!important;
  border-radius:999px!important;
  background:var(--cherry-red)!important;
  color:#fff!important;
  font-weight:800!important;
}
#btnSubmitKeranjang:hover{background:var(--cherry-red-dark)!important}

/* RESPONSIVE */
@media(max-width:1050px){
  .menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:18px!important}
  .menu-card > .menu-img{height:205px!important;min-height:205px!important}
}
@media(max-width:760px){
  .navbar .container,.nav-wrapper,main.container{width:calc(100% - 32px)!important}
  .navbar .container,.nav-wrapper{min-height:68px;gap:12px}
  .logo{font-size:25px!important}
  .nav-links{gap:15px!important}
  .nav-links a{font-size:12px!important}
  main.container{padding-top:27px!important}
  .filter-bar{padding:15px!important;margin:22px auto!important}
  .menu-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:14px!important}
  .menu-card > .menu-img{height:190px!important;min-height:190px!important}
}
@media(max-width:520px){
  .navbar .container,.nav-wrapper{align-items:flex-start!important;flex-direction:column!important;justify-content:center!important;padding:13px 0!important}
  .nav-links{width:100%;justify-content:flex-start!important;gap:19px!important}
  .nav-links a{padding:4px 0!important}
  .section-title{font-size:43px!important}
  .search-box{gap:7px!important}
  .search-box button{padding:0 16px!important}
  .category-tabs{justify-content:flex-start!important}
  .tab-btn{padding:8px 13px!important;font-size:11px!important}
  .menu-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:11px!important}
  .menu-card > .menu-img{height:155px!important;min-height:155px!important}
  .menu-card .menu-body{padding:12px!important}
  .menu-title{font-size:21px!important}
  .menu-desc{font-size:11px!important}
  .menu-footer{align-items:flex-start!important;flex-direction:column!important;margin-top:12px!important}
  .menu-footer .btn{width:100%;justify-content:center}
  .modal-box{padding:22px!important}
}

</style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="container nav-wrapper">
            <a href="index.php" class="logo">SEMPAT</a>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="menu.php" class="active">Katalog Menu</a></li>
                <?php if (isset($_SESSION['id_user'])): ?>
                    <li><a href="../auth/logout.php" class="btn btn-outline">Logout (<?= htmlspecialchars($_SESSION['nama']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="../auth/auth_login.php" class="btn btn-dark">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <main class="container">
        <h2 class="section-title">Katalog Menu</h2>

        <!-- PENCARIAN & FILTER -->
        <div class="filter-bar">
            <form class="search-box" method="GET" action="menu.php">
                <?php if (!empty($kategori_aktif)): ?>
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori_aktif); ?>">
                <?php endif; ?>
                <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Cari menu favoritmu...">
                <button type="submit" class="btn btn-dark">Cari</button>
            </form>

            <div class="category-tabs">
                <a href="menu.php?kategori=Semua" class="tab-btn <?= (empty($kategori_aktif) || $kategori_aktif === 'Semua') ? 'active' : ''; ?>">
                    Semua
                </a>
                <?php if ($query_kategori && mysqli_num_rows($query_kategori) > 0): ?>
                    <?php while ($kat = mysqli_fetch_assoc($query_kategori)): ?>
                        <?php $nama_kat = $kat['kategori']; ?>
                        <a href="menu.php?kategori=<?= urlencode($nama_kat); ?>" 
                           class="tab-btn <?= ($kategori_aktif === $nama_kat) ? 'active' : ''; ?>">
                            <?= htmlspecialchars($nama_kat); ?>
                        </a>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- DAFTAR MENU -->
        <div class="menu-grid">
            <?php if ($query_menu && mysqli_num_rows($query_menu) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($query_menu)): ?>
                    <?php 
                        $is_habis = ($row['status'] === 'habis' || $row['stok'] <= 0);
                        $foto_path = !empty($row['foto']) ? "../assets/image/" . htmlspecialchars($row['foto']) : "../assets/image/kopikenangan.jpg";
                    ?>
                    <div class="menu-card">
                        <?php if ($is_habis): ?>
                            <span class="badge-habis">HABIS</span>
                        <?php endif; ?>

                        <img src="<?= $foto_path; ?>" 
                             alt="<?= htmlspecialchars($row['nama_menu']); ?>" 
                             class="menu-img">

                        <div class="menu-body">
                            <div class="menu-title"><?= htmlspecialchars($row['nama_menu']); ?></div>
                            <p class="menu-desc"><?= htmlspecialchars($row['deskripsi']); ?></p>
                            
                            <div class="menu-footer">
                                <span class="price">
                                    Rp <?= number_format($row['harga'], 0, ',', '.'); ?>
                                </span>

                                <?php if (!$is_habis): ?>
                                    <a href="../customer/buat_pesanan.php?id_menu=<?= urlencode($row['id_menu']); ?>"
                                      class="btn btn-primary">
                                        Pesan Sekarang!
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-disabled" disabled>
                                        Stok Habis
                                    </button>
                                <?php endif; ?>
                            </div>

                          </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px 20px; color: var(--text-muted);">
                    <p>Belum ada data menu di database atau pencarian tidak ditemukan.</p>
                </div>
            <?php endif; ?>

        <a href="buat_pesanan.php?id_menu=<?= urlencode($row['id_menu']); ?>"
          class="btn btn-primary">
            Pilih Varian
        </a>
        </div>
    </main>


    <script>
        let hargaDasar = 0;

        function bukaModal(idMenu, nama, harga, stokMax) {
            hargaDasar = harga;
            document.getElementById('modalIdMenu').value = idMenu;
            document.getElementById('modalNamaMenu').innerText = nama;
            document.getElementById('labelHargaReg').innerText = 'Rp ' + harga.toLocaleString('id-ID');
            document.getElementById('labelStokMax').innerText = stokMax;
            
            const qtyInput = document.getElementById('qtyInput');
            qtyInput.value = 1;
            qtyInput.max = stokMax;

            document.querySelector('input[name="ukuran"][value="regular"]').checked = true;
            document.getElementById('modalVarian').classList.add('show');
            hitungTotal();
        }

        function tutupModal() {
            document.getElementById('modalVarian').classList.remove('show');
        }

        function hitungTotal() {
            const isLarge = document.querySelector('input[name="ukuran"]:checked').value === 'large';
            const qty = parseInt(document.getElementById('qtyInput').value) || 1;
            const total = (hargaDasar + (isLarge ? 3000 : 0)) * qty;
            document.getElementById('btnSubmitKeranjang').innerText = `+ Masuk Keranjang - Rp ${total.toLocaleString('id-ID')}`;
        }
    </script>

</body>
</html>