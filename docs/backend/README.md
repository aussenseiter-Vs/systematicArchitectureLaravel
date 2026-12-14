# Dokumentasi backend

Backend menggunakan Laravel. Kode aplikasi mencakup route publik, profil dengan akses per modul, model `User`, middleware Inertia, fondasi identitas lintas modul, pengelolaan jadwal, dan impor/ekspor CSV. Belum ada modul API aplikasi dalam `routes/api.php`.

Jadwal admin menggunakan penugasan mengajar pada tahun ajaran dan semester terpilih. Pengaturan jam mengelola jam mulai, durasi JP, istirahat, dan jumlah JP harian; jadwal tersimpan tidak bergeser otomatis saat pengaturan berubah. Impor CSV memakai kolom `weekday`, `teacher_email`, `subject_name`, `class_name`, `period_start`, `period_count`, dan `room`; baris yang tidak valid atau berbenturan dilaporkan pada halaman hasil. Opsi ganti jadwal menghapus data periode terpilih hanya saat ada baris jadwal valid untuk diimpor.

Monitoring presensi (`admin.attendance.index`) dan rekap bulanan (`admin.attendance.recap`) hanya dapat dibaca super admin. Filter tanggal/bulan, kelas, tahun ajaran, dan semester divalidasi server; tanggal serta jam menggunakan zona waktu aplikasi. Status jadwal membedakan belum waktunya, belum buka, terlewat, sesi aktif, dan sudah dibuka. Rekap dipaginasi 50 siswa dan menghitung satu status per siswa per hari dengan prioritas **Hadir > Alpa > Sakit > Izin**; status lintas mapel yang berbeda diberi penanda. Tanpa catatan tidak dianggap Alpa. Daftar siswa menggunakan keanggotaan `class_name` saat ini, bukan riwayat perpindahan kelas.

Fondasi data presensi memakai `attendance_sessions` (satu penugasan mengajar per tanggal, waktu buka, batas tutup, dan waktu ditutup opsional) serta `attendance_records` (satu siswa per sesi, status dan waktu pencatatan). Foreign key dan unique constraint menjaga integritas dasar; penulis data wajib memvalidasi keanggotaan siswa, izin guru, dan masa aktif sesi. Tiket #12 menyediakan pembacaan admin beserta factory pengujian, **bukan** endpoint pembukaan sesi, QR, atau mutasi presensi; alur tersebut masih menjadi cakupan tiket #24.

| Dokumen                                                      | Tujuan                                     |
| ------------------------------------------------------------ | ------------------------------------------ |
| [01-arsitektur.md](./01-arsitektur.md)                       | Alur request dan batas tanggung jawab      |
| [02-struktur-dan-konvensi.md](./02-struktur-dan-konvensi.md) | Lokasi kode serta cara memeriksa perubahan |
| [decisions/](./decisions/README.md)                          | Keputusan khusus backend                   |

Gunakan [code-rule.md](../codeBaseGuidelines/code-rule.md) untuk review, [convention.md](../codeBaseGuidelines/convention.md) untuk konvensi lintas sisi, dan [keputusan proyek](../decisions/README.md) untuk perubahan lintas frontend–backend.
