<?php
session_start();
$_SESSION['logout_message'] = "Anda Telah Berhasil Log Out";
header("Location: login.php");
exit;
?>
