<?php
$host = "localhost";
$user = "root";
$pass = ""; // Şifresiz
$db   = "stok_takip";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    die("Bağlantı hatası: " . $conn->connect_error);
}

// SORUNU ÇÖZEN KRİTİK SATIR:
$conn->set_charset("utf8mb4");

// Opsiyonel: Veritabanı seviyesinde karakter setini zorla
$conn->query("SET NAMES 'utf8mb4'");
$conn->query("SET CHARACTER SET utf8mb4");
$conn->query("SET COLLATION_CONNECTION = 'utf8mb4_turkish_ci'");
?>