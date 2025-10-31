<?php
include "koneksi/koneksi.php"; // koneksi database
include "auth.php"; // file untuk cek hak akses

// Hanya admin dan kasir yang bisa akses POS
check_access(['admin','kasir']);

$products_from_db = [];

$sql = "SELECT barang_id, barang_nama, barang_harga_jual, barang_stok, barang_gambar FROM barang WHERE barang_status = 1";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Path gambar aman
        $gambar_path = 'assets/placeholder.png'; // default placeholder
        if (!empty($row['barang_gambar']) && file_exists('uploads/' . $row['barang_gambar'])) {
            $gambar_path = 'uploads/' . $row['barang_gambar'];
        }

        $products_from_db[] = [
            'id' => (int)$row['barang_id'],
            'name' => $row['barang_nama'],
            'price' => (float)$row['barang_harga_jual'],
            'stock' => (int)$row['barang_stok'],
            'image' => $gambar_path
        ];
    }
}
$products_json = json_encode($products_from_db);

// Mendapatkan informasi user yang sedang login (kasir)
// Asumsi $user_data tersedia dari file auth.php setelah login
$kasir_nama = isset($_SESSION['user_data']['nama']) ? $_SESSION['user_data']['nama'] : 'Kasir';

// Contoh data toko (bisa diambil dari database atau konfigurasi)
$nama_toko = "FURNITURE STORE";
$alamat_toko = "Jl.Pramuka, Kabupaten Sukoharjo";
?>
<!DOCTYPE html>
<html lang="id" class="light-style layout-menu-fixed">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>POS - Stokku</title>
  <link rel="stylesheet" href="assets/vendor/css/core.css" />
  <link rel="stylesheet" href="assets/vendor/css/theme-default.css" />
  <link rel="stylesheet" href="assets/css/demo.css" />
  <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
  <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
  <script src="assets/vendor/js/helpers.js"></script>
  <script src="assets/js/config.js"></script>

  <style>
    /* Responsive POS */
@media (max-width: 992px) {
  .pos-container {
    grid-template-columns: 1fr;   /* dari 2 kolom jadi 1 kolom */
    height: auto;
  }
  .cart-section {
    margin-top: 20px;
  }
}

