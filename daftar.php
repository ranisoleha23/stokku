<?php
// daftar.php

// Pastikan session sudah dimulai di awal. Ini adalah praktik terbaik.
// session_start() harus dipanggil sebelum ada output HTML.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// =========================================================================
// PENGATURAN BASE URL
// Dapatkan base URL secara dinamis agar lebih fleksibel saat diunggah ke hosting
// tanpa perlu mengubah manual setiap kali.
// =========================================================================

// Mendapatkan protokol (http atau https)
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
// Mendapatkan host (nama domain atau IP)
$host = $_SERVER['HTTP_HOST'];

// Mendapatkan path directory tempat skrip ini berada, relatif terhadap document root.
// Jika daftar.php ada di /public_html/stokku/daftar.php,
// $_SERVER['PHP_SELF'] akan menjadi /stokku/daftar.php
// dirname($_SERVER['PHP_SELF']) akan menjadi /stokku
$script_dir = dirname($_SERVER['PHP_SELF']);

// Hapus trailing slash jika ada, kecuali jika itu root (/)
if ($script_dir !== '/' && substr($script_dir, -1) == '/') {
    $script_dir = rtrim($script_dir, '/');
}

// Gabungkan protokol, host, dan directory skrip untuk mendapatkan base URL aplikasi
$base_url_app = $protocol . "://" . $host . $script_dir;

// =========================================================================
// PENGATURAN PATH ASSET
// =========================================================================

// Path ke folder assets relatif terhadap root aplikasi.
// Asumsi folder 'assets' berada di root aplikasi Anda, sama level dengan daftar.php.
$assets_path = "{$base_url_app}/assets/";

// Path absolut untuk logo.
// Asumsi 'logostok.png' berada di root folder aplikasi (misal: public_html/stokku/logostok.png)
$logo_path = "{$base_url_app}/logostok.png";


// =========================================================================
// INISIALISASI VARIABEL
// =========================================================================
$nama = '';
$email = '';
$error_message = ''; // Untuk menampilkan pesan error validasi form

