# ADR-B002 — Profil bersama dan pengelolaan avatar

**Status:** Diterima

**Tanggal:** 2026-12-13

**Tiket:** #4 · P-03

## Konteks

PKL, SPMB, dan LMS menggunakan satu akun pengguna bersama. Saluri menyediakan pembaruan nama, sandi, dan avatar di halaman profil per modul. Starter ini sudah mempunyai guard lintas modul dan atribut `avatar` serta `must_change_password`, tetapi belum mempunyai route profil, validasi perubahan sandi, atau antarmuka.

## Keputusan

- Sediakan route profil terpisah dengan nama `pkl.profile.*`, `spmb.profile.*`, dan `lms.profile.*`; lindungi seluruh aksi dengan middleware akses modul yang sesuai.
- Izinkan pengguna memperbarui nama, tetapi pertahankan email dan role sebagai data yang tidak dapat diubah sendiri.
- Minta sandi saat ini, sandi baru terkonfirmasi, dan panjang minimum delapan karakter. Setelah perubahan berhasil, hapus flag wajib ganti sandi.
- Terima avatar JPG, PNG, dan WebP hingga 2 MB; simpan di disk `public` pada folder `avatars/` dan hapus file lama yang dikelola aplikasi setelah perubahan basis data berhasil.
- Gunakan halaman React bersama untuk semua modul dan fungsi route Wayfinder; server menentukan guard, validasi, dan akses file.

## Konsekuensi

- Nama, sandi, dan avatar berubah pada akun yang sama di semua modul; route per modul tetap mencegah pengguna tanpa akses mengubah profil.
- Email dan role tidak dapat diedit dari halaman profil. Perubahan tersebut memerlukan alur administrator pada tiket lain.
- File avatar disimpan pada disk publik dan URL-nya dapat dibuka oleh siapa pun yang memilikinya; hanya operasi unggah/hapus yang memerlukan akses akun. File lama non-avatar tidak dihapus oleh fitur ini.
- Test feature mencakup akses per guard, perubahan nama dan sandi, validasi sandi saat ini, unggah dan validasi avatar, serta penghapusan file avatar.

## Rujukan

- Issue [#4](https://github.com/aussenseiter-Vs/systematicArchitectureLaravel/issues/4)
- `app/Http/Controllers/ProfileController.php`, `routes/web.php`, `resources/js/pages/profile/edit.tsx`
- `tests/Feature/ProfileTest.php` dan `config/filesystems.php`
- Implementasi pembanding Saluri: `../../../Saluri/app/Http/Controllers/Concerns/UpdatesSharedProfile.php`
- [ADR-B001 — Identitas dan akses lintas modul](./001-identitas-akses-lintas-modul.md)
