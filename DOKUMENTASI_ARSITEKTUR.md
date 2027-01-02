# Dokumentasi Arsitektur Sistem
**Backend SIMRS RSIY PDHI (Rawat Jalan)**  
Proyek: `rsiypdhi_backend`  
Tanggal: 2 Januari 2026  
Versi Dokumen: 1.0

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen
Dokumen ini menjelaskan arsitektur sistem backend RSIY PDHI yang digunakan untuk mendukung proses layanan Rawat Jalan pada SIMRS. Dokumen mencakup gambaran teknologi, struktur aplikasi, pola arsitektur, komponen utama, integrasi, keamanan, serta mekanisme deployment.

### 1.2 Ruang Lingkup
Ruang lingkup dokumentasi ini meliputi:
- Arsitektur aplikasi backend (Laravel).
- Antarmuka Web (Inertia/SPA) dan REST API.
- Modul autentikasi, dashboard, dan rawat jalan (pasien, rekam medis, entry pemeriksaan, asesmen awal).
- Lapisan data (SQL Server, schema `rs`).
- Keamanan, konfigurasi, dan deployment.

---

## 2. Gambaran Sistem
RSIY PDHI Backend adalah aplikasi Laravel yang berfungsi sebagai backend SIMRS untuk modul Rawat Jalan. Sistem menyediakan dua antarmuka akses yang berjalan dalam satu aplikasi yang sama:

- **Antarmuka Web (Inertia):** halaman dashboard berbasis Inertia.js + React untuk pengguna internal (dokter/perawat/admin) dengan autentikasi session.
- **Antarmuka REST API (`/api`):** endpoint JSON untuk konsumsi klien eksternal/SPA dengan autentikasi Laravel Sanctum (token).

Kedua antarmuka ini menggunakan domain service yang sama sehingga aturan bisnis tetap terpusat dan konsisten.

---

## 3. Teknologi & Stack

| Komponen | Teknologi | Keterangan |
|---|---|---|
| Bahasa | PHP `^8.4` | Runtime backend utama. |
| Framework | Laravel `^13.17` | Framework aplikasi (routing, DI, ORM, middleware). |
| Autentikasi API | Laravel Sanctum `^4.0` | Token-based auth untuk endpoint `/api`. |
| Autentikasi Web | Session (guard `web`) | Session-based auth untuk halaman Inertia. |
| Frontend Web | Inertia.js (`inertia-laravel ^3.8`) + React 19 | SPA hybrid: server-side routing Laravel, UI React. |
| Build Tool | Vite `^8` + `@vitejs/plugin-react` | Bundling aset frontend (TypeScript/React). |
| UI/Styling | Tailwind CSS `^4`, shadcn/base-ui, lucide-react | Komponen UI dan styling. |
| Database | Microsoft SQL Server (`sqlsrv`) | Database utama; schema `rs` (tabel `RS_*`). |
| Dokumentasi API | L5 Swagger (`darkaonline/l5-swagger ^11.4`) | Generasi OpenAPI/Swagger. |
| Testing | PHPUnit `^12.5` | Unit & feature test. |
| Code Style | Laravel Pint `^1.27` | Formatter kode PHP. |
| Containerization | Docker, Docker Compose | Packaging dan orkestrasi layanan. |

---

## 4. Arsitektur Tingkat Tinggi

Aplikasi menggunakan pola arsitektur berlapis (layered architecture) dengan pemisahan antarmuka (API vs Web/Inertia) namun berbagi logika bisnis yang sama di lapisan Service.

### 4.1 Diagram Arsitektur (Logis)

