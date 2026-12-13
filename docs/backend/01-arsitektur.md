# Arsitektur backend

## Kondisi saat ini

`routes/web.php` mendaftarkan route bernama `home` untuk halaman Inertia `welcome` dan route entry publik `pkl.entry`, `spmb.entry`, serta `lms.entry`. `app/Http/Middleware/HandleInertiaRequests.php` membagikan `name` dan `auth.user` ke frontend. Model pengguna ada di `app/Models/User.php`; test aplikasi ada di `tests/Feature` dan `tests/Unit`.

Route `admin.dashboard` menampilkan dashboard super admin melalui `Admin\DashboardController` dan middleware `super-admin`, dengan statistik ringkas yang dibagikan sebagai props Inertia. Pengelolaan akun dan role modul tersedia melalui route `admin.users.*`.

Route `admin.users.*` menyediakan daftar, pembuatan akun, dan sinkronisasi role modul melalui `Admin\UserAccessController`. Semua route dilindungi middleware `super-admin`; perubahan role mencatat admin pada pivot dan menjaga agar super admin aktif terakhir tidak dapat dicabut.

Route `admin.students.*` menyediakan CRUD data siswa, impor CSV berbasis template, unduhan template, dan reset sandi akun siswa. Setiap siswa memiliki akun `users` dengan role `siswa` pada modul LMS; seluruh operasi dibatasi middleware super admin dan request tervalidasi.

Route `admin.teachers.*` menyediakan pengelolaan akun guru LMS, penugasan mata pelajaran/kelas, serta penetapan wali kelas per periode. Penugasan memakai tabel terpisah dengan constraint unik per guru/periode dan per kelas/periode agar data ganda tidak tersimpan.

Daftar kelas/mapel LMS tersedia melalui `lms.guru.kelas.index` (`/lms/guru/kelas`, role `guru`) dan `lms.siswa.kelas.index` (`/lms/siswa/kelas`, role `siswa`). Keduanya memakai guard `lms`, memeriksa ulang role/status aktif, dan memvalidasi filter tahun ajaran, semester, pencarian kelas/mapel, serta nomor halaman. Super admin tidak melewati syarat role halaman personal. Guru hanya mendapat penugasan miliknya dan jumlah siswa aktif per kelas, bukan daftar identitas siswa. Siswa harus terhubung ke data `Student` aktif; hanya penugasan kelasnya dengan guru LMS aktif yang dikirim, tanpa email guru atau data siswa lain. Parameter kelas/guru/pengguna dari URL tidak dapat mengganti scope server.

Halaman dipaginasi 12 penugasan dengan pengurutan stabil. Nama guru di-eager-load; jumlah siswa dihitung dalam query, bukan query per kartu. Tahun/semester default mengikuti waktu aplikasi (Juli–Desember Ganjil, Januari–Juni Genap). Keanggotaan memakai `Student.class_name` **saat ini**, termasuk saat memilih periode lama; ini bukan riwayat perpindahan kelas. Siswa tanpa record aktif ditolak 403, sedangkan siswa tanpa kelas mendapat empty state. Props identitas halaman dipilih eksplisit dari guard LMS agar tidak tertukar dengan sesi web lain. Tidak ada endpoint materi, tugas, nilai, atau presensi baru dalam tiket #23.

Route `admin.grade-promotions.*` menyediakan template CSV per kelas, pratinjau server-side, dan eksekusi kenaikan kelas. Data preview disimpan dalam session yang diikat ke admin dan kedaluwarsa setelah 30 menit; eksekusi memvalidasi ulang kelas siswa di dalam transaksi sebelum mengubah kelas/status, lalu mencatat ringkasan audit.

Fondasi akses lintas modul menggunakan satu tabel `users`, guard sesi `pkl`, `spmb`, dan `lms`, serta role yang dibatasi oleh modul melalui tabel `modules`, `roles`, dan `user_role`. Middleware `module.access:<modul>[,<role>...]` memeriksa status aktif, akses modul, dan role opsional; `super-admin` hanya mengizinkan akun aktif yang ditandai super admin. Tidak ada akun admin awal yang dibuat otomatis.

Route profil setiap modul memakai middleware akses modul dan controller bersama untuk mengubah nama, sandi, serta avatar akun yang sama. Email dan role tidak dapat diubah melalui fitur profil; upload avatar divalidasi dan disimpan pada disk `public`.

Belum ada `routes/api.php` maupun endpoint API aplikasi yang bisa didokumentasikan sebagai operasi pada OpenAPI. Jangan menyimpulkan bahwa arsitektur API, autentikasi token, atau pemisahan domain NexxaEdu telah diadopsi proyek ini.

## Batas tanggung jawab

- Server menentukan route, validasi, otorisasi, dan data yang dibagikan ke halaman.
- Klien menangani presentasi serta interaksi, tanpa mengambil alih keputusan keamanan server.
- Ketika API ditambahkan, dokumentasikan request, respons, kegagalan, dan skema autentikasi **sesuai implementasi** di [`docs/openapi.yaml`](../openapi.yaml); sinkronkan dengan test.
- Catat keputusan yang mengubah kontrak lintas sisi di [decisions proyek](../decisions/README.md), bukan hanya di folder backend.
