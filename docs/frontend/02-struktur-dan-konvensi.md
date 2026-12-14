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

Pemeriksaan: `npm run check`, `npm run types:check`, dan `npm run build` bila perubahan memengaruhi bundel. Jangan menyunting keluaran Wayfinder secara manual.

Halaman administrasi PKL berada di `resources/js/pages/pkl/admin/` dan menggunakan `PklAdminLayout` untuk navigasi antardaftar siswa, pembimbing, tempat PKL, dan arsip MoU. Tempat praktik menggunakan kontrak mitra publik yang sama (`business_field`), dan data arsip mengikuti kontrak MoU bersama (`starts_on`, `ends_on`, `description`, `original_file_name`).
