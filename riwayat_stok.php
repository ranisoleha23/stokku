<?php
include "koneksi/koneksi.php";
include "auth.php";

check_access(['admin']);

// Validasi input dari URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID Barang tidak valid.");
}
$barang_id = (int)$_GET['id'];

// Ambil detail barang
$sql_barang = "SELECT barang_nama, barang_kode, barang_satuan FROM barang WHERE barang_id = ?";
$stmt_barang = mysqli_prepare($conn, $sql_barang);
mysqli_stmt_bind_param($stmt_barang, 'i', $barang_id);
mysqli_stmt_execute($stmt_barang);
$result_barang = mysqli_stmt_get_result($stmt_barang);
$barang_info = mysqli_fetch_assoc($result_barang);
if (!$barang_info) die("Barang tidak ditemukan.");

$barang_nama = $barang_info['barang_nama'];
$barang_kode = $barang_info['barang_kode'];
$barang_satuan = $barang_info['barang_satuan'];

// Ambil riwayat stok
$riwayat_list = [];
$sql = "
    SELECT 
        s.stok_transaksi_terakhir,
        s.stok_qty,
        s.stok_status,
        s.stok_keterangan,
        s.stok_user,
        sup.supplier_nama
    FROM stok AS s
    LEFT JOIN supplier AS sup ON s.supplier_id = sup.supplier_id
    WHERE s.stok_barang = ?
    ORDER BY s.stok_transaksi_terakhir DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $barang_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result) $riwayat_list = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Ambil list produk & supplier
$produk_list = mysqli_query($conn, "SELECT barang_id, barang_nama FROM barang WHERE barang_status=1 ORDER BY barang_nama ASC");
$produk_json = json_encode(mysqli_fetch_all($produk_list, MYSQLI_ASSOC));

$supplier_list = mysqli_query($conn, "SELECT supplier_id, supplier_nama FROM supplier WHERE supplier_status=1 ORDER BY supplier_nama ASC");
$supplier_options = mysqli_fetch_all($supplier_list, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Stok - <?= htmlspecialchars($barang_nama) ?></title>
<link rel="stylesheet" href="assets/vendor/css/core.css">
<link rel="stylesheet" href="assets/vendor/css/theme-default.css">
<link rel="stylesheet" href="assets/css/demo.css">
<link rel="stylesheet" href="assets/vendor/fonts/boxicons.css">
<script src="assets/vendor/js/helpers.js"></script>
<script src="assets/js/config.js"></script>
<style>
.table td, .table th { vertical-align: middle; }
.badge.bg-success { background-color:#198754 !important; }
.badge.bg-danger { background-color:#dc3545 !important; }
.badge.bg-info { background-color:#0dcaf0 !important; }

/* Responsive untuk HP */
@media (max-width: 576px) {
    .table td, .table th {
        font-size: 12px;
        padding: 0.3rem;
    }
    h4 {
        font-size: 16px;
    }
    .btn {
        font-size: 12px;
        padding: 0.25rem 0.5rem;
    }
    .badge {
        font-size: 0.7rem;
    }
    .search-result-item {
        font-size: 12px;
        padding: 0.25rem 0.5rem;
    }
    .table-responsive {
        overflow-x: auto;
    }
    .container-fluid {
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }
}
</style>
</head>
<body>
<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
<?php include "partials/sidebar.php"; ?>
<div class="layout-page">
<?php include "partials/navbar.php"; ?>
<div class="content-wrapper">
<div class="container-fluid flex-grow-1 container-p-y">

<h4 class="fw-bold mb-3">Riwayat Stok: <?= htmlspecialchars($barang_nama) ?> (<?= htmlspecialchars($barang_kode) ?>)</h4>
<a href="inventory.php" class="btn btn-outline-secondary mb-3 w-100 w-sm-auto"><i class="bx bx-arrow-back"></i> Kembali</a>

<div class="card">
<div class="card-body table-responsive">
<table class="table table-hover table-striped">
<thead>
<tr>
<th>Tanggal & Waktu</th>
<th class="text-center">Status</th>
<th class="text-center">Kuantitas</th>
<th>Keterangan</th>
<th class="d-none d-sm-table-cell">User ID</th>
</tr>
</thead>
<tbody>
<?php if(empty($riwayat_list)): ?>
<tr><td colspan="5" class="text-center">Tidak ada riwayat.</td></tr>
<?php else: foreach($riwayat_list as $item): ?>
<tr>
<td><?= !empty($item['stok_transaksi_terakhir']) ? (new DateTime($item['stok_transaksi_terakhir']))->format('d M Y, H:i:s') : '-' ?></td>
<td class="text-center">
<?php
if(!empty($item['stok_keterangan']) && stripos($item['stok_keterangan'],'stock opname')!==false){
    echo $item['stok_status']==1 ? '<span class="badge bg-success">Opname (+)</span>' : '<span class="badge bg-danger">Opname (-)</span>';
} else {
    echo $item['stok_status']==1 ? '<span class="badge bg-info">Masuk</span>' : '<span class="badge bg-danger">Keluar</span>';
}
?>
</td>
<td class="text-center fw-bold <?= $item['stok_status']==1?'text-success':'text-danger' ?>">
<?= ($item['stok_status']==1?'+':'-').(int)$item['stok_qty'] ?></td>
<td class="text-truncate" style="max-width: 150px;">
<?php
$ket = [];
if(!empty($item['stok_keterangan'])) $ket[] = htmlspecialchars($item['stok_keterangan']);
if(!empty($item['supplier_nama'])) $ket[] = 'Supplier: '.htmlspecialchars($item['supplier_nama']);
echo empty($ket)?'-':implode(' | ',$ket);
?>
</td>
<td class="d-none d-sm-table-cell"><?= !empty($item['stok_user'])?'ID: '.htmlspecialchars($item['stok_user']):'Sistem' ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>

</div>
<?php include "partials/footer.php"; ?>
</div>
</div>
</div>
</div>

<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script>
$(function(){
    const allProducts = <?= $produk_json ?>;
    const searchInput = $('#product-search-input');
    const resultsContainer = $('#search-results-container');
    const hiddenIdInput = $('#selected-product-id');

    searchInput.on('keyup', function(){
        const term = $(this).val().toLowerCase();
        resultsContainer.html('').addClass('d-none'); hiddenIdInput.val('');
        if(term.length<1) return;
        const filtered = allProducts.filter(p => p.barang_nama.toLowerCase().includes(term));
        if(filtered.length){
            filtered.forEach(p=>resultsContainer.append(`<div class="search-result-item" data-id="${p.barang_id}" data-name="${p.barang_nama}">${p.barang_nama}</div>`));
            resultsContainer.removeClass('d-none');
        }
    });
    resultsContainer.on('click','.search-result-item',function(){
        hiddenIdInput.val($(this).data('id'));
        searchInput.val($(this).data('name'));
        resultsContainer.addClass('d-none');
    });
});
</script>
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>
