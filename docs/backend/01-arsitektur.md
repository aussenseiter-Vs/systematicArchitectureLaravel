# Arsitektur backend

## Kondisi saat ini

`routes/web.php` mendaftarkan route bernama `home` untuk halaman Inertia `welcome` dan route entry publik `pkl.entry`, `spmb.entry`, serta `lms.entry`. `app/Http/Middleware/HandleInertiaRequests.php` membagikan `name` dan `auth.user` ke frontend. Model pengguna ada di `app/Models/User.php`; test aplikasi ada di `tests/Feature` dan `tests/Unit`.

Route `admin.dashboard` menampilkan dashboard super admin melalui `Admin\DashboardController` dan middleware `super-admin`, dengan statistik ringkas yang dibagikan sebagai props Inertia. Pengelolaan akun dan role modul tersedia melalui route `admin.users.*`.

Route publik `lms.login` menyediakan autentikasi email untuk staf dan email/NIS untuk siswa melalui guard sesi `lms`; akun aktif tetap harus memiliki akses modul LMS. Route `lms.dashboard` dilindungi `module.access:lms` dan menyajikan ringkasan berbeda untuk admin, guru, dan siswa berdasarkan role aktif. Data dashboard hanya memakai tabel yang sudah tersedia (siswa, penugasan mengajar, dan jadwal); halaman profil dan logout tetap memakai guard LMS.

Route `admin.users.*` menyediakan daftar, pembuatan akun, dan sinkronisasi role modul melalui `Admin\UserAccessController`. Semua route dilindungi middleware `super-admin`; perubahan role mencatat admin pada pivot dan menjaga agar super admin aktif terakhir tidak dapat dicabut.

Route `admin.students.*` menyediakan CRUD data siswa, impor CSV berbasis template, unduhan template, dan reset sandi akun siswa. Setiap siswa memiliki akun `users` dengan role `siswa` pada modul LMS; seluruh operasi dibatasi middleware super admin dan request tervalidasi.

Route `admin.teachers.*` menyediakan pengelolaan akun guru LMS, penugasan mata pelajaran/kelas, serta penetapan wali kelas per periode. Penugasan memakai tabel terpisah dengan constraint unik per guru/periode dan per kelas/periode agar data ganda tidak tersimpan.

Daftar kelas/mapel LMS tersedia melalui `lms.guru.kelas.index` (`/lms/guru/kelas`, role `guru`) dan `lms.siswa.kelas.index` (`/lms/siswa/kelas`, role `siswa`). Keduanya memakai guard `lms`, memeriksa ulang role/status aktif, dan memvalidasi filter tahun ajaran, semester, pencarian kelas/mapel, serta nomor halaman. Super admin tidak melewati syarat role halaman personal. Guru hanya mendapat penugasan miliknya dan jumlah siswa aktif per kelas, bukan daftar identitas siswa. Siswa harus terhubung ke data `Student` aktif; hanya penugasan kelasnya dengan guru LMS aktif yang dikirim, tanpa email guru atau data siswa lain. Parameter kelas/guru/pengguna dari URL tidak dapat mengganti scope server.

Halaman dipaginasi 12 penugasan dengan pengurutan stabil. Nama guru di-eager-load; jumlah siswa dihitung dalam query, bukan query per kartu. Tahun/semester default mengikuti waktu aplikasi (Juli–Desember Ganjil, Januari–Juni Genap). Keanggotaan memakai `Student.class_name` **saat ini**, termasuk saat memilih periode lama; ini bukan riwayat perpindahan kelas. Siswa tanpa record aktif ditolak 403, sedangkan siswa tanpa kelas mendapat empty state. Props identitas halaman dipilih eksplisit dari guard LMS agar tidak tertukar dengan sesi web lain. Tidak ada endpoint materi, tugas, nilai, atau presensi baru dalam tiket #23.

Route `admin.grade-promotions.*` menyediakan template CSV per kelas, pratinjau server-side, dan eksekusi kenaikan kelas. Data preview disimpan dalam session yang diikat ke admin dan kedaluwarsa setelah 30 menit; eksekusi memvalidasi ulang kelas siswa di dalam transaksi sebelum mengubah kelas/status, lalu mencatat ringkasan audit.

Fondasi akses lintas modul menggunakan satu tabel `users`, guard sesi `pkl`, `spmb`, dan `lms`, serta role yang dibatasi oleh modul melalui tabel `modules`, `roles`, dan `user_role`. Middleware `module.access:<modul>[,<role>...]` memeriksa status aktif, akses modul, dan role opsional; `super-admin` hanya mengizinkan akun aktif yang ditandai super admin. Tidak ada akun admin awal yang dibuat otomatis.