@media (max-width: 768px) {
  .sidebar {
    width: 200px;   /* sidebar lebih kecil di hp */
  }
  .main-content {
    margin-left: 200px;
    width: calc(100% - 200px);
    padding: 15px;
  }
  .page-header h2 {
    font-size: 18px;
  }
  .product-grid {
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); /* produk lebih kecil */
    gap: 12px;
  }
  .pos-product-card img {
    height: 90px;
  }
  .pos-product-card h6 {
    font-size: 12px;
  }
  .cart-section {
    padding: 15px;
    font-size: 13px;
  }
  .cart-item img {
    width: 40px;
    height: 40px;
  }
  .modal-content {
    width: 95% !important;
    max-width: 95%;
    padding: 15px;
  }
}

      :root {
          --primary-blue: #4361ee; --light-grey-bg: #f7f8fc; --white: #ebf1f9ff;
          --dark-text: #343a40; --light-text: #8c909a; --border-color: #6d9bf8ff;
          --success-green: #28a745; --logo-color: #ff6347; --sidebar-width: 250px;
          --cart-bg-color: #1E88E5;
      }
      *, *::before, *::after { box-sizing: border-box; }
      body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); color: var(--dark-text); font-size: 14px; margin: 0; }
      .main-wrapper { display: flex; }
      .sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; }
      .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
      .sidebar-header .sidebar-logo { height: 30px; }
      .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
      .sidebar-nav { list-style: none; padding: 0; margin: 0; }
      .main-menu-wrapper { flex-grow: 1; }
      .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
      .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
      .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
      .logout-link { margin-top: auto; }
      .logout-link a { margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem; }

      .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; }
      .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
      .page-header h2 { font-size: 24px; font-weight: 600; }
      .header-icons { display: flex; align-items: center; gap: 25px; }
      .header-icons img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }

      .pos-container { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; height: calc(100vh - 120px); }
      .product-list-section { display: flex; flex-direction: column; overflow: hidden; }
      .product-search { position: relative; margin-bottom: 20px; }
      .product-search input { width: 100%; border: 1px solid var(--border-color); background-color: var(--white); border-radius: 8px; padding: 12px 15px 12px 45px; font-size: 15px; }
      .product-search i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--light-text); font-size: 18px; }
      .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 20px; overflow-y: auto; padding: 10px; margin: 0 -10px; }
      .pos-product-card { background-color: var(--white); border-radius: 12px; padding: 10px; text-align: left; cursor: pointer; transition: all 0.2s; border: 1px solid var(--border-color); }
      .pos-product-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.08); }
      .pos-product-card.disabled { opacity: 0.5; cursor: not-allowed; background-color: #f3f4f6; }
      .pos-product-card img { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
      .pos-product-card h6 { font-size: 14px; margin: 0 0 5px 0; font-weight: 600; color: var(--dark-text); }
      .pos-product-card .price { font-size: 14px; color: var(--primary-blue); font-weight: 600; margin-bottom: 5px; }
      .pos-product-card .stock { font-size: 12px; color: var(--light-text); }

      .cart-section { background-color: var(--cart-bg-color); padding: 30px; border-radius: 16px; display: flex; flex-direction: column; color: var(--white); }
      .cart-section h4 { font-weight: 700; margin: 0 0 25px 0; font-size: 24px; }
      .cart-items { flex-grow: 1; overflow-y: auto; margin-right: -15px; padding-right: 15px; }
      .cart-item { background: var(--white); color: var(--dark-text); padding: 15px; border-radius: 12px; margin-bottom: 15px; display: flex; align-items: center; gap: 15px; }
      .cart-item img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
      .cart-item-details { flex-grow: 1; }
      .cart-item-name { font-size: 15px; font-weight: 600; margin: 0; }
      .cart-item-price { font-size: 13px; color: var(--light-text); margin: 0; }
      .cart-item-actions { display: flex; align-items: center; gap: 15px; color: var(--dark-text); }
      .qty-btn { cursor: pointer; font-weight: 500; user-select: none; font-size: 20px; line-height: 1; }
      .cart-summary { background: var(--white); color: var(--dark-text); border-radius: 12px; padding: 20px; margin-top: 20px; }
      .cart-total { display: flex; justify-content: space-between; font-weight: 700; font-size: 20px; margin-bottom: 20px; }
      #checkout-button { background-color: var(--cart-bg-color); color: var(--white); font-weight: 600; border: none; }
      #cancel-button { background-color: transparent; border: 1px solid var(--border-color); color: var(--light-text); }
      .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); display: none; justify-content: center; align-items: center; z-index: 1000; }
      .modal-overlay.visible { display: flex; }
      .modal-content { background-color: #fff; width: 420px; padding: 30px; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
      .modal-buttons { display: flex; justify-content: space-between; margin-top: 25px; gap: 10px; }
      .modal-buttons .btn { flex: 1; font-family: 'Poppins', sans-serif; font-weight: 500; }
      .payment-modal-header { text-align: center; margin-bottom: 20px; }
      .payment-modal-header h3 { font-size: 22px; font-weight: 600; margin-bottom: 5px; }
      .payment-modal-total { font-size: 16px; color: var(--light-text); }
      .payment-input-group { margin-bottom: 15px; }
      .payment-input-group label { display: block; font-weight: 500; margin-bottom: 8px; }
      .payment-input-group input { width: 100%; padding: 12px; font-size: 20px; border-radius: 6px; border: 1px solid var(--border-color); text-align: right; }
      .payment-change-display { text-align: right; font-size: 18px; }
      .payment-change-display span { font-weight: 600; color: #16a34a; }

    /* Tambahan CSS untuk Struk */
    .receipt-container {
        width: 380px; /* Lebar struk standar */
        font-family: 'Consolas', 'Courier New', monospace; /* Font monospasi untuk kesan struk */
        font-size: 12px; /* Ukuran font lebih kecil */
        color: #000;
        line-height: 1.3;
        padding: 20px;
        box-sizing: border-box;
    }
    .receipt-header, .receipt-footer {
        text-align: center;
        margin-bottom: 15px;
    }
    .receipt-header h1 {
        margin: 0;
        font-size: 24px; /* Lebih besar untuk nama toko */
        text-transform: uppercase;
        font-weight: bold;
    }
    .receipt-info p {
        margin: 2px 0;
    }
    .receipt-separator {
        border-top: 1px dashed #000;
        margin: 10px 0;
    }
    .receipt-item-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 3px;
    }
    .receipt-item-row .item-name {
        flex-grow: 1;
        text-align: left;
        padding-right: 5px;
        word-break: break-word; /* Memastikan nama panjang tidak keluar batas */
    }
    .receipt-item-row .item-qty {
        width: 30px; /* Lebar tetap untuk qty */
        text-align: center;
    }
    .receipt-item-row .item-price-unit {
        width: 70px; /* Lebar tetap untuk harga satuan */
        text-align: right;
    }
    .receipt-item-row .item-total {
        width: 70px; /* Lebar tetap untuk total item */
        text-align: right;
    }
    .receipt-summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
    }
    .receipt-summary-row span:last-child {
        font-weight: bold;
    }
    .receipt-thank-you {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
        font-weight: bold;
    }
    .receipt-note {
        text-align: center;
        font-size: 11px;
        margin-top: 5px;
        color: #555;
    }
    /* Untuk tombol di modal struk */
    .buttons-container {
        margin-top: 25px;
        display: flex;
        gap: 10px;
    }
    .buttons-container .btn {
        flex: 1;
        padding: 10px 15px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
    }
    #modal-print-btn {
        background-color: #4361ee;
        color: white;
        border: none;
    }
    #modal-close-btn {
        background-color: #6c757d;
        color: white;
        border: none;
    }
  </style>
  <style>
