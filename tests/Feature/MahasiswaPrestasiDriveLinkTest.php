<?php

namespace Tests\Feature;

use App\Models\Prestasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaPrestasiDriveLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            'id_role' => 4,
            'nama_role' => 'mahasiswa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $id = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'prestasi-student@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs(User::findOrFail($id));
    }

    private function dataPrestasi(array $dokumen): array
    {
        return [
            'sumber' => 'mandiri',
            'nama_lomba' => 'Kompetisi Inovasi',
            'penyelenggara' => 'Penyelenggara',
            'lokasi' => 'Semarang',
            'tingkat' => 'Nasional',
            'capaian' => 'Juara 1',
            'jenis' => 'Akademik',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-01-02',
            'bentuk' => 'Individu',
            'dokumen' => $dokumen,
        ];
    }

    public function test_prestasi_form_accepts_links_without_photo_uploads(): void
    {
        $this->get(route('mahasiswa.prestasi.tambah'))
            ->assertOk()
            ->assertSee('Google Drive atau OneDrive')
            ->assertSee('Tambah')
            ->assertSee('id="capaian" name="capaian"', false)
            ->assertDontSee('<select id="capaian"', false)
            ->assertSee('Dokumen Pendukung')
            ->assertSee('Nama Dokumen')
            ->assertSee('Kategori Dokumen')
            ->assertSee('Tautan Dokumen')
            ->assertSee('Tambah Tautan Dokumen')
            ->assertDontSee('name="foto[]"', false)
            ->assertDontSee('type="file"', false);
    }

    public function test_prestasi_rejects_new_uploads_and_retains_legacy_photos(): void
    {
        Storage::fake('public');
        $this->post(route('mahasiswa.prestasi.simpan'), array_merge(
            $this->dataPrestasi([]),
            ['foto' => [UploadedFile::fake()->image('dokumentasi.jpg')]]
        ))->assertSessionHasErrors(['foto', 'dokumen']);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Dokumentasi kegiatan', 'nama' => 'dokumentasi.jpg'],
        ]))->assertRedirect(route('mahasiswa.prestasi'))
            ->assertSessionHasNoErrors();

        $prestasi = Prestasi::query()->sole();
        $bukti = $prestasi->buktiPrestasi()->sole();
        $bukti->update(['link' => UploadedFile::fake()->image('dokumentasi.jpg')->store('bukti-prestasi', 'public')]);

        $this->get(route('mahasiswa.prestasi.edit', $prestasi->getKey()))
            ->assertOk()
            ->assertSee('dokumentasi.jpg');

        $this->put(route('mahasiswa.prestasi.update', $prestasi->getKey()), array_merge(
            $this->dataPrestasi([]),
            ['dokumen_pertahankan' => [$bukti->getKey()]]
        ))->assertRedirect(route('mahasiswa.prestasi'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bukti_prestasi', [
            'id_bukti_prestasi' => $bukti->getKey(),
            'id_prestasi' => $prestasi->getKey(),
        ]);
        Storage::disk('public')->assertExists($bukti->link);
    }

    public function test_create_update_and_delete_prestasi_are_kept_in_student_notifications(): void
    {
        $data = $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/prestasi-notif/view', 'jenis' => 'Sertifikat'],
        ]);

        $this->post(route('mahasiswa.prestasi.simpan'), $data)
            ->assertRedirect(route('mahasiswa.prestasi'));
        $prestasi = Prestasi::query()->sole();

        $this->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertViewHas('notifikasi', fn (array $items): bool => collect($items)->contains(
                fn (array $item): bool => $item['id'] === 'p-'.$prestasi->getKey()
                    && $item['title'] === 'Prestasi berhasil diajukan'
            ));

        $this->put(route('mahasiswa.prestasi.update', $prestasi->getKey()), $data)
            ->assertRedirect(route('mahasiswa.prestasi'));
        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $prestasi->id_user,
            'sumber' => 'prestasi',
            'id_sumber' => $prestasi->getKey(),
            'aksi' => 'diperbarui',
        ]);

        $this->delete(route('mahasiswa.prestasi.hapus', $prestasi->getKey()))
            ->assertRedirect(route('mahasiswa.prestasi'));
        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $prestasi->id_user,
            'sumber' => 'prestasi',
            'id_sumber' => $prestasi->getKey(),
            'aksi' => 'dihapus',
        ]);

        $this->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertSee('Prestasi diperbarui')
            ->assertSee('Prestasi dihapus');
    }

    public function test_api_mahasiswa_menolak_foto_meski_sudah_ada_tautan(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $payload = $this->dataPrestasi([
            ['url' => 'https://1drv.ms/example', 'jenis' => 'Dokumentasi kegiatan'],
        ]);
        $api = '/api/v1/mahasiswa/prestasi';
        $id = $this->postJson($api, $payload)->assertCreated()->json('id_prestasi');

        $payload['foto'] = [UploadedFile::fake()->image('dokumentasi.jpg')];
        $this->withHeader('Accept', 'application/json')
            ->post($api, $payload)->assertUnprocessable()->assertJsonValidationErrors('foto');
        $this->post($api.'/'.$id, $payload + ['_method' => 'PUT'])
            ->assertUnprocessable()->assertJsonValidationErrors('foto');
        $this->assertDatabaseCount('prestasi', 1);
        $this->assertDatabaseHas('bukti_prestasi', ['id_prestasi' => $id, 'link' => 'https://1drv.ms/example']);
    }

    public function test_api_mahasiswa_menerima_tingkat_nonlomba(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $data = $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Sertifikat'],
        ]);
        $data['nama_lomba'] = 'Publikasi Ilmiah';
        $data['capaian'] = 'Best Paper';
        $data['tingkat'] = 'Internal';
        $id = $this->postJson('/api/v1/mahasiswa/prestasi', $data)->assertCreated()->json('id_prestasi');
        $data['tingkat'] = 'Tidak Berlaku';
        $this->putJson('/api/v1/mahasiswa/prestasi/'.$id, $data)->assertOk();
        $this->getJson('/api/v1/mahasiswa/prestasi')->assertOk()
            ->assertJsonPath('data.0.tingkat', 'Tidak Berlaku')->assertJsonPath('data.0.capaian', 'Best Paper');
    }

    public function test_mahasiswa_bisa_membuka_kembali_prestasi_nonlomba(): void
    {
        $this->withoutVite();
        $data = $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Sertifikat', 'nama' => 'Sertifikat'],
        ]);
        $data['tingkat'] = 'Tidak Berlaku';
        $data['nama_lomba'] = 'Penghargaan Inovasi';
        $data['capaian'] = 'Inovator Terbaik';
        $this->post(route('mahasiswa.prestasi.simpan'), $data)->assertSessionHasNoErrors();
        $id = DB::table('prestasi')->where('nama_lomba', $data['nama_lomba'])->value('id_prestasi');
        $this->assertDatabaseHas('prestasi', ['id_prestasi' => $id, 'tingkat_kejuaraan' => 'tidak berlaku']);
        $this->get(route('mahasiswa.prestasi.edit', $id))->assertOk()->assertSee('Tidak Berlaku')->assertSee('Internal');
        $data['tingkat'] = 'Internal';
        $this->put(route('mahasiswa.prestasi.update', $id), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('prestasi', ['id_prestasi' => $id, 'tingkat_kejuaraan' => 'internal']);
        $this->get(route('mahasiswa.prestasi'))->assertOk()->assertSee('Internal')->assertSee('Tidak Berlaku');
    }

    public function test_prestasi_accepts_a_custom_capaian(): void
    {
        $this->post(route('mahasiswa.prestasi.simpan'), array_merge(
            $this->dataPrestasi([
                ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Sertifikat', 'nama' => 'Sertifikat Juara'],
            ]),
            ['capaian' => 'Best Paper']
        ))->assertRedirect(route('mahasiswa.prestasi'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bukti_prestasi', ['nama_file' => 'Sertifikat Juara']);
    }

    public function test_submitted_prestasi_appears_in_student_notifications(): void
    {
        $this->withoutVite();
        $this->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Sertifikat'],
        ]))->assertRedirect(route('mahasiswa.prestasi'));

        $prestasi = Prestasi::query()->sole();
        $this->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertSee('Prestasi berhasil diajukan')
            ->assertSee('Kompetisi Inovasi')
            ->assertViewHas('notifikasi', function (array $notifikasi) use ($prestasi): bool {
                $item = collect($notifikasi)->firstWhere('id', 'p-'.$prestasi->getKey());

                return $item !== null
                    && $item['type'] === 'prestasi'
                    && $item['unread']
                    && $item['href'] === route('mahasiswa.prestasi', ['detail' => $prestasi->getKey()], false);
            });

        $this->get(route('mahasiswa.prestasi', ['detail' => $prestasi->getKey()]))
            ->assertOk()
            ->assertViewHas('prestasiDetailId', $prestasi->getKey())
            ->assertViewMissing('notifikasiTerbaru');
    }

    public function test_prestasi_form_only_lists_eligible_activities(): void
    {
        $jenis = DB::table('jenis_kegiatan')->where('nama_jenis_kegiatan', 'Kegiatan Mahasiswa')->value('id_jenis_kegiatan')
            ?? DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa'], 'id_jenis_kegiatan');
        $kategori = DB::table('kategori')->insertGetId(['id_jenis_kegiatan' => $jenis, 'nama_kategori' => 'Lomba'], 'id_kategori');
        foreach (['diterima', 'diajukan'] as $status) {
            $id = DB::table('kegiatan')->insertGetId(['id_user' => auth()->id(), 'id_kategori' => $kategori, 'nama_kegiatan' => 'Lomba '.$status], 'id_kegiatan');
            DB::table('timeline')->insert(['id_kegiatan' => $id, 'status' => $status, 'tanggal_status' => now()]);
        }

        $this->get(route('mahasiswa.prestasi.tambah'))->assertOk()
            ->assertSee('Lomba diterima • Lomba')->assertDontSee('Lomba diajukan • Lomba');
        $data = $this->dataPrestasi([['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Sertifikat']]);
        $this->post(route('mahasiswa.prestasi.simpan'), array_merge($data, [
            'sumber' => 'sebelumnya', 'kegiatan' => 'Lomba diajukan', 'id_kegiatan' => $id,
        ]))->assertSessionHasErrors('kegiatan');
    }

    public function test_prestasi_edit_form_keeps_existing_documents_and_new_types(): void
    {
        $prestasi = Prestasi::create([
            'id_user' => auth()->id(),
            'created_by' => auth()->id(),
            'capaian' => 'Juara 1',
            'jenis_prestasi' => 'akademik',
            'nama_lomba' => 'Lomba Inovasi Internet of Things',
            'penyelenggara' => 'Forum Inovasi Teknologi',
            'lokasi' => 'Semarang',
            'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-09-22',
            'tanggal_selesai' => '2026-09-24',
            'bentuk_partisipasi' => 'individu',
        ]);
        $idJenisDokumen = DB::table('jenis_dokumen')->insertGetId([
            'nama_jenis_dokumen' => 'Sertifikat',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('bukti_prestasi')->insert([
            [
                'id_prestasi' => $prestasi->getKey(),
                'id_jenis_dokumen' => $idJenisDokumen,
                'link' => 'https://drive.google.com/file/d/sertifikat/view',
                'nama_file' => 'sertifikat-iot.pdf',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id_prestasi' => $prestasi->getKey(),
                'id_jenis_dokumen' => $idJenisDokumen,
                'link' => 'https://drive.google.com/file/d/foto/view',
                'nama_file' => 'foto-iot.jpg',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->get(route('mahasiswa.prestasi.edit', $prestasi->getKey()))
            ->assertOk()
            ->assertSee('Dokumentasi kegiatan')
            ->assertSee('sertifikat-iot.pdf')
            ->assertSee('foto-iot.jpg');
    }

    public function test_eye_action_lists_proof_links_without_image_or_file_previews(): void
    {
        $this->get(route('mahasiswa.prestasi'))
            ->assertOk()
            ->assertSeeInOrder(['Informasi prestasi', 'Tautan bukti prestasi'])
            ->assertSee('max-w-xl', false)
            ->assertSee('Belum ada tautan bukti yang ditambahkan.')
            ->assertDontSee('title="Pratinjau dokumen Google Drive"', false)
            ->assertDontSee('Pratinjau foto kegiatan');
    }

    public function test_prestasi_accepts_a_google_drive_sharing_link(): void
    {
        $this->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => 'Sertifikat'],
        ]))->assertRedirect(route('mahasiswa.prestasi'))
            ->assertSessionHasNoErrors();
    }

    public function test_prestasi_accepts_a_onedrive_sharing_link(): void
    {
        $this->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([
            ['url' => 'https://1drv.ms/u/s!example', 'jenis' => 'Sertifikat'],
        ]))->assertRedirect(route('mahasiswa.prestasi'))
            ->assertSessionHasNoErrors();
    }

    public function test_prestasi_rejects_non_google_drive_links(): void
    {
        $this->from(route('mahasiswa.prestasi.tambah'))
            ->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([
                ['url' => 'https://example.com/certificate.pdf', 'jenis' => 'Sertifikat'],
            ]))->assertRedirect(route('mahasiswa.prestasi.tambah'))
            ->assertSessionHasErrors(['dokumen.0.url']);
    }

    public function test_prestasi_requires_a_document_type_for_each_drive_link(): void
    {
        $this->from(route('mahasiswa.prestasi.tambah'))
            ->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([
                ['url' => 'https://drive.google.com/file/d/example/view', 'jenis' => ''],
            ]))->assertRedirect(route('mahasiswa.prestasi.tambah'))
            ->assertSessionHasErrors(['dokumen.0.jenis']);
    }

    public function test_prestasi_requires_at_least_one_proof(): void
    {
        $this->from(route('mahasiswa.prestasi.tambah'))
            ->post(route('mahasiswa.prestasi.simpan'), $this->dataPrestasi([]))
            ->assertRedirect(route('mahasiswa.prestasi.tambah'))
            ->assertSessionHasErrors(['dokumen']);
    }

    public function test_api_memvalidasi_kegiatan_saat_tambah_dan_edit_prestasi_anggota(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $pemilik = User::factory()->create(['id_role' => 4]);
        $jenis = DB::table('jenis_kegiatan')->where('nama_jenis_kegiatan', 'Kegiatan Mahasiswa')->value('id_jenis_kegiatan')
            ?? DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa'], 'id_jenis_kegiatan');
        $kategori = DB::table('kategori')->insertGetId(['id_jenis_kegiatan' => $jenis, 'nama_kategori' => 'Lomba'], 'id_kategori');
        $id = DB::table('kegiatan')->insertGetId(['id_user' => $pemilik->getKey(), 'id_kategori' => $kategori, 'nama_kegiatan' => 'Tim'], 'id_kegiatan');
        DB::table('anggota_kegiatan')->insert(['id_kegiatan' => $id, 'id_user' => auth()->id(), 'peran' => 'anggota']);
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/tim', 'jenis' => 'Foto']]);
        $data['sumber'] = 'sebelumnya';
        $data['id_kegiatan'] = $id;
        $data['kegiatan'] = 'Tim';
        $api = '/api/v1/mahasiswa/prestasi';
        $this->postJson($api, $data)->assertUnprocessable()->assertJsonValidationErrors('kegiatan');
        DB::table('timeline')->insert(['id_kegiatan' => $id, 'status' => 'diterima', 'tanggal_status' => now()]);
        $prestasi = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        $this->putJson($api.'/'.$prestasi, $data)->assertOk();
    }

    public function test_api_tidak_menghapus_bukti_terakhir_atau_menerima_id_asing(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $api = '/api/v1/mahasiswa/prestasi';
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/bukti', 'jenis' => 'Foto']]);
        $id = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        $data['dokumen'] = [];
        $this->putJson($api.'/'.$id, $data)->assertUnprocessable()->assertJsonValidationErrors('dokumen');
        $data['dokumen_pertahankan'] = [999999];
        $this->putJson($api.'/'.$id, $data)->assertUnprocessable()->assertJsonValidationErrors('dokumen_pertahankan');
        $this->assertDatabaseHas('bukti_prestasi', ['id_prestasi' => $id, 'link' => 'https://1drv.ms/bukti']);
    }

    public function test_batas_lima_bukti_mencakup_dokumen_lama_dan_baru(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $api = '/api/v1/mahasiswa/prestasi';
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/lama', 'jenis' => 'Foto']]);
        $id = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        unset($data['dokumen']);
        $this->putJson($api.'/'.$id, $data)->assertOk();
        $data['dokumen_pertahankan'] = [DB::table('bukti_prestasi')->value('id_bukti_prestasi')];
        foreach (range(1, 5) as $i) {
            $data['dokumen'][] = ['url' => 'https://1drv.ms/baru'.$i, 'jenis' => 'Foto'];
        }
        $this->putJson($api.'/'.$id, $data)->assertUnprocessable()->assertJsonValidationErrors('dokumen');
        $this->assertDatabaseCount('bukti_prestasi', 1);
        array_pop($data['dokumen']);
        $this->putJson($api.'/'.$id, $data)->assertOk();
        $this->assertDatabaseCount('bukti_prestasi', 5);
    }

    public function test_tautan_tidak_valid_ditolak_tanpa_error_server(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        foreach ([['salah'], 'https://1drv.ms/'.str_repeat('x', 2048), 'https://nama@1drv.ms/file', 'https://1drv.ms:8443/file'] as $url) {
            $data = $this->dataPrestasi([['url' => $url, 'jenis' => 'Sertifikat']]);
            foreach (['/api/v1/mahasiswa/prestasi', route('mahasiswa.prestasi.simpan')] as $endpoint) {
                $this->postJson($endpoint, $data)->assertUnprocessable()->assertJsonValidationErrors('dokumen.0.url');
            }
        }
        $this->assertDatabaseCount('prestasi', 0);
    }

    public function test_id_drive_peka_huruf_tetapi_domain_tidak(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $data = $this->dataPrestasi([
            ['url' => 'https://drive.google.com/file/d/Ab/view', 'jenis' => 'Sertifikat'],
            ['url' => 'https://DRIVE.google.com/file/d/Ab/view', 'jenis' => 'Sertifikat'],
        ]);
        $api = '/api/v1/mahasiswa/prestasi';
        $this->postJson($api, $data)->assertUnprocessable()->assertJsonValidationErrors('dokumen');
        $data['dokumen'][1]['url'] = 'https://drive.google.com/file/d/ab/view';
        $this->postJson($api, $data)->assertCreated();
        $this->post(route('mahasiswa.prestasi.simpan'), $data)->assertSessionHasNoErrors();
    }

    public function test_api_membersihkan_foto_lama_hanya_setelah_referensi_terakhir_hilang(): void
    {
        Storage::fake('public');
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $api = '/api/v1/mahasiswa/prestasi';
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/bukti', 'jenis' => 'Foto']]);
        $satu = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        $dua = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        $path = UploadedFile::fake()->image('lama.jpg')->store('bukti-prestasi', 'public');
        DB::table('bukti_prestasi')->whereIn('id_prestasi', [$satu, $dua])->update(['link' => $path]);
        $this->deleteJson($api.'/'.$satu)->assertOk();
        Storage::disk('public')->assertExists($path);
        $this->putJson($api.'/'.$dua, $data)->assertOk();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_kegagalan_simpan_bukti_membatalkan_prestasi_dan_tidak_menampilkan_sql(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/bukti', 'jenis' => 'Foto']]);
        $gagal = true;
        DB::listen(function ($query) use (&$gagal) {
            if ($gagal && str_contains(strtolower($query->sql), 'insert into') && str_contains($query->sql, 'bukti_prestasi')) {
                $gagal = false;
                throw new \RuntimeException('Detail internal SQL');
            }
        });
        $this->postJson('/api/v1/mahasiswa/prestasi', $data)
            ->assertStatus(500)->assertJsonPath('status', 'error')->assertDontSee('Detail internal SQL');
        $this->assertDatabaseCount('prestasi', 0);
        $this->assertDatabaseCount('bukti_prestasi', 0);
    }

    public function test_nama_anggota_tim_harus_teks_sebelum_pencarian_mahasiswa(): void
    {
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/tim', 'jenis' => 'Sertifikat']]);
        $data['bentuk'] = 'Tim';
        $data['anggota'] = [['nama' => ['Budi'], 'peran' => 'Anggota']];
        $this->postJson(route('mahasiswa.prestasi.simpan'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('anggota.0.nama');
        $this->assertDatabaseCount('prestasi', 0);
    }

    public function test_gagal_membersihkan_foto_tidak_membatalkan_edit_yang_sudah_disimpan(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $api = '/api/v1/mahasiswa/prestasi';
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/baru', 'jenis' => 'Foto']]);
        $id = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        DB::table('bukti_prestasi')->where('id_prestasi', $id)->update(['link' => 'bukti-prestasi/lama.jpg']);
        Storage::shouldReceive('disk')->with('public')->once()->andReturnSelf();
        Storage::shouldReceive('delete')->with('bukti-prestasi/lama.jpg')->once()
            ->andThrow(new \RuntimeException('Disk tidak tersedia'));
        $this->putJson($api.'/'.$id, $data)->assertOk();
        $this->assertDatabaseHas('bukti_prestasi', ['id_prestasi' => $id, 'link' => 'https://1drv.ms/baru']);
    }

    public function test_rute_edit_dan_hapus_hanya_menerima_id_prestasi_numerik(): void
    {
        $this->actingAs(User::firstOrFail(), 'sanctum');
        $api = '/api/v1/mahasiswa/prestasi';
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/bukti', 'jenis' => 'Foto']]);
        $id = $this->postJson($api, $data)->assertCreated()->json('id_prestasi');
        $this->putJson($api.'/'.$id.'-lama', $data)->assertNotFound();
        $this->deleteJson($api.'/'.$id.'-lama')->assertNotFound();
        $this->assertDatabaseHas('prestasi', ['id_prestasi' => $id]);
        $this->assertDatabaseCount('bukti_prestasi', 1);
    }

    public function test_anggota_prestasi_tim_tersimpan(): void
    {
        $user = User::firstOrFail();
        $this->actingAs($user, 'sanctum');
        $other = DB::table('users')->insertGetId(['email' => 'other@example.test', 'password' => bcrypt('test'), 'id_role' => 4, 'status' => true]);
        foreach ([$user->getKey() => 'Pengaju Audit', $other => 'Anggota Audit'] as $id => $name) {
            DB::table('mahasiswa')->insert(['id_user' => $id, 'nim' => '2026'.str_pad($id, 6, '0', STR_PAD_LEFT), 'nama' => $name, 'tahun_masuk' => 2026]);
        }
        $data = $this->dataPrestasi([['url' => 'https://1drv.ms/example', 'jenis' => 'Dokumentasi kegiatan']]);
        $data['bentuk'] = 'Tim';
        $data['anggota'] = [['nama' => 'Anggota Audit', 'id_user' => $other, 'peran' => 'Anggota']];
        $res = $this->postJson('/api/v1/mahasiswa/prestasi', $data);
        $record = $res->assertCreated()->json('id_prestasi');
        $members = DB::table('anggota_kegiatan')->where('id_prestasi', $record)->pluck('id_user')->all();
        $this->assertEqualsCanonicalizing([$user->getKey(), $other], $members);
        $url = '/api/v1/mahasiswa/prestasi';
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.anggota.0.nama', 'Anggota Audit');
        $data['anggota'][] = $data['anggota'][0];
        $this->putJson($url.'/'.$record, $data)->assertUnprocessable();
        $this->assertSame(2, DB::table('anggota_kegiatan')->where('id_prestasi', $record)->count());
        $data['anggota'] = [['nama' => 'Anggota Audit']];
        $this->putJson($url.'/'.$record, $data)->assertOk();
        $this->assertDatabaseHas('anggota_kegiatan', ['id_prestasi' => $record, 'id_user' => $other, 'peran' => 'anggota']);
        $data['bentuk'] = 'Individu';
        unset($data['anggota']);
        $this->putJson($url.'/'.$record, $data)->assertOk();
        $this->assertDatabaseMissing('anggota_kegiatan', ['id_prestasi' => $record]);
        $this->assertArrayNotHasKey('anggota', Prestasi::findOrFail($record)->form_data);
    }
}
