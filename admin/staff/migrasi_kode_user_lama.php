<?php
// Jalankan sekali melalui browser sebagai admin, lalu hapus file ini.
// Mengisi kode untuk akun lama berdasarkan urutan id_user per role.
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
wajibLogin(['admin']);

$prefixMap = [
    'admin' => 'AD',
    'kasir' => 'KS',
    'pelanggan' => 'US'
];

mysqli_begin_transaction($conn);

try {
    foreach ($prefixMap as $role => $prefix) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users
             WHERE role = ? AND (kode_user IS NULL OR kode_user = '')
             ORDER BY id_user ASC
             FOR UPDATE"
        );
        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, 's', $role);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $ids = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $ids[] = (int) $row['id_user'];
        }
        mysqli_stmt_close($stmt);

        $stmtMax = mysqli_prepare(
            $conn,
            "SELECT COALESCE(MAX(CAST(SUBSTRING(kode_user, 4) AS UNSIGNED)), 0) AS nomor
             FROM users WHERE kode_user LIKE CONCAT(?, '-%')"
        );
        mysqli_stmt_bind_param($stmtMax, 's', $prefix);
        mysqli_stmt_execute($stmtMax);
        $maxRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMax));
        mysqli_stmt_close($stmtMax);

        $nomor = (int) $maxRow['nomor'];

        $stmtUpdate = mysqli_prepare($conn, "UPDATE users SET kode_user = ? WHERE id_user = ?");
        foreach ($ids as $id) {
            $nomor++;
            $kode = $prefix . '-' . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
            mysqli_stmt_bind_param($stmtUpdate, 'si', $kode, $id);
            mysqli_stmt_execute($stmtUpdate);
        }
        mysqli_stmt_close($stmtUpdate);
    }

    mysqli_commit($conn);
    echo 'Kode pengguna untuk akun lama berhasil dibuat. Hapus file migrasi ini setelah selesai.';
} catch (Throwable $e) {
    mysqli_rollback($conn);
    echo 'Migrasi gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
?>
