# Link Video Demo

https://drive.google.com/file/d/1sPd4nY2-WrmMHjO102sipWVOmuNaxxfd/view?usp=sharing

# E-commerce Inventory API

REST API Laravel untuk mengelola kategori, produk, persediaan, dan diskon e-commerce. API menyediakan autentikasi JWT bagi administrator, validasi input, respons JSON konsisten, serta dokumentasi OpenAPI/Swagger dan koleksi Postman.

## Fitur

- CRUD produk dengan kategori dan pagination.
- Daftar kategori dan pencarian produk berdasarkan nama/kategori.
- Update stok dengan transaksi database serta `lockForUpdate()`.
- Total nilai inventaris dihitung melalui agregasi database.
- Login, logout, refresh token, dan profil pengguna dengan JWT.
- Operasi tulis dan manajemen diskon hanya untuk admin.
- Diskon aktif dengan validasi periode agar tidak tumpang tindih.
- Swagger UI dan Postman collection untuk eksplorasi endpoint.

## Teknologi

- PHP 8.2+
- Laravel 12
- MySQL
- JWT: `tymon/jwt-auth`
- Postman

> Panduan awal menetapkan Laravel 11. Composer saat ini menolak semua versi Laravel 11 karena advisori keamanan yang berlaku pada saat dependency diselesaikan. Proyek menggunakan Laravel 12 yang kompatibel dengan PHP 8.2, dan dependency Symfony diperbarui hingga `composer audit` bersih. Jangan mengabaikan advisori hanya untuk memaksa downgrade.

## Prasyarat

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, dan `sodium`.
- MySQL 8+ atau MariaDB yang kompatibel.
- Composer 2.
- Postman (opsional, untuk mengimpor koleksi).

`sodium` harus aktif pada PHP CLI saat Composer memasang dependency JWT. Pada XAMPP, aktifkan `extension=sodium` di `php.ini`, kemudian buka terminal baru dan periksa `php -m`.

## Instalasi

Clone repository, lalu jalankan perintah dari folder proyek `inagataCode`:

```powershell
git clone <URL_REPOSITORY>
Set-Location <FOLDER_REPOSITORY>\inagataCode
composer install
Copy-Item .env.example .env
```

Buat database MySQL:

```sql
CREATE DATABASE ecommerce_inventory
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `.env` dengan kredensial MySQL lokal, admin, dan zona waktu yang digunakan. Jangan commit file `.env`.

```dotenv
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce_inventory
DB_USERNAME=root
DB_PASSWORD=

ADMIN_NAME="Administrator"
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=change-this-password
```

Siapkan key aplikasi, secret JWT, skema, data contoh, dan dokumen Swagger:

```powershell
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan l5-swagger:generate
```

`migrate:fresh --seed` membuat ulang seluruh tabel dan menghapus data yang ada; gunakan hanya pada database yang aman untuk direset.

## Menjalankan server

```powershell
php artisan serve
```

Server default: `http://127.0.0.1:8000`. Biarkan terminal server terbuka selama melakukan request.

## Akun admin pengembangan

Seeder membuat akun dari `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env`. Nilai contoh pada `.env.example`:

- Email: `admin@example.com`
- Password: `change-this-password`

Ganti password contoh sebelum menggunakan aplikasi di luar lingkungan lokal. Tidak ada kredensial atau JWT secret produksi yang disimpan di repository.

## Autentikasi

Login melalui `POST /api/auth/login`:

```powershell
curl.exe -X POST http://127.0.0.1:8000/api/auth/login `
  -H "Content-Type: application/json" `
  -d "{\"email\":\"admin@example.com\",\"password\":\"change-this-password\"}"
```

Salin `data.access_token` dari respons login dan kirim sebagai `Authorization: Bearer <token>` untuk endpoint tulis. Endpoint baca produk, kategori, dan inventaris bersifat publik. Endpoint tulis serta semua operasi diskon membutuhkan role admin.

Endpoint autentikasi:

| Method | Path                | Akses  |
| ------ | ------------------- | ------ |
| POST   | `/api/auth/login`   | Publik |
| POST   | `/api/auth/logout`  | JWT    |
| POST   | `/api/auth/refresh` | JWT    |
| GET    | `/api/auth/me`      | JWT    |

## Endpoint API

Semua respons menggunakan JSON dengan bentuk umum `success`, `message`, dan `data`. Validasi mengembalikan `422`; akses tanpa token `401`; role non-admin `403`; data tidak ditemukan `404`.

