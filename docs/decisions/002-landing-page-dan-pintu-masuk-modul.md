# ADR-G002 — Landing page dan pintu masuk modul

**Status:** Diterima

**Tanggal:** 2026-12-13

**Tiket:** #3 · P-02

## Konteks

Starter project menampilkan halaman welcome bawaan Laravel dan belum menyediakan route ke PKL, SPMB, maupun LMS. Port Saluri harus mengganti tampilan Blade lama dengan halaman React/Inertia dan tidak boleh mempertahankan URL hardcoded yang dapat rusak ketika route berubah.

## Keputusan

- Jadikan halaman `/` sebagai landing page portal sekolah dengan navigasi responsif ke tiga modul.
- Sediakan route bernama `pkl.entry`, `spmb.entry`, dan `lms.entry` sebagai pintu masuk publik, dan gunakan Wayfinder di React untuk membangun tautannya.
- Selama implementasi modul masing-masing belum tersedia, arahkan entry ke halaman Inertia bersama yang menyebutkan secara jujur bahwa modul masih dalam proses migrasi. Halaman tersebut hanya memuat informasi publik, bukan data atau otorisasi modul.
- Pertahankan konten informatif yang tidak memerlukan data dinamis; jangan menampilkan statistik atau klaim layanan yang tidak bersumber dari data aplikasi.

## Konsekuensi

- Navigasi tidak menghasilkan tautan mati dan setiap modul memiliki route stabil untuk fitur lanjutan.
- Route entry publik hanya placeholder dan harus diganti atau diperluas ketika tiket implementasi modul selesai; halaman ini tidak menyatakan fitur PKL, SPMB, atau LMS telah tersedia.
- Konten sekolah statis dapat diperbarui pada halaman React; data penerimaan atau informasi dinamis memerlukan kontrak server terpisah.
- Feature tests memastikan halaman utama dan ketiga entry dapat dibuka publik tanpa membagikan pengguna terautentikasi.

## Rujukan

- Issue [#3](https://github.com/aussenseiter-Vs/systematicArchitectureLaravel/issues/3)
- `routes/web.php`, `resources/js/pages/welcome.tsx`, `resources/js/pages/modules/entry.tsx`
- `tests/Feature/LandingPageTest.php`
- Implementasi pembanding: `../../../Saluri/resources/views/Dashboard.blade.php`
- [ADR-G001 — Laravel untuk backend dan React untuk frontend](./001-laravel-dan-react.md)
