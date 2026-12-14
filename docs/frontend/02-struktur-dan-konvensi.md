# Struktur dan konvensi frontend

| Lokasi                                                                     | Peran                     |
| -------------------------------------------------------------------------- | ------------------------- |
| `resources/js/app.tsx`                                                     | Titik masuk Inertia React |
| `resources/js/pages/`                                                      | Halaman Inertia           |
| `resources/js/lib/`                                                        | Utilitas klien bersama    |
| `resources/js/types/`                                                      | Tipe TypeScript           |
| `resources/js/actions/`, `resources/js/routes/`, `resources/js/wayfinder/` | Hasil generasi Wayfinder  |
| `resources/css/app.css`                                                    | Entry stylesheet          |

Ikuti gaya berkas yang sudah ada sebelum menambah konvensi baru. Simpan kode yang hanya diperlukan satu halaman dekat halaman tersebut; pindahkan ke kode bersama ketika ada kebutuhan nyata. Pertahankan markup semantik, aksesibilitas, responsivitas, dan penanganan state error/loading yang sesuai.

Halaman rekap wali kelas berada di `resources/js/pages/lms/homeroom-attendance.tsx`; filter kelas/periode dan bulan menggunakan query GET/Wayfinder, dengan error filter dan empty state saat belum ada siswa atau presensi. Kontrak props ringkasan/detail tetap dipertahankan setelah migrasi pembacaan ke schema sesi/record bersama. Tanggal adalah tanggal sesi sekolah; perbedaan waktu pencatatan record tidak memindahkan hari/bulan pada laporan.

Pemeriksaan: `npm run check`, `npm run types:check`, dan `npm run build` bila perubahan memengaruhi bundel. Jangan menyunting keluaran Wayfinder secara manual.
