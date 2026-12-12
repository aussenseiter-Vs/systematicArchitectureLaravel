# Konvensi lintas codebase

Dokumen ini mengatur kebiasaan kerja bersama; standar kualitas kode ada di [code-rule.md](./code-rule.md). Konvensi yang hanya berlaku pada satu sisi ada di [frontend](../frontend/02-struktur-dan-konvensi.md) atau [backend](../backend/02-struktur-dan-konvensi.md).

## Penempatan dan penamaan

- Ikuti nama dan struktur berkas yang sudah ada sebelum memperkenalkan pola baru. Gunakan nama yang menjelaskan maksud, bukan singkatan yang hanya diketahui pembuatnya.
- Letakkan perubahan di sisi yang memiliki tanggung jawab: route, validasi, dan otorisasi pada backend; halaman dan interaksi pada frontend.
- Jangan menyunting berkas hasil generasi Wayfinder (`resources/js/actions`, `resources/js/routes`, `resources/js/wayfinder`) atau kode vendor secara manual.

## Kontrak dan dokumentasi

- Gunakan nama route Laravel dan fungsi Wayfinder saat menghubungkan frontend ke backend; hindari URL aplikasi hardcoded.
- Dokumentasikan endpoint API yang **sudah diimplementasikan** di [`docs/openapi.yaml`](../openapi.yaml); halaman Inertia biasa bukan endpoint API dalam spesifikasi ini.
- Bedakan fakta implementasi, usulan, dan keputusan. Catat keputusan yang berdampak pada kedua sisi di [docs/decisions](../decisions/README.md); keputusan lokal masuk folder `decisions/` masing-masing.
- Saat mengganti keputusan, pertahankan catatan lama dengan status *Digantikan* dan tautkan keputusan baru.

## Perubahan dan verifikasi

- Sertakan test yang relevan untuk perilaku baru atau perubahan perilaku; jangan menganggap lint dan type check sebagai pengganti test.
- Jalankan pemeriksaan yang terkait dengan perubahan: `npm run check`, `npm run types:check`, `composer run types:check`, atau `php artisan test --compact` sesuai sisi yang terdampak.
- Perbarui dokumentasi yang menjelaskan perilaku atau struktur yang berubah; jangan mencatat rencana sebagai kemampuan yang sudah tersedia.
