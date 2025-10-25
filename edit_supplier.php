<?php
include "koneksi/koneksi.php";
include "auth.php";

check_access(['admin']);

if (isset($_POST['update'])) {
    $id      = intval($_POST['id']);
    $nama    = trim($_POST['nama']);
    $telepon = trim($_POST['telepon']);
    $alamat  = trim($_POST['alamat']);
    $status  = intval($_POST['status']);

    if ($id > 0 && $nama != "" && $telepon != "" && $alamat != "") {
        $stmt = $conn->prepare("UPDATE supplier 
                                SET supplier_nama=?, supplier_telepon=?, supplier_alamat=?, supplier_status=? 
                                WHERE supplier_id=?");
        $stmt->bind_param("sssii", $nama, $telepon, $alamat, $status, $id);

        if ($stmt->execute()) {
            header("Location: supplier.php?msg=updated");
            exit;
        } else {
            echo "Gagal update: " . $conn->error;
        }
    } else {
        echo "Data tidak valid!";
    }
} else {
    header("Location: supplier.php");
    exit;
}
?>