```text
┌─────────────────────────────────────────────────────────────────────┐
│                           KLIEN / PENGGUNA                          │
│  ┌────────────────────────────┐   ┌──────────────────────────────┐  │
│  │  Browser (Web Inertia SPA) │   │  API Client (Mobile/Ext SPA) │  │
│  │  React + Inertia.js        │   │  HTTP JSON + Bearer Token    │  │
│  └─────────────┬──────────────┘   └──────────────┬───────────────┘  │
└────────────────┼─────────────────────────────────┼──────────────────┘
                 │ HTTPS (Session Cookie)          │ HTTPS (Sanctum Token)
                 ▼                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│                     LARAVEL APPLICATION (rsiypdhi_backend)           │
│                                                                     │
│  ┌─────────────────────────┐     ┌──────────────────────────────┐   │
│  │   Routes (web.php)      │     │     Routes (api.php)         │   │
│  │   /dashboard/...        │     │     /api/...                 │   │
│  └───────────┬─────────────┘     └──────────────┬───────────────┘   │
│              ▼                                  ▼                   │
│  ┌─────────────────────────┐     ┌──────────────────────────────┐   │
│  │  Inertia Controllers    │     │     API Controllers          │   │
│  │  (Inertia*Controller)   │     │     (*Controller)            │   │
│  └───────────┬─────────────┘     └──────────────┬───────────────┘   │
│              └──────────────┬───────────────────┘                   │
│                             ▼                                       │
│  ┌──────────────────────────────────────────────────────────────┐   │
│  │                 Middleware (Cross-cutting)                    │   │
│  │  auth / auth:sanctum | ensureUser | ensureWebUser            │   │
│  │  EnsureMedisDateIsToday | HandleInertiaRequests              │   │
│  └──────────────────────────────────────────────────────────────┘   │
│                             ▼                                       │
│  ┌──────────────────────────────────────────────────────────────┐   │
│  │                    Service Layer (Domain Logic)               │   │
│  │  AuthService, PasienService, EntryPemeriksaanService,         │   │
│  │  AsesmenAwalService, CopyRekamMedisService, ...              │   │
│  └───────────┬──────────────────────────────┬───────────────────┘   │
│              ▼                              ▼                       │
│  ┌───────────────────────┐      ┌──────────────────────────────┐    │
│  │  Helpers / Utilities  │      │  Models (Eloquent, rs.*)     │    │
│  │  EntryPemeriksaanHelper│      │  RsPeriksa, RsPasienMedis,.. │    │
│  │  PasienHelper, etc.   │      │  + Query Builder (DB::table)  │    │
│  └───────────────────────┘      └──────────────┬───────────────┘    │
│                                                ▼                    │
│  ┌──────────────────────────────────────────────────────────────┐   │
│  │  Response Layer: SuccessResponse / ErrorResponse (JSON)       │   │
│  └──────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────┬───────────────────────────────────┘
                                  ▼
                    ┌────────────────────────────┐
                    │  Microsoft SQL Server      │
                    │  Database: rsiypdhi_db     │
                    │  Schema: rs (RS_* tables)  │
                    └────────────────────────────┘

Integrasi eksternal:
  - SDMWS Webservice (encrypt/hash password): SDMWS_ENCRYPT_URL
```

### 4.2 Pola Request (Alur Umum)
Alur permintaan tipikal (contoh: simpan anamnesa):

1. Klien mengirim request HTTP ke route (`web`/`api`) beserta parameter (mis. `trx_id`, `pasien_id`) dan payload.
2. Middleware memvalidasi autentikasi (session/Sanctum) dan konteks (`EnsureUser`/`EnsureWebUser`, `EnsureMedisDateIsToday`).
3. Controller melakukan validasi input (`Validator`) dan mengekstrak konteks user (`dr_id`) dari request attributes.
4. Controller memanggil method pada Service yang relevan.
5. Service menjalankan logika bisnis dan mengakses data melalui Query Builder (`DB::table`) dan/atau Eloquent Model pada schema `rs`.
6. Hasil dikembalikan sebagai `SuccessResponse` (JSON) dengan struktur standar `{ ok, status_code, message, data, meta }`.
7. Jika terjadi error, exception handler global merender `ErrorResponse` (JSON) untuk request `webservice/*` atau request yang `expectsJson()`.

---

## 5. Komponen Arsitektur

### 5.1 Routing
Routing dipisahkan menjadi dua berkas:
- `routes/web.php` — route web berbasis Inertia (prefix `/dashboard`, `/login`, dll). Mengembalikan response Inertia/redirect.
- `routes/api.php` — route REST API (diprefix `/api` oleh konfigurasi bootstrap). Mengembalikan JSON.

Konfigurasi routing dipusatkan di `bootstrap/app.php` (`withRouting`) dengan `apiPrefix: 'api'` dan health check `/up`.

### 5.2 Controller
Controller dibagi menjadi dua kelompok dengan tanggung jawab berbeda:
- **API Controller** (`app/Http/Controllers/*Controller.php`): menangani request API, validasi, pemanggilan service, dan mengembalikan `SuccessResponse` JSON. Contoh: `AuthController`, `EntryPemeriksaanController`, `PasienController`, `AsesmenAwalController`.
- **Inertia Controller** (`app/Http/Controllers/Inertia/*`): menangani request web, memanggil service, dan mengembalikan `Inertia::render` / redirect untuk halaman SPA. Contoh: `InertiaEntryPemeriksaanController`, `InertiaPasienController`, `InertiaAuthController`.

