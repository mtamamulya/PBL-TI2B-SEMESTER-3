<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DaftarPengajuanKel1Test extends TestCase
{
    public function test_validasi_api_keputusan_admin_tampil_di_isian_yang_tepat(): void
    {
        $base = $this->masukSebagai(1, 'admin');
        Http::fake([
            "$base/admin/pengajuan/123/keputusan" => Http::response(['errors' => [
                'nomor_sk' => ['Periksa nomor surat.'],
                'catatan_revisi' => ['Periksa catatan.'],
                'lampiran' => ['Periksa pilihan lampiran.'],
                'lampiran.0' => ['Lampiran yang dipilih tidak tersedia.'],
                'tanggal_sk' => ['Tanggal surat tidak valid.'],
            ]], 422),
            "$base/admin/pengajuan/123" => Http::response(['success' => true, 'data' => [
                'id_kegiatan' => 123,
                'status' => 'diajukan',
                'aksi_admin' => ['setujui', 'revisi', 'tolak'],
                'dokumen' => [['id_dokumen' => 42, 'nama_file' => 'Berkas uji']],
            ]]),
            "$base/admin/notifikasi/*" => Http::response(['success' => true, 'data' => ['jumlah' => 0]]),
        ]);

        $this->post('/admin/pengajuan/123/keputusan', [
            'aksi' => 'setujui',
            'nomor_surat' => '001/UJI',
            'catatan' => 'Catatan uji',
            'lampiran' => [0],
        ])->assertRedirect(route('admin.pengajuan.show', 123))
            ->assertSessionHasErrors([
                'nomor_surat' => 'Periksa nomor surat.',
                'catatan' => 'Periksa catatan.',
                'lampiran' => 'Periksa pilihan lampiran.',
                'api' => 'Tanggal surat tidak valid.',
            ]);

        $respons = $this->get('/admin/pengajuan/123')->assertOk()
            ->assertViewHas('lampiranTerpilih', [0])
            ->assertSee('Tanggal surat tidak valid.');
        $html = new \DOMDocument;
        $html->loadHTML($respons->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertSame('001/UJI', $html->getElementById('nomor_surat')->getAttribute('value'));
        $this->assertSame('Catatan uji', $html->getElementById('catatan')->textContent);
        $this->assertStringContainsString('Periksa nomor surat.', $html->getElementById('galat-nomor-surat')->textContent);
        $this->assertStringContainsString('Periksa catatan.', $html->getElementById('galat-catatan')->textContent);
        $this->assertStringContainsString('Periksa pilihan lampiran.', $html->getElementById('galat-lampiran')->textContent);
        $this->assertStringContainsString('Lampiran yang dipilih tidak tersedia.', $html->getElementById('galat-lampiran')->textContent);
    }

    #[TestWith(['diajukan', ['setujui', 'revisi', 'tolak'], true, true])]
    #[TestWith(['direvisi', ['setujui', 'revisi', 'tolak'], true, true])]
    #[TestWith(['direvisi', ['tolak'], false, true])]
    #[TestWith(['direview', [], false, false])]
    #[TestWith(['diterima', [], false, false])]
    #[TestWith(['ditolak', [], false, false])]
    #[TestWith(['selesai', [], false, false])]
    public function test_isian_tinjau_admin_mengikuti_aksi_yang_tersedia(string $status, array $aksi, bool $bisaSetujui, bool $bisaIsiCatatan): void
    {
        $base = $this->masukSebagai(1, 'admin');
        Http::fake([
            "$base/admin/pengajuan/123" => Http::response(['success' => true, 'data' => [
                'id_kegiatan' => 123,
                'status' => $status,
                'aksi_admin' => $aksi,
                'nomor_sk' => 'SURAT-TERSIMPAN',
                'catatan_revisi' => 'Catatan tersimpan',
                'template_surat' => 'Nomor [NOMOR_SURAT]',
                'dokumen' => [
                    ['nama_file' => 'Berkas tersimpan', 'is_lampiran' => true],
                    ['nama_file' => 'Berkas kedua', 'is_lampiran' => false],
                ],
            ]]),
            "$base/admin/notifikasi/*" => Http::response(['success' => true, 'data' => ['jumlah' => 0]]),
        ]);

        $respons = $this->withSession(['_old_input' => [
            'aksi' => 'setujui', 'nomor_surat' => 'SURAT-BELUM-DISIMPAN', 'lampiran' => [1], 'catatan' => 'Catatan draf',
        ]])->get('/admin/pengajuan/123')->assertOk()
            ->assertViewHas('lampiranTerpilih', $bisaSetujui ? [1] : [0]);

        $html = new \DOMDocument;
        $html->loadHTML($respons->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertSame(! $bisaSetujui && $status !== 'direview', $html->getElementById('nomor_surat')->hasAttribute('disabled'));
        $this->assertSame($status === 'direview' ? route('admin.pengajuan.nomor-surat', 123) : route('admin.pengajuan.keputusan', 123),
            $html->getElementById('form-keputusan')->getAttribute('action'));
        $this->assertSame($bisaSetujui ? 'SURAT-BELUM-DISIMPAN' : 'SURAT-TERSIMPAN', $html->getElementById('nomor_surat')->getAttribute('value'));
        $this->assertSame(! $bisaIsiCatatan, $html->getElementById('catatan')->hasAttribute('disabled'));
        $this->assertSame($bisaIsiCatatan ? 'Catatan draf' : 'Catatan tersimpan', $html->getElementById('catatan')->textContent);

        $lampiran = (new \DOMXPath($html))->query('//input[@name="lampiran[]"]');
        $this->assertCount(2, $lampiran);
        foreach ($lampiran as $i => $checkbox) {
            $this->assertSame(! $bisaSetujui, $checkbox->hasAttribute('disabled'));
            $this->assertSame($i === ($bisaSetujui ? 1 : 0), $checkbox->hasAttribute('checked'));
        }
    }

    public function test_web_admin_meneruskan_koreksi_nomor_surat_saja(): void
    {
        $base = $this->masukSebagai(1, 'admin');
        Http::fake([
            "$base/admin/pengajuan/123/nomor-surat" => Http::response(['success' => true, 'message' => 'Nomor surat berhasil dikoreksi.']),
        ]);

        $this->put(route('admin.pengajuan.nomor-surat', 123), ['nomor_surat' => '002/2026', 'aksi' => 'setujui', 'lampiran' => [4]])
            ->assertRedirect(route('admin.pengajuan.show', 123))
            ->assertSessionHas('success', 'Nomor surat berhasil dikoreksi.');
        Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
            && $request->data() === ['nomor_sk' => '002/2026']);
    }

    #[TestWith([1, 'admin'])]
    #[TestWith([2, 'kaprodi'])]
    public function test_galat_daftar_detail_dan_keputusan_tampil_di_halaman_pengajuan(int $id, string $peran): void
    {
        $base = $this->masukSebagai($id, $peran);
        Http::fake([
            "$base/$peran/pengajuan/123/keputusan" => Http::response(['message' => 'Pengajuan sudah diproses.'], 409),
            "$base/$peran/pengajuan/123" => Http::response(['message' => 'Layanan sementara gagal.'], 503),
            "$base/$peran/pengajuan/124" => Http::response(['message' => 'Pengajuan tidak ditemukan.'], 404),
            "$base/$peran/pengajuan?*" => fn (Request $request) => (int) $request['page'] === 1
                ? Http::response(['data' => [['id_kegiatan' => 123]], 'meta' => ['last_page' => 2]])
                : Http::response(['message' => 'Layanan sementara gagal.'], 503),
            "$base/$peran/notifikasi/*" => Http::response(['success' => true, 'data' => ['jumlah' => 0]]),
        ]);

        $this->get("/$peran/pengajuan")
            ->assertOk()
            ->assertViewHas('rows', [])
            ->assertSee('Daftar pengajuan gagal dimuat. Silakan coba lagi.')
            ->assertSee('Muat Ulang');
        $this->get("/$peran/pengajuan/123")
            ->assertRedirect(route("$peran.pengajuan"))
            ->assertSessionHas('error', 'Detail pengajuan gagal dimuat. Silakan buka kembali pengajuan.');
        $this->get("/$peran/pengajuan/124")->assertNotFound();

        foreach (['setujui', 'revisi', 'tolak'] as $aksi) {
            $this->post("/$peran/pengajuan/123/keputusan", ['aksi' => $aksi, 'nomor_surat' => '001', 'catatan' => 'Catatan uji'])
                ->assertRedirect(route("$peran.pengajuan.show", 123))
                ->assertSessionHas('error', 'Pengajuan sudah diproses.');
        }
    }

    #[TestWith([1, 'admin'])]
    #[TestWith([2, 'kaprodi'])]
    public function test_tab_status_memuat_semua_halaman_sesuai_peran(int $id, string $peran): void
    {
        $base = $this->masukSebagai($id, $peran);
        $pages = [];
        Http::fake([
            "$base/$peran/pengajuan*" => function (Request $request) use (&$pages, $peran) {
                $this->assertSame('semua', $request['status']);
                $this->assertEquals(100, $request['per_page']);
                $this->assertEquals(1, $request['sorot']);
                $page = (int) $request['page'];
                $pages[] = $page;
                $items = $page === 1
                    ? array_map(fn ($i) => ['id_kegiatan' => $i, 'status' => $peran === 'admin' ? 'diajukan' : 'direview'], range(1, 100))
                    : [
                        ['id_kegiatan' => 101, 'status' => 'ditolak'],
                        ['id_kegiatan' => 102, 'status' => 'diterima'],
                        ['id_kegiatan' => 103, 'status' => 'selesai'],
                        ['id_kegiatan' => 104, 'status' => 'direvisi'],
                        ['id_kegiatan' => 105, 'status' => 'direview'],
                    ];

                return Http::response(['success' => true, 'data' => $items, 'meta' => ['last_page' => 2]]);
            },
            "$base/$peran/notifikasi/*" => Http::response(['success' => true, 'data' => ['jumlah' => 0]]),
        ]);

        $response = $this->get("/$peran/pengajuan?sorot=1")->assertOk()->assertViewHas('sorot', 1);
        $this->assertSame([1, 2], $pages);
        $rows = $response->viewData('rows');
        $this->assertCount(105, $rows);
        $statusAkhir = $peran === 'admin'
            ? ['Ditolak', 'Menunggu Diselesaikan', 'Selesai', 'Direvisi', 'Menunggu Tanda Tangan']
            : ['Ditolak', 'Disetujui', 'Disetujui', 'Direvisi', 'Menunggu Tanda Tangan'];
        $this->assertSame($statusAkhir, array_column(array_slice($rows, 100), 'status'));

        $tabLama = ['Semua', 'Menunggu Tanda Tangan', 'Direvisi', 'Disetujui', 'Ditolak'];
        $tab = $peran === 'admin'
            ? ['Semua', 'Diajukan', 'Menunggu Tanda Tangan', 'Direvisi', 'Menunggu Diselesaikan', 'Selesai', 'Ditolak']
            : $tabLama;
        foreach ($tab as $namaTab) {
            $response->assertSee('data-tab="'.$namaTab.'"', false);
        }
        if ($peran === 'kaprodi') {
            $response->assertDontSee('data-tab="Diajukan"', false);
        }
    }

    private function masukSebagai(int $id, string $peran): string
    {
        $user = (new User)->forceFill(['id_user' => $id, 'id_role' => $id, 'email' => $peran.'@test.local', 'status' => true]);
        $user->setRelation('role', (new Role)->forceFill(['id_role' => $id, 'nama_role' => $peran]));
        $base = 'https://api.example.test/api/v1';
        config(['api_client.internal' => false, 'api_client.base_url' => $base]);
        Http::preventStrayRequests();
        $this->actingAs($user)->withSession(['api_token' => 'uji']);

        return $base;
    }
}
