<?php
session_start();

// =========================================================================
// --- PERBAIKAN UTAMA: Menekan output error PHP yang tidak diinginkan ---
// =========================================================================
ini_set('display_errors', 0);
error_reporting(0);

require_once 'koneksi/koneksi.php';

// Fungsi format rupiah
function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi untuk mengirim respons JSON
function send_json_response($success, $message, $data = []) {
    header('Content-Type: application/json');
    if (!$success) http_response_code(400);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit();
}

try {
    if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
        throw new Exception('Sesi Anda telah berakhir, silakan login kembali.');
    }
    $user_id = $_SESSION['user_id'] ?? null;
    if (!$user_id) throw new Exception('Sesi pengguna tidak valid. Mohon login ulang.');

    if (!$conn) throw new Exception('Gagal terhubung ke database.');

    $json_data = file_get_contents('php://input');
    $request_body = json_decode($json_data, true);
    $cart_items = $request_body['cart'] ?? [];
    $payment_amount = (float)($request_body['payment'] ?? 0);

    if (empty($cart_items) || !is_array($cart_items)) {
        throw new Exception('Keranjang kosong atau data tidak valid.');
    }

    mysqli_begin_transaction($conn);

    $jual_invoice = (int)(date('ymd') . rand(100, 999));
    $jual_tanggal = date('Y-m-d H:i:s');
    $grand_total = 0;

    $products_for_transaction = [];
    $items_for_receipt = [];

    foreach ($cart_items as $item) {
        $barang_id = (int)$item['id'];
        $jumlah_keluar = (int)$item['quantity'];
        if ($barang_id <= 0 || $jumlah_keluar <= 0) throw new Exception('Data item di keranjang tidak valid.');

        // Ambil data barang untuk cek stok
        $sql_get_product = "SELECT barang_nama, barang_harga_jual, barang_stok 
                            FROM barang WHERE barang_id = ? FOR UPDATE";
        $stmt_get_product = mysqli_prepare($conn, $sql_get_product);
        mysqli_stmt_bind_param($stmt_get_product, "i", $barang_id);
        mysqli_stmt_execute($stmt_get_product);
        $product_data = mysqli_stmt_get_result($stmt_get_product)->fetch_assoc();

        if (!$product_data) throw new Exception("Produk ID {$barang_id} tidak ditemukan.");
        if ($jumlah_keluar > $product_data['barang_stok']) throw new Exception("Stok untuk '{$product_data['barang_nama']}' tidak cukup.");

        $harga_satuan = (float)$product_data['barang_harga_jual'];
        $harga_total_item = $harga_satuan * $jumlah_keluar;
        $grand_total += $harga_total_item;

        $products_for_transaction[] = [
            'id' => $barang_id,
            'quantity' => $jumlah_keluar,
            'harga_satuan' => $harga_satuan,
            'harga_total' => $harga_total_item
        ];

        $items_for_receipt[] = [
            'nama' => $product_data['barang_nama'],
            'qty' => $jumlah_keluar,
            'harga_satuan'=> format_rupiah($harga_satuan),
            'total_item'  => format_rupiah($harga_total_item)
        ];
    }

    if ($payment_amount < $grand_total) {
        throw new Exception("Jumlah pembayaran tidak mencukupi. Total belanja adalah " . format_rupiah($grand_total));
    }

    // ===== PROSES TRANSAKSI =====
    foreach ($products_for_transaction as $item_data) {

        // 1. Masukkan ke tabel penjualan
        $sql_insert_penjualan = "INSERT INTO penjualan 
            (jual_invoice, jual_barang, jual_harga_satuan, jual_qty, jual_harga_total, jual_tanggal, jual_user, total_bayar) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_penjualan = mysqli_prepare($conn, $sql_insert_penjualan);
        mysqli_stmt_bind_param($stmt_penjualan, "iiddisid", 
            $jual_invoice, 
            $item_data['id'], 
            $item_data['harga_satuan'], 
            $item_data['quantity'], 
            $item_data['harga_total'], 
            $jual_tanggal, 
            $user_id, 
            $grand_total
        );
        if (!mysqli_stmt_execute($stmt_penjualan)) throw new Exception("Gagal menyimpan data penjualan.");

        // 2. Masukkan ke tabel stok (riwayat keluar)
        $sql_insert_stok = "INSERT INTO stok (stok_barang, stok_qty, stok_status, stok_transaksi_terakhir) 
                            VALUES (?, ?, 2, NOW())";
        $stmt_stok = mysqli_prepare($conn, $sql_insert_stok);
        mysqli_stmt_bind_param($stmt_stok, "ii", $item_data['id'], $item_data['quantity']);
        if (!mysqli_stmt_execute($stmt_stok)) throw new Exception("Gagal mencatat riwayat stok keluar.");

        // 3. **Masukkan ke tabel transaksi**
        $sql_insert_transaksi = "INSERT INTO transaksi (barang_id, jumlah, tipe, keterangan, waktu_transaksi)
                                 VALUES (?, ?, 'keluar', 'Penjualan POS', NOW())";
        $stmt_transaksi = mysqli_prepare($conn, $sql_insert_transaksi);
        mysqli_stmt_bind_param($stmt_transaksi, "ii", $item_data['id'], $item_data['quantity']);
        if (!mysqli_stmt_execute($stmt_transaksi)) throw new Exception("Gagal mencatat transaksi.");

        // 4. Update stok barang
        $sql_update_barang = "UPDATE barang SET barang_stok = barang_stok - ? WHERE barang_id = ?";
        $stmt_barang = mysqli_prepare($conn, $sql_update_barang);
        mysqli_stmt_bind_param($stmt_barang, "ii", $item_data['quantity'], $item_data['id']);
        if (!mysqli_stmt_execute($stmt_barang)) throw new Exception("Gagal mengurangi stok barang.");
    }

    $change_amount = $payment_amount - $grand_total;

    // Payload struk
    $receipt_payload = [
        'nama_toko'     => 'TOKO STOKKU FURNITURE',
        'alamat_toko'   => 'Jl. Prabot No. 88, Solo',
        'tanggal'       => date("d M Y H:i:s"),
        'kasir'         => $_SESSION['username'] ?? 'Staf',
        'items'         => $items_for_receipt,
        'subtotal'      => $grand_total,
        'bayar'         => $payment_amount,
        'kembali'       => $change_amount,
    ];

    mysqli_commit($conn);
    send_json_response(true, 'Transaksi berhasil diproses!', ['receipt_data' => $receipt_payload]);

} catch (Exception $e) {
    if ($conn && mysqli_get_connection_stats($conn)['in_transaction']) {
        mysqli_rollback($conn);
    }
    send_json_response(false, $e->getMessage());
}
?>
