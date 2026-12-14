# ADR-G025 — Materi LMS privat dan pemeriksaan akses

**Status:** Diterima

**Tanggal:** 2026-12-13

## Konteks

Tiket #25 memindahkan materi dari Saluri. Rujukan memakai berkas pada disk publik dan mode bebas, berurutan, manual, serta terjadwal. Menyembunyikan tombol saja tidak melindungi URL berkas. Proyek sudah memiliki penugasan mengajar dan data siswa, tetapi belum memiliki materi atau completion.

## Keputusan

- `LearningMaterial` terikat pada `TeachingAssignment`; `MaterialCompletion` unik per materi/siswa. Urutan mengikuti ID penambahan, tanpa fitur pengurutan ulang. Pendahulu adalah materi sebelumnya pada penugasan sumber, bukan kartu sebelumnya dalam pagination atau gabungan materi global.
- Guard LMS dan role eksplisit tetap wajib. Guru hanya mengelola penugasan sendiri. Siswa harus memiliki record aktif dan kelas saat ini; perubahan kelas/role/status aktif berlaku segera pada request berikutnya. Super admin tidak otomatis melewati role personal.
- Materi global dapat dibaca lewat kelas dengan **mapel, tahun ajaran, dan semester yang sama**, dengan guru sumber dan guru penerima aktif serta memiliki role guru LMS. Guru penerima tidak dapat mengubahnya. Ini memperketat rujukan lama yang tidak selalu membatasi semester.
- Policy pada unduhan dan completion memeriksa ulang keanggotaan serta mode akses. Mode berurutan memerlukan completion siswa yang sama pada pendahulu; materi pertama terbuka. Mode manual perlu dibuka guru, mode terjadwal perlu waktu buka yang sudah tercapai. Waktu mengikuti zona aplikasi.
- Konten terkunci tidak dikirim ke props: hanya judul, konteks kelas, mode, dan alasan terkunci. Path berkas tidak dikirim bahkan kepada guru. Deskripsi disajikan sebagai teks, bukan HTML.
- Berkas maksimal 10 MB dibatasi MIME dan ekstensi PDF/teks/gambar/dokumen Office/MP4, disimpan pada disk privat `local` dengan nama acak. Unduhan memakai endpoint policy-protected dengan attachment, `nosniff`, dan cache `private, no-store`. Tidak ada signed/public URL yang dibagikan.
- Penambahan/perubahan/penghapusan metadata diserialisasi lewat row lock penugasan. Penggantian mengompensasi unggahan baru jika transaksi metadata gagal, mempertahankan berkas lama sampai sukses. Penghapusan melalui controller materi membersihkan lampiran setelah metadata dihapus; kegagalan cleanup dicatat pada log.

## Konsekuensi

Daftar menggunakan pagination dan batch completion; pemeriksaan unduhan tidak bergantung pada props lama atau state browser. Sebaliknya, keanggotaan `class_name` adalah kondisi sekarang, bukan riwayat enrollment.

Guru yang membagikan materi berurutan juga perlu menyediakan pendahulunya kepada kelas penerima atau memilih mode lain; sharing tidak boleh membuka prasyarat privat secara diam-diam.

Penghapusan record melalui cascade database di luar controller materi dapat meninggalkan berkas privat yang tidak lagi dapat diakses melalui endpoint; pembersihan berkas yatim tersebut adalah pekerjaan pemeliharaan terpisah. Jangan mengklaim cleanup menyeluruh pada semua jalur penghapusan administratif.

## Rujukan

- `app/Models/LearningMaterial.php`, `app/Models/MaterialCompletion.php`
- `app/Policies/LearningMaterialPolicy.php`
- `app/Http/Controllers/Lms/LearningMaterialController.php`
- `resources/js/pages/lms/materials/`
- `tests/Feature/LearningMaterialTest.php`