/* ========================== */
/* --- RESPONSIVE FIXES --- */
/* ========================== */

/* Untuk layar di bawah 992px (tablet & HP besar) */
@media (max-width: 992px) {
  .pos-container {
    grid-template-columns: 1fr; /* dari 2 kolom jadi 1 kolom */
    height: auto;
  }

  .product-list-section {
    order: 1;
  }

  .cart-section {
    order: 2;
    margin-top: 20px;
    border-radius: 12px;
  }

  .cart-summary {
    margin-bottom: 20px;
  }

  .sidebar {
    position: fixed;
    left: -100%;
    top: 0;
    z-index: 9999;
    width: 230px;
    transition: all 0.3s ease;
  }

  .sidebar.active {
    left: 0;
  }

  .main-content {
    margin-left: 0;
    width: 100%;
    padding: 15px;
  }

  .navbar-toggler {
    display: block;
    cursor: pointer;
  }

  .navbar-toggler i {
    font-size: 22px;
  }

  .page-header h2 {
    font-size: 20px;
  }

  .product-grid {
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 12px;
  }

  .pos-product-card img {
    height: 100px;
  }

  .cart-item img {
    width: 40px;
    height: 40px;
  }
}

/* Untuk layar di bawah 768px (HP kecil) */
@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 10px;
  }

  .page-header h2 {
    font-size: 18px;
  }

  .product-grid {
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 10px;
  }

  .pos-product-card h6 {
    font-size: 12px;
  }

  .pos-product-card img {
    height: 90px;
  }

  .cart-section {
    padding: 15px;
    font-size: 13px;
  }

  .cart-summary {
    font-size: 14px;
  }

  .cart-total {
    font-size: 18px;
  }

  .modal-content {
    width: 95% !important;
    max-width: 95%;
    padding: 15px;
  }

  /* Tombol checkout agar lebih besar di HP */
  #checkout-button, #cancel-button {
    font-size: 14px;
    padding: 10px;
  }
}

