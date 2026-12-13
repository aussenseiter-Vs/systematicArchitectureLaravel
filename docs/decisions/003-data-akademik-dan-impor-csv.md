# ADR-G003 — Data akademik dan impor mata pelajaran CSV

**Status:** Diterima  
**Tanggal:** 2026-12-13

## Konteks

Port fitur jurusan, kelas, dan mata pelajaran Saluri memerlukan CRUD relasional serta impor massal. Aplikasi tujuan memakai Laravel, Inertia, dan React, dan belum memiliki pustaka Excel pada dependensi backend. Menambah paket Excel hanya untuk satu alur impor menambah dependensi dan beban pemeliharaan.

## Keputusan

- Simpan jurusan, kelas, dan mata pelajaran pada tabel Laravel tersendiri dengan foreign key, batasan unik, dan aturan hapus yang menjaga data terkait.
- Kelola ketiganya melalui halaman React/Inertia dan endpoint yang dibatasi middleware super-admin.
- Gunakan CSV dengan template yang dapat diunduh untuk impor mata pelajaran. Validasi setiap baris dan hubungkan jurusan bila `jurusan_id` diisi; kode mapel yang sudah ada diperbarui (upsert).
- Jangan menerima XLS/XLSX sampai ada kebutuhan produk dan keputusan dependensi yang menyertainya.

## Konsekuensi

Pengguna dapat mengelola struktur akademik tanpa membuka akses bagi role lain. CSV dapat dibuat dan diedit menggunakan aplikasi spreadsheet umum, tetapi berkas XLS/XLSX harus disimpan sebagai CSV sebelum diimpor. Uji fitur mencakup otorisasi, validasi, integritas relasi, penghapusan yang dibatasi, dan impor.

## Rujukan

- `database/migrations/*create_jurusans_table.php`
- `database/migrations/*create_kelas_table.php`
- `database/migrations/*create_mata_pelajarans_table.php`
- `app/Http/Controllers/Admin/`
- `resources/js/pages/admin/academic/`
- Issue #9 dan implementasi referensi Saluri.
