# Praktikum Pemrograman Web I — Minggu 14: Integrasi Komponen & Bootstrap 5

- **Nama / NIM:** Dian Nisa Anggraeny / 60225100
- **Link repository:** (belum ada — isi setelah repo dibuat di GitHub/GitLab)
- **Proyek:** Galeri Produk UMKM "Kopi Nusantara"

## Cara menjalankan
```bash
cd Praktikum_Minggu14
python3 -m http.server 8014
# buka http://localhost:8014/index.html
```
Jangan dibuka lewat `file://` karena modul ES6 dan `fetch` akan diblokir (CORS/MIME).

## Struktur proyek
```
index.html            halaman utama (Bootstrap 5 + modul ES6)
jquery-legacy.html    halaman pembanding gaya jQuery
css/style.css         identitas visual tambahan
js/api.js             pembungkus fetch
js/ui.js              render kartu + pengelolaan state
js/app.js             titik masuk, event listener, 4 state
js/jquery-legacy.js   versi jQuery
data/                 produk.json, produk-kosong.json
vendor/               bootstrap 5.3.3, jQuery 3.7.1 (lokal, tanpa CDN)
bukti/                screenshot pengujian
```

## Bootstrap yang dipakai
- **Utilitas (≥3):** `d-flex`, `flex-wrap`, `gap-2`, `my-3`, `py-4`, `d-none`, `g-3`, `h-100`, `shadow-sm`
- **Komponen (≥2):** `card`, `alert`, `btn`, `badge`, `collapse` (lewat `data-bs-toggle`), grid `row`/`col-md-6`/`col-xl-4`

## Pembagian peran tiga lapisan
| Lapisan | Peran di proyek ini |
| --- | --- |
| HTML | Struktur, heading, `aria-*`, daftar statik, `<template>` kartu |
| CSS | Warna identitas, `:focus-visible`, tanpa inline style dan tanpa `!important` |
| JavaScript | Memuat data, memasang event (`addEventListener`), mengubah state |
| Bootstrap | Grid, tombol, kartu, alert, collapse |

## Empat state (`data-state` + `aria-live`)
| State | Pesan | `aria-live` |
| --- | --- | --- |
| loading | Memuat produk… | polite |
| success | 6 produk berhasil dimuat. | polite |
| empty | Belum ada produk untuk ditampilkan. (daftar statik muncul lagi) | polite |
| error | Gagal memuat data: HTTP 404 … | assertive |

## Tabel perbandingan DOM modern vs jQuery
| No | Operasi | DOM modern | jQuery legacy |
| --- | --- | --- | --- |
| 1 | Seleksi elemen | `document.querySelector("#id")` | `$("#id")` |
| 2 | Menambah kelas | `el.classList.add("aktif")` | `$el.addClass("aktif")` |
| 3 | Memasang event | `el.addEventListener("click", fn)` | `$el.on("click", fn)` |
| 4 | Menyimpan data | `el.dataset.state = "success"` | `$el.data("state", "success")` |
| 5 | Menulis teks | `el.textContent = teks` | `$el.text(teks)` |
| 6 | Mengosongkan elemen | `el.replaceChildren()` | `$el.empty()` |

## Lembar observasi
Diuji otomatis dengan Chromium (Playwright) pada `http://localhost:8014`.

| No | Langkah / state | Input atau aksi | Output aktual | Sesuai? | Catatan |
| --- | --- | --- | --- | --- | --- |
| 1 | 1.5 Integrasi | Muat halaman | Status "6 produk berhasil dimuat." dan 6 kartu tampil; daftar statik tersembunyi | Ya | `data-state="success"` |
| 2 | 1.5 Integrasi | Klik Lihat detail | "Kopi Robusta 250 g — Rp35.000" muncul di `#detail-produk` | Ya | `data-state="pilih"` |
| 3 | 1.6 Audit | Cek id dan onclick | id ganda 0, atribut `onclick` 0, atribut `style` 0 | Ya | Semua perilaku lewat `addEventListener` |
| 4 | 2.1 Dasar | JS dimatikan | Daftar statik (Kopi Robusta, Roti Bakar Cokelat) tetap terbaca; 0 kartu | Ya | Progressive enhancement bekerja |
| 5 | 2.2 success | Klik Muat ulang | "6 produk berhasil dimuat."; tetap 6 kartu (tidak menggandakan) | Ya | Grid dibersihkan dengan `replaceChildren()` |
| 6 | 2.2 empty | Klik Uji data kosong | "Belum ada produk untuk ditampilkan."; daftar statik muncul lagi | Ya | `data-state="empty"` |
| 7 | 2.2 error | Berkas tidak ada (`tidak-ada.json`) | "Gagal memuat data: HTTP 404 File not found. Periksa koneksi lalu coba lagi."; `aria-live="assertive"` | Ya | Teks "File not found" berasal dari `http.server` Python; modul menulis "Not Found" |
| 8 | 2.3 Legacy | Klik Muat dengan jQuery | "6 produk berhasil dimuat (jQuery)."; 6 kartu; Console: `jQuery versi: 3.7.1` | Ya | Tanpa modul ES6 |

## Cuplikan Console
```
[legacy log] jQuery versi: 3.7.1
[net] 404 http://localhost:8014/data/tidak-ada.json
[error] Failed to load resource: the server responded with a status of 404 (File not found)
```
(404 sengaja dipicu tombol "Uji error 404" untuk menguji state error.)

## Bukti
`bukti/01-success.png`, `01b-detail.png`, `02-empty.png`, `03-error.png`, `04-tanpa-js.png`, `05-legacy.png`

## Refleksi keputusan teknis
Untuk proyek baru saya memakai DOM modern karena fitur yang dulu hanya mudah lewat jQuery (seleksi dengan `querySelector`, `classList`, `fetch`, `dataset`) kini sudah ada di browser, sehingga tidak perlu menambah ketergantungan pustaka dan ukuran halaman tetap kecil. Kode modul ES6 juga lebih mudah dipecah per tanggung jawab (`api.js`, `ui.js`, `app.js`) dan lebih mudah diuji karena fungsinya bisa diimpor terpisah, sedangkan jQuery bergantung pada variabel global `$`. Meski begitu, jQuery masih relevan untuk memelihara proyek lama yang sudah memakainya, atau saat plugin lama yang bergantung padanya belum bisa diganti; dalam kasus itu menulis ulang semuanya berisiko lebih besar daripada manfaatnya, jadi migrasi sebaiknya bertahap.
