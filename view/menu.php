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

// Hitung jumlah item di keranjang session
$total_item_keranjang = isset($_SESSION['keranjang']) ? count($_SESSION['keranjang']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Menu - Sempat Coffee</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="container nav-wrapper">
            <a href="index.php" class="logo">☕ SEMPAT COFFEE</a>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="menu.php" class="active">Katalog Menu</a></li>
                <li><a href="checkout.php">Keranjang (<?= $total_item_keranjang; ?>)</a></li>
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
                                <span class="price">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></span>
                                
                                <?php if (!$is_habis): ?>
                                    <button type="button" class="btn btn-primary" 
                                            onclick="bukaModal(<?= $row['id_menu']; ?>, '<?= htmlspecialchars(addslashes($row['nama_menu'])); ?>', <?= $row['harga']; ?>, <?= $row['stok']; ?>)">
                                        Pilih Varian
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-disabled" disabled>Stok Habis</button>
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
        </div>
    </main>

    <!-- MODAL KUSTOMISASI MINUMAN -->
    <div class="modal-overlay" id="modalVarian">
        <div class="modal-box">
            <button type="button" class="modal-close" onclick="tutupModal()">&times;</button>
            <h3 id="modalNamaMenu">Nama Menu</h3>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Sesuaikan takaran minuman sesuai seleramu</p>

            <form action="proses_keranjang.php" method="POST">
                <input type="hidden" name="id_menu" id="modalIdMenu">

                <div class="form-group">
                    <label>Pilih Ukuran Cup</label>
                    <div class="radio-group">
                        <label class="radio-pill">
                            <input type="radio" name="ukuran" value="regular" checked onchange="hitungTotal()"> Regular (<span id="labelHargaReg">Rp 18.000</span>)
                        </label>
                        <label class="radio-pill">
                            <input type="radio" name="ukuran" value="large" onchange="hitungTotal()"> Large (+Rp 3.000)
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Level Gula</label>
                    <select name="level_gula" class="form-control">
                        <option value="normal">Normal Sugar</option>
                        <option value="less_sugar">Less Sugar</option>
                        <option value="no_sugar">No Sugar</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Level Es</label>
                    <select name="level_es" class="form-control">
                        <option value="normal">Normal Ice</option>
                        <option value="less_ice">Less Ice</option>
                        <option value="no_ice">No Ice</option>
                        <option value="hot">Hot (Panas)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Catatan (Opsional)</label>
                    <input type="text" name="catatan" class="form-control" placeholder="Contoh: Es dipisah...">
                </div>

                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                    <label>Jumlah (Stok: <span id="labelStokMax">10</span>):</label>
                    <input type="number" id="qtyInput" name="jumlah" value="1" min="1" class="form-control" style="width: 80px;" onchange="hitungTotal()">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;" id="btnSubmitKeranjang">
                    + Masuk Keranjang
                </button>
            </form>
        </div>
    </div>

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