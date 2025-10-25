<?php
include "../koneksi/koneksi.php"; // koneksi database

// Cek apakah form disubmit
if (isset($_POST['tambah'])) {
    // Ambil data dari form
    $nama = $_POST['nama'];
    $telepon = $_POST['telepon'];
    $alamat = $_POST['alamat'];
    
    // Ubah status menjadi 1 atau 0
    $status = ($_POST['status'] === 'Aktif') ? 1 : 0;

    // Simpan ke database
    $stmt = $conn->prepare("INSERT INTO supplier (supplier_nama, supplier_telepon, supplier_alamat, supplier_status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $nama, $telepon, $alamat, $status);
    
    if ($stmt->execute()) {
        // Redirect ke halaman supplier
        header("Location: supplier.php");
        exit;
    } else {
        echo "Gagal menyimpan supplier: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();
} else {
    // Jika langsung akses file tanpa POST
    header("Location: supplier.php");
    exit;
}
