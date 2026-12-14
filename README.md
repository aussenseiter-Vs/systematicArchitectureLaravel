# Systematic Architecture Laravel

Aplikasi Laravel 13 dengan Inertia 3, React 19, TypeScript, dan Tailwind CSS 4. Portal awal menyediakan landing page serta pintu masuk placeholder ke modul PKL, SPMB, dan LMS; lihat [dokumentasi proyek](docs/README.md) untuk arsitektur, aturan kode, dan catatan keputusan.

Fitur presensi LMS untuk guru dan siswa tersedia pada rute `/lms/teacher/assignments/{id}/attendance` dan `/lms/student/attendance`. Guru dapat membuka sesi QR dinamis, mencatat presensi manual, dan meninjau roster; siswa dapat memindai QR atau melihat riwayat pribadi. Sesi QR berlaku selama satu jam dan token bertanda tangan berganti tiap 30 detik.

## Prasyarat

- PHP 8.3 atau lebih baru, beserta ekstensi yang diperlukan Laravel dan SQLite
- Composer
- Node.js dan npm yang kompatibel dengan dependensi di `package.json`
- SQLite (konfigurasi bawaan menggunakan `database/database.sqlite`)

## Menjalankan secara lokal

Jalankan perintah berikut dari root proyek:

1. **Pasang dependensi PHP dan JavaScript.**

    ```bash
    composer install
    npm install
    ```

2. **Siapkan konfigurasi lingkungan.**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

    Secara bawaan `.env.example` memakai `DB_CONNECTION=sqlite`. Buat file database jika belum ada:

    ```bash
    touch database/database.sqlite
    ```

    Jika memakai database lain, ubah `DB_CONNECTION` dan pengaturan terkait di `.env` sebelum menjalankan migrasi. Jangan commit `.env`.

3. **Buat tabel database.**

    ```bash
    php artisan migrate
    ```

4. **Jalankan server, worker antrean, log, dan Vite bersama-sama.**

    ```bash
    composer run dev
    ```

    Buka alamat pada `APP_URL` di `.env` (secara bawaan `http://localhost:8000`). Hentikan proses dengan `Ctrl+C`.

Sebagai alternatif, `composer run setup` menjalankan instalasi dependensi, pembuatan `.env` jika belum ada, pembuatan key, migrasi, dan build frontend dalam satu perintah. Perhatikan bahwa skrip ini menjalankan migrasi dengan `--force`; untuk instalasi pertama yang ingin diperiksa langkah demi langkah, gunakan instruksi manual di atas.

## Opsional: Laravel Boost untuk pengguna AI agent

Proyek ini **sudah mencantumkan** `laravel/boost` sebagai dependensi development di `composer.json`. Setelah `composer install`, Anda tidak perlu mengunduhnya lagi. Jika bekerja dari salinan proyek yang belum menyertakan Boost, unduh secara opsional dengan `composer require laravel/boost --dev`. Untuk mengonfigurasi integrasi AI agent (panduan, skills, dan MCP), jalankan:

```bash
php artisan boost:install --guidelines --skills --mcp --no-interaction
```

Konfigurasi proyek di `boost.json` menyebut agent OpenCode dan Pi. Periksa perubahan konfigurasi yang dihasilkan sebelum commit. Instalasi Boost ini opsional untuk menjalankan aplikasi; perintah di atas memerlukan dependensi development, jadi jangan gunakan `composer install --no-dev` jika ingin memakainya.

## Pemeriksaan

```bash
php artisan test --compact
npm run check
npm run types:check
composer run types:check
```

Kontrak API, bila endpoint API aplikasi sudah diimplementasikan, dicatat di [`docs/openapi.yaml`](docs/openapi.yaml).
