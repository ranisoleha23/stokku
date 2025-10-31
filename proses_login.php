<?php
session_start();
require_once 'koneksi/koneksi.php'; // sesuaikan path sesuai struktur project

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        echo "<script>alert('Username dan Password wajib diisi!'); window.location='login';</script>";
        exit;
    }

    // Gunakan prepared statement untuk keamanan
    $sql = "SELECT user_id, user_username, user_pass, user_role 
            FROM users 
            WHERE user_username = ? 
            LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['user_pass'])) {
        // Simpan session
        $_SESSION['login_status'] = true;
        $_SESSION['user_id']      = $user['user_id'];
        $_SESSION['username']     = $user['user_username'];
        $_SESSION['user_role']    = $user['user_role'];

        // Redirect berdasarkan role
        switch ($user['user_role']) {
            case 'admin':
                header('Location: dhasboard');
                break;
            case 'kasir':
                header('Location: pos');
                break;
            case 'owner':
                header('Location: dhasboard');
                break;
            default:
                echo "<script>alert('Role tidak dikenal!'); window.location='login';</script>";
        }
        exit;
    } else {
        echo "<script>alert('Username atau password salah!'); window.location='login';</script>";
        exit;
    }
} else {
    header('Location: login');
    exit;
}
?>
