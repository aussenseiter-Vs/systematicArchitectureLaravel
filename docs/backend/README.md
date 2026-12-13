# Dokumentasi backend

Backend menggunakan Laravel. Kode aplikasi mencakup route publik, profil dengan akses per modul, model `User`, middleware Inertia, dan fondasi identitas lintas modul. Belum ada modul API aplikasi dalam `routes/api.php`.

| Dokumen                                                      | Tujuan                                     |
| ------------------------------------------------------------ | ------------------------------------------ |
| [01-arsitektur.md](./01-arsitektur.md)                       | Alur request dan batas tanggung jawab      |
| [02-struktur-dan-konvensi.md](./02-struktur-dan-konvensi.md) | Lokasi kode serta cara memeriksa perubahan |
| [decisions/](./decisions/README.md)                          | Keputusan khusus backend                   |

Gunakan [code-rule.md](../codeBaseGuidelines/code-rule.md) untuk review, [convention.md](../codeBaseGuidelines/convention.md) untuk konvensi lintas sisi, dan [keputusan proyek](../decisions/README.md) untuk perubahan lintas frontend–backend.
