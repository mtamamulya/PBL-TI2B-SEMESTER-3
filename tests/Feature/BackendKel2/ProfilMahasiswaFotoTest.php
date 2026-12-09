<?php

namespace Tests\Feature\BackendKel2;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilMahasiswaFotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_photo_is_persisted_and_used_in_student_profile_and_header(): void
    {
        Storage::fake('public');
        DB::table('roles')->insert([
            'id_role' => 4,
            'nama_role' => 'mahasiswa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $idUser = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'student-photo@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('mahasiswa')->insert([
            'id_user' => $idUser,
            'nim' => '202443325115',
            'nama' => 'Mahasiswa Foto',
            'tahun_masuk' => 2024,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $student = User::findOrFail($idUser);

        $upload = $this->actingAs($student)->postJson(route('mahasiswa.profil.foto'), [
            'foto' => UploadedFile::fake()->createWithContent(
                'foto-profil.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l3sAAAAASUVORK5CYII=')
            ),
        ]);

        $upload->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.foto_profil', route('mahasiswa.profil.foto.show'));

        $path = $student->fresh()->foto_profil;
        $this->assertIsString($path);
        $this->assertStringStartsWith('foto-profil/', $path);
        Storage::disk('public')->assertExists($path);

        $this->get(route('mahasiswa.profil.foto.show'))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->get(route('mahasiswa.profil'))
            ->assertOk()
            ->assertSee(route('mahasiswa.profil.foto.show'));

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee('src="'.route('mahasiswa.profil.foto.show').'"', false)
            ->assertDontSee('global-avatar-sync')
            ->assertDontSee('user_avatar_base64');
    }
}
