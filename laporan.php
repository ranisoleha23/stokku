<?php
include "koneksi/koneksi.php";
include "auth.php";

check_access(['admin','owner']);

// =======================
// Perbaikan timezone
// =======================
date_default_timezone_set("Asia/Jakarta");
mysqli_query($conn, "SET time_zone = '+07:00'");

// Debug cek MySQL waktu
$res = mysqli_query($conn, "SELECT NOW() AS waktu_mysql, @@session.time_zone AS tz");
$row = mysqli_fetch_assoc($res);
error_log("DEBUG: Waktu MySQL = {$row['waktu_mysql']} | TZ = {$row['tz']}");

// Ambil periode & tab
$periode = $_GET['periode'] ?? 'hari_ini';
$tab = $_GET['tab'] ?? 'penjualan';

// Kondisi tanggal berdasarkan periode
switch($periode){
    case 'minggu_ini':
        $date_condition = "YEARWEEK(p.jual_tanggal,1)=YEARWEEK(CURDATE(),1)";
        $stok_condition = "YEARWEEK(s.stok_transaksi_terakhir,1)=YEARWEEK(CURDATE(),1)";
        break;
    case 'bulan_ini':
        $date_condition = "MONTH(p.jual_tanggal)=MONTH(CURDATE()) AND YEAR(p.jual_tanggal)=YEAR(CURDATE())";
        $stok_condition = "MONTH(s.stok_transaksi_terakhir)=MONTH(CURDATE()) AND YEAR(s.stok_transaksi_terakhir)=YEAR(CURDATE())";
        break;
    default: // hari_ini
        $date_condition = "DATE(p.jual_tanggal)=CURDATE()";
        $stok_condition = "DATE(s.stok_transaksi_terakhir)=CURDATE()";
        break;
}

// =======================
// Data Laporan Penjualan
// =======================
$sql_penjualan = "
    SELECT 
        p.jual_invoice,
        MAX(p.jual_tanggal) AS jual_tanggal,
        GROUP_CONCAT(CONCAT(b.barang_nama, ' (', p.jual_qty, ')') SEPARATOR ', ') AS barang_nama,
        SUM(p.jual_qty * p.jual_harga_satuan) AS total,
        u.user_username AS kasir
    FROM penjualan AS p
    JOIN barang AS b ON p.jual_barang = b.barang_id
    LEFT JOIN users AS u ON p.jual_user = u.user_id
    WHERE $date_condition
    GROUP BY p.jual_invoice, u.user_username
    ORDER BY MAX(p.jual_tanggal) DESC
";


$res_penjualan = mysqli_query($conn, $sql_penjualan);
if (!$res_penjualan) die("Query Penjualan Error: ".mysqli_error($conn));
$laporan_penjualan = mysqli_fetch_all($res_penjualan, MYSQLI_ASSOC);

$total_penjualan = 0;
foreach($laporan_penjualan as $item){
    $total_penjualan += (float)$item['total'];
}

// =======================
// Data Barang Masuk
// =======================
$sql_masuk = "
    SELECT
        s.stok_transaksi_terakhir,
        b.barang_nama AS barang,
        COALESCE(sp.supplier_nama,'-') AS supplier,
        s.stok_qty
    FROM stok AS s
    JOIN barang AS b ON s.stok_barang = b.barang_id
    LEFT JOIN supplier AS sp ON s.supplier_id = sp.supplier_id
    WHERE s.stok_status=1
      AND $stok_condition
    ORDER BY s.stok_transaksi_terakhir DESC
";

$res_masuk = mysqli_query($conn, $sql_masuk);
if (!$res_masuk) die("Query Barang Masuk Error: ".mysqli_error($conn));
$barang_masuk_list = mysqli_fetch_all($res_masuk, MYSQLI_ASSOC);

$total_barang_masuk = 0;
foreach($barang_masuk_list as $row){
    $total_barang_masuk += (int)$row['stok_qty'];
}

