# Rilis SIKAP di Ubuntu

Gunakan direktori rilis terpisah. Simpan rilis sebelumnya, cadangan database, konfigurasi dan berkas unggahan sebelum mengganti rilis aktif. Jangan menimpa .env, membuat ulang APP_KEY, menjalankan migrate:fresh atau mengisi ulang seeder pada sistem yang sudah berisi data.

## Konfigurasi

Untuk web dan API dalam satu instalasi Laravel, sesuaikan contoh berikut dengan domain yang dipakai pengguna. Pertahankan kunci, koneksi database, akun SMTP dan pengaturan sesi milik server.

~~~dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://sikap.example
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=sikap.example
API_BASE_URL=
API_INTERNAL=true
KELOMPOK1_API_URL=
DATA_SOURCE=database
MAIL_MAILER=smtp
~~~

- Periksa dulu isi JSON lama di storage/app/private. Rekonsiliasi data yang hanya tersimpan di JSON sebelum beralih ke database. DATA_SOURCE=json masih didukung bila sengaja digunakan.
- Pilih satu domain utama dan arahkan alias ke domain itu. Jika beberapa host dipakai, tambahkan host tepercaya ke SANCTUM_STATEFUL_DOMAINS dengan pemisah koma tanpa spasi dan sertakan port nonstandar. Cocokkan cookie sesi dengan domain. Pastikan Laravel menerima HTTPS dari proxy yang dipercaya. Pasang di root domain karena sebagian fetch diawali /api/v1.
- Untuk API terpisah, gunakan API_INTERNAL=false, API_BASE_URL lengkap sampai /api/v1 dan API_TOKEN_SESI=true. Pastikan API dapat memvalidasi token Sanctum pengguna dari instalasi web dan tabel personal_access_tokens tersedia. Login ulang untuk membuat token. KELOMPOK1_API_URL dapat mengarahkan katalog ke layanan khusus. Klien lama /api/v1/api/v2 tetap didukung bersama /api/v2.
- Isi MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS sesuai penyedia. Uji pengiriman OTP sungguhan ke akun uji. Mailer log dan array memang ditolak untuk OTP produksi.
- Pastikan jalur sertifikat database bila digunakan sesuai filesystem Ubuntu. Pastikan PHP CLI dan PHP-FPM memiliki ekstensi yang sama, termasuk ZIP, GD, mbstring, XML dan PDO MySQL. Sesuaikan ukuran body web server, upload_max_filesize dan post_max_size dengan total ukuran form. Beberapa form menerima hingga 10 MiB per berkas. Ukur kebutuhan memori PDF berdasarkan dokumen terbesar.

## Validasi rilis

Arahkan document root ke public. Teruskan permintaan dinamis ke public/index.php. Sambungkan storage persisten termasuk app/private dan app/public dari server lama. Beri akses tulis kepada akun PHP untuk storage dan bootstrap/cache. Hindari menyalin cache Laravel, public/hot dan symlink Windows ke Ubuntu.

~~~sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
npm ci
npm run build
php artisan migrate:status
~~~

Tinjau migrasi yang tertunda secara terpisah sebelum rilis. Jika public/storage belum ada, jalankan php artisan storage:link. Bila sudah ada, pastikan target benar dan jangan menghapus direktori berisi unggahan.

~~~sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan sikap:periksa-produksi
~~~

Jalankan pemeriksaan sebagai pengguna proses PHP. Perintah menguji tulis, baca dan hapus file sementara acak pada kedua disk. Status keluar 1 berarti ada pemeriksaan yang gagal. Pemeriksaan tidak mengirim email dan tidak menguji koneksi HTTP ke situs.

### Salinan foto publik Prestasi

Setelah migrasi `2026_12_17_110000_create_prestasi_foto_salinan_table.php` berjalan, jalankan `php artisan prestasi:salin-foto` untuk memproses kelompok pertama bukti foto Google Drive yang sudah ada. Aktifkan `php artisan schedule:run` setiap menit di satu server aplikasi yang memakai database bersama. Jika scheduler Laravel sudah berjalan, jadwal penyalinan terdaftar otomatis. Di lokal, satu kelompok dapat diproses dengan perintah yang sama atau scheduler dapat dijalankan lewat `php artisan schedule:work`.

Server yang menjalankan penyalinan perlu bisa membuka Google Drive. Perintah hanya menyimpan gambar JPG, PNG, dan WebP dari berkas asli yang dapat diunduh tanpa login, hingga 5 MB dan 12 megapiksel. Foto dirender ulang dalam format JPEG dengan sisi terpanjang maksimal 1.000 piksel. Jika Drive membatasi permintaan, scheduler mencoba lagi dengan jeda bertahap. Bukti PDF tetap berupa tautan. Mengganti atau menghapus bukti di aplikasi menghapus salinannya. Mencabut akses di Drive saja tidak menghapus foto yang sudah disalin.

## Uji penerimaan

1. Login dengan akun uji keempat peran. Cek notifikasi, profil, katalog serta kesesuaian jumlah mahasiswa dan dosen dengan database.
2. Uji simpan kurikulum, impor XLSX, ekspor XLSX dan PDF, serta OTP. Buka ulang hasil perubahan.
3. Uji lampiran mahasiswa, pengabdian dan penelitian dosen, keputusan admin dan kaprodi, lalu buka surat hasil sebagai dosen pemilik. Pastikan akun lain tetap ditolak.
4. Cek URL file lama dan unggahan baru setelah rilis berganti. Jika ada regresi, arahkan kembali ke rilis sebelumnya beserta konfigurasi yang cocok. Pertahankan perubahan data dan storage. Rilis perbaikan ini tidak menambah migrasi.
