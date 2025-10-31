<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan user_role ada, kalau belum login jadikan 'tamu'
$user_role = $_SESSION['user_role'] ?? 'tamu';

// Untuk penanda halaman aktif
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme d-flex flex-column" style="height:100vh;">
  <div>
    <!-- Logo -->
    <div class="app-brand demo">
      <a href="dhasboard" class="app-brand-link">
        <span class="app-brand-logo demo">
          <img src="logostok.png" alt="Logo" style="height:50px;">
        </span>
        <span class="app-brand-text demo menu-text fw-bolder ms-2" style="color:#f36154;">Stokku</span>
      </a>
      <a href="javascript:void(0);" 
         class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
        <i class="bx bx-chevron-left bx-sm align-middle"></i>
      </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <!-- MENU UTAMA -->
    <ul class="menu-inner py-1" style="margin-top:20px;">
      <?php if ($user_role === 'admin'): ?>
        <li class="menu-item <?= ($currentPage == 'dhasboard') ? 'active' : '' ?>">
          <a href="dhasboard" class="menu-link">
            <i class="menu-icon tf-icons bx bx-home-circle"></i>
            <div>Dashboard</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'produk') ? 'active' : '' ?>">
          <a href="produk" class="menu-link">
            <i class="menu-icon tf-icons bx bx-layout"></i>
            <div>Produk</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'kategori') ? 'active' : '' ?>">
          <a href="kategori" class="menu-link">
            <i class="menu-icon tf-icons bx bx-category"></i>
            <div>Kategori</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'supplier') ? 'active' : '' ?>">
          <a href="supplier" class="menu-link">
            <i class="menu-icon tf-icons bx bx-package"></i>
            <div>Supplier</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'inventory') ? 'active' : '' ?>">
          <a href="inventory" class="menu-link">
            <i class="menu-icon tf-icons bx bx-buildings"></i>
            <div>Inventory</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'pos') ? 'active' : '' ?>">
          <a href="pos" class="menu-link">
            <i class="menu-icon tf-icons bx bx-store"></i>
            <div>POS</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'laporan') ? 'active' : '' ?>">
          <a href="laporan" class="menu-link">
            <i class="menu-icon tf-icons bx bx-cube-alt"></i>
            <div>Laporan & Analitik</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'user') ? 'active' : '' ?>">
          <a href="user" class="menu-link">
            <i class="menu-icon tf-icons bx bx-user-circle"></i>
            <div>Users</div>
          </a>
        </li>
      <?php elseif ($user_role === 'kasir'): ?>
        <li class="menu-item <?= ($currentPage == 'pos') ? 'active' : '' ?>">
          <a href="pos" class="menu-link">
            <i class="menu-icon tf-icons bx bx-store"></i>
            <div>POS</div>
          </a>
        </li>
      <?php elseif ($user_role === 'owner'): ?>
        <li class="menu-item <?= ($currentPage == 'dhasboard') ? 'active' : '' ?>">
          <a href="dhasboard" class="menu-link">
            <i class="menu-icon tf-icons bx bx-home-circle"></i>
            <div>Dashboard</div>
          </a>
        </li>
        <li class="menu-item <?= ($currentPage == 'laporan') ? 'active' : '' ?>">
          <a href="laporan" class="menu-link">
            <i class="menu-icon tf-icons bx bx-cube-alt"></i>
            <div>Laporan & Analitik</div>
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </div>

  <!-- LOGOUT selalu di bawah -->
  <div class="mt-auto">
    <ul class="menu-inner py-1">
      <li class="menu-item <?= ($currentPage == 'logout') ? 'active' : '' ?>">
        <a href="logout" class="menu-link">
          <i class="menu-icon tf-icons bx bx-log-out"></i>
          <div>Log Out</div>
        </a>
      </li>
    </ul>
  </div>
</aside>
