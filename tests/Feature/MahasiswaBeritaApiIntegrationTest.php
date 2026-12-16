<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaBeritaApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $email): User
    {
        DB::table('roles')->updateOrInsert(
            ['id_role' => 4],
            ['nama_role' => 'mahasiswa']
        );

        return User::create([
            'id_role' => 4,
            'email' => $email,
            'password' => 'password',
            'status' => true,
        ]);
    }

    private function category(string $name = 'Info Akademik'): Kategori
    {
        $kind = DB::table('jenis_kegiatan')
            ->where('nama_jenis_kegiatan', 'Kegiatan Mahasiswa')
            ->value('id_jenis_kegiatan');

        return Kategori::create([
            'id_jenis_kegiatan' => $kind,
            'nama_kategori' => $name,
        ]);
    }

    public function test_student_news_form_persists_through_the_api_and_can_be_reopened_for_editing(): void
    {
        $this->withoutVite();
        $student = $this->student('news-owner@test.local');
        $this->category();

        $this->actingAs($student)
            ->post(route('pengajuan.berita.store'), [
                'intent' => 'draft',
                'source_type' => 'new',
                'activity_name' => 'Pameran teknologi',
                'category' => 'Info Akademik',
                'title' => 'Berita mahasiswa',
                'content' => '<p>Isi <script>alert(1)</script> berita.</p>',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('berita', [
            'id_user' => $student->getKey(),
            'sumber_kegiatan' => 'new',
            'nama_kegiatan_terkait' => 'Pameran teknologi',
            'kategori_berita' => 'Info Akademik',
            'judul_berita' => 'Berita mahasiswa',
            'isi_berita' => '<p>Isi  berita.</p>',
            'status' => 'draft',
        ]);

        $item = DB::table('berita')->where('id_user', $student->getKey())->first();
        $this->get(route('pengajuan.berita.edit', $item->id_berita))
            ->assertOk()
            ->assertSee('Pameran teknologi')
            ->assertSee('Berita mahasiswa');

        $this->put(route('pengajuan.berita.update', $item->id_berita), [
            'intent' => 'draft',
            'source_type' => 'new',
            'activity_name' => 'Pameran teknologi',
            'category' => 'Info Akademik',
            'title' => 'Berita diperbarui',
            'content' => '<p>Isi terbaru.</p>',
        ])->assertRedirect(route('pengajuan.berita.show', $item->id_berita));

        $this->assertDatabaseHas('berita', [
            'id_berita' => $item->id_berita,
            'judul_berita' => 'Berita diperbarui',
            'isi_berita' => '<p>Isi terbaru.</p>',
        ]);
    }

    public function test_student_can_submit_news_through_the_web_form(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $student = $this->student('news-web-submit@test.local');
        $this->category();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');

        $response = $this->actingAs($student)
            ->post(route('pengajuan.berita.store'), [
                'intent' => 'submit',
                'source_type' => 'new',
                'activity_name' => 'Seminar teknologi',
                'category' => 'Info Akademik',
                'title' => 'Pengajuan dari formulir web',
                'content' => '<p>Isi berita untuk diajukan.</p>',
                'cover' => UploadedFile::fake()->createWithContent('sampul.png', $png),
            ]);

        $article = DB::table('berita')->where('id_user', $student->getKey())->first();
        $this->assertNotNull($article);
        $response->assertRedirect(route('pengajuan.berita.show', $article->id_berita));
        $this->assertSame('diajukan', $article->status);
        $this->assertSame('new', $article->sumber_kegiatan);
        $this->assertSame('Seminar teknologi', $article->nama_kegiatan_terkait);
        $this->assertNull($article->sampul);
        $this->assertSame($png, $article->sampul_data);
        $coverUrl = route('berita.sampul', ['berita' => $article->id_berita], false);
        $this->actingAs($student)
            ->get(route('pengajuan.berita.show', $article->id_berita))
            ->assertOk()
            ->assertSee('src="'.$coverUrl.'"', false);
        $this->get(route('berita.sampul', ['berita' => $article->id_berita]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertContent($png);
        $this->actingAs($this->student('another-student@test.local'))
            ->get(route('berita.sampul', ['berita' => $article->id_berita]))
            ->assertNotFound();

        DB::table('berita')->where('id_berita', $article->id_berita)->update(['status' => 'publish']);
        $this->get(route('berita.sampul', ['berita' => $article->id_berita]))
            ->assertOk()
            ->assertContent($png);
    }

    public function test_legacy_local_cover_can_be_migrated_to_the_shared_database(): void
    {
        Storage::fake('public');
        $student = $this->student('news-legacy-cover@test.local');
        $this->category();
        $this->actingAs($student)->post(route('pengajuan.berita.store'), [
            'intent' => 'draft',
            'source_type' => 'new',
            'activity_name' => 'Pameran teknologi',
            'category' => 'Info Akademik',
            'title' => 'Berita dengan sampul lama',
            'content' => '<p>Isi berita.</p>',
        ])->assertRedirect();

        $article = DB::table('berita')->where('id_user', $student->getKey())->first();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        Storage::disk('public')->put('berita/sampul-lama.png', $png);
        DB::table('berita')->where('id_berita', $article->id_berita)->update([
            'sampul' => 'berita/sampul-lama.png',
        ]);

        $this->artisan('berita:sinkronkan-sampul')->assertExitCode(0);

        $synced = DB::table('berita')->where('id_berita', $article->id_berita)->first();
        $this->assertNull($synced->sampul);
        $this->assertSame($png, $synced->sampul_data);
    }

    public function test_student_can_save_or_resubmit_news_with_legacy_direvisi_status(): void
    {
        $this->withoutVite();
        $student = $this->student('news-revision@test.local');
        $category = $this->category();
        $baseArticle = [
            'id_user' => $student->getKey(),
            'id_kategori' => $category->getKey(),
            'sumber_kegiatan' => 'new',
            'nama_kegiatan_terkait' => 'Pameran teknologi',
            'kategori_berita' => 'Info Akademik',
            'isi_berita' => '<p>Isi awal berita.</p>',
            'sampul' => 'berita/sampul-tersimpan.png',
            'status' => 'direvisi',
            'tanggal_publish' => now()->subDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $draftId = DB::table('berita')->insertGetId($baseArticle + [
            'judul_berita' => 'Berita revisi untuk draft',
        ], 'id_berita');
        $submitId = DB::table('berita')->insertGetId($baseArticle + [
            'judul_berita' => 'Berita revisi untuk diajukan',
        ], 'id_berita');
        $form = [
            'source_type' => 'new',
            'activity_name' => 'Pameran teknologi',
            'category' => 'Info Akademik',
            'content' => '<p>Isi berita setelah revisi.</p>',
        ];

        $this->actingAs($student)
            ->put(route('pengajuan.berita.update', $draftId), $form + [
                'intent' => 'draft',
                'title' => 'Draft hasil revisi',
            ])
            ->assertRedirect(route('pengajuan.berita.show', $draftId));

        $this->assertDatabaseHas('berita', [
            'id_berita' => $draftId,
            'status' => 'draft',
            'judul_berita' => 'Draft hasil revisi',
        ]);

        $this->put(route('pengajuan.berita.update', $submitId), $form + [
            'intent' => 'submit',
            'title' => 'Berita revisi diajukan ulang',
        ])->assertRedirect(route('pengajuan.berita.show', $submitId));

        $this->assertDatabaseHas('berita', [
            'id_berita' => $submitId,
            'status' => 'diajukan',
            'judul_berita' => 'Berita revisi diajukan ulang',
            'tanggal_publish' => null,
            'catatan_revisi' => null,
        ]);

        $this->getJson('/api/v1/berita?per_page=100')
            ->assertOk()
            ->assertJsonMissing(['id_berita' => $submitId]);
        $this->getJson('/api/v1/berita/'.$submitId)->assertNotFound();

        auth()->logout();
        $this->getJson('/api/v1/berita?per_page=100')
            ->assertOk()
            ->assertJsonMissing(['id_berita' => $submitId]);
        $this->getJson('/api/v1/berita/'.$submitId)->assertNotFound();

        DB::table('roles')->updateOrInsert(
            ['id_role' => 1],
            ['nama_role' => 'admin']
        );
        $admin = User::create([
            'id_role' => 1,
            'email' => 'news-reviewer@test.local',
            'password' => 'password',
            'status' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/berita?per_page=100')
            ->assertOk()
            ->assertJsonFragment([
                'id_berita' => $submitId,
                'status' => 'diajukan',
            ]);
        $this->getJson('/api/v1/berita/'.$submitId)
            ->assertOk()
            ->assertJsonPath('data.status', 'diajukan');
    }

    public function test_news_api_hides_another_students_article(): void
    {
        $this->category();
        $owner = $this->student('news-owner@test.local');
        $otherStudent = $this->student('news-other@test.local');
        $id = DB::table('berita')->insertGetId([
            'id_user' => $owner->getKey(),
            'judul_berita' => 'Artikel privat',
            'isi_berita' => '<p>Konten privat</p>',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_berita');

        $this->actingAs($otherStudent, 'sanctum')
            ->getJson('/api/v1/mahasiswa/berita/'.$id)
            ->assertNotFound();
    }

    public function test_student_can_submit_a_news_article_with_a_cover_uploaded_through_the_api(): void
    {
        Storage::fake('public');
        $student = $this->student('news-submit@test.local');
        $this->category();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');

        $this->actingAs($student)
            ->post(route('pengajuan.berita.store'), [
                'intent' => 'submit',
                'source_type' => 'new',
                'activity_name' => 'Seminar teknologi',
                'category' => 'Info Akademik',
                'title' => 'Berita diajukan',
                'content' => '<p>Isi berita untuk diajukan.</p>',
                'cover' => UploadedFile::fake()->createWithContent('sampul.png', $png),
            ])
            ->assertRedirect();

        $article = DB::table('berita')->where('id_user', $student->getKey())->first();
        $this->assertSame('diajukan', $article->status);
        $this->assertNull($article->sampul);
        $this->assertSame($png, $article->sampul_data);
    }

    public function test_student_can_replace_a_news_cover_through_the_api(): void
    {
        Storage::fake('public');
        $student = $this->student('news-cover@test.local');
        $this->category();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        $form = [
            'intent' => 'draft',
            'source_type' => 'new',
            'activity_name' => 'Seminar teknologi',
            'category' => 'Info Akademik',
            'title' => 'Berita draft',
            'content' => '<p>Isi berita draft.</p>',
        ];

        $this->actingAs($student)
            ->post(route('pengajuan.berita.store'), $form + [
                'cover' => UploadedFile::fake()->createWithContent('awal.png', $png),
            ])
            ->assertRedirect();
        $article = DB::table('berita')->where('id_user', $student->getKey())->first();
        $oldCover = $article->sampul_data;
        $newPng = $png."\0";

        $this->put(route('pengajuan.berita.update', $article->id_berita), $form + [
            'cover' => UploadedFile::fake()->createWithContent('pengganti.png', $newPng),
        ])->assertRedirect();

        $updated = DB::table('berita')->where('id_berita', $article->id_berita)->first();
        $this->assertNull($updated->sampul);
        $newCover = $updated->sampul_data;
        $this->assertNotSame($oldCover, $newCover);
        $this->assertSame($newPng, $newCover);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
