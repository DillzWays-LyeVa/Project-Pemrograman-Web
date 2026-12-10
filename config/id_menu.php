
<?php

// Menentukan prefix berdasarkan kategori menu.
function prefixKategoriMenu($kategori) {

    $daftarPrefix = [
        'Coffee'     => 'KP',
        'Non-Coffee' => 'NK',
        'Tea'        => 'TH',
        'Snack'      => 'SN',
        'Food'       => 'FD',
        'Dessert'    => 'DS',
        'Signature'  => 'SG'
    ];

    if (!isset($daftarPrefix[$kategori])) {
        throw new Exception("Kategori menu tidak valid.");
    }

    return $daftarPrefix[$kategori];
}


// Mengunci pembuatan ID berdasarkan kategori.
function kunciIdMenu($conn, $kategori) {

    $prefix = prefixKategoriMenu($kategori);
    $namaKunci = 'sempat_menu_' . $prefix;

    $sql = "SELECT GET_LOCK(?, 10) AS berhasil";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $namaKunci);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$row || (int) $row['berhasil'] !== 1) {
        throw new Exception(
            "Gagal mendapatkan kunci ID menu. Silakan coba lagi."
        );
    }

    return [
        'prefix' => $prefix,
        'nama_kunci' => $namaKunci
    ];
}


// Membuat ID menu otomatis.
function buatIdMenu($conn, $prefix) {

    $pola = $prefix . '-%';

    $sql = "SELECT MAX(
                CAST(SUBSTRING(id_menu, 4) AS UNSIGNED)
            ) AS nomor
            FROM menu
            WHERE id_menu LIKE ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "s", $pola);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($error);
    }

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    $nomorTerakhir = (int) ($row['nomor'] ?? 0);
    $nomorBaru = $nomorTerakhir + 1;

    return $prefix . '-' .
        str_pad($nomorBaru, 3, '0', STR_PAD_LEFT);
}


// Melepaskan kunci setelah proses selesai.
function lepaskanKunciIdMenu($conn, $namaKunci) {

    $sql = "SELECT RELEASE_LOCK(?)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $namaKunci);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

?>
