<?php

namespace Tests\Feature;

use App\Models\JenisKegiatan;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardPengajuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_aksi_dashboard_membuka_pengajuan_sesuai_baris_dan_peran(): void
    {
        config(['api_client.base_url' => null]);
        $roles = ['admin' => 1, 'kaprodi' => 2, 'mahasiswa' => 4];
        foreach ($roles as $peran => $idRole) {
            Role::query()->insertOrIgnore(['id_role' => $idRole, 'nama_role' => $peran]);
        }
        $mahasiswa = User::factory()->create([
            'id_role' => $roles['mahasiswa'],
        ]);
        $jenis = JenisKegiatan::firstOrCreate(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa']);
        $kategori = Kategori::create(['id_jenis_kegiatan' => $jenis->getKey(), 'nama_kategori' => 'Magang', 'isi_surat' => 'Surat uji.']);
        $this->withSession(['api_token' => 'token-uji']);
        $items = [];
        foreach (['admin' => 'diajukan', 'kaprodi' => 'direview'] as $peran => $status) {
            $item = Kegiatan::create([
                'id_kategori' => $kategori->getKey(), 'id_user' => $mahasiswa->getKey(),
                'nama_kegiatan' => 'Magang untuk ditinjau '.$peran,
            ]);
            Timeline::create(['id_kegiatan' => $item->getKey(), 'status' => $status, 'tanggal_status' => now()]);
            $items[$peran] = $item;
        }
        Http::fake(['*' => Http::response(['data' => []])]);

        foreach ($items as $peran => $item) {
            $staf = User::factory()->create(['id_role' => $roles[$peran], 'status' => true]);
            $dashboard = $this->actingAs($staf)->get(route($peran.'.dashboard'))->assertOk();
            $dom = new \DOMDocument;
            $dom->loadHTML($dashboard->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $links = (new \DOMXPath($dom))->query('//table[@id="tabelValidasi"]/tbody/tr/td/a');
            $this->assertCount(1, $links);
            $url = $links->item(0)->getAttribute('href');
            $this->assertSame(route($peran.'.pengajuan.show', $item->getKey()), $url);
            $this->get($url)->assertOk()->assertViewHas('judul', $item->nama_kegiatan)->assertSee('Riwayat Status');
        }
    }
}
