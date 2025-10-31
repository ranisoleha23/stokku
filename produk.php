<?php
include "koneksi/koneksi.php"; // koneksi database
include "auth.php"; // file untuk cek hak akses

// Hanya admin yang boleh akses produk
check_access(['admin']);

// Hapus produk
if (isset($_GET['hapus'])) {
  $id = $_GET['hapus'];

  // hapus gambar juga
  $q = $conn->query("SELECT barang_gambar FROM barang WHERE barang_id=$id");
  if ($q && $r = $q->fetch_assoc()) {
    if (!empty($r['barang_gambar']) && file_exists("uploads/".$r['barang_gambar'])) {
      unlink("uploads/".$r['barang_gambar']);
    }
  }

  $conn->query("DELETE FROM barang WHERE barang_id=$id");
  header("Location: produk");
  exit;
}

// Ambil data produk + join kategori
$result = $conn->query("SELECT b.*, k.kategori_name 
                        FROM barang b 
                        LEFT JOIN kategori k ON b.barang_kategori=k.kategori_id 
                        ORDER BY b.barang_id DESC");

// Ambil kategori untuk dropdown "Tambah Produk"
// Reset pointer untuk kategori karena akan digunakan dua kali (tambah dan edit)
$kategori_tambah = $conn->query("SELECT * FROM kategori WHERE kategori_status=1");

// Ambil kategori untuk dropdown "Scraping Data"
$kategori_scraping = $conn->query("SELECT * FROM kategori WHERE kategori_status=1");

?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- ✅ penting untuk HP -->
  <title>Produk</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
</head>
<style>
  /* Biar teks panjang di kolom nama produk nggak kepotong */
  table.table td {
    white-space: normal !important; /* biar bisa turun ke bawah */
    word-wrap: break-word;          /* biar teks panjang bisa dibungkus */
    overflow: visible !important;   /* biar teks tampil penuh */
  }

  /* Lebarin kolom nama produk */
  th:nth-child(3),
  td:nth-child(3) {
    max-width: 300px; /* bisa kamu ubah jadi lebih besar kalau masih kepotong */
  }

  /* Responsif di HP */
  @media (max-width: 768px) {
    th:nth-child(3),
    td:nth-child(3) {
      max-width: 180px;
      font-size: 13px;
    }
  }
</style>

<body>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
      <?php include "partials/sidebar.php";?> 
      <div class="layout-page">
        <?php include "partials/navbar.php";?>
        <div class="content-wrapper">
          <div class="container-xxl flex-grow-1 container-p-y">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
              <i class="bx bx-plus"></i> Tambah Produk
            </button>
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalScraping">
              <i class="bx bx-cloud-download"></i> Scraping Produk
            </button>

            <hr class="my-3" />

            <div class="card">
              <h5 class="card-header">Manajemen Produk</h5>
              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle">
                  <thead class="table-light">
                    <tr>
                      <th>Gambar</th>
                      <th>Kode</th>
                      <th>Nama</th>
                      <th>Kategori</th>
                      <th>Harga Beli</th>
                      <th>Harga Jual</th>
                      <th>Stok</th>
                      <th>Status</th>
                      <th class="text-center">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                      <td>
                        <?php if(!empty($row['barang_gambar'])): ?>
                          <img src="uploads/<?= $row['barang_gambar']; ?>" 
                               alt="gambar" 
                               class="img-fluid img-thumbnail" 
                               style="max-width:60px; height:auto;">
                        <?php else: ?>
                          <span class="text-muted">No Image</span>
                        <?php endif; ?>
                      </td>
                      <td><strong><?= $row['barang_kode']; ?></strong></td>
                      <td><?= $row['barang_nama']; ?></td>
                      <td><?= $row['kategori_name']; ?></td>
                      <td>Rp <?= number_format($row['barang_harga_beli'],0,',','.'); ?></td>
                      <td>Rp <?= number_format($row['barang_harga_jual'],0,',','.'); ?></td>
                      <td><?= number_format($row['barang_stok'],0,',','.'); ?></td>
                      <td>
                        <?php if($row['barang_status'] == 1): ?>
                          <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                          <span class="badge bg-danger">Nonaktif</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <div class="dropdown">
                          <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bx bx-dots-vertical-rounded"></i>
                          </button>
                          <ul class="dropdown-menu">
                            <li>
                            <a class="dropdown-item" href="#" 
                              data-bs-toggle="modal" 
                              data-bs-target="#modalEdit<?= $row['barang_id']; ?>">
                              <i class="bx bx-edit-alt me-1"></i> Edit
                            </a>
                          </li>
                            <li>
                              <a class="dropdown-item" href="produk?hapus=<?= $row['barang_id']; ?>" onclick="return confirm('Yakin hapus produk ini?');">
                                <i class="bx bx-trash me-1"></i> Delete
                              </a>
                            </li>
                          </ul>
                        </div>
                      </td>
                    </tr>
                    <?php endwhile; ?>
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

  <!-- Modal Tambah Produk -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-md modal-dialog-scrollable">
    <form method="POST" action="simpan_produk" enctype="multipart/form-data">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Produk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Upload Gambar</label>
            <input type="file" name="gambar" class="form-control form-control-sm" accept="image/*" required>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Kode Produk</label>
              <input type="text" name="kode" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Nama Produk</label>
              <input type="text" name="nama" class="form-control form-control-sm" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Kategori</label>
            <select name="kategori" class="form-select form-select-sm" required>
              <option value="">--Pilih Kategori--</option>
              <?php // Pastikan menggunakan variabel kategori yang benar
              $kategori_tambah->data_seek(0); // Reset pointer jika sudah digunakan di tempat lain
              while($kat = $kategori_tambah->fetch_assoc()): ?>
                <option value="<?= $kat['kategori_id']; ?>"><?= $kat['kategori_name']; ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Harga Beli</label>
              <input type="number" name="harga_beli" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Harga Jual</label>
              <input type="number" name="harga_jual" class="form-control form-control-sm" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Stok</label>
              <input type="number" name="stok" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-select form-select-sm" required>
                <option value="">-- Pilih Status --</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="tambah" class="btn btn-primary btn-sm">Simpan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal Scraping Data -->
<div class="modal fade" id="modalScraping" tabindex="-1">
  <div class="modal-dialog modal-md modal-dialog-scrollable">
    <form method="POST" action="scraping_produk"> <!-- Ganti action ke file proses scraping Anda -->
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Scraping Data Produk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Link Produk/Halaman</label>
            <input type="url" name="link_scraping" class="form-control form-control-sm" placeholder="Contoh: https://www.tokopedia.com/nama-produk" required>
            <small class="text-muted">Masukkan link URL halaman produk yang ingin di-scrape.</small>
          </div>

          <div class="mb-3">
            <label class="form-label">Kategori Tujuan</label>
            <select name="kategori_tujuan" class="form-select form-select-sm" required>
              <option value="">--Pilih Kategori--</option>
              <?php
              // Ambil kategori lagi untuk modal scraping
              // $kategori_scraping sudah diambil di awal file, cukup gunakan
              $kategori_scraping->data_seek(0); // Reset pointer jika sudah digunakan di tempat lain
              while($kat_s = $kategori_scraping->fetch_assoc()): ?>
                <option value="<?= $kat_s['kategori_id']; ?>"><?= $kat_s['kategori_name']; ?></option>
              <?php endwhile; ?>
            </select>
            <small class="text-muted">Pilih kategori untuk produk hasil scraping.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="scrape" class="btn btn-success btn-sm"><i class="bx bx-cloud-download"></i> Mulai Scraping</button>
        </div>
      </div>
    </form>
  </div>
</div>


<?php 
$result->data_seek(0); // reset pointer query hasil produk biar bisa dipakai ulang
while($row = $result->fetch_assoc()): ?>
<div class="modal fade" id="modalEdit<?= $row['barang_id']; ?>" tabindex="-1">
  <div class="modal-dialog modal-md modal-dialog-scrollable">
    <form method="POST" action="edit_produk" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $row['barang_id']; ?>">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Produk</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">

          <div class="mb-3">
            <label class="form-label">Gambar Produk</label><br>
            <?php if(!empty($row['barang_gambar'])): ?>
              <img src="uploads/<?= $row['barang_gambar']; ?>" 
                   alt="gambar" width="100" class="mb-2"><br>
            <?php endif; ?>
            <input type="file" name="gambar" class="form-control form-control-sm" accept="image/*">
            <small class="text-muted">Ganti Gambar(Opsional)</small>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Kode Produk</label>
              <input type="text" name="kode" class="form-control form-control-sm" value="<?= $row['barang_kode']; ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Nama Produk</label>
              <input type="text" name="nama" class="form-control form-control-sm" value="<?= $row['barang_nama']; ?>" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Kategori</label>
            <select name="kategori" class="form-select form-select-sm" required>
              <option value="">--Pilih Kategori--</option>
              <?php 
              // Ambil kategori untuk modal edit
              $katQ_edit = $conn->query("SELECT * FROM kategori WHERE kategori_status=1");
              while($kat_edit = $katQ_edit->fetch_assoc()): ?>
                <option value="<?= $kat_edit['kategori_id']; ?>" 
                  <?= $kat_edit['kategori_id']==$row['barang_kategori']?'selected':''; ?>>
                  <?= $kat_edit['kategori_name']; ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Harga Beli</label>
              <input type="number" name="harga_beli" class="form-control form-control-sm" value="<?= $row['barang_harga_beli']; ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Harga Jual</label>
              <input type="number" name="harga_jual" class="form-control form-control-sm" value="<?= $row['barang_harga_jual']; ?>" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Stok</label>
              <input type="number" name="stok" class="form-control form-control-sm" value="<?= $row['barang_stok']; ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-select form-select-sm" required>
                <option value="1" <?= $row['barang_status']==1?'selected':''; ?>>Aktif</option>
                <option value="0" <?= $row['barang_status']==0?'selected':''; ?>>Nonaktif</option>
              </select>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="submit" name="update" class="btn btn-primary btn-sm">Update</button>
          <a href="produk" class="btn btn-secondary btn-sm">Batal</a>
        </div>
      </div>
    </form>
  </div>
</div>
<?php endwhile; ?>


  <!-- JS -->
  <script src="assets/vendor/libs/jquery/jquery.js"></script>
  <script src="assets/vendor/libs/popper/popper.js"></script>
  <script src="assets/vendor/js/bootstrap.js"></script>
  <script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
  <script src="assets/vendor/js/menu.js"></script>
  <script src="assets/js/main.js"></script>
</body>
</html>