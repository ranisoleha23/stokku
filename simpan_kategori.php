<?php
include "koneksi/koneksi.php";
include "auth.php";

// Hanya admin yang boleh akses untuk menambah kategori
check_access(['admin']);

// Tambah kategori
if (isset($_POST['tambah'])) {
    $name = $_POST['name'];
    $status = intval($_POST['status']);

    // Menggunakan prepared statement untuk keamanan
    $stmt = $conn->prepare("INSERT INTO kategori (kategori_name, kategori_status) VALUES (?, ?)");
    $stmt->bind_param("si", $name, $status); // s=string, i=integer
    $stmt->execute();
    $stmt->close();
    header("Location: kategori.php?msg=added");
    exit;
} else {
    // Jika akses langsung ke simpan_kategori.php tanpa POST data tambah
    header("Location: kategori.php");
    exit;
}
?>