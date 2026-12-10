<?php
session_start();

// Hapus seluruh data session
$_SESSION = [];

// Hancurkan session
session_destroy();

// Kembali ke halaman utama
header("Location: ../view/index.php");
exit;
?>