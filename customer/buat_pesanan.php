<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';
require '../config/functions.php';

// Halaman ini dapat digunakan member maupun pengunjung tanpa akun.
$isMember = isset($_SESSION['id_user']) && (($_SESSION['role'] ?? '') === 'pelanggan');
if (isset($_SESSION['id_user']) && !$isMember) {
    header('Location: ../view/index.php');
    exit;
}

$cartKey = 'cart_customer';

if (!isset($_SESSION[$cartKey])) {
    // Migrasi keranjang lama agar item yang sudah dipilih tidak hilang.
    $_SESSION[$cartKey] = $_SESSION['cart_cashier'] ?? [];
}

$error = '';
$buktiPembayaranPath = null;
$buktiPembayaranTemp = null;

$menuQuery = trim($_GET['cari_menu'] ?? '');
$selectedMenuId = trim($_GET['pilih_menu'] ?? '');
$allowedCategories = ['coffee', 'non-coffee', 'tea', 'food', 'snack', 'dessert'];
$selectedCategory = strtolower(trim($_GET['kategori'] ?? ''));
if (!in_array($selectedCategory, $allowedCategories, true)) {
    $selectedCategory = '';
}
$selectedMenu = null;

$idUser = $isMember ? (string) $_SESSION['id_user'] : null;
$namaPelanggan = $isMember ? trim((string) ($_SESSION['nama'] ?? 'Pelanggan')) : 'Pelanggan';
$namaPemesanMember = $isMember ? trim((string)($_SESSION['nama_pemesan_checkout'] ?? $namaPelanggan)) : '';
$ubahNamaPemesan = $isMember && !empty($_SESSION['ubah_nama_pemesan']);
$noHpPelanggan = null;

// Saldo poin hanya ditampilkan untuk member.
$saldoPoinMember = 0;
if ($isMember) {
    $stmtPoin = mysqli_prepare($conn, "SELECT poin FROM users WHERE id_user = ?");
    mysqli_stmt_bind_param($stmtPoin, 's', $idUser);
    mysqli_stmt_execute($stmtPoin);
    $dataPoinMember = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtPoin));
    mysqli_stmt_close($stmtPoin);
    $saldoPoinMember = (int)($dataPoinMember['poin'] ?? 0);
}

// Popup ditampilkan satu kali setelah pesanan berhasil disimpan.
$popupPesananBerhasil = $_SESSION['popup_pesanan_berhasil'] ?? null;
unset($_SESSION['popup_pesanan_berhasil']);






