<<<<<<< HEAD
# Web-1-Dian
=======
# 🛒 E-Grocery — Toko Sembako Online

Website toko sembako online sederhana (pesan antar) versi pemula, dibangun sesuai **Blueprint E-Grocery Versi 1.1** (lihat `docs/Blueprint_E-Grocery_Versi_Pemula.md`).

**Stack:** HTML, CSS, JavaScript, PHP (mysqli), MySQL — dijalankan dengan XAMPP.

## Fitur

**Pelanggan (tanpa login, identitas via session saat checkout)**
- Beranda, daftar produk + filter kategori, detail produk
- Keranjang belanja berbasis session (ubah jumlah, hapus)
- Checkout: COD / Transfer (+ upload bukti, wajib bila Transfer)
- Simpan pesanan atomik: pelanggan → pesanan → detail_pesanan → kurangi stok
- Lihat pesanan & detail pesanan, batalkan pesanan saat status **Menunggu** (stok dipulihkan)

**Admin**
- Login/logout (password ter-hash, proteksi session)
- Dashboard ringkasan produk, pesanan, total penjualan
- CRUD produk + atur stok + upload gambar (validasi tipe/ukuran, hapus via POST)
- Kelola pesanan: lihat isi & bukti transfer, verifikasi pembayaran, ubah status, batalkan

**Keamanan dasar**
- Prepared statement (anti SQL injection), `htmlspecialchars` (anti XSS)
- `password_hash`/`password_verify` untuk admin
- Halaman admin diproteksi session → redirect ke login
- Validasi stok (`jumlah ≤ stok`), validasi upload (jpg/jpeg/png/webp, maks 2 MB)

## Struktur Folder

```
e-grocery/
├── index.php / produk.php / detail_produk.php
├── keranjang.php / checkout.php / pesanan.php / detail_pesanan.php
├── config/koneksi.php
├── admin/  (login, logout, index, produk, tambah/edit/hapus, pesanan, auth_check)
├── css/style.css
├── js/script.js
├── images/produk/
├── uploads/bukti/
└── database/e_grocery.sql
```

## Database

5 tabel: `admin`, `pelanggan`, `produk`, `pesanan`, `detail_pesanan`.

```
PELANGGAN (1) ── (N) PESANAN ── (1) ...
PESANAN  (1) ── (N) DETAIL_PESANAN
PRODUK   (1) ── (N) DETAIL_PESANAN
```

`detail_pesanan.harga` menyimpan harga saat dibeli (snapshot); `detail_pesanan` punya `ON DELETE CASCADE`; `pesanan.bukti_transfer` hanya terisi untuk metode Transfer.

## Cara Menjalankan (XAMPP)

1. Salin folder `e-grocery` ke `htdocs` XAMPP.
2. Nyalakan **Apache** dan **MySQL**.
3. Import `database/e_grocery.sql` lewat phpMyAdmin (database `e_grocery`).
4. Akses:
   - Pelanggan: `http://localhost/e-grocery/`
   - Admin: `http://localhost/e-grocery/admin/login.php`

Akun admin default: **admin / admin123** (ganti password di database bila perlu).

## Alur Status Pesanan

```
Menunggu → Diproses → Dikirim → Selesai   (+ Dibatalkan)
```

- **COD**: status `Menunggu` = menunggu diproses admin.
- **Transfer**: status `Menunggu` = menunggu verifikasi bukti oleh admin.
- Pelanggan hanya bisa membatalkan saat `Menunggu` (stok dikembalikan).

## Lisensi

Proyek praktik belajar — bebas digunakan untuk belajar.
>>>>>>> 7dea04b (E-Grocery versi pemula: frontend, backend, database sesuai blueprint v1.1)
