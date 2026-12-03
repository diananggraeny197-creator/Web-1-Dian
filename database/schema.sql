-- ============================================================
-- E-Grocery Database Setup (Versi Pemula)
-- Pilih database target di phpMyAdmin sebelum mengimpor file ini.
-- CLI lokal: mysql -u root e_grocery < database/schema.sql
-- ============================================================

-- ---------- tabel admin ----------
CREATE TABLE admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- tabel pelanggan ----------
CREATE TABLE pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    alamat TEXT NOT NULL,
    latitude DECIMAL(10, 8) DEFAULT NULL,
    longitude DECIMAL(11, 8) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- tabel produk ----------
CREATE TABLE produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    nama_produk VARCHAR(100) NOT NULL,
    kategori ENUM('Beras','Minyak','Gula','Telur','Roti','Mie','Kecap','Snack','Lainnya') NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- tabel pesanan ----------
CREATE TABLE pesanan (
    id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    total INT NOT NULL,
    ongkir INT NOT NULL DEFAULT 0,
    jarak_km DECIMAL(6, 2) DEFAULT NULL,
    latitude_pengiriman DECIMAL(10, 8) DEFAULT NULL,
    longitude_pengiriman DECIMAL(11, 8) DEFAULT NULL,
    metode_pembayaran ENUM('COD','Transfer') NOT NULL,
    bukti_transfer VARCHAR(255),
    status_pesanan ENUM('Menunggu','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu',
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- tabel detail_pesanan ----------
CREATE TABLE detail_pesanan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL,
    harga INT NOT NULL,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- tabel pesan (chat) ----------
CREATE TABLE pesan (
    id_pesan INT AUTO_INCREMENT PRIMARY KEY,
    id_pesanan INT NOT NULL,
    pengirim ENUM('pelanggan','admin') NOT NULL,
    isi TEXT NOT NULL,
    dibaca TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- lokasi toko ----------
CREATE TABLE konfigurasi_toko (
    id_konfigurasi TINYINT PRIMARY KEY,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- data awal ----------
INSERT INTO konfigurasi_toko (id_konfigurasi, latitude, longitude) VALUES
(1, -6.90182705, 109.65935817);

-- Produk contoh (tanpa gambar; admin bisa upload lewat CRUD)
INSERT INTO produk (nama_produk, kategori, harga, stok, gambar) VALUES
('Beras Premium 5kg',   'Beras',   75000, 50, NULL),
('Beras Medium 5kg',    'Beras',   60000, 30, NULL),
('Minyak Goreng 1L',    'Minyak',  18000, 40, NULL),
('Minyak Goreng 2L',    'Minyak',  35000, 25, NULL),
('Gula Pasir 1kg',      'Gula',    17000, 60, NULL),
('Telur Ayam 1kg',      'Telur',   28000, 45, NULL),
('Mie Instan 1 Dus',    'Mie',     120000, 20, NULL),
('Kecap Manis 600ml',   'Kecap',   16000, 35, NULL),
('Snack Keripik 200g',  'Snack',   12000, 30, NULL),
('Roti Tawar',          'Roti',    13000, 15, NULL),
('Banana Milk Bites',   'Snack',   12000, 25, NULL);
