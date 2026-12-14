# Arsitektur backend

## Kondisi saat ini

`routes/web.php` mendaftarkan route bernama `home` untuk halaman Inertia `welcome` dan route entry publik `pkl.entry`, `spmb.entry`, serta `lms.entry`. `app/Http/Middleware/HandleInertiaRequests.php` membagikan `name` dan `auth.user` ke frontend. Model pengguna ada di `app/Models/User.php`; test aplikasi ada di `tests/Feature` dan `tests/Unit`.

Route `admin.dashboard` menampilkan dashboard super admin melalui `Admin\DashboardController` dan middleware `super-admin`, dengan statistik ringkas yang dibagikan sebagai props Inertia. Pengelolaan akun dan role modul tersedia melalui route `admin.users.*`.

Route publik `lms.login` menyediakan autentikasi email untuk staf dan email/NIS untuk siswa melalui guard sesi `lms`; akun aktif tetap harus memiliki akses modul LMS. Route `lms.dashboard` dilindungi `module.access:lms` dan menyajikan ringkasan berbeda untuk admin, guru, dan siswa berdasarkan role aktif. Data dashboard hanya memakai tabel yang sudah tersedia (siswa, penugasan mengajar, dan jadwal); halaman profil dan logout tetap memakai guard LMS.

Route `admin.users.*` menyediakan daftar, pembuatan akun, dan sinkronisasi role modul melalui `Admin\UserAccessController`. Semua route dilindungi middleware `super-admin`; perubahan role mencatat admin pada pivot dan menjaga agar super admin aktif terakhir tidak dapat dicabut.

Route `admin.students.*` menyediakan CRUD data siswa, impor CSV berbasis template, unduhan template, dan reset sandi akun siswa. Setiap siswa memiliki akun `users` dengan role `siswa` pada modul LMS; seluruh operasi dibatasi middleware super admin dan request tervalidasi.

Route `admin.teachers.*` menyediakan pengelolaan akun guru LMS, penugasan mata pelajaran/kelas, serta penetapan wali kelas per periode. Penugasan memakai tabel terpisah dengan constraint unik per guru/periode dan per kelas/periode agar data ganda tidak tersimpan.

Route `admin.teaching-modules.*` menyediakan arsip modul ajar untuk super admin, termasuk pencarian berdasarkan judul/nama guru dan unduhan file melalui route yang tetap dilindungi middleware `super-admin`. Reader memakai model/tabel `LessonPlanModule` / `lesson_plan_modules` dari writer #27 dan disk `local` privat yang sama; tidak ada tabel `teaching_modules` tandingan atau salinan berkas publik. Props tidak memuat path penyimpanan; unduhan memakai nama asli, namespace `lesson-plan-modules`, `nosniff`, dan cache privat/no-store. Modul ajar merupakan dokumen administratif guru, bukan materi belajar yang ditampilkan kepada siswa. PR #13 bergantung pada schema writer #27; merge fondasi tersebut sebelum reader dan retarget reader ke `develop` sesudahnya.

Route `admin.grade-promotions.*` menyediakan template CSV per kelas, pratinjau server-side, dan eksekusi kenaikan kelas. Data preview disimpan dalam session yang diikat ke admin dan kedaluwarsa setelah 30 menit; eksekusi memvalidasi ulang kelas siswa di dalam transaksi sebelum mengubah kelas/status, lalu mencatat ringkasan audit.

Route `lms.teacher.grades.*` menyediakan rekap nilai hanya untuk guru pemilik `TeachingAssignment`. Bobot tugas, STS, SAS, dan sikap disimpan per penugasan dengan total wajib 100%; STS/SAS dan predikat/catatan sikap disimpan per siswa. Rata-rata tugas memakai submission yang sudah dinilai dari alur `LearningTask`/`TaskSubmission`; nilai kelompok dihitung untuk setiap anggota pada `task_group_members` yang cocok dengan kelompok dan tugas, sedangkan submission individu memakai siswa pengirim. Nilai nol tetap dihitung, submission tanpa nilai (misalnya setelah pengumpulan ulang) dan tugas dari penugasan lain tidak disertakan. Nilai akhir dihitung server-side. Rekap bisa diekspor sebagai XLSX. Route `lms.teacher.lesson-plans.*` mengelola arsip modul ajar PDF/DOC/DOCX di disk privat; unggah, unduh, dan hapus selalu memeriksa kepemilikan penugasan sehingga siswa dan guru lain tidak memperoleh akses.

