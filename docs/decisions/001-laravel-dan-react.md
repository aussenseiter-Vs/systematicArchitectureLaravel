# ADR-G001 — Laravel untuk backend dan React untuk frontend

**Status:** Diterima
**Tanggal:** 2026-12-12

## Konteks

Proyek membutuhkan tempat yang jelas untuk route, pengolahan data, validasi, dan otorisasi di server, serta antarmuka yang dapat disusun dari komponen dan menangani interaksi di browser. Pilihannya antara lain membangun halaman sepenuhnya di server, membuat frontend terpisah yang berkomunikasi melalui API, atau menghubungkan halaman frontend langsung dengan route server.

Kode awal proyek sudah menggunakan Laravel, React, dan Inertia. Keputusan ini mencatat alasan mempertahankan kombinasi tersebut sebagai dasar pengembangan; ini bukan klaim bahwa seluruh fitur produk sudah dibangun atau bahwa alternatifnya tidak layak.

## Keputusan

- Gunakan **Laravel** sebagai backend: route, validasi, otorisasi, dan akses data tetap dimiliki server. Ekosistem Laravel menyediakan pola yang konsisten untuk mengembangkan serta menguji tanggung jawab tersebut.
- Gunakan **React** untuk halaman dan interaksi frontend: komponen membantu menyusun UI yang dapat dipakai ulang, sementara TypeScript membantu memeriksa kontrak di sisi klien.
- Hubungkan keduanya melalui **Inertia** untuk halaman aplikasi yang ada. Laravel menentukan halaman dan props; React merendernya. Gunakan Wayfinder untuk merujuk route dari frontend. Jangan memperkenalkan API terpisah hanya untuk navigasi halaman biasa; jika kebutuhan integrasi eksternal muncul, nilai API secara terpisah dan dokumentasikan kontraknya.

## Konsekuensi

- Tim mengelola dua ekosistem, PHP/Composer dan TypeScript/npm, termasuk build dan pemeriksaan masing-masing.
- Perubahan kontrak props antara Laravel dan React harus dijaga bersama dan diuji; otorisasi tidak boleh bergantung pada pemeriksaan di klien.
- Inertia mengurangi kebutuhan membuat API untuk setiap halaman, tetapi klien lain seperti aplikasi pihak ketiga tetap memerlukan rancangan API tersendiri bila nanti dibutuhkan.
- Keputusan ini dapat diverifikasi dari route Inertia, halaman React, dependensi, dan pemeriksaan yang tersedia di repository. Evaluasi ulang bila kebutuhan produk menuntut frontend yang berdiri sendiri atau konsumen API independen.

## Rujukan

- [`composer.json`](../../composer.json) dan [`package.json`](../../package.json)
- [`routes/web.php`](../../routes/web.php) dan [`resources/js/app.tsx`](../../resources/js/app.tsx)
- [Arsitektur backend](../backend/01-arsitektur.md) dan [arsitektur frontend](../frontend/01-arsitektur.md)
