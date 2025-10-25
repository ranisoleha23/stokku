<?php
include "koneksi/koneksi.php";
include "auth.php";

check_access(['admin','owner']);

function formatUang($number, $symbol = 'Rp ') {
    return $symbol . number_format($number, 0, ',', '.');
}

// Periode filter
$periode = $_GET['periode'] ?? 'bulan';
$where_clause = '';
switch (strtolower($periode)) {
    case 'hari': 
        $where_clause = "WHERE DATE(jual_tanggal)=CURDATE()"; 
        break;
    case 'minggu': 
        $where_clause = "WHERE YEARWEEK(jual_tanggal,1)=YEARWEEK(CURDATE(),1)"; 
        break;
    case 'bulan': 
        $where_clause = "WHERE MONTH(jual_tanggal)=MONTH(CURDATE()) AND YEAR(jual_tanggal)=YEAR(CURDATE())"; 
        break;
    case 'tahun': 
        $where_clause = "WHERE YEAR(jual_tanggal)=YEAR(CURDATE())"; 
        break;
    default: 
        $where_clause = "WHERE MONTH(jual_tanggal)=MONTH(CURDATE()) AND YEAR(jual_tanggal)=YEAR(CURDATE())"; 
        break;
}

// Total pendapatan grafik
$total_pendapatan_grafik = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT SUM(jual_harga_total) as total FROM penjualan {$where_clause}")
)['total'] ?? 0;

// Grafik penjualan
$sales_chart_data = ['labels'=>[], 'values'=>[]];
$res_sales = mysqli_query($conn, "
    SELECT DATE(jual_tanggal) as tanggal_asli, DATE_FORMAT(jual_tanggal,'%d %b') as label, 
           SUM(jual_harga_total) as total 
    FROM penjualan {$where_clause} 
    GROUP BY tanggal_asli, label 
    ORDER BY tanggal_asli ASC
");
if($res_sales){
    while($row = mysqli_fetch_assoc($res_sales)){
        $sales_chart_data['labels'][] = $row['label'];
        $sales_chart_data['values'][] = (float)$row['total'];
    }
}

// Ringkasan
$jumlah_transaksi_hari_ini = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(DISTINCT jual_invoice) as total FROM penjualan WHERE DATE(jual_tanggal)=CURDATE()")
)['total'] ?? 0;

$total_stok_barang = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT SUM(barang_stok) as total FROM barang")
)['total'] ?? 0;

$total_penjualan_periode = 0;

