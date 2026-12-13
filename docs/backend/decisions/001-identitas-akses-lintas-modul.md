# ADR-B001 — Identitas dan akses lintas modul

**Status:** Diterima

**Tanggal:** 2026-12-13

**Tiket:** #2 · P-01

## Konteks

Fitur mendatang membutuhkan akun yang dapat memiliki akses berbeda di PKL, SPMB, dan LMS, serta akun super admin yang dapat memasuki modul tanpa menerima role modul secara otomatis. Saluri menggunakan satu tabel pengguna dan relasi role many-to-many yang dibatasi modul. Starter Laravel belum memiliki model akses atau guard tersebut.

## Keputusan

- Pertahankan satu tabel `users`; gunakan session guard `pkl`, `spmb`, dan `lms` yang semuanya memakai provider pengguna yang sama.
- Simpan modul dan role di `modules` dan `roles`; hubungkan pengguna melalui `user_role` dengan metadata pemberi dan waktu penugasan.
- Simpan status aktif, status super admin, kewajiban ganti sandi, dan avatar sebagai atribut pengguna. Akun nonaktif tidak dapat memakai akses modul maupun hak super admin.
- Izinkan super admin aktif memasuki modul tanpa role modul, tetapi jangan melewati pemeriksaan role spesifik ketika route mensyaratkannya.
- Terapkan pemeriksaan route di server melalui middleware `module.access` dan `super-admin`. Tidak ada akun administrator atau kredensial bawaan yang dibuat oleh migrasi.

## Konsekuensi

- Role dengan kode sama tetap terpisah antar modul; satu pengguna bisa memiliki beberapa role.
- Perubahan skema dapat dibatalkan lewat migrasi, tetapi data role pengguna harus diperhitungkan sebelum rollback.
- Autentikasi halaman login, alur reset/ganti sandi, serta CRUD penetapan role belum termasuk tiket fondasi ini dan memerlukan tiket implementasi lanjut.
- Test feature memverifikasi izin role per modul, penolakan akun nonaktif, dan akses super admin.

## Rujukan

- Issue [#2](https://github.com/aussenseiter-Vs/systematicArchitectureLaravel/issues/2)
- `config/auth.php`, `app/Models/User.php`, `app/Http/Middleware/EnsureModuleAccess.php`
- Migrasi `add_access_fields_to_users_table` dan `create_modules_roles_and_user_role_tables`
- Implementasi pembanding Saluri: `../../../Saluri/app/Http/Middleware/` dan migrasi `../../../Saluri/database/migrations/2024_01_01_000002_create_module_role_access_tables.php`
- [ADR-G001 — Laravel untuk backend dan React untuk frontend](../../decisions/001-laravel-dan-react.md)
