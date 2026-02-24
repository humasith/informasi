<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_info_masjid";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set Timezone (Sesuaikan dengan lokasi Anda)
date_default_timezone_set('Asia/Makassar');
?>