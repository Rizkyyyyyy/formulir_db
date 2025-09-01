<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi dan sanitasi input
    $nama_lengkap = htmlspecialchars(trim($_POST['nama_lengkap']));
    $divisi = htmlspecialchars(trim($_POST['divisi']));
    $ig_accounts = $_POST['ig_account'];
    $screenshots = $_FILES['screenshot'];
    
    // Validasi data wajib
    if (empty($nama_lengkap) || empty($divisi) || empty($ig_accounts[0]) || empty($screenshots['name'][0])) {
        die("Data wajib harus diisi.");
    }
    
    // Simpan data utama ke database
    $stmt = $conn->prepare("INSERT INTO submissions (nama_lengkap, divisi) VALUES (?, ?)");
    $stmt->bind_param("ss", $nama_lengkap, $divisi);
    
    if ($stmt->execute()) {
        $submission_id = $stmt->insert_id;
        $stmt->close();
        
        // Proses upload screenshot dan simpan data akun IG
        $upload_dir = "uploads/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        for ($i = 0; $i < count($ig_accounts); $i++) {
            $ig_account = htmlspecialchars(trim($ig_accounts[$i]));
            
            // Skip jika akun IG dan screenshot kosong (untuk field opsional)
            if (empty($ig_account) && empty($screenshots['name'][$i])) {
                continue;
            }
            
            // Validasi untuk field yang hanya diisi sebagian
            if (empty($ig_account) && !empty($screenshots['name'][$i])) {
                die("Nama akun IG harus diisi jika mengupload screenshot.");
            }
            
            if (!empty($ig_account) && empty($screenshots['name'][$i])) {
                die("Screenshot harus diupload jika mengisi nama akun IG.");
            }
            
            // Proses upload file
            $file_name = time() . '_' . basename($screenshots['name'][$i]);
            $file_path = $upload_dir . $file_name;
            $file_type = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            
            // Validasi file
            $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
            if (!in_array($file_type, $allowed_types)) {
                die("Hanya file JPG, JPEG, PNG & GIF yang diperbolehkan.");
            }
            
            if ($screenshots['size'][$i] > 5000000) { // 5MB max
                die("Ukuran file terlalu besar. Maksimal 5MB.");
            }
            
            if (move_uploaded_file($screenshots['tmp_name'][$i], $file_path)) {
                // Simpan ke database
                $stmt = $conn->prepare("INSERT INTO screenshots (submission_id, nama_akun_ig, bukti_screenshot) VALUES (?, ?, ?)");
                $stmt->bind_param("iss", $submission_id, $ig_account, $file_name);
                $stmt->execute();
                $stmt->close();
            } else {
                die("Terjadi kesalahan saat mengupload file.");
            }
        }
        
        $_SESSION['success_message'] = "Formulir berhasil dikirim!";
        header("Location: index.php");
        exit();
    } else {
        die("Terjadi kesalahan: " . $conn->error);
    }
} else {
    header("Location: index.php");
    exit();
}
?>