| Method | Path                                            | Fungsi                                 | Akses  |
| ------ | ----------------------------------------------- | -------------------------------------- | ------ |
| GET    | `/api/categories`                               | Daftar kategori                        | Publik |
| POST   | `/api/categories`                               | Buat kategori                          | Admin  |
| GET    | `/api/products`                                 | Daftar produk (`per_page`, default 15) | Publik |
| POST   | `/api/products`                                 | Buat produk                            | Admin  |
| GET    | `/api/products/{id}`                            | Detail produk                          | Publik |
| PUT    | `/api/products/{id}`                            | Update parsial produk                  | Admin  |
| DELETE | `/api/products/{id}`                            | Hapus produk                           | Admin  |
| GET    | `/api/products/search?name=...&category_id=...` | Cari/filter produk                     | Publik |
| POST   | `/api/products/update-stock`                    | Catat penjualan dan kurangi stok       | Admin  |
| GET    | `/api/inventory/value`                          | Nilai total inventaris                 | Publik |
| POST   | `/api/products/{id}/discounts`                  | Buat diskon                            | Admin  |
| GET    | `/api/products/{id}/discounts`                  | Daftar diskon produk                   | Admin  |
| PUT    | `/api/discounts/{id}`                           | Update diskon                          | Admin  |
| DELETE | `/api/discounts/{id}`                           | Hapus diskon                           | Admin  |

Contoh membuat produk (gunakan token admin):

```powershell
curl.exe -X POST http://127.0.0.1:8000/api/products `
  -H "Authorization: Bearer <ADMIN_TOKEN>" `
  -H "Content-Type: application/json" `
  -d "{\"name\":\"Keyboard\",\"price\":250000,\"stock_quantity\":20,\"category_id\":1}"
```

Contoh pencarian dan update stok:

```powershell
curl.exe "http://127.0.0.1:8000/api/products/search?name=keyboard&category_id=1"

curl.exe -X POST http://127.0.0.1:8000/api/products/update-stock `
  -H "Authorization: Bearer <ADMIN_TOKEN>" `
  -H "Content-Type: application/json" `
  -d "{\"product_id\":1,\"quantity_sold\":2}"
```

Contoh respons nilai inventaris:

```json
{
    "success": true,
    "message": "Nilai inventaris berhasil dihitung.",
    "data": {
        "total_value": "5000000.00",
        "total_products": 30,
        "total_stock_items": 145
    }
}
```

Penjualan melebihi stok mengembalikan `409 Conflict` dan tidak mengubah stok. Harga pada `discounted_price` hanya ditampilkan jika ada diskon aktif yang berlaku hari ini; `price` dan nilai inventaris tetap memakai harga asli.

## Swagger / OpenAPI

Generate spesifikasi setelah perubahan anotasi:

```powershell
php artisan l5-swagger:generate
```

Dengan server berjalan, buka [http://127.0.0.1:8000/api/documentation](http://127.0.0.1:8000/api/documentation). Tombol **Authorize** menerima JWT Bearer untuk endpoint yang memerlukannya.

## Postman

Impor file berikut melalui **Import** di Postman:

- `postman/Inventory-API.postman_collection.json`
- `postman/Inventory-API.postman_environment.json`

Pilih environment **E-commerce Inventory API - Local**, sesuaikan `admin_email` dan `admin_password` jika `.env` berbeda, lalu jalankan **Authentication → Login Admin**. Script tes login menyimpan access token ke variabel environment `token`.

## Pengujian dan formatter

Feature tests memakai trait `RefreshDatabase` dan database SQLite in-memory yang dipaksa melalui `phpunit.xml`, sehingga tidak membaca atau mereset MySQL development.

```powershell
php artisan test
vendor\bin\pint --test
```

Tes SQLite memverifikasi perilaku API, tetapi bukan semantik lock konkurensi MySQL. Endpoint stok memakai `DB::transaction()` dan `lockForUpdate()`; verifikasi locking sesungguhnya perlu dijalankan pada MySQL test database khusus.

## Struktur folder

```text
app/
  Exceptions/       Exception bisnis stok
  Http/Controllers/ Controller API
  Http/Middleware/  Otorisasi admin
  Http/Requests/    Validasi input
  Http/Resources/   Format resource JSON
  Models/           Model Eloquent dan relasi
  OpenApi/          Metadata OpenAPI
  Services/         Logika stok dan diskon
database/
  factories/        Factory model
  migrations/       Skema database
  seeders/          Data awal dan akun admin
postman/            Koleksi dan environment Postman
routes/api.php      Definisi route API
tests/Feature/      Tes endpoint dan autentikasi
```

## Video Dokumentasi

[LINK VIDEO DI SINI]

## Catatan pengiriman

Workspace ini belum memiliki repository Git yang dapat diverifikasi. Setelah meninjau perubahan, inisialisasi repository, pastikan `.env` dan `JWT_SECRET` tidak ikut ditambahkan, kemudian push ke remote dan ganti placeholder video di atas dengan link yang dapat diakses penguji.
