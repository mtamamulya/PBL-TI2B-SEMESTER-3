<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\EnrollmentKelasMataKuliah;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\Tingkat;
use App\Models\User;
use App\Repositories\PenempatanKelasMahasiswa;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PenggantiPengajaranTest extends TestCase
{
    use RefreshDatabase;

    private string $base = '/api/v1/penetapan-pengajaran';

    private function buatDosenAktif(string $nama, string $nip): Dosen
    {
        $user = User::create([
            'id_role' => 3,
            'email' => uniqid('dosen_').'@polines.ac.id',
            'password' => 'password',
            'status' => true,
        ]);

        return Dosen::create([
            'id_user' => $user->id_user,
            'nama' => $nama,
            'nip' => $nip,
        ]);
    }

    private function siapkanSkenario(bool $lama = false): array
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('id_role', 1)->firstOrFail();
        $kaprodi = User::where('id_role', 2)->firstOrFail();
        $mhsUser = User::where('id_role', 4)->firstOrFail();

        $prodi = Prodi::firstOrCreate(
            ['kode_prodi' => 'TRK'],
            ['nama_prodi' => 'Teknologi Rekayasa Komputer', 'jenjang' => 'D4']
        );

        $mahasiswa = Mahasiswa::firstOrCreate(
            ['id_user' => $mhsUser->id_user],
            [
                'id_prodi' => $prodi->id_prodi,
                'nim' => '43326001',
                'nama' => 'Mahasiswa Uji',
                'tahun_masuk' => 2026,
            ]
        );

        $dosenUtama = $this->buatDosenAktif('Bu A', '198501012010012001');
        $dosenPengganti1 = $this->buatDosenAktif('Pak B', '198602022011011002');
        $dosenPengganti2 = $this->buatDosenAktif('Pak C', '198703032012011003');
        $dosenLain = $this->buatDosenAktif('Bu D', '198804042013012004');

        $idKurikulum = DB::table('kurikulum')->value('id_kurikulum')
            ?? DB::table('kurikulum')->insertGetId([
                'id_prodi' => $prodi->id_prodi,
                'nama_kurikulum' => 'K2024',
                'status' => true,
            ], 'id_kurikulum');

        $mk = MataKuliah::create([
            'id_kurikulum' => $idKurikulum,
            'semester' => 1,
            'kode_mk' => 'TRK210',
            'nama_mk' => 'Pemrograman Web',
            'sks_teori' => 2,
            'sks_praktik' => 2,
            'jam_teori' => 2,
            'jam_praktek' => 4,
        ]);

        $taAktif = TahunAkademik::create([
            'tahun_akademik' => 'Ganjil 2026/2027',
            'status' => true,
        ]);

        $taLama = TahunAkademik::create([
            'tahun_akademik' => 'Genap 2025/2026',
            'status' => false,
        ]);

        $periode = $lama ? $taLama : $taAktif;
        $tingkat1 = Tingkat::firstOrCreate(['tingkat' => 1], ['keterangan' => 'Tingkat 1'])->getKey();
        $kelasA = Kelas::firstOrCreate(['jenis_kelas' => 'A'], ['keterangan' => 'Kelas A'])->getKey();
        $kelasB = Kelas::firstOrCreate(['jenis_kelas' => 'B'], ['keterangan' => 'Kelas B'])->getKey();

        $etkA = DB::table('enrollment_tingkat_kelas')->insertGetId([
            'id_kelas' => $kelasA,
            'id_prodi' => $prodi->id_prodi,
            'id_tingkat' => $tingkat1,
            'id_tahun_akademik' => $periode->id_tahun_akademik,
        ]);
        $etkB = DB::table('enrollment_tingkat_kelas')->insertGetId([
            'id_kelas' => $kelasB,
            'id_prodi' => $prodi->id_prodi,
            'id_tingkat' => $tingkat1,
            'id_tahun_akademik' => $periode->id_tahun_akademik,
        ]);

        $emk = DB::table('enrollment_mata_kuliah')->insertGetId([
            'id_mk' => $mk->id_mk,
            'id_tahun_akademik' => $periode->id_tahun_akademik,
        ]);

        $idPaket = DB::table('paket_pengajaran')->insertGetId([
            'id_enrollment_mk' => $emk,
            'angkatan' => $lama ? 2025 : 2026,
            'jumlah_pertemuan' => 16,
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $penugasanA = DB::table('enrollment_kelas_mata_kuliah')->insertGetId([
            'id_paket' => $idPaket,
            'id_enrollment_tingkat_kelas' => $etkA,
            'id_enrollment_mk' => $emk,
            'id_dosen' => $dosenUtama->id_dosen,
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $penugasanB = DB::table('enrollment_kelas_mata_kuliah')->insertGetId([
            'id_paket' => $idPaket,
            'id_enrollment_tingkat_kelas' => $etkB,
            'id_enrollment_mk' => $emk,
            'id_dosen' => $dosenUtama->id_dosen,
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return compact(
            'admin',
            'kaprodi',
            'mahasiswa',
            'dosenUtama',
            'dosenPengganti1',
            'dosenPengganti2',
            'dosenLain',
            'mk',
            'taAktif',
            'taLama',
            'idPaket',
            'penugasanA',
            'penugasanB'
        );
    }

    public function test_hak_akses_crud_pengganti_berdasarkan_peran(): void
    {
        $s = $this->siapkanSkenario();

        // Belum login -> 401
        $this->getJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti")->assertStatus(401);

        // Dosen ditolak pada route staf -> 403
        Sanctum::actingAs($s['dosenUtama']->user);
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 1,
            'pertemuan_sampai' => 2,
        ])->assertStatus(403);

        // Mahasiswa ditolak pada route staf -> 403
        Sanctum::actingAs($s['mahasiswa']->user);
        $this->getJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti")->assertStatus(403);

        // Kaprodi & Admin diizinkan
        Sanctum::actingAs($s['kaprodi']);
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 3,
            'pertemuan_sampai' => 3,
        ])->assertStatus(201);
    }

    public function test_validasi_rentang_bentrok_edit_dan_kelas_terpisah(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['admin']);

        // Batas 0 -> 422
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 0,
            'pertemuan_sampai' => 2,
        ])->assertStatus(422);

        // Melebihi jumlah pertemuan (17 > 16) -> 422
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 15,
            'pertemuan_sampai' => 17,
        ])->assertStatus(422);

        // Akhir sebelum awal -> 422
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 8,
            'pertemuan_sampai' => 6,
        ])->assertStatus(422);

        // Sama dengan dosen utama -> 409
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenUtama']->id_dosen,
            'pertemuan_mulai' => 5,
            'pertemuan_sampai' => 6,
        ])->assertStatus(409);

        // Tambah rentang 5-6 -> 201
        $res1 = $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 5,
            'pertemuan_sampai' => 6,
        ])->assertStatus(201);
        $idPengganti1 = $res1->json('data.id');

        // Irisan tepat di batas (6-7) -> 409
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti2']->id_dosen,
            'pertemuan_mulai' => 6,
            'pertemuan_sampai' => 7,
        ])->assertStatus(409);

        // Tepat setelahnya (7-8) -> 201
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti2']->id_dosen,
            'pertemuan_mulai' => 7,
            'pertemuan_sampai' => 8,
        ])->assertStatus(201);

        // Edit baris sendiri (5-6 -> 4-6) tetap sah -> 200
        $this->patchJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti/{$idPengganti1}", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 4,
            'pertemuan_sampai' => 6,
        ])->assertStatus(200)->assertJsonPath('data.pertemuan_mulai', 4);

        // Rentang identik (1-16 satu semester penuh) di kelas B sah -> 201
        $this->postJson("{$this->base}/pengampu/{$s['penugasanB']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 1,
            'pertemuan_sampai' => 16,
        ])->assertStatus(201);

        // ID pengganti milik kelas A tidak bisa diakses lewat URL kelas B -> 404
        $this->patchJson("{$this->base}/pengampu/{$s['penugasanB']}/pengganti/{$idPengganti1}", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 1,
            'pertemuan_sampai' => 2,
        ])->assertStatus(404);
    }

    public function test_periode_lama_terpisah_dan_konflik_dengan_perubahan_induk(): void
    {
        $s = $this->siapkanSkenario(true);
        $id = $s['penugasanA'];
        $url = "{$this->base}/pengampu/$id/pengganti";
        $paket = "{$this->base}/paket/{$s['idPaket']}";
        $data = ['id_dosen' => $s['dosenPengganti1']->getKey(), 'pertemuan_mulai' => 1, 'pertemuan_sampai' => 16];
        Sanctum::actingAs($s['kaprodi']);
        $pengganti = $this->postJson($url, $data)->assertCreated()->json('data.id');
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.id', $pengganti);
        $this->assertSame($pengganti, EnrollmentKelasMataKuliah::findOrFail($id)->pengganti()->sole()->getKey());

        Sanctum::actingAs($s['dosenPengganti1']->user);
        $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taLama']->getKey()}")
            ->assertOk()->assertJsonPath('data.0.peran', 'pengganti')->assertJsonPath('data.0.jumlah_pertemuan', 16);
        $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->getKey()}")
            ->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($s['admin']);
        $this->patchJson($paket, ['jumlah_pertemuan' => 15])->assertConflict();
        $this->patchJson("{$this->base}/pengampu/$id", ['id_dosen' => $data['id_dosen']])->assertConflict();
        $data['pertemuan_sampai'] = 1;
        $this->patchJson("$url/$pengganti", $data)->assertOk();
        $this->patchJson($paket, ['jumlah_pertemuan' => 15])->assertOk();
        $this->deleteJson("$url/$pengganti")->assertOk();
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("{$this->base}/pengampu/$id", ['id_dosen' => $data['id_dosen']])->assertOk();
    }

    public function test_dosen_hanya_mendapat_penugasan_dalam_paket_aktif(): void
    {
        $s = $this->siapkanSkenario();
        DB::table('enrollment_kelas_mata_kuliah')->where('id_enrollment_kelas_mk', $s['penugasanB'])->update(['id_paket' => null]);
        Sanctum::actingAs($s['dosenUtama']->user);
        $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->getKey()}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_penugasan', $s['penugasanA']);
        $this->assertDatabaseHas('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $s['penugasanB'], 'id_paket' => null]);
    }

    public function test_endpoint_baca_dosen_dan_arsip(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['admin']);

        // Pak B menggantikan 2 rentang di kelas A
        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 5,
            'pertemuan_sampai' => 6,
        ])->assertStatus(201);

        $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
            'pertemuan_mulai' => 12,
            'pertemuan_sampai' => 13,
        ])->assertStatus(201);

        // Pak C menggantikan 1 rentang di kelas A
        $resC = $this->postJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti", [
            'id_dosen' => $s['dosenPengganti2']->id_dosen,
            'pertemuan_mulai' => 9,
            'pertemuan_sampai' => 10,
        ])->assertStatus(201);

        // 1. Pengampu utama (Bu A) melihat seluruh pengganti (3 rentang) pada kelas A
        Sanctum::actingAs($s['dosenUtama']->user);
        $resUtama = $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->id_tahun_akademik}")
            ->assertStatus(200);
        $kelasAUtama = collect($resUtama->json('data'))->firstWhere('id_penugasan', $s['penugasanA']);
        $this->assertSame('utama', $kelasAUtama['peran']);
        $this->assertCount(3, $kelasAUtama['pengganti']);

        // 2. Pengganti (Pak B) hanya melihat 2 rentang miliknya sendiri
        Sanctum::actingAs($s['dosenPengganti1']->user);
        $resPengganti = $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->id_tahun_akademik}")
            ->assertStatus(200);
        $this->assertCount(1, $resPengganti->json('data'));
        $this->assertSame('pengganti', $resPengganti->json('data.0.peran'));
        $this->assertCount(2, $resPengganti->json('data.0.pengganti'));

        // 3. Dosen lain (Bu D) mendapat array kosong
        Sanctum::actingAs($s['dosenLain']->user);
        $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->id_tahun_akademik}")
            ->assertStatus(200)
            ->assertExactJson([
                'success' => true,
                'message' => 'Pengajaran berhasil dimuat.',
                'data' => [],
            ]);

        // 4. Hapus pengganti Pak C -> hilang dari daftar aktif
        Sanctum::actingAs($s['admin']);
        $idPenggantiC = $resC->json('data.id');
        $this->deleteJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti/{$idPenggantiC}")
            ->assertStatus(200)
            ->assertJsonPath('data', null);

        Sanctum::actingAs($s['dosenPengganti2']->user);
        $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->id_tahun_akademik}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // 5. Arsip paket mengeluarkan data dari API aktif tanpa menghapus relasi
        Sanctum::actingAs($s['admin']);
        $this->deleteJson("{$this->base}/paket/{$s['idPaket']}")->assertStatus(200);

        $this->getJson("{$this->base}/pengampu/{$s['penugasanA']}/pengganti")->assertStatus(404);

        Sanctum::actingAs($s['dosenPengganti1']->user);
        $this->getJson("{$this->base}/dosen?id_tahun_akademik={$s['taAktif']->id_tahun_akademik}")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // Relasi di tabel pengganti_pengajaran tetap terjaga
        $this->assertDatabaseHas('pengganti_pengajaran', [
            'id_penugasan' => $s['penugasanA'],
            'id_dosen' => $s['dosenPengganti1']->id_dosen,
        ]);
    }

    public function test_pindah_kurikulum_mengubah_opsi_tanpa_mengubah_paket_dan_pengampu(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['kaprodi']);
        $prodi = $s['mk']->kurikulum->id_prodi;
        $asal = $s['mk']->id_kurikulum;
        $periode = $s['taAktif']->getKey();
        DB::table('prodi')->where('id_prodi', $prodi)->update(['kode_prodi' => 'TI']);
        $s['mahasiswa']->update(['tahun_masuk' => 2026]);
        $query = "?id_tahun_akademik={$periode}&angkatan=2026";
        $this->getJson($this->base.'/opsi'.$query)->assertOk()
            ->assertJsonPath('data.id_kurikulum', null)->assertJsonCount(0, 'data.mata_kuliah')
            ->assertJsonCount(2, 'data.kelas');
        DB::table('kurikulum_angkatan')->insert(['id_prodi' => $prodi, 'id_kurikulum' => $asal, 'angkatan' => 2026]);
        $this->getJson($this->base.'/opsi'.$query)->assertOk()->assertJsonPath('data.mata_kuliah.0.id_mk', $s['mk']->getKey());
        $tujuan = DB::table('kurikulum')->insertGetId(['id_prodi' => $prodi, 'nama_kurikulum' => 'Baru', 'status' => true]);
        $this->postJson("/api/v1/kurikulum/{$tujuan}/pindah-angkatan", [
            'angkatan' => 2026, 'id_kurikulum_asal' => $asal, 'konfirmasi' => true,
        ])->assertOk();
        $this->getJson($this->base.'/opsi'.$query)->assertOk()
            ->assertJsonPath('data.id_kurikulum', $tujuan)->assertJsonCount(0, 'data.mata_kuliah');
        $this->getJson($this->base.'/paket'.$query)->assertOk()->assertJsonPath('data.0.id', $s['idPaket']);
        $this->assertDatabaseHas('enrollment_kelas_mata_kuliah', [
            'id_paket' => $s['idPaket'], 'id_dosen' => $s['dosenUtama']->getKey(), 'aktif' => true,
        ]);
    }

    public function test_pengampu_paket_berlaku_sebelum_dan_sesudah_ada_kelas(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['admin']);
        $periode = $s['taAktif'];
        $paket = $s['idPaket'];
        $utama = $s['dosenUtama']->getKey();
        $lain = $s['dosenLain']->getKey();
        $baru = $s['dosenPengganti1']->getKey();
        $url = "{$this->base}/paket/{$paket}/pengampu";
        $tabel = 'enrollment_kelas_mata_kuliah';
        DB::table($tabel)->where('id_paket', $paket)->delete();
        $kelas = DB::table('enrollment_tingkat_kelas')->where('id_tahun_akademik', $periode->getKey());
        $a = (array) (clone $kelas)->orderBy('id_enrollment_tingkat_kelas')->first();
        $kelas->delete();

        $this->patchJson($url, ['id_dosen' => -1])->assertUnprocessable();
        $this->patchJson($url, ['id_dosen' => $utama])->assertOk()->assertJsonPath('data.id_dosen_utama', $utama);
        $this->assertDatabaseMissing($tabel, ['id_paket' => $paket]);

        $m = $s['mahasiswa'];
        $m->nim = '4.33.26.1.09';
        $m->tahun_masuk = 2026;
        $this->assertSame('dibuat', app(PenempatanKelasMahasiswa::class)->tempatkan($m, $periode));
        $b = DB::table($tabel)->where('id_paket', $paket)->sole();
        $this->assertEquals($utama, $b->id_dosen);

        DB::table('kurikulum_angkatan')->insert([
            'id_prodi' => $s['mk']->kurikulum->id_prodi,
            'id_kurikulum' => $s['mk']->id_kurikulum, 'angkatan' => 2026,
        ]);
        $mk = $s['mk']->replicate();
        $mk->kode_mk = 'TRK211';
        $mk->nama_mk = 'Interoperabilitas';
        $mk->save();
        $paketKedua = $this->postJson("{$this->base}/paket", [
            'id_tahun_akademik' => $periode->getKey(), 'angkatan' => 2026, 'id_mk' => $mk->getKey(), 'jumlah_pertemuan' => 16,
        ])->assertCreated()->json('data.id');
        Sanctum::actingAs($s['kaprodi']);
        $this->patchJson("{$this->base}/paket/{$paketKedua}/pengampu", ['id_dosen' => $utama])->assertOk();
        $this->assertDatabaseHas($tabel, ['id_paket' => $paketKedua, 'id_enrollment_tingkat_kelas' => $b->id_enrollment_tingkat_kelas, 'id_dosen' => $utama]);

        DB::table('enrollment_tingkat_kelas')->insert($a);
        $edit = "{$this->base}/pengampu/{$b->id_enrollment_kelas_mk}";
        $this->patchJson($edit, ['id_dosen' => $lain])->assertOk();
        $this->patchJson($url, ['id_dosen' => $baru])->assertOk();
        $this->assertDatabaseHas($tabel, ['id_enrollment_kelas_mk' => $b->id_enrollment_kelas_mk, 'id_dosen' => $lain]);
        $this->assertDatabaseHas($tabel, ['id_paket' => $paket, 'id_enrollment_tingkat_kelas' => $a['id_enrollment_tingkat_kelas'], 'id_dosen' => $baru]);
        $this->patchJson($edit, ['id_dosen' => $baru])->assertOk();
        $this->patchJson($url, ['id_dosen' => $utama])->assertOk();
        $this->assertSame(2, DB::table($tabel)->where('id_paket', $paket)->where('id_dosen', $utama)->count());

        $this->postJson($edit.'/pengganti', [
            'id_dosen' => $lain, 'pertemuan_mulai' => 1, 'pertemuan_sampai' => 2,
        ])->assertCreated();
        $this->patchJson($url, ['id_dosen' => $lain])->assertConflict();
        $this->assertDatabaseHas('paket_pengajaran', ['id_paket' => $paket, 'id_dosen_utama' => $utama]);
        $this->deleteJson($edit)->assertConflict();
    }

    public function test_penetapan_lama_per_kelas_tetap_dipertahankan(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['admin']);
        $this->patchJson($this->base.'/paket/'.$s['idPaket'].'/pengampu', [
            'id_dosen' => $s['dosenLain']->getKey(),
        ])->assertOk();
        $this->assertSame(2, DB::table('enrollment_kelas_mata_kuliah')->where('id_paket', $s['idPaket'])
            ->where('id_dosen', $s['dosenUtama']->getKey())->count());
    }

    public function test_hapus_permanen_hanya_untuk_arsip_dan_menjaga_tautan_dokumen(): void
    {
        $s = $this->siapkanSkenario();
        $id = $s['idPaket'];
        $url = "{$this->base}/arsip/$id";
        $a = $s['penugasanA'];
        $b = $s['penugasanB'];
        Sanctum::actingAs($s['admin']);
        $this->deleteJson($url)->assertNotFound();
        $this->postJson("{$this->base}/pengampu/$a/pengganti", [
            'id_dosen' => $s['dosenPengganti1']->getKey(), 'pertemuan_mulai' => 1, 'pertemuan_sampai' => 2,
        ])->assertCreated();

        $jenis = DB::table('jenis_dokumen')->insertGetId(['nama_jenis_dokumen' => 'Uji arsip']);
        $dokumen = DB::table('dokumen')->insertGetId(['id_jenis_dokumen' => $jenis, 'nama_file' => 'uji.pdf']);
        DB::table('pengajaran')->insert(['id_enrollment_kelas_mk' => $b, 'id_dokumen' => $dokumen]);
        $this->deleteJson("{$this->base}/paket/$id")->assertOk();
        foreach ([$s['mahasiswa']->user, $s['dosenUtama']->user] as $pengguna) {
            Sanctum::actingAs($pengguna);
            $this->deleteJson($url)->assertForbidden();
        }
        Sanctum::actingAs($s['kaprodi']);
        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseMissing('paket_pengajaran', ['id_paket' => $id]);
        $this->assertDatabaseMissing('pengganti_pengajaran', ['id_penugasan' => $a]);
        $this->assertDatabaseMissing('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $a]);
        $this->assertSoftDeleted('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $b, 'id_paket' => null]);
        $this->assertDatabaseHas('pengajaran', ['id_enrollment_kelas_mk' => $b, 'id_dokumen' => $dokumen]);
        $this->patchJson("$url/pulihkan")->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_arsip_dan_pulihkan_hanya_penugasan_yang_aktif_saat_diarsipkan(): void
    {
        $s = $this->siapkanSkenario();
        $this->freezeTime();
        Sanctum::actingAs($s['admin']);
        $id = $s['idPaket'];
        $url = "{$this->base}/arsip/$id";
        $periode = $s['taAktif']->getKey();
        $list = "{$this->base}/arsip?id_tahun_akademik=$periode&angkatan=";
        $a = $s['penugasanA'];
        $b = $s['penugasanB'];
        $pengganti = $s['dosenPengganti1'];
        $this->postJson("{$this->base}/pengampu/$a/pengganti", [
            'id_dosen' => $pengganti->getKey(), 'pertemuan_mulai' => 2, 'pertemuan_sampai' => 4,
        ])->assertCreated();
        $this->getJson($url)->assertNotFound();
        $this->deleteJson("{$this->base}/pengampu/$b")->assertOk();
        $this->deleteJson("{$this->base}/paket/$id")->assertOk();
        $this->getJson($list.'2025')->assertJsonCount(0, 'data');
        $this->getJson($list.'2026')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.kelas')
            ->assertJsonPath('data.kelas.0.id', $a)
            ->assertJsonPath('data.kelas.0.pengganti.0.nama_dosen', $pengganti->nama);
        Sanctum::actingAs($s['mahasiswa']->user);
        $this->getJson($url)->assertForbidden();
        $this->patchJson("$url/pulihkan")->assertForbidden();
        Sanctum::actingAs($s['kaprodi']);
        $this->patchJson("$url/pulihkan")->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson("{$this->base}/pengampu?id_paket=$id")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a);
        $this->getJson("{$this->base}/pengampu/$a/pengganti")->assertOk()->assertJsonPath('data.0.pertemuan_sampai', 4);
        $this->assertSoftDeleted('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $b]);
        $this->getJson($list.'2026')->assertJsonCount(0, 'data');
        $this->patchJson("$url/pulihkan")->assertNotFound();
    }

    public function test_pulihkan_menjaga_pengampu_per_kelas_dan_mengisi_kelas_baru(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['kaprodi']);
        $id = $s['idPaket'];
        $paket = "{$this->base}/paket/$id";
        $utama = $s['dosenLain']->getKey();
        $this->patchJson("$paket/pengampu", ['id_dosen' => $utama])->assertOk();
        $this->deleteJson($paket)->assertOk();
        $kelas = (array) DB::table('enrollment_tingkat_kelas')->where('id_tahun_akademik', $s['taAktif']->getKey())->first();
        unset($kelas['id_enrollment_tingkat_kelas']);
        $kelas['id_kelas'] = Kelas::firstOrCreate(['jenis_kelas' => 'C'], ['keterangan' => 'Kelas C'])->getKey();
        $baru = DB::table('enrollment_tingkat_kelas')->insertGetId($kelas);
        $this->patchJson("{$this->base}/arsip/$id/pulihkan")->assertOk();
        $this->assertDatabaseHas('enrollment_kelas_mata_kuliah', ['id_paket' => $id, 'id_dosen' => $utama, 'id_enrollment_tingkat_kelas' => $baru, 'ikuti_paket' => true]);
        $this->assertDatabaseHas('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $s['penugasanA'], 'id_dosen' => $s['dosenUtama']->getKey(), 'deleted_at' => null]);
    }

    public function test_pemulihan_ditolak_jika_paket_aktif_sudah_ada(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['admin']);
        $id = $s['idPaket'];
        $this->deleteJson("{$this->base}/paket/$id")->assertOk();
        $p = DB::table('paket_pengajaran')->where('id_paket', $id)->first();
        DB::table('paket_pengajaran')->insert(['id_enrollment_mk' => $p->id_enrollment_mk, 'angkatan' => $p->angkatan, 'jumlah_pertemuan' => 16]);
        $this->patchJson("{$this->base}/arsip/$id/pulihkan")->assertConflict();
        $this->assertSoftDeleted('paket_pengajaran', ['id_paket' => $id]);
        $this->assertSoftDeleted('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $s['penugasanA']]);
    }

    public function test_pulihkan_menolak_dosen_nonaktif_dan_tetap_bisa_tanpa_penugasan(): void
    {
        $s = $this->siapkanSkenario();
        Sanctum::actingAs($s['admin']);
        $id = $s['idPaket'];
        $url = "{$this->base}/arsip/$id/pulihkan";
        $this->deleteJson("{$this->base}/paket/$id")->assertOk();
        $akun = DB::table('users')->where('id_user', $s['dosenUtama']->id_user);
        $akun->update(['status' => false]);
        $this->patchJson($url)->assertConflict();
        $this->assertSoftDeleted('paket_pengajaran', ['id_paket' => $id]);
        $akun->update(['status' => true]);
        $this->patchJson($url)->assertOk();
        foreach ([$s['penugasanA'], $s['penugasanB']] as $kelas) {
            $this->deleteJson("{$this->base}/pengampu/$kelas")->assertOk();
        }
        $this->deleteJson("{$this->base}/paket/$id")->assertOk();
        $this->patchJson($url)->assertOk();
        $this->getJson("{$this->base}/pengampu?id_paket=$id")->assertJsonCount(0, 'data');
    }
}
