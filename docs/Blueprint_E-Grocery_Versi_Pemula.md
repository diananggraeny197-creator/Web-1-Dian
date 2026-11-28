# **BLUEPRINT WEBSITE E-GROCERY**

**Platform Toko Sembako Online dan Pesan Antar**

**Versi Pemula**

Versi 1.1 (Revisi)

Teknologi: HTML, CSS, JavaScript, PHP, MySQL

Tools: VS Code + XAMPP

## **1. Gambaran Umum**

Website E-Grocery adalah website sederhana untuk membantu pelanggan membeli kebutuhan sembako secara online. Pelanggan dapat melihat daftar produk, memilih produk, memasukkannya ke keranjang, melakukan checkout, melihat status pesanan, dan membatalkan pesanan. Admin dapat login untuk mengelola produk, stok, pesanan pelanggan, serta memverifikasi pembayaran transfer.

Versi ini diperuntukkan bagi pemula. Karena itu, modul diajarkan satu per satu dan teknologi tingkat lanjut (lihat Bagian 14) sengaja dihilangkan.

## **2. Tujuan Sistem**

- Memudahkan pelanggan melihat produk sembako.
- Memudahkan pelanggan membeli produk secara online.
- Menyediakan keranjang belanja berbasis session (tanpa login pelanggan).
- Menyediakan proses checkout sederhana yang menyimpan pesanan ke database.
- Menyediakan pembayaran COD dan Transfer (dengan upload bukti).
- Membantu pelanggan melihat dan mengecek status pesanan.
- Membantu admin mengelola produk dan stok.
- Membantu admin memproses dan memverifikasi pesanan pelanggan.

## **3. Teknologi yang Digunakan**

| **Bagian**         | **Teknologi**         |
|--------------------|----------------------|
| Editor             | VS Code              |
| Frontend           | HTML, CSS, JavaScript |
| Backend            | PHP                  |
| Database           | MySQL                |
| Server lokal       | XAMPP                |
| Pengelolaan database | phpMyAdmin           |

Alur teknologi:

### **HTML/CSS/JavaScript → PHP → MySQL**

## **4. Pengguna Sistem**

### **4.1 Pelanggan**

- Melihat daftar produk.
- Melihat detail produk.
- Menambahkan produk ke keranjang.
- Mengubah jumlah barang dan menghapus dari keranjang.
- Checkout (mengisi data diri + alamat + metode pembayaran).
- Upload bukti transfer (khusus metode Transfer).
- Melihat daftar pesanan dan statusnya (sesuai session checkout).
- Melihat detail (isi) pesanan.
- Membatalkan pesanan selama status masih **Menunggu**.

Catatan: Pelanggan **tidak perlu registrasi/login** beserta. Identitas pelanggan diambil dari data yang diisi saat checkout lalu disimpan ke session PHP.

### **4.2 Admin**

- Login dan logout.
- Melihat produk.
- Menambah, mengubah, menghapus produk, serta mengatur stok (CRUD).
- Melihat daftar pesanan.
- Melihat isi pesanan dan bukti transfer.
- Memverifikasi pembayaran.
- Mengubah status pesanan: Menunggu → Diproses → Dikirim → Selesai.
- Membatalkan pesanan.

## **5. Struktur Halaman Website**

### **5.1 Halaman Pelanggan**

| **Halaman**      | **Nama File**       | **Fungsi**                                                       |
|------------------|---------------------|------------------------------------------------------------------|
| Beranda          | index.php           | Menampilkan nama toko, navigasi, banner, dan produk.             |
| Daftar Produk    | produk.php          | Menampilkan seluruh produk sembako.                              |
| Detail Produk    | detail_produk.php   | Menampilkan informasi produk dan pilihan jumlah yang dibeli.     |
| Keranjang        | keranjang.php       | Menampilkan produk terpilih, jumlah, subtotal, dan total (session). |
| Checkout         | checkout.php        | Mengisi data pelanggan, alamat, metode pembayaran, dan upload bukti transfer. |
| Pesanan          | pesanan.php         | Menampilkan daftar pesanan dan statusnya sesuai session.         |
| Detail Pesanan   | detail_pesanan.php  | Menampilkan isi item dari satu pesanan tertentu.                 |

### **5.2 Halaman Admin**

