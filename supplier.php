<?php
include "koneksi/koneksi.php"; // koneksi database
include "auth.php"; // file untuk cek hak akses

// Hanya admin yang boleh akses supplier
check_access(['admin']);


// Tambah supplier
if (isset($_POST['tambah'])) {
    $nama = $_POST['nama'];
    $telepon = $_POST['telepon'];
    $alamat = $_POST['alamat'];
    $status = $_POST['status']; // 1 = Aktif, 0 = Nonaktif

    $conn->query("INSERT INTO supplier (supplier_nama, supplier_telepon, supplier_alamat, supplier_status) VALUES ('$nama', '$telepon', '$alamat', '$status')");
    header("Location: supplier.php");
    exit;
}

// Hapus supplier
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $conn->query("DELETE FROM supplier WHERE supplier_id=$id");
    header("Location: supplier.php");
    exit;
}

// Ambil data supplier
$result = $conn->query("SELECT * FROM supplier ORDER BY supplier_id DESC");
?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- penting biar responsive -->
  <title>Manajemen Supplier</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>

  <style>
    /* Biar tabel rapi di HP */
    .table-responsive {
      overflow-x: auto;
    }
    table {
      font-size: 14px; /* perkecil sedikit biar muat */
    }
    @media (max-width: 768px) {
      .btn, .form-control, .modal-content {
        font-size: 14px;
      }
      .card-header, th, td {
        font-size: 13px;
      }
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
          <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bx bx-plus"></i>Tambah Supplier</button>
          <hr class="my-3" />

          <div class="card">
            <h5 class="card-header">Manajemen Supplier</h5>
            <div class="table-responsive text-nowrap">
              <table class="table">
                <thead>
                  <tr>
                    <th>Nama Supplier</th>
                    <th>Telepon</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                  <?php while($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($row['supplier_nama']); ?></strong></td>
                    <td><?= htmlspecialchars($row['supplier_telepon']); ?></td>
                    <td><?= htmlspecialchars($row['supplier_alamat']); ?></td>
                    <td>
                      <?php if($row['supplier_status'] == 1): ?>
                        <span class="badge bg-label-success me-1">Aktif</span>
                      <?php else: ?>
                        <span class="badge bg-label-danger me-1">Nonaktif</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="dropdown">
                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                          <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu">
                          <a class="dropdown-item" href="#" 
                            data-bs-toggle="modal" 
                            data-bs-target="#modalEdit"
                            data-id="<?= $row['supplier_id']; ?>"
                            data-nama="<?= htmlspecialchars($row['supplier_nama']); ?>"
                            data-telepon="<?= htmlspecialchars($row['supplier_telepon']); ?>"
                            data-alamat="<?= htmlspecialchars($row['supplier_alamat']); ?>"
                            data-status="<?= $row['supplier_status']; ?>">
                            <i class="bx bx-edit-alt me-1"></i> Edit
                          </a>
                          <a class="dropdown-item" href="supplier.php?hapus=<?= $row['supplier_id']; ?>" onclick="return confirm('Yakin hapus supplier ini?');">
                            <i class="bx bx-trash me-1"></i> Delete
                          </a>
                        </div>
                      </div>
                    </td>
                  </tr>
                  <!-- Modal Edit Supplier -->
                  <div class="modal fade" id="modalEdit" tabindex="-1">
                    <div class="modal-dialog">
                      <form method="POST" action="edit_supplier.php">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title">Edit Supplier</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                          </div>
                          <div class="modal-body">
                            <input type="hidden" name="id" id="edit_id">

                            <div class="mb-3">
                              <label class="form-label">Nama Supplier</label>
                              <input type="text" name="nama" id="edit_nama" class="form-control" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label">Telepon</label>
                              <input type="text" name="telepon" id="edit_telepon" class="form-control" maxlength="20" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label">Alamat</label>
                              <textarea name="alamat" id="edit_alamat" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                              <label class="form-label">Status</label>
                              <select name="status" id="edit_status" class="form-control" required>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                              </select>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="submit" name="update" class="btn btn-primary btn-sm">Update</button>
                            <a href="supplier.php" class="btn btn-secondary btn-sm">Batal</a>
                          </div>
                        </div>
                      </form>
                    </div>
                  </div>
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

<!-- Modal Tambah Supplier -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="supplier.php">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Supplier</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nama Supplier</label>
            <input type="text" name="nama" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Telepon</label>
            <input type="text" name="telepon" class="form-control" maxlength="20" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Alamat</label>
            <textarea name="alamat" class="form-control" rows="3" required></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-control" required>
              <option value="">-- Pilih Status --</option>
              <option value="1">Aktif</option>
              <option value="0">Nonaktif</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
        </div>
      </div>
    </form>
  </div>
</div>


<!-- JS -->
<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/js/main.js"></script>
<script>
  const modalEdit = document.getElementById('modalEdit');
  modalEdit.addEventListener('show.bs.modal', function (event) {
    let button = event.relatedTarget;

    let id = button.getAttribute('data-id');
    let nama = button.getAttribute('data-nama');
    let telepon = button.getAttribute('data-telepon');
    let alamat = button.getAttribute('data-alamat');
    let status = button.getAttribute('data-status');

    modalEdit.querySelector('#edit_id').value = id;
    modalEdit.querySelector('#edit_nama').value = nama;
    modalEdit.querySelector('#edit_telepon').value = telepon;
    modalEdit.querySelector('#edit_alamat').value = alamat;
    modalEdit.querySelector('#edit_status').value = status;
  });
</script>

</body>
</html>
