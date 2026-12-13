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

Untuk perubahan PHP, jalankan `vendor/bin/pint --dirty --format agent`; jalankan test terfokus dengan `php artisan test --compact` dan analisis statis dengan `composer run types:check` bila relevan. Keputusan penambahan modul atau perubahan dependensi dicatat di [decisions](./decisions/README.md).

Administrasi PKL berada di `app/Http/Controllers/Pkl/` dan dilindungi role admin modul PKL. Data siswa memperluas model bersama `Student`; pembimbing dan tempat PKL memakai model terpisah. Berkas MoU disimpan privat pada disk `local`, dengan metadata pada `PklMemorandum`.

Pengajuan mandiri siswa disimpan di `PklPlacement` dan selalu dihubungkan ke profil siswa dari akun yang sedang login, bukan ID dari form. Kapasitas tempat diperiksa di dalam transaksi; surat rekomendasi hanya tersedia bagi admin PKL setelah status penempatan `approved`.

Persetujuan `PklPlacement` berjalan berurutan: wali kelas, guru BK, kesiswaan, lalu kepala jurusan. Wali kelas dan guru BK dibatasi oleh penugasan kelas aktif untuk tahun ajaran dan semester saat ini; keputusan, catatan, waktu, dan pengguna pencatat disimpan per tahap. Skema saat ini tidak memiliki relasi jurusan untuk penugasan kepala jurusan, sehingga role `kepala_jurusan` menjadi otorisasi tahap tersebut.
