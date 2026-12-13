# Struktur dan konvensi backend

| Lokasi                          | Peran saat ini                     |
| ------------------------------- | ---------------------------------- |
| `routes/web.php`                | Route halaman web                  |
| `app/Http/Controllers/`         | Lokasi controller HTTP             |
| `app/Http/Middleware/`          | Middleware, termasuk props Inertia |
| `app/Models/`                   | Model Eloquent                     |
| `app/Providers/`                | Konfigurasi layanan aplikasi       |
| `database/`                     | Migrasi, factory, dan seeder       |
| `tests/Feature/`, `tests/Unit/` | Test Pest                          |

Ikuti struktur Laravel yang ada sebelum menambah lapisan baru. Tempatkan validasi dan otorisasi pada batas server; hindari controller yang mencampur terlalu banyak tanggung jawab. Gunakan factory untuk data test dan periksa perubahan perilaku dengan test yang relevan.

Rekap absensi wali kelas berada di `HomeroomAttendanceController` dan hanya membaca data sesuai penugasan wali kelas (`homeroom_assignments`). `AttendanceRecord` menyimpan status per siswa, penugasan mengajar, dan tanggal; agregasi harian menggabungkan presensi lintas mata pelajaran dengan prioritas Hadir, lalu Alpa, Sakit, dan Izin.

Untuk perubahan PHP, jalankan `vendor/bin/pint --dirty --format agent`; jalankan test terfokus dengan `php artisan test --compact` dan analisis statis dengan `composer run types:check` bila relevan. Keputusan penambahan modul atau perubahan dependensi dicatat di [decisions](./decisions/README.md).
