# Aturan kerja Git

Panduan ini mengadaptasi alur kerja Git tim saluri untuk proyek ini. Branch `develop` tersedia secara lokal dan di GitHub; branch default tetap `main`. Ruleset GitHub **Owner-only main and develop** melindungi kedua branch: hanya pemilik repository, `aussenseiter-Vs`, yang dapat memperbarui atau menggabungkan perubahan ke keduanya. Penghapusan dan force push juga dilarang untuk kontributor lain. Pemilik memiliki hak bypass; kewajiban PR dan review di bawah adalah kebijakan kerja tim, bukan syarat PR atau CI yang dipaksakan oleh GitHub.

## Branch dan tiket

- `main` adalah rilis stabil. `develop` menampung setiap tiket yang sudah selesai dan disetujui pemilik; pekerjaan yang masih berlangsung tetap di branch tiketnya. Mulai pekerjaan dari `develop` terbaru. Satu tiket = satu branch pendek = satu pull request (PR). Jika pekerjaan terlalu besar, pecah terlebih dahulu. Untuk pekerjaan tanpa tiket, buat satu branch dan PR per perubahan yang utuh.
- [Board tiket GitHub](https://github.com/users/aussenseiter-Vs/projects/1/views/3) menggunakan field **Status** dengan tepat lima kolom: **Open** (belum mulai), **Dikerjakan** (sedang dikerjakan), **Revisi** (perlu perbaikan), **Review** (menunggu peninjauan), dan **Closed** (selesai). Geser kartu untuk mengubah Status; alur normal Open → Dikerjakan → Review → Closed, atau Review → Revisi → Review bila ada koreksi.
- Label `status:open`, `status:dikerjakan`, `status:revisi`, `status:review`, dan `status:closed` tersedia untuk filter issue, tetapi **tidak otomatis berubah** saat kartu dipindahkan di Project. Jika memakai label, perbarui secara manual agar hanya satu label status aktif. Kolom Closed juga tidak otomatis menutup issue GitHub; tutup issue setelah pekerjaan benar-benar selesai.
- Tiket migrasi Saluri mengikuti pola NextEdu: judul `[Fase N] P-XX Ringkasan`; isi mencantumkan **Tujuan**, **Kriteria selesai**, **Butuh dulu**, dan **Rujukan**. Kode `P-XX` adalah nomor rencana kerja, sedangkan `#nomor` adalah nomor issue GitHub; keduanya tidak selalu sama.
- Gunakan `<jenis>/<kode-tiket>-<ringkasan>` jika ada tiket, misalnya `feature/42-login-pengguna` atau `docs/42-aturan-git`. Tanpa tiket, gunakan `<jenis>/<ringkasan>` seperti `docs/aturan-git`. Jenis yang disarankan: `feature`, `fix`, `docs`, `chore`. Gunakan huruf kecil, tanda hubung, dan kode tiket sesuai sumbernya; jangan gunakan nama orang sebagai identitas branch.
- Kontributor tidak dapat push atau merge langsung ke `develop` maupun `main`; hanya pemilik repository yang dapat menggabungkan PR ke kedua branch tersebut. Pemilik juga mengikuti alur PR untuk perubahan rutin. Jangan membuat branch dari branch pekerjaan teman atau menumpuk PR yang saling bergantung tanpa koordinasi. Saat rilis, buat PR dari `develop` ke `main` setelah perubahan siap dirilis.

```bash
git switch develop
git pull --ff-only origin develop
git switch -c docs/aturan-git
```

## Commit dan push

- Satu commit memuat satu perubahan yang utuh. Format pesan: `jenis(bagian): ringkasan singkat`, misalnya `docs(git): jelaskan alur pull request`, `feat(auth): tambah login`, `fix(routes): perbaiki redirect`, `test(auth): uji akses tamu`, atau `chore(ci): perbarui workflow`.
- Sebelum commit, tinjau `git status`, `git diff`, dan file yang akan di-_stage_. Tambahkan path secara spesifik; jangan sertakan `.env`, rahasia, file build, atau perubahan yang tidak terkait.
- Push branch dan buka PR kecil ke `develop`. Jelaskan tujuan, perubahan, cara verifikasi, dan tautan tiket di deskripsi PR. Gunakan `Closes #<nomor>` hanya jika memang ingin menutup issue GitHub tersebut saat PR digabungkan.
- Jika ada review, perbaiki di branch dan PR yang sama. Pastikan pemeriksaan yang relevan lulus; jika gagal, periksa penyebabnya sebelum meminta merge. Sertakan perubahan lockfile saat mengubah dependensi.
- Pemilik repository menggabungkan PR tiket ke `develop` setelah pekerjaan selesai, review beres, dan pemeriksaan yang tersedia lulus. Hanya pemilik yang menggabungkan PR rilis dari `develop` ke `main`. Setelah merge, perbarui `develop` lokal lalu hapus branch pekerjaan yang sudah tidak dipakai.

## Menjaga branch tetap baru

Ambil perubahan terbaru sebelum menyelesaikan PR. Untuk branch pribadi gunakan `git fetch origin` lalu `git rebase origin/develop`; jika ada konflik, selesaikan dan lanjutkan dengan `git rebase --continue`, atau batalkan dengan `git rebase --abort`. Setelah rebase branch yang sudah dipush, gunakan `git push --force-with-lease` **hanya** pada branch pribadi itu, tidak pada `develop`, `main`, atau branch bersama. Jika branch dipakai bersama, koordinasikan dahulu atau gunakan `git merge origin/develop` agar tidak menulis ulang riwayat orang lain.

## Worktree (opsional)

Gunakan `git worktree` bila perlu mengerjakan dua branch bersamaan tanpa mengganggu perubahan yang belum selesai. Letakkan folder worktree di samping repository, bukan di dalamnya; satu branch hanya dapat dibuka pada satu worktree. Setiap worktree perlu konfigurasi lokal dan dependensi sendiri. Periksa `git worktree list` sebelum menambah worktree dan hapus dengan `git worktree remove <path>` setelah pekerjaan selesai; jangan hapus worktree berisi perubahan yang belum disimpan.

## Sebelum meminta review

- PR pekerjaan menargetkan `develop` (PR rilis menargetkan `main`), hanya memuat perubahan sesuai pekerjaan, dan diff sudah dibaca ulang.
- Test, lint, dan pemeriksaan tipe yang relevan sudah dijalankan; dokumentasi diperbarui bila perilaku berubah.
- Tidak ada rahasia, file sementara, atau perubahan tidak terkait; deskripsi PR menjelaskan kondisi sebenarnya, bukan menyalin PR lain.
