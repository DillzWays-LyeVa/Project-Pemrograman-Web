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
    <title>Pembayaran & Checkout - Kopken Coffee</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .role-banner {
            background: #EFEBE9;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .role-badge {
            background: var(--espresso);
            color: #fff;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .payment-option {
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: 0.2s;
            display: block;
        }
        .payment-option:hover {
            border-color: var(--caramel);
            background: #FFFBF7;
        }
        .payment-detail-box {
            background: #FAF6F0;
            border: 1px dashed var(--caramel);
            border-radius: 8px;
            padding: 14px;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        .qris-placeholder {
            width: 140px;
            height: 140px;
            background: #fff;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 10px auto;
            font-size: 0.8rem;
            color: var(--text-muted);
            border-radius: 8px;
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="container nav-wrapper">
            <a href="index.php" class="logo">☕ KOPKEN</a>
            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="menu.php">Katalog Menu</a></li>
                <li><a href="pembayaran.php" class="active">Pembayaran</a></li>
                <li><a href="login.php" class="btn btn-dark">Login</a></li>
            </ul>
        </div>
    </nav>

    <main class="container" style="margin-top: 24px;">
        
        <!-- SIMULASI SWITCH TAMPILAN PENGUNJUNG VS MEMBER (Untuk Preview) -->
        <div class="role-banner">
            <div>
                <span class="role-badge" id="labelRole">Mode: Pengunjung (Guest)</span>
                <span id="teksInfoRole" style="font-size: 0.9rem; margin-left: 8px;">
                    Pesan cepat tanpa login, atau masuk sebagai member untuk simpan riwayat.
                </span>
            </div>
            <div>
                <button type="button" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.85rem;" onclick="setMode('guest')">Lihat Mode Pengunjung</button>
                <button type="button" class="btn btn-dark" style="padding: 6px 12px; font-size: 0.85rem;" onclick="setMode('member')">Lihat Mode Member</button>
            </div>
        </div>

        <div class="checkout-grid">
            
            <!-- KOLOM KIRI: DATA PEMESAN & METODE PEMBAYARAN -->
            <div class="card-box">
                <h3 style="margin-bottom: 16px;">1. Informasi Pemesan</h3>

                <form action="proses_bayar.php" method="POST" enctype="multipart/form-data">
                    
                    <!-- IDENTITAS (BERBEDA ANTARA PENGUNJUNG & MEMBER) -->
                    <div id="formGuest">
                        <div class="form-group">
                            <label>Nama Pemesan (Wajib diisi untuk panggilan pesanan)</label>
                            <input type="text" name="nama_guest" class="form-control" placeholder="Contoh: Rina" required>
                        </div>
                        <div class="form-group">
                            <label>Nomor WhatsApp (Opsional - Info pesanan siap)</label>
                            <input type="tel" name="hp_guest" class="form-control" placeholder="08123456789">
                        </div>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 16px;">
                            Sudah punya akun member? <a href="login.php" style="color: var(--caramel); font-weight: 600;">Login di sini</a>
                        </p>
                    </div>

                    <div id="formMember" style="display: none;">
                        <div style="background: #E8F5E9; border: 1px solid #A5D6A7; padding: 12px; border-radius: 8px; margin-bottom: 16px;">
                            <strong style="color: var(--success);">✓ Login sebagai Member: Budi Santoso</strong><br>
                            <small>No. HP: 081298765432 • Riwayat transaksi otomatis tersimpan di akun Anda.</small>
                        </div>
                        <input type="hidden" name="id_user" value="101">
                    </div>

                    <!-- TIPE PESANAN -->
                    <div class="form-group">
                        <label>2. Tipe Pengambilan Pesanan</label>
                        <div class="radio-group">
                            <label class="radio-pill">
                                <input type="radio" name="tipe_pesanan" value="pickup" checked onclick="toggleMeja(false)"> Pickup (Ambil di Counter)
                            </label>
                            <label class="radio-pill">
                                <input type="radio" name="tipe_pesanan" value="dine_in" onclick="toggleMeja(true)"> Dine-in (Makan di Tempat)
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="boxMeja" style="display: none;">
                        <label>Nomor Meja</label>
                        <input type="text" name="nomor_meja" class="form-control" placeholder="Masukkan nomor meja (Contoh: 05)">
                    </div>

                    <!-- METODE PEMBAYARAN -->
                    <div class="form-group" style="margin-top: 20px;">
                        <label>3. Pilih Metode Pembayaran</label>

                        <!-- OPSI A: TRANSFER / QRIS -->
                        <label class="payment-option">
                            <input type="radio" name="metode" value="transfer" checked onclick="toggleBayar('transfer')">
                            <strong>Transfer Bank / QRIS Manual</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-left: 20px;">
                                Bayar sekarang & unggah bukti transfer agar langsung diproses barista.
                            </p>
                        </label>

                        <div id="detailTransfer" class="payment-detail-box">
                            <div style="text-align: center;">
                                <strong>Scan QRIS Kopken Coffee</strong>
                                <div class="qris-placeholder">[ GAMBAR QRIS ]</div>
                                <p>Atau Transfer BCA: <strong>1234567890</strong> (a.n. Kopken Coffee)</p>
                            </div>
                            <div class="form-group" style="margin-top: 12px; margin-bottom: 0;">
                                <label>Unggah Foto Bukti Transfer / QRIS:</label>
                                <input type="file" name="bukti_bayar" class="form-control" accept="image/*">
                            </div>
                        </div>

                        <!-- OPSI B: BAYAR DI KASIR -->
                        <label class="payment-option" style="margin-top: 12px;">
                            <input type="radio" name="metode" value="tunai" onclick="toggleBayar('tunai')">
                            <strong>Bayar di Kasir (Tunai)</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-left: 20px;">
                                Pesan dulu dari meja/rumah, lalu bayar tunai di kasir dalam 30 menit.
                            </p>
                        </label>

                        <div id="detailTunai" class="payment-detail-box" style="display: none;">
                            ℹ️ Setelah klik <strong>Buat Pesanan</strong>, Anda akan mendapatkan <strong>Kode Pesanan</strong>. Tunjukkan kode tersebut ke kasir untuk melakukan pembayaran tunai (batas waktu 30 menit).
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 16px; font-size: 1rem;">
                        Buat Pesanan & Bayar (Rp 39.000)
                    </button>
                </form>
            </div>

            <!-- KOLOM KANAN: RINGKASAN BELANJA -->
            <div>
                <div class="card-box">
                    <h3 style="margin-bottom: 14px;">Ringkasan Pesanan</h3>

                    <div class="cart-item">
                        <div>
                            <strong>Es Kopi Susu Gula Aren (Large)</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Less Sugar • Normal Ice • 1x</p>
                        </div>
                        <strong>Rp 21.000</strong>
                    </div>

                    <div class="cart-item">
                        <div>
                            <strong>Iced Matcha Latte (Regular)</strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted);">Normal Sugar • Less Ice • 1x</p>
                        </div>
                        <strong>Rp 18.000</strong>
                    </div>

                    <div style="margin-top: 16px; font-size: 0.95rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: var(--text-muted);">
                            <span>Subtotal (2 Item)</span>
                            <span>Rp 39.000</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: var(--text-muted);">
                            <span>Biaya Layanan</span>
                            <span>Rp 0</span>
                        </div>
                        <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 12px 0;">
                        <div style="display: flex; justify-content: space-between; font-size: 1.2rem;">
                            <strong>Total Bayar</strong>
                            <strong style="color: var(--caramel);">Rp 39.000</strong>
                        </div>
                    </div>
                </div>

                <!-- INFO KEUNTUNGAN MEMBER (MUNCUL SAAT MODE GUEST) -->
                <div id="promoMemberBox" class="card-box" style="margin-top: 16px; background: #FFFBF7; border-color: var(--caramel);">
                    <h4 style="color: var(--espresso);">🎁 Keuntungan Login Member</h4>
                    <ul style="font-size: 0.85rem; color: var(--text-muted); margin: 8px 0 12px 18px;">
                        <li>Pantau status pembuatan minuman secara real-time.</li>
                        <li>Simpan riwayat transaksi & struk digital.</li>
                        <li>Kirim masukan/keluhan langsung dari riwayat pesanan.</li>
                    </ul>
                    <a href="register.php" class="btn btn-outline" style="width: 100%; font-size: 0.85rem;">Daftar Member Gratis</a>
                </div>
            </div>

        </div>
    </main>

    <script>
        // Toggle Nomor Meja (Pickup vs Dine-in)
        function toggleMeja(isDineIn) {
            document.getElementById('boxMeja').style.display = isDineIn ? 'block' : 'none';
        }

        // Toggle Instruksi Pembayaran (Transfer/QRIS vs Tunai Kasir)
        function toggleBayar(metode) {
            document.getElementById('detailTransfer').style.display = (metode === 'transfer') ? 'block' : 'none';
            document.getElementById('detailTunai').style.display = (metode === 'tunai') ? 'block' : 'none';
        }

        // Simulasi Perpindahan View antara Pengunjung (Guest) dan Pelanggan (Member)
        function setMode(role) {
            if (role === 'member') {
                document.getElementById('labelRole').innerText = 'Mode: Pelanggan (Member)';
                document.getElementById('teksInfoRole').innerText = 'Data akun terisi otomatis & riwayat pesanan tersimpan.';
                document.getElementById('formGuest').style.display = 'none';
                document.getElementById('formMember').style.display = 'block';
                document.getElementById('promoMemberBox').style.display = 'none';
            } else {
                document.getElementById('labelRole').innerText = 'Mode: Pengunjung (Guest)';
                document.getElementById('teksInfoRole').innerText = 'Pesan cepat tanpa login, atau masuk sebagai member untuk simpan riwayat.';
                document.getElementById('formGuest').style.display = 'block';
                document.getElementById('formMember').style.display = 'none';
                document.getElementById('promoMemberBox').style.display = 'block';
            }
        }
    </script>

</body>
</html>