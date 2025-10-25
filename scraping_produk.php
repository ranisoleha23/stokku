<?php
// Perbaiki Notice: session_start()
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include "koneksi/koneksi.php";
include "auth.php";
check_access(['admin']);

// --- Tentukan Kategori Default yang Valid ---
$default_kategori_id = null;
$q_default_kat = $conn->query("SELECT kategori_id FROM kategori WHERE kategori_name = 'Lain-lain' AND kategori_status = 1 LIMIT 1");
if ($q_default_kat && $r_default_kat = $q_default_kat->fetch_assoc()) {
    $default_kategori_id = $r_default_kat['kategori_id'];
} else {
    $q_first_kat = $conn->query("SELECT kategori_id FROM kategori WHERE kategori_status = 1 ORDER BY kategori_id ASC LIMIT 1");
    if ($q_first_kat && $r_first_kat = $q_first_kat->fetch_assoc()) {
        $default_kategori_id = $r_first_kat['kategori_id'];
    } else {
        $_SESSION['error'] = "Tidak ada kategori aktif yang ditemukan di database. Harap tambahkan setidaknya satu kategori.";
        header("Location: produk.php");
        exit;
    }
}

if (isset($_POST['scrape'])) {
    $link_scraping = trim($_POST['link_scraping']);
    if (empty($link_scraping)) {
        $_SESSION['error'] = "Link scraping tidak boleh kosong.";
        header("Location: produk.php");
        exit;
    }

    $scraped_product_name = "Produk Scraping Tanpa Nama";
    $scraped_product_price = 0;
    $scraped_product_image = "";
    $scraped_product_stock = 0;
    $kategori_terdeteksi_id = $default_kategori_id;

    // Dapatkan semua kategori aktif dari database
    $active_categories = [];
    $q_all_kat = $conn->query("SELECT kategori_id, kategori_name FROM kategori WHERE kategori_status = 1 ORDER BY LENGTH(kategori_name) DESC, kategori_name ASC");
    if ($q_all_kat) {
        while ($row = $q_all_kat->fetch_assoc()) {
            $active_categories[strtolower($row['kategori_name'])] = $row['kategori_id'];
        }
    }

    // --- Logika Scraping Utama ---
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $link_scraping);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $user_agents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Firefox/108.0',
        'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Edge/108.0.1462.54 Safari/537.36',
    ];
    curl_setopt($ch, CURLOPT_USERAGENT, $user_agents[array_rand($user_agents)]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_REFERER, $link_scraping);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.9',
        'Accept-Language: en-US,en;q=0.9,id;q=0.8',
        'Connection: keep-alive',
        'Upgrade-Insecure-Requests: 1',
    ]);

    $html = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($html === FALSE || $http_code != 200) {
        $_SESSION['error'] = "Gagal mengambil konten dari link. HTTP Code: " . $http_code . " Error: " . $curl_error;
        header("Location: produk.php");
        exit;
    }

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    @$dom->loadHTML($html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $hostname = parse_url($link_scraping, PHP_URL_HOST);

    // Prioritaskan meta tags dan elemen spesifik e-commerce
    $title_xpaths = [
        "//meta[@property='og:title']/@content",
        "//meta[@name='twitter:title']/@content",
        "//h1[@data-testid='lblPDPDetailProductName']", // Tokopedia
        "//h1[@itemprop='name']", // General microdata
        "//span[contains(@class, 'product-title') or contains(@class, 'title__text') or contains(@class, 'item-name')]", // Generic product titles
        "//div[contains(@class, 'qa-product-name')]//span", // Generic
        "//h1[contains(@class, 'pip-header-section__title-text')]", // IKEA specific
        "//h1[contains(@class, 'product-headline')]/span", // Generic
        "//div[contains(@class, 'flex flex-column')]//span", // Generic
        "//h6[@class='display-7 itemNameProduct']", // Generic
        "//h1", // Fallback H1
        "//title", // HTML title tag
    ];

    $price_xpaths = [
        "//meta[@property='product:price:amount']/@content", // Open Graph / Product schema
        "//meta[@property='og:price:amount']/@content",      // Open Graph
        "//div[@data-testid='lblPDPDetailProductPrice']",  // Tokopedia
        "//span[contains(@class, 'price') and contains(@class, 'Text-')]//text()", // Generic price text
        "//div[@data-price]/@data-price",                   // Generic data attribute for price
        "//span[contains(@class, 'pip-price__integer')]", // IKEA integer part
        "//div[contains(@class, 'pip-price__main')]",      // IKEA main price block
        "//div[contains(@class, 'shopee-product-detail__price-text')]", // Shopee
        "//div[contains(@class, 'qa-product-price')]//div[contains(@class, 'price')]", // Generic
        "//span[contains(@class, 'product-price') or contains(@class, 'price')]//span[contains(@class, 'current-price') or contains(@class, 'amount')]", // Generic
        "//p[@class='itemNormalPrice display-6']/span/text()[2]", // Generic
        "//span[contains(@class, 'price') or contains(@class, 'amount')]", // General price span
        "//div[contains(@class, 'price') and not(contains(text(), 'Rp'))]", // General price div
    ];

    $image_xpaths = [
        // XPath spesifik IKEA
        "//img[contains(@class, 'pip-image')]/@data-src", // IKEA primary data-src
        "//picture[contains(@class, 'pip-media-grid__media-picture')]//source[contains(@media, 'min-width: 1024px') or @type='image/webp']/@srcset", // IKEA srcset (desktop)
        "//picture[contains(@class, 'pip-media-grid__media-picture')]//img/@src", // IKEA img src (fallback)
        "//div[contains(@class, 'pip-media-grid__media-img-wrapper')]//img/@src", // IKEA main image wrapper

        // Meta tags - prioritas tinggi
        "//meta[@property='og:image']/@content",        // Open Graph image
        "//meta[@name='twitter:image']/@content",       // Twitter image

        // General e-commerce XPaths
        "//link[@rel='preload' and @as='image']/@href", // Preload images
        "//div[@data-testid='PDPImageMain']//img/@src", // Tokopedia main image
        "//img[contains(@alt, 'Gambar') and contains(@alt, 'dari')]/@src",  // Tokopedia specific
        "//div[contains(@class, 'css-1c210gq e1q9qb128')]//img/@src", // Generic image wrapper
        "//div[contains(@class, 'shopee-image-item')]//img/@src", // Shopee image item
        "//div[contains(@class, 'shopee-carousel__item-img')]//img/@src", // Shopee carousel
        "//img[contains(@class, 'product-image') or contains(@class, 'main-image') or contains(@class, 'item-image')]/@data-src", // Generic data-src
        "//img[contains(@class, 'product-image') or contains(@class, 'main-image') or contains(@class, 'item-image')]/@src", // Generic src
        "//div[contains(@class, 'media-viewer-image')]//img/@src", // Generic media viewer
        "//div[@id='product-gallery']//img/@src", // Generic gallery
        "//picture/source[contains(@media, 'min-width: 1024px') or @type='image/webp']/@srcset", // Generic picture srcset
        "//picture/img/@src", // Generic picture img
        "//img[not(contains(@src, 'data:image')) and not(contains(@src, 'svg')) and not(contains(@src, 'logo')) and not(contains(@src, 'banner')) and string-length(@src) > 10]", // Generic image filter
    ];

    $stock_xpaths = [
        "//p[@data-testid='stock-label']//b",    // Tokopedia specific
        "//p[@data-testid='stock-label']",       // Tokopedia specific
        "//div[@data-testid='lblPDPDetailProductStock']//span", // Tokopedia
        "//div[contains(@class, 'pip-product-availability__quantity')]/span", // IKEA quantity
        "//div[contains(@class, 'pip-product-availability__text')]", // IKEA availability text
        "//div[contains(@class, 'flex flex-column')]//div[contains(text(), 'Stok')]/following-sibling::div", // Generic stock label
        "//div[contains(@class, 'shopee-product-quantity__stock')]", // Shopee stock
        "//span[contains(@class, 'stock-value')]",       // Generic stock value
        "//span[contains(@class, 'product-status') and contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'in stock')]", // In stock status
        "//span[contains(@class, 'stock-qty')]",         // Stock quantity
        "//div[contains(@class, 'product-availability')]/span", // Availability span
        "//p[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'stok')]/span", // Stok p tag
        "//span[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'tersedia')]", // Tersedia span
        "//div[contains(@class, 'quantity-available')]", // Quantity available div
        "//*[contains(text(), 'Stok')]/following-sibling::*",  // Fallback for "Stok"
        "//*[contains(text(), 'Stock')]/following-sibling::*",  // Fallback for "Stock"
        "//div[contains(text(), 'tersedia')]",  // Fallback for "tersedia"
        "//span[contains(text(), 'in stock')]",  // Fallback for "in stock"
        "//*[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'stok')]", // Broader "stok"
        "//*[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'stock')]", // Broader "stock"
    ];

    /**
     * Helper function to extract content from XPath.
     * Handles attributes, elements, and content tags.
     */
    function extractContent($xpath_obj, $xpaths, $dom) {
        foreach ($xpaths as $xp) {
            $node_list = $xpath_obj->query($xp);
            if ($node_list->length > 0) {
                $node = $node_list->item(0);
                $value = '';

                if ($node instanceof DOMAttr) {
                    $value = $node->nodeValue;
                } elseif ($node instanceof DOMElement) {
                    if ($node->hasAttribute('content')) {
                        $value = $node->getAttribute('content');
                    } elseif ($node->hasAttribute('data-price')) { // For price
                        $value = $node->getAttribute('data-price');
                    } elseif ($node->hasAttribute('data-src')) { // For image
                        $value = $node->getAttribute('data-src');
                    } elseif ($node->hasAttribute('src')) { // For image
                        $value = $node->getAttribute('src');
                    } elseif ($node->hasAttribute('href')) { // For image (link preload)
                        $value = $node->getAttribute('href');
                    } elseif ($node->hasAttribute('srcset')) { // For image
                        $value = $node->getAttribute('srcset');
                        // For srcset, take the first URL
                        $urls = explode(',', $value);
                        // Find the first URL that is not empty
                        $best_url = '';
                        foreach($urls as $u_str) {
                            $parts = explode(' ', trim($u_str));
                            $url_candidate = $parts[0];
                            if(filter_var($url_candidate, FILTER_VALIDATE_URL) || (substr($url_candidate, 0, 1) === '/' && substr($url_candidate, 0, 2) !== '//')) {
                                $best_url = $url_candidate;
                                break;
                            }
                        }
                        $value = $best_url;
                    } else {
                        $value = $node->nodeValue;
                    }
                }

                $value = trim($value);
                if (!empty($value) && strtolower($value) !== 'null' && strtolower($value) !== 'undefined') {
                    error_log("DEBUG: Ditemukan dengan XPath '$xp': " . substr($value, 0, 100)); // Log 100 karakter pertama
                    return $value;
                }
            }
        }
        return '';
    }

    // --- Ekstraksi Judul Produk ---
    $scraped_product_name = extractContent($xpath, $title_xpaths, $dom);
    if (empty($scraped_product_name) || strtolower($scraped_product_name) == 'null' || strtolower($scraped_product_name) == 'undefined') {
        $scraped_product_name = "Produk dari " . parse_url($link_scraping, PHP_URL_HOST);
        $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Nama produk tidak terdeteksi secara spesifik, menggunakan nama generik.";
    }


    // --- Ekstraksi Harga Produk ---
    $price_text_raw = extractContent($xpath, $price_xpaths, $dom);
    if (!empty($price_text_raw)) {
        $cleanedPrice = trim($price_text_raw);
        $original_cleanedPrice = $cleanedPrice; // Simpan untuk fallback

        // Menghilangkan semua karakter non-digit, koma, dan titik
        $cleanedPrice = preg_replace('/[^0-9,.]/', '', $cleanedPrice);

        // Heuristik untuk menentukan separator desimal
        $has_comma = strpos($cleanedPrice, ',');
        $has_dot = strpos($cleanedPrice, '.');

        if ($has_comma !== false && $has_dot !== false) {
            // Jika koma muncul sebelum titik, kemungkinan koma adalah ribuan, titik adalah desimal
            if ($has_comma < $has_dot) {
                $cleanedPrice = str_replace(',', '', $cleanedPrice); // Hapus koma ribuan
            } else { // Titik sebelum koma, kemungkinan titik adalah ribuan, koma adalah desimal
                $cleanedPrice = str_replace('.', '', $cleanedPrice); // Hapus titik ribuan
                $cleanedPrice = str_replace(',', '.', $cleanedPrice); // Ubah koma desimal ke titik
            }
        } elseif ($has_comma !== false) {
            // Hanya koma, periksa apakah itu desimal (2 digit setelah koma)
            $parts = explode(',', $cleanedPrice);
            if (count($parts) > 1 && strlen(end($parts)) <= 2) {
                $cleanedPrice = str_replace(',', '.', $cleanedPrice); // Koma adalah desimal
            } else {
                $cleanedPrice = str_replace(',', '', $cleanedPrice); // Koma adalah ribuan
            }
        } elseif ($has_dot !== false) {
            // Hanya titik, periksa apakah itu desimal (2 digit setelah titik)
            $parts = explode('.', $cleanedPrice);
            if (count($parts) > 1 && strlen(end($parts)) <= 2) {
                // Titik adalah desimal, biarkan
            } else {
                $cleanedPrice = str_replace('.', '', $cleanedPrice); // Titik adalah ribuan
            }
        }

        $scraped_product_price = (float)$cleanedPrice;

        if (!is_numeric($scraped_product_price) || $scraped_product_price == 0) {
            error_log("DEBUG: Harga masih 0 atau tidak valid setelah pembersihan kompleks, mencoba regex sederhana.");
            preg_match_all('/\d+/', $original_cleanedPrice, $matches); // Ambil semua angka
            if (!empty($matches[0])) {
                // Gabungkan semua angka untuk mendapatkan nilai potensial
                $temp_num = implode('', $matches[0]);
                $scraped_product_price = (float)$temp_num;
                error_log("DEBUG: Fallback harga (regex sederhana): " . $scraped_product_price);
            } else {
                error_log("DEBUG: Fallback regex sederhana juga gagal. Harga diset ke 0.");
                $scraped_product_price = 0;
            }
        }
    } else {
        error_log("DEBUG: Harga mentah tidak ditemukan sama sekali.");
        $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Harga produk tidak terdeteksi.";
    }


    // --- Ekstraksi Gambar Produk ---
    $scraped_product_image = extractContent($xpath, $image_xpaths, $dom);

    // Pastikan URL gambar adalah absolut setelah semua upaya ekstraksi
    if (!empty($scraped_product_image)) {
        $original_image_url = $scraped_product_image;
        if (!preg_match('/^https?:\/\//i', $scraped_product_image)) {
            $parsed_link = parse_url($link_scraping);
            $base_scheme = $parsed_link['scheme'] ?? 'http';
            $base_host = $parsed_link['host'] ?? '';

            if (substr($scraped_product_image, 0, 2) === '//') {
                $scraped_product_image = $base_scheme . ':' . $scraped_product_image;
            } elseif (substr($scraped_product_image, 0, 1) === '/') {
                $scraped_product_image = $base_scheme . '://' . $base_host . $scraped_product_image;
            } else {
                // Handle relative paths correctly, even if it's like "images/product.jpg"
                $path = $parsed_link['path'] ?? '/';
                $last_slash_pos = strrpos($path, '/');
                $base_path = ($last_slash_pos === false) ? '/' : substr($path, 0, $last_slash_pos + 1);
                $scraped_product_image = rtrim($base_scheme . '://' . $base_host . $base_path, '/') . '/' . ltrim($scraped_product_image, './');
            }
        }
        error_log("DEBUG: URL gambar asli: " . $original_image_url . ", setelah absolut: " . $scraped_product_image);
    } else {
        error_log("DEBUG: URL gambar tidak ditemukan sama sekali.");
        $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "URL gambar produk tidak terdeteksi.";
    }

    // --- Ekstraksi Stok Produk ---
    $scraped_product_stock_text = extractContent($xpath, $stock_xpaths, $dom);
    $scraped_product_stock_text_lower = strtolower($scraped_product_stock_text);

    if (!empty($scraped_product_stock_text)) {
        preg_match('/\d+/', $scraped_product_stock_text, $matches);
        if (!empty($matches[0])) {
            $scraped_product_stock = (int)$matches[0];
            // Jika terdeteksi angka kecil TAPI ada indikasi habis, set ke 0
            if ($scraped_product_stock < 5 &&
                (strpos($scraped_product_stock_text_lower, 'habis') !== false ||
                strpos($scraped_product_stock_text_lower, 'out of stock') !== false ||
                strpos($scraped_product_stock_text_lower, 'tidak tersedia') !== false ||
                strpos($scraped_product_stock_text_lower, 'sold out') !== false ||
                strpos($scraped_product_stock_text_lower, 'unavailable') !== false ||
                strpos($scraped_product_stock_text_lower, 'kosong') !== false)) {
                $scraped_product_stock = 0;
                $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Stok terdeteksi " . (int)$matches[0] . " tapi ada indikasi habis. Diset ke 0.";
            }
        } else {
            // Tidak ada angka, hanya teks status
            if (strpos($scraped_product_stock_text_lower, 'tersedia') !== false ||
                strpos($scraped_product_stock_text_lower, 'in stock') !== false ||
                strpos($scraped_product_stock_text_lower, 'available') !== false ||
                strpos($scraped_product_stock_text_lower, 'ready') !== false) {
                $scraped_product_stock = 999;
                $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Stok produk terdeteksi tersedia tanpa angka, menggunakan stok default tinggi (999).";
            } elseif (strpos($scraped_product_stock_text_lower, 'habis') !== false ||
                      strpos($scraped_product_stock_text_lower, 'out of stock') !== false ||
                      strpos($scraped_product_stock_text_lower, 'tidak tersedia') !== false ||
                      strpos($scraped_product_stock_text_lower, 'sold out') !== false ||
                      strpos($scraped_product_stock_text_lower, 'unavailable') !== false ||
                      strpos($scraped_product_stock_text_lower, 'kosong') !== false) {
                $scraped_product_stock = 0;
                $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Stok produk terdeteksi habis, diset ke 0.";
            } else {
                $scraped_product_stock = 50; // Default moderat jika tidak ada indikasi
                $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Stok produk tidak dapat ditentukan secara spesifik dari teks, menggunakan stok default (50).";
            }
        }
    } else {
        $scraped_product_stock = 50; // Default moderat jika elemen stok tidak ditemukan
        $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Elemen stok tidak ditemukan sama sekali, menggunakan stok default (50).";
    }

    if ($scraped_product_stock < 0) {
        $scraped_product_stock = 0;
    }
    error_log("DEBUG: Stok akhir: " . $scraped_product_stock);


    // --- LOGIKA PENENTUAN KATEGORI ---
    $url_path_lower = strtolower(parse_url($link_scraping, PHP_URL_PATH));
    $product_name_lower = strtolower($scraped_product_name);

    $general_category_keywords = [
        'kasur'           => 'Kasur',    'bed'             => 'Kasur',    'matras' => 'Kasur',
        'divan'           => 'Divan',
        'ranjang'         => 'Ranjang',  'bed frame'       => 'Ranjang',
        'lemari pakaian'  => 'Almari',   'almari pakaian'  => 'Almari', 'wardrobe' => 'Almari', 'lemari baju' => 'Almari',
        'lemari'          => 'Almari',   'almari'          => 'Almari', 'cabinet' => 'Almari', 'locker' => 'Almari',
        'sofa'            => 'Sofa',     'kursi tamu'      => 'Sofa',    'couch'   => 'Sofa',
        'kursi'           => 'Kursi',    'chair'           => 'Kursi',   'bangku'  => 'Kursi',
        'meja makan'      => 'Meja',     'dining table'    => 'Meja',
        'meja'            => 'Meja',     'table'           => 'Meja',    'desk'    => 'Meja',
        'rak buku'        => 'Rak',      'bookshelf'       => 'Rak',
        'rak'             => 'Rak',      'shelf'           => 'Rak',     'storage' => 'Rak',
        'buffet'          => 'Buffet',   'credenza'        => 'Buffet',
        'nakas'           => 'Nakas',    'nightstand'      => 'Nakas',   'meja samping' => 'Nakas',
        'kitchen set'     => 'Dapur',    'dapur'           => 'Dapur',   'kitchen' => 'Dapur',
    ];

    $found_category_id = null;

    // Urutkan keyword dari yang terpanjang agar pencocokan lebih spesifik didahulukan
    uksort($general_category_keywords, function($a, $b) {
        return strlen($b) - strlen($a);
    });

    foreach ($general_category_keywords as $keyword => $category_name_in_db) {
        if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/i', $product_name_lower) ||
            preg_match('/\b' . preg_quote($keyword, '/') . '\b/i', $url_path_lower)) {
            if (isset($active_categories[strtolower($category_name_in_db)])) {
                $found_category_id = $active_categories[strtolower($category_name_in_db)];
                error_log("DEBUG: Kategori terdeteksi otomatis: " . $category_name_in_db . " (ID: " . $found_category_id . ") dari keyword: " . $keyword);
                break;
            }
        }
    }

    if (is_null($found_category_id)) {
        $kategori_terdeteksi_id = $default_kategori_id;
        $default_kat_name = array_search($default_kategori_id, $active_categories) ?: 'ID: ' . $default_kategori_id;
        $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Kategori tidak dapat ditentukan secara otomatis. Menggunakan kategori default (" . $default_kat_name . ").";
    } else {
        $kategori_terdeteksi_id = $found_category_id;
    }
    error_log("DEBUG: Kategori akhir yang digunakan: " . (array_search($kategori_terdeteksi_id, $active_categories) ?: 'ID: ' . $kategori_terdeteksi_id));


    // --- Simpan Data ke Database ---
    $barang_kode = "SCR-" . substr(md5(uniqid(rand(), true)), 0, 8);
    $barang_nama = $scraped_product_name;
    // Harga beli biasanya lebih rendah dari harga jual
    $barang_harga_beli = round($scraped_product_price * 0.7); // Menggunakan 70% sebagai harga beli
    if ($barang_harga_beli == 0 && $scraped_product_price > 0) {
        $barang_harga_beli = 1; // Minimal 1 jika harga jual ada tapi harga beli 0
    }
    $barang_harga_jual = round($scraped_product_price);
    $barang_stok = $scraped_product_stock;
    $barang_status = 1; // Aktif secara default
    $barang_kategori = $kategori_terdeteksi_id;
    $barang_gambar = "";

    error_log("DEBUG: Data siap disimpan ke DB - Kode: " . $barang_kode . ", Nama: " . $barang_nama . ", Kategori: " . $barang_kategori . ", Harga Beli: " . $barang_harga_beli . ", Harga Jual: " . $barang_harga_jual . ", Stok: " . $barang_stok . ", Gambar URL: " . $scraped_product_image);


    // Download dan simpan gambar jika ada dan URL-nya valid
    if (!empty($scraped_product_image) && filter_var($scraped_product_image, FILTER_VALIDATE_URL)) {
        $image_extension = pathinfo(parse_url($scraped_product_image, PHP_URL_PATH), PATHINFO_EXTENSION);
        // Fallback jika ekstensi tidak jelas dari URL
        if (empty($image_extension) || !in_array(strtolower($image_extension), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'])) {
            // Coba deteksi Content-Type dari header
            $headers_img_check = @get_headers($scraped_product_image, 1);
            if ($headers_img_check && isset($headers_img_check['Content-Type'])) {
                $content_type = is_array($headers_img_check['Content-Type']) ? (is_array($headers_img_check['Content-Type']) ? end($headers_img_check['Content-Type']) : $headers_img_check['Content-Type']) : $headers_img_check['Content-Type'];
                if (strpos($content_type, 'image/jpeg') !== false) $image_extension = 'jpg';
                elseif (strpos($content_type, 'image/png') !== false) $image_extension = 'png';
                elseif (strpos($content_type, 'image/gif') !== false) $image_extension = 'gif';
                elseif (strpos($content_type, 'image/webp') !== false) $image_extension = 'webp';
                elseif (strpos($content_type, 'image/avif') !== false) $image_extension = 'avif';
                elseif (strpos($content_type, 'image/svg') !== false) $image_extension = 'svg';
                else $image_extension = 'jpg'; // Default ke jpg jika tidak dikenali
            } else {
                 $image_extension = 'jpg'; // Default ke jpg jika gagal dapat header
            }
        } else {
             // Pastikan ekstensi yang didapat valid dan tidak terlalu panjang
            $image_extension = strtolower($image_extension);
            if(strlen($image_extension) > 5 || !preg_match('/^[a-z0-9]+$/', $image_extension)) {
                $image_extension = 'jpg'; // Fallback jika ekstensi aneh
            }
        }


        $image_filename = uniqid('img_') . '.' . $image_extension;
        $image_path = "../uploads/" . $image_filename;

        $img_ch = curl_init($scraped_product_image);
        curl_setopt($img_ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($img_ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($img_ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($img_ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($img_ch, CURLOPT_USERAGENT, $user_agents[array_rand($user_agents)]);
        curl_setopt($img_ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($img_ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($img_ch, CURLOPT_REFERER, $link_scraping);
        curl_setopt($img_ch, CURLOPT_HTTPHEADER, [
            'Accept: image/webp,image/apng,image/*,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.9,id;q=0.8',
            'Connection: keep-alive',
        ]);
        $image_data = curl_exec($img_ch);
        $img_http_code = curl_getinfo($img_ch, CURLINFO_HTTP_CODE);
        $img_curl_error = curl_error($img_ch);
        curl_close($img_ch);

        if ($image_data !== FALSE && $img_http_code == 200 && !empty($image_data)) {
            // Periksa juga apakah itu gambar yang valid berdasarkan magic number
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime_type = $finfo->buffer($image_data);
            if (strpos($mime_type, 'image/') === 0) { // Pastikan ini benar-benar file gambar
                if (file_put_contents($image_path, $image_data)) {
                    $barang_gambar = $image_filename;
                    error_log("DEBUG: Gambar berhasil disimpan sebagai: " . $barang_gambar);
                } else {
                    $file_put_error = error_get_last()['message'] ?? 'Unknown file_put_contents error';
                    error_log("Gagal menyimpan gambar ke: " . $image_path . " Error: " . $file_put_error);
                    $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Gagal menyimpan gambar produk (" . $file_put_error . ").";
                }
            } else {
                error_log("DEBUG: Data yang didownload bukan gambar (MIME: " . $mime_type . "). URL: " . $scraped_product_image);
                $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "URL gambar mengarah ke non-gambar. Gambar tidak disimpan.";
            }
        } else {
            error_log("Gagal mendownload gambar dari: " . $scraped_product_image . " HTTP: " . $img_http_code . " Error: " . $img_curl_error . " (Data empty: " . (empty($image_data) ? 'YES' : 'NO') . ")");
            $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "Gagal mendownload gambar produk. " . (!empty($img_curl_error) ? "(" . $img_curl_error . ")" : "") ;
        }
    } else {
        error_log("DEBUG: URL gambar tidak valid atau kosong: " . $scraped_product_image);
        $_SESSION['warning'] = (isset($_SESSION['warning']) ? $_SESSION['warning'] . " " : "") . "URL gambar tidak valid, kosong, atau tidak ditemukan. " . (!empty($scraped_product_image) ? "URL: " . $scraped_product_image : "");
    }

    $stmt = $conn->prepare("INSERT INTO barang (barang_kode, barang_nama, barang_kategori, barang_harga_beli, barang_harga_jual, barang_stok, barang_status, barang_gambar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt === false) {
        $_SESSION['error'] = "Gagal menyiapkan query: " . $conn->error;
        header("Location: produk.php");
        exit;
    }

    $stmt->bind_param("ssiiddis", $barang_kode, $barang_nama, $barang_kategori, $barang_harga_beli, $barang_harga_jual, $barang_stok, $barang_status, $barang_gambar);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Produk '" . htmlspecialchars($barang_nama) . "' berhasil di-scrape!";
        if (isset($_SESSION['warning']) && !empty($_SESSION['warning'])) {
            $_SESSION['success'] .= "<br>" . $_SESSION['warning'];
            unset($_SESSION['warning']); // Hapus warning setelah ditambahkan ke success
        }
    } else {
        $_SESSION['error'] = "Gagal menyimpan produk hasil scraping: " . $stmt->error . " (Kode Kategori: " . $barang_kategori . ")";
    }
    $stmt->close();

    header("Location: produk.php");
    exit;

} else {
    header("Location: produk.php");
    exit;
}