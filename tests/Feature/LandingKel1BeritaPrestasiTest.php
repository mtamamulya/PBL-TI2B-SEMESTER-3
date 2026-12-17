<?php

namespace Tests\Feature;

use App\Http\Controllers\Kelompok1\Landing\LandingKel1PrestasiController;
use App\Models\JenisDokumen;
use App\Models\Prestasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LandingKel1BeritaPrestasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_berita_sidebar_shows_records_from_the_prestasi_table(): void
    {
        $this->seed(DatabaseSeeder::class);
        Http::fake(['*' => Http::response(['data' => []])]);
        Cache::store('file')->forget('publik_berita_daftar_v1');

        $user = User::firstOrCreate(
            ['email' => 'landing.prestasi@trk.ac.id'],
            ['id_role' => 4, 'password' => 'password', 'status' => true]
        );

        $prestasi = Prestasi::create([
            'id_user' => $user->id_user,
            'created_by' => $user->id_user,
            'id_kegiatan' => null,
            'jenis_prestasi' => 'akademik',
            'bidang_lomba' => 'Teknologi',
            'nama_lomba' => 'Capaian Prestasi Uji',
            'penyelenggara' => 'Polines',
            'lokasi' => 'Semarang',
            'capaian' => 'Juara 1',
            'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-12',
            'bentuk_partisipasi' => 'individu',
        ]);

        $this->get(route('publik.berita.index'))
            ->assertOk()
            ->assertSeeText('Capaian Prestasi Uji')
            ->assertSeeText('Juara 1')
            ->assertSee(route('publik.prestasi.show', $prestasi->getKey()), false);
    }

    public function test_prestasi_public_detail_displays_uploaded_photo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
        $user = User::firstOrCreate(
            ['email' => 'landing.photo@trk.ac.id'],
            ['id_role' => 4, 'password' => 'password', 'status' => true]
        );
        $prestasi = Prestasi::create([
            'id_user' => $user->id_user,
            'created_by' => $user->id_user,
            'jenis_prestasi' => 'akademik',
            'nama_lomba' => 'Prestasi dengan foto',
            'penyelenggara' => 'Polines',
            'lokasi' => 'Semarang',
            'capaian' => 'Juara 1',
            'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-12',
            'bentuk_partisipasi' => 'individu',
        ]);
        $jenis = JenisDokumen::firstOrCreate([
            'nama_jenis_dokumen' => 'Dokumentasi kegiatan',
        ]);
        $photo = UploadedFile::fake()->image('foto-prestasi.jpg');
        $path = $photo->store('bukti-prestasi', 'public');
        $prestasi->buktiPrestasi()->create([
            'id_jenis_dokumen' => $jenis->getKey(),
            'link' => $path,
            'nama_file' => 'foto-prestasi.jpg',
        ]);

        $this->get(route('publik.prestasi.show', $prestasi->getKey()))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($path), false)
            ->assertSee('Foto dokumentasi Prestasi dengan foto');
    }

    #[TestWith([null, null])]
    #[TestWith([
        'https://drive.google.com/file/d/contoh-foto/view?resourcekey=0-contoh',
        'https://drive.usercontent.google.com/download?id=contoh-foto&export=download&resourcekey=0-contoh',
    ])]
    #[TestWith([
        'https://drive.google.com/open?id=contoh-foto',
        'https://drive.usercontent.google.com/download?id=contoh-foto&export=download',
    ])]
    #[TestWith([
        'https://drive.google.com/uc?id=contoh-foto',
        'https://drive.usercontent.google.com/download?id=contoh-foto&export=download',
    ])]
    #[TestWith([
        'https://kampus-my.sharepoint.com/:i:/g/personal/akun_kampus/contoh-foto?e=token-uji',
        'https://kampus-my.sharepoint.com/:i:/g/personal/akun_kampus/contoh-foto?e=token-uji&download=1',
    ])]
    #[TestWith([
        'https://1drv.ms/i/s!contoh-foto?e=token-uji#preview',
        'https://1drv.ms/i/s!contoh-foto?e=token-uji&download=1',
    ])]
    #[TestWith([
        'https://onedrive.live.com/embed?resid=CONTOH%21123&authkey=%21izin-uji',
        'https://onedrive.live.com/download?resid=CONTOH%21123&authkey=%21izin-uji&download=1',
    ])]
    public function test_foto_prestasi_tampil_di_beranda_daftar_dan_detail(?string $tautanFoto, ?string $urlFoto): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
        $salinDrive = str_starts_with((string) $urlFoto, 'https://drive.usercontent.google.com/');
        $gambar = UploadedFile::fake()->image('foto-uji.png')->getContent();
        Http::fake([
            'https://drive.usercontent.google.com/download?id=contoh-foto*' => Http::sequence()
                ->push('', 429)
                ->whenEmpty(fn () => Http::response($gambar, 200, ['Content-Type' => 'image/png'])),
            'https://drive.usercontent.google.com/download?id=contoh-pdf-tanpa-ekstensi*' => Http::response('%PDF-1.7 pdf uji', 200, ['Content-Type' => 'application/pdf']),
            '*' => Http::response(['data' => []]),
        ]);
        Cache::store('file')->forget(LandingKel1PrestasiController::CACHE_DAFTAR_KEY);

        $user = User::firstOrCreate(
            ['email' => 'landing.card-photo@trk.ac.id'],
            ['id_role' => 4, 'password' => 'password', 'status' => true]
        );
        $prestasi = Prestasi::create([
            'id_user' => $user->id_user,
            'created_by' => $user->id_user,
            'jenis_prestasi' => 'akademik',
            'nama_lomba' => 'Prestasi dengan foto kartu',
            'penyelenggara' => 'Polines',
            'lokasi' => 'Semarang',
            'capaian' => 'Juara 1',
            'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-12',
            'bentuk_partisipasi' => 'individu',
        ]);
        $jenis = JenisDokumen::firstOrCreate([
            'nama_jenis_dokumen' => 'Dokumentasi kegiatan',
        ]);
        $pdf = 'https://drive.google.com/file/d/contoh-sertifikat/view';
        $sertifikat = JenisDokumen::firstOrCreate(['nama_jenis_dokumen' => 'Sertifikat']);
        $prestasi->buktiPrestasi()->create([
            'id_jenis_dokumen' => $sertifikat->getKey(),
            'link' => $pdf,
            'nama_file' => 'Sertifikat',
        ]);

        $pdfDrive = 'https://drive.google.com/file/d/contoh-pdf-drive/view';
        $prestasi->buktiPrestasi()->create([
            'id_jenis_dokumen' => $jenis->getKey(),
            'link' => $pdfDrive,
            'nama_file' => 'dokumentasi.pdf',
        ]);

        $pdfOneDrive = 'https://kampus-my.sharepoint.com/:b:/g/personal/akun_kampus/contoh-pdf?e=token-uji';
        $prestasi->buktiPrestasi()->create([
            'id_jenis_dokumen' => $jenis->getKey(),
            'link' => $pdfOneDrive,
            'nama_file' => 'Dokumentasi kegiatan',
        ]);

        $path = $tautanFoto ?? UploadedFile::fake()->image('foto-kartu.jpg')->store('bukti-prestasi', 'public');
        $bukti = $prestasi->buktiPrestasi()->create([
            'id_jenis_dokumen' => $jenis->getKey(),
            'link' => $path,
            'nama_file' => $tautanFoto ? 'Dokumentasi kegiatan' : 'foto-kartu.jpg',
        ]);
        $pdfTanpaEkstensi = $prestasi->buktiPrestasi()->create([
            'id_jenis_dokumen' => $jenis->getKey(),
            'link' => 'https://drive.google.com/file/d/contoh-pdf-tanpa-ekstensi/view',
            'nama_file' => 'Dokumentasi kegiatan',
        ]);
        $photoUrl = $urlFoto ?? Storage::disk('public')->url($path);
        if ($salinDrive) {
            $this->get(route('publik.prestasi.show', $prestasi->getKey()))->assertOk()
                ->assertDontSee('alt="Foto dokumentasi', false);
            $this->artisan('prestasi:salin-foto')->assertSuccessful();
            Http::assertSent(fn ($request) => $request->url() === $urlFoto);
            $photoUrl = route('publik.prestasi.foto', $bukti->getKey(), false);
            $this->get($photoUrl)->assertNotFound();
            $this->artisan('prestasi:salin-foto')->assertSuccessful();
            $this->get($photoUrl)->assertNotFound();
            $this->travel(3)->minutes();
            $this->artisan('prestasi:salin-foto')->assertSuccessful();
            $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->get(route('publik.prestasi.foto', $pdfTanpaEkstensi->getKey()))->assertNotFound();
        }
        $fallback = "onerror=\"this.hidden = true; this.nextElementSibling.classList.remove('hidden');\"";

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($photoUrl)
            ->assertSee($fallback, false)
            ->assertDontSee('download?id=contoh-sertifikat')
            ->assertDontSee('thumbnail?id=contoh-sertifikat')
            ->assertDontSee('thumbnail?id=contoh-pdf-drive');

        $this->get(route('publik.prestasi.index'))
            ->assertOk()
            ->assertSee($photoUrl)
            ->assertSee('x-on:error="item.img = null"', false)
            ->assertDontSee('download?id=contoh-sertifikat')
            ->assertDontSee('thumbnail?id=contoh-sertifikat')
            ->assertDontSee('thumbnail?id=contoh-pdf-drive');

        $this->get(route('publik.prestasi.show', $prestasi->getKey()))
            ->assertOk()
            ->assertSee($photoUrl)
            ->assertSee($pdf)
            ->assertSee($pdfOneDrive)
            ->assertSee($pdfDrive)
            ->assertSee($tautanFoto ?? Storage::disk('public')->url($path))
            ->assertSee($fallback, false)
            ->assertDontSee($pdfOneDrive.'&download=1')
            ->assertDontSee('download?id=contoh-sertifikat')
            ->assertDontSee('thumbnail?id=contoh-sertifikat')
            ->assertDontSee('thumbnail?id=contoh-pdf-drive');

        if ($salinDrive) {
            $bukti->update(['link' => 'https://drive.google.com/file/d/foto-baru/view']);
            $this->assertDatabaseMissing('prestasi_foto_salinan', ['id_bukti_prestasi' => $bukti->getKey()]);
            $this->get($photoUrl)->assertNotFound();
            $bukti->update(['link' => $tautanFoto]);
            $this->artisan('prestasi:salin-foto')->assertSuccessful();
            $this->assertDatabaseHas('prestasi_foto_salinan', ['id_bukti_prestasi' => $bukti->getKey(), 'siap' => true]);
            DB::table('bukti_prestasi')->where('id_bukti_prestasi', $bukti->getKey())->delete();
            $this->assertDatabaseMissing('prestasi_foto_salinan', ['id_bukti_prestasi' => $bukti->getKey()]);
            $this->get($photoUrl)->assertNotFound();
        }
    }
}
