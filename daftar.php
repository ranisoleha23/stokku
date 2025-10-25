<?php 
// pages/daftar.php

// Ensure session is started IF it's not already
// It's best to call session_start() once in your application's entry point,
// but if this file can be accessed directly, this prevents errors.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$base_url_app = 'http://localhost/stokku/'; 

$nama = $email = ''; 
$error_message = ''; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = htmlspecialchars($_POST['nama'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $password = htmlspecialchars($_POST['password'] ?? '');
    $konfirmasi_password = htmlspecialchars($_POST['konfirmasi_password'] ?? '');

    $errors = [];

    if (empty($nama)) {
        $errors[] = "Nama tidak boleh kosong.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
    }
    if ($password !== $konfirmasi_password) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }

    if (empty($errors)) {
        $_SESSION['registration_status'] = 'success_demo';
        header("Location: {$base_url_app}login.php");
        exit(); 
    }
    
    if (!empty($errors)) {
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Stokku Gratis - Aplikasi Kasir & Manajemen Stok</title>
    <meta name="description" content="Daftar akun gratis di Stokku untuk memulai manajemen penjualan dan stok yang lebih efisien bagi bisnis Anda.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f8f9fa; 
            display: flex; 
            flex-direction: column; /* Allow content to stack */
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0;
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; /* Improved font stack */
            color: #333;
        }
        .register-card { 
            background-color: #ffffff; 
            padding: 30px; 
            border-radius: 10px; /* Slightly more rounded corners */
            box-shadow: 0 6px 20px rgba(0,0,0,0.1); /* Stronger, softer shadow */
            width: 100%; 
            max-width: 450px; /* Slightly narrower for a more focused look */
            margin: 20px; 
            animation: fadeIn 0.5s ease-out; /* Simple fade-in animation */
        }
        .register-card .logo {
            display: block;
            margin: 0 auto 20px auto;
            max-width: 150px;
        }
        .register-card h2 {
            font-size: 1.9rem; /* Slightly larger heading */
            margin-bottom: 8px;
            color: #343a40;
            font-weight: 700; /* Bolder */
        }
        .register-card p.subtitle {
            font-size: 1rem; /* Slightly larger subtitle */
            color: #6c757d;
            margin-bottom: 30px; /* More space below subtitle */
        }
        .form-label {
            font-weight: 500; /* Slightly bolder labels */
            color: #495057;
        }
        .form-control {
            border-radius: 6px; /* Slightly rounded input fields */
            padding: 10px 15px;
            border: 1px solid #ced4da;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .form-control:focus {
            border-color: #8a63d2; /* Purple border on focus */
            box-shadow: 0 0 0 0.25rem rgba(111, 66, 193, 0.25); /* Purple shadow on focus */
        }
        .btn-purple {
            background-color: #6f42c1; 
            border-color: #6f42c1;
            padding: 12px 20px; /* Larger button */
            font-size: 1.1rem;
            border-radius: 7px; /* Rounded button */
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .btn-purple:hover {
            background-color: #5a3699; 
            border-color: #5a3699;
            transform: translateY(-2px); /* Slight lift on hover */
        }
        .btn-purple:active {
            transform: translateY(0);
        }

        .alert-danger {
            border-radius: 8px;
            font-size: 0.95rem;
        }

        /* Footer styling */
        .page-footer {
            margin-top: 30px; /* Space between card and footer */
            font-size: 0.85rem;
            color: #777;
            text-align: center;
        }

        /* Animation Keyframes */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive adjustments */
        @media (max-width: 576px) {
            .register-card {
                padding: 25px; 
                margin: 15px;
            }
            .register-card h2 {
                font-size: 1.7rem;
            }
            .register-card p.subtitle {
                font-size: 0.95rem;
            }
            .page-footer {
                margin-top: 20px;
                padding-bottom: 10px; /* Ensure space from bottom edge */
            }
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="text-center mb-4">
            <img src="<?php echo $base_url_app; ?>uploads/stokku.png" alt="Logo Stokku" class="logo mb-2">
            <h2 class="mb-0">Daftar Akun</h2>
            <p class="subtitle">Mulai kelola bisnismu lebih baik hari ini!</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo $base_url_app; ?>pages/daftar.php" method="POST">
            <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama" name="nama" value="<?php echo htmlspecialchars($nama); ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="mb-4">
                <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
                <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" required>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg btn-purple">Daftar Sekarang</button>
            </div>
        </form>
        <div class="text-center mt-4">
            Sudah punya akun? <a href="<?php echo $base_url_app; ?>login.php" class="text-purple-link" style="color: #6f42c1; text-decoration: none;">Login di sini</a>
        </div>
    </div>
    
    <div class="page-footer">
        &copy; 2025 Stokku. Aplikasi Kasir Terbaik.
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>