Pola ini menjaga controller tetap tipis (*thin controller*): validasi + delegasi ke service + pembungkusan response.

### 5.3 Service Layer
Service (`app/Http/Services/*Service.php`) berisi logika bisnis utama dan orkestrasi akses data. Ciri utama:
- Di-inject ke controller melalui constructor (*dependency injection*).
- Menggunakan Query Builder (`DB::table`) dan/atau Eloquent Model untuk akses data.
- Melempar exception (mis. `InvalidArgumentException` / `ServiceException`) untuk kondisi bisnis yang tidak valid.
- Contoh: `EntryPemeriksaanService` menangani pengambilan/simpan anamnesa, vital sign, diagnosa, prosedur, resep, tindakan, dan submit pemeriksaan.

### 5.4 Helper / Utility
Helper (`app/Http/Helpers/*`) berisi fungsi pendukung pemformatan/transformasi data yang dapat digunakan ulang oleh service, misalnya:
- `EntryPemeriksaanHelper` untuk format riwayat anamnesa.
- `PasienHelper` untuk kebutuhan data pasien.
- `SdmwsPasswordHasherHelper` untuk hashing/verifikasi password via SDMWS.

### 5.5 Model (Data Access)
Model Eloquent berada di `app/Models` dan merepresentasikan tabel-tabel domain SIMRS (umumnya pada schema `rs` di SQL Server). Model digunakan bersama Query Builder sesuai kebutuhan query.

Contoh kelompok model:
- **Master/Referensi:** `RsPoli`, `RsDokter`, `RsIcd`, `RsMasterItem`, `RsKamar`, `RsPerusahaan`, `RsMenu`, `Group`.
- **Pasien & Kunjungan:** `RsPasien`, `RsPasienMedis`, `RsPeriksa`, `RsKunjungan`, `RsAntriPoli`, `AntrianPendaftaran`.
- **Klinis Rawat Jalan:** `RsDiagnosa`, `RsDiagnosaDokter`, `RsProcedure`, `RsResep`, `RsMedisDetail`, `RsMedicalRecord`, `RsAssRawatJalan`, `RsAssGizi`, `RsAssJatuh`, `RsSkrining`, `RsTindakanMcu`.
- **Penunjang/Lainnya:** `RsLabHasil`, `RsMasterRadiologi`, `RsResepRacik`, `RsSurat*`, `Ina*` (klaim/grouper), `User`/`RsUser` & `RsLogLogin`.

### 5.6 Response & Error Handling
Aplikasi menggunakan format respons JSON yang konsisten:
- **`SuccessResponse`** (`app/Http/Responses/SuccessResponse.php`):
  ```json
  { "ok": true, "status_code": 200, "message": "...", "data": {}, "meta": {} }
  ```
- **`ErrorResponse`** (`app/Http/Responses/ErrorResponse.php`): format error terstandar (dipakai oleh exception handler & middleware).

Penanganan exception global dikonfigurasi di `bootstrap/app.php`:
- Request ke `webservice/*` atau request yang `expectsJson()` akan selalu dirender sebagai JSON.
- `Throwable` (selain `HttpResponseException`) pada konteks tersebut dirender melalui `ErrorResponse::from($e)`.
- Request web non-JSON tetap mengikuti perilaku default Laravel (halaman error).

### 5.7 Middleware
Middleware kunci yang digunakan:

| Middleware / Alias | Fungsi |
|---|---|
| `auth:sanctum` | Autentikasi API berbasis token Sanctum. |
| `auth` | Autentikasi web berbasis session. |
| `ensureUserMiddleware` (`EnsureUser`) | Memastikan user terautentikasi, memuat current user via `AuthService`, menyimpan ke request attribute `getCurrentUser`. |
| `ensureWebUserMiddleware` (`EnsureWebUser`) | Memastikan konteks user web valid untuk akses halaman Inertia. |
| `ensureUserHasGroupMiddleware` (`EnsureUserHasGroups`) | Otorisasi berbasis group/role user. |
| `EnsureMedisDateIsToday` | Membatasi aksi entry pemeriksaan/asesmen hanya untuk kunjungan medis pada tanggal hari ini (guard integritas data klinis). |
| `HandleInertiaRequests` | Middleware Inertia untuk share data (props) ke frontend. |
| `trustProxies(*)` | Memercayai proxy (penting untuk deployment di belakang load balancer/reverse proxy). |
| `statefulApi()` | Mengaktifkan stateful API Sanctum (SPA cookie-based) bila dipakai. |

---

## 6. Modul Fungsional Utama

