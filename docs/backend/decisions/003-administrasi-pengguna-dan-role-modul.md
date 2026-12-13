# ADR-B003 — Administrasi pengguna dan role modul

**Status:** Diterima

**Tanggal:** 2026-12-13

**Tiket:** #6 · P-05

## Konteks

PKL, SPMB, dan LMS menggunakan satu identitas pengguna bersama dengan role yang terikat pada modul. Super admin perlu membuat akun dan mengelola akses tanpa mencampur role antar modul atau membiarkan panel administrasi terkunci karena akses super admin terakhir dicabut.

## Keputusan

- Kelompokkan route daftar, pembuatan, dan pengaturan akses pengguna di bawah middleware `super-admin`.
- Simpan akun baru dengan email unik, password ter-hash, status aktif, dan flag wajib ganti password. Arahkan admin ke halaman pengaturan role setelah akun dibuat.
- Tampilkan daftar pengguna terpaginasikan dengan pencarian nama/email dan role yang dikelompokkan menurut modul.
- Jadikan daftar ID role yang dikirim sebagai kondisi akhir (`sync`), validasi setiap ID terhadap tabel role, dan catat admin serta waktu penetapan pada pivot.
- Pertahankan setidaknya satu super admin aktif dan jangan izinkan admin mencabut hak super admin akunnya sendiri. Periksa dan terapkan perubahan dalam transaksi.
- Gunakan halaman Inertia React dan route Wayfinder untuk daftar, pembuatan, serta pengaturan role. Server tetap menjadi batas otorisasi dan validasi.

## Konsekuensi

- Pengguna baru belum mendapat role modul secara otomatis; admin memilih role secara eksplisit setelah membuat akun.
- Penetapan role tetap dapat mencakup beberapa modul, tetapi setiap role tetap berasal dari katalog modul yang ditetapkan di server.
- Super admin tidak dapat mengunci akses panel dengan menghapus dirinya sendiri atau mencabut super admin aktif terakhir. Operasi pengaturan akses yang lain tetap atomic dalam transaksi.
- Daftar pengguna memuat 15 akun per halaman dan menghindari N+1 untuk role serta modul.
- Test feature mencakup otorisasi, pencarian, pembuatan akun, validasi, sinkronisasi role, metadata pivot, dan perlindungan super admin terakhir.

## Rujukan

- Issue [#6](https://github.com/aussenseiter-Vs/systematicArchitectureLaravel/issues/6)
- `app/Http/Controllers/Admin/UserAccessController.php` dan `routes/web.php`
- `resources/js/pages/admin/users/` dan `resources/js/components/admin-layout.tsx`
- `tests/Feature/AdminUserAccessTest.php`
- [ADR-B001 — Identitas dan akses lintas modul](./001-identitas-akses-lintas-modul.md)
- [ADR-B002 — Profil bersama dan pengelolaan avatar](./002-profil-bersama-dan-avatar.md)
