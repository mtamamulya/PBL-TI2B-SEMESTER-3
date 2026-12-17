<?php

use App\BackendKel1\ProfilProdi\FasilitasProdiController;
use App\BackendKel1\ProfilProdi\SlideshowController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\Kelompok1\Admin\AdminAkreditasiController;
// ---------- Controller Publik & Landing ----------
use App\Http\Controllers\Kelompok1\Admin\AdminBeritaController;
use App\Http\Controllers\Kelompok1\Admin\AdminDashboardController;
use App\Http\Controllers\Kelompok1\Admin\AdminDosenController;
use App\Http\Controllers\Kelompok1\Admin\AdminJenisDokumenController;
use App\Http\Controllers\Kelompok1\Admin\AdminKategoriKegiatanController;
use App\Http\Controllers\Kelompok1\Admin\AdminKegiatanController;
use App\Http\Controllers\Kelompok1\Admin\AdminKegiatanDetailShowController;
use App\Http\Controllers\Kelompok1\Admin\AdminKurikulumController;
use App\Http\Controllers\Kelompok1\Admin\AdminMahasiswaController;
// ---------- Controller Admin ----------
use App\Http\Controllers\Kelompok1\Admin\AdminMataKuliahController;
use App\Http\Controllers\Kelompok1\Admin\AdminPengajuanController;
use App\Http\Controllers\Kelompok1\Admin\AdminPrestasiController;
use App\Http\Controllers\Kelompok1\Admin\AdminProfilController;
use App\Http\Controllers\Kelompok1\Admin\AdminTinjauPengajuanController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiDokumentasiKegiatanController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiKegiatanHapusController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiKegiatanLaporanController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiKelompokBidangController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiNotifikasiController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiPenetapanPengajaranController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiPrestasiLaporanController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiProfilProdiController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiSkimController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKaprodiTahunAkademikController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\AdminKegiatanTambahController;
use App\Http\Controllers\Kelompok1\AdminKaprodi\KaprodiKegiatanController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiBeritaController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiDashboardController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiDosenController;
// ---------- Controller Kaprodi ----------
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiJenisDokumenController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiKategoriKegiatanController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiKegiatanDetailShowController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiKurikulumController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiMahasiswaController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiMataKuliahController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiPengajuanController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiPrestasiController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiProfilController;
use App\Http\Controllers\Kelompok1\Kaprodi\KaprodiTandaTanganController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1AkreditasiController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1BeritaController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1FasilitasController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1FotoDosenController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1KurikulumController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1MataKuliahController;
use App\Http\Controllers\Kelompok1\Landing\LandingKel1PrestasiController;
use App\Http\Controllers\PemulihanController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\KaprodiOnly;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/dosen-publik/{id}/foto', LandingKel1FotoDosenController::class)->whereNumber('id')->name('publik.dosen.foto');
Route::get('/mata-kuliah', [LandingKel1MataKuliahController::class, 'index'])->name('mata-kuliah');
Route::get('/mata-kuliah/data', [LandingKel1MataKuliahController::class, 'data'])->name('mata-kuliah.data');
Route::get('/akreditasi', [LandingKel1AkreditasiController::class, 'index'])->name('akreditasi');
Route::get('/kurikulum', [LandingKel1KurikulumController::class, 'index'])->name('kurikulum');
Route::get('/fasilitas', [LandingKel1FasilitasController::class, 'index'])->name('fasilitas');
Route::get('/fasilitas/foto/{foto}', [FasilitasProdiController::class, 'tampilkanFoto'])->whereNumber('foto')->name('fasilitas.foto');
Route::get('/kabar', [LandingKel1BeritaController::class, 'index'])->name('publik.berita.index');
Route::get('/kabar/{id}/sampul', [LandingKel1BeritaController::class, 'sampul'])->whereNumber('id')->name('publik.berita.sampul');
Route::get('/kabar/{slug}', [LandingKel1BeritaController::class, 'show'])->name('publik.berita.show');
Route::get('/prestasi-trk', [LandingKel1PrestasiController::class, 'index'])->name('publik.prestasi.index');
Route::get('/prestasi-trk/foto/{id}', [LandingKel1PrestasiController::class, 'foto'])->whereNumber('id')->name('publik.prestasi.foto');
Route::get('/prestasi-trk/{prestasi}', [LandingKel1PrestasiController::class, 'show'])
    ->whereNumber('prestasi')
    ->name('publik.prestasi.show');

// ---------- Login & Pemulihan ----------
Route::view('/login', 'login')->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/lupa-sandi', [PemulihanController::class, 'show'])->name('password.request');
Route::post('/lupa-sandi/email', [PemulihanController::class, 'kirimOtp'])->middleware('throttle:5,1')->name('password.email');
Route::post('/lupa-sandi/otp', [PemulihanController::class, 'verifikasi'])->middleware('throttle:10,1')->name('password.otp');
Route::post('/lupa-sandi/kirim-ulang', [PemulihanController::class, 'kirimUlang'])->middleware('throttle:5,1')->name('password.kirim-ulang');
Route::post('/lupa-sandi/ubah-email', [PemulihanController::class, 'ubahEmail'])->name('password.ubah-email');
Route::post('/lupa-sandi/sandi', [PemulihanController::class, 'simpan'])->name('password.simpan');
Route::get('/lupa-sandi/email', fn () => redirect()->route('password.request'));

