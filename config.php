<?php
// FILE: config.php

// 1. PENGATURAN KONEKSI DATABASE
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'makansiang');

// 2. PENGATURAN ADMIN
// Ganti password ini dengan password yang Anda inginkan
define('ADMIN_PASSWORD', 'admin123'); 

// Inisialisasi session
session_start();

// Fungsi untuk koneksi database
function connect_db() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Koneksi Database Gagal: " . $conn->connect_error);
    }
    return $conn;
}
?>