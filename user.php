<?php
include "koneksi/koneksi.php";
include "auth.php";

// Hanya admin yang boleh akses user
check_access(['admin']);

// Tambah user
if (isset($_POST['tambah'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO users (user_username, user_pass, user_role, user_status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $password, $role, $status);
    $stmt->execute();
    header("Location: user.php");
    exit;
}

// Update user
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];
    $status = $_POST['status'];

    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET user_username=?, user_pass=?, user_role=?, user_status=? WHERE user_id=?");
        $stmt->bind_param("ssssi", $username, $hashed, $role, $status, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET user_username=?, user_role=?, user_status=? WHERE user_id=?");
        $stmt->bind_param("sssi", $username, $role, $status, $id);
    }
    $stmt->execute();
    header("Location: user.php");
    exit;
}

// Hapus user
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $conn->query("DELETE FROM users WHERE user_id=$id");
    header("Location: user.php");
    exit;
}

// Ambil data user
$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen User</title>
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

          <!-- Tombol Tambah User -->
          <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bx bx-plus"></i> Tambah User
          </button>

          <!-- Tabel User -->
          <div class="card">
            <h5 class="card-header">Manajemen User</h5>
            <div class="table-responsive text-nowrap">
              <table class="table">
                <thead>
                  <tr>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                  <?php while($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($row['user_username']); ?></strong></td>
                    <td><?= ucfirst($row['user_role']); ?></td>
                    <td>
                      <?php if($row['user_status'] == 'Aktif'): ?>
                        <span class="badge bg-label-success">Aktif</span>
                      <?php else: ?>
                        <span class="badge bg-label-danger">Nonaktif</span>
                      <?php endif; ?>
                    </td>
                    <td><?= date('j M Y, H:i', strtotime($row['created_at'])); ?></td>
                    <td>
                      <div class="dropdown">
                        <button class="btn p-0 dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown">
                          <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu">
                          <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['user_id']; ?>">
                            <i class="bx bx-edit-alt me-1"></i> Edit
                          </a>
                          <a class="dropdown-item" href="user.php?hapus=<?= $row['user_id']; ?>" onclick="return confirm('Yakin hapus user ini?');">
                            <i class="bx bx-trash me-1"></i> Delete
                          </a>
                        </div>
                      </div>
                    </td>
                  </tr>

                  <!-- Modal Edit User -->
                  <div class="modal fade" id="modalEdit<?= $row['user_id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                      <form method="POST" action="">
                        <input type="hidden" name="id" value="<?= $row['user_id']; ?>">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title">Edit User</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                          </div>
                          <div class="modal-body">
                            <div class="mb-3">
                              <label class="form-label">Username</label>
                              <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($row['user_username']); ?>" required>
                            </div>
                            <div class="mb-3">
                              <label class="form-label">Password (kosongkan jika tidak diubah)</label>
                              <input type="password" name="password" class="form-control">
                            </div>
                            <div class="mb-3">
                              <label class="form-label">Role</label>
                              <select name="role" class="form-control" required>
                                <option value="admin" <?= $row['user_role']=='admin'?'selected':''; ?>>Admin</option>
                                <option value="kasir" <?= $row['user_role']=='kasir'?'selected':''; ?>>Kasir</option>
                                <option value="owner" <?= $row['user_role']=='owner'?'selected':''; ?>>Owner</option>
                              </select>
                            </div>
                            <div class="mb-3">
                              <label class="form-label">Status</label>
                              <select name="status" class="form-control" required>
                                <option value="Aktif" <?= $row['user_status']=='Aktif'?'selected':''; ?>>Aktif</option>
                                <option value="Nonaktif" <?= $row['user_status']=='Nonaktif'?'selected':''; ?>>Nonaktif</option>
                              </select>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="submit" name="update" class="btn btn-primary btn-sm">Update</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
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

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Tambah User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-control" required>
              <option value="">-- Pilih Role --</option>
              <option value="admin">Admin</option>
              <option value="kasir">Kasir</option>
              <option value="owner">Owner</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-control" required>
              <option value="">-- Pilih Status --</option>
              <option value="Aktif">Aktif</option>
              <option value="Nonaktif">Nonaktif</option>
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

<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
