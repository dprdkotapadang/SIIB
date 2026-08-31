<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "siib_kota_padang"; // Harus persis sama dengan nama database di phpMyAdmin

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}
?>