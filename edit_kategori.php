<?php
include "koneksi/koneksi.php"; // koneksi database
include "auth.php"; // cek hak akses

// Hanya admin yang boleh update kategori
check_access(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = intval($_POST['id']); 
    $name   = trim($_POST['name']);
    $status = intval($_POST['status']);

    if ($id > 0 && !empty($name)) {
        // pakai prepared statement biar aman
        $stmt = $conn->prepare("UPDATE kategori SET kategori_name = ?, kategori_status = ? WHERE kategori_id = ?");
        $stmt->bind_param("sii", $name, $status, $id);

        if ($stmt->execute()) {
            header("Location: kategori.php?msg=updated");
            exit;
        } else {
            echo "Gagal update kategori: " . $conn->error;
        }
    } else {
        echo "Data tidak valid!";
    }
} else {
    header("Location: kategori.php");
    exit;
}
?>
