<?php
require_once __DIR__ . '/../includes/cli_only.php';
require_once __DIR__ . '/../config/koneksi.php';

$username = trim((string)getenv('EGROCERY_ADMIN_USERNAME'));
$password = (string)getenv('EGROCERY_ADMIN_PASSWORD');

if ($username === '' || strlen($username) > 50 || strlen($password) < 12) {
    fwrite(STDERR, "Set EGROCERY_ADMIN_USERNAME (maks. 50 karakter) dan EGROCERY_ADMIN_PASSWORD (minimal 12 karakter).\n");
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO admin (username, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password)');
$stmt->bind_param('ss', $username, $passwordHash);
$stmt->execute();

fwrite(STDOUT, "Akun admin berhasil dibuat atau password-nya diperbarui.\n");