/* =========================================
   PROSES FORM
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $action = $_POST['action'] ?? '';

    /* UBAH NAMA PEMESAN MEMBER */

    if ($action === 'edit_name' && $isMember) {
        $_SESSION['ubah_nama_pemesan'] = true;
        header('Location: buat_pesanan.php');
        exit;
    } elseif ($action === 'save_name' && $isMember) {
        $namaBaru = trim($_POST['nama_pemesan_member'] ?? '');
        if ($namaBaru === '' || strlen($namaBaru) > 100) {
            $error = 'Nama pemesan wajib diisi (maksimal 100 karakter).';
        } else {
            $_SESSION['nama_pemesan_checkout'] = $namaBaru;
            unset($_SESSION['ubah_nama_pemesan']);
            header('Location: buat_pesanan.php');
            exit;
        }
    } elseif ($action === 'apply_points' && $isMember) {
        $poinInput = filter_var($_POST['poin_digunakan'] ?? 0, FILTER_VALIDATE_INT);
        $poinInput = ($poinInput === false) ? -1 : (int)$poinInput;
        $totalKeranjang = 0;
        foreach ($_SESSION[$cartKey] as $cartItem) {
            $stmtHarga = mysqli_prepare($conn, "SELECT harga FROM menu WHERE id_menu = ?");
            $idHarga = (string)$cartItem['id_menu'];
            mysqli_stmt_bind_param($stmtHarga, 's', $idHarga);
            mysqli_stmt_execute($stmtHarga);
            $hargaData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtHarga));
            mysqli_stmt_close($stmtHarga);
            $totalKeranjang += (int)($hargaData['harga'] ?? 0) * (int)$cartItem['jumlah'];
        }
        if ($poinInput < 0 || $poinInput > $saldoPoinMember || $poinInput > $totalKeranjang) {
            $error = 'Jumlah poin tidak valid. Periksa saldo poin dan subtotal pesanan.';
        } else {
            $_SESSION['poin_checkout_applied'] = $poinInput;
            header('Location: buat_pesanan.php');
            exit;
        }
    }

    /* TAMBAH MENU KE KERANJANG */

    elseif ($action === 'add') {

        $id = trim($_POST['id_menu'] ?? '');
        $qty = (int)($_POST['jumlah'] ?? 0);
        $size = $_POST['ukuran'] ?? '';
        $sugar = $_POST['level_gula'] ?? '';
        $ice = $_POST['level_es'] ?? '';
        $note = trim($_POST['catatan'] ?? '');

        // Kategori makanan tidak memakai varian minuman.
        // Semua keputusan dilakukan di PHP tanpa JavaScript.
        $categoryStmt = mysqli_prepare(
            $conn,
            "SELECT kategori FROM menu WHERE id_menu = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($categoryStmt, 's', $id);
        mysqli_stmt_execute($categoryStmt);
        $categoryRow = mysqli_fetch_assoc(mysqli_stmt_get_result($categoryStmt));
        mysqli_stmt_close($categoryStmt);

        $categoryName = strtolower(trim((string)($categoryRow['kategori'] ?? '')));
        $isFoodCategory = in_array($categoryName, ['food', 'snack', 'dessert'], true);

        if ($isFoodCategory) {
            // Kolom ENUM tetap memakai nilai default yang valid.
            $size = 'regular';
            $sugar = 'normal';
            $ice = 'normal';
        }

        if (
            $id === '' ||
            !$categoryRow ||
            $qty < 1 ||
            ($isFoodCategory === false && !in_array($size, ['regular', 'large'], true)) ||
            ($isFoodCategory === false && !in_array($sugar, ['normal', 'less_sugar', 'no_sugar'], true)) ||
            ($isFoodCategory === false && !in_array($ice, ['normal', 'less_ice', 'no_ice', 'hot'], true)) ||
            strlen($note) > 255
        ) {
            $error = 'Data menu atau pilihan varian tidak valid.';

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT nama_menu, stok, status
                 FROM menu
                 WHERE id_menu = ?"
            );

            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);

            $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            mysqli_stmt_close($stmt);

            $existingQty = 0;

            foreach ($_SESSION[$cartKey] as $cartItem) {
                if ((string)$cartItem['id_menu'] === $id) {
                    $existingQty += (int)$cartItem['jumlah'];
                }
            }

            if (
                !$menu ||
                $menu['status'] !== 'tersedia' ||
                (int)$menu['stok'] < ($existingQty + $qty)
            ) {
                $error = 'Stok menu tidak mencukupi. Stok terbaru: ' .
                    (int)($menu['stok'] ?? 0) . '.';

            } else {

                unset($_SESSION['poin_checkout_applied']);
                $_SESSION[$cartKey][] = [
                    'id_menu' => $id,
                    'kategori' => $categoryRow['kategori'],
                    'jumlah' => $qty,
                    'ukuran' => $size,
                    'level_gula' => $sugar,
                    'level_es' => $ice,
                    'catatan' => $note
                ];

                $redirectParams = [];
                $redirectSearch = trim($_POST['cari_menu'] ?? '');
                $redirectCategory = strtolower(trim($_POST['kategori'] ?? ''));
                if ($redirectSearch !== '') {
                    $redirectParams['cari_menu'] = $redirectSearch;
                }
                if (in_array($redirectCategory, $allowedCategories, true)) {
                    $redirectParams['kategori'] = $redirectCategory;
                }
                header('Location: buat_pesanan.php' . ($redirectParams ? '?' . http_build_query($redirectParams) : ''));

                exit;
            }
        }
    }


    /* UBAH JUMLAH MENU */

    elseif ($action === 'update_qty') {

        $index = (int)($_POST['index'] ?? -1);
        $newQty = (int)($_POST['jumlah_baru'] ?? 0);

        if (isset($_SESSION[$cartKey][$index])) {

            if ($newQty < 1) {

                unset($_SESSION[$cartKey][$index]);

                $_SESSION[$cartKey] = array_values($_SESSION[$cartKey]);

            } else {

                $idMenu = (string) $_SESSION[$cartKey][$index]['id_menu'];

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT stok, status
                     FROM menu
                     WHERE id_menu = ?"
                );

                mysqli_stmt_bind_param($stmt, 's', $idMenu);
                mysqli_stmt_execute($stmt);

                $menuStock = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt)
                );

                mysqli_stmt_close($stmt);

                $totalQty = 0;

                foreach ($_SESSION[$cartKey] as $i => $cartItem) {

                    if ((string)$cartItem['id_menu'] === $idMenu) {

                        $totalQty += ($i === $index)
                            ? $newQty
                            : (int)$cartItem['jumlah'];
                    }
                }

                if (
                    !$menuStock ||
                    $menuStock['status'] !== 'tersedia' ||
                    $totalQty > (int)$menuStock['stok']
                ) {
                    $error = 'Jumlah melebihi stok yang tersedia.';

                } else {

                    $_SESSION[$cartKey][$index]['jumlah'] = $newQty;
                }
            }
        }

        if ($error === '') {
            header('Location: buat_pesanan.php');
            exit;
        }
    }


    /* HAPUS MENU */

    elseif ($action === 'remove') {

        $index = (int)($_POST['index'] ?? -1);

        if (isset($_SESSION[$cartKey][$index])) {

            unset($_SESSION['poin_checkout_applied']);
            unset($_SESSION[$cartKey][$index]);

            $_SESSION[$cartKey] = array_values($_SESSION[$cartKey]);
        }

        header('Location: buat_pesanan.php');
        exit;
    }


    /* =====================================
       CHECKOUT TRANSAKSI
    ===================================== */

    elseif ($action === 'checkout') {

        // Member memakai identitas akun; non-member mengisi identitas saat checkout.
        $customerName = $isMember ? trim((string)($_SESSION['nama_pemesan_checkout'] ?? $namaPelanggan)) : trim($_POST['nama_pemesan'] ?? '');
        $noHpPelanggan = $isMember ? '' : trim($_POST['no_hp_pemesan'] ?? '');
        $userId = $isMember ? $idUser : null;

        $orderType = $_POST['tipe_pesanan'] ?? '';
        $method = $_POST['metode'] ?? '';
        $transferType = $_POST['jenis_transfer'] ?? '';
        $poinDiminta = $isMember ? (int)($_SESSION['poin_checkout_applied'] ?? 0) : 0;

        if (empty($_SESSION[$cartKey])) {
            $error = 'Keranjang masih kosong.';

        } elseif (!in_array($orderType, ['pickup', 'dine_in'], true)) {
            $error = 'Tipe pesanan tidak valid.';

        } elseif (!in_array($method, ['tunai', 'non_tunai'], true)) {
            $error = 'Metode pembayaran tidak valid.';

        } elseif (
            $method === 'non_tunai' &&
            !in_array($transferType, ['qris'], true)
        ) {
            $error = 'Pilih kanal pembayaran non-tunai.';

        } elseif (
            $method === 'non_tunai' &&
            (
                !isset($_FILES['bukti_pembayaran']) ||
                $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK
            )
        ) {
            $error = 'Upload bukti pembayaran non-tunai terlebih dahulu.';

        } elseif (
            $method === 'non_tunai' &&
            (int)($_FILES['bukti_pembayaran']['size'] ?? 0) > 3 * 1024 * 1024
        ) {
            $error = 'Ukuran bukti pembayaran maksimal 3 MB.';

        } elseif (
            $method === 'non_tunai' &&
            !in_array(
                (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['bukti_pembayaran']['tmp_name']),
                ['image/jpeg', 'image/png', 'image/webp'],
                true
            )
        ) {
            $error = 'Bukti pembayaran harus berupa JPG, PNG, atau WEBP.';

        }


        /* VALIDASI IDENTITAS PELANGGAN */

        if ($error === '' && ($customerName === '' || strlen($customerName) > 100)) {
            $error = 'Nama pemesan wajib diisi (maksimal 100 karakter).';
        } elseif ($error === '' && !$isMember && ($noHpPelanggan === '' || strlen($noHpPelanggan) > 20 || !preg_match('/^[0-9+() .-]{8,20}$/', $noHpPelanggan))) {
            $error = 'Nomor HP wajib diisi dengan format yang valid.';
        }


        /* SIMPAN TRANSAKSI */

        if ($error === '') {

            mysqli_begin_transaction($conn);
            $namaKunciPembayaran = null;
            $idPesananLockHeld = false;

            try {

                $quantities = [];

                foreach ($_SESSION[$cartKey] as $item) {

                    $id = (string) $item['id_menu'];

                    $quantities[$id] =
                        ($quantities[$id] ?? 0) + (int)$item['jumlah'];
                }

                ksort($quantities);

                $menuData = [];

                foreach ($quantities as $id => $qty) {

                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT nama_menu, harga, stok, status
                         FROM menu
                         WHERE id_menu = ?
                         FOR UPDATE"
                    );

                    mysqli_stmt_bind_param($stmt, 's', $id);
                    mysqli_stmt_execute($stmt);

                    $menu = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($stmt)
                    );

                    mysqli_stmt_close($stmt);

                    if (
                        !$menu ||
                        $menu['status'] !== 'tersedia' ||
                        (int)$menu['stok'] < $qty
                    ) {
                        throw new Exception(
                            'Stok ' .
                            ($menu['nama_menu'] ?? 'menu') .
                            ' tidak mencukupi. Stok saat ini: ' .
                            (int)($menu['stok'] ?? 0) . '.'
                        );
                    }

                    $menuData[$id] = $menu;
                }


                /* HITUNG TOTAL */

                $details = [];
                $total = 0;

                foreach ($_SESSION[$cartKey] as $item) {

                    $id = (string) $item['id_menu'];
                    $qty = (int)$item['jumlah'];

                    $subtotal = (int)$menuData[$id]['harga'] * $qty;

                    $total += $subtotal;

                    $details[] = [
                        $id,
                        $item['ukuran'],
                        $item['level_gula'],
                        $item['level_es'],
                        $item['catatan'],
                        $qty,
                        $subtotal
                    ];
                }


                /* VALIDASI DAN PERHITUNGAN POIN MEMBER */

                $saldoPoin = 0;
                $poinDigunakan = 0;
                $potonganPoin = 0;

                if ($poinDiminta < 0) {
                    throw new Exception('Jumlah poin tidak boleh kurang dari 0.');
                }

                if ($isMember) {
                    // Kunci saldo agar dua checkout bersamaan tidak memakai saldo yang sama.
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT poin FROM users WHERE id_user = ? FOR UPDATE"
                    );
                    mysqli_stmt_bind_param($stmt, 's', $userId);
                    mysqli_stmt_execute($stmt);
                    $dataPoin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    mysqli_stmt_close($stmt);

                    if (!$dataPoin) {
                        throw new Exception('Data member tidak ditemukan.');
                    }

                    $saldoPoin = (int)$dataPoin['poin'];

                    if ($poinDiminta > $saldoPoin) {
                        throw new Exception('Saldo poin kamu tidak mencukupi.');
                    }

                    if ($poinDiminta > $total) {
                        throw new Exception('Poin yang digunakan tidak boleh melebihi total belanja.');
                    }

                    $poinDigunakan = $poinDiminta;
                    // Ketentuan: 1 poin bernilai Rp1.
                    $potonganPoin = $poinDigunakan;
                } elseif ($poinDiminta > 0) {
                    throw new Exception('Poin hanya dapat digunakan oleh member.');
                }

                $totalBayar = $total - $potonganPoin;
                // Poin diperoleh 1 untuk setiap Rp10 belanja setelah diskon.
                // Poin ini dicatat pada pesanan dan baru ditambahkan ke saldo
                // ketika status pesanan berubah menjadi selesai.
                $poinDidapat = $isMember ? (int)floor($totalBayar / 10) : 0;

                /* DATA PESANAN */
                $code = buatIdPesanan($conn);
                $idPesananLockHeld = true;

                $orderStatus = 'menunggu_konfirmasi';
                $paymentStatus = 'menunggu';

                // Kolom metode pada database masih memakai enum tunai/transfer.
                $methodDb = $method === 'non_tunai' ? 'transfer' : 'tunai';


                /* INSERT PESANAN */

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO pesanan
                    (
                        id_pesanan,
                        id_user,
                        nama_pemesan,
                        no_hp_pemesan,
                        tipe_pesanan,
                        total_harga,
                        status_pesanan,
                        poin_didapat,
                        poin_digunakan
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssssisii',
                    $code,
                    $userId,
                    $customerName,
                    $noHpPelanggan,
                    $orderType,
                    $totalBayar,
                    $orderStatus,
                    $poinDidapat,
                    $poinDigunakan
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Kurangi poin yang ditukar. Jika transaksi gagal, rollback akan mengembalikannya.
                if ($isMember && $poinDigunakan > 0) {
                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users SET poin = poin - ? WHERE id_user = ? AND poin >= ?"
                    );
                    mysqli_stmt_bind_param($stmt, 'isi', $poinDigunakan, $userId, $poinDigunakan);
                    mysqli_stmt_execute($stmt);
                    if (mysqli_stmt_affected_rows($stmt) !== 1) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Saldo poin berubah. Silakan coba checkout kembali.');
                    }
                    mysqli_stmt_close($stmt);
                }

                // id_pesanan bertipe VARCHAR, jadi gunakan kode pesanan langsung.
                $orderId = $code;


                /* INSERT DETAIL PESANAN */

                foreach ($details as $d) {

                    [
                        $id,
                        $size,
                        $sugar,
                        $ice,
                        $note,
                        $qty,
                        $subtotal
                    ] = $d;

                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO detail_pesanan
                        (
                            id_pesanan,
                            id_menu,
                            ukuran,
                            level_gula,
                            level_es,
                            catatan,
                            jumlah,
                            subtotal
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        'ssssssii',
                        $orderId,
                        $id,
                        $size,
                        $sugar,
                        $ice,
                        $note,
                        $qty,
                        $subtotal
                    );

                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }


                /* KURANGI STOK */

                foreach ($quantities as $id => $qty) {

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE menu
                         SET stok = stok - ?
                         WHERE id_menu = ?
                         AND stok >= ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        'isi',
                        $qty,
                        $id,
                        $qty
                    );

                    mysqli_stmt_execute($stmt);

                    if (mysqli_stmt_affected_rows($stmt) !== 1) {

                        mysqli_stmt_close($stmt);

                        throw new Exception(
                            'Stok berubah saat transaksi disimpan. Silakan ulangi.'
                        );
                    }

                    mysqli_stmt_close($stmt);


                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE menu
                         SET status = IF(stok = 0, 'habis', 'tersedia')
                         WHERE id_menu = ?"
                    );

                    mysqli_stmt_bind_param($stmt, 's', $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }


                /* SIMPAN FILE BUKTI PEMBAYARAN NON-TUNAI */

                if ($method === 'non_tunai') {
                    $folderBukti = __DIR__ . '/../assets/bukti_pembayaran/';

                    if (
                        !is_dir($folderBukti) &&
                        !mkdir($folderBukti, 0755, true) &&
                        !is_dir($folderBukti)
                    ) {
                        throw new Exception('Folder bukti pembayaran gagal dibuat.');
                    }

                    $ekstensiBukti = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    $mimeBukti = (new finfo(FILEINFO_MIME_TYPE))
                        ->file($_FILES['bukti_pembayaran']['tmp_name']);

                    if (!isset($ekstensiBukti[$mimeBukti])) {
                        throw new Exception('Format bukti pembayaran tidak valid.');
                    }

                    $namaFileBukti = 'bukti_' . date('YmdHis') . '_' .
                        bin2hex(random_bytes(5)) . '.' . $ekstensiBukti[$mimeBukti];

                    $buktiPembayaranTemp = $folderBukti . $namaFileBukti;

                    if (!move_uploaded_file(
                        $_FILES['bukti_pembayaran']['tmp_name'],
                        $buktiPembayaranTemp
                    )) {
                        throw new Exception('Bukti pembayaran gagal diunggah.');
                    }

                    $buktiPembayaranPath = 'assets/bukti_pembayaran/' . $namaFileBukti;
                }

                /* INSERT PEMBAYARAN */

                $hasilIDPembayaran = buatIdPembayaran($conn, $methodDb);
                $idPembayaran = $hasilIDPembayaran['id'];
                $namaKunciPembayaran = $hasilIDPembayaran['lock'];

                // Simpan pembayaran tanpa kolom uang diterima dan kembalian.
                // tanggal_bayar menggunakan DEFAULT CURRENT_TIMESTAMP.
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO pembayaran
                    (
                        id_pembayaran,
                        id_pesanan,
                        metode,
                        jumlah_bayar,
                        status_bayar,
                        bukti_pembayaran
                    )
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssiss',
                    $idPembayaran,
                    $orderId,
                    $methodDb,
                    $totalBayar,
                    $paymentStatus,
                    $buktiPembayaranPath
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);


                /* SELESAI */

                mysqli_commit($conn);

                lepasKunciIdPesanan($conn, 'sempat_id_pesanan');
                $idPesananLockHeld = false;

                lepasKunciPembayaran($conn, $namaKunciPembayaran);
                $namaKunciPembayaran = null;

                $_SESSION[$cartKey] = [];
                unset($_SESSION['poin_checkout_applied']);
                unset($_SESSION['nama_pemesan_checkout'], $_SESSION['ubah_nama_pemesan']);

                // Popup hanya ditampilkan sekali setelah checkout berhasil.
                $_SESSION['popup_pesanan_berhasil'] = [
                    'id_pesanan' => $code,
                    'pesan' => 'Pesanan berhasil dibuat dan sedang menunggu konfirmasi kasir.',
                    'tujuan' => $isMember ? 'cust_dashboard.php' : '../view/index.php'
                ];

                header('Location: ' . ($isMember ? 'cust_dashboard.php' : 'buat_pesanan.php'));
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conn);

                if ($idPesananLockHeld) {
                    lepasKunciIdPesanan($conn, 'sempat_id_pesanan');
                    $idPesananLockHeld = false;
                }

                if (!empty($buktiPembayaranTemp) && is_file($buktiPembayaranTemp)) {
                    unlink($buktiPembayaranTemp);
                }

                if (!empty($namaKunciPembayaran)) {
                    lepasKunciPembayaran($conn, $namaKunciPembayaran);
                    $namaKunciPembayaran = null;
                }

                $error = $e->getMessage();
            }
        }
    }
}


