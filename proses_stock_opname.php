<?php
session_start();
include "koneksi/koneksi.php"; // koneksi database

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barang_id = $_POST['barang_id'] ?? null;
    $stok_fisik = $_POST['stok_fisik'] ?? null;
    $user_id = $_SESSION['user_id'] ?? null; // pastikan user login

    // Validasi input
    if (!$barang_id || $stok_fisik === null || !is_numeric($stok_fisik) || $stok_fisik < 0) {
        $_SESSION['error'] = "Data tidak valid.";
        header("Location: inventory.php");
        exit;
    }

    if (!$user_id) {
        $_SESSION['error'] = "Anda harus login untuk melakukan stock opname.";
        header("Location: inventory.php");
        exit;
    }

    $barang_id = (int)$barang_id;
    $stok_fisik = (int)$stok_fisik;

    // Ambil stok saat ini di tabel barang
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
    $stok_sistem = (int)$barang['barang_stok'];
    $harga_beli = (float)$barang['barang_harga_beli'];
    $stmt->close();

    // Hitung selisih stok
    $selisih = $stok_fisik - $stok_sistem;
    $status = $selisih >= 0 ? 1 : 2; // 1 = tambah, 2 = kurang

    // Simpan ke tabel stok sebagai Stock Opname
    $stmt = $conn->prepare("
        INSERT INTO stok (stok_barang, stok_qty, stok_status, stok_user, stok_transaksi_terakhir, stok_keterangan)
        VALUES (?, ?, ?, ?, NOW(), 'Stock Opname')
    ");
    $stmt->bind_param("iiis", $barang_id, abs($selisih), $status, $user_id);

    if ($stmt->execute()) {
        $stmt->close();

        // Update stok akhir di tabel barang
        $stok_akhir = $stok_fisik;
        $stmt2 = $conn->prepare("UPDATE barang SET barang_stok = ? WHERE barang_id = ?");
        $stmt2->bind_param("ii", $stok_akhir, $barang_id);
        $stmt2->execute();
        $stmt2->close();

        // Tambahkan ke tabel transaksi
        if ($selisih != 0) { // hanya catat jika ada perubahan stok
            $tipe = $selisih > 0 ? 'masuk' : 'keluar';
            $keterangan = "Stock Opname";
            $stmt3 = $conn->prepare("INSERT INTO transaksi (barang_id, jumlah, tipe, keterangan) VALUES (?, ?, ?, ?)");
            $stmt3->bind_param("iiss", $barang_id, abs($selisih), $tipe, $keterangan);
            $stmt3->execute();
            $stmt3->close();
        }

        $_SESSION['success'] = "Stock Opname berhasil disimpan.";
        header("Location: inventory.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menyimpan Stock Opname.";
        header("Location: inventory.php");
        exit;
    }
} else {
    header("Location: inventory.php");
    exit;
}
?>
