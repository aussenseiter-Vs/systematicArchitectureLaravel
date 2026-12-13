# Dokumentasi backend

Backend menggunakan Laravel. Kode aplikasi mencakup route publik, profil dengan akses per modul, model `User`, middleware Inertia, fondasi identitas lintas modul, pengelolaan jadwal, dan impor/ekspor CSV. Belum ada modul API aplikasi dalam `routes/api.php`.

Jadwal admin menggunakan penugasan mengajar pada tahun ajaran dan semester terpilih. Pengaturan jam mengelola jam mulai, durasi JP, istirahat, dan jumlah JP harian; jadwal tersimpan tidak bergeser otomatis saat pengaturan berubah. Impor CSV memakai kolom `weekday`, `teacher_email`, `subject_name`, `class_name`, `period_start`, `period_count`, dan `room`; baris yang tidak valid atau berbenturan dilaporkan pada halaman hasil. Opsi ganti jadwal menghapus data periode terpilih hanya saat ada baris jadwal valid untuk diimpor.

| Dokumen                                                      | Tujuan                                     |
| ------------------------------------------------------------ | ------------------------------------------ |
| [01-arsitektur.md](./01-arsitektur.md)                       | Alur request dan batas tanggung jawab      |
| [02-struktur-dan-konvensi.md](./02-struktur-dan-konvensi.md) | Lokasi kode serta cara memeriksa perubahan |
| [decisions/](./decisions/README.md)                          | Keputusan khusus backend                   |

Gunakan [code-rule.md](../codeBaseGuidelines/code-rule.md) untuk review, [convention.md](../codeBaseGuidelines/convention.md) untuk konvensi lintas sisi, dan [keputusan proyek](../decisions/README.md) untuk perubahan lintas frontend–backend.