/* =========================================
   PENCARIAN MENU
========================================= */

$menuKeyword = '%' . $menuQuery . '%';
$categoryFilter = $selectedCategory;

$menuStmt = mysqli_prepare(
    $conn,
    "SELECT id_menu, nama_menu, kategori, harga, stok, foto
     FROM menu
     WHERE status = 'tersedia'
       AND stok > 0
       AND (? = '' OR LOWER(kategori) = ?)
       AND (? = '' OR nama_menu LIKE ? OR kategori LIKE ?)
     ORDER BY nama_menu
     LIMIT 60"
);

mysqli_stmt_bind_param(
    $menuStmt,
    'sssss',
    $categoryFilter,
    $categoryFilter,
    $menuQuery,
    $menuKeyword,
    $menuKeyword
);

mysqli_stmt_execute($menuStmt);
$menus = mysqli_stmt_get_result($menuStmt);


/* =========================================
   DETAIL MENU TERPILIH
========================================= */

if ($selectedMenuId !== '') {

    $selectedStmt = mysqli_prepare(
        $conn,
        "SELECT id_menu, nama_menu, kategori, deskripsi, harga, stok, foto
         FROM menu
         WHERE id_menu = ?
         AND status = 'tersedia'
         AND stok > 0
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $selectedStmt,
        's',
        $selectedMenuId
    );

    mysqli_stmt_execute($selectedStmt);

    $selectedMenu = mysqli_fetch_assoc(
        mysqli_stmt_get_result($selectedStmt)
    );

    mysqli_stmt_close($selectedStmt);
}


/* =========================================
   HITUNG KERANJANG
========================================= */

$cartRows = [];
$total = 0;

foreach ($_SESSION[$cartKey] as $index => $item) {

    $id = (string) $item['id_menu'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT nama_menu, harga
         FROM menu
         WHERE id_menu = ?"
    );

    mysqli_stmt_bind_param($stmt, 's', $id);
    mysqli_stmt_execute($stmt);

    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    if ($menu) {

        $subtotal = (int)$menu['harga'] * (int)$item['jumlah'];

        $total += $subtotal;

        $cartRows[] = [
            'index' => $index,
            'menu' => $menu,
            'item' => $item,
            'subtotal' => $subtotal
        ];
    }
}

$cartItemCount = count($cartRows);
$poinPreview = $isMember
    ? max(0, min((int)($_SESSION['poin_checkout_applied'] ?? 0), $saldoPoinMember, $total))
    : 0;