| **Halaman**      | **Nama File**          | **Fungsi**                                                       |
|------------------|------------------------|------------------------------------------------------------------|
| Login            | admin/login.php        | Halaman masuk admin (username + password).                       |
| Logout           | admin/logout.php       | Menghapus session admin lalu kembali ke login.                   |
| Dashboard        | admin/index.php        | Menampilkan ringkasan jumlah produk dan pesanan.                 |
| Kelola Produk    | admin/produk.php       | Menampilkan daftar produk dan fitur CRUD + atur stok.            |
| Tambah Produk    | admin/tambah_produk.php| Menambahkan produk baru (termasuk upload gambar).                |
| Edit Produk      | admin/edit_produk.php  | Mengubah data produk dan stok.                                   |
| Hapus Produk     | admin/hapus_produk.php | Menghapus produk (dipanggil via POST + konfirmasi).              |
| Kelola Pesanan   | admin/pesanan.php      | Melihat pesanan, isi pesanan, bukti transfer, verifikasi, dan ubah status. |

## **6. Fitur Pelanggan**

### **6.1 Beranda**

Beranda menampilkan logo/nama toko, menu navigasi, banner sederhana, daftar produk (terbaru), tombol Tambah ke Keranjang, dan tombol Keranjang.

### **6.2 Daftar dan Detail Produk**

Produk menampilkan gambar, nama produk, kategori, harga, stok, dan tombol beli. Jika stok habis, tombol beli dinonaktifkan. Halaman detail menampilkan informasi produk lebih lengkap dan pilihan jumlah; jumlah dibatasi sampai stok yang tersedia.

### **6.3 Keranjang (Session)**

Keranjang disimpan di **PHP session**, bukan tabel database. Struktur tiap item keranjang:

```php
$_SESSION['keranjang'][] = [
    'id_produk' => 3,
    'nama'       => 'Beras 5kg',
    'harga'      => 75000,
    'jumlah'     => 2,
    'stok'       => 20
];
```

Halaman keranjang menampilkan produk terpilih, kolom ubah jumlah, tombol hapus, subtotal per item, dan total keseluruhan. Setiap ubah jumlah, validasikan agar `jumlah ≤ stok`.

### **6.4 Checkout**

Form checkout berisi:

- Nama pelanggan.
- Nomor HP (untuk konfirmasi pengiriman).
- Alamat lengkap.
- Metode pembayaran: **COD** atau **Transfer**.
- Jika **Transfer**: wajib upload foto bukti transfer.
- Ringkasan pesanan (daftar item + total).

Saat tombol "Buat Pesanan" ditekan, sistem melakukan hal ini **dalam satu transaksi database**:

1. Validasi semua input (nama, no_hp, alamat, metode pembayaran).
2. Validasi kembali stok untuk setiap item keranjang (`jumlah ≤ stok`).
3. Upload file bukti transfer jika metode Transfer.
4. Hitung total = Σ (jumlah × harga).
5. Insert data ke tabel `pelanggan` → ambil `id_pelanggan`.
6. Insert ke tabel `pesanan` (status awal `Menunggu`).
7. Insert setiap item ke tabel `detail_pesanan`.
8. Kurangi stok produk sebesar jumlah yang dibeli.
9. Simpan `id_pelanggan` ke session.
10. Kosongkan keranjang session.
11. Tampilkan halaman pesanan.

Karena seluruh langkah 5–8 harus berhasil semua atau tidak sama sekali, gunakan `mysqli_begin_transaction()` / `COMMIT` / `ROLLBACK`.

### **6.5 Pembayaran**

- **COD**: pesanan langsung berstatus `Menunggu`; pembayaran dilakukan saat barang dikirim.
- **Transfer**: pelanggan harus mengupload bukti transfer di checkout. Status `Menunggu` berarti "menunggu verifikasi admin". Setelah admin memverifikasi bukti, status naik ke `Diproses`.

### **6.6 Status dan Pembatalan Pesanan**

Status pesanan:

**Menunggu → Diproses → Dikirim → Selesai**

Status tambahan: **Dibatalkan** (pesanan batal).

- Pelanggan hanya dapat membatalkan pesanan yang masih berstatus **Menunggu**.
- Admin (pihak toko) dapat membatalkan pesanan kapan saja kecuali yang sudah **Selesai**.
- Saat pesanan dibatalkan, stok produk dikembalikan (stok + jumlah item).

## **7. Fitur Admin**

### **7.1 Login Admin**

Semua halaman di folder `admin/` dilindungi session. Jika admin belum login, halaman otomatis mengarahkan ke `admin/login.php`. Password disimpan sebagai hash (`password_hash`), bukan teks biasa.

### **7.2 Kelola Produk**

