<?php
// =============================================
// KONEKSI DATABASE ATMAFESS
// =============================================

$host = "localhost";
$user = "root";
$pass = "";
$db   = "atmafess";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    error_log("Koneksi database gagal: " . mysqli_connect_error());
    die("Maaf, terjadi gangguan pada server. Silakan coba beberapa saat lagi.");
}

mysqli_set_charset($conn, "utf8mb4");
?>