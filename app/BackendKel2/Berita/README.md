# Backend Berita

Mengelola berita milik dosen/mahasiswa, lampiran sampul, dan proses review admin.

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/berita/kategori` | Pengguna login |
| GET, POST | `/dosen/berita` | Dosen/mahasiswa |
| GET, PUT, PATCH | `/dosen/berita/{id}` | Pemilik berita |
| GET | `/admin/berita` | Admin |
| PATCH | `/admin/berita/{id}/review` | Admin |

Form menerima `judul`, `isi`, `kategori` atau `id_kategori`, `kegiatan_id` opsional, dan `intent` draft/submit. Sampul dikirim sebagai `cover` (atau alias `foto`) dengan format JPG, PNG, atau WEBP hingga 5 MB.

Sampul baru disimpan sebagai BLOB pada database bersama, sehingga tidak bergantung pada folder `storage` lokal. URL sampul disediakan melalui `GET /media/berita/{id}/sampul`; berita terbit dapat diakses publik, sedangkan berita lain hanya dapat diakses pemilik, admin, atau kaprodi.

Setelah pembaruan kode, jalankan migrasi pada koneksi database bersama. Untuk memindahkan sampul lama, jalankan `php artisan berita:sinkronkan-sampul` dari perangkat yang masih memiliki berkas di disk `public`. Perintah melaporkan ID berita yang berkas lokalnya tidak ditemukan.
