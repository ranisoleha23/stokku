<!DOCTYPE html>
<html
  lang="en"
  class="light-style customizer-hide"
  dir="ltr"
  data-theme="theme-default"
  data-assets-path="/assets/"
  data-template="vertical-menu-template-free"
>
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0"/>
  <title>Lupa Password Stokku</title>
  
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="assets/vendor/css/core.css" class="template-customizer-core-css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" class="template-customizer-theme-css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <link rel="stylesheet" href="assets/vendor/css/pages/page-auth.css" />

  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>
</head>

<body>
<div class="container-xxl">
  <div class="authentication-wrapper authentication-basic container-p-y">
    <div class="authentication-inner">
      <!-- Forgot Password Card -->
      <div class="card">
        <div class="card-body">

          <!-- Logo -->
          <div class="app-brand justify-content-center mb-4" style="text-align:center;">
            <a href="index" class="app-brand-link">
              <img src="logostok.png" alt="Logo Stokku" style="height:80px; display:block; margin:0 auto;">
              <span class="app-brand-text fw-bolder d-block mt-2" style="color:#f36154; font-size:1.5rem;">Stokku</span>
            </a>
          </div>
          <!-- /Logo -->

          <h4 class="mb-2 text-center">Lupa Password? 🔒</h4>
          <p class="mb-4 text-center">Masukkan email atau username untuk mereset password</p>

          <!-- Ubah action agar sesuai clean URL -->
          <form id="formForgotPassword" class="mb-3" action="proses_forgot_password" method="POST">
            <div class="mb-3">
              <label for="email_username" class="form-label">Email atau Username</label>
              <input
                type="text"
                class="form-control"
                id="email_username"
                name="email_username"
                placeholder="Masukkan email atau username"
                required
              />
            </div>

            <button class="btn btn-primary d-grid w-100" type="submit">Kirim Link Reset</button>
          </form>

          <p class="text-center mt-3">
            <a href="auth-login-basic">
              <span>Kembali ke Login</span>
            </a>
          </p>
        </div>
      </div>
      <!-- /Forgot Password Card -->
    </div>
  </div>
</div>

<!-- Core JS -->
<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