- **Tambah produk**: nama, kategori, harga, stok, dan upload gambar. Gambar divalidasi (jpg/jpeg/png/webp, maks. 2 MB) dan disimpan dengan nama unik di `uploads/produk/`.
- **Edit produk**: mengubah data produk dan stok.
- **Hapus produk**: hanya via POST dengan konfirmasi (bukan link GET).

### **7.3 Kelola Pesanan**

- Melihat daftar pesanan dengan info pelanggan, tanggal, total, metode, dan status.
- Melihat isi pesanan (dari `detail_pesanan`).
- Melihat bukti transfer (jika metode Transfer).
- Mengubah status: `Menunggu` → `Diproses` → `Dikirim` → `Selesai`.
- Memverifikasi pembayaran: untuk Transfer, ubah status `Menunggu` → `Diproses` berarti bukti sudah diterima.
- Membatalkan pesanan (stok otomatis dikembalikan).

## **8. Database**

Versi pemula menggunakan **lima tabel**: `admin`, `pelanggan`, `produk`, `pesanan`, dan `detail_pesanan`.

### **8.1 Tabel admin**

| **Field** | **Tipe** | **Keterangan** |
|---|---|---|
| id_admin | INT | Primary Key, AUTO_INCREMENT |
| username | VARCHAR(50) | NOT NULL, UNIQUE |
| password | VARCHAR(255) | NOT NULL, hash dari password_hash() |

### **8.2 Tabel pelanggan**

| **Field** | **Tipe** | **Keterangan** |
|---|---|---|
| id_pelanggan | INT | Primary Key, AUTO_INCREMENT |
| nama | VARCHAR(100) | NOT NULL |
| no_hp | VARCHAR(20) | NOT NULL |
| alamat | TEXT | NOT NULL |
| created_at | DATETIME | DEFAULT CURRENT_TIMESTAMP |

### **8.3 Tabel produk**

| **Field** | **Tipe** | **Keterangan** |
|---|---|---|
| id_produk | INT | Primary Key, AUTO_INCREMENT |
| nama_produk | VARCHAR(100) | NOT NULL |
| kategori | ENUM | Beras, Minyak, Gula, Telur, Roti, Mie, Kecap, Snack, Lainnya |
| harga | INT | NOT NULL |
| stok | INT | NOT NULL, DEFAULT 0 |
| gambar | VARCHAR(255) | Nama file gambar |

### **8.4 Tabel pesanan**

| **Field** | **Tipe** | **Keterangan** |
|---|---|---|
| id_pesanan | INT | Primary Key, AUTO_INCREMENT |
| id_pelanggan | INT | Foreign Key → pelanggan |
| tanggal | DATETIME | DEFAULT CURRENT_TIMESTAMP |
| total | INT | NOT NULL, total pembayaran |
| metode_pembayaran | ENUM | COD / Transfer |
| bukti_transfer | VARCHAR(255) | Nama file bukti, NULL jika COD |
| status_pesanan | ENUM | Menunggu, Diproses, Dikirim, Selesai, Dibatalkan (DEFAULT 'Menunggu') |

### **8.5 Tabel detail_pesanan**

| **Field** | **Tipe** | **Keterangan** |
|---|---|---|
| id_detail | INT | Primary Key, AUTO_INCREMENT |
| id_pesanan | INT | Foreign Key → pesanan (ON DELETE CASCADE) |
| id_produk | INT | Foreign Key → produk |
| jumlah | INT | NOT NULL |
| harga | INT | NOT NULL, harga saat dibeli |

`harga` disimpan di `detail_pesanan` agar catatan harga tidak berubah walaupun harga produk nanti diubah.

### **8.6 Contoh Skema SQL**

```sql
CREATE TABLE admin (
  id_admin INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  alamat TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE produk (
  id_produk INT AUTO_INCREMENT PRIMARY KEY,
  nama_produk VARCHAR(100) NOT NULL,
  kategori ENUM('Beras','Minyak','Gula','Telur','Roti','Mie','Kecap','Snack','Lainnya') NOT NULL,
  harga INT NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  gambar VARCHAR(255)
);

CREATE TABLE pesanan (
  id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan INT NOT NULL,
  tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
  total INT NOT NULL,
  metode_pembayaran ENUM('COD','Transfer') NOT NULL,
  bukti_transfer VARCHAR(255),
  status_pesanan ENUM('Menunggu','Diproses','Dikirim','Selesai','Dibatalkan') DEFAULT 'Menunggu',
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
);

CREATE TABLE detail_pesanan (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL,
  id_produk INT NOT NULL,
  jumlah INT NOT NULL,
  harga INT NOT NULL,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
);
```

