<?php
include "koneksi/koneksi.php"; // koneksi database

if (isset($_POST['tambah'])) {
    // Ambil data dari form
    $kode       = $_POST['kode'];
    $nama       = $_POST['nama'];
    $kategori   = $_POST['kategori'];
    $harga_beli = $_POST['harga_beli'];
    $harga_jual = $_POST['harga_jual'];
    $stok       = $_POST['stok'];
    $status     = $_POST['status'];

    // --- Inisialisasi variabel gambar di awal ---
    $gambar = ''; // Inisialisasi dengan string kosong

    // --- Proses upload gambar ---
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $file_name = $_FILES['gambar']['name'];
        $file_tmp  = $_FILES['gambar']['tmp_name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg','jpeg','png','gif'];

        if (in_array($file_ext, $allowed_ext)) {
            // buat nama file unik
            $new_name = uniqid('produk_').'.'.$file_ext;
            $upload_path = "uploads/".$new_name;

            // Pastikan folder 'uploads' ada dan memiliki izin tulis
            if (!is_dir('uploads/')) {
                mkdir('uploads/', 0777, true); // Buat folder jika belum ada, dengan izin penuh
            }

            if (move_uploaded_file($file_tmp, $upload_path)) {
                $gambar = $new_name; // Simpan nama file yang berhasil diupload ke variabel $gambar
            } else {
                echo "<script>alert('Gagal upload gambar!'); window.location='produk';</script>";
                exit;
            }
        } else {
            echo "<script>alert('Format gambar tidak diizinkan!'); window.location='produk';</script>";
            exit;
        }
    }

    // --- Simpan data ke database ---
    $stmt = $conn->prepare("INSERT INTO barang
        (barang_kode, barang_nama, barang_kategori, barang_harga_beli, barang_harga_jual, barang_stok, barang_status, barang_gambar)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Perbaikan di sini: gunakan variabel $gambar, bukan $new_name
    $stmt->bind_param("ssiiiiis", $kode, $nama, $kategori, $harga_beli, $harga_jual, $stok, $status, $gambar);

    if ($stmt->execute()) {
        echo "<script>alert('Produk berhasil disimpan!'); window.location='produk';</script>";
    } else {
        // Tampilkan error SQL untuk debugging
        echo "<script>alert('Gagal menyimpan produk! Error: " . $stmt->error . "'); window.location='produk';</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: produk");
    exit;
}
?>