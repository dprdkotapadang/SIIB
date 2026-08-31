<?php
session_start();
require_once "koneksi.php";

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";

// Pastikan tabel pengguna tersedia.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('atasan','karyawan') NOT NULL DEFAULT 'karyawan',
    jabatan VARCHAR(150) DEFAULT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$stmt = mysqli_prepare($conn, "SELECT id, nama, username, password, role, jabatan FROM pengguna WHERE username = ? AND aktif = 1 LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($user && password_verify($password, $user["password"])) {
    session_regenerate_id(true);
    $_SESSION["login"] = true;
    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["username"] = $user["username"];
    $_SESSION["nama"] = $user["nama"];
    $_SESSION["role"] = $user["role"];
    $_SESSION["jabatan"] = $user["jabatan"] ?? "";
    header("Location: index.php?page=dashboard");
    exit;
}

header("Location: login.php?error=true");
exit;
?>