Jangan menyimpan akun admin dengan password bawaan di file SQL. Buat akun awal memakai password unik yang kuat dan simpan hanya hasil `password_hash()`. Petunjuk pembuatan akun lokal melalui CLI tersedia di `README.md`.

## **9. Relasi Database**

```
PELANGGAN (1) ──── (N) PESANAN
PESANAN  (1) ──── (N) DETAIL_PESANAN
PRODUK   (1) ──── (N) DETAIL_PESANAN
```

- Satu pelanggan dapat memiliki banyak pesanan.
- Satu pesanan memiliki banyak detail pesanan.
- Satu produk dapat muncul pada banyak detail pesanan (relasi pesanan ↔ produk adalah banyak ke banyak yang dijembatani detail_pesanan).
- Tabel `admin` berdiri sendiri dan tidak berelasi dengan tabel lain.

`detail_pesanan` dihapus otomatis (ON DELETE CASCADE) bila pesanan induknya dihapus.

## **10. Struktur Folder**

```
e-grocery/
│
├── index.php                # Beranda
├── produk.php               # Daftar produk
├── detail_produk.php        # Detail produk
├── keranjang.php            # Keranjang (session)
├── checkout.php             # Checkout + upload bukti transfer
├── pesanan.php              # Daftar pesanan pelanggan
├── detail_pesanan.php       # Isi satu pesanan
│
├── config/
│   └── koneksi.php          # Koneksi ke MySQL
│
├── admin/
│   ├── index.php            # Dashboard
│   ├── login.php            # Login admin
│   ├── logout.php           # Logout admin
│   ├── produk.php           # Kelola produk (CRUD)
│   ├── tambah_produk.php    # Tambah produk
│   ├── edit_produk.php      # Edit produk
│   ├── hapus_produk.php     # Hapus produk (POST)
│   └── pesanan.php          # Kelola pesanan + verifikasi
│
├── css/
│   └── style.css
│
├── js/
│   └── script.js
│
├── images/
│   └── produk/              # Gambar produk
│
└── uploads/
    └── bukti/               # Bukti transfer pelanggan
```

## **11. Alur Pembelian**

1. Pelanggan membuka website dan melihat daftar produk.
2. Pelanggan memilih produk lalu menambahkan ke keranjang (session).
3. Pelanggan membuka keranjang, mengubah jumlah, atau menghapus item.
4. Pelanggan melakukan checkout dan mengisi nama, nomor HP, alamat, serta memilih metode pembayaran (COD atau Transfer).
5. Jika memilih **Transfer**, pelanggan mengupload bukti transfer (wajib).
6. Sistem memvalidasi stok: `jumlah ≤ stok` untuk setiap item.
7. Sistem menyimpan pesanan dalam satu transaksi database (insert pelanggan, insert pesanan, insert detail_pesanan, dan mengurangkan stok).
8. Pesanan tercatat dengan status **Menunggu**, session menyimpan `id_pelanggan`, dan keranjang dikosongkan.
9. Admin memverifikasi pesanan:

   - **COD**: admin langsung memproses: Menunggu → Diproses → Dikirim → Selesai.
   - **Transfer**: admin mengecek bukti transfer, jika valid maka Menunggu → Diproses → Dikirim → Selesai.

10. Pelanggan melihat statusnya di halaman pesanan; pelanggan dapat membatalkan pesanan selama masih **Menunggu**.

## **12. Alur Admin**

1. Admin membuka `admin/login.php` dan masuk dengan username + password.
2. Sistem memeriksa session; jika belum login, semua halaman admin di-redirect ke login.
3. Admin membuka Dashboard untuk melihat ringkasan produk dan pesanan.
4. Kelola Produk:
   - Tambah produk baru (nama, kategori, harga, stok, gambar).
   - Edit produk / ubah stok.
   - Hapus produk (dengan konfirmasi).
5. Kelola Pesanan:
   - Lihat daftar pesanan.
   - Lihat isi pesanan dan bukti transfer.
   - Verifikasi pembayaran.
   - Ubah status: Menunggu → Diproses → Dikirim → Selesai.
   - Batalkan pesanan bila diperlukan (stok dikembalikan).
6. Logout bila selesai.

## **13. Keamanan Dasar**

Meskipun versi pemula, terapkan setidaknya aturan berikut:

