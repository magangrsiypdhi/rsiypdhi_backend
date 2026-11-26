# RSIY PDHI Backend

Dokumentasi singkat backend SIMRS RSIY PDHI.

## Teknologi

- Laravel 13 / PHP 8.3+
- Laravel Sanctum (SPA session + personal access token)
- SQL Server (`sqlsrv`)
- L5 Swagger (OpenAPI)
- PHPUnit
- Laravel Pint

## Kebutuhan

- PHP 8.3+
- Composer
- SQL Server beserta ODBC Driver 18
- Database `rsiypdhi_db` (atau sesuaikan `.env`)

## Setup

```bash
composer install
cp .env.example .env   # sesuaikan konfigurasi database & app
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Backend berjalan di `http://localhost:8000`.

## Environment Penting

```env
APP_NAME="RSIY PDHI"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=sqlsrv
DB_HOST=127.0.0.1
DB_PORT=1433
DB_DATABASE=rsiypdhi_db
DB_USERNAME=sa
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_COOKIE=rsiypdhi_session
FRONTEND_URL=http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=localhost:5173,localhost:3000,localhost:8000,127.0.0.1:5173,127.0.0.1:3000,127.0.0.1:8000
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

## Perintah

```bash
php artisan serve                  # jalankan development server
php artisan migrate                # jalankan migration
php artisan migrate:fresh --seed   # reset database + seed
php artisan db:seed                # jalankan seeder
php artisan db:seed --class=RsMenuSeeder --force
php artisan test                   # jalankan test
php artisan l5-swagger:generate    # generate dokumentasi Swagger
vendor/bin/pint                    # format kode PHP
```

## Struktur Project

```
app/
├── Enums/                   # RoleName
├── Exceptions/              # ServiceException
├── Http/
│   ├── Controllers/         # AuthController, DashboardLayoutController
│   ├── Responses/           # SuccessResponse, ErrorResponse
│   └── Services/            # AuthService, DashboardLayoutService
├── Models/                  # User, Role, UserRole, model RSIPDHI
├── OpenApi/                 # anotasi Swagger
└── Rules/                   # Recaptcha
database/
├── migrations/
├── seeders/
│   └── data/rs_menu.csv     # data master menu
└── factories/
routes/
└── api.php
```

## Autentikasi

- Tabel user memakai **`rs_user`** dengan primary key `user_id` (UUID).
- Login menggunakan **`user_name`**; request API tetap memakai field `username`.
- Password disimpan sebagai bcrypt. Login juga mendukung fallback MD5 legacy melalui kolom `md5`, lalu otomatis di-upgrade ke bcrypt.
- Akun terkunci setelah 3 percobaan login gagal (counter disimpan di cache, lalu `lock_status = 1`).
- Login sukses mengisi `login_status` dan `last_login`, serta mencatat log ke `rs_log_login`.
- Otorisasi memakai tabel `roles` + pivot `user_roles`.
- Middleware `role` (`EnsureUserHasRole`) membatasi route berdasarkan slug role pada `user_roles`, contoh pemakaian: `role:admin,dokter,perawat`.
- Login response menyertakan `data.roles`, sehingga frontend dapat menentukan halaman tujuan setelah login.

### Akun demo (setelah seeder)

| Username | Password | Role |
| --- | --- | --- |
| `admin` | `password` | admin |
| `dokter` | `password` | dokter |
| `perawat` | `password` | perawat |

## API

Base URL: `http://localhost:8000/api`

### Auth

| Method | Endpoint | Auth | Keterangan |
| --- | --- | --- | --- |
| POST | `/auth/register` | - | Registrasi user |
| POST | `/auth/login` | - | Login + reCAPTCHA |
| POST | `/auth/change-password` | - | Ubah password |
| GET | `/auth/current-user` | sanctum | User aktif + roles |
| POST | `/auth/logout` | sanctum | Logout |

### Dashboard Layout

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/dashboard/layout/menu-items` | List menu (default tree) |
| GET | `/dashboard/layout/menu-items?formatter=tree` | Menu berbentuk tree dengan `children` |
| GET | `/dashboard/layout/menu-items?formatter=list` | Menu datar tanpa `children` |

Semua endpoint menu memerlukan `auth:sanctum` dan role `admin`, `dokter`, atau `perawat`. Endpoint menu belum memfilter daftar menu berdasarkan role; middleware `role` hanya membatasi akses ke endpoint.

## Format Response

Sukses:

```json
{
    "ok": true,
    "status_code": 200,
    "message": "Success.",
    "data": {},
    "meta": {}
}
```

Error:

```json
{
    "ok": false,
    "status_code": 422,
    "message": "Validation error.",
    "errors": {}
}
```

## Database Penting

- `rs_user` — user/login, group, lock status, role rule.
- `sessions` — session Laravel, `user_id` mengarah ke `rs_user.user_id`.
- `personal_access_tokens` — token Sanctum.
- `roles`, `user_roles` — otorisasi.
- `rs_menu` — master menu (level 1–4).
- `rs_pasien`, `rs_medical_record` — pasien & rekam medis.
- `rs_pasien_medis`, `rs_medis_tindakan`, `rs_medis_detail` — rawat jalan.
- `rs_pasien_opname`, `rs_opname_tindakan`, `rs_opname_detail` — rawat inap.
- `rs_log_login`, `rs_log_login_dokter` — log login.
- `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### Menu Seeder

`RsMenuSeeder` membaca `database/seeders/data/rs_menu.csv`, menghapus isi `rs_menu`, lalu mengimpor ulang seluruh data menu (±371 baris). Data CSV mempertahankan `menu_no` sebagai string (contoh `0300`, `02114a`).

## Swagger

Generate dokumentasi:

```bash
php artisan l5-swagger:generate
```

Akses UI Swagger:

```text
http://localhost:8000/api/documentation
```

File JSON dihasilkan di `storage/api-docs/api-docs.json`.

## Testing

```bash
php artisan test
```

Test menggunakan SQLite in-memory sesuai `phpunit.xml`, jadi tidak membutuhkan SQL Server.

## Troubleshooting

### Schema database tidak sesuai

Jika migration lama sudah terlanjur berjalan dan struktur tabel berubah:

```bash
php artisan migrate:fresh --seed --force
```

Perintah ini menghapus seluruh data lalu membangun ulang schema + seeder.

### Login gagal karena `uniqueidentifier`

Pastikan `rs_user.user_id` bertipe UUID/`uniqueidentifier` dan login dikirim menggunakan `user_name`, bukan `user_id`.

### Konversi `menu_no`

Pastikan kolom `rs_menu.menu_no` bertipe string/`nvarchar`, bukan integer, karena data master memuat nilai seperti `02114a`.
