<?php
include "koneksi/koneksi.php"; // koneksi database
include "auth.php"; // cek hak akses

// Hanya admin yang boleh akses inventory
check_access(['admin']);

// Ambil data inventory
$inventory_list = [];
$sql = "
    SELECT 
        brg.barang_id, brg.barang_nama, brg.barang_kode, brg.barang_stok, brg.barang_satuan, brg.barang_harga_beli,
        COALESCE(SUM(CASE WHEN s.stok_status = 1 THEN s.stok_qty ELSE 0 END), 0) AS total_masuk,
        COALESCE(SUM(CASE WHEN s.stok_status = 2 THEN s.stok_qty ELSE 0 END), 0) AS total_keluar,
        MAX(s.stok_transaksi_terakhir) AS tanggal_terakhir,
        sup.supplier_nama,
        op.opname_qty,
        op.opname_status
    FROM barang AS brg
    LEFT JOIN stok AS s ON brg.barang_id = s.stok_barang
    LEFT JOIN (
        SELECT stok_barang, supplier_id,
               ROW_NUMBER() OVER(PARTITION BY stok_barang ORDER BY stok_transaksi_terakhir DESC) as rn
        FROM stok 
        WHERE stok_status = 1 AND supplier_id IS NOT NULL
    ) AS last_supplier_trans ON brg.barang_id = last_supplier_trans.stok_barang AND last_supplier_trans.rn = 1
    LEFT JOIN supplier AS sup ON last_supplier_trans.supplier_id = sup.supplier_id
    LEFT JOIN (
        SELECT stok_barang, stok_qty AS opname_qty, stok_status AS opname_status,
               ROW_NUMBER() OVER(PARTITION BY stok_barang ORDER BY stok_transaksi_terakhir DESC) as rn
        FROM stok
        WHERE stok_keterangan LIKE '%Stock Opname%'
    ) AS op ON brg.barang_id = op.stok_barang AND op.rn = 1
    GROUP BY brg.barang_id, brg.barang_nama, brg.barang_kode, brg.barang_stok, brg.barang_satuan, brg.barang_harga_beli, sup.supplier_nama, op.opname_qty, op.opname_status
    ORDER BY brg.barang_nama ASC
";
$result_inventory = mysqli_query($conn, $sql);
if ($result_inventory) {
    $inventory_list = mysqli_fetch_all($result_inventory, MYSQLI_ASSOC);
}

// Data produk untuk modal barang masuk
$produk_list_js = [];
$sql_produk = "SELECT barang_id, barang_nama FROM barang WHERE barang_status = 1 ORDER BY barang_nama ASC";
$result_produk = mysqli_query($conn, $sql_produk);
if ($result_produk) {
    $produk_list_js = mysqli_fetch_all($result_produk, MYSQLI_ASSOC);
}
$produk_json = json_encode($produk_list_js);

