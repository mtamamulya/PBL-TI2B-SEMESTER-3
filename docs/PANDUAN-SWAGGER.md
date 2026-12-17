# Demo API SIKAP Kelompok 1

Buka [Swagger Kelompok 1](http://localhost:8000/api/docs/kelompok-1) setelah aplikasi lokal berjalan. Swagger mengirim permintaan ke `/api/v1` pada host dan port yang sama. Jika API dijalankan terpisah pada port 8001, buka Swagger dari port itu juga. [Unduh kontrak OpenAPI](http://localhost:8000/api/docs/kelompok-1/openapi.yaml).

## Urutan demo

1. Coba `GET /prodi/profil`, `GET /prodi/fasilitas`, dan `GET /prodi/slideshow` tanpa token. Tunjukkan bagaimana data ini dipakai di landing page.
2. Buka `POST /login`, pilih **Try it out**, lalu masuk dengan akun uji. Salin `data.token` dari respons dan tempel ke **Authorize** tanpa kata `Bearer`.
3. Dengan akun Admin, coba `GET /admin/pengajuan?status=semua` dan `GET /admin/notifikasi/jumlah`. Ganti token dengan akun Kaprodi untuk mencoba `GET /kaprodi/pengajuan?status=semua` dan `GET /kaprodi/notifikasi/jumlah`.
4. Jika ingin mendemokan perubahan data, gunakan pengajuan uji yang menunggu tanda tangan untuk `PUT /admin/pengajuan/{id}/nomor-surat`. Buka ulang detailnya sebagai Kaprodi dan cocokkan nomor surat.

Gunakan data uji untuk operasi tambah, ubah, atau hapus. Hindari menampilkan sandi dan token saat berbagi layar. Akhiri sesi demo dengan menghapus token dari **Authorize**.

## Persiapan

- Cek migrasi dengan `php artisan migrate:status` di database yang akan dipakai untuk demo.
- Jalankan `php artisan api:dokumentasi-cek` untuk mencocokkan kontrak dengan rute Kelompok 1.
- Swagger UI saat ini memuat aset dari CDN. Uji koneksi internet sebelum presentasi. Kontrak YAML tetap bisa dibuka dari server lokal.
- Di luar lingkungan lokal, halaman Swagger hanya tersedia jika pengelola server mengaktifkan `API_DOCS_PUBLIK`. Cara kerja izin tiap endpoint tetap mengikuti peran akun.
