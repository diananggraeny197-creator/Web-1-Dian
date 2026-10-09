<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = 'localhost';
$user     = 'root';
$password = '';
$dbname   = 'e_grocery';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}

mysqli_set_charset($conn, 'utf8mb4');

function rupiah($angka)
{
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}