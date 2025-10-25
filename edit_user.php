<?php
include "koneksi/koneksi.php";

// Ambil ID dari URL
if (!isset($_GET['id'])) {
    header("Location:user.php");
    exit;
}
$id = $_GET['id'];

// Ambil data user berdasarkan ID
$result = $conn->query("SELECT * FROM users WHERE user_id=$id");
if ($result->num_rows == 0) {
    echo "User tidak ditemukan!";
    exit;
}
$user = $result->fetch_assoc();

// Update data user
if (isset($_POST['update'])) {
    $username = $_POST['username'];
    $role = $_POST['role'];
    $status = $_POST['status'];

    // Jika password diisi, update juga
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "UPDATE users SET 
                    user_username='$username', 
                    user_pass='$password', 
                    user_role='$role', 
                    user_status='$status' 
                WHERE user_id=$id";
    } else {
        $sql = "UPDATE users SET 
                    user_username='$username', 
                    user_role='$role', 
                    user_status='$status' 
                WHERE user_id=$id";
    }

    if ($conn->query($sql)) {
        header("Location: user.php");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <title>Edit User</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
</head>
<body>
  <div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
      <?php include "partials/sidebar.php";?> 
      <div class="layout-page">
        <?php include "partials/navbar.php";?>
        <div class="content-wrapper">
          <div class="container-xxl flex-grow-1 container-p-y">

            <div class="card">
              <h5 class="card-header">Edit User</h5>
              <div class="card-body">
                <form method="POST">
                  <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" value="<?= $user['user_username']; ?>" class="form-control" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Password (kosongkan jika tidak diganti)</label>
                    <input type="password" name="password" class="form-control">
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control" required>
                      <option value="admin" <?= ($user['user_role']=="admin")?'selected':''; ?>>Admin</option>
                      <option value="kasir" <?= ($user['user_role']=="kasir")?'selected':''; ?>>Kasir</option>
                      <option value="owner" <?= ($user['user_role']=="owner")?'selected':''; ?>>Owner</option>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control" required>
                      <option value="Aktif" <?= ($user['user_status']=="Aktif")?'selected':''; ?>>Aktif</option>
                      <option value="Nonaktif" <?= ($user['user_status']=="Nonaktif")?'selected':''; ?>>Nonaktif</option>
                    </select>
                  </div>
                  <button type="submit" name="update" class="btn btn-primary">Update</button>
                  <a href="user.php" class="btn btn-secondary">Kembali</a>
                </form>
              </div>
            </div>

          </div>
          <?php include "partials/footer.php";?>
        </div>
      </div>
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
