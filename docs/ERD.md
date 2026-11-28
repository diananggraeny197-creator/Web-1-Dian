# Diagram Relasi Database (ERD)

```mermaid
erDiagram
    PELANGGAN ||--o{ PESANAN : membuat
    PESANAN ||--|{ DETAIL_PESANAN : berisi
    PRODUK ||--o{ DETAIL_PESANAN : dipesan
    PESANAN ||--o{ PESAN : memiliki_chat

    ADMIN {
        int id_admin PK
        varchar username UK
        varchar password
    }
    PELANGGAN {
        int id_pelanggan PK
        varchar nama
        varchar email UK
        varchar password
        varchar no_hp
        text alamat
        decimal latitude
        decimal longitude
    }
    PRODUK {
        int id_produk PK
        varchar nama_produk
        enum kategori
        int harga
        int stok
        varchar gambar
    }
    PESANAN {
        int id_pesanan PK
        int id_pelanggan FK
        datetime tanggal
        int total
        int ongkir
        decimal jarak_km
        enum metode_pembayaran
        varchar bukti_transfer
        enum status_pesanan
    }
    DETAIL_PESANAN {
        int id_detail PK
        int id_pesanan FK
        int id_produk FK
        int jumlah
        int harga
    }
    PESAN {
        int id_pesan PK
        int id_pesanan FK
        enum pengirim
        text isi
        tinyint dibaca
    }
    KONFIGURASI_TOKO {
        tinyint id_konfigurasi PK
        decimal latitude
        decimal longitude
    }
```

Catatan:

- `ADMIN` dan `KONFIGURASI_TOKO` berdiri sendiri (tidak berelasi lewat foreign key).
- Kolom `harga` di `DETAIL_PESANAN` menyimpan harga saat transaksi, sehingga perubahan harga produk tidak mengubah pesanan lama.
- Skema lengkap ada di [database/schema.sql](../database/schema.sql).
