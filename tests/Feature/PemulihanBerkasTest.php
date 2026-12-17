<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfilePhoto;
use App\Repositories\AkreditasiDbStore;
use App\Repositories\DosenDbStore;
use App\Repositories\DosenStore;
use App\Repositories\KurikulumDbStore;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class PemulihanBerkasTest extends TestCase
{
    use RefreshDatabase;

    private function dataDosen(array $o = []): array
    {
        return array_merge([
            'nama' => 'UJI - Dosen '.uniqid(),
            'nip' => (string) random_int(1000000000, 9999999999),
            'status' => 'aktif',
            'email' => 'uji-'.uniqid().'@example.test',
            'role' => 'dosen',
            'password' => 'rahasia123',
            'pangkat' => 'Lektor',
            'golongan' => 'III/c',
            'sk' => '001/UJI/2026',
            'tanggal' => '2026-01-15',
        ], $o);
    }

    private function pakaiStoreDatabase(): void
    {
        $this->app->bind(DosenStore::class, DosenDbStore::class);
    }

    private function dataFormDosen(array $row, array $o = []): array
    {
        return array_merge([
            'nama_lengkap' => $row['nama'], 'nip' => $row['nip'], 'status_dosen' => 'aktif',
            'email' => $row['email'], 'role' => 'dosen', 'status_akun' => 'aktif',
        ], $o);
    }

    public static function pdfCases(): array
    {
        return [['kurikulum'], ['akreditasi']];
    }

    #[DataProvider('pdfCases')]
    public function test_pdf_lama_tetap_ada_jika_update_gagal(string $target): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Requires SQLite');
        }
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $label = $target;
        $store = $target === 'kurikulum' ? app(KurikulumDbStore::class) : app(AkreditasiDbStore::class);
        $data = ['name' => 'TRK 2025', 'year' => 2025, 'lembaga' => 'TEST'];
        $pdf = UploadedFile::fake()->createWithContent('old.pdf', "%PDF-1.4\nold\n%%EOF");
        $r = $label === 'kurikulum' ? $store->create($data, $pdf) : $store->create($data, true, $pdf);
        $this->assertTrue(Storage::disk('public')->exists($r['file']));
        DB::statement("CREATE TRIGGER stop_write_$label BEFORE UPDATE ON $label BEGIN SELECT RAISE(ABORT,'simulated write failure'); END");
        try {
            $store->update($r['id'], $data, UploadedFile::fake()->createWithContent('new.pdf', "%PDF-1.4\nnew\n%%EOF"));
            $this->fail('expected failure');
        } catch (QueryException $e) {
            $this->assertStringContainsString('simulated write failure', $e->getMessage());
        }
        $stored = DB::table($label)->where("id_$label", $r['id'])->value('link');
        $this->assertSame($r['file'], $stored);
        $alive = Storage::disk('public')->exists($stored);
        $this->assertTrue($alive, 'PDF lama hilang saat perubahan dibatalkan: '.$label);
        $this->assertCount(1, Storage::disk('public')->files($label));
        DB::statement("DROP TRIGGER stop_write_$label");
        $saved = $store->update($r['id'], $data, UploadedFile::fake()->createWithContent('baru.pdf', "%PDF-1.4\nbaru\n%%EOF"));
        Storage::disk('public')->assertMissing($stored);
        Storage::disk('public')->assertExists($saved['file']);
    }

    public function test_foto_akun_dari_admin_menggantikan_foto_pribadi_di_database(): void
    {
        Storage::fake('public');
        $this->pakaiStoreDatabase();
        $this->seed(DatabaseSeeder::class);
        $publik = 'foto-dosen/bersama.png';
        Storage::disk('public')->put($publik, UploadedFile::fake()->image('publik.png')->getContent());
        $row = app(DosenDbStore::class)->create($this->dataDosen(['foto' => $publik, 'foto_publik' => $publik]));
        $u = User::where('email', $row['email'])->firstOrFail();
        $old = UploadedFile::fake()->image('old.png', 20, 20)->getContent();
        UserProfilePhoto::create(['id_user' => $u->getKey(), 'image_data' => $old, 'mime_type' => 'image/png']);
        $admin = User::where('id_role', 1)->firstOrFail();
        $new = UploadedFile::fake()->image('new.png', 60, 60);
        $this->actingAs($admin, 'sanctum')->post('/api/v1/dosen/'.$row['id'], $this->dataFormDosen($row, ['_method' => 'PUT', 'foto' => $new]), ['Accept' => 'application/json'])->assertOk();
        $u = $u->fresh();
        $this->assertSame($new->getContent(), Storage::disk('public')->get($u->foto_profil));
        $response = $this->actingAs($u, 'web')->get($u->urlFotoProfil());
        $response->assertOk();
        $body = $response->baseResponse instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
        $this->assertTrue($body === $new->getContent(), 'Profil masih menampilkan gambar lama');
        Storage::disk('public')->assertExists($publik);
        $this->assertDatabaseHas('dosen', ['id_dosen' => $row['id'], 'foto_publik' => $publik]);
    }

    public function test_sampul_lama_tetap_ada_jika_penghapusan_berita_gagal(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Requires SQLite');
        }
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $u = User::where('email', 'dosen@trk.ac.id')->firstOrFail();
        $this->actingAs($u, 'sanctum');
        $path = 'berita/sampul/legacy.png';
        Storage::disk('public')->put($path, UploadedFile::fake()->image('cover.png')->getContent());
        $id = DB::table('berita')->insertGetId(['judul_berita' => 'Audit', 'isi_berita' => 'Draf uji', 'status' => 'draft', 'sampul' => '/storage/'.$path, 'id_user' => $u->getKey()]);
        DB::statement("CREATE TRIGGER stop_delete BEFORE DELETE ON berita BEGIN SELECT RAISE(ABORT,'simulated delete failure'); END");
        $this->deleteJson('/api/v1/dosen/berita/'.$id)->assertStatus(500);
        $this->assertDatabaseHas('berita', ['id_berita' => $id]);
        $this->assertTrue(Storage::disk('public')->exists($path), 'Sampul lama ikut hilang walaupun penghapusan berita dibatalkan');
        DB::statement('DROP TRIGGER stop_delete');
        $this->deleteJson('/api/v1/dosen/berita/'.$id)->assertOk();
        Storage::disk('public')->assertMissing($path);
    }
}
