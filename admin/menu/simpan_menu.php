
<?php
require '../../config/koneksi.php';
require '../../config/cek_akses.php';
require '../../config/functions.php';

wajibLogin(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tambah_menu.php");
    exit;
}

// Mengambil data dari form.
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

// Validasi foto.
if (
    !isset($_FILES['foto']) ||
    $_FILES['foto']['error'] !== UPLOAD_ERR_OK
) {
    die("Foto menu wajib diunggah.");
}

// Lokasi penyimpanan foto.
$folder = __DIR__ . '/../../assets/image/';

if (!is_dir($folder) || !is_writable($folder)) {
    die("Folder assets/image tidak ditemukan atau tidak dapat ditulis.");
}

// Batas ukuran foto 2 MB.
$ukuranMaksimal = 2 * 1024 * 1024;

if ($_FILES['foto']['size'] > $ukuranMaksimal) {
    die("Ukuran foto maksimal 2 MB.");
}

// Memeriksa gambar.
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

// Membuat nama file foto.
$namaFoto = uniqid('menu_', true) . '.' . $ekstensi[$tipeFoto];
$tujuanFoto = $folder . $namaFoto;

if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuanFoto)) {
    die("Gagal mengunggah foto.");
}

$kunci = null;

try {

    // Mengunci pembuatan ID berdasarkan kategori.
    $kunci = kunciIdMenu($conn, $kategori);

    mysqli_begin_transaction($conn);

    // Membuat ID otomatis.
    $id_menu = buatIdMenu($conn, $kunci['prefix']);

    // Menyimpan data menu.
    $sql = "INSERT INTO menu
            (id_menu, nama_menu, kategori, deskripsi, harga, foto, status, stok)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssssissi",
        $id_menu,
        $nama_menu,
        $kategori,
        $deskripsi,
        $harga,
        $namaFoto,
        $status,
        $stok
    );

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($error);
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    // Melepaskan kunci setelah berhasil.
    lepaskanKunciIdMenu($conn, $kunci['nama_kunci']);
    $kunci = null;

    header("Location: kelola_menu.php");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    // Melepaskan kunci jika terjadi kesalahan.
    if ($kunci !== null) {
        lepaskanKunciIdMenu($conn, $kunci['nama_kunci']);
    }

    // Menghapus foto jika penyimpanan gagal.
    if (file_exists($tujuanFoto)) {
        unlink($tujuanFoto);
    }

    die("Gagal menyimpan menu: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>