### 6.1 Autentikasi & Otorisasi
- Login/logout, current user, ganti password (API & Web).
- API: Sanctum personal access token; Web: session guard.
- User disimpan pada tabel `rs_user` (primary key `user_id`, bukan UUID).
- Password di-hash/diverifikasi melalui API SDMWS (`SdmwsPasswordHasherHelper`) dengan fallback legacy (bcrypt/MD5) dan mekanisme upgrade hash saat login berhasil.
- Proteksi akun: lock status setelah percobaan gagal berulang; pencatatan log login (`rs_log_login`) dan riwayat password (`rs_history_password`).
- Otorisasi berbasis group (`rs_group` / `rs_group_menu`) melalui middleware `EnsureUserHasGroups` / role.

### 6.2 Dashboard
- Penyediaan daftar menu dashboard berdasarkan hak akses user (`DashboardLayoutController`/`DashboardLayoutService`).

### 6.3 Rawat Jalan - Pasien
- Daftar pasien rawat jalan (list, list dokter) dan banner pasien.
- Riwayat kunjungan, detail kunjungan, dan data lab/radiologi pasien.

### 6.4 Rawat Jalan - Entry Pemeriksaan
- Pencatatan pemeriksaan oleh dokter/perawat meliputi: **Anamnesa**, **Vital Sign**, **Permasalahan Medis & Sasaran**, **Diagnosa & Kasus (ICD)**, **Prosedur (ICD-9 CM)**, **Resep Obat**, **Tindakan/Billing**.
- Dukungan histori kunjungan, lihat/copy resep histori, serta submit pemeriksaan.
- Dilengkapi endpoint pencarian master (diagnosa, prosedur, obat, tindakan) untuk pengisian form.
- Aksi tulis dibatasi oleh middleware `EnsureMedisDateIsToday` untuk memastikan entri dilakukan pada tanggal kunjungan yang sesuai.

### 6.5 Rawat Jalan - Asesmen Awal
- Asesmen keperawatan, pengkajian keperawatan, risiko jatuh & skrining gizi, psikososial, spiritual, dan asesmen lanjutan (pencegahan risiko jatuh).
- Mendukung rekonsiliasi obat, diagnosa keperawatan, dan operasi copy data relevan (mis. copy diagnosa laboratorium).

### 6.6 Copy Rekam Medis
- Fitur copy data dari kunjungan sebelumnya (subjektif, objektif, diagnosa, procedure) untuk mempercepat pengisian rekam medis, dengan guard tanggal medis.

---

## 7. Arsitektur Data

### 7.1 Database
- **DBMS:** Microsoft SQL Server (driver `sqlsrv`).
- **Nama database default:** `rsiypdhi_db` (dapat diubah via `.env`).
- **Koneksi default dapat dialihkan:** `USE_EXTERNAL_DB=true` -> koneksi `sqlsrv_b` (`DB_B_*`), jika `false` -> `DB_CONNECTION` (default `sqlsrv`).
- **Schema utama:** `rs` (tabel diberi prefix `RS_*`, contoh: `rs.RS_PERIKSA`, `rs.RS_PASIEN_MEDIS`, `rs.RS_PASIEN`).

### 7.2 Pola Akses Data
- **Eloquent Model** untuk representasi entitas dan relasi.
- **Query Builder** (`Illuminate\Support\Facades\DB`) untuk query kompleks/join langsung ke tabel schema `rs` (banyak dipakai di Service).
- **Transaksi database** (`DB` transaction) digunakan pada operasi simpan yang bersifat atomik (sesuai kebutuhan service).

