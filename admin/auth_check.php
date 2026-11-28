<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_admin'])) {
    header('Location: login.php');
    exit;
}