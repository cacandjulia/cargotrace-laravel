# CargoTrace — Panduan Pasang di Laragon (dari nol)

Dibuat oleh **Caca Nurul Dwi Julia**.

## 1. Buat project Laravel
Laragon → klik kanan → **Quick app → Laravel** → nama: `cargotrace`.
(Atau di Terminal Laragon: `composer create-project laravel/laravel cargotrace`)
Project ada di `C:\laragon\www\cargotrace`.

## 2. Buat database
Laragon → **Database** (HeidiSQL) → buat database baru bernama `cargotrace` (utf8mb4).

## 3. Atur .env
Buka `.env` di project, samakan dengan isi `ENV_TAMBAHAN.txt`.

## 4. Pasang Sanctum (untuk REST API)
Di Terminal Laragon, masuk folder project:
```
cd C:\laragon\www\cargotrace
php artisan install:api
```
Kalau ditanya "run all pending migrations?" jawab **no**.

## 5. Salin file dari zip ini
Ekstrak zip, lalu **timpa** ke folder project (pilih "Replace / Timpa semua").
Folder yang ikut: `app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `tests`.

## 6. Jalankan migrasi + data demo
```
php artisan migrate:fresh --seed
```

## 7. Buka
`http://cargotrace.test` (atau `php artisan serve` lalu `http://127.0.0.1:8000`).
Internet harus aktif (peta, cuaca, kurs, font, dan Tailwind dimuat online).

## Akun
| Peran | Email | Kata sandi |
|---|---|---|
| Administrator | caca@gmail.com | cacabaikhati |
| Operator | operator@cargotrace.test | password123 |
| Pelanggan | global@contoh.test (juga tech@, retail@, alpha@, omega@) | password123 |

Ganti kata sandi sebelum hosting publik (atur `ADMIN_PASSWORD` di `.env` sebelum seeding).

## Jalankan test
```
php artisan test
```

## Fitur sesuai PPT
Login & role (admin/operator/customer), shipment lifecycle + validasi transisi status,
tracking timeline, ETA/delay rule (LOW/MEDIUM/HIGH), exception, peta Leaflet + OpenStreetMap,
cuaca (Open-Meteo), dashboard dari database, search/filter/sort/pagination, notifikasi,
audit log, REST API (Sanctum), automated tests.

Tambahan: kurs real-time, kalkulator ongkir 28 negara, peta dunia berlapis
(jalan, medan sungai/hutan, satelit, mode gelap, jalur pelayaran, radar hujan).

## REST API (Postman)
Kirim header `Accept: application/json`.
1. `POST /api/login` {email, password} → ambil `token`
2. Header `Authorization: Bearer <token>`
3. `GET /api/shipments`, `POST /api/shipments`, `GET /api/shipments/{id}/tracking`, dst.
Endpoint lengkap ada di `routes/api.php`.

## Hosting
- Hosting dengan PHP 8.2+ dan MySQL: upload project, arahkan document root ke folder `public`,
  isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`), jalankan
  `composer install --no-dev`, `php artisan key:generate`, `php artisan migrate --seed`.
- `.env` jangan di-commit ke GitHub.

## Catatan jujur
- Data pengiriman adalah data demo (sintetis) sesuai batas scope di PPT.
- Ongkir adalah estimasi simulasi, bukan tarif resmi kurir.
- Dokumentasi untuk dikumpulkan (README, ERD, Postman) masih perlu kamu lengkapi dalam bahasa Inggris sesuai PPT.
