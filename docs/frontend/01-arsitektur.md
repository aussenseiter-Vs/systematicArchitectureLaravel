# Arsitektur frontend

## Kondisi saat ini

`resources/js/app.tsx` menginisialisasi aplikasi Inertia. Landing page ada di `resources/js/pages/welcome.tsx`; route `home` dan entry publik modul pada `routes/web.php` menampilkannya bersama halaman `resources/js/pages/modules/entry.tsx`. Middleware `app/Http/Middleware/HandleInertiaRequests.php` membagikan nama aplikasi dan pengguna yang terautentikasi sebagai props bersama.

Halaman profil bersama berada di `resources/js/pages/profile/edit.tsx` dan menerima data akun dari route profil terautentikasi pada tiap guard modul. Form menggunakan `useForm`, sementara URL mutasi dihasilkan oleh Wayfinder.

Tugas LMS berada di `resources/js/pages/lms/tasks/`: daftar kelas dipaginasi, halaman detail menampilkan instruksi serta pengumpulan yang telah dibatasi server, dan form bersama mengatur tugas/waktu buka-tutup. Guru dapat mengubah/menghapus tugas dan menilai revisi jawaban; siswa membentuk kelompok, mengirim teks/tautan/berkas, serta membaca jawaban/nilai sendiri atau kelompoknya. Hanya ketua mendapat form kirim kelompok. Form memakai Wayfinder, label input, loading/error/upload progress, konfirmasi penghapusan, dan method spoofing untuk perubahan multipart. Deskripsi/jawaban disajikan sebagai teks; tautan eksternal HTTP/HTTPS memakai `noopener noreferrer`, unduhan privat memakai `a`, bukan visit Inertia. Tautan daftar berasal dari route tugas sendiri, tanpa menyalin halaman kelas/login di PR lain.

Dashboard super admin ada di `resources/js/pages/admin/dashboard.tsx`. Halaman ini hanya dapat diakses melalui route `admin.dashboard` yang dilindungi middleware `super-admin`; data statistiknya berasal dari props server, bukan query dari klien.

Portal LMS menggunakan `resources/js/pages/lms/login.tsx` untuk masuk dengan email atau NIS siswa dan halaman `resources/js/pages/lms/dashboard/{admin,teacher,student}.tsx` untuk menyajikan ringkasan tiap role. Dashboard guru menyediakan tautan Wayfinder langsung ke rekap nilai; profil dan logout juga memakai Wayfinder. Alur tugas tersedia pada route kelas di atas; tautan kartu kelas diintegrasikan terpisah pada PR #57. Riwayat #50 dan #56 telah digabung ke #55 dengan normal merge, bukan hanya retarget PR. Urutan merge adalah #50 → #56 → #55, kemudian reader arsip #41; jangan menutup tiket sebelum dependensi dan review selesai.

Pengelolaan siswa ada di `resources/js/pages/admin/students/index.tsx`. Halaman ini menggunakan props pagination Inertia, fungsi route Wayfinder untuk CRUD, reset sandi, unduh template, dan impor CSV; keadaan kosong ditampilkan saat belum ada siswa.

Pengelolaan guru ada di `resources/js/pages/admin/teachers/index.tsx`, dengan form akun, penugasan mengajar, dan wali kelas. Data dan otorisasi tetap ditentukan server; komponen hanya menyajikan props dan mengirim form melalui route Wayfinder.

Halaman `resources/js/pages/lms/teacher/grades/` menampilkan penugasan mengajar guru, konfigurasi bobot, rekap nilai berbobot (termasuk hasil submission kelompok untuk setiap anggota), ekspor Excel, serta pengelolaan arsip modul ajar privat. Data kelas, nilai akhir, dan otorisasi ditentukan server; klien memakai props Inertia dan URL Wayfinder.

Kenaikan kelas menggunakan halaman `resources/js/pages/admin/grade-promotions/index.tsx` untuk mengunduh template CSV dan mengunggah berkas, lalu `preview.tsx` untuk meninjau perubahan sebelum konfirmasi. Keduanya memakai route Wayfinder dan menampilkan empty/error states.

`vite.config.ts` menggabungkan plugin Inertia, React, Tailwind CSS, dan Wayfinder. `resources/js/actions`, `resources/js/routes`, dan `resources/js/wayfinder` berisi keluaran Wayfinder; jangan memperlakukan berkas hasil generasi sebagai sumber kebenaran route.

## Batas tanggung jawab

- Route, izin akses, validasi data, dan sumber data tetap menjadi tanggung jawab server.
- Halaman React menyajikan props dan menangani interaksi pengguna. Jangan menggandakan aturan otorisasi sebagai pengamanan yang hanya hidup di klien.
- Saat menambah navigasi atau form menuju backend, gunakan fungsi route/action Wayfinder, bukan URL hardcoded.
- OpenAPI di [`docs/openapi.yaml`](../openapi.yaml) hanya mencatat operasi HTTP API yang benar-benar disediakan, bukan navigasi halaman Inertia biasa.

Arsitektur fitur yang belum ada belum ditetapkan di sini. Catat keputusan baru yang hanya berlaku di frontend pada [decisions](./decisions/README.md).