- **SQL Injection**: gunakan prepared statement (`mysqli_prepare`/`bind_param` atau PDO) untuk semua query yang menerima input pengguna. Jangan menggabungkan input langsung ke string query.
- **XSS**: tampilkan semua data dari database/input pengguna dengan `htmlspecialchars()` sebelum dicetak ke HTML.
- **Password admin**: simpan hash dari `password_hash()` dan cek dengan `password_verify()`; jangan simpan password teks biasa.
- **Proteksi halaman admin**: setiap file di `admin/` dimulai dengan cek session, misalnya:

```php
session_start();
if (!isset($_SESSION['id_admin'])) {
    header('Location: login.php');
    exit;
}
```

- **Hapus produk/pesanan**: hanya melalui metode POST (bukan link GET) dan dengan konfirmasi dari pengguna.
- **Upload file**: periksa tipe file (jpg/jpeg/png/webp), batasi ukuran (maks. 2 MB), beri nama file unik (misal `time() . '_' . basename(...)`), dan simpan dengan `move_uploaded_file()`.
- **Validasi input**: periksa bahwa field wajib terisi dan angka valid (misal `jumlah ≥ 1` dan `jumlah ≤ stok`) sebelum menyimpan ke database.
- **Session**: panggil `session_start()` di halaman yang menggunakan session; gunakan `session_regenerate_id()` setelah login.

## **14. Fitur yang Tidak Digunakan**

Agar sesuai untuk pemula, fitur enterprise dari blueprint awal tidak digunakan dalam versi ini:

- Next.js dan React
- PWA dan offline mode
- Elasticsearch
- Redis
- Kafka/RabbitMQ
- API Gateway
- Peta Google Maps Embed untuk lokasi pelanggan dan rute pengiriman
- GPS dan live tracking kurir
- WebSocket
- Payment Gateway (sistem hanya COD dan Transfer manual)
- Data Warehouse
- Akuntansi double-entry
- Docker dan Kubernetes
- Terraform
- Microservices
- Registrasi & login pelanggan (digantikan identitas pelanggan via session saat checkout)

## **15. Fitur yang Wajib Dibuat**

| **Bagian**   | **Fitur** |
|--------------|-----------|
| Pelanggan    | Beranda, daftar produk, detail produk, keranjang (session), checkout, upload bukti transfer, pesanan & detail pesanan, status pesanan, pembatalan (saat Menunggu) |
| Admin        | Login/logout, dashboard, CRUD produk, stok produk, daftar pesanan, lihat isi pesanan & bukti transfer, verifikasi pembayaran, update status pesanan |
| Database     | Admin, Pelanggan, Produk, Pesanan, Detail Pesanan |
| Keamanan     | Prepared statement, htmlspecialchars, password hash, proteksi session admin, hapus via POST, validasi upload |

## **16. Urutan Pengerjaan**

1. Membuat database MySQL (5 tabel) dan data awal akun admin.
2. Membuat koneksi PHP ke MySQL (`config/koneksi.php`).
3. Membuat halaman daftar produk dan detail produk.
4. Membuat CRUD produk admin.
5. Membuat login admin dan proteksi session di semua halaman admin.
6. Membuat keranjang belanja berbasis session.
7. Membuat checkout dengan validasi stok dan transaksi database (insert pelanggan → pesanan → detail_pesanan → kurangi stok).
8. Membuat upload bukti transfer pada checkout.
9. Membuat halaman pesanan dan detail pesanan pelanggan.
10. Membuat halaman admin kelola pesanan (lihat isi + bukti transfer, verifikasi, ubah status, batalkan).
11. Menambahkan validasi input dan keamanan dasar (Bagian 13).
12. Merapikan tampilan dengan CSS.
13. Menguji alur lengkap: pesanan COD, pesanan Transfer, pembatalan pesanan, dan pemulihan stok.

## **17. Kesimpulan**

Blueprint versi pemula ini mempertahankan konsep utama E-Grocery berupa toko sembako online, keranjang, checkout, pengelolaan produk, stok, dan pesanan. Sistem dibangun dengan HTML, CSS, JavaScript, PHP, dan MySQL sehingga dapat dijalankan menggunakan VS Code dan XAMPP. Identitas pelanggan ditangani dengan sederhana melalui session saat checkout, pembayaran Transfer mengandalkan upload bukti dan verifikasi manual admin, halaman admin dilindungi dengan login sederhana, dan keamanan dasar (prepared statement, validasi input, proteksi session) tetap diterapkan agar proyek aman namun tetap mudah dipelajari. Fitur yang membutuhkan teknologi tingkat lanjut dihilangkan agar proyek lebih sederhana dan sesuai untuk mahasiswa yang masih belajar pemrograman web.