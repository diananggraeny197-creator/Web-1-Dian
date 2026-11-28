CREATE TABLE IF NOT EXISTS konfigurasi_toko (
    id_konfigurasi TINYINT PRIMARY KEY,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL
);

INSERT IGNORE INTO konfigurasi_toko (id_konfigurasi, latitude, longitude) VALUES
(1, -6.90182705, 109.65935817);
