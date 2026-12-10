
<?php

function buatIdPembayaran(mysqli $conn, string $metode): array
{
    if ($metode === 'tunai') {
        $prefix = 'T';
    } elseif ($metode === 'transfer') {
        $prefix = 'N';
    } else {
        throw new Exception("Metode pembayaran tidak valid.");
    }

    $tanggalKode = date('dmy');
    $namaKunci = 'urut_pembayaran_' . date('Ymd');

    // Kunci penomoran
    $stmt = $conn->prepare("SELECT GET_LOCK(?, 10)");
    $stmt->bind_param("s", $namaKunci);
    $stmt->execute();
    $stmt->bind_result($hasilKunci);
    $stmt->fetch();
    $stmt->close();

    if ((int) $hasilKunci !== 1) {
        throw new Exception("Gagal mendapatkan kunci nomor pembayaran.");
    }

    try {

        // Cari nomor urut terakhir
        $stmt = $conn->prepare("
            SELECT COALESCE(
                MAX(CAST(SUBSTRING(id_pembayaran, 9) AS UNSIGNED)),
                0
            )
            FROM pembayaran
            WHERE SUBSTRING(id_pembayaran, 3, 6) = ?
        ");

        $stmt->bind_param("s", $tanggalKode);
        $stmt->execute();
        $stmt->bind_result($nomorTerakhir);
        $stmt->fetch();
        $stmt->close();

        $nomorBaru = (int) $nomorTerakhir + 1;

        return [
            'id' => $prefix . '-' . $tanggalKode . sprintf('%02d', $nomorBaru),
            'lock' => $namaKunci
        ];

    } catch (Throwable $e) {
        lepasKunciPembayaran($conn, $namaKunci);
        throw $e;
    }
}


function lepasKunciPembayaran(mysqli $conn, string $namaKunci): void
{
    $stmt = $conn->prepare("SELECT RELEASE_LOCK(?)");
    $stmt->bind_param("s", $namaKunci);
    $stmt->execute();
    $stmt->close();
}

?>