// Produk terlaris (ikut filter periode)
$top_products_data = ['labels'=>[], 'values'=>[]];
$res_products = mysqli_query($conn, "
    SELECT b.barang_nama, SUM(p.jual_harga_total) as total_penjualan 
    FROM penjualan p 
    JOIN barang b ON p.jual_barang=b.barang_id 
    {$where_clause}
    GROUP BY p.jual_barang 
    ORDER BY total_penjualan DESC
");
$all_products = [];
if($res_products){
    while($row=mysqli_fetch_assoc($res_products)){
        $all_products[] = $row;
        $total_penjualan_periode += $row['total_penjualan'];
    }
}
$top_3 = array_slice($all_products,0,3);
$other = array_slice($all_products,3);
$other_total = array_sum(array_column($other,'total_penjualan'));
foreach($top_3 as $p){
    $top_products_data['labels'][] = $p['barang_nama'];
    $top_products_data['values'][] = (float)$p['total_penjualan'];
}
if($other_total>0){
    $top_products_data['labels'][] = 'Lainnya';
    $top_products_data['values'][] = (float)$other_total;
}

if(empty($top_products_data['labels'])){
    $top_products_data['labels'][] = "Tidak ada data";
    $top_products_data['values'][] = 1; // biar donat tetap kebentuk
}

// Transaksi terbaru (ikut filter periode)
$latest_transactions = [];
$res_latest = mysqli_query($conn, "
    SELECT jual_invoice, jual_tanggal, jual_harga_total 
    FROM penjualan 
    {$where_clause}
    ORDER BY jual_tanggal DESC 
    LIMIT 5
");
if($res_latest){
    while($row = mysqli_fetch_assoc($res_latest)){
        $latest_transactions[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- 🏷️ Judul SEO -->
  <title>Dashboard Aplikasi Kasir Online - Stokku</title>

  <!-- 📝 Meta SEO -->
  <meta name="description" content="Pantau penjualan, stok barang, dan performa bisnis kamu langsung dari dashboard Stokku — aplikasi kasir modern yang cepat dan mudah digunakan.">
  <meta name="keywords" content="aplikasi kasir, dashboard penjualan, stok barang, laporan penjualan, stokku, POS system, aplikasi kasir online">
  <meta name="author" content="Stokku Team">

  <!-- 🌐 Open Graph (untuk media sosial) -->
  <meta property="og:title" content="Dashboard Aplikasi Kasir Online - Stokku">
  <meta property="og:description" content="Lihat data penjualan dan performa bisnis kamu di dashboard kasir Stokku. Semua laporan lengkap dan real-time!">
  <meta property="og:image" content="assets/img/seo-preview-dashboard.jpg">
  <meta property="og:url" content="https://stokku.id/dashboard">
  <meta property="og:type" content="website">

  <!-- 🐦 Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Dashboard Aplikasi Kasir Online - Stokku">
  <meta name="twitter:description" content="Pantau performa penjualan & stok barang dari satu dashboard dengan Stokku.">
  <meta name="twitter:image" content="assets/img/seo-preview-dashboard.jpg">

  <!-- 🔒 Robots (noindex karena aplikasi internal) -->
  <meta name="robots" content="noindex, nofollow">

  <!-- 🖼️ Favicon -->
  <link rel="icon" href="assets/img/favicon.png" type="image/png">

  <!-- 🎨 CSS -->
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/libs/apex-charts/apex-charts.css" />

  <!-- 📊 JS Helper -->
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    .card-title { font-size: 0.9rem; color: #6c757d; }
    .fw-bold { font-weight: 700; }
    .card h5, .card h6 { margin-bottom: 0.3rem; }
  </style>
</head>

<body>
<div class="layout-wrapper layout-content-navbar">
  <div class="layout-container">
    <?php include "partials/sidebar.php"; ?>
    <div class="layout-page">
      <?php include "partials/navbar.php"; ?>
      <div class="content-wrapper container-xxl flex-grow-1 container-p-y">

        <!-- Ringkasan -->
        <div class="row g-3 mb-3">
          <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card shadow-sm border-0 bg-light">
              <div class="card-body d-flex align-items-center p-2">
                <div class="me-2"><i class='bx bx-wallet fs-3 text-primary'></i></div>
                <div>
                  <h6>Total Pendapatan</h6>
                  <h5 class="fw-bold"><?= formatUang($total_pendapatan_grafik) ?></h5>
                  <small class="text-secondary">Transaksi Hari Ini: <?= $jumlah_transaksi_hari_ini ?></small>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-6 col-sm-12">
            <div class="card shadow-sm border-0 bg-light">
              <div class="card-body d-flex align-items-center p-2">
                <div class="me-2"><i class='bx bx-package fs-3 text-warning'></i></div>
                <div>
                  <h6>Total Stok Barang</h6>
                  <h5 class="fw-bold"><?= $total_stok_barang ?></h5>
                  <small class="text-secondary">Semua produk</small>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-4 col-md-12 col-sm-12">
            <div class="card shadow-sm border-0 bg-light">
              <div class="card-body d-flex align-items-center p-2">
                <div class="me-2"><i class='bx bx-line-chart fs-3 text-success'></i></div>
                <div>
                  <h6>Penjualan Hari Ini</h6>
                  <h5 class="fw-bold"><?= $jumlah_transaksi_hari_ini > 0 ? formatUang($total_pendapatan_grafik / $jumlah_transaksi_hari_ini) : formatUang(0) ?></h5>
                  <small class="text-secondary">Rata-rata per transaksi</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Grafik Penjualan dan Produk Terlaris Bersebelahan -->
        <div class="row g-3">
          <div class="col-lg-8 col-md-12">
            <div class="card shadow-sm border-0 bg-light">
              <div class="card-body">
                <h6 class="card-title">Grafik Penjualan</h6>
                <div class="d-flex mb-2 gap-2">
                  <a href="?periode=hari" class="btn btn-sm <?= strtolower($periode)=='hari' ? 'btn-primary' : 'btn-outline-primary' ?>">Hari Ini</a>
                  <a href="?periode=minggu" class="btn btn-sm <?= strtolower($periode)=='minggu' ? 'btn-primary' : 'btn-outline-primary' ?>">Minggu Ini</a>
                  <a href="?periode=bulan" class="btn btn-sm <?= strtolower($periode)=='bulan' ? 'btn-primary' : 'btn-outline-primary' ?>">Bulan Ini</a>
                  <a href="?periode=tahun" class="btn btn-sm <?= strtolower($periode)=='tahun' ? 'btn-primary' : 'btn-outline-primary' ?>">Tahun Ini</a>
                </div>
                <canvas id="salesChart" style="height:250px;"></canvas>
              </div>
            </div>
          </div>

          <div class="col-lg-4 col-md-12">
            <div class="card shadow-sm border-0 bg-light">
              <div class="card-body">
                <h6>Produk Terlaris <?= ucfirst($periode) ?> Ini</h6>
                <h5 class="fw-bold"><?= formatUang($total_penjualan_periode) ?></h5>
                <canvas id="chartProducts" style="height:250px;"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabel Transaksi Terbaru -->
        <div class="row g-3 mt-3">
          <div class="col-12">
            <div class="card shadow-sm border-0 bg-light">
              <div class="card-body">
                <h6 class="card-title d-flex justify-content-between align-items-center">
                  Transaksi Terbaru (<?= ucfirst($periode) ?>)
                </h6>
                <div class="table-responsive mt-2" style="max-height:300px; overflow-y:auto;">
                  <table class="table table-striped table-hover mb-0">
                    <thead>
                      <tr>
                        <th>No. Invoice</th>
                        <th>Tanggal & Waktu</th>
                        <th>Total</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if(count($latest_transactions) > 0): ?>
                        <?php foreach($latest_transactions as $trx): ?>
                          <tr>
                            <td><?= htmlspecialchars($trx['jual_invoice']) ?></td>
                            <td><?= date('d M Y H:i', strtotime($trx['jual_tanggal'])) ?></td>
                            <td><?= formatUang($trx['jual_harga_total']) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <tr>
                          <td colspan="3" class="text-center">Belum ada transaksi</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
const ctx = document.getElementById('salesChart');
if(ctx){
  new Chart(ctx, {
    type:'line',
    data:{
      labels: <?= json_encode($sales_chart_data['labels']) ?>,
      datasets:[{
        label:'Pendapatan',
        data: <?= json_encode($sales_chart_data['values']) ?>,
        borderColor:'#4361ee',
        backgroundColor:'rgba(67,97,238,0.1)',
        tension:0.4,
        fill:true,
        pointRadius:3
      }]
    },
    options:{ responsive:true, plugins:{ legend:{display:false} }, scales:{ y:{ beginAtZero:true } } }
  });
}

const chartProducts = document.getElementById('chartProducts');
if(chartProducts){
  const productLabels = <?= json_encode($top_products_data['labels']) ?>;
  const productValues = <?= json_encode($top_products_data['values']) ?>;

  let colors = ['#4361ee','#28a745','#ffc107','#6c757d','#e9ecef'];

  // 👉 Jika hanya "Tidak ada data", donat jadi abu-abu
  if(productLabels.length === 1 && productLabels[0] === "Tidak ada data"){
    colors = ['#d6d6d6'];
  }

  new Chart(chartProducts,{
    type:'doughnut',
    data:{
      labels: productLabels,
      datasets:[{
        data: productValues,
        backgroundColor: colors
      }]
    },
    options:{
      responsive:true,
      plugins:{ legend:{ position:'bottom' } }
    }
  });
}


</script>
</script>

    <!-- ✅ Wajib Tambahkan Vendor & Template JS -->
    <script src="assets/vendor/libs/jquery/jquery.js"></script>
    <script src="assets/vendor/libs/popper/popper.js"></script>
    <script src="assets/vendor/js/bootstrap.js"></script>
    <script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>

    <script src="assets/vendor/js/menu.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
