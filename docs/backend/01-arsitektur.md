# Arsitektur backend

## Kondisi saat ini

`routes/web.php` mendaftarkan route bernama `home` untuk halaman Inertia `welcome` dan route entry publik `pkl.entry`, `spmb.entry`, serta `lms.entry`. `app/Http/Middleware/HandleInertiaRequests.php` membagikan `name` dan `auth.user` ke frontend. Model pengguna ada di `app/Models/User.php`; test aplikasi ada di `tests/Feature` dan `tests/Unit`.

Route `admin.dashboard` menampilkan dashboard super admin melalui `Admin\DashboardController` dan middleware `super-admin`, dengan statistik ringkas yang dibagikan sebagai props Inertia. Pengelolaan akun dan role modul tersedia melalui route `admin.users.*`.

Route `admin.users.*` menyediakan daftar, pembuatan akun, dan sinkronisasi role modul melalui `Admin\UserAccessController`. Semua route dilindungi middleware `super-admin`; perubahan role mencatat admin pada pivot dan menjaga agar super admin aktif terakhir tidak dapat dicabut.

Route `admin.students.*` menyediakan CRUD data siswa, impor CSV berbasis template, unduhan template, dan reset sandi akun siswa. Setiap siswa memiliki akun `users` dengan role `siswa` pada modul LMS; seluruh operasi dibatasi middleware super admin dan request tervalidasi.

Route `admin.teachers.*` menyediakan pengelolaan akun guru LMS, penugasan mata pelajaran/kelas, serta penetapan wali kelas per periode. Penugasan memakai tabel terpisah dengan constraint unik per guru/periode dan per kelas/periode agar data ganda tidak tersimpan.

Route `admin.grade-promotions.*` menyediakan template CSV per kelas, pratinjau server-side, dan eksekusi kenaikan kelas. Data preview disimpan dalam session yang diikat ke admin dan kedaluwarsa setelah 30 menit; eksekusi memvalidasi ulang kelas siswa di dalam transaksi sebelum mengubah kelas/status, lalu mencatat ringkasan audit.

Fondasi akses lintas modul menggunakan satu tabel `users`, guard sesi `pkl`, `spmb`, dan `lms`, serta role yang dibatasi oleh modul melalui tabel `modules`, `roles`, dan `user_role`. Middleware `module.access:<modul>[,<role>...]` memeriksa status aktif, akses modul, dan role opsional; `super-admin` hanya mengizinkan akun aktif yang ditandai super admin. Tidak ada akun admin awal yang dibuat otomatis.

Route profil setiap modul memakai middleware akses modul dan controller bersama untuk mengubah nama, sandi, serta avatar akun yang sama. Email dan role tidak dapat diubah melalui fitur profil; upload avatar divalidasi dan disimpan pada disk `public`.

PKL memiliki login GET/POST (`pkl.login`, `pkl.login.process`), logout POST (`pkl.logout`), dan dashboard (`pkl.dashboard`). Login memverifikasi sandi dan akses PKL aktif **sebelum** membuat sesi guard `pkl`, dengan pesan gagal generik; lima kegagalan per email/IP mengunci percobaan 60 detik, ditambah batas 20 request per IP per menit. Sukses merotasi ID sesi/token CSRF dan membersihkan hitungan kegagalan. Tidak ada registrasi publik atau remember-me baru. Logout hanya menghapus sesi PKL pada perangkat ini lalu merotasi ID/token, tanpa menghapus sesi guard lain.

Dashboard memeriksa ulang akses setiap request. Admin PKL melihat jumlah akun PKL aktif dan pemberi persetujuan aktif (pengguna multi-role dihitung sekali); empat role persetujuan hanya mendapat identitas/peran sendiri dan ruang kerja persetujuan, tanpa statistik global. Super admin diarahkan ke panel bersama; middleware panel memilih guard super admin aktif, bukan akun reguler pertama yang kebetulan login. Props `auth.user` pada route modul memakai guard modul tersebut, sedangkan props panel dievaluasi setelah guard berwenang dipilih. Guest dashboard mengikuti kontrak `module.access` yang sudah ada (401), tanpa mengubah kontrak modul lain.

Dashboard PKL belum menampilkan penempatan/pengajuan karena alur itu menjadi cakupan tiket #16–#18. Data yang belum tersedia ditampilkan sebagai empty state, bukan angka nol hasil asumsi. Flag `must_change_password` ditampilkan sebagai pengingat menuju profil; tiket ini tidak mengklaim enforcement wajib ganti sandi.

Belum ada `routes/api.php` maupun endpoint API aplikasi yang bisa didokumentasikan sebagai operasi pada OpenAPI. Jangan menyimpulkan bahwa arsitektur API, autentikasi token, atau pemisahan domain NexxaEdu telah diadopsi proyek ini.

## Batas tanggung jawab

- Server menentukan route, validasi, otorisasi, dan data yang dibagikan ke halaman.
- Klien menangani presentasi serta interaksi, tanpa mengambil alih keputusan keamanan server.
- Ketika API ditambahkan, dokumentasikan request, respons, kegagalan, dan skema autentikasi **sesuai implementasi** di [`docs/openapi.yaml`](../openapi.yaml); sinkronkan dengan test.
- Catat keputusan yang mengubah kontrak lintas sisi di [decisions proyek](../decisions/README.md), bukan hanya di folder backend.