Route profil setiap modul memakai middleware akses modul dan controller bersama untuk mengubah nama, sandi, serta avatar akun yang sama. Email dan role tidak dapat diubah melalui fitur profil; upload avatar divalidasi dan disimpan pada disk `public`.

Tugas LMS memakai `LearningTask`, `TaskGroup`, `TaskGroupMember`, dan `TaskSubmission`. Route `lms.guru.tugas.*` membatasi pengelolaan serta penilaian pada guru pengampu; `lms.siswa.tugas.*` memeriksa siswa aktif, kelas saat ini, dan guru LMS aktif. Waktu mulai, penutupan guru, serta deadline diperiksa ulang di dalam transaksi pengumpulan. Instruksi tetap dapat dibaca setelah pengumpulan ditutup. Kelompok berisi 2–8 siswa kelas yang sama, satu kelompok per siswa per tugas, dan menyertakan pembuat sebagai ketua. Anggota tidak dapat diganti melalui API ini; hanya ketua dapat mengirim setelah seluruh anggota divalidasi ulang.

Satu `TaskSubmission` mewakili individu **atau** seluruh kelompok. Nilai 0–100, catatan, dan audit penilai disimpan sekali; pengiriman ulang menaikkan `revision` dan mengosongkan nilai/catatan/audit. Penilaian harus menyertakan revisi yang ditinjau agar jawaban baru tidak dinilai memakai form lama. Row lock tugas dan unique/composite foreign key menjaga keanggotaan, pengumpulan, serta penilaian. Gradebook #27 perlu menggabungkan pengumpulan kelompok dengan `TaskGroupMember`, bukan membuat tabel jawaban tandingan.

Lampiran instruksi/jawaban (maksimal 10 MB, whitelist MIME dan ekstensi) berada pada disk privat `local`. Props hanya mengirim indikator berkas; unduhan `lms.tasks.file` dan `lms.submissions.file` memeriksa policy, namespace path, serta memakai attachment, `nosniff`, dan cache privat/no-store. Hanya guru pemilik, pengirim individu, atau anggota kelompok yang berhak membaca jawaban. Penggantian/gagal transaksi membersihkan berkas terkait, dan penghapusan tugas melalui controller membersihkan seluruh lampiran. Kontrak serta batas cascade administratif dijelaskan di [ADR-G026](../decisions/026-tugas-kelompok-dan-penilaian.md).
Materi LMS dikelola guru melalui `lms.guru.materi.*`; daftar siswa ada pada `lms.siswa.materi.index`, penyelesaian pada `lms.siswa.materi.complete`, dan unduhan terotorisasi pada `lms.materials.file`. `LearningMaterialPolicy` memeriksa guard/role, kepemilikan penugasan, siswa aktif, keanggotaan kelas saat ini, serta status guru sumber. Mode bebas, berurutan, manual, dan terjadwal diterapkan ulang pada unduhan dan penyelesaian, bukan hanya pada UI. Berbagi lintas kelas hanya berlaku untuk mapel, tahun ajaran, dan semester yang sama; guru penerima hanya dapat membaca, bukan mengubah.

Lampiran maksimal 10 MB disimpan pada disk `local` privat, dengan nama acak dan whitelist MIME/ekstensi. Props tidak mengandung path penyimpanan; materi terkunci tidak mengirim deskripsi, tautan, atau akses lampiran. Penggantian menyimpan metadata dalam transaksi dan membersihkan unggahan baru jika transaksi gagal; lampiran lama dihapus setelah sukses. Penghapusan materi membersihkan lampiran dan completion terkait. Daftar dipaginasi 12 item, menggunakan subquery pendahulu dan completion siswa yang diambil sekaligus untuk menghindari query per kartu. Kontrak akses/penyimpanan, urutan, dan batas cleanup dicatat pada [ADR-G025](../decisions/025-materi-lms-privat.md).

Belum ada `routes/api.php` maupun endpoint API aplikasi yang bisa didokumentasikan sebagai operasi pada OpenAPI. Jangan menyimpulkan bahwa arsitektur API, autentikasi token, atau pemisahan domain NexxaEdu telah diadopsi proyek ini.

## Batas tanggung jawab

- Server menentukan route, validasi, otorisasi, dan data yang dibagikan ke halaman.
- Klien menangani presentasi serta interaksi, tanpa mengambil alih keputusan keamanan server.
- Ketika API ditambahkan, dokumentasikan request, respons, kegagalan, dan skema autentikasi **sesuai implementasi** di [`docs/openapi.yaml`](../openapi.yaml); sinkronkan dengan test.
- Catat keputusan yang mengubah kontrak lintas sisi di [decisions proyek](../decisions/README.md), bukan hanya di folder backend.
