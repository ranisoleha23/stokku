<?php
include "koneksi/koneksi.php";
include "auth.php";

check_access(['admin']);

if (isset($_POST['scrape'])) {
    $url = trim($_POST['link_scraping']);
    $kategori = $_POST['kategori_tujuan'];

    if (empty($url) || empty($kategori)) {
        echo "<script>alert('Link dan kategori wajib diisi!');window.location='produk';</script>";
        exit;
    }

    // Ambil HTML dari URL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0");
    $html = curl_exec($ch);
    curl_close($ch);

    file_put_contents("debug_scrape.html", $html);

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    function extractContent($xpath_obj, $xpaths, $dom) {
        foreach ($xpaths as $xp) {
            $node_list = $xpath_obj->query($xp);
            if ($node_list->length > 0) {
                $node = $node_list->item(0);
                $value = '';
                if ($node instanceof DOMElement) {
                    $value = $node->textContent;
                } else {
                    $value = $node->nodeValue;
                }
                $value = trim($value);
                if (!empty($value)) return $value;
            }
        }
        return '';
    }

    // XPATH kemungkinan
    $nama_xpaths = [
        "//h1[@data-testid='lblPDPDetailProductName']",
        "//h1[@class='product-title']",
        "//span[@class='title']",
        "//title"
    ];

    $harga_xpaths = [
        "//div[@data-testid='lblPDPDetailProductPrice']",
        "//span[contains(@class,'price')]",
        "//div[contains(@class,'product-price')]"
    ];

    $gambar_xpaths = [
        "//img[@data-testid='PDPMainImage']",
        "//img[contains(@class,'product-image')]",
        "//meta[@property='og:image']/@content",
        "//img[contains(@src,'jpg') or contains(@src,'png')]"
    ];

    $stock_xpaths = [
        "//p[@data-testid='stock-label']//b",
        "//p[@data-testid='stock-label']",
        "//span[contains(@class,'available-stock')]",
        "//div[contains(text(),'Tersisa')]",
        "//p[contains(text(),'Stok')]",
        "//span[contains(text(),'Stok')]",
        "//div[contains(text(),'tersedia')]",
        "//p[contains(text(),'tersedia')]"
    ];

    // Ekstrak konten
    $scraped_product_name = extractContent($xpath, $nama_xpaths, $dom);
    $scraped_product_price = extractContent($xpath, $harga_xpaths, $dom);
    $scraped_product_image = extractContent($xpath, $gambar_xpaths, $dom);
    $scraped_product_stock_text = extractContent($xpath, $stock_xpaths, $dom);

    // Bersihkan harga
    $harga_angka = preg_replace('/[^\d]/', '', $scraped_product_price);
    $harga_jual = !empty($harga_angka) ? intval($harga_angka) : 0;

    // Tentukan harga beli sedikit lebih rendah dari harga jual
    if ($harga_jual > 0) {
        // Kurangi antara 5% sampai 15% secara acak
        $persen = rand(10, 20);
        $harga_beli = $harga_jual - ($harga_jual * ($persen / 100));
        $harga_beli = intval($harga_beli);
    } else {
        $harga_beli = 0;
    }

    // Bersihkan stok
    $scraped_product_stock = 0;
    if (!empty($scraped_product_stock_text)) {
        if (preg_match('/\d+/', $scraped_product_stock_text, $matches)) {
            $scraped_product_stock = intval($matches[0]);
        }
    }

    if (empty($scraped_product_stock)) {
        $scraped_product_stock = 0;
    }

    // Simpan gambar lokal
    $gambar_nama_file = '';
    if (!empty($scraped_product_image)) {
        $gambar_nama_file = time() . '.jpg';
        $gambar_data = @file_get_contents($scraped_product_image);
        if ($gambar_data) {
            file_put_contents("uploads/" . $gambar_nama_file, $gambar_data);
        } else {
            $gambar_nama_file = '';
        }
    }

    // Simpan ke database
    if (!empty($scraped_product_name)) {
        $kode = strtoupper(substr(md5(time()), 0, 6));
        $stmt = $conn->prepare("INSERT INTO barang 
            (barang_kode, barang_nama, barang_kategori, barang_harga_beli, barang_harga_jual, barang_stok, barang_gambar, barang_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("ssiiiss",
            $kode,
            $scraped_product_name,
            $kategori,
            $harga_beli,
            $harga_jual,
            $scraped_product_stock,
            $gambar_nama_file
        );
        $stmt->execute();

        echo "<script>alert('Produk berhasil di-scrape dan disimpan!');window.location='produk';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal scrape! Periksa URL atau struktur halaman.');window.location='produk';</script>";
        exit;
    }
} else {
    header("Location: produk");
    exit;
}
?>
