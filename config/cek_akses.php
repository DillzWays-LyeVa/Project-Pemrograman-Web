<?php

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi untuk memeriksa hak akses pengguna
function wajibLogin($roles = [])
{
    // Pastikan pengguna sudah login
    if (!isset($_SESSION['role'])) {
        header("Location: ../auth/auth_login.php");
        exit;
    }

    // Pastikan role pengguna sesuai
    if (!in_array($_SESSION['role'], (array) $roles)) {
        header("Location: ../auth/auth_login.php?error=akses");
        exit;
    }
}

?>