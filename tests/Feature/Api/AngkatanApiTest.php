<?php

namespace Tests\Feature\Api;

use App\Repositories\KurikulumDbStore;
use App\Repositories\MataKuliahDbStore;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Filter ?angkatan= pada GET /kurikulum dan GET /mata-kuliah (kurikulum yang berlaku bagi satu angkatan). */
class AngkatanApiTest extends TestCase
{
    use RefreshDatabase;

    private function buatKurikulum(string $nama, int $tahun, bool $aktif = true): int
    {
        $k = app(KurikulumDbStore::class)->create(['name' => $nama]);
        $id = (int) $k['id'];
        DB::table('kurikulum')->where('id_kurikulum', $id)->update(['tahun_terbit' => $tahun, 'status' => $aktif]);

        return $id;
    }

    private function buatMataKuliah(int $idKurikulum, int $semester, string $kode): void
    {
        app(MataKuliahDbStore::class)->create([
            'kurikulum' => $idKurikulum, 'semester' => $semester, 'kode' => $kode, 'nama' => 'MK '.$kode,
            'sks_teori' => 2, 'sks_praktek' => 1, 'jam_teori' => 2, 'jam_praktek' => 2,
        ]);
    }

    /** Kurikulum mulai 2020, 2024, 2026. Mengembalikan id ketiganya. */
    private function isiData(): array
    {
        $this->seed(DatabaseSeeder::class);

        $k2020 = $this->buatKurikulum('Kurikulum 2020', 2020);
        $k2024 = $this->buatKurikulum('Kurikulum 2024', 2024);
        $k2026 = $this->buatKurikulum('Kurikulum 2026', 2026);

        $this->buatMataKuliah($k2020, 1, 'TRK101');
        $this->buatMataKuliah($k2024, 1, 'TRK201');
        $this->buatMataKuliah($k2024, 2, 'TRK202');
        $this->buatMataKuliah($k2026, 1, 'TRK301');

        foreach ([2022 => $k2020, 2024 => $k2024, 2025 => $k2024, 2026 => $k2026] as $tahun => $id) {
            DB::table('kurikulum_angkatan')->insert([
                'id_prodi' => DB::table('kurikulum')->where('id_kurikulum', $id)->value('id_prodi'),
                'id_kurikulum' => $id, 'angkatan' => $tahun,
            ]);
        }

        return [$k2020, $k2024, $k2026];
    }

    public function test_mata_kuliah_mengikuti_kurikulum_angkatan(): void
    {
        $this->isiData();

        // Angkatan 2024 dan 2025 ditetapkan ke kurikulum yang sama.
        $this->getJson('/api/v1/mata-kuliah?angkatan=2025')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.*.kode_mk', ['TRK201', 'TRK202'])
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/mata-kuliah?angkatan=2024')->assertOk()->assertJsonPath('data.*.kode_mk', ['TRK201', 'TRK202']);
        $this->getJson('/api/v1/mata-kuliah?angkatan=2026')->assertOk()->assertJsonPath('data.*.kode_mk', ['TRK301']);
        $this->getJson('/api/v1/mata-kuliah?angkatan=2022')->assertOk()->assertJsonPath('data.*.kode_mk', ['TRK101']);
    }

    public function test_angkatan_sebelum_kurikulum_pertama_menghasilkan_daftar_kosong(): void
    {
        $this->isiData();

        $this->getJson('/api/v1/mata-kuliah?angkatan=2019')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_angkatan_bisa_digabung_dengan_filter_semester(): void
    {
        $this->isiData();

        $this->getJson('/api/v1/mata-kuliah?angkatan=2025&semester=2')
            ->assertOk()
            ->assertJsonPath('data.*.kode_mk', ['TRK202']);
    }

    public function test_angkatan_dan_id_kurikulum_tidak_boleh_bersamaan(): void
    {
        [$k2020] = $this->isiData();

        $this->getJson('/api/v1/mata-kuliah?angkatan=2025&id_kurikulum='.$k2020)->assertStatus(422);
    }

    public function test_angkatan_tidak_valid_422(): void
    {
        $this->getJson('/api/v1/mata-kuliah?angkatan=1999')->assertStatus(422);
        $this->getJson('/api/v1/mata-kuliah?angkatan=abc')->assertStatus(422);
        $this->getJson('/api/v1/kurikulum?angkatan=2101')->assertStatus(422);
    }

    public function test_dua_prodi_dapat_menetapkan_angkatan_yang_sama_secara_terpisah(): void
    {
        $this->isiData();
        $prodi = DB::table('prodi')->insertGetId(['kode_prodi' => 'LAIN', 'nama_prodi' => 'Lain', 'jenjang' => 'D4']);
        $kur = DB::table('kurikulum')->insertGetId(['nama_kurikulum' => 'Lain', 'id_prodi' => $prodi, 'status' => true]);
        $this->buatMataKuliah($kur, 1, 'LAIN101');
        $this->getJson('/api/v1/mata-kuliah?angkatan=2025&kode_prodi=LAIN')->assertOk()->assertJsonCount(0, 'data');
        DB::table('kurikulum_angkatan')->insert(['id_prodi' => $prodi, 'id_kurikulum' => $kur, 'angkatan' => 2025]);
        $this->getJson('/api/v1/mata-kuliah?angkatan=2025&kode_prodi=LAIN')->assertOk()
            ->assertJsonPath('data.*.kode_mk', ['LAIN101']);
        $this->getJson('/api/v1/mata-kuliah?angkatan=2025')->assertOk()->assertJsonPath('data.*.kode_mk', ['TRK201', 'TRK202']);
    }

    public function test_tahun_terbit_tidak_mengubah_penetapan(): void
    {
        [, $id] = $this->isiData();
        DB::table('kurikulum')->where('id_kurikulum', $id)->update(['tahun_terbit' => 2030]);
        $this->getJson('/api/v1/kurikulum?angkatan=2025')->assertOk()
            ->assertJsonPath('data.0.id_kurikulum', $id)->assertJsonPath('data.0.angkatan', [2024, 2025]);
    }

    public function test_tahun_tanpa_penetapan_tidak_memakai_tahun_terbit(): void
    {
        $this->isiData();
        $this->getJson('/api/v1/mata-kuliah?angkatan=2023')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/kurikulum?angkatan=2027')->assertOk()->assertJsonCount(0, 'data');
    }
}
