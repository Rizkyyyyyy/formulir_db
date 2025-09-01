<?php
// File: koneksi.php
// Koneksi ke database MySQL

$host = "localhost"; // Host database
$username = "root"; // Username database
$password = ""; // Password database
$database = "formulir_db"; // Nama database

// Membuat koneksi
$conn = new mysqli($host, $username, $password);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Membuat database jika belum ada
$sql = "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
if ($conn->query($sql) === TRUE) {
    // Pilih database
    $conn->select_db($database);
    
    // Membuat tabel submissions jika belum ada
    $sql = "CREATE TABLE IF NOT EXISTS submissions (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nama_lengkap VARCHAR(255) NOT NULL,
        divisi VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) !== TRUE) {
        die("Error creating table submissions: " . $conn->error);
    }
    
    // Membuat tabel screenshots jika belum ada
    $sql = "CREATE TABLE IF NOT EXISTS screenshots (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        submission_id INT(6) UNSIGNED,
        nama_akun_ig VARCHAR(255),
        bukti_screenshot VARCHAR(255),
        FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($sql) !== TRUE) {
        die("Error creating table screenshots: " . $conn->error);
    }
} else {
    die("Error creating database: " . $conn->error);
}

// Fungsi untuk membersihkan input
function bersihkan_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Fungsi untuk mendapatkan koneksi
function getKoneksi() {
    global $conn;
    return $conn;
}
?>