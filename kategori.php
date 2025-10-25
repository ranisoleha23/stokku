<?php
include "koneksi/koneksi.php"; 
include "auth.php"; 

// Hanya admin yang boleh akses kategori
check_access(['admin']);

// Hapus kategori
if (isset($_GET['hapus'])) {
  $id = intval($_GET['hapus']);
  $conn->query("DELETE FROM kategori WHERE kategori_id=$id");
  header("Location: kategori.php");
  exit;
}

// Update kategori
if (isset($_POST['update'])) {
  $id     = intval($_POST['id']);
  $name   = $conn->real_escape_string($_POST['name']);
  $status = intval($_POST['status']);

  $conn->query("UPDATE kategori SET kategori_name='$name', kategori_status=$status WHERE kategori_id=$id");
  header("Location: kategori.php?msg=updated");
  exit;
}

// Ambil data kategori
$result = $conn->query("SELECT * FROM kategori ORDER BY kategori_id DESC");
?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manajemen Kategori</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
</head>
<body>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
      <?php include "partials/sidebar.php";?> 
      <div class="layout-page">
        <?php include "partials/navbar.php";?>
        <div class="content-wrapper">
          <div class="container-xxl flex-grow-1 container-p-y">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
              <i class="bx bx-plus"></i> Tambah Kategori
            </button>
            <hr class="my-3" />

            <div class="card">
              <h5 class="card-header">Manajemen Kategori</h5>
              <div class="table-responsive text-nowrap">
                <table class="table">
                  <thead>
                    <tr>
                      <th>Nama Kategori</th>
                      <th>Status</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                      <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                          <td><strong><?= htmlspecialchars($row['kategori_name']); ?></strong></td>
                          <td>
                            <?php if ($row['kategori_status'] == 1): ?>
                              <span class="badge bg-label-success">Aktif</span>
                            <?php else: ?>
                              <span class="badge bg-label-danger">Nonaktif</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <div class="dropdown">
                              <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                <i class="bx bx-dots-vertical-rounded"></i>
                              </button>
                              <div class="dropdown-menu">
                                <!-- Tombol buka modal edit -->
                                <a class="dropdown-item" href="#" 
                                  data-bs-toggle="modal" 
                                  data-bs-target="#modalEdit<?= $row['kategori_id']; ?>">
                                  <i class="bx bx-edit-alt me-1"></i> Edit
                                </a>
                                <a class="dropdown-item" href="kategori.php?hapus=<?= $row['kategori_id']; ?>" onclick="return confirm('Yakin hapus kategori ini?');">
                                  <i class="bx bx-trash me-1"></i> Delete
                                </a>
                              </div>
                            </div>
                          </td>
                        </tr>

                        <!-- Modal Edit -->
                        <div class="modal fade" id="modalEdit<?= $row['kategori_id']; ?>" tabindex="-1">
                          <div class="modal-dialog">
                            <form method="POST">
                              <div class="modal-content">
                                <div class="modal-header">
                                  <h5 class="modal-title">Edit Kategori</h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                  <input type="hidden" name="id" value="<?= $row['kategori_id']; ?>">
                                  <div class="mb-3">
                                    <label class="form-label">Nama Kategori</label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($row['kategori_name']); ?>" required>
                                  </div>
                                  <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-control" required>
                                      <option value="1" <?= $row['kategori_status']==1?'selected':''; ?>>Aktif</option>
                                      <option value="0" <?= $row['kategori_status']==0?'selected':''; ?>>Nonaktif</option>
                                    </select>
                                  </div>
                                </div>
                                <div class="modal-footer">
                                  <button type="submit" name="update" class="btn btn-primary btn-sm">Update</button>
                                  <a href="kategori.php" class="btn btn-secondary btn-sm">Batal</a>
                                </div>
                              </div>
                            </form>
                          </div>
                        </div>
                        <!-- End Modal Edit -->

                      <?php endwhile; ?>
                    <?php else: ?>
                      <tr>
                        <td colspan="3" class="text-center text-muted">Belum ada kategori</td>
                      </tr>
                    <?php endif; ?>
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

  <!-- Modal Tambah -->
  <div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
      <form method="POST" action="simpan_kategori.php">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Tambah Kategori</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Nama Kategori</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-control" required>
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
</body>
</html>
