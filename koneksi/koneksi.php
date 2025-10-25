<?php
$host = 'localhost'; 
$user = 'root';      
$pass = '';          
$db   = 'stokku';    

$conn = new mysqli($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Atur timezone PHP ke WIB
date_default_timezone_set("Asia/Jakarta");

// Paksa timezone MySQL ke WIB
mysqli_query($conn, "SET time_zone = '+07:00'");
?>