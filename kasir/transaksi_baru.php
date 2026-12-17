<?php
require '../config/koneksi.php';
require '../config/cek_akses.php';
require '../config/functions.php';

wajibLogin(['kasir']);

$cartKey = 'cart_cashier';

if (!isset($_SESSION[$cartKey])) {
    $_SESSION[$cartKey] = [];
}

$error = '';
$memberResults = [];
$showChange = false;
$showPointsResult = false;
$pointsApplied = (($_POST['poin_sudah_diterapkan'] ?? '') === '1');
$pointsPreviewApplied = 0;
$pointsDiscountPreview = 0;
$checkoutTotalPreview = 0;
$changeAmount = null;
$cashReceivedForDisplay = trim($_POST['uang_diterima'] ?? '');
$selectedCustomerKind = $_POST['jenis_pelanggan'] ?? ($_GET['jenis_pelanggan'] ?? '');
$selectedMemberId = trim((string)($_POST['id_user'] ?? ''));
$nonMemberName = trim($_POST['nama_pemesan'] ?? '');

$memberQuery = trim($_GET['cari_member'] ?? '');
$customerKindQuery = $_GET['jenis_pelanggan'] ?? '';
$menuQuery = trim($_GET['cari_menu'] ?? '');
$selectedMenuId = trim($_GET['pilih_menu'] ?? '');
$selectedMenu = null;


/* =========================================
   PENCARIAN MEMBER
========================================= */

if ($memberQuery !== '') {
    $keyword = '%' . $memberQuery . '%';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user, nama, email, no_hp, poin
         FROM users
         WHERE role = 'pelanggan'
         AND (nama LIKE ? OR email LIKE ? OR no_hp LIKE ?)
         ORDER BY nama
         LIMIT 10"
    );

    mysqli_stmt_bind_param(
        $stmt,
        'sss',
        $keyword,
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $memberResults[] = $row;
    }

    mysqli_stmt_close($stmt);
}


