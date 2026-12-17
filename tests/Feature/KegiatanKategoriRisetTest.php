<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Penelitian dan Pengabdian sekarang kategori di form Ajukan Kegiatan (bukan menu sendiri).
 */
class KegiatanKategoriRisetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        DB::table('roles')->insert(['id_role' => 3, 'nama_role' => 'dosen']);
        $this->actingAs(User::factory()->create(['id_role' => 3, 'status' => true]));
    }

    public function test_form_offers_penelitian_and_pengabdian_categories(): void
    {
        foreach (['dosen.kegiatan.create'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('/api/v1/kategori-kegiatan?', false)
                ->assertSee('/api/v1/kategori-kegiatan/${encodeURIComponent(id)}', false)
                ->assertSee('x-for="f in isianAdminTampil"', false)
                ->assertDontSee('Isian tambahan kategori', false)
                ->assertSee('md:grid-cols-2', false)
                ->assertSee('name="id_kategori"', false);
        }
    }

    public function test_research_and_community_service_fields_are_admin_defined(): void
    {
        $medan = require resource_path('views/dosen/kegiatan/_medan-kategori.php');
        foreach (['Penelitian', 'Pengabdian'] as $kategori) {
            $this->assertArrayHasKey($kategori, $medan);
            $this->assertSame([], $medan[$kategori]['medan']);
        }
    }

    public function test_sidebar_no_longer_has_penelitian_and_pengabdian_menus(): void
    {
        // Dicek di halaman Kegiatan (kartu ringkasan di Dashboard punya tautan sendiri ke Penelitian/Pengabdian)
        $this->get(route('dosen.kegiatan.index'))->assertOk()
            ->assertSee('href="'.route('dosen.kegiatan.index').'"', false)
            ->assertSee('href="'.route('pengajaran.index').'"', false)
            ->assertDontSee('href="'.route('penelitian.index').'"', false)
            ->assertDontSee('href="'.route('pengabdian.index').'"', false);
    }

    public function test_kegiatan_list_shows_who_invited_the_lecturer(): void
    {
        $this->get(route('dosen.kegiatan.index'))->assertOk()
            ->assertSee('Diajak oleh', false);
    }
}