/* Untuk layar di bawah 480px (HP kecil banget) */
@media (max-width: 480px) {
  .product-grid {
    grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
  }

  .cart-section h4 {
    font-size: 18px;
  }

  .cart-item {
    flex-direction: column;
    align-items: flex-start;
  }

  .cart-item img {
    margin-bottom: 5px;
  }

  .qty-btn {
    font-size: 18px;
  }

  .receipt-container {
    width: 100% !important;
    font-size: 11px;
    padding: 10px;
  }

  .receipt-header h1 {
    font-size: 18px;
  }

  .buttons-container {
    flex-direction: column;
  }
}
</style>

  <style media="print">
      body * { visibility: hidden; }
      .modal-receipt-content, .modal-receipt-content * { visibility: visible; }
      .modal-receipt-content { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; box-shadow: none; background-color: #fff; }
      .modal-receipt-content .buttons-container { display: none !important; }
      .receipt-container { width: 100% !important; padding: 0 !important; margin: 0 auto; }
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

            <header class="page-header">
                <h2>Point of Sale</h2>
            </header>

            <div class="pos-container">
                <div class="product-list-section">
                    <div class="product-search"><i class="fas fa-search"></i><input type="text" id="productSearchInput" placeholder="Cari Produk..."></div>
                    <div class="product-grid" id="product-grid"></div>
                </div>

                <div class="cart-section">
                    <h4>Keranjang</h4>
                    <div class="cart-items" id="cart-items"></div>
                    <div class="cart-summary">
                        <div class="cart-total"><span>Total:</span><span id="cart-total">Rp 0</span></div>
                        <div class="d-grid gap-2">
                            <button id="checkout-button" class="btn btn-light btn-lg">Checkout</button>
                            <button id="cancel-button" class="btn btn-outline-light btn-lg">Batalkan Transaksi</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Pembayaran -->
    <div id="payment-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="payment-modal-header">
                <h3>Detail Pembayaran</h3>
                <p class="payment-modal-total" id="payment-total">Total Belanja: Rp 0</p>
            </div>
            <div class="payment-input-group">
                <label for="payment-input">Jumlah Bayar (Rp)</label>
                <input type="number" id="payment-input" placeholder="0">
            </div>
            <div class="payment-change-display">
                Kembali: <span id="payment-change">Rp 0</span>
            </div>
            <div class="modal-buttons">
                <button id="cancel-payment-btn" class="btn btn-secondary">Batal</button>
                <button id="process-payment-btn" class="btn btn-primary">Bayar Sekarang</button>
            </div>
        </div>
    </div>

    <!-- Modal Struk -->
    <div id="receipt-modal" class="modal-overlay">
        <div id="receipt-modal-content" class="modal-content modal-receipt-content"></div>
    </div>

    <!-- JavaScript POS -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const products = <?php echo $products_json; ?>;
            let cart = []; let grandTotal = 0;

            // Variabel PHP untuk info toko dan kasir
            const namaToko = "<?php echo $nama_toko; ?>";
            const alamatToko = "<?php echo $alamat_toko; ?>";
            const namaKasir = "<?php echo $kasir_nama; ?>";


            const productGrid = document.getElementById('product-grid');
            const cartItemsContainer = document.getElementById('cart-items');
            const cartTotalElement = document.getElementById('cart-total');
            const productSearchInput = document.getElementById('productSearchInput');
            const cancelButton = document.getElementById('cancel-button');
            const checkoutButton = document.getElementById('checkout-button');

            const paymentModal = document.getElementById('payment-modal');
            const paymentTotal = document.getElementById('payment-total');
            const paymentInput = document.getElementById('payment-input');
            const paymentChange = document.getElementById('payment-change');
            const cancelPaymentBtn = document.getElementById('cancel-payment-btn');
            const processPaymentBtn = document.getElementById('process-payment-btn');
            const receiptModal = document.getElementById('receipt-modal');
            const receiptModalContent = document.getElementById('receipt-modal-content');

            const formatRupiah = (number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);

            const renderProducts = (filteredProducts) => {
                productGrid.innerHTML = '';
                const productsToRender = filteredProducts || products;
                productsToRender.forEach(product => {
                    const cartItem = cart.find(item => item.id === product.id);
                    const remainingStock = cartItem ? product.stock - cartItem.quantity : product.stock;
                    const productCard = document.createElement('div');
                    productCard.className = 'pos-product-card';
                    productCard.dataset.productId = product.id;
                    if (remainingStock <= 0) productCard.classList.add('disabled');
                    productCard.innerHTML = `<img src="${product.image}" alt="${product.name}"><h6 class="name">${product.name}</h6><p class="price">${formatRupiah(product.price)}</p><p class="stock">Stok: ${remainingStock}</p>`;
                    productGrid.appendChild(productCard);
                });
            };

            const renderCart = () => {
                cartItemsContainer.innerHTML = ''; grandTotal = 0;
                if (cart.length === 0) {
                    cartItemsContainer.innerHTML = '<p style="text-align: center; opacity: 0.7;">Keranjang Anda kosong.</p>';
                } else {
                    cart.forEach(cartItem => {
                        const product = products.find(p => p.id === cartItem.id);
                        const itemElement = document.createElement('div');
                        itemElement.className = 'cart-item';
                        itemElement.innerHTML = `<img src="${product.image}" alt="${product.name}"><div class="cart-item-details"><h6 class="cart-item-name">${product.name}</h6><p class="cart-item-price">${formatRupiah(product.price)}</p></div><div class="cart-item-actions"><span class="qty-btn decrease-qty" data-id="${product.id}">-</span><b>${cartItem.quantity}</b><span class="qty-btn increase-qty" data-id="${product.id}">+</span></div>`;
                        cartItemsContainer.appendChild(itemElement);
                        grandTotal += product.price * cartItem.quantity;
                    });
                }
                cartTotalElement.textContent = formatRupiah(grandTotal);
                checkoutButton.disabled = cart.length === 0;
            };

            const addToCart = (productId) => {
                const product = products.find(p => p.id === productId);
                const cartItem = cart.find(item => item.id === productId);
                const currentStockInCart = cartItem ? cartItem.quantity : 0;
                if (product.stock > currentStockInCart) {
                    if (cartItem) { cartItem.quantity++; } else { cart.push({ id: productId, quantity: 1 }); }
                } else { alert('Stok produk tidak mencukupi!'); }
                renderCart();
                renderProducts();
            };

            const increaseQuantity = (productId) => { addToCart(productId); };
            const decreaseQuantity = (productId) => {
                const cartItemIndex = cart.findIndex(item => item.id === productId);
                if (cartItemIndex > -1) {
                    if (cart[cartItemIndex].quantity > 1) { cart[cartItemIndex].quantity--; }
                    else { cart.splice(cartItemIndex, 1); }
                }
                renderCart();
                renderProducts();
            };

            productGrid.addEventListener('click', (e) => {
                const card = e.target.closest('.pos-product-card');
                if (card && !card.classList.contains('disabled')) { addToCart(parseInt(card.dataset.productId)); }
            });

            cartItemsContainer.addEventListener('click', (e) => {
                const target = e.target;
                const productId = parseInt(target.dataset.id);
                if (target.classList.contains('increase-qty')) { increaseQuantity(productId); }
                if (target.classList.contains('decrease-qty')) { decreaseQuantity(productId); }
            });

            productSearchInput.addEventListener('input', (e) => {
                const searchTerm = e.target.value.toLowerCase();
                const filteredProducts = products.filter(p => p.name.toLowerCase().includes(searchTerm));
                renderProducts(filteredProducts);
            });

            cancelButton.addEventListener('click', () => {
                if (cart.length > 0 && confirm('Yakin ingin mengosongkan keranjang?')) {
                    cart = []; renderCart(); renderProducts();
                }
            });

            const generateReceiptHtml = (data) => {
                let itemsHtml = '';
                data.items.forEach(item => {
                    // Pastikan harga dan kuantitas adalah angka
                    const itemPrice = parseFloat(item.harga) || 0;
                    const itemQty = parseInt(item.qty) || 0;
                    const itemTotal = itemPrice * itemQty;

                    itemsHtml += `
                        <div class="receipt-item-row">
                            <span class="item-name">${item.nama}</span>
                            <span class="item-qty">${itemQty}</span>
                            <span class="item-price-unit">${formatRupiah(itemPrice)}</span>
                            <span class="item-total">${formatRupiah(itemTotal)}</span>
                        </div>
                    `;
                });

                // Mendapatkan waktu saat ini untuk struk
                const now = new Date();
                const date = now.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
                const time = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

                // Pastikan subtotal, bayar, dan kembali juga angka
                const receiptSubtotal = parseFloat(data.subtotal) || 0;
                const receiptBayar = parseFloat(data.bayar) || 0;
                const receiptKembali = parseFloat(data.kembali) || 0;

                return `
                    <div class="receipt-container">
                        <div class="receipt-header">
                            <h1>${namaToko}</h1>
                            <p>${alamatToko}</p>
                            <p>Telp: 0812-3456-7890</p>
                        </div>
                        <div class="receipt-separator"></div>
                        <div class="receipt-info">
                            <div class="receipt-item-row" style="margin-bottom: 0;">
                                <span style="flex-basis: 50%;">Tanggal: ${date}</span>
                                <span style="flex-basis: 50%; text-align: right;">Waktu: ${time}</span>
                            </div>
                            <div class="receipt-item-row">
                                <span style="flex-basis: 50%;">Kasir: ${namaKasir}</span>
                                <span style="flex-basis: 50%; text-align: right;">No. Transaksi: ${data.invoice_id || 'TRX-XXXX'}</span>
                            </div>
                        </div>
                        <div class="receipt-separator"></div>
                        <div class="items-list">
                            <div class="receipt-item-row" style="font-weight: bold;">
                                <span class="item-name">Deskripsi</span>
                                <span class="item-qty">Qty</span>
                                <span class="item-price-unit">Harga</span>
                                <span class="item-total">Total</span>
                            </div>
                            <div class="receipt-separator" style="margin: 5px 0;"></div>
                            ${itemsHtml}
                        </div>
                        <div class="receipt-separator"></div>
                        <div class="receipt-summary">
                            <div class="receipt-summary-row">
                                <span>Total Belanja</span>
                                <span>${formatRupiah(receiptSubtotal)}</span>
                            </div>
                            <div class="receipt-summary-row">
                                <span>Tunai</span>
                                <span>${formatRupiah(receiptBayar)}</span>
                            </div>
                            <div class="receipt-summary-row" style="font-size: 16px; font-weight: bold;">
                                <span>Kembali</span>
                                <span>${formatRupiah(receiptKembali)}</span>
                            </div>
                        </div>
                        <div class="receipt-separator" style="border-top: 1px solid #000; margin: 15px 0;"></div>
                        <div class="receipt-footer">
                            <p class="receipt-thank-you">TERIMA KASIH ATAS KUNJUNGAN ANDA</p>
                            <p class="receipt-note">BARANG YANG SUDAH DIBELI TIDAK DAPAT DITUKAR / DIKEMBALIKAN</p>
                        </div>
                        <div class="buttons-container">
                            <button id="modal-print-btn" class="btn">Cetak Struk</button>
                            <button id="modal-close-btn" class="btn">Tutup</button>
                        </div>
                    </div>
                `;
            };


            receiptModal.addEventListener('click', (e) => {
                if (e.target.id === 'modal-close-btn' || e.target === receiptModal) {
                    receiptModal.classList.remove('visible');
                    // Menggunakan location.reload() setelah menutup modal struk untuk reset POS
                    // Memberi sedikit delay untuk animasi penutupan modal (opsional)
                    setTimeout(() => { window.location.reload(); }, 200);
                }
                if (e.target.id === 'modal-print-btn') {
                    const printContents = document.getElementById('receipt-modal-content').innerHTML;
                    const originalContents = document.body.innerHTML;

                    document.body.innerHTML = printContents;
                    window.print();
                    document.body.innerHTML = originalContents;
                    // Reload the page to restore the POS state and reattach event listeners
                    window.location.reload(); // Tambahkan ini agar semua event listener kembali berfungsi
                }
            });

            checkoutButton.addEventListener('click', () => {
                if (cart.length === 0) return;
                paymentTotal.textContent = "Total Belanja: " + formatRupiah(grandTotal);
                // Mengisi payment input dengan grandTotal secara otomatis
                paymentInput.value = grandTotal;
                // Set kembali ke 0 saat modal dibuka atau sesuai hitungan jika diisi otomatis
                const initialChange = (parseFloat(paymentInput.value) || 0) - grandTotal;
                paymentChange.textContent = formatRupiah(initialChange > 0 ? initialChange : 0);
                // Pastikan tombol Bayar Sekarang tidak disabled jika jumlah pas
                processPaymentBtn.disabled = initialChange < 0; // Disable jika masih kurang
                paymentModal.classList.add('visible');
                paymentInput.focus(); // Fokuskan input pembayaran
            });



            paymentInput.addEventListener('input', () => {
                const amountPaid = parseFloat(paymentInput.value) || 0; // Pastikan ini angka
                const change = amountPaid - grandTotal;
                if (change >= 0) {
                    paymentChange.textContent = formatRupiah(change);
                    processPaymentBtn.disabled = false; // Aktifkan tombol jika kembalian positif/nol
                } else {
                    paymentChange.textContent = "Rp 0"; // Atau bisa juga menampilkan "Kurang: Rp X"
                    processPaymentBtn.disabled = true; // Nonaktifkan tombol jika pembayaran kurang
                }
            });

            cancelPaymentBtn.addEventListener('click', () => {
                paymentModal.classList.remove('visible');
            });

            processPaymentBtn.addEventListener('click', () => {
                const paymentAmount = parseFloat(paymentInput.value);
                if (isNaN(paymentAmount) || paymentAmount < grandTotal) {
                    alert("Jumlah pembayaran tidak valid atau kurang.");
                    return;
                }
                // Tampilkan loading state
                processPaymentBtn.disabled = true;
                processPaymentBtn.innerHTML = 'Memproses...';
                
                fetch('pos_checkout', { 
                    method: 'POST', headers: { 'Content-Type': 'application/json' }, 
                    body: JSON.stringify({ cart: cart, payment: paymentAmount }) 
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.receipt_data) {
                        // Tutup modal pembayaran dan tampilkan modal struk
                        paymentModal.classList.remove('visible'); 
                        receiptModalContent.innerHTML = generateReceiptHtml(data.receipt_data);
                        receiptModal.classList.add('visible');
                        // Tidak perlu reset cart di sini, akan dilakukan setelah menutup struk
                    } else {
                        // Tampilkan pesan error dari backend atau default
                        throw new Error(data.message || 'Terjadi kegagalan saat memproses transaksi.');
                    }
                })
                .catch(error => {
                    console.error('Error during checkout:', error);
                    alert('Transaksi Gagal: ' + error.message);
                })
                .finally(() => {
                    // Reset tombol setelah proses selesai
                    processPaymentBtn.disabled = false;
                    processPaymentBtn.innerHTML = 'Bayar Sekarang';
                });
            });

            // Initial rendering
            renderProducts();
            renderCart();
        });
    </script>
    <!-- Vendor JS -->
<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>

<!-- Wajib untuk Navbar Toggle -->
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>