// =========================================================================
// LOGIKA FORM SUBMISSION
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input
    $nama = htmlspecialchars(trim($_POST['nama'] ?? ''));
    $email = htmlspecialchars(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? ''; // Jangan htmlspecialchars pada password sebelum hash
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    $errors = [];

    // Validasi input
    if (empty($nama)) {
        $errors[] = "Nama tidak boleh kosong.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    if (empty($password)) {
        $errors[] = "Password tidak boleh kosong.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
    }
    if ($password !== $konfirmasi_password) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }

    // Jika tidak ada error, lanjutkan dengan proses registrasi
    if (empty($errors)) {
        // Di sini Anda akan mengintegrasikan ke database di aplikasi nyata.
        // Untuk demo ini, kita hanya akan set session dan redirect.
        //
        // Contoh:
        // $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        // Simpan $nama, $email, $hashed_password ke database
        //
        // Setelah registrasi sukses (dalam skenario nyata, ini akan melibatkan database),
        // set pesan sukses dan redirect ke halaman login.
        $_SESSION['registration_success'] = 'Pendaftaran berhasil! Silakan login.';
        header("Location: {$base_url_app}/login");
        exit();
    } else {
        // Jika ada error, gabungkan pesan error
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<!-- beautify ignore:start -->
<html
  lang="id"
  class="light-style customizer-hide"
  dir="ltr"
  data-theme="theme-default"
  data-assets-path="<?php echo $assets_path; ?>"
  data-template="vertical-menu-template-free"
>
  <head>
    <meta charset="utf-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0"
    />

    <title>Daftar Akun Stokku </title>

    <meta name="description" content="Daftar akun  di Stokku untuk memulai manajemen penjualan dan stok yang lebih efisien bagi bisnis Anda." />

    <!-- Favicon -->
    <!-- Jika Anda punya favicon, tambahkan di sini -->
    <!-- <link rel="icon" type="image/x-icon" href="<?php echo $assets_path; ?>img/favicon/favicon.ico" /> -->

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
      rel="stylesheet"
    />

    <!-- Icons. Uncomment required icon fonts -->
    <link rel="stylesheet" href="<?php echo $assets_path; ?>vendor/fonts/boxicons.css" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="<?php echo $assets_path; ?>vendor/css/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="<?php echo $assets_path; ?>vendor/css/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="<?php echo $assets_path; ?>css/demo.css" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="<?php echo $assets_path; ?>vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />

    <!-- Page CSS -->
    <!-- Page -->
    <link rel="stylesheet" href="<?php echo $assets_path; ?>vendor/css/pages/page-auth.css" />
    <!-- Helpers -->
    <script src="<?php echo $assets_path; ?>vendor/js/helpers.js"></script>

    <!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->
    <!--? Config:  Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file.  -->
    <script src="<?php echo $assets_path; ?>js/config.js"></script>
  </head>

  <body>
    <!-- Content -->

    <div class="container-xxl">
      <div class="authentication-wrapper authentication-basic container-p-y">
        <div class="authentication-inner">
          <div class="card">
            <div class="card-body">
              <!-- Logo -->
              <div class="app-brand justify-content-center mb-4" style="text-align:center;">
                <a href="<?php echo $base_url_app; ?>/dashboard" class="app-brand-link">
                  <img src="<?php echo $logo_path; ?>" alt="Logo Stokku" style="height:80px; display:block; margin:0 auto;">
                  <span class="app-brand-text fw-bolder d-block mt-2" style="color:#f36154; font-size:1.5rem;">Stokku</span>
                </a>
              </div>
              <!-- /Logo -->
              <div style="text-align:center;">
                <h4 class="mb-2">Daftar Akun Anda Sekarang</h4>
                <p class="mb-4">Mulai kelola bisnismu lebih baik hari ini!</p>

                <!-- Pesan Error Registrasi -->
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger text-center mb-3" role="alert"
                        style="padding:0.5rem 0.75rem; font-size:0.85rem; border-radius:0.25rem;">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
              </div>

              <form id="formAuthentication" class="mb-3" action="" method="POST">
                <div class="mb-3">
                  <label for="nama" class="form-label">Nama Lengkap</label>
                  <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan nama lengkap Anda" value="<?php echo htmlspecialchars($nama); ?>" autofocus required />
                </div>
                <div class="mb-3">
                  <label for="email" class="form-label">Email</label>
                  <input type="email" class="form-control" id="email" name="email" placeholder="Masukkan alamat email Anda" value="<?php echo htmlspecialchars($email); ?>" required />
                </div>
                <div class="mb-3 form-password-toggle">
                  <label class="form-label" for="password">Password</label>
                  <div class="input-group input-group-merge">
                    <input type="password" id="password" class="form-control" name="password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="password" required />
                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                  </div>
                </div>
                <div class="mb-3 form-password-toggle">
                  <label class="form-label" for="konfirmasi_password">Konfirmasi Password</label>
                  <div class="input-group input-group-merge">
                    <input type="password" id="konfirmasi_password" class="form-control" name="konfirmasi_password" placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;" aria-describedby="konfirmasi_password" required />
                    <span class="input-group-text cursor-pointer"><i class="bx bx-hide"></i></span>
                  </div>
                </div>
                <!-- Checkbox "Remember Me" tidak relevan untuk pendaftaran, jadi saya hapus -->
                <div class="mb-3">
                  <button class="btn btn-primary d-grid w-100" type="submit" name="register">Daftar</button>
                </div>
              </form>

              <p class="text-center">
                <span>Sudah punya akun?</span>
                <a href="<?php echo $base_url_app; ?>/login"><span>Login di sini</span></a>
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- / Content -->

    <!-- Core JS -->
    <!-- build:js assets/vendor/js/core.js -->
    <script src="<?php echo $assets_path; ?>vendor/libs/jquery/jquery.js"></script>
    <script src="<?php echo $assets_path; ?>vendor/libs/popper/popper.js"></script>
    <script src="<?php echo $assets_path; ?>vendor/js/bootstrap.js"></script>
    <script src="<?php echo $assets_path; ?>vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>

    <script src="<?php echo $assets_path; ?>vendor/js/menu.js"></script>
    <!-- endbuild -->

    <!-- Vendors JS -->

    <!-- Main JS -->
    <script src="<?php echo $assets_path; ?>js/main.js"></script>

    <!-- Page JS -->

    <!-- Place this tag in your head or just before your close body tag. -->
    <script async defer src="https://buttons.github.io/buttons.js"></script>
    
  </body>
</html>