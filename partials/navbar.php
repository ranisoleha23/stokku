<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Logout jika ada request
if (isset($_GET['logout']) && $_GET['logout'] == 1) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Pastikan user sudah login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

// Ambil data user dari session
$user_name = $_SESSION['username'];
$user_role = $_SESSION['user_role'];

// Inisial avatar
$initial = strtoupper(substr($user_name, 0, 1));

// Warna avatar berdasarkan role
$role_colors = [
    "owner" => "#7ebcfeff", // biru
    "admin" => "#d22929ff", // merah
    "kasir" => "#fd87d2ff", // pink
];
$bg_color = $role_colors[$user_role] ?? "#6c757d";
?>

<style>
.avatar-initial {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: #fff;
}
.dropdown-menu {
    z-index: 1050 !important; /* biar dropdown tidak ketiban POS */
}
/* style highlight search (tidak merusak tampilan) */
.search-match {
    border-bottom: 2px dotted orange;
    font-weight: bold;
}
</style>

<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme">
    <!-- Toggle Menu (Mobile) -->
    <div class="layout-menu-toggle d-xl-none me-3">
        <a href="javascript:void(0)" class="nav-item nav-link px-0 me-xl-4" id="layout-menu-toggle">
            <i class="bx bx-menu bx-sm"></i>
        </a>
    </div>

    <!-- Search -->
    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <div class="navbar-nav align-items-center">
            <form class="nav-item d-flex align-items-center" onsubmit="return false;">
                <i class="bx bx-search fs-4 lh-0 me-2"></i>
                <input type="text" id="pageSearchInput" class="form-control border-0 shadow-none" placeholder="Search di halaman...">
            </form>
        </div>

        <!-- User Dropdown -->
        <ul class="navbar-nav flex-row align-items-center ms-auto">
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                        <div class="avatar-initial" style="background-color: <?= $bg_color ?>;">
                            <?= htmlspecialchars($initial) ?>
                        </div>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="#">
                            <div class="d-flex">
                                <div class="flex-shrink-0 me-3">
                                    <div class="avatar-initial" style="background-color: <?= $bg_color ?>;">
                                        <?= htmlspecialchars($initial) ?>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="fw-semibold d-block"><?= htmlspecialchars(ucfirst($user_name)) ?></span>
                                    <small class="text-muted"><?= ucfirst($user_role) ?></small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li><div class="dropdown-divider"></div></li>
                    <li>
                        <a class="dropdown-item" href="?logout=1">
                            <i class="bx bx-power-off me-2"></i>
                            <span class="align-middle">Log Out</span>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Toggle menu
    const toggle = document.getElementById("layout-menu-toggle");
    const layoutMenu = document.querySelector("#layout-menu");
    if (toggle && layoutMenu) {
        toggle.addEventListener("click", function(e) {
            e.preventDefault();
            layoutMenu.classList.toggle("active");
        });
    }

    // Search highlight tapi tidak merubah background
    const searchInput = document.getElementById("pageSearchInput");
    let previousMatches = [];

    searchInput.addEventListener("input", function() {
        const term = this.value.trim();
        // Reset highlight sebelumnya
        previousMatches.forEach(el => el.classList.remove("search-match"));
        previousMatches = [];

        if (term === "") return;

        // Cari semua elemen teks di body
        const allElements = document.querySelectorAll("body *");

        allElements.forEach(el => {
            if (el.children.length === 0 && el.textContent.trim() !== "") {
                if (el.textContent.toLowerCase().includes(term.toLowerCase())) {
                    el.classList.add("search-match");
                    previousMatches.push(el);
                }
            }
        });
    });

    // Enter tidak submit form
    searchInput.addEventListener("keydown", function(e) {
        if (e.key === "Enter") e.preventDefault();
    });
});
</script>
