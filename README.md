# E-Grocery

Aplikasi toko sembako online berbasis PHP dan MySQL. Pelanggan dapat melihat produk, membuat pesanan, memilih pengiriman, dan berkomunikasi dengan admin. Admin mengelola produk serta memproses pesanan.

🌐 **Live Website:** [https://egrocery-dian.freedev.app/](https://egrocery-dian.freedev.app/)


## Teknologi

- PHP 8.x dengan ekstensi `mysqli` dan `fileinfo`
- MySQL/MariaDB
- HTML, CSS, dan JavaScript tanpa proses build tambahan
- Apache melalui XAMPP untuk pengembangan lokal

## Fitur

### Pelanggan

- Beranda, katalog produk dengan filter kategori, dan detail produk
- Registrasi serta login pelanggan
- Keranjang belanja berbasis sesi: menambah produk, memperbarui jumlah, dan menghapus produk
- Checkout dengan COD atau transfer manual; transfer memerlukan unggahan bukti JPG/JPEG/PNG maksimal 2 MB dan tidak memakai payment gateway
- Daftar dan detail pesanan, pelacakan status dengan estimasi/rute peta, serta pembatalan oleh pelanggan saat pesanan masih berstatus Menunggu
- Profil pelanggan, alamat, serta koordinat pengiriman dari input koordinat, tautan Google Maps, atau GPS
- Chat internal per pesanan, notifikasi pesanan/chat, dan tautan WhatsApp admin jika nomor toko dikonfigurasi

### Admin

- Login/logout serta dashboard jumlah produk/pesanan, ringkasan penjualan, pesanan aktif, dan chat belum dibaca
- CRUD produk (nama, kategori, harga, stok, dan gambar JPG/JPEG/PNG/WebP maksimal 2 MB)
- Daftar/detail pesanan, pemeriksaan bukti transfer, dan perubahan status berurutan: Menunggu → Diproses → Dikirim → Selesai
- Pembatalan pesanan aktif (Menunggu/Diproses/Dikirim) dengan pemulihan stok dalam transaksi
- Chat pelanggan per pesanan, status baca pesan, dan notifikasi pesanan/chat

### Keamanan dan keandalan

- Token CSRF pada form dan aksi penting
- Prepared statements untuk query yang menerima input
- Password disimpan sebagai hash; skema baru tidak membuat akun admin bawaan
- Validasi ekstensi, MIME/isi, dan ukuran file gambar di sisi server
- Harga dan stok checkout diverifikasi kembali di database dalam transaksi
- Pembatalan pesanan dilindungi transaksi/locking agar stok tidak dipulihkan dua kali
- Service Worker hanya menyimpan daftar aset statis publik; halaman privat dan respons pengguna tidak di-cache

## Struktur repository

```text
e-grocery/
├── admin/                  # Dashboard, login, produk, pesanan, dan chat admin
│   ├── auth_check.php
│   ├── chat_admin.php
│   ├── detail_pesanan.php
│   ├── edit_produk.php
│   ├── hapus_produk.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── pesanan.php
│   ├── produk.php
│   └── tambah_produk.php
├── assets/sounds/notification.wav
├── config/
│   ├── app.php             # Environment, default aplikasi, dan timezone WIB
│   ├── app.local.example.php
│   └── koneksi.php         # Koneksi mysqli dan session
├── database/
│   ├── schema.sql
│   └── migrations/
│       ├── add-order-coordinates.sql
│       └── add-store-location.sql
├── docs/
│   ├── Blueprint_E-Grocery_Versi_Pemula.md
│   └── ERD.md
├── images/
│   ├── icon-192.png
│   └── icon-512.png
├── includes/
│   ├── cli_only.php
│   ├── csrf.php
│   ├── notifications.php
│   ├── store_location.php
│   ├── upload_validation.php
│   └── wa.php
├── js/
│   ├── google-map-embed.js
│   ├── notifications.js
│   └── script.js
├── css/style.css
├── tools/
│   ├── create_admin.php    # CLI saja
│   └── seed_products.php   # CLI saja
├── uploads/
│   ├── .htaccess
│   ├── bukti/
│   │   ├── .gitkeep
│   │   └── .htaccess       # Akses langsung bukti transfer diblokir
│   └── produk/             # Gambar produk
├── .env.example            # Referensi variabel lingkungan, bukan file dotenv aktif
├── .gitattributes
├── .gitignore
├── .htaccess
├── README.md
├── ajax_chat.php
├── ajax_get_produk.php
├── ajax_notifications.php
├── bukti_transfer.php
├── chat.php
├── check_admin_notifications.php
├── checkout.php
├── detail_pesanan.php
├── detail_produk.php
├── index.php
├── keranjang.php
├── lacak.php
├── login.php
├── logout.php
├── pesanan.php
├── produk.php
├── profil.php
├── register.php
├── manifest.json
└── sw.js
```

## Instalasi lokal dengan XAMPP

1. Salin repository ke `D:\xampp\htdocs\e-grocery` (sesuaikan huruf drive jika lokasi XAMPP berbeda).
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Di phpMyAdmin, buat database `e_grocery`, pilih database itu, lalu import `database/schema.sql`.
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

Konfigurasi bawaan di `config/app.php` memakai `localhost`, database `e_grocery`, user `root`, dan password kosong (default XAMPP). `database/schema.sql` membuat tabel dan 11 produk awal tanpa gambar; skrip seeder dapat menambahkan produk contoh dan melengkapi gambar yang masih kosong.

Project membaca environment variables melalui `getenv()` dan membaca `config/app.local.php` jika file itu tersedia; nilai dalam file lokal mengambil prioritas atas environment variables. **Project tidak memuat file `.env` secara otomatis**; `.env.example` hanya contoh variabel inti dan tidak dibaca PHP. Untuk konfigurasi lokal, biarkan default XAMPP atau atur environment variables Apache / `config/app.local.php`.

### Akun demo

README dan repository publik tidak menyimpan password akun demo. Pada pemeriksaan live, halaman login/register pelanggan dan login admin tersedia, tetapi akun/password live tidak dapat diverifikasi tanpa akses pemilik. Jangan menganggap akun admin demo sudah dibuat atau mempublikasikan kredensial live.

- **Pelanggan:** buat akun melalui menu **Daftar** di website live. Gunakan email uji yang dapat Anda akses dan password unik.
- **Admin:** pemilik website perlu membuat akun admin sementara pada database hosting sebelum demonstrasi. Jika hosting tidak menyediakan CLI, ikuti langkah pembuatan hash dan SQL pada bagian [Konfigurasi hosting](#konfigurasi-hosting), lalu bagikan kredensial hanya secara pribadi kepada penguji.
- Alur pemesanan dan chat memerlukan akun pelanggan; pengujian dashboard dan pemrosesan pesanan memerlukan akun admin. Hapus atau nonaktifkan akun sementara setelah penilaian.

Untuk menambahkan katalog contoh tambahan ke database lokal, jalankan `D:\xampp\php\php.exe D:\xampp\htdocs\e-grocery\tools\seed_products.php` dari PowerShell. Perintah ini tidak menggandakan produk yang namanya sudah ada; ia hanya mengisi gambar produk lama jika kolom gambarnya kosong, tanpa menimpa gambar yang sudah terisi.

### Database lama

Database baru yang diimpor dari `database/schema.sql` sudah menyertakan kolom koordinat pesanan dan tabel konfigurasi toko. Untuk database lama, jalankan migrasi yang sesuai satu kali melalui phpMyAdmin:

- `database/migrations/add-store-location.sql`
- `database/migrations/add-order-coordinates.sql`

## Konfigurasi hosting

Unggah isi repository langsung ke document root domain (misalnya `htdocs` atau `public_html`) jika domain diarahkan ke sana. Jangan menambahkan `/e-grocery` pada URL ketika aplikasi sudah berada di document root. Seluruh tautan halaman/aset aplikasi menggunakan path relatif agar tetap bekerja jika project dipasang dalam subfolder.

Di panel hosting, buat database dan user MySQL terlebih dahulu. Pada phpMyAdmin hosting, pilih database yang dibuat provider sebelum mengimpor `database/schema.sql`; file skema tidak membuat atau memilih database dengan nama tetap, sehingga cocok dengan nama database berprefix pada shared hosting.

Jika hosting menyediakan environment variables, gunakan pengaturan berikut:

| Variabel | Keterangan |
| --- | --- |
| `APP_ENV` | Isi `production` |
| `DB_HOST` | Host MySQL dari penyedia hosting |
| `DB_NAME` | Nama database aplikasi |
| `DB_USER` | User database khusus dengan hak akses minimum, bukan `root` |
| `DB_PASSWORD` | Password user database |
| `WHATSAPP_PHONE` | Nomor WhatsApp admin/toko, digit saja; gunakan format `62...` |
| `SESSION_COOKIE_SECURE` | Isi `1` jika situs selalu menggunakan HTTPS |

Jika panel hosting tidak menyediakan environment variables (seperti beberapa shared hosting), salin `config/app.local.example.php` menjadi `config/app.local.php` melalui File Manager, lalu isi nilai `APP_ENV`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `WHATSAPP_PHONE`, dan `SESSION_COOKIE_SECURE` sesuai panel hosting. File lokal ini diprioritaskan daripada environment variables, diabaikan Git, dan folder `config` diblokir dari akses web. Jangan mengunggah file ini ke repository publik.

Jika hosting tidak menyediakan CLI, buat hash password admin di XAMPP lokal menggunakan PowerShell:

```powershell
$securePassword = Read-Host "Password admin (minimal 12 karakter)" -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
try {
    $env:EGROCERY_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    $passwordHash = & "D:\xampp\php\php.exe" -r 'echo password_hash(getenv("EGROCERY_ADMIN_PASSWORD"), PASSWORD_DEFAULT);'
    $passwordHash
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    Remove-Item Env:EGROCERY_ADMIN_PASSWORD -ErrorAction SilentlyContinue
}
```

Salin hash yang dihasilkan, pilih database hosting di phpMyAdmin, lalu jalankan SQL berikut dengan username yang diinginkan:

```sql
INSERT INTO admin (username, password)
VALUES ('admin-demo', 'PASTE_HASH_DI_SINI');
```

Hapus hash dari clipboard setelah akun dibuat. Gunakan password unik, jangan mengirim kredensial lewat chat, dan hapus akun demo sebelum situs dibuka untuk publik. Jika hosting menyediakan SSH/CLI, gunakan `tools/create_admin.php` untuk membuat atau mereset akun tanpa langkah manual phpMyAdmin.

Pada Apache, pertahankan file `.htaccess` dan pastikan aturan `Require all denied`/rewrite didukung. Jika hosting menampilkan 500 setelah upload, cek Error Log hosting dan minta provider mengaktifkan `mod_rewrite`/aturan direktori yang didukung; jangan menghapus perlindungan file sensitif tanpa menggantinya. Pastikan `uploads/produk` dan `uploads/bukti` dapat ditulis PHP dengan permission yang direkomendasikan provider (umumnya 755 atau 775, bukan 777).

### Database lama pada hosting

Pilih database aplikasi yang benar di phpMyAdmin dan jalankan migrasi yang belum diterapkan satu per satu:

- `database/migrations/add-store-location.sql`
- `database/migrations/add-order-coordinates.sql`

Jangan jalankan ulang migrasi kolom koordinat jika kolom tersebut sudah ada.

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
