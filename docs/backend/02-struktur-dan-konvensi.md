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

Rekap absensi wali kelas berada di `HomeroomAttendanceController` dan hanya membaca data sesuai penugasan wali kelas (`homeroom_assignments`). Laporan memakai kontrak presensi bersama dari #12: `AttendanceRecord.attendance_session_id` → `AttendanceSession.teaching_assignment_id` dan `AttendanceSession.date`. Status serta waktu pencatatan berada pada record; tanggal laporan berasal dari sesi, bukan `recorded_at`/`created_at`. Tidak ada model/factory/migrasi presensi tandingan pada fitur wali kelas. Agregasi harian menggabungkan presensi lintas mata pelajaran dengan prioritas Hadir, lalu Alpa, Sakit, dan Izin; tidak adanya catatan tidak dianggap Alpa.

Filter ID penugasan/bulan divalidasi. Penugasan milik guru lain tidak memperluas scope: laporan kembali ke penugasan guru yang terautentikasi. Filter kelas, tahun ajaran, dan semester dipasang pada sesi lewat penugasan mengajar, termasuk saat membaca nama mapel dan detail harian; relasi dimuat sekaligus agar tidak ada query per baris. Keanggotaan siswa memakai kelas aktif saat ini, bukan riwayat enrollment. Fitur #28 ditumpuk pada fondasi schema #12, sama dengan writer QR/manual #24.

Tanggal hasil join dinormalisasi ke `Y-m-d` pada kedua reader (admin dan wali kelas). Batas bulan memakai awal bulan inklusif dan awal bulan berikutnya eksklusif agar sesi hari terakhir tidak hilang pada SQLite yang dapat menyimpan cast tanggal dengan bagian jam `00:00:00`.

Untuk perubahan PHP, jalankan `vendor/bin/pint --dirty --format agent`; jalankan test terfokus dengan `php artisan test --compact` dan analisis statis dengan `composer run types:check` bila relevan. Keputusan penambahan modul atau perubahan dependensi dicatat di [decisions](./decisions/README.md).
