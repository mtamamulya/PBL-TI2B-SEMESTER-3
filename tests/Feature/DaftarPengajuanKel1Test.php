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
    #[TestWith([1, 'admin'])]
    #[TestWith([2, 'kaprodi'])]
    public function test_tab_status_memuat_semua_halaman_sesuai_peran(int $id, string $peran): void
    {
        $user = (new User)->forceFill(['id_user' => $id, 'id_role' => $id, 'email' => $peran.'@test.local', 'status' => true]);
        $user->setRelation('role', (new Role)->forceFill(['id_role' => $id, 'nama_role' => $peran]));
        $base = 'https://api.example.test/api/v1';
        config(['api_client.internal' => false, 'api_client.base_url' => $base]);
        Http::preventStrayRequests();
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

        $response = $this->actingAs($user)->withSession(['api_token' => 'uji'])
            ->get("/$peran/pengajuan?sorot=1")->assertOk()->assertViewHas('sorot', 1);
        $this->assertSame([1, 2], $pages);
        $rows = $response->viewData('rows');
        $this->assertCount(105, $rows);
        $this->assertSame(['Ditolak', 'Disetujui', 'Disetujui', 'Direvisi', 'Menunggu Tanda Tangan'], array_column(array_slice($rows, 100), 'status'));
        foreach (['Semua', 'Menunggu Tanda Tangan', 'Direvisi', 'Disetujui', 'Ditolak'] as $tab) {
            $response->assertSee('data-tab="'.$tab.'"', false);
        }
        if ($peran === 'admin') {
            $response->assertSee('data-tab="Diajukan"', false);
        } else {
            $response->assertDontSee('data-tab="Diajukan"', false);
        }
    }
}