// ---------- Admin (dijaga AdminOnly) ----------
$ruteDokumentasi = static function (string $peran): void {
    Route::prefix('kegiatan/{id}/dokumentasi')->whereNumber('id')->name($peran.'.kegiatan.dokumentasi.')
        ->controller(AdminKaprodiDokumentasiKegiatanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{file}', 'show')->whereNumber('file')->name('show');
            Route::delete('/{file}', 'destroy')->whereNumber('file')->name('destroy');
        });
};

Route::prefix('admin')->middleware(AdminOnly::class)->group(function () use ($ruteDokumentasi) {
    $ruteDokumentasi('admin');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/notifikasi', [AdminKaprodiNotifikasiController::class, 'index'])->name('admin.notifikasi');
    Route::post('/notifikasi/baca-semua', [AdminKaprodiNotifikasiController::class, 'bacaSemua'])->name('admin.notifikasi.baca-semua');
    Route::post('/notifikasi/{id}/baca', [AdminKaprodiNotifikasiController::class, 'baca'])->where('id', '[A-Za-z0-9_-]+')->name('admin.notifikasi.baca');
    Route::post('/keluar', [AdminAuthController::class, 'logout'])->name('admin.logout');

    Route::get('akreditasi', [AdminAkreditasiController::class, 'index'])->name('admin.akreditasi');
    Route::post('akreditasi', [AdminAkreditasiController::class, 'store'])->name('admin.akreditasi.store');
    Route::put('akreditasi/{id}', [AdminAkreditasiController::class, 'update'])->name('admin.akreditasi.update');
    Route::patch('akreditasi/{id}/status', [AdminAkreditasiController::class, 'status'])->name('admin.akreditasi.status');
    Route::delete('akreditasi/{id}', [AdminAkreditasiController::class, 'destroy'])->name('admin.akreditasi.destroy');

    // Kurikulum TRK
    Route::get('/kurikulum/trk', [AdminKurikulumController::class, 'index'])->name('admin.kurikulum.trk');
    Route::get('/kurikulum/trk/opsi-angkatan', [AdminKurikulumController::class, 'opsiAngkatan'])->name('admin.kurikulum.opsi-angkatan');
    Route::post('/kurikulum/trk', [AdminKurikulumController::class, 'store'])->name('admin.kurikulum.store');
    Route::put('/kurikulum/trk/{id}', [AdminKurikulumController::class, 'update'])->name('admin.kurikulum.update');
    Route::patch('/kurikulum/trk/{id}/status', [AdminKurikulumController::class, 'status'])->name('admin.kurikulum.status');
    Route::delete('/kurikulum/trk/{id}', [AdminKurikulumController::class, 'destroy'])->name('admin.kurikulum.destroy');

    // Mata Kuliah
    Route::get('/kurikulum/mata-kuliah', [AdminMataKuliahController::class, 'index'])->name('admin.kurikulum.mata-kuliah');
    Route::get('kurikulum/mata-kuliah/tambah', [AdminMataKuliahController::class, 'create'])->name('admin.kurikulum.mata-kuliah.create');
    Route::post('kurikulum/mata-kuliah', [AdminMataKuliahController::class, 'store'])->name('admin.kurikulum.mata-kuliah.store');
    Route::get('kurikulum/mata-kuliah/{id}/edit', [AdminMataKuliahController::class, 'edit'])->whereNumber('id')->name('admin.kurikulum.mata-kuliah.edit');
    Route::put('kurikulum/mata-kuliah/{id}', [AdminMataKuliahController::class, 'update'])->whereNumber('id')->name('admin.kurikulum.mata-kuliah.update');
    Route::delete('kurikulum/mata-kuliah/{id}', [AdminMataKuliahController::class, 'destroy'])->whereNumber('id')->name('admin.kurikulum.mata-kuliah.destroy');

    // Tahun Akademik (Admin: daftar, tambah dan aktivasi)
    Route::get('/kurikulum/tahun-akademik', [AdminKaprodiTahunAkademikController::class, 'index'])
        ->name('admin.kurikulum.tahun-akademik');
    Route::post('/kurikulum/tahun-akademik', [AdminKaprodiTahunAkademikController::class, 'store'])
        ->name('admin.kurikulum.tahun-akademik.store');
    Route::post('/kurikulum/tahun-akademik/aktif', [AdminKaprodiTahunAkademikController::class, 'aktifkan'])
        ->name('admin.kurikulum.tahun-akademik.aktifkan');

    // Penetapan Pengajaran (Admin & Kaprodi: CRUD)
    Route::prefix('kurikulum/penetapan-pengajaran')
        ->name('admin.kurikulum.penetapan-pengajaran')
        ->controller(AdminKaprodiPenetapanPengajaranController::class)
        ->group(function () {
            Route::get('/', 'index');
            Route::get('/opsi', 'opsi')->name('.opsi');
            Route::get('/arsip', 'arsipIndex')->name('.arsip.index');
            Route::get('/arsip/{id}', 'arsipDetail')->whereNumber('id')->name('.arsip.detail');
            Route::delete('/arsip/{id}', 'arsipHapus')->whereNumber('id')->name('.arsip.hapus');
            Route::patch('/arsip/{id}/pulihkan', 'arsipPulihkan')->whereNumber('id')->name('.arsip.pulihkan');
            Route::get('/paket', 'paketIndex')->name('.paket.index');
            Route::post('/paket', 'paketStore')->name('.paket.store');
            Route::patch('/paket/{idPaket}/pengampu', 'pengampuPaket')->whereNumber('idPaket')->name('.paket.pengampu');
            Route::patch('/paket/{idPaket}', 'paketUpdate')->whereNumber('idPaket')->name('.paket.update');
            Route::delete('/paket/{idPaket}', 'paketDestroy')->whereNumber('idPaket')->name('.paket.destroy');
            Route::get('/pengampu', 'pengampuIndex')->name('.pengampu.index');
            Route::post('/pengampu', 'pengampuStore')->name('.pengampu.store');
            Route::patch('/pengampu/{idPenugasan}', 'pengampuUpdate')->whereNumber('idPenugasan')->name('.pengampu.update');
            Route::delete('/pengampu/{idPenugasan}', 'pengampuDestroy')->whereNumber('idPenugasan')->name('.pengampu.destroy');
            Route::get('/pengampu/{idPenugasan}/pengganti', 'penggantiIndex')->whereNumber('idPenugasan')->name('.pengganti.index');
            Route::post('/pengampu/{idPenugasan}/pengganti', 'penggantiStore')->whereNumber('idPenugasan')->name('.pengganti.store');
            Route::patch('/pengampu/{idPenugasan}/pengganti/{idPengganti}', 'penggantiUpdate')->whereNumber(['idPenugasan', 'idPengganti'])->name('.pengganti.update');
            Route::delete('/pengampu/{idPenugasan}/pengganti/{idPengganti}', 'penggantiDestroy')->whereNumber(['idPenugasan', 'idPengganti'])->name('.pengganti.destroy');
        });

    // Data Dosen
    Route::get('/dosen', [AdminDosenController::class, 'index'])->name('admin.dosen');
    Route::get('dosen/tambah', [AdminDosenController::class, 'create'])->name('admin.dosen.create');
    Route::post('dosen', [AdminDosenController::class, 'store'])->name('admin.dosen.store');
    Route::get('/dosen/{id}', [AdminDosenController::class, 'show'])->name('admin.dosen.show');
    Route::get('/dosen/{id}/edit', [AdminDosenController::class, 'edit'])->name('admin.dosen.edit');
    Route::put('/dosen/{id}', [AdminDosenController::class, 'update'])->name('admin.dosen.update');
    Route::patch('/dosen/{id}/status', [AdminDosenController::class, 'toggleStatus'])->name('admin.dosen.status');

    // Data Mahasiswa
    Route::get('/mahasiswa', [AdminMahasiswaController::class, 'index'])->name('admin.mahasiswa');
    Route::get('mahasiswa/tambah', [AdminMahasiswaController::class, 'create'])->name('admin.mahasiswa.create');
    Route::post('mahasiswa', [AdminMahasiswaController::class, 'store'])->name('admin.mahasiswa.store');
    Route::get('/mahasiswa/{id}', [AdminMahasiswaController::class, 'show'])->name('admin.mahasiswa.show');
    Route::get('/mahasiswa/{id}/edit', [AdminMahasiswaController::class, 'edit'])->name('admin.mahasiswa.edit');
    Route::put('/mahasiswa/{id}', [AdminMahasiswaController::class, 'update'])->name('admin.mahasiswa.update');
    Route::post('/mahasiswa/buat-kelas', [AdminMahasiswaController::class, 'buatKelasSemester'])->name('admin.mahasiswa.buat-kelas');
    Route::patch('/mahasiswa/{id}/toggle-status', [AdminMahasiswaController::class, 'toggleStatus'])->name('admin.mahasiswa.toggle-status');

    // Kegiatan (Menggunakan AdminKegiatanTambahController untuk Create & Store)
    Route::get('/kegiatan', [AdminKegiatanController::class, 'index'])->name('admin.kegiatan.index');
    Route::get('/kegiatan/tambah', [AdminKegiatanTambahController::class, 'create'])->name('admin.kegiatan.create');
    Route::get('/kegiatan/tambah/kategori/{id}', [AdminKegiatanTambahController::class, 'kategori'])->whereNumber('id')->name('admin.kegiatan.create.kategori');
    Route::post('/kegiatan', [AdminKegiatanTambahController::class, 'store'])->name('admin.kegiatan.store');
    // Nama lama untuk tautan/breadcrumb lama; daftar kegiatan kini satu halaman bertab (sama seperti sisi kaprodi).
    Route::redirect('/kegiatan/dosen', '/admin/kegiatan?tab=dosen')->name('admin.kegiatan.dosen');
    Route::redirect('/kegiatan/mahasiswa', '/admin/kegiatan?tab=mahasiswa')->name('admin.kegiatan.mahasiswa');
    Route::redirect('/kegiatan/prodi', '/admin/kegiatan?tab=prodi')->name('admin.kegiatan.prodi');

    Route::get('/kegiatan/dosen/laporan', [AdminKaprodiKegiatanLaporanController::class, 'dosen'])->name('admin.kegiatan.dosen.laporan');
    Route::get('/kegiatan/mahasiswa/laporan', [AdminKaprodiKegiatanLaporanController::class, 'mahasiswa'])->name('admin.kegiatan.mahasiswa.laporan');
    Route::get('/kegiatan/prodi/laporan', [AdminKaprodiKegiatanLaporanController::class, 'prodi'])->name('admin.kegiatan.prodi.laporan');
    Route::get('/kegiatan/semua/laporan', [AdminKaprodiKegiatanLaporanController::class, 'semua'])->name('admin.kegiatan.semua.laporan');
    Route::get('/kegiatan/mahasiswa/{id}', [AdminKegiatanDetailShowController::class, 'show'])->defaults('jenis', 'mahasiswa')->name('admin.kegiatan.mahasiswa.detail.show');
    Route::get('/kegiatan/dosen/{id}', [AdminKegiatanDetailShowController::class, 'show'])->defaults('jenis', 'dosen')->name('admin.kegiatan.dosen.detail.show');
    Route::get('/kegiatan/prodi/{id}', [AdminKegiatanDetailShowController::class, 'show'])->defaults('jenis', 'prodi')->name('admin.kegiatan.prodi.detail.show');
    Route::delete('/kegiatan/dosen/{id}', [AdminKaprodiKegiatanHapusController::class, 'dosen'])->name('admin.kegiatan.dosen.destroy');
    Route::delete('/kegiatan/mahasiswa/{id}', [AdminKaprodiKegiatanHapusController::class, 'mahasiswa'])->name('admin.kegiatan.mahasiswa.destroy');
    Route::delete('/kegiatan/prodi/{id}', [AdminKaprodiKegiatanHapusController::class, 'prodi'])->whereNumber('id')->name('admin.kegiatan.prodi.destroy');
    // Jenis Dokumen
    Route::get('/kegiatan/jenis-dokumen', [AdminJenisDokumenController::class, 'index'])->name('admin.kegiatan.jenis-dokumen');
    Route::post('/kegiatan/jenis-dokumen', [AdminJenisDokumenController::class, 'store'])->name('admin.kegiatan.jenis-dokumen.store');
    Route::put('/kegiatan/jenis-dokumen/{id}', [AdminJenisDokumenController::class, 'update'])->name('admin.kegiatan.jenis-dokumen.update');
    Route::delete('/kegiatan/jenis-dokumen/{id}', [AdminJenisDokumenController::class, 'destroy'])->name('admin.kegiatan.jenis-dokumen.destroy');

    // Kategori Kegiatan
    Route::get('/kegiatan/kategori-kegiatan', [AdminKategoriKegiatanController::class, 'index'])->name('admin.kegiatan.kategori-kegiatan');
    Route::get('/kegiatan/kategori-kegiatan/tambah', [AdminKategoriKegiatanController::class, 'create'])->name('admin.kegiatan.kategori-kegiatan.create');
    Route::get('/kegiatan/kategori-kegiatan/{id}/edit', [AdminKategoriKegiatanController::class, 'edit'])->name('admin.kegiatan.kategori-kegiatan.edit');
    Route::post('/kegiatan/kategori-kegiatan', [AdminKategoriKegiatanController::class, 'store'])->name('admin.kegiatan.kategori-kegiatan.store');
    Route::put('/kegiatan/kategori-kegiatan/{id}', [AdminKategoriKegiatanController::class, 'update'])->name('admin.kegiatan.kategori-kegiatan.update');
    Route::delete('/kegiatan/kategori-kegiatan/{id}', [AdminKategoriKegiatanController::class, 'destroy'])->name('admin.kegiatan.kategori-kegiatan.destroy');

    // Kelompok Bidang
    Route::get('/kegiatan/kelompok-bidang', [AdminKaprodiKelompokBidangController::class, 'index'])->name('admin.kegiatan.kelompok-bidang');
    Route::post('/kegiatan/kelompok-bidang', [AdminKaprodiKelompokBidangController::class, 'store'])->name('admin.kegiatan.kelompok-bidang.store');
    Route::put('/kegiatan/kelompok-bidang/{id}', [AdminKaprodiKelompokBidangController::class, 'update'])->name('admin.kegiatan.kelompok-bidang.update');
    Route::delete('/kegiatan/kelompok-bidang/{id}', [AdminKaprodiKelompokBidangController::class, 'destroy'])->name('admin.kegiatan.kelompok-bidang.destroy');

    // Skim (admin + kaprodi: CRUD)
    Route::get('/kegiatan/skim', [AdminKaprodiSkimController::class, 'index'])->name('admin.kegiatan.skim');
    Route::post('/kegiatan/skim', [AdminKaprodiSkimController::class, 'store'])->name('admin.kegiatan.skim.store');
    Route::put('/kegiatan/skim/{id}', [AdminKaprodiSkimController::class, 'update'])->name('admin.kegiatan.skim.update');
    Route::delete('/kegiatan/skim/{id}', [AdminKaprodiSkimController::class, 'destroy'])->name('admin.kegiatan.skim.destroy');

    // Profil Prodi
    Route::get('/prodi/profil', [AdminKaprodiProfilProdiController::class, 'index'])->name('admin.prodi.profil');
    Route::prefix('prodi/slideshow')->name('admin.prodi.slideshow.')->controller(SlideshowController::class)->group(function () {
        Route::get('/{id}/foto', 'fotoStaf')->whereNumber('id')->name('foto');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::patch('/{id}/urutan', 'geser')->whereNumber('id')->name('geser');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
    Route::prefix('prodi/fasilitas')->name('admin.prodi.fasilitas.')->controller(FasilitasProdiController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('/{fasilitas}', 'update')->whereNumber('fasilitas')->name('update');
        Route::delete('/{fasilitas}', 'destroy')->whereNumber('fasilitas')->name('destroy');
        Route::post('/{fasilitas}/foto', 'tambahFoto')->whereNumber('fasilitas')->name('foto.store');
        Route::patch('/{fasilitas}/foto/{foto}/utama', 'jadikanUtama')->whereNumber(['fasilitas', 'foto'])->name('foto.utama');
        Route::delete('/{fasilitas}/foto/{foto}', 'hapusFoto')->whereNumber(['fasilitas', 'foto'])->name('foto.destroy');
    });
    Route::put('/prodi/profil/ketua', [AdminKaprodiProfilProdiController::class, 'simpanKetua'])->name('admin.prodi.profil.ketua.update');
    Route::put('/prodi/profil', [AdminKaprodiProfilProdiController::class, 'update'])->name('admin.prodi.profil.update');
    Route::post('/prodi/profil/logo', [AdminKaprodiProfilProdiController::class, 'unggahLogo'])->name('admin.prodi.profil.logo.store');
    Route::delete('/prodi/profil/logo/{jenis}', [AdminKaprodiProfilProdiController::class, 'hapusLogo'])
        ->where('jenis', 'utama|footer')
        ->name('admin.prodi.profil.logo.destroy');

    // Berita
    Route::get('berita', [AdminBeritaController::class, 'index'])->name('admin.berita');
    Route::get('berita/tambah', [AdminBeritaController::class, 'create'])->name('admin.berita.create');
    Route::post('berita/gambar-konten', [AdminBeritaController::class, 'uploadGambarKonten'])->name('admin.berita.upload-gambar');
    Route::get('berita/{id}', [AdminBeritaController::class, 'show'])->name('admin.berita.show');
    Route::post('berita', [AdminBeritaController::class, 'store'])->name('admin.berita.store');
    Route::get('berita/{id}/edit', [AdminBeritaController::class, 'edit'])->name('admin.berita.edit');
    Route::put('berita/{id}', [AdminBeritaController::class, 'update'])->name('admin.berita.update');
    Route::patch('berita/{id}/tinjau', [AdminBeritaController::class, 'tinjau'])->name('admin.berita.tinjau');
    Route::delete('berita/{id}', [AdminBeritaController::class, 'destroy'])->name('admin.berita.destroy');

    // Pengajuan
    Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('admin.pengajuan');
    Route::get('/pengajuan/{id}', [AdminTinjauPengajuanController::class, 'show'])->name('admin.pengajuan.show');
    Route::post('/pengajuan/{id}/keputusan', [AdminTinjauPengajuanController::class, 'keputusan'])->name('admin.pengajuan.keputusan');
    Route::put('/pengajuan/{id}/nomor-surat', [AdminTinjauPengajuanController::class, 'koreksiNomorSurat'])->whereNumber('id')->name('admin.pengajuan.nomor-surat');
    Route::post('/pengajuan/{id}/selesaikan', [AdminTinjauPengajuanController::class, 'selesaikan'])->name('admin.pengajuan.selesaikan');

    // Profil
    Route::get('/profil', [AdminProfilController::class, 'index'])->name('admin.profil');

    // Prestasi
    Route::get('/prestasi', [AdminPrestasiController::class, 'index'])->name('admin.prestasi');
    Route::get('/prestasi/tambah', [AdminPrestasiController::class, 'create'])->name('admin.prestasi.create');
    // Laporan Prestasi (PDF/Excel)
    Route::get('/prestasi/semua/laporan', [AdminKaprodiPrestasiLaporanController::class, 'semua'])->name('admin.prestasi.semua.laporan');
    Route::get('/prestasi/dosen/laporan', [AdminKaprodiPrestasiLaporanController::class, 'dosen'])->name('admin.prestasi.dosen.laporan');
    Route::get('/prestasi/mahasiswa/laporan', [AdminKaprodiPrestasiLaporanController::class, 'mahasiswa'])->name('admin.prestasi.mahasiswa.laporan');
    Route::post('/prestasi', [AdminPrestasiController::class, 'store'])->name('admin.prestasi.store');
    Route::get('/prestasi/{id}', [AdminPrestasiController::class, 'show'])->name('admin.prestasi.show');
    Route::get('/prestasi/{id}/edit', [AdminPrestasiController::class, 'edit'])->name('admin.prestasi.edit');
    Route::put('/prestasi/{id}', [AdminPrestasiController::class, 'update'])->name('admin.prestasi.update');
    Route::delete('/prestasi/{id}', [AdminPrestasiController::class, 'destroy'])->name('admin.prestasi.destroy');

    // Placeholder otomatis dari config/admin.php
    $sudahAda = [
        'admin.dashboard',
        'admin.kegiatan.index',
        'admin.kegiatan.create',
        'admin.kurikulum.trk',
        'admin.kurikulum.mata-kuliah',
        'admin.kurikulum.tahun-akademik',
        'admin.dosen',
        'admin.mahasiswa',
        'admin.kegiatan.mahasiswa',
        'admin.kegiatan.dosen',
        'admin.kegiatan.prodi',
        'admin.kegiatan.jenis-dokumen',
        'admin.kegiatan.kategori-kegiatan',
        'admin.kegiatan.kelompok-bidang',
        'admin.kegiatan.skim',
        'admin.prodi.profil',
        'admin.prodi.profil.update',
        'admin.prodi.profil.logo.store',
        'admin.prodi.profil.logo.destroy',
        'admin.pengajuan',
        'admin.berita',
        'admin.pengajuan.show',
        'admin.pengajuan.keputusan',
        'admin.pengajuan.nomor-surat',
        'admin.akreditasi',
        'admin.profil',
        'admin.prestasi',
        'admin.prestasi.create',
        'admin.prestasi.show',
        'admin.prestasi.edit',
        'admin.kurikulum.penetapan-pengajaran',
    ];

    foreach (config('admin.menu') as $m) {
        foreach ($m['children'] ?? [$m] as $c) {
            if (($c['route'] ?? null) && ! in_array($c['route'], $sudahAda)) {
                Route::get($c['url'], [AdminDashboardController::class, 'placeholder'])->name($c['route']);
            }
        }
    }
});

// ---------- Kaprodi (dijaga KaprodiOnly) ----------
Route::prefix('kaprodi')->middleware(KaprodiOnly::class)->group(function () use ($ruteDokumentasi) {
    $ruteDokumentasi('kaprodi');
    Route::get('/dashboard', [KaprodiDashboardController::class, 'index'])->name('kaprodi.dashboard');
    Route::get('/notifikasi', [AdminKaprodiNotifikasiController::class, 'index'])->name('kaprodi.notifikasi');
    Route::post('/notifikasi/baca-semua', [AdminKaprodiNotifikasiController::class, 'bacaSemua'])->name('kaprodi.notifikasi.baca-semua');
    Route::post('/notifikasi/{id}/baca', [AdminKaprodiNotifikasiController::class, 'baca'])->where('id', '[A-Za-z0-9_-]+')->name('kaprodi.notifikasi.baca');
    Route::post('/keluar', [AdminAuthController::class, 'logout'])->name('kaprodi.logout');

    Route::get('/kurikulum/trk', [KaprodiKurikulumController::class, 'index'])->name('kaprodi.kurikulum.trk');
    Route::get('/kurikulum/trk/opsi-angkatan', [KaprodiKurikulumController::class, 'opsiAngkatan'])->name('kaprodi.kurikulum.opsi-angkatan');
    Route::post('/kurikulum/trk', [KaprodiKurikulumController::class, 'store'])->name('kaprodi.kurikulum.store');
    Route::put('/kurikulum/trk/{id}', [KaprodiKurikulumController::class, 'update'])->name('kaprodi.kurikulum.update');
    Route::patch('/kurikulum/trk/{id}/status', [KaprodiKurikulumController::class, 'status'])->name('kaprodi.kurikulum.status');
    Route::delete('/kurikulum/trk/{id}', [KaprodiKurikulumController::class, 'destroy'])->name('kaprodi.kurikulum.destroy');

    Route::get('/kurikulum/mata-kuliah', [KaprodiMataKuliahController::class, 'index'])->name('kaprodi.kurikulum.mata-kuliah');
    Route::get('/kurikulum/mata-kuliah/tambah', [KaprodiMataKuliahController::class, 'create'])->name('kaprodi.kurikulum.mata-kuliah.create');
    Route::post('/kurikulum/mata-kuliah', [KaprodiMataKuliahController::class, 'store'])->name('kaprodi.kurikulum.mata-kuliah.store');
    Route::get('/kurikulum/mata-kuliah/{id}/edit', [KaprodiMataKuliahController::class, 'edit'])->whereNumber('id')->name('kaprodi.kurikulum.mata-kuliah.edit');
    Route::put('/kurikulum/mata-kuliah/{id}', [KaprodiMataKuliahController::class, 'update'])->whereNumber('id')->name('kaprodi.kurikulum.mata-kuliah.update');
    Route::delete('/kurikulum/mata-kuliah/{id}', [KaprodiMataKuliahController::class, 'destroy'])->whereNumber('id')->name('kaprodi.kurikulum.mata-kuliah.destroy');
    // Tahun Akademik (Kaprodi: Read-Only, hanya GET)
    Route::get('/kurikulum/tahun-akademik', [AdminKaprodiTahunAkademikController::class, 'index'])->name('kaprodi.kurikulum.tahun-akademik');

    Route::get('/dosen', [KaprodiDosenController::class, 'index'])->name('kaprodi.dosen');
    Route::get('/mahasiswa', [KaprodiMahasiswaController::class, 'index'])->name('kaprodi.mahasiswa');
    Route::get('/dosen/{id}', [KaprodiDosenController::class, 'show'])->name('kaprodi.dosen.show');
    Route::get('/mahasiswa/{id}', [KaprodiMahasiswaController::class, 'show'])->name('kaprodi.mahasiswa.show');

    // Penetapan Pengajaran (Admin & Kaprodi: CRUD)
    Route::prefix('kurikulum/penetapan-pengajaran')
        ->name('kaprodi.kurikulum.penetapan-pengajaran')
        ->controller(AdminKaprodiPenetapanPengajaranController::class)
        ->group(function () {
            Route::get('/', 'index');
            Route::get('/opsi', 'opsi')->name('.opsi');
            Route::get('/arsip', 'arsipIndex')->name('.arsip.index');
            Route::get('/arsip/{id}', 'arsipDetail')->whereNumber('id')->name('.arsip.detail');
            Route::delete('/arsip/{id}', 'arsipHapus')->whereNumber('id')->name('.arsip.hapus');
            Route::patch('/arsip/{id}/pulihkan', 'arsipPulihkan')->whereNumber('id')->name('.arsip.pulihkan');
            Route::get('/paket', 'paketIndex')->name('.paket.index');
            Route::post('/paket', 'paketStore')->name('.paket.store');
            Route::patch('/paket/{idPaket}/pengampu', 'pengampuPaket')->whereNumber('idPaket')->name('.paket.pengampu');
            Route::patch('/paket/{idPaket}', 'paketUpdate')->whereNumber('idPaket')->name('.paket.update');
            Route::delete('/paket/{idPaket}', 'paketDestroy')->whereNumber('idPaket')->name('.paket.destroy');
            Route::get('/pengampu', 'pengampuIndex')->name('.pengampu.index');
            Route::post('/pengampu', 'pengampuStore')->name('.pengampu.store');
            Route::patch('/pengampu/{idPenugasan}', 'pengampuUpdate')->whereNumber('idPenugasan')->name('.pengampu.update');
            Route::delete('/pengampu/{idPenugasan}', 'pengampuDestroy')->whereNumber('idPenugasan')->name('.pengampu.destroy');
            Route::get('/pengampu/{idPenugasan}/pengganti', 'penggantiIndex')->whereNumber('idPenugasan')->name('.pengganti.index');
            Route::post('/pengampu/{idPenugasan}/pengganti', 'penggantiStore')->whereNumber('idPenugasan')->name('.pengganti.store');
            Route::patch('/pengampu/{idPenugasan}/pengganti/{idPengganti}', 'penggantiUpdate')->whereNumber(['idPenugasan', 'idPengganti'])->name('.pengganti.update');
            Route::delete('/pengampu/{idPenugasan}/pengganti/{idPengganti}', 'penggantiDestroy')->whereNumber(['idPenugasan', 'idPengganti'])->name('.pengganti.destroy');
        });

    // Kegiatan gabungan (Dosen | Mahasiswa | Prodi). URL lama dialihkan ke tab yang sesuai.
    Route::get('/kegiatan', [KaprodiKegiatanController::class, 'index'])->name('kaprodi.kegiatan.index');
    Route::get('/kegiatan/tambah', [AdminKegiatanTambahController::class, 'create'])->name('kaprodi.kegiatan.create');
    Route::get('/kegiatan/tambah/kategori/{id}', [AdminKegiatanTambahController::class, 'kategori'])->whereNumber('id')->name('kaprodi.kegiatan.create.kategori');
    Route::post('/kegiatan', [AdminKegiatanTambahController::class, 'store'])->name('kaprodi.kegiatan.store');
    Route::redirect('/kegiatan/dosen', '/kaprodi/kegiatan?tab=dosen')->name('kaprodi.kegiatan.dosen');
    Route::redirect('/kegiatan/mahasiswa', '/kaprodi/kegiatan?tab=mahasiswa')->name('kaprodi.kegiatan.mahasiswa');
    Route::redirect('/kegiatan/prodi', '/kaprodi/kegiatan?tab=prodi')->name('kaprodi.kegiatan.prodi');

    Route::get('/kegiatan/dosen/laporan', [AdminKaprodiKegiatanLaporanController::class, 'dosen'])->name('kaprodi.kegiatan.dosen.laporan');
    Route::get('/kegiatan/mahasiswa/laporan', [AdminKaprodiKegiatanLaporanController::class, 'mahasiswa'])->name('kaprodi.kegiatan.mahasiswa.laporan');
    Route::get('/kegiatan/prodi/laporan', [AdminKaprodiKegiatanLaporanController::class, 'prodi'])->name('kaprodi.kegiatan.prodi.laporan');
    Route::get('/kegiatan/semua/laporan', [AdminKaprodiKegiatanLaporanController::class, 'semua'])->name('kaprodi.kegiatan.semua.laporan');
    Route::get('/kegiatan/mahasiswa/{id}', [KaprodiKegiatanDetailShowController::class, 'show'])->defaults('jenis', 'mahasiswa')->name('kaprodi.kegiatan.mahasiswa.show');
    Route::get('/kegiatan/dosen/{id}', [KaprodiKegiatanDetailShowController::class, 'show'])->defaults('jenis', 'dosen')->name('kaprodi.kegiatan.dosen.show');
    Route::get('/kegiatan/prodi/{id}', [KaprodiKegiatanDetailShowController::class, 'show'])->defaults('jenis', 'prodi')->name('kaprodi.kegiatan.prodi.show');

    Route::get('berita', [KaprodiBeritaController::class, 'index'])->name('kaprodi.berita');
    Route::get('berita/tambah', [KaprodiBeritaController::class, 'create'])->name('kaprodi.berita.create');
    Route::post('berita/gambar-konten', [KaprodiBeritaController::class, 'uploadGambarKonten'])->name('kaprodi.berita.upload-gambar');
    Route::get('berita/{id}', [KaprodiBeritaController::class, 'show'])->name('kaprodi.berita.show');
    Route::post('berita', [KaprodiBeritaController::class, 'store'])->name('kaprodi.berita.store');
    Route::get('berita/{id}/edit', [KaprodiBeritaController::class, 'edit'])->name('kaprodi.berita.edit');
    Route::put('berita/{id}', [KaprodiBeritaController::class, 'update'])->name('kaprodi.berita.update');
    Route::delete('berita/{id}', [KaprodiBeritaController::class, 'destroy'])->name('kaprodi.berita.destroy');

    Route::get('/kegiatan/kategori-kegiatan', [KaprodiKategoriKegiatanController::class, 'index'])->name('kaprodi.kegiatan.kategori-kegiatan');
    Route::get('/kegiatan/jenis-dokumen', [KaprodiJenisDokumenController::class, 'index'])->name('kaprodi.kegiatan.jenis-dokumen');

    // Kelompok Bidang
    Route::get('/kegiatan/kelompok-bidang', [AdminKaprodiKelompokBidangController::class, 'index'])->name('kaprodi.kegiatan.kelompok-bidang');
    Route::post('/kegiatan/kelompok-bidang', [AdminKaprodiKelompokBidangController::class, 'store'])->name('kaprodi.kegiatan.kelompok-bidang.store');
    Route::put('/kegiatan/kelompok-bidang/{id}', [AdminKaprodiKelompokBidangController::class, 'update'])->name('kaprodi.kegiatan.kelompok-bidang.update');
    Route::delete('/kegiatan/kelompok-bidang/{id}', [AdminKaprodiKelompokBidangController::class, 'destroy'])->name('kaprodi.kegiatan.kelompok-bidang.destroy');

    // Skim (admin + kaprodi: CRUD)
    Route::get('/kegiatan/skim', [AdminKaprodiSkimController::class, 'index'])->name('kaprodi.kegiatan.skim');
    Route::post('/kegiatan/skim', [AdminKaprodiSkimController::class, 'store'])->name('kaprodi.kegiatan.skim.store');
    Route::put('/kegiatan/skim/{id}', [AdminKaprodiSkimController::class, 'update'])->name('kaprodi.kegiatan.skim.update');
    Route::delete('/kegiatan/skim/{id}', [AdminKaprodiSkimController::class, 'destroy'])->name('kaprodi.kegiatan.skim.destroy');

    // Profil Prodi
    Route::get('/prodi/profil', [AdminKaprodiProfilProdiController::class, 'index'])->name('kaprodi.prodi.profil');
    Route::get('/prodi/slideshow/{id}/foto', [SlideshowController::class, 'fotoStaf'])->whereNumber('id')->name('kaprodi.prodi.slideshow.foto');
    Route::get('/akreditasi', [AdminAkreditasiController::class, 'index'])->name('kaprodi.akreditasi');

    Route::delete('/kegiatan/dosen/{id}', [AdminKaprodiKegiatanHapusController::class, 'dosen'])->name('kaprodi.kegiatan.dosen.destroy');
    Route::delete('/kegiatan/mahasiswa/{id}', [AdminKaprodiKegiatanHapusController::class, 'mahasiswa'])->name('kaprodi.kegiatan.mahasiswa.destroy');
    Route::delete('/kegiatan/prodi/{id}', [AdminKaprodiKegiatanHapusController::class, 'prodi'])->whereNumber('id')->name('kaprodi.kegiatan.prodi.destroy');

    Route::get('/pengajuan', [KaprodiPengajuanController::class, 'index'])->name('kaprodi.pengajuan');
    Route::get('/pengajuan/{id}', [KaprodiPengajuanController::class, 'show'])->name('kaprodi.pengajuan.show');
    Route::post('/pengajuan/{id}/keputusan', [KaprodiPengajuanController::class, 'keputusan'])->name('kaprodi.pengajuan.keputusan');

    Route::get('/profil', [KaprodiProfilController::class, 'index'])->name('kaprodi.profil');

    Route::get('/prestasi', [KaprodiPrestasiController::class, 'index'])->name('kaprodi.prestasi');
    // Laporan Prestasi (PDF/Excel)
    Route::get('/prestasi/semua/laporan', [AdminKaprodiPrestasiLaporanController::class, 'semua'])->name('kaprodi.prestasi.semua.laporan');
    Route::get('/prestasi/dosen/laporan', [AdminKaprodiPrestasiLaporanController::class, 'dosen'])->name('kaprodi.prestasi.dosen.laporan');
    Route::get('/prestasi/mahasiswa/laporan', [AdminKaprodiPrestasiLaporanController::class, 'mahasiswa'])->name('kaprodi.prestasi.mahasiswa.laporan');
    Route::get('/prestasi/{id}', [KaprodiPrestasiController::class, 'show'])->name('kaprodi.prestasi.show');

    Route::get('/pengajuan/{id}/tanda-tangan', [KaprodiPengajuanController::class, 'ttdSurat'])->name('kaprodi.pengajuan.ttd');
    Route::get('/tanda-tangan/gambar', [KaprodiTandaTanganController::class, 'gambar'])->name('kaprodi.tanda-tangan.gambar');
    Route::post('/tanda-tangan', [KaprodiTandaTanganController::class, 'store'])->name('kaprodi.tanda-tangan.store');

    $sudahAdaKaprodi = [
        'kaprodi.dashboard',
        'kaprodi.kurikulum.trk',
        'kaprodi.kurikulum.mata-kuliah',
        'kaprodi.kurikulum.tahun-akademik',
        'kaprodi.dosen',
        'kaprodi.mahasiswa',
        'kaprodi.kegiatan.index',
        'kaprodi.kegiatan.create',
        'kaprodi.kegiatan.dosen',
        'kaprodi.kegiatan.mahasiswa',
        'kaprodi.kegiatan.prodi',
        'kaprodi.kegiatan.kategori-kegiatan',
        'kaprodi.kegiatan.jenis-dokumen',
        'kaprodi.kegiatan.kelompok-bidang',
        'kaprodi.kegiatan.skim',
        'kaprodi.prodi.profil',
        'kaprodi.akreditasi',
        'kaprodi.berita',
        'kaprodi.pengajuan',
        'kaprodi.pengajuan.show',
        'kaprodi.prestasi',
        'kaprodi.profil',
        'kaprodi.kurikulum.penetapan-pengajaran',
    ];

    foreach (config('kaprodi.menu') as $m) {
        foreach ($m['children'] ?? [$m] as $c) {
            if (($c['route'] ?? null) && ! in_array($c['route'], $sudahAdaKaprodi)) {
                Route::get($c['url'], [KaprodiDashboardController::class, 'placeholder'])->name($c['route']);
            }
        }
    }
});
