<?php
// Memulai session
session_start();

// Menyertakan koneksi database
require_once 'koneksi.php';
$conn = getKoneksi();

// Membuat folder uploads jika belum ada
$upload_dir = "uploads/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
    
    // Buat file .htaccess untuk keamanan
    $htaccess_content = "Options -Indexes\nDeny from all";
    file_put_contents($upload_dir . ".htaccess", $htaccess_content);
    
    // Buat file index.html kosong
    file_put_contents($upload_dir . "index.html", "");
}

// Memproses form jika disubmit
$success_message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Bersihkan input
    $nama_lengkap = bersihkan_input($_POST["nama_lengkap"]);
    $divisi = bersihkan_input($_POST["divisi"]);
    
    // Validasi input wajib
    if (!empty($nama_lengkap) && !empty($divisi)) {
        // Simpan data ke database
        $stmt = $conn->prepare("INSERT INTO submissions (nama_lengkap, divisi) VALUES (?, ?)");
        $stmt->bind_param("ss", $nama_lengkap, $divisi);
        
        if ($stmt->execute()) {
            $submission_id = $stmt->insert_id;
            $stmt->close();
            
            // Proses upload screenshot dan akun IG
            if (!empty($_POST["ig_account"])) {
                $ig_stmt = $conn->prepare("INSERT INTO screenshots (submission_id, nama_akun_ig, bukti_screenshot) VALUES (?, ?, ?)");
                
                foreach ($_POST["ig_account"] as $index => $ig_account) {
                    if (!empty($ig_account)) {
                        $ig_account_clean = bersihkan_input($ig_account);
                        
                        // Mengelola upload file
                        $file_name = "";
                        if (!empty($_FILES["screenshot"]["name"][$index])) {
                            $file_tmp = $_FILES["screenshot"]["tmp_name"][$index];
                            $file_type = strtolower(pathinfo($_FILES["screenshot"]["name"][$index], PATHINFO_EXTENSION));
                            
                            // Validasi file
                            $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
                            if (in_array($file_type, $allowed_types)) {
                                $file_name = time() . "_" . uniqid() . "." . $file_type;
                                $target_file = $upload_dir . $file_name;
                                
                                if (move_uploaded_file($file_tmp, $target_file)) {
                                    // File berhasil diupload
                                }
                            }
                        }
                        
                        $ig_stmt->bind_param("iss", $submission_id, $ig_account_clean, $file_name);
                        $ig_stmt->execute();
                    }
                }
                
                $ig_stmt->close();
            }
            
            $_SESSION['success_message'] = "Formulir berhasil dikirim!";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $error = "Error: " . $conn->error;
        }
    } else {
        $error = "Semua field wajib harus diisi!";
    }
}