// =======================
// Data Barang Keluar
// =======================
$sql_keluar = "
    SELECT
        p.jual_tanggal,
        b.barang_nama,
        p.jual_qty AS jumlah
    FROM penjualan p
    JOIN barang b ON p.jual_barang = b.barang_id
    WHERE $date_condition
    ORDER BY p.jual_tanggal DESC
";

$res_keluar = mysqli_query($conn, $sql_keluar);
if (!$res_keluar) die("Query Barang Keluar Error: ".mysqli_error($conn));

$barang_keluar_list = [];
$total_barang_keluar = 0;
while($row = mysqli_fetch_assoc($res_keluar)){
    $barang_keluar_list[] = $row;
    $total_barang_keluar += (int)$row['jumlah'];
}

// =======================
// Data Laporan Kerugian
// =======================
$sql_kerugian = "
    SELECT
        s.stok_transaksi_terakhir,
        b.barang_nama,
        b.barang_kode,
        b.barang_harga_beli,
        s.stok_qty,
        s.stok_keterangan
    FROM stok AS s
    JOIN barang AS b ON s.stok_barang = b.barang_id
    WHERE s.stok_keterangan LIKE '%Stock Opname%' AND s.stok_status=2
    AND $stok_condition
    ORDER BY s.stok_transaksi_terakhir DESC
";

$res_kerugian = mysqli_query($conn, $sql_kerugian);
if (!$res_kerugian) die("Query Kerugian Error: ".mysqli_error($conn));
$laporan_kerugian = mysqli_fetch_all($res_kerugian, MYSQLI_ASSOC);

$total_kerugian = 0;
foreach($laporan_kerugian as $item){
    // Asumsi stok_qty adalah jumlah barang hilang/rusak, dikalikan harga beli
    $total_kerugian += (int)$item['stok_qty'] * (float)$item['barang_harga_beli'];
}

// =======================
// Hitung Laba Rugi
// =======================
$total_modal = $total_kerugian; // Ini perlu disesuaikan jika ingin HPP riil dari barang yang terjual
$total_keuntungan = $total_penjualan - $total_modal;

$laba_rugi = [
    'total_pendapatan' => $total_penjualan,
    'total_modal'      => $total_modal,
    'total_keuntungan' => $total_keuntungan
];