Fondasi akses lintas modul menggunakan satu tabel `users`, guard sesi `pkl`, `spmb`, dan `lms`, serta role yang dibatasi oleh modul melalui tabel `modules`, `roles`, dan `user_role`. Middleware `module.access:<modul>[,<role>...]` memeriksa status aktif, akses modul, dan role opsional; `super-admin` hanya mengizinkan akun aktif yang ditandai super admin. Tidak ada akun admin awal yang dibuat otomatis.

Route profil setiap modul memakai middleware akses modul dan controller bersama untuk mengubah nama, sandi, serta avatar akun yang sama. Email dan role tidak dapat diubah melalui fitur profil; upload avatar divalidasi dan disimpan pada disk `public`.

Tugas LMS memakai `LearningTask`, `TaskGroup`, `TaskGroupMember`, dan `TaskSubmission`. Route `lms.guru.tugas.*` membatasi pengelolaan serta penilaian pada guru pengampu; `lms.siswa.tugas.*` memeriksa siswa aktif, kelas saat ini, dan guru LMS aktif. Waktu mulai, penutupan guru, serta deadline diperiksa ulang di dalam transaksi pengumpulan. Instruksi tetap dapat dibaca setelah pengumpulan ditutup. Kelompok berisi 2–8 siswa kelas yang sama, satu kelompok per siswa per tugas, dan menyertakan pembuat sebagai ketua. Anggota tidak dapat diganti melalui API ini; hanya ketua dapat mengirim setelah seluruh anggota divalidasi ulang.

Satu `TaskSubmission` mewakili individu **atau** seluruh kelompok. Nilai 0–100, catatan, dan audit penilai disimpan sekali; pengiriman ulang menaikkan `revision` dan mengosongkan nilai/catatan/audit. Penilaian harus menyertakan revisi yang ditinjau agar jawaban baru tidak dinilai memakai form lama. Row lock tugas dan unique/composite foreign key menjaga keanggotaan, pengumpulan, serta penilaian. Gradebook #27 perlu menggabungkan pengumpulan kelompok dengan `TaskGroupMember`, bukan membuat tabel jawaban tandingan.

Lampiran instruksi/jawaban (maksimal 10 MB, whitelist MIME dan ekstensi) berada pada disk privat `local`. Props hanya mengirim indikator berkas; unduhan `lms.tasks.file` dan `lms.submissions.file` memeriksa policy, namespace path, serta memakai attachment, `nosniff`, dan cache privat/no-store. Hanya guru pemilik, pengirim individu, atau anggota kelompok yang berhak membaca jawaban. Penggantian/gagal transaksi membersihkan berkas terkait, dan penghapusan tugas melalui controller membersihkan seluruh lampiran. Kontrak serta batas cascade administratif dijelaskan di [ADR-G026](../decisions/026-tugas-kelompok-dan-penilaian.md).

Belum ada `routes/api.php` maupun endpoint API aplikasi yang bisa didokumentasikan sebagai operasi pada OpenAPI. Jangan menyimpulkan bahwa arsitektur API, autentikasi token, atau pemisahan domain NexxaEdu telah diadopsi proyek ini.

## Batas tanggung jawab

- Server menentukan route, validasi, otorisasi, dan data yang dibagikan ke halaman.
- Klien menangani presentasi serta interaksi, tanpa mengambil alih keputusan keamanan server.
- Ketika API ditambahkan, dokumentasikan request, respons, kegagalan, dan skema autentikasi **sesuai implementasi** di [`docs/openapi.yaml`](../openapi.yaml); sinkronkan dengan test.
- Catat keputusan yang mengubah kontrak lintas sisi di [decisions proyek](../decisions/README.md), bukan hanya di folder backend.
