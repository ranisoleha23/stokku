<?php
session_start();
include "koneksi/koneksi.php"; // koneksi database

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barang_id = $_POST['barang_id'] ?? null;
    $supplier_id = $_POST['supplier_id'] ?? null;
    $jumlah = $_POST['jumlah'] ?? null;
    $user_id = $_SESSION['user_id'] ?? null; // pastikan user login

    // Validasi input
    if (!$barang_id || !$jumlah || !is_numeric($jumlah) || $jumlah < 1) {
        $_SESSION['error'] = "Data tidak valid.";
        header("Location: inventory.php");
        exit;
    }

    $barang_id = (int)$barang_id;
    $jumlah = (int)$jumlah;
    $supplier_id = $supplier_id ? (int)$supplier_id : null;

    // Validasi supplier
    if (!$supplier_id) {
        $_SESSION['error'] = "Supplier harus dipilih.";
        header("Location: inventory.php");
        exit;
    }

    $stmtCekSupplier = $conn->prepare("SELECT supplier_id FROM supplier WHERE supplier_id = ?");
    $stmtCekSupplier->bind_param("i", $supplier_id);
    $stmtCekSupplier->execute();
    $stmtCekSupplier->store_result();
    if ($stmtCekSupplier->num_rows === 0) {
        $_SESSION['error'] = "Supplier tidak ditemukan di database.";
        header("Location: inventory.php");
        exit;
    }
    $stmtCekSupplier->close();

    // Ambil data barang saat ini
    $stmt = $conn->prepare("SELECT barang_stok, barang_harga_beli FROM barang WHERE barang_id = ?");
    $stmt->bind_param("i", $barang_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $_SESSION['error'] = "Barang tidak ditemukan.";
        header("Location: inventory.php");
        exit;
    }
    $barang = $result->fetch_assoc();
    $stok_sekarang = (int)$barang['barang_stok'];
    $harga_beli = (float)$barang['barang_harga_beli'];
    $stmt->close();

    // Masukkan data ke tabel stok
    $stmt = $conn->prepare("INSERT INTO stok (stok_barang, stok_qty, stok_status, supplier_id, stok_user, stok_transaksi_terakhir) VALUES (?, ?, 1, ?, ?, NOW())");
    $stmt->bind_param("iiii", $barang_id, $jumlah, $supplier_id, $user_id);
    if ($stmt->execute()) {
        $stmt->close();

        // Update stok barang
        $stok_akhir = $stok_sekarang + $jumlah;
        $stmt2 = $conn->prepare("UPDATE barang SET barang_stok = ? WHERE barang_id = ?");
        $stmt2->bind_param("ii", $stok_akhir, $barang_id);
        $stmt2->execute();
        $stmt2->close();

        // Tambahkan log ke tabel transaksi
        $keterangan = "Barang Masuk via Inventory";
        $stmt3 = $conn->prepare("INSERT INTO transaksi (barang_id, jumlah, tipe, keterangan) VALUES (?, ?, 'masuk', ?)");
        $stmt3->bind_param("iis", $barang_id, $jumlah, $keterangan);
        $stmt3->execute();
        $stmt3->close();

        $_SESSION['success'] = "Barang masuk berhasil ditambahkan.";
        header("Location: inventory.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menambahkan barang masuk. Pastikan supplier dan barang valid.";
        header("Location: inventory.php");
        exit;
    }
} else {
    header("Location: inventory.php");
    exit;
}
?>
