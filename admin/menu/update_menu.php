
<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';

wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kelola_menu.php");
    exit;
}

// Mengambil data dari form.
$id_menu   = trim($_POST['id_menu'] ?? '');
$nama_menu = trim($_POST['nama_menu'] ?? '');
$kategori  = trim($_POST['kategori'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$harga     = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_INT);
$stok      = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
$status    = $_POST['status'] ?? '';

$cekKategori = mysqli_prepare($conn, "SELECT 1 FROM kategori_menu WHERE nama_kategori = ? AND aktif = 1 LIMIT 1");
mysqli_stmt_bind_param($cekKategori, "s", $kategori);
mysqli_stmt_execute($cekKategori);
$kategoriValid = mysqli_stmt_get_result($cekKategori);
$kategoriAda = mysqli_num_rows($kategoriValid) === 1;
mysqli_stmt_close($cekKategori);

// Validasi data.
if (
    $id_menu === '' ||
    strlen($id_menu) > 10 ||
    $nama_menu === '' ||
    !$kategoriAda ||
    strlen($nama_menu) > 100 ||
    strlen($kategori) > 50 ||
    $harga === false || $harga === null || $harga < 0 ||
    $stok === false || $stok === null || $stok < 0 ||
    !in_array($status, ['tersedia', 'habis'], true)
) {
    die("Data menu tidak valid. Silakan periksa kembali.");
}

// Mengambil data menu lama.
$sqlLama = "SELECT kategori, foto
            FROM menu
            WHERE id_menu = ?";

$stmtLama = mysqli_prepare($conn, $sqlLama);

if (!$stmtLama) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmtLama, "s", $id_menu);
mysqli_stmt_execute($stmtLama);

$resultLama = mysqli_stmt_get_result($stmtLama);
$dataLama = mysqli_fetch_assoc($resultLama);

mysqli_stmt_close($stmtLama);

if (!$dataLama) {
    die("Data menu tidak ditemukan.");
}

$kategoriLama = $dataLama['kategori'];
$namaFoto = $dataLama['foto'];

// Memeriksa apakah admin mengunggah foto baru.
$fotoBaru = null;

if (
    isset($_FILES['foto']) &&
    $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
) {

    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        die("Terjadi kesalahan saat mengunggah foto.");
    }

    $folder = __DIR__ . '/../../assets/image/';

    if (!is_dir($folder) || !is_writable($folder)) {
        die("Folder assets/image tidak ditemukan atau tidak dapat ditulis.");
    }

    $ukuranMaksimal = 2 * 1024 * 1024;

    if ($_FILES['foto']['size'] > $ukuranMaksimal) {
        die("Ukuran foto maksimal 2 MB.");
    }

    $infoFoto = getimagesize($_FILES['foto']['tmp_name']);

    if ($infoFoto === false) {
        die("File yang diunggah bukan gambar yang valid.");
    }

    $ekstensi = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $tipeFoto = $infoFoto['mime'];

    if (!isset($ekstensi[$tipeFoto])) {
        die("Format foto harus JPG, PNG, atau WEBP.");
    }

    $namaFoto = uniqid('menu_', true) . '.' . $ekstensi[$tipeFoto];
    $fotoBaru = $folder . $namaFoto;

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $fotoBaru)) {
        die("Gagal mengunggah foto baru.");
    }
}

$kunci = null;

try {

    // Jika kategori berubah, kunci kategori tujuan.
    if ($kategoriLama !== $kategori) {
        $kunci = kunciIdMenu($conn, $kategori);
    }

    mysqli_begin_transaction($conn);

    // ID lama dipertahankan jika kategori tidak berubah.
    $idBaru = $id_menu;

    // Jika kategori berubah, buat ID baru.
    if ($kategoriLama !== $kategori) {
        $idBaru = buatIdMenu($conn, $kunci['prefix']);
    }

    // Memperbarui data menu.
    $sql = "UPDATE menu SET
            id_menu = ?,
            nama_menu = ?,
            kategori = ?,
            deskripsi = ?,
            harga = ?,
            foto = ?,
            status = ?,
            stok = ?
            WHERE id_menu = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssssissis",
        $idBaru,
        $nama_menu,
        $kategori,
        $deskripsi,
        $harga,
        $namaFoto,
        $status,
        $stok,
        $id_menu
    );

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($error);
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    // Melepaskan kunci jika kategori berubah.
    if ($kunci !== null) {
        lepaskanKunciIdMenu($conn, $kunci['nama_kunci']);
        $kunci = null;
    }

    header("Location: kelola_menu.php");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    if ($kunci !== null) {
        lepaskanKunciIdMenu($conn, $kunci['nama_kunci']);
    }

    // Menghapus foto baru jika proses update gagal.
    if ($fotoBaru !== null && file_exists($fotoBaru)) {
        unlink($fotoBaru);
    }

    die("Gagal memperbarui menu: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>