// Data supplier untuk modal
$supplier_options = [];
$sql_supplier = "SELECT supplier_id, supplier_nama FROM supplier WHERE supplier_status = 1 ORDER BY supplier_nama ASC";
$result_supplier = mysqli_query($conn, $sql_supplier);
if($result_supplier){
    $supplier_options = mysqli_fetch_all($result_supplier, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- penting -->
  <title>Inventory Barang</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
  <style>
    .status-badge { padding:3px 6px; border-radius:10px; color:white; font-weight:500; font-size:0.7rem; }
    .status-tersedia { background-color:#198754; }
    .status-menipis { background-color:#fd7e14; }
    .status-habis { background-color:#dc3545; }

    .table-responsive { overflow-x:auto; }
    .table-sm td, .table-sm th { padding:0.35rem 0.5rem; font-size:0.8rem; vertical-align:middle; }

    .btn-icon-sm { padding:2px 6px; font-size:0.75rem; border-radius:6px; }

    /* Responsive khusus HP */
    @media (max-width: 768px) {
      .card-body { padding: 0.5rem; }
      .table { font-size: 12px; }
      .table th, .table td { white-space: nowrap; }
      h4.fw-bold { font-size: 16px; }
      .btn, .form-control, .modal-content { font-size: 14px; }
      .modal-dialog { max-width: 95%; margin: auto; }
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

<h4 class="fw-bold mb-4">Laporan Inventory</h4>

<button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#barangMasukModal">
  <i class="bx bx-plus"></i> Barang Masuk
</button>

<div class="card">
<div class="card-body table-responsive">
<table class="table table-hover table-sm table-bordered align-middle" style="min-width:1100px;">
<thead class="table-light">
<tr>
<th>No</th>
<th>Kode Barang</th>
<th>Nama Barang</th>
<th>Supplier</th>
<th class="text-center">Jumlah Masuk</th>
<th class="text-center">Selisih (Rp)</th>
<th class="text-center">Stok Opname</th>
<th class="text-center">Jumlah Keluar</th>
<th class="text-center">Stok Akhir</th>
<th class="text-center">Transaksi Terakhir</th>
<th class="text-center">Status</th>
<th class="text-center">Riwayat Stok </th>
</tr>
</thead>
<tbody>
<?php if(empty($inventory_list)): ?>
<tr><td colspan="12" class="text-center">Data kosong.</td></tr>
<?php else: foreach($inventory_list as $i => $item): ?>
<tr>
<td><?= $i+1 ?></td>
<td><?= htmlspecialchars($item['barang_kode']) ?></td>
<td><?= htmlspecialchars($item['barang_nama']) ?></td>
<td><?= htmlspecialchars($item['supplier_nama'] ?? '-') ?></td>
<td class="text-center text-success fw-bold"><?= (int)$item['total_masuk'] ?></td>
<td class="text-center fw-bold">
<?php if(!empty($item['opname_qty'])):
  $qty = (int)$item['opname_qty'];
  $satuan = htmlspecialchars($item['barang_satuan'] ?? 'Pcs');
  $rupiah = 'Rp '.number_format(abs($qty*(float)$item['barang_harga_beli']),0,',','.');
  $tanda = ($item['opname_status']==1)?'+':'-';
  $warna = ($item['opname_status']==1)?'text-success':'text-danger';
  echo "<span class='{$warna}'>{$tanda}{$qty} {$satuan} ({$tanda}{$rupiah})</span>";
else: echo "-"; endif; ?>
</td>
<td class="text-center">
  <button class="btn btn-info btn-icon-sm"
    data-bs-toggle="modal"
    data-bs-target="#stockOpnameModal"
    data-id="<?= $item['barang_id'] ?>"
    data-nama="<?= htmlspecialchars($item['barang_nama']) ?>"
    data-stok="<?= (int)$item['barang_stok'] ?>"
    title="Stock Opname">
    <i class="bx bx-box"></i>
  </button>
</td>
<td class="text-center text-danger fw-bold"><?= (int)$item['total_keluar'] ?></td>
<td class="text-center fw-bold"><?= (int)$item['barang_stok'] ?></td>
<td class="text-center"><?= !empty($item['tanggal_terakhir'])?(new DateTime($item['tanggal_terakhir']))->format('d M Y, H:i'):'-' ?></td>
<td class="text-center">
<?php $stok=(int)$item['barang_stok'];
if($stok>10) echo '<span class="status-badge status-tersedia">Tersedia</span>';
elseif($stok>0) echo '<span class="status-badge status-menipis">Menipis</span>';
else echo '<span class="status-badge status-habis">Habis</span>'; ?>
</td>
<td class="text-center">
  <a href="riwayat_stok.php?id=<?= $item['barang_id'] ?>" 
     class="btn btn-outline-primary btn-icon-sm" 
     title="Lihat Riwayat">
    <i class="bx bx-history"></i>
  </a>
</td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>

</div>
<?php include "partials/footer.php";?>
</div>
</div>
</div>
</div>

<!-- Modal Barang Masuk -->
<div class="modal fade" id="barangMasukModal" tabindex="-1">
<div class="modal-dialog">
<form method="POST" action="proses_stok_masuk.php" id="formBarangMasuk">
<div class="modal-content">
<div class="modal-header"><h5>Barang Masuk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<input type="hidden" id="selected-product-id" name="barang_id" required>
<div class="mb-3 position-relative">
  <label class="form-label">Cari Produk</label>
  <input type="text" id="product-search-input" class="form-control" autocomplete="off">
  <div id="search-results-container" class="search-results-container d-none"></div>
</div>
<div class="mb-3">
  <label class="form-label">Supplier</label>
  <select name="supplier_id" class="form-control">
    <option value="">-- Tanpa Supplier --</option>
    <?php foreach($supplier_options as $s): ?>
      <option value="<?= $s['supplier_id'] ?>"><?= htmlspecialchars($s['supplier_nama']) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="mb-3">
  <label class="form-label">Jumlah Masuk</label>
  <input type="number" name="jumlah" class="form-control" min="1" required>
</div>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
</div>
</form>
</div>
</div>

<!-- Modal Stock Opname -->
<div class="modal fade" id="stockOpnameModal" tabindex="-1">
<div class="modal-dialog">
<form method="POST" action="proses_stock_opname.php">
<div class="modal-content">
<div class="modal-header"><h5>Stock Opname</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<input type="hidden" id="opname-barang-id" name="barang_id" required>
<div class="mb-3"><label>Nama Barang</label><h6 id="opname-barang-nama"></h6></div>
<div class="mb-3"><label>Stok Sistem</label><input type="text" id="opname-stok-sistem" class="form-control" readonly></div>
<div class="mb-3"><label>Stok Fisik</label><input type="number" id="stok_fisik" name="stok_fisik" class="form-control" min="0" required></div>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan Penyesuaian</button></div>
</div>
</form>
</div>
</div>

<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/js/main.js"></script>
<script>
$(function(){
  const allProducts = <?= $produk_json ?>;
  const searchInput = $('#product-search-input');
  const resultsContainer = $('#search-results-container');
  const hiddenIdInput = $('#selected-product-id');

  searchInput.on('keyup', function(){
    const term = $(this).val().toLowerCase();
    resultsContainer.html('').addClass('d-none'); 
    hiddenIdInput.val('');
    if(term.length<1) return;
    const filtered = allProducts.filter(p => p.barang_nama.toLowerCase().includes(term));
    if(filtered.length){
      filtered.forEach(p => resultsContainer.append(`<div class="search-result-item" data-id="${p.barang_id}" data-name="${p.barang_nama}">${p.barang_nama}</div>`));
      resultsContainer.removeClass('d-none');
    }
  });

  resultsContainer.on('click','.search-result-item',function(){
    hiddenIdInput.val($(this).data('id'));
    searchInput.val($(this).data('name'));
    resultsContainer.addClass('d-none');
  });

  $('#stockOpnameModal').on('show.bs.modal',function(e){
    var btn=$(e.relatedTarget);
    $('#opname-barang-id').val(btn.data('id'));
    $('#opname-barang-nama').text(btn.data('nama'));
    $('#opname-stok-sistem').val(btn.data('stok'));
  });
});
</script>
</body>
</html>
