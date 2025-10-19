<?php
// File untuk inisialisasi database otomatis
require_once 'database.php';

function initializeApplication() {
    $database = new Database();
    
    // Coba koneksi ke database
    $conn = $database->getConnection();
    
    if (!$conn) {
        // Jika koneksi gagal, coba inisialisasi database
        if ($database->initializeDatabase()) {
            echo "Database berhasil diinisialisasi!";
            // Refresh halaman
            header("Refresh: 2; url=../index.php");
            exit;
        } else {
            die("Gagal menginisialisasi database. Silakan periksa konfigurasi MySQL.");
        }
    }
    
    return $conn;
}

// Jalankan inisialisasi
// initializeApplication();
?>