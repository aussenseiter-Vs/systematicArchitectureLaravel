# Integrasi navigasi kelas, materi, dan tugas LMS

Status: Diterapkan pada branch integrasi `integration/lms-class-navigation-gpt-1`.

## Kontrak

- Integrasi mempertahankan riwayat #23/PR #46, #25/PR #51, dan #26/PR #56 melalui merge, tanpa tabel/model tandingan.
- Kartu kelas memakai `audience` dari server untuk memilih `lms.guru.materi.index` / `lms.guru.tugas.index` atau padanan siswa, dengan ID penugasan yang sama.
- Halaman materi/tugas kembali ke daftar kelas dengan tahun ajaran dan semester penugasan, bukan periode default hari ini. Props daftar tugas menambahkan `academic_year` dan `semester`; props detail tugas tidak berubah.
- Tautan tidak memberi izin akses. Setiap tujuan tetap memeriksa policy, guru pemilik, serta siswa/kelas aktif saat request baru. Perpindahan kelas atau perubahan kepemilikan membatalkan akses lewat tautan lama.
- Tidak menambah tautan menuju presensi/nilai sebelum branch terkait terintegrasi; dashboard/login tetap dikelola #22 dan gradebook #27.

## Verifikasi dan urutan integrasi

`LmsClassNavigationTest` menguji daftar → tujuan untuk guru/siswa, periode lama, perpindahan kelas, dan akses guru lain. `tests/frontend/lms-class-navigation.test.tsx` merender komponen React dengan adapter Inertia dimock (bukan browser E2E), memakai route Wayfinder asli untuk memastikan href sesuai peran/penugasan dan tautan kembali mempertahankan periode.

Jalankan `npm run test:frontend` setelah generasi Wayfinder (`php artisan wayfinder:generate --with-form`); pemeriksaan ini juga termasuk `composer ci:check`. Tetap jalankan suite PHP, lint, TypeScript, PHPStan, dan build.

Test komponen memakai `vite.test.config.ts`, bukan plugin server Laravel, font, atau generasi aset. Konfigurasi terpisah mencegah pemeriksaan HMR Laravel menolak startup test saat `CI=true`, tanpa melewati proteksi lingkungan server.

PR integrasi menargetkan branch #56 dan juga memuat #46/#51 sebagai merge parents. Review/merge ketiga PR sumber lebih dahulu; setelah semuanya masuk `develop`, retarget PR integrasi ke `develop` untuk diff navigasi saja. Jangan squash/cherry-pick seluruh PR integrasi sebelum dependensi selesai karena akan menduplikasi fitur sumber. Tiket sumber tetap Review sampai pemilik menyetujui/merge; PR integrasi tidak menutup tiket secara otomatis.
