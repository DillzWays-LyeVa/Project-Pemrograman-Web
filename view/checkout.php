<?php
include '../config/koneksi.php';
// Jika ingin halaman ini khusus member saja, aktifkan 2 baris di bawah:
// require '../config/cek_akses.php';
// wajibLogin(['pelanggan']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout & Status Pesanan - Kopken Coffee</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

    <nav class="navbar">
        <div class="container nav-wrapper">
            <a href="index.php" class="logo">☕ KOPKEN</a>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="menu.php">Katalog Menu</a></li>
                <li><a href="checkout.php" class="active">Pesanan Saya</a></li>
            </ul>
        </div>
    </nav>

    <main class="container">
        <div class="checkout-grid">
            <!-- KOLOM KIRI: KERANJANG & FORM CHECKOUT -->
            <div class="card-box">
                <h3>1. Keranjang & Checkout</h3>
                
                <div class="cart-item">
                    <div>
                        <strong>Es Kopi Susu Gula Aren (Large)</strong>
                        <p style="font-size: 0.85rem; color: var(--text-muted);">Less Sugar, Normal Ice • 1x</p>
                    </div>
                    <strong>Rp 21.000</strong>
                </div>

                <div class="cart-item">
                    <div>
                        <strong>Butter Croissant</strong>
                        <p style="font-size: 0.85rem; color: var(--text-muted);">1x</p>
                    </div>
                    <strong>Rp 15.000</strong>
                </div>

                <div style="display: flex; justify-content: space-between; margin: 16px 0; font-size: 1.15rem;">
                    <strong>Total Pembayaran:</strong>
                    <strong style="color: var(--caramel);">Rp 36.000</strong>
                </div>

                <form action="proses_checkout.php" method="POST">
                    <div class="form-group">
                        <label>Tipe Pesanan</label>
                        <div class="radio-group">
                            <label class="radio-pill">
                                <input type="radio" name="tipe_pesanan" value="pickup" checked onclick="toggleMeja(false)"> Pickup (Ambil di Counter)
                            </label>
                            <label class="radio-pill">
                                <input type="radio" name="tipe_pesanan" value="dine_in" onclick="toggleMeja(true)"> Dine-in (Makan di Tempat)
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="boxNoMeja" style="display: none;">
                        <label>Nomor Meja</label>
                        <input type="text" name="nomor_meja" class="form-control" placeholder="Contoh: A12">
                    </div>

                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <div class="radio-group">
                            <label class="radio-pill">
                                <input type="radio" name="metode" value="transfer" checked> Transfer / QRIS Manual
                            </label>
                            <label class="radio-pill">
                                <input type="radio" name="metode" value="tunai"> Bayar di Kasir (Tunai)
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                        Konfirmasi Pesanan
                    </button>
                </form>
            </div>

            <!-- KOLOM KANAN: PELACAKAN & UNGGAH BUKTI BAYAR -->
            <div class="card-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <h3>Lacak Pesanan #KPK-014</h3>
                    <span style="background: #FFF3E0; color: #E65100; padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: bold;">
                        Menunggu Bayar
                    </span>
                </div>

                <div class="countdown-box">
                    ⏳ Sisa Waktu Pembayaran: <strong>28:45</strong><br>
                    <small>Pesanan otomatis kadaluarsa jika melewati batas 30 menit.</small>
                </div>

                <!-- STEPPER PROGRES -->
                <div class="stepper">
                    <div class="step active">●<br>Menunggu Bayar</div>
                    <div class="step">○<br>Diproses</div>
                    <div class="step">○<br>Siap Diambil</div>
                    <div class="step">○<br>Selesai</div>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 20px 0;">

                <!-- UNGGAH BUKTI TRANSFER -->
                <form action="upload_bukti.php" method="POST" enctype="multipart/form-data">
                    <h4>Unggah Bukti Transfer / QRIS</h4>
                    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 10px;">
                        Transfer ke BCA <strong>1234567890</strong> a.n. Kopken Coffee
                    </p>
                    <input type="file" name="bukti_bayar" class="form-control" style="margin-bottom: 10px;" required>
                    <button type="submit" class="btn btn-dark" style="width: 100%;">Kirim Bukti Pembayaran</button>
                </form>

                <!-- FORM KELUHAN PELANGGAN -->
                <form action="kirim_keluhan.php" method="POST" style="margin-top: 24px; padding-top: 16px; border-top: 1px dashed var(--border-color);">
                    <h4>Ada Kendala pada Pesanan?</h4>
                    <div style="font-size: 0.85rem; margin: 8px 0;">
                        <label><input type="checkbox" name="kategori[]" value="Salah varian"> Salah varian</label> &nbsp;
                        <label><input type="checkbox" name="kategori[]" value="Terlalu manis/pahit"> Terlalu manis/pahit</label> &nbsp;
                        <label><input type="checkbox" name="kategori[]" value="Kemasan bocor"> Kemasan bocor</label>
                    </div>
                    <input type="text" name="catatan" class="form-control" placeholder="Tulis catatan keluhan..." style="margin-bottom: 8px;">
                    <button type="submit" class="btn btn-outline" style="width: 100%;">Kirim Keluhan</button>
                </form>
            </div>
        </div>
    </main>

    <script>
        function toggleMeja(tampil) {
            document.getElementById('boxNoMeja').style.display = tampil ? 'block' : 'none';
        }
    </script>

</body>
</html>