### 7.3 Konfigurasi Pendukung Data
- Session, cache, dan queue menggunakan driver database (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`) sesuai konfigurasi `.env` contoh.
- Migrations tersedia di `database/migrations`; terdapat seeder data master (mis. `database/seeders/data/rs_menu.csv`).

---

## 8. Keamanan

| Aspek | Implementasi |
|---|---|
| Autentikasi API | Laravel Sanctum (Bearer token) pada route `/api` dengan middleware `auth:sanctum`. |
| Autentikasi Web | Session guard (`auth`) untuk route `/dashboard`. |
| Otorisasi | Middleware `ensureUserHasGroupMiddleware` / role berbasis group user (`rs_group`). |
| Proteksi Password | Hash/verifikasi via SDMWS encrypt API; fallback bcrypt/MD5 legacy + upgrade hash; riwayat password disimpan. |
| Proteksi Akun | Lock status setelah percobaan login gagal berulang; log login. |
| Konteks User | `EnsureUser` memuat current user dan menyimpan ke request attribute (`getCurrentUser`) untuk audit/konteks `dr_id`. |
| CSRF | Proteksi CSRF Laravel untuk web; endpoint `/api/csrf-token` disediakan untuk SPA cross-site. |
| Guard Data Klinis | `EnsureMedisDateIsToday` membatasi perubahan data pemeriksaan pada tanggal medis hari ini. |
| Validasi Input | `Validator` pada controller (aturan `required`/`string`/`nullable`, dll) sebelum diproses service. |
| Transport/Proxy | `trustProxies(*)` untuk operasi benar di belakang reverse proxy/HTTPS terminator. |

---

## 9. Deployment & Operasional

### 9.1 Konfigurasi Lingkungan
Konfigurasi utama melalui file `.env`. Variabel penting:
- Koneksi DB SQL Server (`DB_*`), `USE_EXTERNAL_DB`.
- Session/cache/queue (`SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`).
- Frontend & Sanctum (`FRONTEND_URL`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_COOKIE`).
- Integrasi SDMWS (`SDMWS_ENCRYPT_URL`).
- `APP_URL`, `APP_ENV`, `APP_DEBUG`.

### 9.2 Docker
- `Dockerfile` tersedia untuk membangun image aplikasi.
- `docker-compose.yml` tersedia untuk orkestrasi layanan (aplikasi dan dependensinya).
- `docker-entrypoint.sh` digunakan sebagai entrypoint container.

### 9.3 Perintah Operasional

| Kebutuhan | Perintah |
|---|---|
| Instal dependensi | `composer install && npm install` |
| Setup awal | `composer run setup` |
| Menjalankan dev server | `php artisan serve` / `composer run dev` |
| Migrasi database | `php artisan migrate --seed` |
| Menjalankan test | `php artisan test --compact` |
| Format kode | `vendor/bin/pint --dirty --format agent` |
| Generate Swagger | `php artisan l5-swagger:generate` |
| Build frontend | `npm run build` |

---

## 10. Struktur Direktori (Ringkas)

```text
rsiypdhi_backend/
├── app/
│   ├── Exceptions/                 # ServiceException
│   ├── Http/
│   │   ├── Controllers/            # API controllers (Auth, Pasien, EntryPemeriksaan, ...)
│   │   │   └── Inertia/            # Web/Inertia controllers (Inertia*Controller)
│   │   ├── Helpers/                # Helper/formatter (EntryPemeriksaanHelper, PasienHelper, ...)
│   │   ├── Middleware/              # EnsureUser, EnsureWebUser, EnsureMedisDateIsToday, ...
│   │   ├── Responses/              # SuccessResponse, ErrorResponse
│   │   └── Services/               # Business logic services (*Service)
│   ├── Models/                     # Eloquent models (Rs*, Ina*, User/Group, ...)
│   └── Providers/
├── bootstrap/
│   └── app.php                     # Konfigurasi routing, middleware, exception handling
├── config/                         # Konfigurasi aplikasi (auth, database, sanctum, cors, ...)
├── database/
│   ├── migrations/                 # Migrasi skema
│   ├── seeders/                    # Seeder (termasuk data/rs_menu.csv)
│   └── factories/
├── resources/                      # Frontend Inertia/React (views, js/ts, css)
├── routes/
│   ├── api.php                     # Endpoint REST API (/api/*)
│   ├── web.php                     # Route web Inertia (/dashboard/*)
│   └── console.php
├── tests/                          # Unit & Feature tests (PHPUnit)
├── public/                         # Entry point (index.php) & aset publik
├── Dockerfile
├── docker-compose.yml
├── docker-entrypoint.sh
├── composer.json
├── package.json
└── vite.config.js
```

---

## 11. Catatan & Rekomendasi
- **Konsistensi pola:** pertahankan pola Controller -> Service -> (Helper/Model) agar logika bisnis tetap terpusat dan mudah diuji.
- **Keamanan data klinis:** pertahankan guard `EnsureMedisDateIsToday` dan validasi server-side pada seluruh endpoint tulis.
- **Kinerja query:** karena banyak query langsung ke tabel `rs` (join besar), pastikan indeks pada kolom kunci (`PASIEN_ID`, `MEDIS_ID`/`TRX_ID`, `DATETIME_MEDIS`) tersedia di database.
- **Dokumentasi API:** pertahankan anotasi/hasil generate L5 Swagger agar kontrak API terdokumentasi.
- **Pengujian:** tambahkan/pertahankan feature test untuk alur kritis (login, entry pemeriksaan, submit, copy rekam medis) sesuai perubahan perilaku.

---
*— Akhir Dokumen —*
