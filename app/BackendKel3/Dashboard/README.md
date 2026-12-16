# Ilham · Dashboard, notifikasi, dan integrasi

Dashboard dan notifikasi menampilkan kegiatan milik dosen dan kegiatan yang diikuti sebagai anggota tim. Web dan API memakai sumber data yang sama.

| Endpoint API dosen | Hasil |
|---|---|
| `GET /api/v1/dosen/dashboard?tahun_akademik=ID` | Kartu ringkasan, daftar menunggu, dan grafik tujuh tahun. Parameter semester opsional. |
| `GET /api/v1/dosen/notifikasi` | Maksimal 30 perubahan status terbaru, berikut judul, waktu, status baca dan tautan detail. |
| `POST /api/v1/dosen/notifikasi/{idTimeline}/baca` | Menandai satu perubahan untuk akun yang sedang login. Mengulang permintaan mempertahankan waktu baca pertama. |
| `POST /api/v1/dosen/notifikasi/baca-semua` | Mengembalikan `data.jumlah_ditandai` untuk baris yang baru ditandai. Hasilnya nol jika tidak ada perubahan. |

## Cara membaca angka di dashboard

- Kartu Pengajaran memakai semester yang dipilih. Jika ID tidak ada atau tidak ditemukan, sistem memakai semester aktif, lalu periode terbaru bila tidak ada yang aktif. Satu penugasan kelas dihitung sekali meskipun dosen menggantikan beberapa pertemuan.
- Kartu Penelitian dan Pengabdian mencakup semua tahun, termasuk draf. Daftar menunggu hanya memuat status terbaru `diajukan`, `direview`, atau `direvisi`. Jika waktu sama, ID timeline terbesar menentukan status terakhir.
- Grafik memakai tanggal mulai kegiatan. Jika tanggal belum tersedia, grafik memakai waktu pembuatan dalam zona `APP_DISPLAY_TIMEZONE` yang secara bawaan mengikuti WIB.

## Status baca

Halaman web dan lonceng memakai 50 perubahan terbaru. Hanya perubahan berusia kurang dari 30 hari yang dapat muncul sebagai belum dibaca. Tombol **Tandai semua dibaca** juga mencakup perubahan dalam rentang tersebut yang berada di luar 50 baris pertama. Status baca pemilik dan setiap anggota tersimpan terpisah.

## Pengujian lokal

Jalankan dari direktori utama proyek dengan dependensi Composer terpasang. Konfigurasi PHPUnit bawaan menggunakan SQLite dalam memori.

```sh
php vendor/bin/phpunit tests/Feature/BackendKel3/DashboardNotifikasiTest.php tests/Feature/PengajaranTest.php
node --test tests/js/notifikasi-dosen.test.mjs
```

**Integrasi:** Ilham menyatukan contoh request/response anggota, menyiapkan koleksi Postman dengan variabel URL dan token, lalu mencatat endpoint lintas kelompok yang sudah disepakati. Reuse `ApiClient` jika layanan memang terpisah. Siapkan satu demo dari login hingga notifikasi, termasuk tampilan ketika data kosong atau layanan mitra gagal.

**Selesai saat** kartu dan daftar cocok untuk dosen A, keduanya kosong untuk dosen baru, perubahan status milik dosen B tidak bocor, dan tautan notifikasi membuka pengajuan yang tepat.

**File kerja:** `DashboardApiController.php` untuk ringkasan JSON serta `NotifikasiController.php` untuk perubahan status. Dashboard web yang sudah berjalan ada di `DosenDashboardController.php`.

[Kembali ke pembagian tugas tim](../README.md)