// =======================
// Fungsi rupiah
// =======================
function format_rupiah($angka){
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Penjualan & Kerugian</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

  <!-- DataTables CSS (UPDATE KE VERSI TERBARU) -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
  <!-- PENTING: Tambahkan CSS Responsive DataTables -->
  <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
  <!-- PENTING: CSS untuk tombol Column Visibility -->
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">


  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
  <style>
    /* Default table styles */
    .table th, .table td { 
        vertical-align: middle; 
        padding: 0.75rem; /* Padding default Bootstrap */
        font-size: 0.875rem; /* Ukuran font standar */
    }
    .text-danger { color: #dc3545 !important; }
    .text-success { color: #198754; }
    .text-primary { color: #0d6efd; }
    .text-warning-dark { color: #ffc107; }
    .bg-light-success { background-color: #e6ffed !important; }
    .bg-light-danger { background-color: #ffe6e6 !important; }
    .bg-light-primary { background-color: #e0f2ff !important; }

    /* Custom styles to match the image */
    .card-summary {
        padding: 1rem;
        border-radius: 0.5rem;
        text-align: center;
        margin-bottom: 1rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
    }
    .card-summary p {
        margin-bottom: 0.25rem;
        font-size: 0.875rem;
        color: #6c757d;
    }
    .card-summary h4 {
        margin-bottom: 0;
        font-size: 1.5rem;
    }

    /* DataTables button styling for desktop (tidak banyak berubah) */
    .dt-buttons .btn {
        margin-right: 5px;
        margin-bottom: 5px; 
    }

    /* Perbaikan untuk DataTables DOM di desktop (jika diperlukan, tapi ini default bootstrap 5) */
    .dataTables_wrapper .dt-buttons {
        float: left; /* Biarkan float left di desktop */
        margin-bottom: 10px;
    }
    .dataTables_wrapper .dataTables_filter {
        float: right; /* Biarkan float right di desktop */
        margin-bottom: 10px;
    }
    .dataTables_wrapper .dataTables_length {
        float: left;
        margin-top: 10px;
    }
    .dataTables_wrapper .dataTables_info {
        float: left;
        margin-top: 10px;
        padding-top: 0;
    }
    .dataTables_wrapper .dataTables_paginate {
        float: right;
        margin-top: 10px;
    }
    .dataTables_wrapper .row:nth-child(1) { 
        display: flex;
        flex-wrap: wrap; 
        justify-content: space-between;
        align-items: center;
        width: 100%;
    }
    .dataTables_wrapper .dataTables_filter label {
        display: flex;
        align-items: center;
        margin-left: 1rem;
    }
    .dataTables_wrapper .dataTables_filter input {
        margin-left: 0.5rem;
        width: auto; 
    }

    /* ================================
       Tambahan: Tabel kerugian lebih rapat
       ================================ */
   #kerugian_table th,
   #kerugian_table td {
       padding: 4px 8px !important; /* padding lebih kecil */
   }

    /* Opsional: hilangkan space atas-bawah card */
    #tab-kerugian .card {
        margin-bottom: 0.75rem;
    }

    /* =========================================
       CSS KHUSUS UNTUK MOBILE (dibawah 768px)
       ========================================= */
    @media (max-width: 767.98px) {
        body {
            font-size: 0.9rem; /* Ukuran font dasar sedikit kecil untuk mobile */
        }
        .container-xxl {
            padding-left: 1rem;
            padding-right: 1rem;
        }
        .card-summary {
            padding: 0.75rem;
            margin-bottom: 0.75rem;
        }
        .card-summary p {
            font-size: 0.75rem;
        }
        .card-summary h4 {
            font-size: 1.25rem;
        }
        .table th, .table td {
            font-size: 0.8rem; /* Lebih kecil untuk sel tabel agar lebih kompak */
            padding: 0.3rem 0.5rem; /* Padding lebih kecil */
            white-space: normal; /* Biarkan teks pecah baris di mobile */
        }
        .btn {
            padding: 0.375rem 0.75rem; 
            font-size: 0.875rem;
        }
        .btn-sm { 
            padding: 0.2rem 0.4rem;
            font-size: 0.75rem;
        }
        .nav-link { 
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
        }

        /* DataTables DOM elements to stack and center on mobile */
        .dataTables_wrapper .dt-buttons,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            float: none !important; /* Hilangkan float agar stack */
            text-align: center !important; /* Pusatkan */
            margin: 0.5rem 0; /* Margin vertikal */
            clear: both; /* Clear float */
        }
        .dataTables_wrapper .dataTables_filter label,
        .dataTables_wrapper .dataTables_length label {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
        }
        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            width: auto;
            max-width: 150px;
            margin: 0.25rem 0.5rem;
        }
        .dataTables_wrapper .row:nth-child(1) {
            display: block; /* Biarkan stack */
        }
        .dataTables_wrapper .row {
            margin-left: 0;
            margin-right: 0;
        }
        .dataTables_wrapper .col-sm-12 {
            padding-left: 0;
            padding-right: 0;
        }
        .dt-buttons {
            display: flex; /* Aktifkan flex untuk tombol di mobile */
            flex-wrap: wrap;
            justify-content: center;
        }
        .dt-buttons .btn {
            white-space: nowrap; /* Teks tombol tidak pecah */
        }

        /* Override DataTables Responsive detail button styling */
        table.dataTable.dtr-inline.collapsed > tbody > tr[role="row"] > td:first-child:before,
        table.dataTable.dtr-inline.collapsed > tbody > tr[role="row"] > th:first-child:before {
            background-color: #0d6efd !important; /* Warna biru untuk tombol expand */
            border-radius: 50%;
            color: white;
            height: 18px;
            width: 18px;
            line-height: 16px;
            font-size: 14px;
            text-align: center;
            top: 10px; /* Sesuaikan posisi vertikal */
            left: 8px; /* Sesuaikan posisi horizontal */
            border: none;
        }
        table.dataTable.dtr-inline.collapsed > tbody > tr.parent > td:first-child:before,
        table.dataTable.dtr-inline.collapsed > tbody > tr.parent > th:first-child:before {
            background-color: #dc3545 !important; /* Warna merah saat expanded */
        }
    }

    /* Hapus CSS yang memaksa horizontal scroll dan nowrap di desktop */
    .table-responsive {
        overflow-x: auto; /* Tetap ada untuk jaga-jaga, tapi DataTables Responsive lebih diutamakan */
        -webkit-overflow-scrolling: touch;
    }
    .table-responsive table th,
    .table-responsive table td {
        /* white-space: nowrap; */ /* Hapus ini agar DataTables Responsive bisa bekerja */
    }
    .table-responsive #penjualan_table,
    .table-responsive #barang_masuk_table,
    .table-responsive #barang_keluar_table,
    .table-responsive #kerugian_table {
        /* min-width: 900px; */ /* Hapus ini agar tabel tidak dipaksa lebar */
    }
    

</style>


</head>
<body>
<div class="layout-wrapper layout-content-navbar">
  <div class="layout-container">
    <?php include "partials/sidebar.php";?>
    <div class="layout-page">
      <?php include "partials/navbar.php";?>
      <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y">

          <!-- Filter Periode -->
        <div class="mb-3">
            <a href="?periode=hari_ini&tab=<?= $tab ?>" class="btn <?= $periode=='hari_ini'?'btn-primary':'btn-light'?>">Hari Ini</a>
            <a href="?periode=minggu_ini&tab=<?= $tab ?>" class="btn <?= $periode=='minggu_ini'?'btn-primary':'btn-light'?>">Minggu Ini</a>
            <a href="?periode=bulan_ini&tab=<?= $tab ?>" class="btn <?= $periode=='bulan_ini'?'btn-primary':'btn-light'?>">Bulan Ini</a>
        </div>

        <!-- Tabs -->
        <!-- Perhatikan: data-bs-toggle dan href yang sesuai dengan ID tab-pane -->
        <ul class="nav nav-tabs mb-3" id="reportTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?= $tab=='penjualan'?'active':'' ?>" id="penjualan-tab" data-bs-toggle="tab" href="#tab-penjualan" role="tab" aria-controls="tab-penjualan" aria-selected="<?= $tab=='penjualan'?'true':'false' ?>">Laporan Penjualan</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab=='kerugian'?'active':'' ?>" id="kerugian-tab" data-bs-toggle="tab" href="#tab-kerugian" role="tab" aria-controls="tab-kerugian" aria-selected="<?= $tab=='kerugian'?'true':'false' ?>">Laporan Kerugian</a>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content">
            <!-- ======================= -->
            <!-- LAPORAN PENJUALAN CONTENT -->
            <!-- ======================= -->
            <div class="tab-pane fade <?= $tab=='penjualan'?'show active':'' ?>" id="tab-penjualan" role="tabpanel" aria-labelledby="penjualan-tab">
                <div class="row">
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card card-summary bg-white">
                            <p>Total Pendapatan</p>
                            <h4 class="fw-bold mb-0 text-success"><?= format_rupiah($laba_rugi['total_pendapatan'] ?? 0) ?></h4>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card card-summary bg-white">
                            <p>Total Keuntungan</p>
                            <h4 class="fw-bold mb-0 <?= ($laba_rugi['total_keuntungan'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>">
                                <?= format_rupiah($laba_rugi['total_keuntungan'] ?? 0) ?>
                            </h4>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card card-summary bg-white">
                            <p>Barang Masuk</p>
                            <h4 class="fw-bold mb-0 text-primary"><?= number_format($total_barang_masuk ?? 0) ?></h4>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card card-summary bg-white">
                            <p>Barang Keluar</p>
                            <h4 class="fw-bold mb-0 text-danger"><?= number_format($total_barang_keluar ?? 0) ?></h4>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Laba Rugi -->
                <div class="card mb-5">
                    <h5 class="card-header">Laporan Laba Rugi</h5>
                    <div class="table-responsive p-3">
                        <table class="table table-striped table-bordered mb-0">
                            <tbody>
                                <tr>
                                    <td>Total Pendapatan (Omzet)</td>
                                    <td class="text-end fw-bold text-success"><?= format_rupiah($laba_rugi['total_pendapatan'] ?? 0) ?></td>
                                </tr>
                                <tr>
                                    <td>Total Modal (HPP / Kerugian Barang)</td>
                                    <td class="text-end fw-bold text-danger"><?= format_rupiah($laba_rugi['total_modal'] ?? 0) ?></td>
                                </tr>
                                <tr class="table-light">
                                    <td class="fw-bold">Keuntungan Bersih (Laba)</td>
                                    <td class="text-end fw-bold <?= ($laba_rugi['total_keuntungan'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= format_rupiah($laba_rugi['total_keuntungan'] ?? 0) ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>


                <!-- Detail Penjualan -->
                <div class="card mb-5">
                    <h5 class="card-header">Detail Penjualan</h5>
                    <div class="table-responsive p-3"> 
                        <table class="table table-hover mb-0" id="penjualan_table">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Invoice</th>
                                    <th>Tanggal</th>
                                    <th>Kasir</th>
                                    <th>Item & Jumlah</th> 
                                    <th class="text-end">Total</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if(empty($laporan_penjualan)): ?>
                                <tr><td colspan="7" class="text-center">Tidak ada data penjualan.</td></tr>
                            <?php else: $no=1; ?>
                                <?php foreach($laporan_penjualan as $item): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($item['jual_invoice']) ?></td>
                                        <td><?= !empty($item['jual_tanggal']) ? (new DateTime($item['jual_tanggal']))->format('d M Y, H:i') : '-' ?></td>
                                        <td><?= htmlspecialchars($item['kasir'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($item['barang_nama']) ?></td>
                                        <td class="text-end"><?= format_rupiah($item['total']) ?></td>
                                        <td class="text-center align-middle">
                                            <a href="struk?invoice=<?= urlencode($item['jual_invoice']) ?>" class="text-primary" title="Detail Struk">
                                                <i class='bx bx-receipt fs-5'></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Detail Barang Masuk -->
                <div class="row g-3 mb-5">
                        <div class="card h-100">
                            <h5 class="card-header">Detail Barang Masuk</h5>
                            <div class="table-responsive p-3"> 
                                <table class="table table-hover mb-0" id="barang_masuk_table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>Barang</th>
                                            <th>Supplier</th>
                                            <th>Jumlah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(empty($barang_masuk_list)): ?>
                                            <tr><td colspan="5" class="text-center">Tidak ada data barang masuk</td></tr>
                                        <?php else: $no=1; ?>
                                            <?php foreach($barang_masuk_list as $row): ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><?= !empty($row['stok_transaksi_terakhir']) ? (new DateTime($row['stok_transaksi_terakhir']))->format('d M Y, H:i') : '-' ?></td>
                                                    <td><?= htmlspecialchars($row['barang']) ?></td>
                                                    <td><?= htmlspecialchars($row['supplier'] ?? '-') ?></td>
                                                    <td><?= (int)$row['stok_qty'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Detail Barang Keluar -->
                     <div class="row g-3 mb-5">
                        <div class="card h-100">
                            <h5 class="card-header">Detail Barang Keluar</h5>
                            <div class="table-responsive p-3"> 
                                <table class="table table-hover mb-0" id="barang_keluar_table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>Barang</th>
                                            <th>Jumlah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(empty($barang_keluar_list)): ?>
                                            <tr><td colspan="4" class="text-center">Tidak ada data barang keluar</td></tr>
                                        <?php else: $no=1; ?>
                                            <?php foreach($barang_keluar_list as $row): ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><?= !empty($row['jual_tanggal']) ? (new DateTime($row['jual_tanggal']))->format('d M Y, H:i') : '-' ?></td>
                                                    <td><?= htmlspecialchars($row['barang_nama']) ?></td>
                                                    <td><?= (int)$row['jumlah'] ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            </div><!-- /tab-pane penjualan -->

            <!-- ======================= -->
            <!-- LAPORAN KERUGIAN CONTENT -->
            <!-- ======================= -->
            <div class="tab-pane fade <?= $tab=='kerugian'?'show active':'' ?>" id="tab-kerugian" role="tabpanel" aria-labelledby="kerugian-tab">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="card card-summary bg-white">
                            <p>Total Estimasi Kerugian</p>
                            <strong class="text-danger fs-4"><?= format_rupiah($total_kerugian) ?></strong>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h5 class="card-header">Detail Kerugian</h5>
                    <div class="table-responsive p-3"> 
                        <table class="table table-hover" id="kerugian_table">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="text-center">Jumlah Hilang/Rusak</th>
                                    <th class="text-end">Harga Beli</th>
                                    <th class="text-end">Total Kerugian</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($laporan_kerugian)): ?>
                                    <tr><td colspan="6" class="text-center">Tidak ada data kerugian.</td></tr>
                                <?php else: ?>
                                    <?php foreach($laporan_kerugian as $item):
                                        $kerugian_item_total = (int)$item['stok_qty'] * (float)$item['barang_harga_beli'];
                                    ?>
                                        <tr>
                                            <td><?= !empty($item['stok_transaksi_terakhir']) ? (new DateTime($item['stok_transaksi_terakhir']))->format('d M Y, H:i') : '-' ?></td>
                                            <td><?= htmlspecialchars($item['barang_kode']) ?></td>
                                            <td><?= htmlspecialchars($item['barang_nama']) ?></td>
                                            <td class="text-center text-danger fw-bold">-<?= (int)$item['stok_qty'] ?></td>
                                            <td class="text-end"><?= format_rupiah($item['barang_harga_beli']) ?></td>
                                            <td class="text-end"><?= format_rupiah($kerugian_item_total) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div><!-- /tab-pane kerugian -->
        </div><!-- /tab-content -->

      </div>
      <?php include "partials/footer.php"; // Anda mungkin memiliki footer terpisah ?>
    </div>
  </div>
  <div class="layout-overlay layout-menu-toggle"></div>
</div>
<!-- / Layout wrapper -->

<!-- Core JS -->
<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="assets/vendor/js/menu.js"></script>

<!-- Main JS -->
<script src="assets/js/main.js"></script>

<!-- DataTables JS (UPDATE KE VERSI TERBARU) -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<!-- DataTables Buttons (UPDATE KE VERSI TERBARU) -->
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script> <!-- Update Jszip -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script> <!-- Update pdfmake -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script> <!-- Update vfs_fonts -->
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.colVis.min.js"></script>
<!-- Hapus baris di bawah ini jika responsive: false dipertahankan -->
<!-- <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script> -->
<!-- <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script> -->

<script>
    var dataTablesInstances = {}; // Objek untuk menyimpan instance DataTables

    // Fungsi untuk menghancurkan instance DataTables
    function destroyDataTable(tableId) {
        const selector = `#${tableId}`;
        if ($.fn.DataTable.isDataTable(selector)) {
            const dtInstance = $(selector).DataTable();
            // Clear the table before destroying to avoid redraw issues
            dtInstance.clear().destroy();
            // Remove any DataTables specific classes if necessary, though destroy() usually handles it
            $(selector).find('thead').find('th').removeClass('sorting sorting_asc sorting_desc');
            console.log(`[INFO] DataTables untuk ${selector} berhasil dihancurkan dan dibersihkan.`);
            delete dataTablesInstances[tableId]; // Hapus referensi instance
        }
    }

    // Fungsi untuk menginisialisasi DataTables dengan tombol
    function initDataTableWithButtons(tableId, title, hasActionCol = false) { // Hapus orientation & pageSize dari parameter
        console.log(`[DEBUG] Mencoba menginisialisasi DataTables untuk #${tableId}...`);

        const selector = `#${tableId}`;

        if ($(selector).length === 0) {
            console.warn(`[WARNING] Tabel dengan ID #${tableId} tidak ditemukan di DOM. Inisialisasi dibatalkan.`);
            return;
        }

        // Cek apakah tabel kosong
        if ($(selector).find('tbody tr').length === 0 || ($(selector).find('tbody tr').length === 1 && $(selector).find('tbody tr td').length === 1 && $(selector).find('tbody tr td').text().includes('Tidak ada data'))) {
            console.log(`[INFO] Tabel #${tableId} kosong atau hanya berisi pesan 'tidak ada data'. Melewati inisialisasi DataTables.`);
            return; 
        }

        if ($.fn.DataTable.isDataTable(selector)) {
            console.log(`[INFO] DataTables untuk ${selector} sudah diinisialisasi. Melewati.`);
            return;
        }

        let columnExport = hasActionCol ? ':not(:last-child)' : ':visible';

        try {
            const dataTable = $(selector).DataTable({
                searching: false,
                dom: "<'row'<'col-sm-12 col-md-6'B>>" +
                     "<'row'<'col-sm-12'tr>>" +
                     "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

                buttons: [
                    {
                        extend: 'excelHtml5',
                        className: 'btn btn-success btn-sm',
                        text: '<i class="bx bxs-file-export"></i> Excel',
                        title: title,
                        exportOptions: {
                            columns: columnExport
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        className: 'btn btn-danger btn-sm',
                        text: '<i class="bx bxs-file-pdf"></i> PDF',
                        title: title,
                        orientation: 'portrait', // Default to portrait, bisa diubah di customize
                        pageSize: 'A4',         // Default to A4, bisa diubah di customize
                        exportOptions: {
                            columns: columnExport
                        },
                        customize: function (doc) {
                            // Margin halaman agar tabel tidak terlalu mepet
                            doc.pageMargins = [40, 40, 50, 50];

                            // Ukuran font agar nyaman dibaca
                            doc.defaultStyle.fontSize = 9;
                            doc.styles.tableHeader.fontSize = 10;

                            // Buat tabel menyesuaikan lebar halaman A4 secara proporsional
                            var table = doc.content[1].table;
                            var totalCols = table.body[0].length;

                            // Atur lebar kolom agar proporsional dan tidak terlalu sempit/melebar
                            table.widths = new Array(totalCols).fill('*');

                            // Tambahkan judul di bagian atas PDF
                            doc.content.splice(0, 1, {
                                text: title,
                                fontSize: 13,
                                bold: true,
                                alignment: 'center',
                                margin: [0, 0, 0, 10]
                            });

                            // Tambahkan nomor halaman di bawah
                            doc.footer = function (currentPage, pageCount) {
                                return {
                                    text: currentPage + ' dari ' + pageCount,
                                    alignment: 'center',
                                    fontSize: 8,
                                    margin: [0, 10, 0, 0]
                                };
                            };

                            // Buat garis tabel lebih jelas sedikit
                            var objLayout = {};
                            objLayout['hLineWidth'] = function (i) { return 0.5; };
                            objLayout['vLineWidth'] = function (i) { return 0.5; };
                            objLayout['hLineColor'] = function (i) { return '#aaa'; };
                            objLayout['vLineColor'] = function (i) { return '#aaa'; };
                            objLayout['paddingLeft'] = function (i) { return 6; };
                            objLayout['paddingRight'] = function (i) { return 6; };
                            table.layout = objLayout;
                        }
                    },
                    {
                        extend: 'print',
                        className: 'btn btn-primary btn-sm',
                        text: '<i class="bx bx-printer"></i> Print',
                        title: title,
                        exportOptions: {
                            columns: columnExport
                        },
                        customize: function(win) {
                            $(win.document.body).find('h1').css('text-align','center').text(title);
                            $(win.document.body).find('table').addClass('table-bordered').css('font-size','10pt');
                        }
                    }
                ],
                columnDefs: hasActionCol ? [{ targets: -1, orderable: false, searchable: false }] : [],
                responsive: false, // 🔴 PENTING: Matikan fitur responsif DataTables
                language: {
                    lengthMenu: "Tampilkan _MENU_ entri",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                    infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                    infoFiltered: "(difilter dari _MAX_ total entri)",
                    paginate: { first: "Awal", last: "Akhir", next: "Berikutnya", previous: "Sebelumnya" },
                    zeroRecords: "Tidak ada data yang ditemukan",
                    emptyTable: "Tidak ada data tersedia di tabel"
                },
                initComplete: function(settings, json) {
                    console.log(`[DEBUG] DataTables #${tableId} initComplete. Buttons container: `, $(this).closest('.dataTables_wrapper').find('.dt-buttons'));
                    if ($(this).closest('.dataTables_wrapper').find('.dt-buttons button').length === 0) {
                        console.warn(`[WARNING] No DataTables buttons found for #${tableId} after initComplete.`);
                    }
                }
            });
            dataTablesInstances[tableId] = dataTable;
            console.log(`[SUCCESS] DataTables untuk ${selector} diinisialisasi.`);
        } catch (error) {
            console.error(`[ERROR] Gagal menginisialisasi DataTables untuk ${selector}:`, error);
        }
    }

    // Fungsi untuk menginisialisasi semua DataTables pada tab 'Penjualan'
    function initPenjualanTables() {
        console.log("[DEBUG] Memanggil initPenjualanTables...");
        setTimeout(function() {
            initDataTableWithButtons('penjualan_table', 'Laporan Penjualan', true); // Hapus orientation & pageSize
            initDataTableWithButtons('barang_masuk_table', 'Detail Barang Masuk'); // Hapus orientation & pageSize
            initDataTableWithButtons('barang_keluar_table', 'Detail Barang Keluar'); // Hapus orientation & pageSize
        }, 100); 
    }

    // Fungsi untuk menginisialisasi semua DataTables pada tab 'Kerugian'
    function initKerugianTables() {
        console.log("[DEBUG] Memanggil initKerugianTables...");
        setTimeout(function() {
            initDataTableWithButtons('kerugian_table', 'Laporan Kerugian'); // Hapus orientation & pageSize
        }, 100); 
    }

    $(document).ready(function() {
        console.log("[DEBUG] Dokumen siap. Memeriksa tab aktif...");

        // Inisialisasi DataTables pertama kali untuk tab yang aktif saat load halaman
        var currentTab = "<?= $tab ?>";
        console.log(`[DEBUG] Tab aktif saat ini: ${currentTab}`);

        if (currentTab === 'penjualan') {
            initPenjualanTables();
        } else if (currentTab === 'kerugian') {
            initKerugianTables();
        } else {
            console.log("[DEBUG] Tidak ada tab aktif yang dikenali untuk inisialisasi awal.");
        }

        // Tangani perubahan tab
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            var targetTabHref = $(e.target).attr("href"); 
            var previousTabHref = $(e.relatedTarget).attr("href"); 
            console.log(`[DEBUG] Tab diubah ke: ${targetTabHref}, sebelumnya: ${previousTabHref}`);

            // Hancurkan semua instance DataTables dari kedua tab
            destroyDataTable('penjualan_table');
            destroyDataTable('barang_masuk_table');
            destroyDataTable('barang_keluar_table');
            destroyDataTable('kerugian_table');

            // Inisialisasi ulang DataTables sesuai tab yang baru aktif
            if (targetTabHref === '#tab-penjualan') {
                console.log("[DEBUG] Menginisialisasi tabel untuk tab 'Laporan Penjualan'...");
                initPenjualanTables();
            } else if (targetTabHref === '#tab-kerugian') {
                console.log("[DEBUG] Menginisialisasi tabel untuk tab 'Laporan Kerugian'...");
                initKerugianTables();
            }
        });
    });

</script>
</body>
</html>