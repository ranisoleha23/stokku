<?php
include "koneksi/koneksi.php";

if (isset($_POST['update'])) {
  $id         = (int)$_POST['id'];
  $kode       = $_POST['kode'];
  $kategori   = (int)$_POST['kategori'];
  $nama       = $_POST['nama'];
  $harga_beli = (int)$_POST['harga_beli'];
  $harga_jual = (int)$_POST['harga_jual'];
  $stok       = (int)$_POST['stok'];
  $status     = (int)$_POST['status'];

  // ambil gambar lama
  $q = $conn->query("SELECT barang_gambar FROM barang WHERE barang_id=$id");
  $r = $q->fetch_assoc();
  $gambar = $r['barang_gambar'];

  // jika ada upload baru
  if (!empty($_FILES['gambar']['name'])) {
    $targetDir = "uploads/";
    $fileName = time() . "_" . basename($_FILES['gambar']['name']);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $targetFile)) {
      if (!empty($gambar) && file_exists($targetDir.$gambar)) {
        unlink($targetDir.$gambar);
      }
      $gambar = $fileName;
    }
  }

  $stmt = $conn->prepare("UPDATE barang 
    SET barang_kode=?, barang_kategori=?, barang_nama=?, 
        barang_harga_beli=?, barang_harga_jual=?, barang_stok=?, 
        barang_status=?, barang_gambar=? 
    WHERE barang_id=?");

  $stmt->bind_param("sisiiiisi", $kode, $kategori, $nama, $harga_beli, $harga_jual, $stok, $status, $gambar, $id);

  if ($stmt->execute()) {
      header("Location: produk.php?msg=updated");
  } else {
      echo "Error: " . $stmt->error;
  }
}
?>
