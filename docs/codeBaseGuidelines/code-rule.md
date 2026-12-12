# Panduan kualitas codebase

Panduan ini berlaku untuk PHP, TypeScript, React, dan markup. Gunakan sebagai daftar periksa saat menulis dan meninjau perubahan; tidak ada batas angka universal yang menggantikan penilaian berdasarkan konteks.

## Code duplication (DRY)

- Hindari mengulang **aturan bisnis** atau kontrak yang harus berubah bersama. Cari pemilik tunggal untuk validasi dan perilaku yang sama.
- Jangan membuat abstraksi hanya karena dua potongan kode terlihat mirip. Satukan setelah alasan perubahannya terbukti sama; duplikasi kecil yang independen sering lebih jelas.
- Gunakan komponen atau fungsi bersama jika tanggung jawabnya stabil, bukan untuk menyembunyikan perbedaan domain.

## Complexity (cyclomatic)

- Periksa jumlah cabang dan jalur eksekusi dalam satu fungsi. Pecah keputusan yang berbeda menjadi fungsi bernama sesuai maksudnya.
- Utamakan aturan eksplisit, validasi di batas sistem, dan test untuk jalur penting serta jalur gagal. Hindari mengurangi angka kompleksitas dengan memindahkan logika ke helper tanpa memperjelasnya.

## Architecture & coupling

- Backend memiliki aturan data dan otorisasi; frontend bertanggung jawab atas presentasi dan interaksi. Definisikan kontrak di batas keduanya.
- Arah dependensi harus jelas. Jangan mengikat kode domain pada detail UI atau menyebar pengetahuan tentang struktur internal framework ke seluruh fitur.
- Catat perubahan batas atau dependensi lintas sisi di [keputusan proyek](../decisions/README.md); keputusan lokal ada di folder masing-masing.

## Function size (proporsional)

- Satu fungsi sebaiknya mempunyai tujuan yang dapat dijelaskan dengan satu kalimat dan tetap mudah dibaca utuh.
- Pecah ketika satu fungsi mencampur validasi, akses data, aturan, dan penyajian. Jangan memecah hanya demi jumlah baris bila alur menjadi lebih sulit diikuti.

## Nesting depth (alur datar)

- Gunakan guard clause atau early return untuk kondisi tidak valid sebelum alur utama.
- Hindari rantai `if`/loop bertingkat jika dapat diganti dengan langkah bernama. Pertahankan struktur bertingkat bila benar-benar mencerminkan aturan.

## Web quality (HTML & CSS)

- Gunakan elemen HTML semantik, label untuk input, nama yang dapat diakses untuk kontrol, dan navigasi keyboard yang bekerja.
- Periksa layout responsif, kontras dan keadaan fokus, loading/error/empty state, serta kebutuhan reduced motion bila ada animasi.
- Konsisten dengan styling proyek (saat ini Tailwind CSS); hindari markup yang hanya tampak benar pada satu ukuran layar.

## Dead/unused code

- Hapus impor, variabel, cabang, komponen, dan aset yang tidak lagi dipakai setelah memeriksa referensi termasuk pemanggilan dinamis.
- Jangan meninggalkan implementasi lama sebagai komentar atau menambah abstraksi “untuk nanti”. Generated code dan dependensi vendor bukan sasaran pembersihan manual.

## Cara memeriksa perubahan

Jalankan pemeriksaan yang relevan: `npm run check`, `npm run types:check`, `composer run types:check`, serta test terfokus dengan `php artisan test --compact`. Jangan mengklaim angka kompleksitas atau cakupan test tertentu tanpa alat pengukur dan hasilnya.
