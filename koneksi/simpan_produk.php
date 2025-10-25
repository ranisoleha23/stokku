<?php
include "koneksi.php"; // koneksi database

if (isset($_POST['tambah'])) {
    // Ambil data dari form
    $kode       = $_POST['kode'];
    $nama       = $_POST['nama'];
    $kategori   = $_POST['kategori'];
    $harga_beli = $_POST['harga_beli'];
    $harga_jual = $_POST['harga_jual'];
    $stok       = $_POST['stok'];
    $status     = $_POST['status'];

    // --- Proses upload gambar ---
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $file_name = $_FILES['gambar']['name'];
        $file_tmp  = $_FILES['gambar']['tmp_name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg','jpeg','png','gif'];

        if (in_array($file_ext, $allowed_ext)) {
            // buat nama file unik
            $new_name = uniqid('produk_').'.'.$file_ext;
            $upload_path = "../uploads/".$new_name;

            if (move_uploaded_file($file_tmp, $upload_path)) {
                $gambar = $new_name;
            } else {
                echo "<script>alert('Gagal upload gambar!'); window.location='../halaman/produk.php';</script>";
                exit;
            }
        } else {
            echo "<script>alert('Format gambar tidak diizinkan!'); window.location='../halaman/produk.php';</script>";
            exit;
        }
    }

    // --- Simpan data ke database ---
    $stmt = $conn->prepare("INSERT INTO barang 
        (barang_kode, barang_nama, barang_kategori, barang_harga_beli, barang_harga_jual, barang_stok, barang_status, barang_gambar) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssiiiiis", $kode, $nama, $kategori, $harga_beli, $harga_jual, $stok, $status, $new_name);

    if ($stmt->execute()) {
        echo "<script>alert('Produk berhasil disimpan!'); window.location='../halaman/produk.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan produk!'); window.location='../halaman/produk.php';</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: ../produk.php");
    exit;
}
?>
