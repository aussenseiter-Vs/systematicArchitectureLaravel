# Keputusan lintas codebase

- [Integrasi navigasi kelas, materi, dan tugas LMS](./023-integrasi-navigasi-kelas-lms.md)

Simpan satu keputusan per file bernama `NNN-judul-singkat.md` (contoh: `001-batas-inertia-dan-api.md`). Folder ini untuk keputusan yang memengaruhi seluruh proyek, batas antara frontend dan backend, atau kontrak bersama. Keputusan yang hanya menyentuh satu sisi masuk [frontend/decisions](../frontend/decisions/README.md) atau [backend/decisions](../backend/decisions/README.md).

## Indeks

- [ADR-G001 — Laravel untuk backend dan React untuk frontend](./001-laravel-dan-react.md) — Diterima.
- [ADR-G002 — Landing page dan pintu masuk modul](./002-landing-page-dan-pintu-masuk-modul.md) — Diterima.
- [ADR-G026 — Tugas kelompok, jawaban, dan penilaian revisi](./026-tugas-kelompok-dan-penilaian.md) — Diterima.
- [ADR-G025 — Materi LMS privat dan pemeriksaan akses](./025-materi-lms-privat.md) — Diterima.

## Format keputusan

```md
# ADR-G001 — Judul

**Status:** Diusulkan | Diterima | Digantikan
**Tanggal:** YYYY-MM-DD

## Konteks

Masalah, batasan, dan opsi yang dipertimbangkan.

## Keputusan

Pilihan yang diambil dan batas berlakunya.

## Konsekuensi

Dampak positif, trade-off, migrasi, serta cara memverifikasinya.

## Rujukan

Path kode, dokumen, dan ADR terkait.
```

Jangan menimpa keputusan lama ketika arah berubah: ubah statusnya menjadi **Digantikan**, lalu tautkan keputusan penggantinya. Nomor bersifat lokal untuk folder ini; gunakan awalan `G` agar rujukan tidak ambigu.
