# ADR-G026 — Tugas kelompok, jawaban, dan penilaian revisi

**Status:** Diterima

**Tanggal:** 2026-12-13

## Konteks

Tiket #26 memigrasikan tugas, kelompok, jawaban, dan penilaian. Rujukan Saluri menggandakan pengumpulan dan path berkas ke setiap anggota kelompok, yang mempersulit konsistensi nilai serta penghapusan berkas. Proyek sudah memiliki penugasan mengajar dan siswa; fitur gradebook #27 belum terintegrasi.

## Keputusan

- `LearningTask` milik satu `TeachingAssignment`. Guru pemilik mengelola instruksi, lampiran, deadline, waktu mulai opsional, dan penutupan manual. Tipe individu/kelompok tidak dapat diubah setelah ada kelompok atau jawaban.
- `TaskGroup` menyimpan ketua dan `TaskGroupMember` menyimpan anggota termasuk ketua. Pembuatan kelompok oleh siswa membatasi 2–8 siswa aktif dengan akun LMS siswa aktif pada kelas yang sama. Unique key tugas/siswa dan foreign key kelompok/tugas mencegah keanggotaan ganda atau lintas tugas. Anggota tidak dapat diedit melalui endpoint tiket ini.
- Satu `TaskSubmission` menyimpan jawaban individu **atau** jawaban bersama satu kelompok. Hanya ketua mengirim kelompok. Keanggotaan/status aktif diperiksa lagi saat mengirim; anggota yang pindah/kehilangan akses dapat membuat pengiriman kelompok tidak valid dan membutuhkan penanganan guru.
- Mulai/deadline/penutupan membatasi pengiriman dan pembentukan kelompok, bukan pembacaan instruksi atau jawaban yang sudah menjadi hak pengguna. Deadline bersifat inklusif. Seluruh waktu mengikuti zona aplikasi, keanggotaan memakai kelas saat ini, bukan riwayat enrollment.
- Nilai dan catatan kelompok disimpan sekali dan terlihat sama oleh seluruh anggota. Pengiriman ulang mengganti isi/lampiran, menaikkan revisi, serta mereset nilai, catatan, dan audit penilai. Guru mengirim revisi yang telah ditinjau; revisi usang ditolak. Tugas dikunci per transaksi untuk mengurutkan pengumpulan, pembentukan kelompok, perubahan tipe, dan penilaian.
- Berkas disimpan privat dengan whitelist MIME/ekstensi dan batas 10 MB, tanpa ekstraksi arsip ZIP di server. Tidak ada path di props atau URL publik. Policy unduhan memeriksa ulang guru/kelas/keanggotaan kelompok. Berkas baru dikompensasi saat transaksi gagal; pengiriman ulang dan penghapusan melalui controller membersihkan berkas lama.

## Konsekuensi

Gradebook #27 perlu memakai `TaskSubmission.score` untuk individu dan menggabungkannya dengan `TaskGroupMember` untuk kelompok. Tidak ada tabel nilai/jawaban kedua atau fan-out file per anggota. Audit saat ini menyimpan nilai terbaru, bukan riwayat semua nilai.

Penghapusan langsung lewat cascade administratif dapat meninggalkan berkas privat yang tidak lagi dapat diunduh; cleanup berkas yatim di luar controller merupakan pekerjaan pemeliharaan terpisah. Penghapusan siswa secara administratif mengikuti cascade yang ada, bukan error constraint yang memblokir CRUD siswa.

## Rujukan

- `app/Models/LearningTask.php`, `TaskGroup.php`, `TaskGroupMember.php`, `TaskSubmission.php`
- `app/Policies/LearningTaskPolicy.php`
- `app/Http/Controllers/Lms/LearningTaskController.php`
- `tests/Feature/LearningTaskTest.php`
