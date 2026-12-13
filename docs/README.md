# Dokumentasi proyek

| Lokasi                                                      | Isi                                                                     |
| ----------------------------------------------------------- | ----------------------------------------------------------------------- |
| [code-rule.md](./codeBaseGuidelines/code-rule.md)           | Kriteria kualitas kode yang berlaku di seluruh proyek                   |
| [convention.md](./codeBaseGuidelines/convention.md)         | Konvensi penulisan dan dokumentasi lintas proyek                        |
| [git-rule.md](./codeBaseGuidelines/git-rule.md)             | Alur branch, commit, pull request, dan review Git                       |
| [git-flow-setup.md](./codeBaseGuidelines/git-flow-setup.md) | Langkah menyiapkan branch, proteksi, tiket, dan board GitHub            |
| [decisions](./decisions/README.md)                          | Keputusan yang memengaruhi seluruh codebase atau batas frontend–backend |
| [frontend](./frontend/README.md)                            | Arsitektur dan keputusan khusus antarmuka                               |
| [backend](./backend/README.md)                              | Arsitektur dan keputusan khusus server                                  |
| [openapi.yaml](./openapi.yaml)                              | Kontrak OpenAPI untuk endpoint API aplikasi yang benar-benar ada        |

**Kondisi saat ini:** proyek adalah aplikasi Laravel dengan Inertia React. Halaman landing publik menyediakan pintu masuk PKL, SPMB, dan LMS; fondasi guard serta profil lintas modul tersedia. PKL sudah memiliki login, logout, dan dashboard sesuai peran, sedangkan penempatan/persetujuan masih menunggu tiket lanjutan. Pengelolaan admin berjalan melalui halaman Inertia; belum ada endpoint API aplikasi yang perlu dicatat sebagai operasi OpenAPI.

Perbarui dokumen yang relevan ketika kode atau keputusan berubah. Jangan mendokumentasikan rancangan sebagai fitur yang telah diimplementasikan.
