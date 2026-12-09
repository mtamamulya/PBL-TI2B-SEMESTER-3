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
        Storage::disk('public')->assertExists($article->sampul);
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
        $this->assertNotEmpty($article->sampul);
        Storage::disk('public')->assertExists($article->sampul);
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
        $oldCover = $article->sampul;

        $this->put(route('pengajuan.berita.update', $article->id_berita), $form + [
            'cover' => UploadedFile::fake()->createWithContent('pengganti.png', $png),
        ])->assertRedirect();

        $newCover = DB::table('berita')->where('id_berita', $article->id_berita)->value('sampul');
        $this->assertNotSame($oldCover, $newCover);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertExists($newCover);
    }
}
