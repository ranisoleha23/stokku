<?php
// Pastikan skrip hanya memproses permintaan POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Anda masih bisa mengambil data jika ingin melakukan validasi sisi server
    // meskipun Anda tidak akan menyimpannya atau mengirimkannya.
    $nama = htmlspecialchars(trim($_POST['nama'] ?? ''));
    $email = htmlspecialchars(trim($_POST['email'] ?? ''));
    $pesan = htmlspecialchars(trim($_POST['pesan'] ?? ''));

    // Opsional: Lakukan validasi dasar jika diperlukan
    // Ini memastikan bahwa semua field telah diisi sebelum memberikan pesan sukses
    $errors = [];
    if (empty($nama)) {
        $errors[] = "Nama lengkap harus diisi.";
    }
    if (empty($email)) {
        $errors[] = "Email harus diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    if (empty($pesan)) {
        $errors[] = "Pesan harus diisi.";
    }

    if (!empty($errors)) {
        $errorMessage = implode("<br>", $errors);
        header("Location: index#kontak?status=error&message=" . urlencode($errorMessage));
        exit;
    }

    // --- BAGIAN INI DIHAPUS (Tidak ada pengiriman email atau penyimpanan data) ---

    // Langsung redirect kembali ke halaman utama dengan pesan sukses
    // karena kita tidak melakukan tindakan backend (pengiriman email/penyimpanan)
    header("Location: index#kontak?status=success&message=" . urlencode("Pesan Anda telah terkirim (tanpa disimpan/diemail). Terima kasih!"));
    exit;

} else {
    // Jika ada yang mencoba mengakses process_contact.php secara langsung
    header("Location: index#kontak");
    exit;
}
?>