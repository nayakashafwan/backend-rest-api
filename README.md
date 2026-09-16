# Backend API — Sistem Kepegawaian & Presensi (Face Recognition)

REST API untuk Sistem Kepegawaian Jenderal Solusi Digital (JSD), dibangun dengan **Laravel 13 (PHP 8.3+), MySQL 8, Laravel Sanctum, Spatie Permission, Spatie Activitylog**. Lihat `PRD-Backend-Laravel13-Sistem-Kepegawaian-JSD.md` untuk spesifikasi lengkap.

## Instalasi (database baru / kosong)

> Skema lengkap tersedia di `database/schema/mysql-schema.sql` (schema dump), sehingga `php artisan migrate` dapat dijalankan langsung pada database kosong tanpa perlu import SQL manual.

```bash
composer install
cp .env.example .env          # sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate --seed    # buat semua tabel + seed roles & permission
php artisan serve
```

Seeder akan mengisi:
- **5 role** (`super_admin`, `hr_admin`, `supervisor`, `employee`, `viewer`) dan **37 permission** sesuai PRD
- Master data minimal (department, position, location) dan akun admin untuk pengujian

## Akun admin default (hasil seeder)

| Email | Password | Role |
|---|---|---|
| `admin@test.com` | `password` | `super_admin` |

## Endpoint utama

Base path: `/api/v1` — autentikasi via `Authorization: Bearer <token>` (Sanctum).

```
POST /api/v1/auth/login          → token Sanctum
POST /api/v1/auth/logout         → hapus token
GET  /api/v1/me                  → profil karyawan login
POST /api/v1/face/consent        → persetujuan biometrik
POST /api/v1/face/enroll         → enrollment embedding wajah
POST /api/v1/attendance/check-in → presensi (face match + geofence + liveness)
GET  /api/v1/schedules/me        → jadwal saya
POST /api/v1/requests            → buat pengajuan
GET  /api/v1/notifications       → notifikasi
```

## Catatan teknis

- Primary key domain memakai **ULID** (`char(26)`); tabel presensi unik per `(employee_id, date)`.
- Migration tambahan (di atas skema existing) tersedia sebagai file migration biasa; perubahan skema bersifat **non-destruktif** sesuai PRD.
- Setiap endpoint dipetakan ke permission Spatie via middleware `can:`.
