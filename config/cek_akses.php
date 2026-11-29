<?php
function wajibLogin($roleDiizinkan = []) {
    if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
        // Diarahkan ke folder auth/
        header("Location: ../auth/auth_login.php");
        exit;
    }

    if (!empty($roleDiizinkan) && !in_array($_SESSION['role'], $roleDiizinkan)) {
        echo "<script>
                alert('Akses ditolak! Anda tidak memiliki izin membuka halaman ini.');
                window.location.href = '../html/index.php';
              </script>";
        exit;
    }
}
?>