$nilaiInputPoin = $isMember ? (int)($_SESSION['poin_checkout_applied'] ?? 0) : 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pesanan Baru - SEMPAT Coffee</title>


    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --coffee-dark: #3e2b20;
            --coffee: #65452f;
            --caramel: #a87950;
            --cream: #f8f4ed;
            --paper: #fffdf9;
            --line: #eee3d6;
            --muted: #927963;
        }

        body {
            background: var(--cream);
            color: var(--coffee-dark);
            font-family: 'DM Sans', sans-serif;
        }

        .admin-main {
            min-width: 0;
            padding: 34px;
        }

        .page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 25px;
        }

        .page-heading h1 {
            margin: 6px 0 7px;
            color: var(--coffee-dark);
            font-family: 'Playfair Display', serif;
            font-size: 30px;
        }

        .page-heading p,
        .muted {
            color: var(--muted);
            line-height: 1.6;
        }

        .eyebrow {
            color: var(--caramel);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.8px;
        }

        .transaction-container {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(360px, 0.9fr);
            align-items: start;
            gap: 22px;
        }

        .transaction-container > div {
            display: grid;
            gap: 22px;
            min-width: 0;
        }

        .panel {
            padding: 24px;
            border: 1px solid var(--line);
            border-radius: 15px;
            background: var(--paper);
            box-shadow: 0 5px 18px #4c311e08;
        }

        .panel h2 {
            margin: 0 0 8px;
            color: var(--coffee-dark);
            font-family: 'Playfair Display', serif;
            font-size: 21px;
        }

        .cashier-section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
        }

        .cashier-section-heading h2 {
            margin: 5px 0;
        }

        .cashier-search-form,
        .search-box {
            display: flex;
            gap: 10px;
            margin: 18px 0;
        }

        .form-control {
            width: 100%;
            min-width: 0;
            padding: 12px 14px;
            border: 1px solid #e5d8c9;
            border-radius: 9px;
            background: #fff;
            color: var(--coffee-dark);
            font: 14px 'DM Sans', sans-serif;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--caramel);
            box-shadow: 0 0 0 3px #a8795018;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border: 0;
            border-radius: 9px;
            font: 600 13px 'DM Sans', sans-serif;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .btn-dark {
            flex-shrink: 0;
            background: var(--coffee-dark);
            color: #fff;
        }

        .btn-dark:hover {
            background: var(--coffee);
        }

        .btn-primary {
            background: var(--caramel);
            color: #fff;
        }

        .btn-primary:hover {
            background: #91633f;
        }

        .btn-block {
            width: 100%;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .cashier-result-label {
            margin: 17px 0 12px;
            font-size: 13px;
        }

        .cashier-category-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 16px 0 14px;
        }

        .cashier-category-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 13px;
            border: 1px solid var(--line);
            border-radius: 20px;
            background: #fff;
            color: var(--coffee);
            font: 600 12px 'DM Sans', sans-serif;
            text-decoration: none;
            white-space: nowrap;
            transition: .2s ease;
        }

        .cashier-category-btn:hover,
        .cashier-category-btn.active {
            border-color: var(--caramel);
            background: var(--caramel);
            color: #fff;
        }

        .cashier-product-grid {
            display: flex;
            gap: 13px;
            margin-top: 15px;
            padding: 3px 2px 12px;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-behavior: smooth;
            scrollbar-width: thin;
            scrollbar-color: #c7a889 #f4eadf;
        }

        .cashier-product-grid .cashier-product-card {
            flex: 0 0 135px;
            width: 135px;
        }

        .cashier-product-card {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            color: var(--coffee-dark);
            text-decoration: none;
            transition: 0.2s ease;
        }

        .cashier-product-card:hover,
        .cashier-product-card.active {
            border-color: var(--caramel);
            box-shadow: 0 5px 15px #4c311e12;
            transform: translateY(-2px);
        }

        .cashier-product-image {
            height: 115px;
            overflow: hidden;
            background: #f1e8dc;
        }

        .cashier-product-image img,
        .cashier-detail-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cashier-product-name {
            padding: 12px;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.45;
        }

        .cashier-no-image {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #ead8c4, #f7eee3);
            color: var(--coffee);
            font-family: 'Playfair Display', serif;
            font-size: 18px;
        }

        .cashier-no-image small {
            margin-top: 3px;
            font-family: 'DM Sans', sans-serif;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .cashier-empty-menu,
        .cashier-cart-empty {
            padding: 30px 18px;
            border: 1px dashed #ddcbb8;
            border-radius: 11px;
            background: #fcf8f2;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        .cashier-detail-card {
            margin-top: 23px;
            padding: 20px;
            border: 1px solid #e8d7c5;
            border-radius: 13px;
            background: #fcf8f2;
        }

        .cashier-detail-header h3 {
            margin-top: 7px;
            color: var(--coffee-dark);
            font-family: 'Playfair Display', serif;
            font-size: 20px;
        }

        .cashier-detail-content {
            display: grid;
            grid-template-columns: 130px 1fr;
            gap: 18px;
            margin: 18px 0;
        }

        .cashier-detail-image {
            height: 130px;
            overflow: hidden;
            border-radius: 10px;
            background: #f1e8dc;
        }

        .cashier-detail-info h2 {
            margin: 5px 0;
            color: var(--caramel);
            font-family: 'DM Sans', sans-serif;
            font-size: 21px;
        }

        .cashier-detail-info p {
            margin-top: 8px;
            font-size: 12px;
        }

        .cashier-detail-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .form-group {
            min-width: 0;
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #654b38;
            font-size: 13px;
            font-weight: 700;
        }

        .cashier-option-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .cashier-option-list label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 10px;
            margin: 0;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: white;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
        }

        .cashier-option-list input {
            accent-color: var(--caramel);
        }

        .cashier-detail-form .btn-block {
            grid-column: 1 / -1;
        }

        .member-pick-list {
            display: grid;
            gap: 8px;
            margin: 14px 0;
            padding: 0;
            list-style: none;
        }

        .member-pick-list li {
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: #fff;
        }

        .member-pick-list label {
            display: block;
            color: var(--coffee-dark);
            cursor: pointer;
            font-size: 13px;
        }

        .member-pick-list input {
            margin-right: 7px;
            accent-color: var(--caramel);
        }

        .member-pick-list small {
            display: inline-block;
            margin: 5px 0 0 23px;
            color: var(--muted);
            font-size: 11px;
        }

        .cashier-cart-count {
            padding: 7px 11px;
            border-radius: 20px;
            background: #f3e7d9;
            color: var(--coffee);
            font-size: 11px;
            font-weight: 700;
        }

        .cashier-cart-list {
            display: grid;
            gap: 15px;
        }

        .cashier-cart-item {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            padding: 15px 0;
            border-bottom: 1px solid var(--line);
        }

        .cashier-cart-info h3 {
            margin-bottom: 5px;
            color: var(--coffee-dark);
            font-size: 14px;
        }

        .cashier-cart-info p,
        .cashier-unit-price {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.5;
        }

        .cashier-cart-controls {
            display: flex;
            align-items: center;
            gap: 9px;
            align-self: start;
        }

        .cashier-qty-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border: 1px solid #e5d8c9;
            border-radius: 7px;
            background: white;
            color: var(--coffee);
            font-size: 17px;
            cursor: pointer;
        }

        .cashier-qty-number {
            min-width: 15px;
            color: var(--coffee-dark);
            font-size: 13px;
            text-align: center;
        }

        .cashier-cart-subtotal {
            grid-column: 1 / -1;
            display: flex;
            justify-content: space-between;
            color: var(--muted);
            font-size: 12px;
        }

        .cashier-cart-subtotal strong {
            color: var(--coffee-dark);
        }

        .cashier-cart-remove {
            grid-column: 1 / -1;
            text-align: right;
        }

        .cashier-cart-remove button {
            padding: 5px 0;
            border: 0;
            background: transparent;
            color: #a33d32;
            font: 600 11px 'DM Sans', sans-serif;
            cursor: pointer;
        }

        .cashier-cart-total {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding-top: 18px;
            margin-top: 17px;
            border-top: 1px dashed #ddcbb8;
            color: var(--coffee-dark);
            font-size: 13px;
        }

        .cashier-cart-total strong {
            color: var(--caramel);
            font-size: 19px;
        }

        .notice {
            padding: 13px 15px;
            margin: 15px 0;
            border: 1px solid #ead9c6;
            border-radius: 9px;
            background: #fcf6ed;
            color: #765a43;
            font-size: 12px;
            line-height: 1.6;
        }

        .notice strong {
            display: block;
            margin: 5px 0;
            color: var(--coffee-dark);
            font-size: 17px;
        }

        .notice p {
            margin-top: 7px;
        }

        .alert-error {
            padding: 13px 16px;
            margin-bottom: 20px;
            border: 1px solid #edc9c2;
            border-radius: 9px;
            background: #fff1ee;
            color: #a33d32;
            font-size: 13px;
        }

        @media (max-width: 1100px) {
            .transaction-container {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        @media (max-width: 700px) {
            .admin-main {
                padding: 22px 16px;
            }

            .panel {
                padding: 18px;
            }

            .page-heading h1 {
                font-size: 25px;
            }

            .cashier-detail-content {
                grid-template-columns: 100px 1fr;
            }

            .cashier-detail-image {
                height: 100px;
            }
        }

        @media (max-width: 480px) {
            .cashier-search-form,
            .search-box {
                flex-direction: column;
            }

            .cashier-detail-form {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .cashier-product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .cashier-cart-item {
                grid-template-columns: 1fr;
            }

            .cashier-cart-controls {
                justify-self: start;
            }
        }


        /* Perapian layout dan form transaksi */
        .admin-layout {
            display: flex;
            min-height: 100vh;
            align-items: stretch;
        }

        .cashier-sidebar,
        .admin-sidebar,
        .sidebar {
            flex: 0 0 245px;
            width: 245px;
            min-height: 100vh;
            box-sizing: border-box;
            padding: 25px 18px;
            background: #3e2b20;
            color: #fffaf4;
        }

        .cashier-sidebar a,
        .admin-sidebar a,
        .sidebar a {
            display: block;
            padding: 11px 13px;
            margin: 5px 0;
            border-radius: 8px;
            color: #f8eee3;
            text-decoration: none;
            font-size: 13px;
        }

        .cashier-sidebar a:hover,
        .admin-sidebar a:hover,
        .sidebar a:hover {
            background: #65452f;
        }

        .admin-main {
            flex: 1;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .transaction-container {
            width: 100%;
            grid-template-columns: minmax(0, 1.35fr) minmax(360px, .9fr);
        }

        .transaction-container > div {
            min-width: 0;
        }

        .panel {
            box-sizing: border-box;
        }

        .form-control {
            box-sizing: border-box;
            min-height: 43px;
        }

        .customer-type-options,
        .payment-method-options,
        .payment-channel-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .customer-type-options label,
        .payment-method-options label,
        .payment-channel-options label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 14px;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: #fff;
            color: var(--coffee-dark);
            font-size: 13px;
            cursor: pointer;
        }

        .customer-type-options input,
        .payment-method-options input,
        .payment-channel-options input,
        .payment-confirm-check input {
            accent-color: var(--caramel);
        }

        .member-search-area,
        .non-member-name,
        .noncash-payment-area,
        .qris-confirmation {
            display: none;
        }

        /* CSS :has() membuat bagian yang sesuai pilihan terlihat tanpa JavaScript. */
        .panel:has(input[name="jenis_pelanggan"][value="member"]:checked) .member-search-area {
            display: block;
        }

        .panel:has(input[name="jenis_pelanggan"][value="non_member"]:checked) .non-member-name {
            display: block;
        }

        .panel:has(input[name="metode"][value="non_tunai"]:checked) .noncash-payment-area {
            display: block;
        }

        .noncash-payment-area:has(input[name="jenis_transfer"]:checked) .qris-confirmation {
            display: block;
        }

        .change-result strong {
            color: #28643a;
            font-size: 22px;
        }

        .member-search-form {
            margin: 10px 0;
        }

        .member-result-title {
            margin: 10px 0;
        }

        .member-pick-list li label {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .member-pick-list li span {
            display: block;
        }

        .member-pick-list small {
            display: block;
            margin: 5px 0 0;
        }

        .qris-confirmation {
            padding: 14px;
            margin-top: 14px;
            border: 1px dashed #ddcbb8;
            border-radius: 10px;
            background: #fcf8f2;
        }

        .qris-confirmation img {
            display: block;
            width: min(100%, 220px);
            height: auto;
            margin: 12px auto;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fff;
            object-fit: contain;
        }

        .payment-confirm-check {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            color: var(--coffee-dark);
            font-size: 12px;
            line-height: 1.5;
            cursor: pointer;
        }

        @media (max-width: 1100px) {
            .transaction-container {
                grid-template-columns: minmax(0, 1fr);
            }
        }


        .popup-overlay { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 20px; background: rgba(35, 24, 18, .58); }
        .popup-card { width: min(100%, 420px); padding: 32px 28px; border-radius: 18px; background: #fffdf9; text-align: center; box-shadow: 0 18px 55px #24160f35; }
        .popup-icon { display: grid; place-items: center; width: 58px; height: 58px; margin: 0 auto 16px; border-radius: 50%; background: #e6f3e8; color: #347548; font-size: 30px; font-weight: 700; }
        .popup-card h2 { margin: 0 0 10px; color: #3e2b20; font-family: 'Playfair Display', serif; }
        .popup-card p { color: #927963; line-height: 1.7; font-size: 14px; }
        .popup-order-id { display: block; margin: 16px 0 22px; color: #65452f; font-weight: 700; font-size: 13px; }
        .popup-button { display: inline-flex; justify-content: center; min-width: 130px; padding: 12px 22px; border-radius: 9px; background: #65452f; color: white; text-decoration: none; font-weight: 700; }
        .popup-button:hover { background: #a87950; }
    

/* SEMPAT COFFEE — CUTE MODERN CHERRY NOIR (shared design system) */
:root{--sc-ink:#242124;--sc-cherry:#C52E50;--sc-cherry-dark:#9F2440;--sc-ivory:#F5F2EF;--sc-blush:#F3DDE2;--sc-white:#FFFCFA;--sc-stone:#D9D5D2;--sc-muted:#82777C;--sc-shadow:0 12px 32px rgba(65,24,37,.09);--sc-radius:22px}
*{box-sizing:border-box}
body{font-family:'Open Sans',sans-serif!important;background:var(--sc-ivory)!important;color:var(--sc-ink)!important}
h1,h2,h3,h4,.page-heading h1,.cashier-section-heading h2{font-family:'Bebas Neue',sans-serif!important;letter-spacing:.035em;color:var(--sc-ink)!important}
.admin-layout{display:block!important;min-height:100vh!important;background:var(--sc-ivory)!important}
.admin-main{width:min(1280px,calc(100% - 56px))!important;max-width:1280px!important;margin:0 auto!important;padding:36px 0 70px!important;background:transparent!important}
.page-heading{margin:0 0 25px!important;padding:26px 30px!important;border-radius:24px!important;background:linear-gradient(115deg,var(--sc-white),#F9E8EC)!important;border:1px solid #F0E0E4!important;box-shadow:var(--sc-shadow)!important}
.page-heading .eyebrow,.eyebrow{color:var(--sc-cherry)!important;letter-spacing:.15em;font-weight:800}
.page-heading h1{font-size:clamp(38px,5vw,58px)!important;line-height:1!important;margin:8px 0!important}
.page-heading p{color:var(--sc-muted)!important;font-size:14px!important}
.transaction-container{display:grid!important;grid-template-columns:minmax(0,1.25fr) minmax(340px,.85fr)!important;gap:22px!important;align-items:start!important}
.panel,.cashier-product-panel,.cashier-detail-card{background:var(--sc-white)!important;border:1px solid #EDE0E3!important;border-radius:var(--sc-radius)!important;box-shadow:var(--sc-shadow)!important;padding:22px!important}
.cashier-section-heading h2{font-size:34px!important;margin:4px 0!important}
.muted{color:var(--sc-muted)!important}
.cashier-category-list{display:flex!important;flex-wrap:wrap!important;gap:9px!important;margin:18px 0!important}
.cashier-category-btn{border:1px solid #E7D7DC!important;border-radius:999px!important;background:#fff!important;color:#6F5960!important;padding:9px 16px!important;font:700 12px 'Open Sans',sans-serif!important}
.cashier-category-btn.active,.cashier-category-btn[aria-pressed="true"]{background:var(--sc-cherry)!important;color:#fff!important;border-color:var(--sc-cherry)!important}
.cashier-search-form{display:flex!important;gap:9px!important;flex-wrap:wrap}
input,select,textarea,.form-control{font-family:'Open Sans',sans-serif!important;border:1px solid var(--sc-stone)!important;border-radius:12px!important;background:#fff!important;color:var(--sc-ink)!important;box-shadow:none!important}
input:focus,select:focus,textarea:focus,.form-control:focus{border-color:var(--sc-cherry)!important;box-shadow:0 0 0 4px rgba(197,46,80,.10)!important}
.btn,.btn-primary,.btn-dark,.btn-block,.popup-button{border-radius:999px!important;font-family:'Open Sans',sans-serif!important;font-weight:800!important}
.btn-primary,.btn-dark,.btn-block,.popup-button{background:var(--sc-cherry)!important;border-color:var(--sc-cherry)!important;color:#fff!important}
.btn-primary:hover,.btn-dark:hover,.btn-block:hover,.popup-button:hover{background:var(--sc-cherry-dark)!important;border-color:var(--sc-cherry-dark)!important}
.cashier-product-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:13px!important;overflow:visible!important;padding:4px 0 12px!important}
.cashier-product-card{display:flex!important;flex-direction:column!important;width:auto!important;min-width:0!important;flex:initial!important;overflow:hidden!important;border:1px solid #EDE0E3!important;border-radius:18px!important;background:#fff!important;box-shadow:0 6px 18px rgba(65,24,37,.06)!important;transition:.2s!important}
.cashier-product-card:hover{transform:translateY(-4px);box-shadow:var(--sc-shadow)!important;border-color:#E5B7C3!important}
.cashier-product-image,.cashier-no-image{width:100%!important;height:130px!important;object-fit:cover!important;background:var(--sc-blush)!important}
.cashier-product-name{font-family:'Bebas Neue',sans-serif!important;font-size:21px!important;color:var(--sc-ink)!important}
.cashier-result-label{color:var(--sc-cherry)!important;font-weight:800!important}
.cashier-detail-card{margin-top:18px!important}
.cashier-detail-header h3{font-size:27px!important}
.cashier-option-list{display:flex!important;flex-wrap:wrap!important;gap:9px!important}
.cashier-qty-btn{background:var(--sc-blush)!important;color:var(--sc-cherry)!important;border:0!important;border-radius:10px!important}
.cashier-cart-empty{background:#FFF7F8!important;border:1px dashed #DDBAC4!important;border-radius:16px!important;color:var(--sc-muted)!important;padding:28px!important}
.notice{border-radius:14px!important;background:#FFF5F6!important;border-color:#F0D5DC!important}
.alert-error{background:#FFF0F2!important;color:#9F2440!important;border:1px solid #F0C8D2!important;border-radius:14px!important}
.popup-overlay{background:rgba(36,33,36,.65)!important;backdrop-filter:blur(5px)}
.popup-card{background:var(--sc-white)!important;border:1px solid #F0E0E4!important;border-radius:25px!important;box-shadow:var(--sc-shadow)!important}
.popup-icon{background:var(--sc-blush)!important;color:var(--sc-cherry)!important;border-radius:50%!important}
@media(max-width:900px){.transaction-container{grid-template-columns:1fr!important}.cashier-product-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important}}
@media(max-width:600px){.admin-main{width:calc(100% - 28px)!important;padding:20px 0 45px!important}.page-heading{padding:22px!important}.transaction-container{gap:15px!important}.panel,.cashier-product-panel,.cashier-detail-card{padding:16px!important}.cashier-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}.cashier-product-image,.cashier-no-image{height:110px!important}}

</style>


<style id="sempat-font-consistency">

@import url('https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Open+Sans:wght@400;500;600;700;800&display=swap');
/* FINAL TYPOGRAPHY LOCK — SEMPAT COFFEE */
html, body, body *:not(h1):not(h2):not(h3):not(h4):not(h5):not(h6):not(.brand):not(.logo):not(.section-title):not(.page-heading h1):not(.cashier-section-heading h2):not(.cashier-product-name):not(.menu-title):not(.order-id):not(.stat-value) {
  font-family:'Open Sans',sans-serif!important;
}
h1,h2,h3,h4,h5,h6,
.brand,.logo,.section-title,.page-heading h1,
.cashier-section-heading h2,.cashier-product-name,
.menu-title,.order-id,.stat-value {
  font-family:'Bebas Neue',sans-serif!important;
  font-weight:400!important;
  letter-spacing:.035em!important;
}
button,input,select,textarea,option,
.btn,.btn-primary,.btn-dark,.btn-block,
.popup-button,.logout,.order-button {
  font-family:'Open Sans',sans-serif!important;
}

</style>

<style id="customer-menu-scroll-and-back">
    .back-button-wrap {
        margin: 0 0 16px;
    }

    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 10px 17px;
        border: 1px solid #E7D7DC;
        border-radius: 999px;
        background: #FFFCFA;
        color: #6F5960;
        font: 700 13px 'Open Sans', sans-serif;
        text-decoration: none;
        transition: .2s ease;
    }

    .back-button:hover {
        background: #C52E50;
        border-color: #C52E50;
        color: #fff;
        transform: translateX(-2px);
    }

    .cashier-product-grid {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        grid-auto-rows: 190px;
        gap: 13px !important;
        max-height: 393px;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        padding: 4px 8px 12px 2px !important;
        scroll-behavior: smooth;
        scrollbar-width: thin;
        scrollbar-color: #C52E50 #F3DDE2;
    }

    .cashier-product-grid .cashier-product-card {
        width: auto !important;
        min-width: 0 !important;
        height: 190px;
    }

    .cashier-product-grid .cashier-product-image,
    .cashier-product-grid .cashier-no-image {
        height: 130px !important;
        min-height: 130px;
    }

    .cashier-product-grid .cashier-product-name {
        min-height: 58px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 8px 10px;
    }

    @media (max-width: 600px) {
        .cashier-product-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            grid-auto-rows: 170px;
            max-height: 353px;
            gap: 10px !important;
        }

        .cashier-product-grid .cashier-product-card {
            height: 170px;
        }

        .cashier-product-grid .cashier-product-image,
        .cashier-product-grid .cashier-no-image {
            height: 110px !important;
            min-height: 110px;
        }

        .cashier-product-grid .cashier-product-name {
            min-height: 58px;
            font-size: 18px !important;
        }
    }
</style>

</head>

<body>

<?php if ($popupPesananBerhasil): ?>
    <div class="popup-overlay" role="dialog" aria-modal="true" aria-labelledby="popup-title">
        <div class="popup-card">
            <div class="popup-icon">✓</div>
            <h2 id="popup-title">Pesanan Berhasil!</h2>
            <p><?= e($popupPesananBerhasil['pesan']); ?></p>
            <span class="popup-order-id">ID Pesanan: <?= e($popupPesananBerhasil['id_pesanan']); ?></span>
            <a class="popup-button" href="<?= e($popupPesananBerhasil['tujuan']); ?>">Oke</a>
        </div>
    </div>
<?php endif; ?>


<div class="admin-layout">

    <main class="admin-main">

        <div class="back-button-wrap">
            <a
                class="back-button"
                href="../view/menu.php"
            >
                <span aria-hidden="true">&larr;</span>
                Kembali
            </a>
        </div>

        <div class="page-heading">

            <div>
                <span class="eyebrow"> Pesan Menu </span>
                <h1><?= $isMember ? 'Hai, ' . e($namaPelanggan) . '!' : 'Selamat Datang!'; ?></h1>
                <p>Mau sempatin pesen apa nich?</p>
            </div>

        </div>


        <?php showFlash(); ?>

        <?php if ($error): ?>
            <div class="alert-error">
                <?= e($error); ?>
            </div>
        <?php endif; ?>


        <div class="transaction-container">

            <!-- KOLOM KIRI -->

            <div>

                <!-- PILIH MENU -->

                <section class="panel cashier-product-panel">

                    <div class="cashier-section-heading">

                        <div>
                            <span class="eyebrow">MENU SEMPAT</span>
                            <h2>Pilih Menu</h2>
                            <p class="muted">
                                Cari menu anadalan kamu disini bup!
                            </p>
                        </div>

                    </div>


                    <nav class="cashier-category-list" aria-label="Filter kategori menu">
                        <?php
                        $categoryOptions = [
                            '' => 'Semua',
                            'coffee' => 'Coffee',
                            'non-coffee' => 'Non-Coffee',
                            'tea' => 'Tea',
                            'food' => 'Food',
                            'snack' => 'Snack',
                            'dessert' => 'Dessert'
                        ];
                        foreach ($categoryOptions as $categoryValue => $categoryLabel):
                            $categoryParams = [];
                            if ($menuQuery !== '') {
                                $categoryParams['cari_menu'] = $menuQuery;
                            }
                            if ($categoryValue !== '') {
                                $categoryParams['kategori'] = $categoryValue;
                            }
                        ?>
                            <a
                                class="cashier-category-btn <?= $selectedCategory === $categoryValue ? 'active' : ''; ?>"
                                href="buat_pesanan.php<?= $categoryParams ? '?' . e(http_build_query($categoryParams)) : ''; ?>"
                            ><?= e($categoryLabel); ?></a>
                        <?php endforeach; ?>
                    </nav>

                    <form method="GET" class="cashier-search-form">
                        <input
                            type="hidden"
                            name="kategori"
                            value="<?= e($selectedCategory); ?>"
                        >
                        <input
                            type="search"
                            name="cari_menu"
                            class="form-control"
                            value="<?= e($menuQuery); ?>"
                            placeholder="Cari nama menu atau kategori..."
                        >
                        <button type="submit" class="btn btn-dark">
                            Cari Menu
                        </button>
                    </form>

                    <?php if ($menuQuery !== ''): ?>
                        <p class="muted cashier-result-label">
                            Hasil pencarian untuk <strong><?= e($menuQuery); ?></strong>
                        </p>
                    <?php elseif ($selectedCategory !== ''): ?>
                        <p class="muted cashier-result-label">
                            Menu kategori <strong><?= e($categoryOptions[$selectedCategory] ?? $selectedCategory); ?></strong>
                        </p>
                    <?php else: ?>
                        <p class="muted cashier-result-label">Menu SEMPAT Coffee</p>
                    <?php endif; ?>

                    <?php if ($menus && mysqli_num_rows($menus) > 0): ?>
                        <div class="cashier-product-grid">
                            <?php while ($m = mysqli_fetch_assoc($menus)): ?>
                                <?php
                                $foto = trim($m['foto'] ?? '');
                                if ($foto !== '' && !preg_match('#^https?://#i', $foto)) {
                                    $foto = ltrim($foto, '/');
                                    if (strpos($foto, '/') === false && strpos($foto, '../') !== 0) {
                                        $foto = '../assets/image/' . $foto;
                                    } else {
                                        $foto = '../' . ltrim(
                                            preg_replace('#^(\.\./)+#', '', $foto),
                                            '/'
                                        );
                                    }
                                }
                                $cardParams = [];
                                if ($menuQuery !== '') {
                                    $cardParams['cari_menu'] = $menuQuery;
                                }
                                if ($selectedCategory !== '') {
                                    $cardParams['kategori'] = $selectedCategory;
                                }
                                $cardParams['pilih_menu'] = $m['id_menu'];
                                ?>
                                <a
                                    href="buat_pesanan.php?<?= e(http_build_query($cardParams)); ?>"
                                    class="cashier-product-card <?= $selectedMenuId === (string)$m['id_menu'] ? 'active' : ''; ?>"
                                >
                                    <div class="cashier-product-image">
                                        <?php if ($foto !== ''): ?>
                                            <img src="<?= e($foto); ?>" alt="<?= e($m['nama_menu']); ?>">
                                        <?php else: ?>
                                            <div class="cashier-no-image">
                                                <span>SEMPAT</span>
                                                <small>Coffee</small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cashier-product-name">
                                        <?= e($m['nama_menu']); ?>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="cashier-empty-menu">
                            <p>Yah, menunya tidak ditemukan atau stoknya sedang habis, bup.</p>
                        </div>
                    <?php endif; ?>


                    <!-- DETAIL MENU -->

                    <?php if ($selectedMenu): ?>

                        <?php
                        $detailFoto = trim($selectedMenu['foto'] ?? '');

                        if ($detailFoto !== '' && !preg_match('#^https?://#i', $detailFoto)) {
                            $detailFoto = ltrim($detailFoto, '/');

                            if (
                                strpos($detailFoto, '/') === false &&
                                strpos($detailFoto, '../') !== 0
                            ) {
                                $detailFoto = '../assets/image/' . $detailFoto;
                            } else {
                                $detailFoto = '../' . ltrim(
                                    preg_replace('#^(\.\./)+#', '', $detailFoto),
                                    '/'
                                );
                            }
                        }
                        ?>

                        <div class="cashier-detail-card">

                            <div class="cashier-detail-header">

                                <span class="eyebrow">
                                    DETAIL PESANAN
                                </span>

                                <h3>
                                    <?= e($selectedMenu['nama_menu']); ?>
                                </h3>

                            </div>


                            <div class="cashier-detail-content">

                                <div class="cashier-detail-image">

                                    <?php if ($detailFoto !== ''): ?>

                                        <img
                                            src="<?= e($detailFoto); ?>"
                                            alt="<?= e($selectedMenu['nama_menu']); ?>"
                                        >

                                    <?php else: ?>

                                        <div class="cashier-no-image">
                                            <span>SEMPAT</span>
                                            <small>Coffee</small>
                                        </div>

                                    <?php endif; ?>

                                </div>


                                <div class="cashier-detail-info">

                                    <span class="muted">
                                        Harga satuan
                                    </span>

                                    <h2>
                                        <?= rupiah($selectedMenu['harga']); ?>
                                    </h2>

                                    <p class="muted">
                                        Stok tersedia:
                                        <?= (int)$selectedMenu['stok']; ?>
                                    </p>

                                    <?php if (!empty($selectedMenu['deskripsi'])): ?>

                                        <p>
                                            <?= e($selectedMenu['deskripsi']); ?>
                                        </p>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <form method="POST" class="cashier-detail-form">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrfToken()); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="add"
                                >

                                <input
                                    type="hidden"
                                    name="id_menu"
                                    value="<?= e($selectedMenu['id_menu']); ?>"
                                >

                                <input
                                    type="hidden"
                                    name="cari_menu"
                                    value="<?= e($menuQuery); ?>"
                                >
                                <input
                                    type="hidden"
                                    name="kategori"
                                    value="<?= e($selectedCategory); ?>"
                                >


                                <?php
                                $detailCategory = strtolower(trim((string)($selectedMenu['kategori'] ?? '')));
                                $isFoodCategory = in_array($detailCategory, ['food', 'snack', 'dessert'], true);
                                ?>

                                <?php if (!$isFoodCategory): ?>

                                <div class="form-group">

                                    <label>Ukuran</label>

                                    <div class="cashier-option-list">

                                        <label>
                                            <input
                                                type="radio"
                                                name="ukuran"
                                                value="regular"
                                                checked
                                            >
                                            Regular
                                        </label>

                                        <label>
                                            <input
                                                type="radio"
                                                name="ukuran"
                                                value="large"
                                            >
                                            Large
                                        </label>

                                    </div>

                                </div>


                                <div class="form-group">

                                    <label>Level Gula</label>

                                    <div class="cashier-option-list">

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_gula"
                                                value="normal"
                                                checked
                                            >
                                            Normal
                                        </label>

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_gula"
                                                value="less_sugar"
                                            >
                                            Less Sugar
                                        </label>

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_gula"
                                                value="no_sugar"
                                            >
                                            No Sugar
                                        </label>

                                    </div>

                                </div>


                                <div class="form-group">

                                    <label>Level Es</label>

                                    <div class="cashier-option-list">

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_es"
                                                value="normal"
                                                checked
                                            >
                                            Normal
                                        </label>

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_es"
                                                value="less_ice"
                                            >
                                            Less Ice
                                        </label>

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_es"
                                                value="no_ice"
                                            >
                                            No Ice
                                        </label>

                                        <label>
                                            <input
                                                type="radio"
                                                name="level_es"
                                                value="hot"
                                            >
                                            Hot
                                        </label>

                                    </div>

                                </div>


                                <?php endif; ?>


                                <div class="form-group">

                                    <label>Jumlah Pesanan</label>

                                    <input
                                        type="number"
                                        name="jumlah"
                                        class="form-control"
                                        min="1"
                                        max="<?= (int)$selectedMenu['stok']; ?>"
                                        value="1"
                                        required
                                    >

                                </div>


                                <div class="form-group">

                                    <label>Catatan</label>

                                    <input
                                        type="text"
                                        name="catatan"
                                        class="form-control"
                                        maxlength="255"
                                        placeholder="Contoh: gula dipisah"
                                    >

                                </div>


                                <button
                                    type="submit"
                                    class="btn btn-primary btn-block"
                                >
                                    + Tambahkan ke Keranjang
                                </button>

                            </form>

                        </div>

                    <?php elseif ($selectedMenuId !== ''): ?>

                        <div class="alert-error">
                            Yah, menunya ngga ada atau stoknya lagi habis, bup.
                        </div>

                    <?php endif; ?>

                </section>


                <!-- KERANJANG -->

                <section class="panel cashier-cart-panel">

                    <div class="cashier-section-heading">

                        <div>
                            <span class="eyebrow">PESANAN KAMU BUP</span>
                            <h2>Keranjang</h2>
                        </div>

                        <span class="cashier-cart-count">
                            <?= $cartItemCount; ?> item
                        </span>

                    </div>


                    <?php if (!$cartRows): ?>

                        <div class="cashier-cart-empty">

                            <h3>Keranjang masih kosong</h3>

                            <p class="muted">
                                Menu yang dipilih akan muncul di sini.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="cashier-cart-list">

                            <?php foreach ($cartRows as $row): ?>

                                <div class="cashier-cart-item">

                                    <div class="cashier-cart-info">

                                        <h3>
                                            <?= e($row['menu']['nama_menu']); ?>
                                        </h3>

                                        <p class="muted">
                                            <?php
                                            $cartCategory = strtolower(trim((string)($row['item']['kategori'] ?? '')));
                                            $cartIsFood = in_array($cartCategory, ['food', 'snack', 'dessert'], true);
                                            ?>
                                            <?php if (!$cartIsFood): ?>
                                                <?= ucfirst(e($row['item']['ukuran'])); ?>
                                                · <?= e($row['item']['level_gula']); ?>
                                                · <?= e($row['item']['level_es']); ?>
                                            <?php endif; ?>
                                        </p>

                                        <span class="cashier-unit-price">
                                            <?= rupiah($row['menu']['harga']); ?>
                                            / item
                                        </span>

                                        <?php if (!empty($row['item']['catatan'])): ?>

                                            <p class="muted">
                                                Catatan:
                                                <?= e($row['item']['catatan']); ?>
                                            </p>

                                        <?php endif; ?>

                                    </div>


                                    <div class="cashier-cart-controls">

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update_qty"
                                            >

                                            <input
                                                type="hidden"
                                                name="index"
                                                value="<?= (int)$row['index']; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="jumlah_baru"
                                                value="<?= (int)$row['item']['jumlah'] - 1; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="cashier-qty-btn"
                                            >
                                                −
                                            </button>

                                        </form>


                                        <strong class="cashier-qty-number">
                                            <?= (int)$row['item']['jumlah']; ?>
                                        </strong>


                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrfToken()); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update_qty"
                                            >

                                            <input
                                                type="hidden"
                                                name="index"
                                                value="<?= (int)$row['index']; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="jumlah_baru"
                                                value="<?= (int)$row['item']['jumlah'] + 1; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="cashier-qty-btn"
                                            >
                                                +
                                            </button>

                                        </form>

                                    </div>


                                    <div class="cashier-cart-subtotal">

                                        <span>Subtotal</span>

                                        <strong>
                                            <?= rupiah($row['subtotal']); ?>
                                        </strong>

                                    </div>


                                    <form method="POST" class="cashier-cart-remove">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrfToken()); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="remove"
                                        >

                                        <input
                                            type="hidden"
                                            name="index"
                                            value="<?= (int)$row['index']; ?>"
                                        >

                                        <button type="submit">
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            <?php endforeach; ?>

                        </div>


                        <div class="cashier-cart-total">

                            <span>Subtotal Pesanan</span>

                            <strong>
                                <?= rupiah($total); ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                </section>



            </div>


            <!-- KOLOM KANAN -->

            <div>

                <!-- CHECKOUT -->

                <section class="panel">

                    <h2>Simpan Transaksi</h2>

                        <p class="muted">
                            Pesanan atas nama <strong><?= e($namaPelanggan); ?></strong>
                        </p>


                    <form method="POST" id="customerCheckoutForm" enctype="multipart/form-data">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()); ?>"
                        >


                        <?php if ($isMember): ?>
                            <div class="form-group">
                                <label for="nama_pemesan_member">Atas Nama</label>
                                <div style="display:flex;gap:8px;align-items:center;">
                                    <input type="text" id="nama_pemesan_member" name="nama_pemesan_member"
                                        class="form-control" maxlength="100"
                                        value="<?= e($namaPemesanMember); ?>"
                                        <?= !$ubahNamaPemesan ? 'readonly' : ''; ?>
                                        style="flex:1;min-width:0;">
                                    <?php if ($ubahNamaPemesan): ?>
                                        <button type="submit" name="action" value="save_name" class="btn btn-primary" style="white-space:nowrap;">Simpan</button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="edit_name" class="btn btn-primary" style="white-space:nowrap;">Ubah</button>
                                    <?php endif; ?>
                                </div>
                                <small class="muted">Nama pemesan dapat berbeda dari nama akun. Poin tetap masuk ke akun member kamu.</small>
                            </div>
                        <?php else: ?>
                            <div class="form-group">
                                <label for="nama_pemesan">Nama Pemesan</label>
                                <input type="text" id="nama_pemesan" name="nama_pemesan" class="form-control" maxlength="100" value="<?= e($_POST['nama_pemesan'] ?? ''); ?>" placeholder="Masukkan nama kamu" required>
                            </div>
                            <div class="form-group">
                                <label for="no_hp_pemesan">Nomor HP</label>
                                <input type="tel" id="no_hp_pemesan" name="no_hp_pemesan" class="form-control" maxlength="20" value="<?= e($_POST['no_hp_pemesan'] ?? ''); ?>" placeholder="Contoh: 081234567890" required>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">

                            <label>Tipe Pesanan</label>

                            <select
                                class="form-control"
                                name="tipe_pesanan"
                                required
                            >

                                <option value="pickup">Pickup</option>

                                <option value="dine_in">Dine-in</option>

                            </select>

                        </div>


                        <?php if ($isMember): ?>
                            <div class="form-group">
                                <label for="poin_digunakan">Gunakan Poin</label>
                                <p class="muted" style="margin: 4px 0 9px;">
                                    Saldo tersedia: <strong><?= number_format($saldoPoinMember, 0, ',', '.'); ?> poin</strong>
                                    · 1 poin = Rp1
                                </p>
                                <div style="display:flex;gap:8px;align-items:center;">
                                    <input
                                        type="number"
                                        id="poin_digunakan"
                                        name="poin_digunakan"
                                        class="form-control"
                                        min="0"
                                        max="<?= (int)min($saldoPoinMember, $total); ?>"
                                        step="1"
                                        value="<?= (int)$nilaiInputPoin; ?>"
                                        placeholder="Masukkan jumlah poin"
                                        style="flex:1;min-width:0;"
                                    >
                                    <button type="submit" name="action" value="apply_points" class="btn btn-primary" style="white-space:nowrap;">Gunakan Poin</button>
                                </div>
                                <small class="muted">Tekan Gunakan Poin untuk menerapkan potongan pada pesanan ini.</small>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Metode Pembayaran</label>
                            <div class="payment-method-options">
                                <label>
                                    <input type="radio" name="metode" value="tunai" required <?= (($_POST['metode'] ?? 'tunai') === 'tunai') ? 'checked' : ''; ?>>
                                    Tunai
                                </label>
                                <label>
                                    <input type="radio" name="metode" value="non_tunai" required <?= (($_POST['metode'] ?? '') === 'non_tunai') ? 'checked' : ''; ?>>
                                    Non-tunai
                                </label>
                            </div>
                        </div>

                        <div class="noncash-payment-area form-group">
                            <label>Pembayaran Melalui</label>
                            <div class="payment-channel-options">
                                <label>
                                    <input type="radio" name="jenis_transfer" value="qris" <?= (($_POST['jenis_transfer'] ?? '') === 'qris') ? 'checked' : ''; ?>>
                                    QRIS
                                </label>
                            </div>

                            <div class="qris-confirmation">
                                <p class="muted">
                                    Tunjukkan QR dummy berikut sebagai panduan pembayaran.
                                </p>

                                <img
                                    src="../assets/image/qrisbayar.png"
                                    alt="QRIS dummy SEMPAT Coffee"
                                >

                                <div class="form-group" style="margin-top: 15px;">
                                    <label for="bukti_pembayaran">Upload Bukti Pembayaran</label>
                                    <input
                                        type="file"
                                        id="bukti_pembayaran"
                                        name="bukti_pembayaran"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    >
                                    <small class="muted">
                                        Wajib untuk pembayaran non-tunai. Format JPG, PNG, atau WEBP, maksimal 3 MB.
                                    </small>
                                </div>

                            </div>
                        </div>

                        <div class="notice">
                            <div style="display:flex;justify-content:space-between;gap:12px;">
                                <span>Subtotal pesanan</span>
                                <strong><?= rupiah($total); ?></strong>
                            </div>
                            <?php if ($isMember): ?>
                                <div style="display:flex;justify-content:space-between;gap:12px;margin-top:8px;">
                                    <span>Potongan poin</span>
                                    <strong><?= rupiah($poinPreview); ?></strong>
                                </div>
                            <?php endif; ?>
                            <div style="display:flex;justify-content:space-between;gap:12px;margin-top:10px;border-top:1px solid var(--line);padding-top:10px;">
                                <strong>Total pembayaran</strong>
                                <strong><?= rupiah($total - $poinPreview); ?></strong>
                            </div>
                        </div>

                        <div class="notice">

                            <p>
                                Untuk pembayaran tunai, silahkan lakukan pembayaran di kasir.
                            </p>

                        </div>

                        <div class="notice">

                            Untuk pembayaran non-tunai, unggah bukti pembayaran. Kasir akan memeriksa
                            bukti tersebut sebelum pesanan diproses.

                        </div>

                        <button
                            class="btn btn-primary btn-block"
                            type="submit"
                            name="action"
                            value="checkout"
                            <?= !$cartRows ? 'disabled' : ''; ?>
                        >
                            PESAN 
                        </button>

                    </form>

                </section>

            </div>

        </div>

    </main>

</div>

</body>
</html>
