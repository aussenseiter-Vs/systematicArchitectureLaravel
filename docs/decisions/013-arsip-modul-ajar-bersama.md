# Arsip modul ajar bersama untuk guru dan admin

Status: Diterapkan pada revisi #13 oleh gpt-1.

## Masalah

Implementasi awal admin #13 membuat `TeachingModule` / `teaching_modules` dan membaca disk `public`. Writer guru #27 memakai `LessonPlanModule` / `lesson_plan_modules` serta disk `local` privat. Dua kontrak tersebut membuat arsip admin kosong meskipun guru sudah mengunggah dokumen.

## Keputusan

- Model, migrasi, dan kontrak berkas writer #27 menjadi sumber tunggal. Reader admin memakai `LessonPlanModule` yang sama; tidak menyalin metadata ataupun berkas.
- Model/tabel tandingan dari PR #41 yang belum digabung dihapus. Ini bukan migrasi konversi data produksi; bila branch awal pernah dipasang di lingkungan persisten, inventarisasi dan migrasikan data/berkas lamanya secara eksplisit sebelum deploy, jangan menjalankan reset database.
- Route/props admin tetap kompatibel: `admin.teaching-modules.index` dan `admin.teaching-modules.download({teachingModule})`. Parameter route yang sama sekarang terikat ke model kanonik.
- Middleware `super-admin` tetap wajib pada daftar dan unduhan. Guru/siswa/admin modul biasa tidak mendapat akses admin; route writer guru tidak diubah.
- Props tidak membawa `file_path`, nama file internal, atau identitas uploader. Nama guru/mapel/kelas dimuat sekaligus, dan pencarian/pagination tetap tersedia.
- Unduhan membaca disk `local` saja, memeriksa namespace file `lesson-plan-modules/<filename>.pdf|doc|docx`, memakai nama asli sebagai attachment, `nosniff`, dan cache privat/no-store. Tidak ada fallback ke disk publik.

## Dependensi dan verifikasi

PR #41 ditumpuk pada #55, yang juga membawa dependensi task/dashboard. Merge dependensi writer terlebih dahulu lalu retarget reader ke `develop`; diff model/migrasi terhadap writer harus kosong.

Lima test admin awal dipertahankan dengan fixture kanonik. Regresi tambahan mengunggah lewat route guru sesungguhnya, membaca/mengunduh lewat admin, lalu menghapus lewat guru dan memastikan arsip admin ikut hilang. Test lain mencakup path tidak sah, tidak ada fallback publik, role/status aktif, pagination/pencarian, props tanpa path, query count, dan empty state. Tidak mengklaim browser E2E.
