<?php
function getStoreLocation($conn)
{
    $result = $conn->query('SELECT latitude, longitude FROM konfigurasi_toko WHERE id_konfigurasi = 1');
    if (!$result) {
        throw new RuntimeException('Gagal membaca lokasi toko: ' . $conn->error);
    }

    $location = $result->fetch_assoc();
    if (
        !$location ||
        !is_numeric($location['latitude']) ||
        !is_numeric($location['longitude']) ||
        (float)$location['latitude'] < -90 ||
        (float)$location['latitude'] > 90 ||
        (float)$location['longitude'] < -180 ||
        (float)$location['longitude'] > 180
    ) {
        throw new RuntimeException('Lokasi toko belum tersedia atau tidak valid. Jalankan migrasi database lokasi toko.');
    }

    return [
        'latitude' => (float)$location['latitude'],
        'longitude' => (float)$location['longitude']
    ];
}
