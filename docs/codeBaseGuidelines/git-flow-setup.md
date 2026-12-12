# Menyiapkan alur Git dan board tiket

Panduan ini menjelaskan cara menyiapkan ulang alur kerja repository ini pada GitHub. Contoh memakai pemilik `aussenseiter-Vs` dan repository `systematicArchitectureLaravel`; ganti keduanya jika menyiapkan repository lain. Aturan kerja harian ada di [git-rule.md](./git-rule.md).

## 1. Siapkan akses

Pasang `git` dan GitHub CLI (`gh`), login sebagai **pemilik repository**, dan pastikan token punya akses `repo` serta `project`:

```bash
gh auth login
gh auth refresh -s project
gh auth status
gh repo view --json nameWithOwner,defaultBranchRef
```

Jalankan perintah Git di folder repository. Jangan meneruskan jika `gh repo view` menunjukkan repository yang berbeda.

## 2. Buat branch integrasi

`main` menampung rilis stabil. `develop` menampung tiket yang **sudah selesai** dan disetujui; pengerjaan berlangsung di branch per tiket.

```bash
git fetch origin
git switch main
git pull --ff-only origin main
git branch develop main
git push -u origin develop
```

Jika `develop` sudah ada, **jangan buat atau push ulang**; periksa dengan `git branch -a` dan `gh api repos/OWNER/REPO/branches/develop`. Biarkan `main` sebagai branch default agar rilis tetap jelas. Pada repository ini, `develop` telah dibuat dan dipush.

## 3. Lindungi `main` dan `develop`

Buat **repository branch ruleset** melalui GitHub → repository → **Settings → Rules → Rulesets → New ruleset → New branch ruleset**:

1. Namai ruleset `Owner-only main and develop` dan aktifkan enforcement.
2. Targetkan hanya `main` dan `develop` (bukan seluruh branch tiket).
3. Batasi **updates** dan **deletions**; cegah **force push**.
4. Tambahkan **pemilik akun yang sebenarnya** sebagai satu-satunya *bypass actor* dengan mode **Always**. Untuk repository ini: `aussenseiter-Vs`. Periksa identitas dengan `gh api user --jq '{login,id}'`; jangan menebak ID.
5. Simpan, lalu verifikasi lewat Settings atau `gh api repos/OWNER/REPO/rulesets`.

Ruleset ini membatasi siapa yang dapat mengubah target branch, termasuk melalui merge PR: hanya akun pemilik yang dapat melakukannya. Karena pemilik dapat bypass, **PR, review, dan CI tidak dipaksakan** oleh konfigurasi ini. Tim tetap wajib menggunakan PR; pemilik menggabungkan tiket ke `develop` dan rilis dari `develop` ke `main`. Jangan mengklaim ada pemeriksaan CI wajib sebelum benar-benar mengonfigurasikannya.

## 4. Buat label dan tiket

Buat lima label status issue `status:open`, `status:dikerjakan`, `status:revisi`, `status:review`, `status:closed` lewat **Issues → Labels** atau `gh label create`. Label area/modul bersifat tambahan.

Ikuti pola NextEdu untuk tiket migrasi: `[Fase N] P-XX Ringkasan`. Di badan tiket, tulis **Tujuan**, **Kriteria selesai** berupa daftar periksa, **Butuh dulu** (dependensi), dan **Rujukan** ke implementasi sumber. Nomor rencana `P-XX` berbeda dari nomor issue GitHub `#N`. Contoh:

```bash
gh issue create \
  --title '[Fase 1] P-01 Fondasi identitas dan akses' \
  --label status:open \
  --body '## Tujuan
Bangun akses lintas modul.

## Kriteria selesai
- [ ] Akses diuji sesuai peran.

## Butuh dulu
Tidak ada.

## Rujukan
Saluri: app/Http/Middleware/'
```

**Jangan jalankan contoh tiket di atas di repository yang tiketnya sudah ada.** Daftar tiket proyek ini sudah dibuat di GitHub; buat tiket baru hanya untuk pekerjaan baru, agar tidak menduplikasi issue.

## 5. Buat board lima kolom

1. Buka GitHub **Projects** milik pemilik repository, buat project baru, lalu hubungkan project dengan repository.
2. Ubah opsi field bawaan **Status** menjadi **Open**, **Dikerjakan**, **Revisi**, **Review**, **Closed**; hapus opsi bawaan yang tidak digunakan. Gunakan tepat lima opsi ini.
3. Buat **Board view**, atur **Column by: Status**, dan tampilkan lima kolom tersebut. Tambahkan issue ke project dan set Status awal **Open**.
4. Geser kartu untuk memindahkannya: Open → Dikerjakan → Review → Closed; jika review memerlukan koreksi, Review → Revisi → Review.

Board proyek ini: [Saluri · Alur Tiket](https://github.com/users/aussenseiter-Vs/projects/1/views/3). Memindahkan kartu **langsung mengubah field Status**, tetapi **tidak otomatis** mengganti label `status:*` atau menutup issue GitHub. Bila menggunakan label, ganti label lama secara manual agar hanya satu label status aktif. Saat selesai, pindahkan kartu ke Closed **dan** tutup issue setelah PR digabung. Project ini belum memiliki otomasi sinkronisasi label atau penutupan issue.

## 6. Kerjakan tiket dan rilis

```bash
git switch develop
git pull --ff-only origin develop
git switch -c feature/P-01-fondasi-akses
# Kerjakan, uji, baca ulang diff, lalu commit perubahan terkait saja.
git push -u origin feature/P-01-fondasi-akses
gh pr create --base develop --title 'feat(auth): fondasi akses' --body 'Closes #N'
```

Ganti `#N` dengan **nomor issue GitHub yang benar**, bukan kode `P-XX`. Gunakan `gh pr create --base main --head develop` hanya untuk PR rilis; pemilik yang memutuskan kapan rilis stabil digabung. Jangan memakai `git push` langsung ke branch terlindungi untuk pekerjaan rutin.

## Pemeriksaan akhir

- `develop` ada di remote; `main` tetap branch default.
- Ruleset aktif menargetkan **hanya** `main` dan `develop`, dengan bypass pemilik yang benar.
- Status board memiliki **tepat lima** pilihan di atas dan issue pekerjaan muncul di Open.
- PR tiket menuju `develop`, PR rilis menuju `main`; hanya pemilik menggabungkan keduanya.
- Label, status Project, dan status terbuka/tertutup issue ditangani sebagai hal **terpisah**, bukan diasumsikan tersinkron otomatis.
