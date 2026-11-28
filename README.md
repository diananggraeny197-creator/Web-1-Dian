# E-Grocery

Aplikasi toko sembako online berbasis PHP dan MySQL. Pelanggan dapat melihat produk, membuat pesanan, memilih pengiriman, dan berkomunikasi dengan admin. Admin mengelola produk serta memproses pesanan.

## Teknologi

- PHP 8.x dengan ekstensi `mysqli` dan `fileinfo`
- MySQL/MariaDB
- HTML, CSS, dan JavaScript tanpa proses build tambahan
- Apache melalui XAMPP untuk pengembangan lokal

## Fitur

### Pelanggan

- Beranda, katalog dengan filter kategori, dan detail produk
- Registrasi serta login pelanggan
- Keranjang belanja: memperbarui jumlah atau menghapus produk
- Checkout dengan pembayaran COD atau transfer manual
- Unggah bukti transfer JPG/JPEG/PNG (maksimal 2 MB); pembayaran tidak memakai payment gateway
- Daftar pesanan, detail, pelacakan status, dan pembatalan pesanan yang masih menunggu
- Profil pelanggan, alamat, dan koordinat pengiriman
- Peta Google Maps Embed serta pemilihan lokasi melalui koordinat atau GPS
- Chat dengan admin dan pemberitahuan pesanan/chat

### Admin

- Login dan logout admin serta dashboard ringkasan toko
- CRUD produk, kategori, harga, stok, dan gambar
- Daftar/detail pesanan, verifikasi bukti transfer, dan pembaruan status
- Pembatalan pesanan dengan pemulihan stok
- Chat pelanggan dan notifikasi pesanan/chat

### Keamanan dan keandalan

- Token CSRF pada form dan aksi penting
- Prepared statements untuk query yang menerima input
- Password disimpan sebagai hash; tidak ada kredensial admin bawaan
- Validasi tipe, isi, dan ukuran file gambar di sisi server
- Harga dan stok checkout diverifikasi kembali di database dalam transaksi
- Pembatalan pesanan dilindungi transaksi agar stok tidak dipulihkan dua kali
- Service Worker hanya menyimpan aset statis publik, bukan halaman pribadi

## Struktur repository

```text
e-grocery/
├── admin/                  # Halaman dan autentikasi admin
├── assets/sounds/          # Aset audio notifikasi
├── config/                 # Konfigurasi aplikasi dan koneksi database
├── css/                    # Stylesheet utama
├── database/               # Skema (schema.sql) dan migrasi database lama
├── docs/                   # Dokumentasi tambahan
├── images/                 # Ikon aplikasi/PWA
├── includes/               # Helper CSRF, upload, lokasi, dan CLI
├── js/                     # JavaScript aplikasi dan notifikasi
├── tools/                  # Utilitas setup yang hanya dapat dijalankan via CLI
├── uploads/                # Gambar produk dan bukti transfer
├── index.php               # Beranda
├── produk.php              # Katalog produk
├── keranjang.php           # Keranjang belanja
├── checkout.php            # Checkout
├── pesanan.php             # Pesanan pelanggan
├── manifest.json           # Metadata PWA
└── sw.js                   # Service Worker
```

## Instalasi lokal dengan XAMPP

1. Salin repository ke `D:\xampp\htdocs\e-grocery` (sesuaikan huruf drive jika lokasi XAMPP berbeda).
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`) dan import `database/schema.sql`.
4. Buka `http://localhost/e-grocery/`.
5. Daftarkan akun pelanggan melalui menu **Daftar**.
6. Buat akun admin melalui PowerShell. Gunakan password unik minimal 12 karakter; password tidak disimpan di repository:

   ```powershell
   $env:EGROCERY_ADMIN_USERNAME = "admin-demo"
   $securePassword = Read-Host "Password admin (minimal 12 karakter)" -AsSecureString
   $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
   try {
       $env:EGROCERY_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
       & "D:\xampp\php\php.exe" "D:\xampp\htdocs\e-grocery\tools\create_admin.php"
   } finally {
       [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
       Remove-Item Env:EGROCERY_ADMIN_USERNAME -ErrorAction SilentlyContinue
       Remove-Item Env:EGROCERY_ADMIN_PASSWORD -ErrorAction SilentlyContinue
   }
   ```

   Setelah itu, buka `http://localhost/e-grocery/admin/login.php` dan masuk menggunakan username serta password yang baru dibuat.

### Akun demo

Repository tidak menyediakan password demo tetap atau akun admin default. Untuk demonstrasi:

- **Pelanggan:** daftar melalui website menggunakan email uji seperti `demo@example.test` dan password yang Anda pilih.
- **Admin:** buat username seperti `admin-demo` dengan langkah CLI di atas. Gunakan password sementara yang kuat dan jangan menggunakannya kembali di hosting publik.

Untuk menambahkan katalog contoh tambahan ke database lokal, jalankan `D:\xampp\php\php.exe D:\xampp\htdocs\e-grocery\tools\seed_products.php` dari PowerShell. Perintah ini melewati produk yang namanya sudah ada.

### Database lama

Database baru yang diimpor dari `database/schema.sql` sudah menyertakan kolom koordinat pesanan dan tabel konfigurasi toko. Untuk database lama, jalankan migrasi yang sesuai satu kali melalui phpMyAdmin:

- `database/migrations/add-store-location.sql`
- `database/migrations/add-order-coordinates.sql`

## Konfigurasi hosting

Konfigurasi lokal menggunakan `localhost`, database `e_grocery`, user `root`, dan password kosong melalui nilai fallback di `config/app.php`. Untuk hosting, atur environment variables berikut:

| Variabel | Keterangan |
| --- | --- |
| `APP_ENV` | Isi `production` |
| `DB_HOST` | Host MySQL dari penyedia hosting |
| `DB_NAME` | Nama database aplikasi |
| `DB_USER` | User database khusus dengan hak akses minimum, bukan `root` |
| `DB_PASSWORD` | Password user database |
| `SESSION_COOKIE_SECURE` | Isi `1` jika situs selalu menggunakan HTTPS |

Buat/reset admin melalui CLI hosting. Jangan menyimpan kredensial di repository. Pada Apache, aktifkan aturan `.htaccess` (`AllowOverride`); pada Nginx, terapkan aturan blokir setara untuk file konfigurasi, dokumentasi, utilitas, SQL, dan bukti upload.

## Demo alur utama

1. Daftarkan pelanggan dan masuk.
2. Buka katalog, pilih produk, atur jumlah, lalu lanjutkan ke checkout COD.
3. Masuk sebagai admin, buka pesanan, dan ubah status sesuai alur: `Menunggu → Diproses → Dikirim → Selesai`.
4. Coba chat pelanggan/admin dan unggah bukti transfer uji bila diperlukan.
5. Batalkan pesanan yang masih memenuhi syarat, lalu pastikan stok kembali satu kali.

Gunakan database lokal dan data uji yang boleh diubah. Jangan memakai data pelanggan atau bukti transfer sungguhan untuk demonstrasi.

## Catatan peta

Peta menggunakan iframe Google Maps Embed tanpa Google Maps JavaScript API key. Browser meminta izin untuk akses GPS; geolokasi memerlukan HTTPS atau `localhost`. Tautan pendek `maps.app.goo.gl` perlu dibuka di Google Maps, lalu koordinat atau URL lengkapnya disalin ke formulir.

## Dokumentasi tambahan

- [Diagram relasi database (ERD)](docs/ERD.md)
