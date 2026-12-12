# Arsitektur backend

## Kondisi saat ini

`routes/web.php` mendaftarkan route bernama `home` untuk halaman Inertia `welcome`. `app/Http/Middleware/HandleInertiaRequests.php` membagikan `name` dan `auth.user` ke frontend. Model pengguna ada di `app/Models/User.php`; test aplikasi ada di `tests/Feature` dan `tests/Unit`.

Belum ada `routes/api.php` maupun endpoint API aplikasi yang bisa didokumentasikan sebagai operasi pada OpenAPI. Jangan menyimpulkan bahwa arsitektur API, autentikasi token, atau pemisahan domain NexxaEdu telah diadopsi proyek ini.

## Batas tanggung jawab

- Server menentukan route, validasi, otorisasi, dan data yang dibagikan ke halaman.
- Klien menangani presentasi serta interaksi, tanpa mengambil alih keputusan keamanan server.
- Ketika API ditambahkan, dokumentasikan request, respons, kegagalan, dan skema autentikasi **sesuai implementasi** di [`docs/openapi.yaml`](../openapi.yaml); sinkronkan dengan test.
- Catat keputusan yang mengubah kontrak lintas sisi di [decisions proyek](../decisions/README.md), bukan hanya di folder backend.