/* =========================================
   PROSES FORM
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $action = $_POST['action'] ?? '';

    /* TERAPKAN POIN TANPA MENYIMPAN TRANSAKSI */

    if ($action === 'apply_points') {
        $showPointsResult = true;
        $pointsApplied = true;
    }

    /* TAMPILKAN PERHITUNGAN KEMBALIAN TANPA MENYIMPAN TRANSAKSI */

    elseif ($action === 'calculate_change') {
        $showChange = true;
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

                $_SESSION[$cartKey][] = [
                    'id_menu' => $id,
                    'kategori' => $categoryRow['kategori'],
                    'jumlah' => $qty,
                    'ukuran' => $size,
                    'level_gula' => $sugar,
                    'level_es' => $ice,
                    'catatan' => $note
                ];

                header(
                    'Location: transaksi_baru.php?cari_menu=' .
                    urlencode($_POST['cari_menu'] ?? '')
                );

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
            header('Location: transaksi_baru.php');
            exit;
        }
    }


    /* HAPUS MENU */

    elseif ($action === 'remove') {

        $index = (int)($_POST['index'] ?? -1);

        if (isset($_SESSION[$cartKey][$index])) {

            unset($_SESSION[$cartKey][$index]);

            $_SESSION[$cartKey] = array_values($_SESSION[$cartKey]);
        }

        header('Location: transaksi_baru.php');
        exit;
    }


    /* =====================================
       CHECKOUT TRANSAKSI
    ===================================== */

    elseif ($action === 'checkout') {

        // Validasi pelanggan hanya dijalankan saat tombol Simpan Transaksi diklik.
        // Tombol Hitung Kembalian hanya menghitung kembalian dan tidak memvalidasi checkout.
        $kind = $_POST['jenis_pelanggan'] ?? '';
        $customerName = trim($_POST['nama_pemesan'] ?? '');

        $userId = null;

        $orderType = $_POST['tipe_pesanan'] ?? '';
        $method = $_POST['metode'] ?? '';
        $transferType = $_POST['jenis_transfer'] ?? '';
        $paymentConfirmed = isset($_POST['pembayaran_diterima']);
        $pointsRequested = (int)($_POST['poin_digunakan'] ?? 0);
        $pointsWereApplied = (($_POST['poin_sudah_diterapkan'] ?? '') === '1');
        if ($pointsRequested > 0 && !$pointsWereApplied) {
            $error = 'Klik tombol Gunakan Poin terlebih dahulu sebelum menyimpan transaksi.';
        }

        $cashReceivedInput = trim($_POST['uang_diterima'] ?? '');
        $cashReceived = null;

        if (empty($_SESSION[$cartKey])) {
            $error = 'Keranjang masih kosong.';

        } elseif (!in_array($kind, ['member', 'non_member'], true)) {
            $error = 'Pilih jenis pelanggan.';

        } elseif (!in_array($orderType, ['pickup', 'dine_in'], true)) {
            $error = 'Tipe pesanan tidak valid.';

        } elseif (!in_array($method, ['tunai', 'non_tunai'], true)) {
            $error = 'Metode pembayaran tidak valid.';

        } elseif (
            $method === 'non_tunai' &&
            !in_array($transferType, ['qris', 'bank', 'e_wallet'], true)
        ) {
            $error = 'Pilih kanal pembayaran non-tunai.';

        } elseif (
            $method === 'non_tunai' && !$paymentConfirmed
        ) {
            $error = 'Konfirmasi bahwa pembayaran non-tunai sudah diterima.';

        } elseif (
            $method === 'tunai' &&
            ($cashReceivedInput === '' || !ctype_digit($cashReceivedInput))
        ) {
            $error = 'Masukkan nominal uang pembeli dengan angka yang valid.';

        } elseif (
            $method === 'tunai' &&
            (int)$cashReceivedInput < 0
        ) {
            $error = 'Nominal uang diterima tidak valid.';

        } elseif ($method === 'tunai') {

            $cashReceived = (int)$cashReceivedInput;
        }


        /* VALIDASI MEMBER */

        if ($error === '' && $kind === 'member') {

            $userId = trim($_POST['id_user'] ?? '');

            $stmt = mysqli_prepare(
                $conn,
                "SELECT nama
                 FROM users
                 WHERE id_user = ?
                 AND role = 'pelanggan'
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($stmt, 's', $userId);
            mysqli_stmt_execute($stmt);

            $member = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$member) {
                $error = 'Pilih akun member yang valid.';
            } else {
                $customerName = $member['nama'];
            }

        } elseif (
            $error === '' &&
            ($customerName === '' || strlen($customerName) > 100)
        ) {

            $error = 'Nama pelanggan non-member wajib diisi maksimal 100 karakter.';
        }


        /* SIMPAN TRANSAKSI */

        if ($error === '') {

            mysqli_begin_transaction($conn);
            $namaKunciPembayaran = null;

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


                /* VALIDASI DAN HITUNG POIN MEMBER */

                $pointsBalance = 0;
                $pointsDiscount = 0;
                $totalBayar = $total;
                $pointsEarned = 0;

                if ($kind === 'member') {
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT nama, poin
                         FROM users
                         WHERE id_user = ?
                         AND role = 'pelanggan'
                         FOR UPDATE"
                    );

                    mysqli_stmt_bind_param($stmt, 's', $userId);
                    mysqli_stmt_execute($stmt);
                    $lockedMember = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    mysqli_stmt_close($stmt);

                    if (!$lockedMember) {
                        throw new Exception('Data member tidak ditemukan.');
                    }

                    $customerName = $lockedMember['nama'];
                    $pointsBalance = (int)$lockedMember['poin'];

                    if ($pointsRequested < 0) {
                        throw new Exception('Jumlah poin yang digunakan tidak valid.');
                    }

                    if ($pointsRequested > $pointsBalance) {
                        throw new Exception(
                            'Poin tidak mencukupi. Saldo tersedia: ' .
                            number_format($pointsBalance, 0, ',', '.') . ' poin.'
                        );
                    }

                    if ($pointsRequested > $total) {
                        throw new Exception('Poin yang digunakan tidak boleh melebihi subtotal pesanan.');
                    }

                    $pointsDiscount = $pointsRequested; // 1 poin = Rp1
                    $totalBayar = $total - $pointsDiscount;
                    $pointsEarned = (int)floor($totalBayar / 10);
                } else {
                    $pointsRequested = 0;
                }

                /* HITUNG KEMBALIAN */

                if ($method === 'tunai' && $cashReceived < $totalBayar) {
                    throw new Exception(
                        'Uang pembeli kurang dari total pembayaran. Total setelah potongan poin: ' .
                        rupiah($totalBayar) . '.'
                    );
                }

                $change = $method === 'tunai'
                    ? $cashReceived - $totalBayar
                    : null;


                /* DATA PESANAN */

                $code = buatIdPesanan($conn);

                $orderStatus = 'diproses';
                $paymentStatus = 'diterima';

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
                        tipe_pesanan,
                        total_harga,
                        status_pesanan,
                        poin_didapat,
                        poin_digunakan
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssisii',
                    $code,
                    $userId,
                    $customerName,
                    $orderType,
                    $totalBayar,
                    $orderStatus,
                    $pointsEarned,
                    $pointsRequested
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Poin yang dipakai dipotong dalam transaksi yang sama.
                // Poin baru hanya dicatat di pesanan dan diberikan saat status selesai.
                if ($kind === 'member' && $pointsRequested > 0) {
                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET poin = poin - ?
                         WHERE id_user = ?
                         AND poin >= ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        'isi',
                        $pointsRequested,
                        $userId,
                        $pointsRequested
                    );

                    mysqli_stmt_execute($stmt);

                    if (mysqli_stmt_affected_rows($stmt) !== 1) {
                        mysqli_stmt_close($stmt);
                        throw new Exception('Saldo poin berubah. Silakan ulangi transaksi.');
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


                /* INSERT PEMBAYARAN */

                // ID pembayaran tetap dibuat otomatis.
                $hasilIDPembayaran = buatIdPembayaran($conn, $methodDb);
                $idPembayaran = $hasilIDPembayaran['id'];
                $namaKunciPembayaran = $hasilIDPembayaran['lock'];

                // Uang diterima dan kembalian hanya dihitung di halaman kasir.
                // Keduanya tidak disimpan karena kolomnya sudah dihapus dari database.
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO pembayaran
                    (
                        id_pembayaran,
                        id_pesanan,
                        metode,
                        jumlah_bayar,
                        status_bayar
                    )
                    VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    'sssis',
                    $idPembayaran,
                    $orderId,
                    $methodDb,
                    $totalBayar,
                    $paymentStatus
                );

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                /* SELESAI */

                mysqli_commit($conn);

                lepasKunciPembayaran($conn, $namaKunciPembayaran);
                $namaKunciPembayaran = null;

                $_SESSION[$cartKey] = [];

                redirectWithMessage(
                    'antrean_pesanan.php',
                    'success',
                    'Pesanan ' . $code . ' berhasil dicatat.'
                );

            } catch (Throwable $e) {

                mysqli_rollback($conn);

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
   KATEGORI DAN DAFTAR MENU
========================================= */

// Ambil kategori aktif satu kali saja.
// GROUP BY dipakai agar variasi spasi/huruf besar-kecil tidak membuat
// tombol kategori yang tampak sama muncul berulang.
$categoryResult = mysqli_query(
    $conn,
    "SELECT MIN(TRIM(kategori)) AS kategori
     FROM menu
     WHERE aktif = 1
       AND kategori IS NOT NULL
       AND TRIM(kategori) <> ''
     GROUP BY LOWER(TRIM(kategori))
     ORDER BY MIN(TRIM(kategori)) ASC"
);

if (!$categoryResult) {
    die('Gagal mengambil kategori menu: ' . mysqli_error($conn));
}

$menuCategories = [];
while ($categoryRow = mysqli_fetch_assoc($categoryResult)) {
    if (!empty($categoryRow['kategori'])) {
        $menuCategories[] = $categoryRow['kategori'];
    }
}
$menuKeyword = '%' . $menuQuery . '%';
$selectedCategory = trim($_GET['kategori'] ?? '');

$menuStmt = mysqli_prepare(
    $conn,
    "SELECT
        m.id_menu,
        m.nama_menu,
        m.kategori,
        m.harga,
        m.stok,
        m.foto,
        m.deskripsi
     FROM menu AS m
     WHERE m.status = 'tersedia'
       AND m.stok > 0
       AND (? = '' OR m.nama_menu LIKE ? OR m.kategori LIKE ?)
       AND (? = '' OR LOWER(TRIM(m.kategori)) = LOWER(TRIM(?)))
     ORDER BY
        m.kategori ASC,
        m.nama_menu ASC,
        m.id_menu ASC"
);

mysqli_stmt_bind_param(
    $menuStmt,
    'sssss',
    $menuQuery,
    $menuKeyword,
    $menuKeyword,
    $selectedCategory,
    $selectedCategory
);

mysqli_stmt_execute($menuStmt);
$menus = mysqli_stmt_get_result($menuStmt);

$menuList = [];
while ($menuRow = mysqli_fetch_assoc($menus)) {
    $menuList[] = $menuRow;
}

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

/* PREVIEW POTONGAN POIN SETELAH TOMBOL GUNAKAN POIN DIKLIK */
$checkoutTotalPreview = $total;
if ($pointsApplied && $selectedCustomerKind === 'member') {
    $pointsPreviewApplied = max(0, (int)($_POST['poin_digunakan'] ?? 0));
    $previewMemberId = trim((string)($_POST['id_user'] ?? ''));
    if ($previewMemberId !== '' && $pointsPreviewApplied > 0) {
        $previewStmt = mysqli_prepare(
            $conn,
            "SELECT poin FROM users WHERE id_user = ? AND role = 'pelanggan' LIMIT 1"
        );
        mysqli_stmt_bind_param($previewStmt, 's', $previewMemberId);
        mysqli_stmt_execute($previewStmt);
        $previewMember = mysqli_fetch_assoc(mysqli_stmt_get_result($previewStmt));
        mysqli_stmt_close($previewStmt);
        if ($previewMember && $pointsPreviewApplied <= (int)$previewMember['poin'] && $pointsPreviewApplied <= $total) {
            $pointsDiscountPreview = $pointsPreviewApplied;
            $checkoutTotalPreview = $total - $pointsDiscountPreview;
        } elseif ($showPointsResult) {
            $error = 'Poin yang digunakan melebihi saldo member atau subtotal pesanan.';
            $pointsApplied = false;
        }
    } elseif ($showPointsResult && $previewMemberId === '') {
        $error = 'Pilih member terlebih dahulu sebelum menggunakan poin.';
        $pointsApplied = false;
    }
} elseif ($pointsApplied && (int)($_POST['poin_digunakan'] ?? 0) > 0 && $showPointsResult) {
    $error = 'Poin hanya dapat digunakan oleh member.';
    $pointsApplied = false;
}

/* HITUNG KEMBALIAN UNTUK DITAMPILKAN SETELAH TOMBOL DITEKAN */
if ($showChange) {
    $selectedMethod = $_POST['metode'] ?? '';

    if ($selectedMethod !== 'tunai') {
        $error = 'Perhitungan kembalian hanya tersedia untuk pembayaran tunai.';
        $showChange = false;
    } elseif ($cashReceivedForDisplay === '' || !ctype_digit($cashReceivedForDisplay)) {
        $error = 'Masukkan nominal uang pembeli menggunakan angka yang valid.';
        $showChange = false;
    } else {
        $pointsPreview = (($_POST['poin_sudah_diterapkan'] ?? '') === '1')
            ? max(0, (int)($_POST['poin_digunakan'] ?? 0))
            : 0;
        $memberPreviewId = trim((string)($_POST['id_user'] ?? ''));
        $discountPreview = 0;

        if (($_POST['jenis_pelanggan'] ?? '') === 'member' && $memberPreviewId !== '' && $pointsPreview > 0) {
            $previewStmt = mysqli_prepare(
                $conn,
                "SELECT poin FROM users
                 WHERE id_user = ? AND role = 'pelanggan'
                 LIMIT 1"
            );
            mysqli_stmt_bind_param($previewStmt, 's', $memberPreviewId);
            mysqli_stmt_execute($previewStmt);
            $previewMember = mysqli_fetch_assoc(mysqli_stmt_get_result($previewStmt));
            mysqli_stmt_close($previewStmt);

            if (!$previewMember || $pointsPreview > (int)$previewMember['poin'] || $pointsPreview > $total) {
                $error = 'Poin yang digunakan melebihi saldo atau subtotal pesanan.';
                $showChange = false;
            } else {
                $discountPreview = $pointsPreview;
            }
        } elseif ($pointsPreview > 0) {
            $error = 'Poin hanya dapat digunakan oleh member.';
            $showChange = false;
        }

        $totalPreview = $total - $discountPreview;

        if ($showChange && (int)$cashReceivedForDisplay < $totalPreview) {
            $error = 'Uang yang diterima belum mencukupi total pembayaran setelah potongan poin.';
            $showChange = false;
        } elseif ($showChange) {
            $changeAmount = (int)$cashReceivedForDisplay - $totalPreview;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Transaksi Baru - SEMPAT Coffee</title>


    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">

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

        .cashier-category-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin: 4px 0 22px;
        }

        .cashier-category-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 15px;
            border: 1px solid #dfd1c1;
            border-radius: 22px;
            background: #fff;
            color: var(--coffee);
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .cashier-category-button:hover,
        .cashier-category-button.active {
            border-color: var(--coffee-dark);
            background: var(--coffee-dark);
            color: #fff;
        }

        /* Area menu menampilkan sekitar 2 baris; menu lainnya dapat discroll. */
        .cashier-menu-scroll {
            max-height: 455px;
            overflow-y: auto;
            overflow-x: hidden;
            margin-top: 20px;
            padding: 3px 8px 8px 2px;
            scrollbar-width: thin;
            scrollbar-color: #c5a98d #f3eadf;
        }

        .cashier-menu-scroll::-webkit-scrollbar {
            width: 8px;
        }

        .cashier-menu-scroll::-webkit-scrollbar-track {
            background: #f3eadf;
            border-radius: 10px;
        }

        .cashier-menu-scroll::-webkit-scrollbar-thumb {
            background: #c5a98d;
            border-radius: 10px;
        }

        .cashier-product-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            align-content: start;
            gap: 13px;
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
            padding: 12px 12px 4px;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.45;
        }

        .cashier-product-price {
            padding: 0 12px;
            color: var(--caramel);
            font-size: 12px;
            font-weight: 700;
        }

        .cashier-product-stock {
            padding: 5px 12px 12px;
            color: var(--muted);
            font-size: 10px;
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

        .points-apply-row {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }

        .points-apply-row .form-control {
            flex: 1;
            min-width: 0;
        }

        .points-apply-button {
            flex: 0 0 auto;
            white-space: nowrap;
            padding-left: 18px;
            padding-right: 18px;
        }

        .points-summary > div {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 5px 0;
        }

        .points-summary hr {
            border: 0;
            border-top: 1px solid #eadccf;
            margin: 12px 0;
        }

        .points-summary .points-total-line {
            font-size: 1.05em;
            font-weight: 700;
        }

        .points-applied-notice {
            margin-top: 10px;
            color: #236b35;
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

        @media (max-width: 900px) {
            .cashier-product-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .cashier-product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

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
            width: 100%;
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
        .cash-payment-area,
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

        .panel:has(input[name="metode"][value="tunai"]:checked) .cash-payment-area {
            display: block;
        }

        .panel:has(input[name="metode"][value="non_tunai"]:checked) .noncash-payment-area {
            display: block;
        }

        .noncash-payment-area:has(input[name="jenis_transfer"]:checked) .qris-confirmation {
            display: block;
        }

        .cash-payment-area button[name="action"][value="calculate_change"] {
            margin-top: 10px;
            width: 100%;
        }

        .change-result {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-top: 12px;
            border-color: #b9d8bd;
            background: #f1f8f1;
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

        @media (max-width: 380px) {
            .cashier-product-grid {
                grid-template-columns: 1fr;
            }
        }


        /* SEMPAT COFFEE — CHERRY NOIR VISUAL SYSTEM */
        :root { --cherry:#b93456; --cherry-dark:#922943; --ink:#211d1f; --cream:#f7f3f0; --paper:#fffdfb; --line:#eadfe0; --muted:#8d8183; --shadow:0 10px 28px rgba(49,25,32,.06); }
        body { background:var(--cream)!important; color:var(--ink)!important; font-family:'DM Sans',sans-serif!important; }
        .page-heading h1,.page-title h1 { color:var(--ink)!important; font-family:'Oswald','Arial Narrow',sans-serif!important; font-weight:600!important; letter-spacing:.4px; text-transform:uppercase; }
        .eyebrow { color:var(--cherry)!important; letter-spacing:2.2px!important; font-weight:700; }
        .page-heading p,.page-title p,.muted { color:var(--muted)!important; }
        .panel,.pending-section,.queue-summary-item,.queue-filter,.table-wrap,.table-card,.stat-card,.quick-card,.profile { border-color:var(--line)!important; background:var(--paper)!important; box-shadow:var(--shadow)!important; }
        .panel h2,.pending-heading h2,.pending-card h3,.section-heading h3,.table-header h3,.welcome-content h2,.queue-summary-item strong,.pending-total strong { color:var(--ink)!important; }
        .panel h2,.pending-heading h2,.section-heading h3,.table-header h3,.welcome-content h2 { font-family:'Oswald','Arial Narrow',sans-serif!important; letter-spacing:.2px; }
        .form-control,input,select,textarea { border-color:#dfd2d5!important; border-radius:10px!important; font-family:'DM Sans',sans-serif!important; }
        .form-control:focus,input:focus,select:focus,textarea:focus { border-color:var(--cherry)!important; box-shadow:0 0 0 3px rgba(185,52,86,.10)!important; outline:none; }
        .btn,button.btn { min-height:40px; border-radius:999px!important; font-family:'DM Sans',sans-serif!important; font-weight:700!important; transition:.2s ease; }
        .btn-dark,.btn-primary,.btn:not(.btn-outline) { background:var(--cherry)!important; color:#fff!important; border:1px solid var(--cherry)!important; }
        .btn-dark:hover,.btn-primary:hover,.btn:not(.btn-outline):hover { background:var(--cherry-dark)!important; border-color:var(--cherry-dark)!important; transform:translateY(-1px); }
        .btn-outline { border:1px solid #d9a4b2!important; background:#fffdfb!important; color:var(--cherry)!important; }
        .btn-outline:hover { background:#fbedf1!important; }
        .back-row { margin:0 0 22px; }
        .back-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:44px; padding:0 20px; border:1px solid var(--cherry)!important; border-radius:999px!important; background:transparent!important; color:var(--cherry)!important; text-decoration:none!important; font:700 13px 'DM Sans',sans-serif!important; letter-spacing:.1px; transition:.2s ease; }
        .back-button:hover { background:#fbedf1!important; color:var(--cherry-dark)!important; transform:translateY(-1px); }
        .status { border-radius:999px!important; }
        thead th { background:#f4e4e9!important; color:#68404b!important; }
        tbody tr:hover { background:#fff7f8!important; }
        .alert,.flash,.notice { border-radius:12px!important; }
        @media(max-width:700px) { .back-row{margin-bottom:17px;} .back-button{min-height:42px;padding:0 17px;} }

        .transaction-container { gap:20px; }
        .cashier-category-button { border-radius:999px!important; }
        .cashier-category-button.active,.cashier-category-button:hover { background:var(--cherry)!important; border-color:var(--cherry)!important; color:#fff!important; }
        .cashier-qty-btn { border-radius:50%!important; }
        @media(max-width:900px) { .transaction-container { grid-template-columns:1fr!important; } }
    
        /* SEMPAT — SIDEBAR KASIR | CUTE MODERN CHERRY NOIR */
        .cashier-sidebar,
        .admin-sidebar,
        .sidebar {
            position: sticky !important;
            top: 0;
            align-self: flex-start;
            display: flex !important;
            flex-direction: column !important;
            flex: 0 0 258px !important;
            width: 258px !important;
            min-height: 100vh !important;
            padding: 30px 19px 24px !important;
            background: #242124 !important;
            color: #FFFCFA !important;
            border-right: 1px solid rgba(243,221,226,.10);
            box-shadow: 8px 0 28px rgba(36,33,36,.10) !important;
        }
        .cashier-sidebar h2,
        .admin-sidebar h2,
        .sidebar h2,
        .cashier-sidebar h3,
        .admin-sidebar h3,
        .sidebar h3 {
            margin: 0 0 6px !important;
            color: #FFFCFA !important;
            font-family: 'Bebas Neue', sans-serif !important;
            font-size: 31px !important;
            font-weight: 400 !important;
            letter-spacing: .08em;
        }
        .cashier-sidebar p,
        .admin-sidebar p,
        .sidebar p {
            color: #BDB4B7;
            font-family: 'Open Sans', sans-serif !important;
        }
        .cashier-sidebar a,
        .admin-sidebar a,
        .sidebar a {
            display: flex !important;
            align-items: center;
            gap: 11px;
            min-height: 45px;
            margin: 4px 0 !important;
            padding: 11px 14px !important;
            border: 1px solid transparent;
            border-radius: 13px !important;
            background: transparent;
            color: #E8E1E3 !important;
            font-family: 'Open Sans', sans-serif !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            text-decoration: none;
            transition: background .2s ease, color .2s ease, transform .2s ease, border-color .2s ease;
        }
        .cashier-sidebar a:hover,
        .admin-sidebar a:hover,
        .sidebar a:hover {
            background: rgba(255,252,250,.08) !important;
            border-color: rgba(243,221,226,.12);
            color: #FFFFFF !important;
            transform: translateX(2px);
        }
        .cashier-sidebar a.active,
        .admin-sidebar a.active,
        .sidebar a.active {
            background: #C52E50 !important;
            border-color: rgba(255,252,250,.12);
            color: #FFFFFF !important;
            box-shadow: 0 7px 18px rgba(197,46,80,.22);
        }
        .cashier-sidebar .sidebar-brand,
        .admin-sidebar .sidebar-brand,
        .sidebar .brand {
            padding: 0 12px 25px !important;
            margin: 0 0 25px !important;
            border-bottom: 1px solid rgba(243,221,226,.16) !important;
        }
        .cashier-sidebar .sidebar-brand p,
        .admin-sidebar .sidebar-brand p,
        .sidebar .brand p {
            margin-top: 7px;
            color: #BDB4B7 !important;
            font-size: 9px !important;
            font-weight: 700;
            letter-spacing: 2px;
            line-height: 1.6;
        }
        .cashier-sidebar .menu-label,
        .admin-sidebar .menu-label,
        .sidebar .menu-label,
        .cashier-sidebar .sidebar-label,
        .admin-sidebar .sidebar-label,
        .sidebar .sidebar-label {
            margin: 13px 10px 9px !important;
            padding: 0 2px;
            color: #A99EA2 !important;
            font-family: 'Open Sans', sans-serif !important;
            font-size: 9px !important;
            font-weight: 800 !important;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }
        .cashier-sidebar .sidebar-menu,
        .admin-sidebar .sidebar-menu,
        .sidebar .sidebar-menu,
        .cashier-sidebar nav,
        .admin-sidebar nav,
        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .cashier-sidebar .menu-icon,
        .admin-sidebar .menu-icon,
        .sidebar .menu-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            min-width: 22px;
            color: #F3DDE2;
            font-size: 16px;
        }
        .cashier-sidebar .sidebar-bottom,
        .admin-sidebar .sidebar-bottom,
        .sidebar .sidebar-bottom {
            margin-top: auto !important;
            padding-top: 20px !important;
            border-top: 1px solid rgba(243,221,226,.16) !important;
        }
        .cashier-sidebar a.logout,
        .admin-sidebar a.logout,
        .sidebar a.logout {
            color: #F3DDE2 !important;
        }
        @media (max-width: 700px) {
            .cashier-sidebar,
            .admin-sidebar,
            .sidebar {
                position: relative !important;
                width: 100% !important;
                flex: 0 0 auto !important;
                min-height: auto !important;
                padding: 20px 16px !important;
            }
            .cashier-sidebar .sidebar-brand,
            .admin-sidebar .sidebar-brand,
            .sidebar .brand {
                padding-bottom: 15px !important;
                margin-bottom: 14px !important;
            }
            .cashier-sidebar .sidebar-bottom,
            .admin-sidebar .sidebar-bottom,
            .sidebar .sidebar-bottom {
                margin-top: 12px !important;
                padding-top: 10px !important;
            }
        }

    </style>

</head>

<body>

<div class="admin-layout">
<main class="admin-main">
        <div class="back-row"><a class="back-button" href="kasir_dashboard.php">← Kembali ke Dashboard Kasir</a></div>

        <div class="page-heading">

            <div>
                <span class="eyebrow">KASIR</span>
                <h1>Transaksi Baru</h1>
                <p>Catat pesanan pelanggan dengan mudah.</p>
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
                                Cari dan pilih menu untuk pesanan pelanggan.
                            </p>
                        </div>

                    </div>


                    <form method="GET" class="cashier-search-form">

                        <input
                            type="search"
                            name="cari_menu"
                            class="form-control"
                            value="<?= e($menuQuery); ?>"
                            placeholder="Cari nama menu..."
                        >

                        <input
                            type="hidden"
                            name="kategori"
                            value="<?= e($selectedCategory); ?>"
                        >

                        <button type="submit" class="btn btn-dark">
                            Cari Menu
                        </button>

                    </form>

                    <!-- FILTER KATEGORI -->
                    <div class="cashier-category-filters">
                        <a
                            href="transaksi_baru.php<?= $menuQuery !== '' ? '?cari_menu=' . urlencode($menuQuery) : ''; ?>"
                            class="cashier-category-button <?= $selectedCategory === '' ? 'active' : ''; ?>"
                        >
                            Semua
                        </a>

                        <?php foreach ($menuCategories as $category): ?>
                            <a
                                href="transaksi_baru.php?kategori=<?= urlencode($category); ?><?= $menuQuery !== '' ? '&cari_menu=' . urlencode($menuQuery) : ''; ?>"
                                class="cashier-category-button <?= $selectedCategory === $category ? 'active' : ''; ?>"
                            >
                                <?= e($category); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <?php if (empty($menuList)): ?>

                        <div class="cashier-empty-menu">
                            <p>
                                <?= $menuQuery !== ''
                                    ? 'Menu yang cocok tidak ditemukan atau stok sedang habis.'
                                    : 'Belum ada menu tersedia.'; ?>
                            </p>
                        </div>

                    <?php else: ?>

                        <div class="cashier-menu-scroll">
                            <div class="cashier-product-grid">

                                <?php foreach ($menuList as $m): ?>

                                        <?php
                                        $foto = trim($m['foto'] ?? '');

                                        if ($foto !== '' && !preg_match('#^https?://#i', $foto)) {
                                            $foto = ltrim($foto, '/');

                                            if (
                                                strpos($foto, '/') === false &&
                                                strpos($foto, '../') !== 0
                                            ) {
                                                $foto = '../assets/image/' . $foto;
                                            } else {
                                                $foto = '../' . ltrim(
                                                    preg_replace('#^(\.\./)+#', '', $foto),
                                                    '/'
                                                );
                                            }
                                        }

                                        $menuUrl = 'transaksi_baru.php?pilih_menu=' . urlencode($m['id_menu']);
                                        if ($selectedCategory !== '') {
                                            $menuUrl .= '&kategori=' . urlencode($selectedCategory);
                                        }
                                        if ($menuQuery !== '') {
                                            $menuUrl .= '&cari_menu=' . urlencode($menuQuery);
                                        }
                                        if ($memberQuery !== '') {
                                            $menuUrl .= '&cari_member=' . urlencode($memberQuery);
                                        }
                                        ?>

                                        <a
                                            href="<?= e($menuUrl); ?>"
                                            class="cashier-product-card <?= $selectedMenuId === (string) $m['id_menu'] ? 'active' : ''; ?>"
                                        >

                                            <div class="cashier-product-image">

                                                <?php if ($foto !== ''): ?>
                                                    <img
                                                        src="<?= e($foto); ?>"
                                                        alt="<?= e($m['nama_
                                                        ']); ?>"
                                                    >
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

                                            <div class="cashier-product-price">
                                                <?= rupiah($m['harga']); ?>
                                            </div>

                                            <div class="cashier-product-stock">
                                                Stok: <?= (int) $m['stok']; ?>
                                            </div>

                                        </a>

                                <?php endforeach; ?>

                            </div>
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
                            Menu tidak tersedia atau stoknya habis.
                        </div>

                    <?php endif; ?>

                </section>


                <!-- KERANJANG -->

                <section class="panel cashier-cart-panel">

                    <div class="cashier-section-heading">

                        <div>
                            <span class="eyebrow">PESANAN PELANGGAN</span>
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

                        <div class="member-search-area">
                            <label for="memberSearch">Cari Member</label>
                            <form method="GET" class="cashier-search-form member-search-form">
                                <input type="hidden" name="cari_menu" value="<?= e($menuQuery); ?>">
                                <input type="hidden" name="pilih_menu" value="<?= e($selectedMenuId); ?>">
                                <input type="hidden" name="jenis_pelanggan" value="member">
                                <input
                                    class="form-control"
                                    type="search"
                                    id="memberSearch"
                                    name="cari_member"
                                    value="<?= e($memberQuery); ?>"
                                    placeholder="Cari nama, email, atau nomor HP member..."
                                >
                                <button type="submit" class="btn btn-dark">Cari</button>
                            </form>

                            <?php if ($memberQuery !== ''): ?>
                                <?php if ($memberResults): ?>
                                    <p class="muted member-result-title">Hasil pencarian member:</p>
                                    <ul class="member-pick-list">
                                        <?php foreach ($memberResults as $member): ?>
                                            <li>
                                                <label>
                                                    <input
                                                        type="radio"
                                                        name="id_user"
                                                        form="cashierCheckoutForm"
                                                        value="<?= e($member['id_user']); ?>"
                                                        <?= $selectedMemberId === (string)$member['id_user'] ? 'checked' : ''; ?>
                                                    >
                                                    <span>
                                                        <strong><?= e($member['nama']); ?></strong>
                                                        <small><?= e($member['email']); ?> · <?= e($member['no_hp'] ?? '-'); ?></small>
                                                        <small>Saldo: <?= number_format((int)($member['poin'] ?? 0), 0, ',', '.'); ?> poin</small>
                                                    </span>
                                                </label>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="muted">Member tidak ditemukan.</p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>


                    <form method="POST" id="cashierCheckoutForm">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()); ?>"
                        >


                        <div class="form-group">
                            <label>Jenis Pelanggan</label>
                            <div class="customer-type-options">
                                <label>
                                    <input type="radio" name="jenis_pelanggan" value="member" required <?= ($selectedCustomerKind === 'member' || $memberQuery !== '') ? 'checked' : ''; ?>>
                                    Member
                                </label>
                                <label>
                                    <input type="radio" name="jenis_pelanggan" value="non_member" required <?= $selectedCustomerKind === 'non_member' ? 'checked' : ''; ?>>
                                    Non-member
                                </label>
                            </div>
                        </div>

                        <div class="non-member-name form-group">
                            <label>Nama Non-member</label>
                            <input
                                class="form-control"
                                name="nama_pemesan"
                                maxlength="100"
                                placeholder="Nama pelanggan"
                                value="<?= e($nonMemberName); ?>"
                            >
                        </div>

                        <div class="member-search-area form-group">
                            <label for="poinDigunakan">Poin yang Digunakan</label>
                            <div class="points-apply-row">
                                <input
                                    class="form-control"
                                    type="number"
                                    id="poinDigunakan"
                                    name="poin_digunakan"
                                    min="0"
                                    max="<?= (int)$total; ?>"
                                    step="1"
                                    value="<?= e($_POST['poin_digunakan'] ?? '0'); ?>"
                                    placeholder="Masukkan jumlah poin"
                                >
                                <button class="btn btn-dark points-apply-button" type="submit" name="action" value="apply_points" formnovalidate>Gunakan Poin</button>
                            </div>
                            <input type="hidden" name="poin_sudah_diterapkan" value="<?= $pointsApplied ? '1' : '0'; ?>">
                            <small class="muted">
                                1 poin = Rp1. Poin hanya dapat digunakan oleh member.
                                Poin baru diperoleh setelah pesanan berstatus selesai.
                            </small>
                            <?php if ($showPointsResult && $error === ''): ?>
                                <div class="notice points-applied-notice">Poin berhasil diterapkan. Potongan: <strong><?= rupiah($pointsDiscountPreview); ?></strong></div>
                            <?php endif; ?>
                        </div>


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

                                <label class="payment-confirm-check">
                                    <input
                                        type="checkbox"
                                        name="pembayaran_diterima"
                                        value="1"
                                        <?= isset($_POST['pembayaran_diterima']) ? 'checked' : ''; ?>
                                    >
                                    Pembayaran sudah diterima dan diperiksa.
                                </label>
                            </div>
                        </div>

                        <div class="notice points-summary">
                            <div><span>Subtotal pesanan</span><strong><?= rupiah($total); ?></strong></div>
                            <div><span>Potongan poin</span><strong><?= rupiah($pointsDiscountPreview); ?></strong></div>
                            <hr>
                            <div class="points-total-line"><span>Total pembayaran</span><strong><?= rupiah($total - $pointsDiscountPreview); ?></strong></div>
                            <?php if (!$pointsApplied): ?>
                                <p>Masukkan jumlah poin, lalu klik Gunakan Poin untuk menerapkan potongan.</p>
                            <?php endif; ?>
                        </div>

                        <div class="notice">

                            <p>
                                Untuk pembayaran tunai, masukkan nominal uang yang diterima.
                                Jika member menggunakan poin, kembalian dihitung dari total setelah potongan poin.
                            </p>

                        </div>


                        <div class="cash-payment-area form-group">
                            <label>Uang Diterima dari Pembeli</label>
                            <input
                                class="form-control"
                                type="number"
                                name="uang_diterima"
                                min="0"
                                step="1"
                                placeholder="Masukkan nominal uang pembeli"
                                value="<?= e($cashReceivedForDisplay); ?>"
                            >
                            <button class="btn btn-dark" type="submit" name="action" value="calculate_change" formnovalidate>Hitung Kembalian</button>

                            <?php if ($showChange && $changeAmount !== null): ?>
                                <div class="notice change-result">
                                    <span>Kembalian</span>
                                    <strong><?= rupiah($changeAmount); ?></strong>
                                </div>
                            <?php endif; ?>
                        </div>


                        <div class="notice">

                            Untuk pembayaran non-tunai, pilih kanal pembayaran,
                            periksa dana yang diterima, lalu centang konfirmasi pembayaran.

                        </div>


                        <button
                            class="btn btn-primary btn-block"
                            type="submit"
                            name="action"
                            value="checkout"
                            <?= !$cartRows ? 'disabled' : ''; ?>
                        >
                            Simpan dan Proses Pesanan ❤️
                        </button>

                    </form>

                </section>

            </div>

        </div>

    </main>

</div>

</body>
</html>

<style>
.admin-layout{display:block!important;width:100%;}.admin-main{width:100%;max-width:1600px;margin:0 auto;}
</style>
