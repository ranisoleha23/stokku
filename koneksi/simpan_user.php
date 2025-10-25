<?php
include "koneksi/koneksi.php";

if (isset($_POST['tambah'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];       // tetap string, jangan (int)
    $status = $_POST['status'];   // tetap string

    $stmt = $conn->prepare("INSERT INTO users (user_username, user_pass, user_role, user_status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $password, $role, $status); // gunakan ssss, bukan ssii

    if ($stmt->execute()) {
        header("Location: ../user.php?msg=success");
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
    exit;

}
?>
