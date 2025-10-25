<?php
session_start();
require_once 'koneksi/koneksi.php';

// Fungsi format rupiah
function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Ambil invoice dari GET
$invoice = $_GET['invoice'] ?? null;
if (!$invoice) {
    die("<h1>Invoice tidak ditemukan!</h1>");
}

// Ambil data penjualan utama (header)
$sql_main = "SELECT p.jual_invoice, p.jual_tanggal, u.user_username as kasir, 
                    SUM(p.jual_harga_total) as subtotal, 
                    MAX(p.total_bayar) as bayar
             FROM penjualan p
             LEFT JOIN users u ON p.jual_user = u.user_id
             WHERE p.jual_invoice = ?
             GROUP BY p.jual_invoice, p.jual_tanggal, u.user_username";
$stmt = mysqli_prepare($conn, $sql_main);
mysqli_stmt_bind_param($stmt, "s", $invoice);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$main = mysqli_fetch_assoc($result);

if (!$main) {
    die("<h1>Data transaksi tidak ditemukan!</h1>");
}

// Ambil detail item
$sql_detail = "SELECT b.barang_nama, p.jual_qty, (p.jual_harga_total / p.jual_qty) AS harga_satuan, p.jual_harga_total
               FROM penjualan p
               JOIN barang b ON p.jual_barang = b.barang_id
               WHERE p.jual_invoice = ?";
$stmt2 = mysqli_prepare($conn, $sql_detail);
mysqli_stmt_bind_param($stmt2, "s", $invoice);
mysqli_stmt_execute($stmt2);
$detail_result = mysqli_stmt_get_result($stmt2);
$items = [];
while ($row = mysqli_fetch_assoc($detail_result)) {
    $items[] = [
        'nama' => $row['barang_nama'],
        'qty' => $row['jual_qty'],
        'harga' => $row['harga_satuan'],
        'total' => $row['jual_harga_total']
    ];
}

// Hitung kembali
$subtotal = $main['subtotal'];
$bayar    = $main['bayar'];
$kembali  = $bayar - $subtotal;

// Siapkan data struk untuk ditampilkan
$struk = [
    'nama_toko'   => 'FURNITURE STORE',
    'alamat_toko' => 'Jl.Pramuka, Kabupaten Sukoharjo',
    'invoice'     => $main['jual_invoice'],
    'tanggal'     => date("d M Y H:i:s", strtotime($main['jual_tanggal'])),
    'kasir'       => $main['kasir'],
    'items'       => $items,
    'subtotal'    => $subtotal,
    'bayar'       => $bayar,
    'kembali'     => $kembali
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Belanja - <?= htmlspecialchars($struk['nama_toko']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { background-color: #808080; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .receipt-container { background-color: #fff; width: 380px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.15); border-radius: 5px; }
        .receipt-content { font-family: 'Source Code Pro', monospace; color: #000; font-size: 14px; }
        .header, .footer { text-align: center; }
        h1 { margin: 0 0 10px 0; font-size: 20px; font-weight: 500; }
        .store-info p { margin: 2px 0; font-size: 15px; }
        .transaction-info .row, .items-table .row, .summary-table .row { display: flex; justify-content: space-between; margin-bottom: 6px; }
        .separator { border-top: 1px dashed #000; margin: 15px 0; }
        .footer p { font-size: 15px; margin-top: 15px; }
        .buttons-container { display: flex; justify-content: space-between; margin-top: 25px; }
        .btn { flex: 1; padding: 10px; border: 1px solid #ccc; background-color: #fff; border-radius: 5px; cursor: pointer; font-family: 'Poppins', sans-serif; font-size: 14px; text-align: center; }
        .btn:first-child { margin-right: 10px; }
        @media print {
            body * { visibility: hidden; }
            .receipt-container, .receipt-container * { visibility: visible; }
            body { background-color: #fff; display: block; margin: 0; padding: 0; }
            .receipt-container { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border-radius: 0; padding: 0; }
            .receipt-content, .receipt-content * { color: #000 !important; }
            .buttons-container { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-content">
            <header class="header"><h1>Struk Belanja</h1></header>
            <div class="separator"></div>
            <section class="store-info">
                <p><strong><?= htmlspecialchars($struk['nama_toko']) ?></strong></p>
                <p><?= htmlspecialchars($struk['alamat_toko']) ?></p>
            </section>
            <div class="separator"></div>
            <section class="transaction-info">
                <div class="row"><span>Tanggal</span><span><?= htmlspecialchars($struk['tanggal']) ?></span></div>
                <div class="row"><span>Kasir</span><span><?= htmlspecialchars($struk['kasir']) ?></span></div>
            </section>
            <div class="separator"></div>
            <section class="items-table">
                <?php foreach ($struk['items'] as $item): ?>
                <div class="row">
                    <span><?= $item['qty'] . 'x ' . htmlspecialchars($item['nama']) ?></span>
                    <span><?= format_rupiah($item['harga']) ?></span>
                </div>
                <?php endforeach; ?>
            </section>
            <div class="separator"></div>
            <section class="summary-table">
                <div class="row"><span>Subtotal :</span><span><?= format_rupiah($struk['subtotal']) ?></span></div>
                <div class="row"><span>Bayar :</span><span><?= format_rupiah($struk['bayar']) ?></span></div>
                <div class="row"><span>Kembali :</span><span><?= format_rupiah($struk['kembali']) ?></span></div>
            </section>
            <div class="separator" style="border-style: solid; margin: 20px 0;"></div>
            <footer class="footer"><p>Terima Kasih Telah Berbelanja!</p></footer>
        </div>
        <div class="buttons-container">
            <button class="btn" onclick="window.print()">Cetak</button>
            <button class="btn" onclick="window.history.back();">Tutup</button>
        </div>
    </div>

    <script>window.onload = function() { window.print(); };</script>
</body>
</html>
