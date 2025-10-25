<?php
include "../koneksi/koneksi.php";
include "auth.php";

check_access(['admin']);

if(isset($_POST['update'])){
    $id       = intval($_POST['id']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role     = $_POST['role'];
    $status   = $_POST['status'];

    if(!empty($username) && !empty($role) && !empty($status)){
        if(!empty($password)){
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET user_username=?, user_pass=?, user_role=?, user_status=? WHERE user_id=?");
            $stmt->bind_param("ssssi", $username, $hashed, $role, $status, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET user_username=?, user_role=?, user_status=? WHERE user_id=?");
            $stmt->bind_param("sssi", $username, $role, $status, $id);
        }

        if($stmt->execute()){
            header("Location: ../user.php?msg=updated");
            exit;
        } else {
            echo "Gagal update user: ".$conn->error;
        }
    } else {
        echo "Data tidak lengkap!";
    }
} else {
    header("Location: ../user.php");
    exit;
}
?>
