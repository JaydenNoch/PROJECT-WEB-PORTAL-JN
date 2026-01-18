<?php

// Parameter Database
$host     = "localhost";      
$db_name  = "portal_akademik"; 
$username = "root";           
$password = "";               
$charset  = "utf8mb4";        // Karakter set untuk mendukung simbol/emoji

// DSN (Data Source Name)
$dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";

// Opsi Konfigurasi PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Melempar error sebagai Exception
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Hasil query otomatis jadi array asosiatif
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Menggunakan prepared statements asli
];

try {
    // Membuat instance koneksi PDO
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan program dan tampilkan pesan error
    // Pada tahap produksi, sebaiknya log error ini ke file, bukan ditampilkan ke layar
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>