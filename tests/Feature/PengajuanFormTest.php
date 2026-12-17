<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PengajuanFormTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    private int $idJenisMahasiswa;

    private int $idJenisDosen;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('roles')->insert([
            'id_role' => 4,
            'nama_role' => 'mahasiswa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->userId = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'pengajuan-student@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->idJenisMahasiswa = $this->insertJenisKegiatan('Kegiatan Mahasiswa');
        $this->idJenisDosen = $this->insertJenisKegiatan('Kegiatan Dosen');

        $kategoriExtra = [];
        if (Schema::hasColumn('kategori', 'butuh_surat')) {
            $kategoriExtra['butuh_surat'] = true;
        }
        if (Schema::hasColumn('kategori', 'kebutuhan')) {
            $kategoriExtra['kebutuhan'] = 'surat';
        }

        foreach (['Lomba', 'Volunteer', 'KKL', 'Magang', 'Pengabdian', 'Penelitian'] as $namaKategori) {
            $idKategori = DB::table('kategori')
                ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
                ->where('nama_kategori', $namaKategori)
                ->value('id_kategori');
            if (! $idKategori) {
                $idKategori = DB::table('kategori')->insertGetId(array_merge([
                    'id_jenis_kegiatan' => $this->idJenisMahasiswa,
                    'nama_kategori' => $namaKategori,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $kategoriExtra));
            }

            if (in_array($namaKategori, ['Lomba', 'Volunteer', 'Magang', 'Pengabdian'], true)
                && ! DB::table('isian_kategori')->where('id_kategori', $idKategori)->exists()) {
                DB::table('isian_kategori')->insert([
                    [
                        'id_kategori' => $idKategori,
                        'input' => 'Penyelenggara',
                        'jenis_input' => 'teks',
                        'aturan' => 'NOT NULL',
                        'jumlah_isian' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'id_kategori' => $idKategori,
                        'input' => 'Lokasi',
                        'jenis_input' => 'teks',
                        'aturan' => 'NOT NULL',
                        'jumlah_isian' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            }
        }

        DB::table('kategori')->insert(array_merge([
            'id_jenis_kegiatan' => $this->idJenisDosen,
            'nama_kategori' => 'Penelitian Dosen',
            'created_at' => now(),
            'updated_at' => now(),
        ], $kategoriExtra));

        $this->actingAs(User::findOrFail($this->userId));
    }

    private function insertJenisKegiatan(string $nama): int
    {
        $existing = DB::table('jenis_kegiatan')
            ->where('nama_jenis_kegiatan', $nama)
            ->value('id_jenis_kegiatan');
        if ($existing) {
            return (int) $existing;
        }

        $jenisCols = Schema::getColumnListing('jenis_kegiatan');
        $payload = ['created_at' => now(), 'updated_at' => now()];
        foreach ($jenisCols as $col) {
            if (! in_array($col, ['id', 'id_jenis_kegiatan', 'created_at', 'updated_at'], true)) {
                $payload[$col] = $nama;
            }
        }

        return DB::table('jenis_kegiatan')->insertGetId($payload);
    }

    private function createKegiatanInDb(string $title, string $status = 'diajukan', string $category = 'Pengabdian'): int
    {
        $idKategori = DB::table('kategori')
            ->where('nama_kategori', $category)
            ->value('id_kategori')
            ?? DB::table('kategori')->value('id_kategori');

        $idKegiatan = DB::table('kegiatan')->insertGetId([
            'id_kategori' => $idKategori,
            'id_user' => $this->userId,
            'nama_kegiatan' => $title,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('timeline')->insert([
            'id_kegiatan' => $idKegiatan,
            'status' => $status,
            'tanggal_status' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $idKegiatan;
    }

    private function loginDosen(): void
    {
        $role = DB::table('roles')->insertGetId(['nama_role' => 'dosen'], 'id_role');
        $this->actingAs(User::factory()->create(['id_role' => $role, 'status' => true]));
    }

    private function makeStudentCategoriesRequireLetter(): void
    {
        $attributes = [];
        if (Schema::hasColumn('kategori', 'butuh_surat')) {
            $attributes['butuh_surat'] = true;
        }
        if (Schema::hasColumn('kategori', 'kebutuhan')) {
            $attributes['kebutuhan'] = 'surat';
        }

        DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->update($attributes);
    }

    public function test_new_forms_do_not_prefill_team_members(): void
    {
        foreach ([route('pengajuan.create'), route('pengajuan.dosen.create')] as $url) {
            if ($url === route('pengajuan.dosen.create')) {
                $this->loginDosen();
            }
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Ivan Sigit Santoso')
                ->assertDontSee('Anisa Aulia Nurusyifa');
        }
    }

    public function test_dynamic_form_filters_categories_by_role(): void
    {
        $expectedStudentCategories = ['Lomba', 'Volunteer', 'KKL', 'Magang', 'Pengabdian', 'Penelitian'];
        $pengajuan = $this->get(route('pengajuan.create'))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.create')
            ->assertDontSee('Tambah Tautan Dokumen')
            ->assertDontSee('Maksimal 5 dokumen')
            ->assertDontSee('Penelitian Dosen');
        $kegiatan = $this->get(route('kegiatan.create'))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.create')
            ->assertSee('Tambah Kegiatan')
            ->assertSee('Kategori Kegiatan')
            ->assertDontSee('Tambah Tautan Dokumen')
            ->assertDontSee('Maksimal 5 dokumen')
            ->assertSee("Alpine.data('mahasiswaNotifBell'", false)
            ->assertDontSee('=======')
            ->assertDontSee('>>>>>>>');

        $this->assertSame(
            [],
            $pengajuan->viewData('categoriesData')->pluck('nama_kategori')->all()
        );
        $this->assertSame(
            $expectedStudentCategories,
            $kegiatan->viewData('categoriesData')->pluck('nama_kategori')->all()
        );

        foreach ([$pengajuan, $kegiatan] as $response) {
            $document = new \DOMDocument;
            $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $heading = $xpath->query('//*[@id="h-dokumen"]')->item(0);

            $this->assertNotNull($heading);
            $documentPosition = strpos($response->getContent(), 'aria-labelledby="h-dokumen"');
            $this->assertNotFalse($documentPosition);
            preg_match_all(
                '~</?template\b[^>]*>~i',
                substr($response->getContent(), 0, $documentPosition),
                $templateTags
            );
            $templateDepth = 0;
            foreach ($templateTags[0] as $templateTag) {
                $templateDepth += str_starts_with($templateTag, '</') ? -1 : 1;
            }
            $this->assertSame(0, $templateDepth, 'Dokumen Pendukung tidak boleh berada di dalam template yang belum ditutup.');
            $this->assertSame(0, $xpath->query('ancestor::template', $heading)->length);
            $this->assertSame(1, $xpath->query('ancestor::section[@aria-labelledby="h-dokumen"]', $heading)->length);
            $this->assertSame(0, $xpath->query('ancestor::section[@aria-labelledby="h-detail"]', $heading)->length);
            $this->assertSame(1, $xpath->query('ancestor::section[contains(@x-show, "activeCategory !== null")]', $heading)->length);
        }

        $this->loginDosen();
        $this->get(route('pengajuan.dosen.create'))
            ->assertOk()
            ->assertViewIs('dosen.pengajuan.create')
            ->assertViewHas('categoriesData', fn ($cats) => $cats->pluck('nama_kategori')->contains('Penelitian Dosen')
                && ! $cats->pluck('nama_kategori')->contains('Pengabdian'));
    }

    public function test_student_cards_and_add_activity_options_follow_all_admin_categories(): void
    {
        foreach (['Lomba 17 Agustus', 'Lomba-tim (uji coba)'] as $name) {
            DB::table('kategori')->insert([
                'id_jenis_kegiatan' => $this->idJenisMahasiswa,
                'nama_kategori' => $name,
                'kebutuhan' => 'surat',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $adminCategories = DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->orderBy('id_kategori')
            ->pluck('nama_kategori')
            ->all();

        $cardsPage = $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('Lomba 17 Agustus');
        $cards = $cardsPage->viewData('summaryCards');
        $addActivityPage = $this->get(route('kegiatan.create'))
            ->assertOk()
            ->assertSee('Lomba 17 Agustus');
        $addActivityCategories = $addActivityPage->viewData('categoriesData')
            ->pluck('nama_kategori')
            ->all();

        $this->assertCount(8, $adminCategories);
        $this->assertSame($adminCategories, collect($cards)->pluck('label')->all());
        $this->assertSame($adminCategories, $addActivityCategories);
    }

    public function test_magang_form_groups_duplicate_fields_and_uses_readable_labels(): void
    {
        $this->makeStudentCategoriesRequireLetter();
        $categoryId = DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->where('nama_kategori', 'Magang')
            ->value('id_kategori');

        foreach ([
            'role' => 'teks',
            'organizer' => 'teks',
            'duration_months' => 'angka',
            'tanggal_mulai' => 'tanggal',
            'Tanggal Mulai' => 'tanggal',
            'tanggal_selesai' => 'tanggal',
            'Tanggal Selesai' => 'tanggal',
        ] as $input => $type) {
            if (! DB::table('isian_kategori')->where('id_kategori', $categoryId)->where('input', $input)->exists()) {
                DB::table('isian_kategori')->insert([
                    'id_kategori' => $categoryId,
                    'input' => $input,
                    'jenis_input' => $type,
                    'aturan' => 'NULL',
                    'jumlah_isian' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Cache::forget('pengajuan.categories.v2.mahasiswa.1.0');
        $response = $this->get(route('pengajuan.create'))->assertOk();
        $category = $response->viewData('categoriesData')->firstWhere('nama_kategori', 'Magang');
        $fields = collect($category['form_isian']);

        $this->assertSame(1, $fields->where('key', 'tanggal mulai')->count());
        $this->assertSame(1, $fields->where('key', 'tanggal selesai')->count());
        $this->assertSame('Durasi Magang (bulan)', $fields->firstWhere('key', 'duration months')['label']);
        $this->assertNotEmpty($fields->firstWhere('key', 'tanggal mulai')['alias_ids']);
        $this->assertTrue($fields->firstWhere('key', 'penyelenggara')['wajib']);
    }

    public function test_lomba_form_hides_duplicate_metadata_and_uses_level_and_url_controls(): void
    {
        $categoryId = DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->where('nama_kategori', 'Lomba')
            ->value('id_kategori');

        foreach ([
            'Participation (optional)' => 'teks',
            'Level (optional)' => 'teks',
            'Perusahaan / Penyelenggara (optional)' => 'teks',
            'Info Url (optional)' => 'teks',
            'Documents (optional)' => 'teks',
        ] as $input => $type) {
            if (! DB::table('isian_kategori')->where('id_kategori', $categoryId)->where('input', $input)->exists()) {
                DB::table('isian_kategori')->insert([
                    'id_kategori' => $categoryId,
                    'input' => $input,
                    'jenis_input' => $type,
                    'aturan' => 'NULL',
                    'jumlah_isian' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Cache::forget('pengajuan.categories.v2.mahasiswa.0.0');
        $response = $this->get(route('kegiatan.create'))->assertOk();
        $category = $response->viewData('categoriesData')->firstWhere('nama_kategori', 'Lomba');
        $fields = collect($category['form_isian']);
        $level = $fields->firstWhere('key', 'level');
        $infoUrl = $fields->firstWhere('key', 'info url');
        $organizer = $fields->firstWhere('key', 'penyelenggara');

        $this->assertNotNull($level);
        $this->assertTrue($level['wajib']);
        $this->assertSame(
            ['Kabupaten', 'Provinsi', 'Nasional', 'Internasional'],
            array_column($level['pilihan'], 'nilai')
        );
        $this->assertSame('Tingkat Lomba / Kejuaraan', $level['label']);
        $this->assertSame('Tautan Informasi Lomba', $infoUrl['label']);
        $this->assertSame(1, $fields->where('key', 'penyelenggara')->count());
        $this->assertTrue($organizer['wajib']);
        $this->assertTrue($fields->contains(fn (array $field) => in_array($field['key'], ['participation', 'documents'], true)));

        $html = $response->getContent();
        $this->assertStringContainsString(":type=\"field.key === 'info url' ? 'url' : 'text'\"", $html);

        $rawFields = collect($category['isian']);
        $this->post(route('kegiatan.store'), [
            'id_kategori' => $categoryId,
            'title' => 'Lomba dengan tingkat tidak valid',
            'participation' => 'Individu',
            'detail' => [
                $rawFields->firstWhere('input', 'Penyelenggara')['id_isian_kategori'] => 'Penyelenggara',
                $rawFields->firstWhere('input', 'Lokasi')['id_isian_kategori'] => 'Semarang',
                $rawFields->firstWhere('input', 'Level (optional)')['id_isian_kategori'] => 'Antargalaksi',
                $rawFields->firstWhere('input', 'Info Url (optional)')['id_isian_kategori'] => 'bukan-url',
            ],
        ])->assertSessionHasErrors([
            'detail.'.$level['id_isian_kategori'],
            'detail.'.$infoUrl['id_isian_kategori'],
        ]);
    }

    public function test_activity_form_autocompletes_advisors_and_team_members_and_calculates_duration_dates(): void
    {
        $categoryId = DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->where('nama_kategori', 'Magang')
            ->value('id_kategori');

        foreach ([
            'Advisor (optional)' => 'pilihan',
            'Advisors (optional)' => 'teks',
            'Members' => 'teks',
            'duration_months' => 'angka',
            'Tanggal Mulai' => 'tanggal',
            'Start Date' => 'tanggal',
            'Tanggal Selesai' => 'tanggal',
            'End Date' => 'tanggal',
        ] as $input => $type) {
            if (! DB::table('isian_kategori')->where('id_kategori', $categoryId)->where('input', $input)->exists()) {
                DB::table('isian_kategori')->insert([
                    'id_kategori' => $categoryId,
                    'input' => $input,
                    'jenis_input' => $type,
                    'aturan' => 'NULL',
                    'jumlah_isian' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('isian_kategori')->insert([
            'id_kategori' => $categoryId,
            'input' => 'Dokumen Pendukung Tes',
            'jenis_input' => 'berkas',
            'aturan' => 'NOT NULL',
            'jumlah_isian' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('pengajuan.categories.v2.mahasiswa.0.0');
        $response = $this->get(route('kegiatan.create'))->assertOk();
        $category = $response->viewData('categoriesData')->firstWhere('nama_kategori', 'Magang');
        $fields = collect($category['form_isian']);
        $advisor = $fields->firstWhere('key', 'dosen pembimbing');
        $members = $fields->firstWhere('key', 'anggota tim');

        $this->assertSame(1, $fields->where('key', 'dosen pembimbing')->count());
        $this->assertSame('Dosen Pembimbing', $advisor['label']);
        $this->assertCount(1, $advisor['alias_ids']);
        $this->assertSame('Anggota Tim', $members['label']);
        $this->assertSame(1, $fields->where('key', 'tanggal mulai')->count());
        $this->assertSame(1, $fields->where('key', 'tanggal selesai')->count());

        $html = $response->getContent();
        $this->assertStringContainsString('advisorOptions:', $html);
        $this->assertStringContainsString('Ketik nama dosen pembimbing...', $html);
        $this->assertStringContainsString('x-on:keydown.enter.prevent="chooseAdvisor(field, advisorMatches(field)[0])"', $html);
        $this->assertStringContainsString('syncEndDateFromDuration', $html);
        $this->assertStringContainsString('x-on:input="$nextTick(() => { if (isDurationField(field)) syncEndDateFromDuration(true) })"', $html);
        $this->assertStringContainsString('x-on:input="$nextTick(() => { if (isStartDateField(field)) syncEndDateFromDuration(true) })"', $html);
        $this->assertStringContainsString('Tanggal selesai terisi otomatis dari tanggal mulai dan durasi.', $html);
        $this->assertStringContainsString('Dokumen Pendukung', $html);
        $this->assertStringNotContainsString('Tambah Tautan Dokumen', $html);
        $this->assertStringNotContainsString("documents[' + idx + '][url]", $html);
        $this->assertStringContainsString('type="file"', $html);
        $this->assertStringContainsString('detail_files[', $html);
        $this->assertDoesNotMatchRegularExpression('~>\s*x-init="initMultiValues\(\); initFieldValues\(\); \$watch~', $html);
    }

    public function test_dynamic_submission_persists_details_and_rejects_wrong_role_category(): void
    {
        $this->makeStudentCategoriesRequireLetter();

        $idKategoriMhs = DB::table('kategori')->where('nama_kategori', 'Lomba')->value('id_kategori');
        $idKategoriDosen = DB::table('kategori')->where('nama_kategori', 'Penelitian Dosen')->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategoriMhs)
            ->pluck('id_isian_kategori', 'input');

        DB::table('isian_kategori')->insert([
            'id_kategori' => $idKategoriMhs,
            'input' => 'Sertifikat Lomba',
            'jenis_input' => 'berkas',
            'aturan' => 'NOT NULL',
            'jumlah_isian' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post(route('pengajuan.store'), [
            'id_kategori' => $idKategoriMhs,
            'title' => 'Lomba Inovasi Mahasiswa',
            'detail' => [
                $isianIds['Penyelenggara'] => 'Kemendiktisaintek',
                $isianIds['Lokasi'] => 'Semarang',
            ],
            'documents' => [
                [
                    'name' => 'Sertifikat Lomba',
                    'type' => 'Dokumentasi',
                    'url' => 'https://drive.google.com/file/d/sertifikat/view',
                ],
            ],
        ]);

        $newId = DB::table('kegiatan')->where('nama_kegiatan', 'Lomba Inovasi Mahasiswa')->value('id_kegiatan');
        $this->assertNotNull($newId);
        $response->assertRedirect(route('pengajuan.show', $newId));

        $this->assertDatabaseHas('timeline', [
            'id_kegiatan' => $newId,
            'status' => 'diajukan',
        ]);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $newId,
            'id_isian_kategori' => $isianIds['Lokasi'],
            'isian' => 'Semarang',
        ]);
        $this->assertDatabaseHas('dokumen', [
            'id_kegiatan' => $newId,
            'nama_file' => 'Sertifikat Lomba',
            'link_dokumen' => 'https://drive.google.com/file/d/sertifikat/view',
        ]);

        $this->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), [
                'id_kategori' => $idKategoriMhs,
                'title' => 'Pengajuan dengan nama dokumen kosong',
                'detail' => [
                    $isianIds['Penyelenggara'] => 'Kemendiktisaintek',
                    $isianIds['Lokasi'] => 'Semarang',
                ],
                'documents' => [
                    [
                        'name' => '   ',
                        'type' => 'Dokumentasi',
                        'url' => 'https://drive.google.com/file/d/sertifikat-kosong/view',
                    ],
                ],
            ])
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('documents.0.name');

        $this->get(route('pengajuan.show', $newId))
            ->assertOk()
            ->assertSee('Lomba Inovasi Mahasiswa')
            ->assertSee('Kemendiktisaintek')
            ->assertSee('Semarang');

        $documents = collect(range(1, 6))
            ->map(fn (int $index) => [
                'name' => "Sertifikat Lomba {$index}",
                'type' => 'Dokumentasi',
                'url' => "https://drive.google.com/file/d/sertifikat-{$index}/view",
            ])
            ->all();
        $this->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), [
                'id_kategori' => $idKategoriMhs,
                'title' => 'Pengajuan dengan terlalu banyak dokumen',
                'detail' => [
                    $isianIds['Penyelenggara'] => 'Kemendiktisaintek',
                    $isianIds['Lokasi'] => 'Semarang',
                ],
                'documents' => $documents,
            ])
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('documents');

        $this->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), [
                'id_kategori' => $idKategoriDosen,
                'title' => 'Kategori Dosen di Form Mahasiswa',
            ])
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('id_kategori');

        $idKategoriLain = DB::table('kategori')->insertGetId([
            'id_jenis_kegiatan' => $this->idJenisMahasiswa,
            'nama_kategori' => 'Seminar',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), [
                'id_kategori' => $idKategoriLain,
                'title' => 'Kategori di luar daftar mahasiswa',
            ])
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('id_kategori');
    }

    public function test_adding_activity_saves_supporting_documents(): void
    {
        $categoryId = DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->where('nama_kategori', 'Volunteer')
            ->value('id_kategori');
        $fields = DB::table('isian_kategori')
            ->where('id_kategori', $categoryId)
            ->pluck('id_isian_kategori', 'input');

        $this->post(route('kegiatan.store'), [
            'id_kategori' => $categoryId,
            'title' => 'Kegiatan Relawan Kampus',
            'participation' => 'Individu',
            'detail' => [
                $fields['Penyelenggara'] => 'Komunitas Kampus',
                $fields['Lokasi'] => 'Semarang',
            ],
            'documents' => [
                [
                    'name' => 'Surat Tugas Relawan',
                    'type' => 'Dokumen Pendukung',
                    'url' => 'https://drive.google.com/file/d/surat-tugas/view',
                ],
            ],
        ])->assertRedirect(route('kegiatan.index'));

        $activityId = DB::table('kegiatan')
            ->where('nama_kegiatan', 'Kegiatan Relawan Kampus')
            ->value('id_kegiatan');

        $this->assertNotNull($activityId);
        $this->assertDatabaseHas('dokumen', [
            'id_kegiatan' => $activityId,
            'nama_file' => 'Surat Tugas Relawan',
            'tipe_dokumen' => 'Dokumen Pendukung',
            'link_dokumen' => 'https://drive.google.com/file/d/surat-tugas/view',
        ]);
        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $this->userId,
            'sumber' => 'kegiatan',
            'id_sumber' => $activityId,
            'aksi' => 'ditambahkan',
            'judul' => 'Kegiatan ditambahkan ke riwayat',
        ]);
    }

    public function test_dynamic_submission_can_be_edited_and_updated(): void
    {
        $this->makeStudentCategoriesRequireLetter();
        $idKategori = DB::table('kategori')->where('nama_kategori', 'Magang')->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->pluck('id_isian_kategori', 'input');

        $this->post(route('pengajuan.store'), [
            'id_kategori' => $idKategori,
            'title' => 'Magang Awal',
            'detail' => [
                $isianIds['Penyelenggara'] => 'PT Awal',
                $isianIds['Lokasi'] => 'Semarang',
            ],
        ]);

        $activityId = DB::table('kegiatan')->where('nama_kegiatan', 'Magang Awal')->value('id_kegiatan');
        $this->assertNotNull($activityId);

        $this->get(route('pengajuan.edit', $activityId))
            ->assertOk()
            ->assertSee('Magang Awal');

        $this->put(route('pengajuan.update', $activityId), [
            'id_kategori' => $idKategori,
            'title' => 'Magang Diperbarui',
            'detail' => [
                $isianIds['Penyelenggara'] => 'PT Baru',
                $isianIds['Lokasi'] => 'Yogyakarta',
            ],
        ])->assertRedirect(route('pengajuan.show', $activityId));

        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $activityId,
            'nama_kegiatan' => 'Magang Diperbarui',
        ]);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $activityId,
            'id_isian_kategori' => $isianIds['Lokasi'],
            'isian' => 'Yogyakarta',
        ]);
        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $this->userId,
            'sumber' => 'pengajuan',
            'id_sumber' => $activityId,
            'aksi' => 'diperbarui',
        ]);
    }

    public function test_activity_history_edit_uses_owned_dynamic_form_and_persists_changes(): void
    {
        $this->makeStudentCategoriesRequireLetter();
        $idKategori = DB::table('kategori')->where('nama_kategori', 'Magang')->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->pluck('id_isian_kategori', 'input');

        $this->post(route('kegiatan.store'), [
            'id_kategori' => $idKategori,
            'title' => 'Magang di Riwayat',
            'detail' => [
                $isianIds['Penyelenggara'] => 'PT Awal',
                $isianIds['Lokasi'] => 'Semarang',
            ],
        ])->assertRedirect(route('kegiatan.index'));

        $activityId = DB::table('kegiatan')->where('nama_kegiatan', 'Magang di Riwayat')->value('id_kegiatan');
        $this->assertNotNull($activityId);

        $this->get(route('kegiatan.edit', $activityId))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.create')
            ->assertSee('Edit Kegiatan')
            ->assertSee('Magang di Riwayat')
            ->assertSee('action="'.route('kegiatan.update', $activityId).'"', false);

        $this->put(route('kegiatan.update', $activityId), [
            'id_kategori' => $idKategori,
            'title' => 'Magang Riwayat Diperbarui',
            'detail' => [
                $isianIds['Penyelenggara'] => 'PT Baru',
                $isianIds['Lokasi'] => 'Yogyakarta',
            ],
        ])->assertRedirect(route('kegiatan.index'))
            ->assertSessionHas('success', 'Perubahan kegiatan berhasil disimpan.');

        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $activityId,
            'nama_kegiatan' => 'Magang Riwayat Diperbarui',
        ]);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $activityId,
            'id_isian_kategori' => $isianIds['Lokasi'],
            'isian' => 'Yogyakarta',
        ]);
    }

    public function test_student_cannot_edit_another_students_activity_history(): void
    {
        $activityId = $this->createKegiatanInDb('Kegiatan bukan milik saya');
        $otherUserId = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'activity-other-'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs(User::findOrFail($otherUserId));

        $this->get(route('kegiatan.edit', $activityId))->assertNotFound();
        $this->put(route('kegiatan.update', $activityId), [])->assertNotFound();
    }

    public function test_student_cannot_edit_activities_outside_editable_statuses(): void
    {
        foreach (['diterima', 'ditolak', 'selesai'] as $status) {
            $activityId = $this->createKegiatanInDb('Kegiatan '.$status, $status);

            $this->get(route('kegiatan.edit', $activityId))->assertForbidden();
            $this->put(route('kegiatan.update', $activityId), [])->assertForbidden();
        }
    }

    public function test_new_submission_is_also_listed_as_an_activity(): void
    {
        $this->makeStudentCategoriesRequireLetter();
        $idKategori = DB::table('kategori')->where('nama_kategori', 'Pengabdian')->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->pluck('id_isian_kategori', 'input');

        $response = $this->post(route('pengajuan.store'), [
            'id_kategori' => $idKategori,
            'title' => 'Pengajuan yang menjadi kegiatan',
            'detail' => [
                $isianIds['Penyelenggara'] => 'Program Studi',
                $isianIds['Lokasi'] => 'Semarang',
            ],
        ]);

        $id = DB::table('kegiatan')->where('nama_kegiatan', 'Pengajuan yang menjadi kegiatan')->value('id_kegiatan');
        $this->assertNotNull($id);
        $response->assertRedirect(route('pengajuan.show', $id));

        $this->get(route('pengajuan.index'))
            ->assertOk()
            ->assertSee('Pengajuan yang menjadi kegiatan');

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertViewIs('mahasiswa.kegiatan.index')
            ->assertDontSee('Unduh Sertifikat');
    }

    public function test_activity_form_adds_directly_to_history_without_creating_an_approval_submission(): void
    {
        $idKategori = DB::table('kategori')->where('nama_kategori', 'Pengabdian')->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->pluck('id_isian_kategori', 'input');

        $this->get(route('kegiatan.create'))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.create');

        $this->post(route('kegiatan.store'), [
            'id_kategori' => $idKategori,
            'title' => 'Kegiatan yang langsung dicatat',
            'detail' => [
                $isianIds['Penyelenggara'] => 'Program Studi',
                $isianIds['Lokasi'] => 'Semarang',
            ],
        ])->assertRedirect(route('kegiatan.index'));

        $idKegiatan = DB::table('kegiatan')
            ->where('nama_kegiatan', 'Kegiatan yang langsung dicatat')
            ->value('id_kegiatan');
        $this->assertNotNull($idKegiatan);
        $this->assertSame(0, DB::table('timeline')->where('id_kegiatan', $idKegiatan)->count());

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('Kegiatan yang langsung dicatat');
    }

    public function test_volunteer_activity_can_be_added_to_history(): void
    {
        $idKategori = DB::table('kategori')
            ->where('id_jenis_kegiatan', $this->idJenisMahasiswa)
            ->where('nama_kategori', 'Volunteer')
            ->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->pluck('id_isian_kategori', 'input');

        $this->post(route('kegiatan.store'), [
            'id_kategori' => $idKategori,
            'title' => 'Volunteer kampus',
            'detail' => [
                $isianIds['Penyelenggara'] => 'Organisasi Kampus',
                $isianIds['Lokasi'] => 'Semarang',
            ],
        ])->assertRedirect(route('kegiatan.index'));

        $activityId = DB::table('kegiatan')
            ->where('id_user', $this->userId)
            ->where('nama_kegiatan', 'Volunteer kampus')
            ->value('id_kegiatan');
        $this->assertNotNull($activityId);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $activityId,
            'id_isian_kategori' => $isianIds['Penyelenggara'],
            'isian' => 'Organisasi Kampus',
        ]);
    }

    public function test_activity_list_includes_activities_tagged_to_the_current_user(): void
    {
        $activityId = $this->createKegiatanInDb('Lomba yang ditag', 'diajukan', 'Lomba');
        $this->createKegiatanInDb('Kegiatan diterima', 'diterima', 'Pengabdian');

        $this->get(route('pengajuan.index'))
            ->assertOk()
            ->assertSee('Lomba yang ditag');

        $response = $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('Lomba yang ditag')
            ->assertDontSee('FKBSE 2025');

        $this->assertSame(1, $response->viewData('categoryCounts')['LOMBA']);
        $this->assertCount(2, $response->viewData('allActivities'));
        $editable = $response->viewData('allActivities')->firstWhere('name', 'Lomba yang ditag');
        $accepted = $response->viewData('allActivities')->firstWhere('name', 'Kegiatan diterima');
        $this->assertTrue($editable['editable']);
        $this->assertSame(route('kegiatan.edit', $activityId), $editable['edit_url']);
        $this->assertFalse($accepted['editable']);
        $this->assertNull($accepted['edit_url']);
        $response->assertSee('Edit kegiatan');
    }

    public function test_student_dashboard_uses_activity_aggregates_for_active_and_completed_work(): void
    {
        $this->createKegiatanInDb('Pengajuan aktif', 'direview', 'Lomba');
        $this->createKegiatanInDb('Pengajuan diterima', 'diterima', 'Magang');
        $this->createKegiatanInDb('Kegiatan selesai', 'selesai', 'Pengabdian');
        $this->createKegiatanInDb('Pengajuan ditolak', 'ditolak', 'Volunteer');

        $response = $this->get(route('mahasiswa.index'))->assertOk();

        $this->assertSame(1, $response->viewData('ringkasan')['pengajuan_aktif']);
        $this->assertSame(0, $response->viewData('ringkasan')['dokumen_siap']);
        $this->assertCount(1, $response->viewData('kegiatanSelesai'));

        $apiResponse = $this->getJson(route('api.backendkel2.mahasiswa.dashboard'))->assertOk();
        $this->assertSame(2, $apiResponse->json('data.pengajuan_aktif'));

        $mainDashboard = $this->get(route('mahasiswa.dashboard'))->assertOk()
            ->assertSee('Pengajuan aktif');
        $this->assertSame(2, $mainDashboard->viewData('totalPengajuan'));
    }

    public function test_dashboard_cards_and_recent_submissions_use_owned_database_records(): void
    {
        $ownedId = $this->createKegiatanInDb('Pengajuan milik dashboard', 'diajukan', 'Lomba');
        $otherUserId = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'dashboard-other-'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('kegiatan')->insert([
            'id_kategori' => DB::table('kategori')->where('nama_kategori', 'Lomba')->value('id_kategori'),
            'id_user' => $otherUserId,
            'nama_kegiatan' => 'Pengajuan milik orang lain',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get(route('mahasiswa.dashboard'))->assertOk();

        $this->assertSame(1, $response->viewData('totalPengajuan'));
        $this->assertSame(1, $response->viewData('totalKegiatan'));
        $this->assertSame(0, $response->viewData('totalPrestasi'));
        $this->assertSame([$ownedId], $response->viewData('pengajuanTerbaru')->pluck('id')->all());
        $response->assertSee('Pengajuan milik dashboard')
            ->assertDontSee('Pengajuan milik orang lain');
    }

    public function test_all_submissions_view_has_no_pagination_and_active_filter_matches_statuses(): void
    {
        $statuses = ['diajukan', 'direview', 'direvisi', 'diterima'];
        for ($i = 1; $i <= 12; $i++) {
            $this->createKegiatanInDb('Pengajuan daftar '.$i, $statuses[($i - 1) % count($statuses)], 'Lomba');
        }

        $allResponse = $this->get(route('pengajuan.index', ['semua' => 1]))->assertOk();
        $this->assertCount(12, $allResponse->viewData('rows'));
        $allResponse->assertSee('Pengajuan daftar 12')
            ->assertDontSee('aria-label="Halaman"', false);

        $activeResponse = $this->get(route('pengajuan.index', ['status' => 'Aktif']))->assertOk();
        $this->assertSame('Aktif', $activeResponse->viewData('status'));
        $this->assertCount(9, $activeResponse->viewData('rows'));
    }

    public function test_detail_page_does_not_show_surat_preview(): void
    {
        $id = $this->createKegiatanInDb('Kegiatan Uji Detail');

        $response = $this->get(route('pengajuan.show', $id))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.show')
            ->assertSee('Hapus pengajuan')
            ->assertDontSee('Preview surat')
            ->assertDontSee('Preview surat pengajuan');

        $html = $response->getContent();
        $actionsPosition = strpos($html, 'data-pengajuan-actions');
        $historyPosition = strpos($html, 'Riwayat proses');
        $this->assertNotFalse($actionsPosition);
        $this->assertNotFalse($historyPosition);
        $this->assertLessThan($historyPosition, $actionsPosition);
    }

    public function test_pengajuan_can_be_deleted_for_every_status(): void
    {
        $statuses = ['diajukan', 'direview', 'diterima', 'selesai', 'ditolak', 'direvisi'];
        $ids = [];

        foreach ($statuses as $status) {
            $ids[$status] = $this->createKegiatanInDb('Pengajuan status '.$status, $status);
        }

        foreach ($statuses as $status) {
            $id = $ids[$status];
            $this->get(route('pengajuan.show', $id))
                ->assertOk()
                ->assertSee('Pengajuan status '.$status)
                ->assertSee('Hapus pengajuan');

            $this->delete(route('pengajuan.destroy', $id))
                ->assertRedirect(route('pengajuan.index'))
                ->assertSessionHas('success', 'Pengajuan berhasil dihapus.');

            $this->get(route('pengajuan.show', $id))->assertNotFound();
        }

        $this->get(route('pengajuan.index'))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.index')
            ->assertDontSee('Pengajuan status diajukan');
    }

    public function test_existing_dosen_and_mahasiswa_pages_remain_available(): void
    {
        DB::table('roles')->insert(['id_role' => 3, 'nama_role' => 'dosen']);
        $this->actingAs(User::factory()->create(['id_role' => 3, 'status' => true]))
            ->get(route('pengajuan.dosen'))->assertOk()
            ->assertViewIs('dosen.pengajuan.dosen')
            ->assertSee('<title>Pengajuan Dosen | DOSEN</title>', false)
            ->assertSee('Cari kegiatan atau nama dosen...')
            ->assertSee('/pengajuan/dosen')
            ->assertSee('${k.id}', false)
            ->assertDontSee('Seminar Nasional Transformasi Digital Kampus')
            ->assertDontSee('Tambah pengajuan')
            ->assertDontSee('Halaman sementara');

        $this->get('/mahasiswa/pengajuan-segera')->assertNotFound();
        $this->get('/pengajuan-segera')->assertNotFound();
    }

    public function test_dashboard_renders_with_develop_pengajuan_routes(): void
    {
        $id = $this->createKegiatanInDb('Pengabdian Uji Dashboard Terbaru', 'diajukan', 'Pengabdian');
        DB::table('mahasiswa')->insert([
            'id_user' => $this->userId,
            'nim' => '202400000001',
            'nama' => 'Mahasiswa Dashboard Pengajuan',
            'tahun_masuk' => 2024,
            'status_mahasiswa' => 'Cuti',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $lastLoginAt = now();
        DB::table('login_logs')->insert([
            'id_user' => $this->userId,
            'email' => 'pengajuan-student@test.local',
            'successful' => true,
            'created_at' => $lastLoginAt,
        ]);

        $response = $this->get(route('pengajuan.dashboard'));

        $response
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.dashboard')
            ->assertSee('TOTAL PENGAJUAN')
            ->assertSee('id="desktop-mahasiswa-submenu"', false)
            ->assertSee('id="mobile-pengajuan-nav"', false)
            ->assertSee('ti-calendar-event')
            ->assertSee('ti-news')
            ->assertSee('Status Akademik:')
            ->assertSee('Cuti')
            ->assertDontSee('Status Akun:')
            ->assertSee('x-data="{ open: true }"', false)
            ->assertSee('Mahasiswa Dashboard Pengajuan')
            ->assertSee($lastLoginAt->timezone(config('app.display_timezone'))->locale('id')->translatedFormat('d F Y, H:i'))
            ->assertDontSee('12 Maret 2026')
            ->assertDontSee('Tambah Kegiatan')
            ->assertSee('Pilih kategori kegiatan')
            ->assertSee('Lengkapi data kegiatan')
            ->assertSee('Tambahkan tautan dokumen')
            ->assertSee('Periksa dan kirim pengajuan')
            ->assertSee('Pengabdian Uji Dashboard Terbaru')
            ->assertSee('Diajukan')
            ->assertSee('href="'.route('pengajuan.show', $id).'"', false)
            ->assertDontSee('proposal penelitian internal');
    }

    public function test_berita_pages_and_draft_workflow_are_available(): void
    {
        $this->get(route('pengajuan.berita.index'))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.berita.index')
            ->assertSee('aria-label="Filter status berita"', false)
            ->assertSee('mahasiswa-berita-filters flex flex-wrap gap-5 overflow-x-auto', false)
            ->assertSee('shrink-0 items-center gap-2 whitespace-nowrap', false)
            ->assertSee('text-sm font-medium leading-5 tracking-[-0.15px]', false)
            ->assertSee('Ajukan Berita')
            ->assertSee('Kegiatan Mahasiswa');
        $this->get(route('pengajuan.berita.create'))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.berita.form')
            ->assertSee('Dari kegiatan sebelumnya')
            ->assertSee('Tanpa kegiatan sebelumnya')
            ->assertSee('Kategori berita')
            ->assertSee('data-rich-text-editor', false)
            ->assertSee('Foto sampul berita')
            ->assertSee('data-cover-input', false)
            ->assertSee('data-cover-preview', false)
            ->assertSee('Simpan Draft');

        $this->post(route('pengajuan.berita.store'), ['intent' => 'draft'])
            ->assertRedirect(route('pengajuan.berita.show', 1));
        $this->get(route('pengajuan.berita.show', 1))
            ->assertOk()
            ->assertViewIs('mahasiswa.pengajuan.berita.show')
            ->assertSee('Draft');
    }

    public function test_berita_form_lists_existing_and_new_pengajuan_activities(): void
    {
        $this->createKegiatanInDb('Kegiatan milik mahasiswa aktif', 'selesai', 'Lomba');

        $this->get(route('pengajuan.berita.create'))
            ->assertOk()
            ->assertSee('Kegiatan milik mahasiswa aktif')
            ->assertDontSee('Pengajuan Lomba KMPIN VII 2026');

        $this->makeStudentCategoriesRequireLetter();
        $idKategori = DB::table('kategori')->where('nama_kategori', 'Pengabdian')->value('id_kategori');
        $isianIds = DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->pluck('id_isian_kategori', 'input');

        $response = $this->post(route('pengajuan.store'), [
            'id_kategori' => $idKategori,
            'title' => 'Pengabdian Desa Digital',
            'detail' => [
                $isianIds['Penyelenggara'] => 'Program Studi',
                $isianIds['Lokasi'] => 'Semarang',
            ],
        ]);

        $newId = DB::table('kegiatan')->where('nama_kegiatan', 'Pengabdian Desa Digital')->value('id_kegiatan');
        $this->assertNotNull($newId);
        $response->assertRedirect(route('pengajuan.show', $newId));

        $this->get(route('pengajuan.berita.create'))
            ->assertOk()
            ->assertSee('Kegiatan milik mahasiswa aktif')
            ->assertSee('Pengabdian Desa Digital')
            ->assertDontSee('Lomba UI/UX Design Festival Mahasiswa 2026');
    }

    public function test_student_get_routes_do_not_expose_another_users_activities(): void
    {
        $this->createKegiatanInDb('Kegiatan privat pemilik');
        $otherUserId = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'other-'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::findOrFail($otherUserId))
            ->get(route('pengajuan.index'))
            ->assertOk()
            ->assertDontSee('Kegiatan privat pemilik')
            ->assertViewHas('all', fn ($activities) => $activities->isEmpty());

        $this->get(route('pengajuan.show', DB::table('kegiatan')->where('nama_kegiatan', 'Kegiatan privat pemilik')->value('id_kegiatan')))
            ->assertNotFound();
    }

    public function test_api_submission_uses_authenticated_owner_and_restricts_reads(): void
    {
        $otherUserId = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'api-other-'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $idKategori = DB::table('kategori')->where('nama_kategori', 'Pengabdian')->value('id_kategori');

        $this->postJson('/api/v1/pengajuan-mahasiswa', [
            'id_kategori' => $idKategori,
            'id_user' => $otherUserId,
            'nama_kegiatan' => 'API milik akun login',
        ])->assertCreated()
            ->assertJsonPath('data.id_user', $this->userId);

        $idKegiatan = DB::table('kegiatan')
            ->where('nama_kegiatan', 'API milik akun login')
            ->value('id_kegiatan');
        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $idKegiatan,
            'id_user' => $this->userId,
        ]);

        $this->actingAs(User::findOrFail($otherUserId))
            ->getJson('/api/v1/pengajuan-mahasiswa/'.$idKegiatan)
            ->assertNotFound();

        $this->app['auth']->guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/pengajuan-mahasiswa')->assertUnauthorized();
    }

    public function test_api_update_requires_editable_status_and_activity_owner(): void
    {
        $categoryId = DB::table('kategori')->where('nama_kategori', 'Pengabdian')->value('id_kategori');
        $editableId = $this->createKegiatanInDb('Kegiatan boleh diedit', 'diajukan');

        $this->putJson('/api/v1/pengajuan-mahasiswa/'.$editableId, [
            'id_kategori' => $categoryId,
            'nama_kegiatan' => 'Kegiatan berhasil diedit',
        ])->assertOk()
            ->assertJsonPath('data.nama_kegiatan', 'Kegiatan berhasil diedit');

        $completedId = $this->createKegiatanInDb('Kegiatan sudah disetujui', 'diterima');
        $this->putJson('/api/v1/pengajuan-mahasiswa/'.$completedId, [
            'id_kategori' => $categoryId,
            'nama_kegiatan' => 'Tidak boleh berubah',
        ])->assertForbidden();
        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $completedId,
            'nama_kegiatan' => 'Kegiatan sudah disetujui',
        ]);

        $otherUser = User::create([
            'id_role' => 4,
            'email' => 'api-owner-'.uniqid().'@test.local',
            'password' => bcrypt('password'),
            'status' => true,
        ]);
        $this->actingAs($otherUser)
            ->putJson('/api/v1/pengajuan-mahasiswa/'.$editableId, [
                'id_kategori' => $categoryId,
                'nama_kegiatan' => 'Tidak boleh mengubah milik orang lain',
            ])
            ->assertNotFound();
    }
}
