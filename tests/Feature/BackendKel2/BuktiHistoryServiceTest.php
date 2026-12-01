<?php

namespace Tests\Feature\BackendKel2;

use App\BackendKel2\Dokumen\BuktiHistoryService;
use App\BackendKel2\Workflow\Timeline as WorkflowTimeline;
use App\Models\BuktiHistory;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\JenisKegiatan;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BuktiHistoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(): User
    {
        return User::factory()->create([
            'id_role' => Role::query()->firstOrCreate(['nama_role' => 'mahasiswa'])->getKey(),
        ]);
    }

    private function kegiatan(User $pemilik): Kegiatan
    {
        $jenis = JenisKegiatan::query()->firstOrCreate(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa']);
        $kategori = Kategori::query()->firstOrCreate([
            'id_jenis_kegiatan' => $jenis->getKey(),
            'nama_kategori' => 'Lomba',
        ]);

        return Kegiatan::create([
            'id_kategori' => $kategori->getKey(),
            'id_user' => $pemilik->getKey(),
            'nama_kegiatan' => 'Kegiatan Bukti History',
        ]);
    }

    private function dokumen(?Kegiatan $kegiatan): Dokumen
    {
        $jenis = JenisDokumen::query()->firstOrCreate(['nama_jenis_dokumen' => 'Proposal']);

        return Dokumen::create([
            'id_jenis_dokumen' => $jenis->getKey(),
            'id_kegiatan' => $kegiatan?->getKey(),
            'nama_file' => 'Proposal kegiatan',
            'tipe_dokumen' => 'tautan',
            'link_dokumen' => 'https://drive.google.com/file/d/abc123/preview',
            'is_lampiran' => false,
        ]);
    }

    private function timeline(Kegiatan $kegiatan): Timeline
    {
        return Timeline::create([
            'id_kegiatan' => $kegiatan->getKey(),
            'status' => 'diajukan',
            'tanggal_status' => now(),
        ]);
    }

    public function test_mencatat_bukti_untuk_dokumen_dan_timeline_kegiatan_yang_sama(): void
    {
        $kegiatan = $this->kegiatan($this->pengguna());
        $dokumen = $this->dokumen($kegiatan);
        $timeline = $this->timeline($kegiatan);

        $bukti = app(BuktiHistoryService::class)->catatBukti($dokumen, $timeline);

        $this->assertDatabaseHas('bukti_history', [
            'id_bukti_history' => $bukti->getKey(),
            'id_dokumen' => $dokumen->getKey(),
            'id_timeline' => $timeline->getKey(),
        ]);
    }

    public function test_pencatatan_bukti_idempoten_untuk_pasangan_yang_sama(): void
    {
        $kegiatan = $this->kegiatan($this->pengguna());
        $dokumen = $this->dokumen($kegiatan);
        $timeline = $this->timeline($kegiatan);
        $service = app(BuktiHistoryService::class);

        $pertama = $service->catatBukti($dokumen, $timeline);
        $kedua = $service->catatBukti($dokumen, $timeline);

        $this->assertSame($pertama->getKey(), $kedua->getKey());
        $this->assertSame(1, BuktiHistory::query()->where([
            'id_dokumen' => $dokumen->getKey(),
            'id_timeline' => $timeline->getKey(),
        ])->count());
    }

    public function test_menolak_dokumen_dan_timeline_dari_kegiatan_berbeda(): void
    {
        $pemilik = $this->pengguna();
        $dokumen = $this->dokumen($this->kegiatan($pemilik));
        $timeline = $this->timeline($this->kegiatan($pemilik));

        try {
            app(BuktiHistoryService::class)->catatBukti($dokumen, $timeline);
            $this->fail('ValidationException diharapkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('id_dokumen', $exception->errors());
        }

        $this->assertDatabaseCount('bukti_history', 0);
    }

    public function test_menolak_dokumen_tanpa_kegiatan(): void
    {
        $kegiatan = $this->kegiatan($this->pengguna());
        $dokumen = $this->dokumen(null);
        $timeline = $this->timeline($kegiatan);

        try {
            app(BuktiHistoryService::class)->catatBukti($dokumen, $timeline);
            $this->fail('ValidationException diharapkan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('id_dokumen', $exception->errors());
        }

        $this->assertDatabaseCount('bukti_history', 0);
    }

    public function test_menerima_kedua_jenis_model_timeline(): void
    {
        $kegiatan = $this->kegiatan($this->pengguna());
        $service = app(BuktiHistoryService::class);
        $timelineModel = $this->timeline($kegiatan);
        $timelineWorkflow = WorkflowTimeline::create([
            'id_kegiatan' => $kegiatan->getKey(),
            'status' => 'direview',
            'tanggal_status' => now()->addSecond(),
        ]);

        $service->catatBukti($this->dokumen($kegiatan), $timelineModel);
        $service->catatBukti($this->dokumen($kegiatan), $timelineWorkflow);

        $this->assertDatabaseCount('bukti_history', 2);
    }

    public function test_dokumen_yang_sudah_dicatat_sebagai_bukti_ditolak_saat_dihapus(): void
    {
        $pengguna = $this->pengguna();
        $kegiatan = $this->kegiatan($pengguna);
        $dokumen = $this->dokumen($kegiatan);
        $timeline = $this->timeline($kegiatan);
        app(BuktiHistoryService::class)->catatBukti($dokumen, $timeline);

        $this->actingAs($pengguna, 'sanctum')
            ->deleteJson("/api/v1/kegiatan/{$kegiatan->getKey()}/dokumen/{$dokumen->getKey()}")
            ->assertConflict()
            ->assertJsonPath('message', 'Dokumen tidak dapat dihapus karena masih digunakan sebagai bukti riwayat.');

        $this->assertDatabaseHas('dokumen', ['id_dokumen' => $dokumen->getKey()]);
    }
}
