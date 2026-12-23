<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "muzikk";

// Veritabanı bağlantısı
try {
    $conn = mysqli_connect($servername, $username, $password, $dbname);
} catch (mysqli_sql_exception $e) {
    die("DB bağlantısı kurulamıyor.");
}

if (!$conn) {
    die("DB bağlantısı kurulamıyor.");
}

?>