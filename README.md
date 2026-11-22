# Kafe Senja

Aplikasi manajemen kafe berbasis website yang dibuat menggunakan Native PHP dan MySQL.

## Teknologi
- PHP Native
- MySQL
- HTML, CSS, dan JavaScript
- XAMPP
- PDO untuk koneksi database

## Fitur Website

### Manajer
- Dashboard
- Mengelola data kasir
- Mengelola menu
- Mengelola bahan baku
- Mengelola resep
- Mengelola pembelian dan stok
- Melihat perhitungan HPP
- Melihat laporan penjualan

### Kasir
- Login ke sistem
- Melihat menu
- Membuat pesanan
- Mengelola status pesanan
- Melihat informasi pembayaran

## API

API dibuat menggunakan Native PHP.

Endpoint yang tersedia:

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `api/?action=menu` | Mengambil data menu |
| GET | `api/?action=kategori` | Mengambil data kategori |

Contoh alamat API lokal:

`http://localhost/ukk-kafe-senja/api/?action=menu`

Sesuaikan alamat dengan nama folder proyek di komputer.

## Cara Menjalankan Website

1. Install dan jalankan XAMPP.
2. Aktifkan Apache dan MySQL.
3. Letakkan folder proyek di dalam `htdocs`.
4. Buat database dengan nama `kafe_senja`.
5. Import file SQL dari folder `database/migrations` sesuai urutan.
6. Atur koneksi database pada `app/config/database.php` berdasarkan contoh `app/config/database.example.php`.
7. Masukkan data master yang tersedia di folder `database/imports` sesuai struktur tabel.
8. Buka website melalui browser:

   `http://localhost/ukk-kafe-senja/public/`

## Struktur Folder

- `api/` — endpoint API
- `app/` — konfigurasi dan model aplikasi
- `database/` — migrasi, seeder, dan data CSV
- `docs/` — dokumentasi proyek
- `public/` — halaman website
- `apk/` — folder cadangan

## Database

Nama database: `kafe_senja`

Koneksi database dikonfigurasi melalui:

`app/config/database.php`

File konfigurasi lokal dan informasi rahasia tidak disertakan dalam repositori publik.

## Repository

GitHub: https://github.com/alikamaulidaima23/ukk-kafe-senja
