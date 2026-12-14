# Arsitektur frontend

## Kondisi saat ini

`resources/js/app.tsx` menginisialisasi aplikasi Inertia. Landing page ada di `resources/js/pages/welcome.tsx`; route `home` dan entry publik modul pada `routes/web.php` menampilkannya bersama halaman `resources/js/pages/modules/entry.tsx`. Middleware `app/Http/Middleware/HandleInertiaRequests.php` membagikan nama aplikasi dan pengguna yang terautentikasi sebagai props bersama.

Halaman profil bersama berada di `resources/js/pages/profile/edit.tsx` dan menerima data akun dari route profil terautentikasi pada tiap guard modul. Form menggunakan `useForm`, sementara URL mutasi dihasilkan oleh Wayfinder.

Tugas LMS berada di `resources/js/pages/lms/tasks/`: daftar kelas dipaginasi, halaman detail menampilkan instruksi serta pengumpulan yang telah dibatasi server, dan form bersama mengatur tugas/waktu buka-tutup. Guru dapat mengubah/menghapus tugas dan menilai revisi jawaban; siswa membentuk kelompok, mengirim teks/tautan/berkas, serta membaca jawaban/nilai sendiri atau kelompoknya. Hanya ketua mendapat form kirim kelompok. Form memakai Wayfinder, label input, loading/error/upload progress, konfirmasi penghapusan, dan method spoofing untuk perubahan multipart. Deskripsi/jawaban disajikan sebagai teks; tautan eksternal HTTP/HTTPS memakai `noopener noreferrer`, unduhan privat memakai `a`, bukan visit Inertia. Tautan daftar berasal dari route tugas sendiri, tanpa menyalin halaman kelas/login di PR lain.
Daftar kelas guru dan mapel siswa memakai halaman bersama `resources/js/pages/lms/classes/index.tsx`, dengan props `audience`, kelas siswa, filter tervalidasi, dan pagination penugasan dari server. Form GET memakai fungsi Wayfinder `lms.guru.kelas.index` atau `lms.siswa.kelas.index`, menampilkan error per field dan loading state. Kartu menampilkan kelas, mapel, nama guru, serta jumlah siswa aktif khusus guru; empty state membedakan siswa belum punya kelas dari hasil filter kosong. Kartu menyediakan tautan Wayfinder Materi dan Tugas sesuai audience dan ID penugasan; kedua halaman menyediakan tautan kembali ke daftar kelas dengan tahun ajaran/semester penugasan. Tidak ada tautan palsu menuju presensi/nilai yang belum terintegrasi pada branch ini. Dashboard/login LMS tetap menjadi cakupan tiket #22.
Materi guru/siswa berada di `resources/js/pages/lms/materials/`. Halaman bersama menampilkan konten atau alasan terkunci yang diputuskan server; guru pemilik mendapat form tambah/ubah, pengaturan akses/berbagi, penggantian/penghapusan lampiran, dan konfirmasi penghapusan materi. Guru lain hanya membaca materi yang dibagikan. Siswa dapat menandai materi terbuka sebagai selesai. Form multipart menggunakan POST dengan method spoofing untuk perubahan, Wayfinder, error/loading/progress states, serta elemen berlabel. Deskripsi ditampilkan sebagai teks, tautan referensi dibatasi HTTP/HTTPS oleh server, dan unduhan memakai elemen `a` biasa menuju endpoint privat (bukan URL publik maupun kunjungan Inertia). Pagination dan empty state tersedia. Integrasi tombol dari daftar kelas #23 dapat dilakukan setelah kedua PR digabungkan; tiket ini tidak menyalin halaman kelas dari branch yang belum terintegrasi.

Dashboard super admin ada di `resources/js/pages/admin/dashboard.tsx`. Halaman ini hanya dapat diakses melalui route `admin.dashboard` yang dilindungi middleware `super-admin`; data statistiknya berasal dari props server, bukan query dari klien.

Portal LMS menggunakan `resources/js/pages/lms/login.tsx` untuk masuk dengan email atau NIS siswa dan halaman `resources/js/pages/lms/dashboard/{admin,teacher,student}.tsx` untuk menyajikan ringkasan tiap role. Navigasi profil dan logout menggunakan route Wayfinder. Alur tugas tersedia pada route kelas di atas; tautan kartu kelas diintegrasikan terpisah pada PR #57, sedangkan navigasi gradebook ada di #27. Integrasi #26 memakai riwayat #22 sebagai fondasi dashboard/login (normal merge, bukan sekadar retarget PR); urutan merge adalah #50 → #56 → #55, kemudian reader arsip #41. Jangan menutup tiket hanya karena CI lulus sebelum dependensi dan review selesai.

Pengelolaan siswa ada di `resources/js/pages/admin/students/index.tsx`. Halaman ini menggunakan props pagination Inertia, fungsi route Wayfinder untuk CRUD, reset sandi, unduh template, dan impor CSV; keadaan kosong ditampilkan saat belum ada siswa.

Pengelolaan guru ada di `resources/js/pages/admin/teachers/index.tsx`, dengan form akun, penugasan mengajar, dan wali kelas. Data dan otorisasi tetap ditentukan server; komponen hanya menyajikan props dan mengirim form melalui route Wayfinder.

Kenaikan kelas menggunakan halaman `resources/js/pages/admin/grade-promotions/index.tsx` untuk mengunduh template CSV dan mengunggah berkas, lalu `preview.tsx` untuk meninjau perubahan sebelum konfirmasi. Keduanya memakai route Wayfinder dan menampilkan empty/error states.

`vite.config.ts` menggabungkan plugin Inertia, React, Tailwind CSS, dan Wayfinder. `resources/js/actions`, `resources/js/routes`, dan `resources/js/wayfinder` berisi keluaran Wayfinder; jangan memperlakukan berkas hasil generasi sebagai sumber kebenaran route.

## Batas tanggung jawab

- Route, izin akses, validasi data, dan sumber data tetap menjadi tanggung jawab server.
- Halaman React menyajikan props dan menangani interaksi pengguna. Jangan menggandakan aturan otorisasi sebagai pengamanan yang hanya hidup di klien.
- Saat menambah navigasi atau form menuju backend, gunakan fungsi route/action Wayfinder, bukan URL hardcoded.
- OpenAPI di [`docs/openapi.yaml`](../openapi.yaml) hanya mencatat operasi HTTP API yang benar-benar disediakan, bukan navigasi halaman Inertia biasa.

Arsitektur fitur yang belum ada belum ditetapkan di sini. Catat keputusan baru yang hanya berlaku di frontend pada [decisions](./decisions/README.md).
