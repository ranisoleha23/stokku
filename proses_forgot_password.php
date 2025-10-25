<?php
session_start();
require_once 'koneksi/koneksi.php'; // pastikan path sesuai

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_username = trim($_POST['email_username']);

    if (empty($email_username)) {
        $_SESSION['error'] = "Email atau username wajib diisi!";
        header("Location: auth-forgot-password-basic.php");
        exit;
    }

    // Cek apakah user ada di database
    $sql = "SELECT * FROM users WHERE user_username = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email_username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $_SESSION['error'] = "User tidak ditemukan!";
        header("Location: auth-forgot-password-basic.php");
        exit;
    }

    $user = $result->fetch_assoc();

    // Generate password sementara
    $temp_pass = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 8);
    $hashed_pass = password_hash($temp_pass, PASSWORD_DEFAULT);

    // Update password sementara di database
    $update = $conn->prepare("UPDATE users SET user_pass = ? WHERE user_id = ?");
    $update->bind_param("si", $hashed_pass, $user['user_id']);
    if ($update->execute()) {
        // Simpan password sementara ke session (untuk demo)
        $_SESSION['success'] = "Password sementara berhasil dibuat: <b>$temp_pass</b>. Silakan login dan ubah password Anda!";
        header("Location: auth-login-basic.php");
        exit;
    } else {
        $_SESSION['error'] = "Terjadi kesalahan, coba lagi!";
        header("Location: auth-forgot-password-basic.php");
        exit;
    }

} else {
    header("Location: auth-forgot-password-basic.php");
    exit;
}
?>