// Ambil pesan sukses dari session
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pengumpulan</title>
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
            --danger: #e63946;
            --warning: #f72585;
            --info: #4895ef;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: var(--dark);
        }
        
        .container {
            width: 100%;
            max-width: 1000px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }
        
        .header {
            background: var(--primary);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .required::after {
            content: " *";
            color: var(--danger);
        }
        
        input[type="text"],
        select,
        input[type="file"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input[type="text"]:focus,
        select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            outline: none;
        }
        
        .account-group {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary);
        }
        
        .optional-group {
            border-left-color: #6c757d;
        }
        
        .buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 14px 25px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #3aa5d8;
        }
        
        .error-message {
            color: var(--danger);
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .admin-panel {
            display: none;
            margin-top: 40px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .data-table th {
            background: var(--primary);
            color: white;
        }
        
        .data-table tr:hover {
            background: #f1f3f5;
        }
        
        @media (max-width: 768px) {
            .buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .data-table {
                display: block;
                overflow-x: auto;
            }
        }
        
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        
        .tab-btn {
            padding: 10px 20px;
            background: #f1f3f5;
            border: none;
            cursor: pointer;
            font-weight: 500;
        }
        
        .tab-btn.active {
            background: var(--primary);
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .login-form {
            max-width: 400px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Formulir Pengumpulan</h1>
            <p>Isi formulir berikut dengan data yang benar dan lengkap</p>
        </div>
        
        <div class="tabs">
            <button class="tab-btn active" data-tab="form">Formulir</button>
            <button class="tab-btn" data-tab="admin">Admin</button>
        </div>
        
        <div class="form-container">
            <div class="tab-content active" id="form-tab">
                <?php if (!empty($success_message)): ?>
                    <div class="success-message">
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="error-message" style="display: block; background: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form id="registrationForm" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="nama_lengkap" class="required">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Masukkan Nama Lengkap" required>
                        <div class="error-message" id="namaError">Nama lengkap harus diisi</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="divisi" class="required">Divisi</label>
                        <input type="text" id="divisi" name="divisi" placeholder="Masukkan Divisi" required>
                        <div class="error-message" id="divisiError">Divisi harus diisi</div>
                    </div>

                    <h3 style="margin: 25px 0 15px; color: var(--primary);">Data Akun Instagram</h3>
                    
                    <!-- Wajib diisi -->
                    <div class="account-group">
                        <div class="form-group">
                            <label for="ig_account_1" class="required">Nama Akun IG</label>
                            <input type="text" id="ig_account_1" name="ig_account[]" required>
                            <div class="error-message" id="igError1">Nama akun IG harus diisi</div>
                        </div>
                        <div class="form-group">
                            <label for="screenshot_1" class="required">Bukti Screenshot</label>
                            <input type="file" id="screenshot_1" name="screenshot[]" accept="image/*" required>
                            <div class="error-message" id="screenError1">Screenshot harus diupload</div>
                        </div>
                    </div>
                    
                    <!-- Opsional -->
                    <div id="optionalAccounts">
                        <!-- Optional accounts will be added here dynamically -->
                    </div>
                    
                    <div class="buttons">
                        <button type="button" class="btn btn-secondary" id="addAccountBtn">Tambah Akun Lainnya</button>
                        <button type="submit" class="btn btn-primary">Kirim Formulir</button>
                    </div>
                </form>
            </div>
            
            <div class="tab-content" id="admin-tab">
                <div class="login-form" id="adminLogin">
                    <h3 style="text-align: center; margin-bottom: 20px;">Login Admin</h3>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password">
                    </div>
                    <button class="btn btn-primary" style="width: 100%;" id="loginBtn">Login</button>
                </div>
                
                <div class="admin-panel" id="adminPanel">
                    <h3>Data Formulir yang Terkirim</h3>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Lengkap</th>
                                    <th>Divisi</th>
                                    <th>Akun IG</th>
                                    <th>Screenshot</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody id="dataTableBody">
                                <?php
                                // Ambil data dari database
                                $result = $conn->query("
                                    SELECT s.*, sh.nama_akun_ig, sh.bukti_screenshot 
                                    FROM submissions s 
                                    LEFT JOIN screenshots sh ON s.id = sh.submission_id 
                                    ORDER BY s.created_at DESC
                                ");
                                
                                if ($result->num_rows > 0) {
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($row['nama_lengkap']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['divisi']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['nama_akun_ig']) . "</td>";
                                        echo "<td>";
                                        if (!empty($row['bukti_screenshot'])) {
                                            echo "<a href='uploads/" . htmlspecialchars($row['bukti_screenshot']) . "' target='_blank'>Lihat Screenshot</a>";
                                        } else {
                                            echo "Tidak ada";
                                        }
                                        echo "</td>";
                                        echo "<td>" . $row['created_at'] . "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5' style='text-align: center;'>Tidak ada data</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tab functionality
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const tabId = this.getAttribute('data-tab');
                    
                    // Deactivate all tabs
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Activate current tab
                    this.classList.add('active');
                    document.getElementById(`${tabId}-tab`).classList.add('active');
                });
            });
            
            // Form functionality
            const form = document.getElementById('registrationForm');
            const addAccountBtn = document.getElementById('addAccountBtn');
            const optionalAccounts = document.getElementById('optionalAccounts');
            const loginBtn = document.getElementById('loginBtn');
            const adminPanel = document.getElementById('adminPanel');
            const adminLogin = document.getElementById('adminLogin');
            
            let accountCount = 1;
            
            // Function to add optional account fields
            addAccountBtn.addEventListener('click', function() {
                if (accountCount < 5) {
                    accountCount++;
                    const newAccount = document.createElement('div');
                    newAccount.className = 'account-group optional-group';
                    newAccount.innerHTML = `
                        <h4 style="margin-bottom: 15px; color: #6c757d;">Akun Instagram Opsional ${accountCount}</h4>
                        <div class="form-group">
                            <label for="ig_account_${accountCount}">Nama Akun IG (Opsional)</label>
                            <input type="text" id="ig_account_${accountCount}" name="ig_account[]">
                        </div>
                        <div class="form-group">
                            <label for="screenshot_${accountCount}">Bukti Screenshot (Opsional)</label>
                            <input type="file" id="screenshot_${accountCount}" name="screenshot[]" accept="image/*">
                        </div>
                    `;
                    optionalAccounts.appendChild(newAccount);
                    
                    if (accountCount === 5) {
                        addAccountBtn.disabled = true;
                        addAccountBtn.style.opacity = '0.6';
                    }
                }
            });
            
            // Admin login
            loginBtn.addEventListener('click', function() {
                const username = document.getElementById('username').value;
                const password = document.getElementById('password').value;
                
                // Simple authentication
                if (username === 'admin' && password === 'admin') {
                    adminLogin.style.display = 'none';
                    adminPanel.style.display = 'block';
                } else {
                    alert('Username atau password salah!');
                }
            });
            
            // Form validation
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                // Validate required fields
                const requiredFields = [
                    { id: 'nama_lengkap', errorId: 'namaError' },
                    { id: 'divisi', errorId: 'divisiError' },
                    { id: 'ig_account_1', errorId: 'igError1' },
                    { id: 'screenshot_1', errorId: 'screenError1' }
                ];
                
                requiredFields.forEach(field => {
                    const input = document.getElementById(field.id);
                    const error = document.getElementById(field.errorId);
                    
                    if (!input.value.trim()) {
                        error.style.display = 'block';
                        input.style.borderColor = '#e74c3c';
                        isValid = false;
                    } else {
                        error.style.display = 'none';
                        input.style.borderColor = '#ddd';
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Harap isi semua field yang wajib!');
                }
            });
        });
    </script>
</body>
</html>
<?php
// Tutup koneksi database
$conn->close();
?>