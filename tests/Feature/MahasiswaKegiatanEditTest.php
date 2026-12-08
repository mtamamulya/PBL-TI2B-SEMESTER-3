<?php

namespace Tests\Feature;

use App\Models\IsianKategori;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MahasiswaKegiatanEditTest extends TestCase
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

    private function activity(User $user): array
    {
        $kind = DB::table('jenis_kegiatan')
            ->where('nama_jenis_kegiatan', 'Kegiatan Mahasiswa')
            ->value('id_jenis_kegiatan');
        $category = Kategori::create([
            'id_jenis_kegiatan' => $kind,
            'nama_kategori' => 'Lomba',
        ]);
        $field = IsianKategori::create([
            'id_kategori' => $category->getKey(),
            'input' => 'penyelenggara',
            'jenis_input' => 'teks',
            'aturan' => 'NULL',
            'jumlah_isian' => 1,
        ]);
        $activity = Kegiatan::create([
            'id_kategori' => $category->getKey(),
            'id_user' => $user->getKey(),
            'nama_kegiatan' => 'Kegiatan sebelum diedit',
        ]);
        $activity->detail()->create([
            'id_isian_kategori' => $field->getKey(),
            'isian' => 'Penyelenggara lama',
        ]);

        return [$activity, $field];
    }

    public function test_student_can_edit_an_owned_activity_without_a_review_timeline(): void
    {
        $this->withoutVite();
        $student = $this->student('owner@test.local');
        [$activity, $field] = $this->activity($student);

        $this->actingAs($student)
            ->get(route('kegiatan.edit', $activity->getKey()))
            ->assertOk()
            ->assertSee('Kegiatan sebelum diedit');

        $this->put(route('kegiatan.update', $activity->getKey()), [
            'id_kategori' => $activity->id_kategori,
            'title' => 'Kegiatan setelah diedit',
            'participation' => 'Individu',
            'detail' => [$field->getKey() => 'Penyelenggara baru'],
        ])->assertRedirect(route('kegiatan.index'));

        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $activity->getKey(),
            'id_user' => $student->getKey(),
            'nama_kegiatan' => 'Kegiatan setelah diedit',
        ]);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $activity->getKey(),
            'id_isian_kategori' => $field->getKey(),
            'isian' => 'Penyelenggara baru',
        ]);
    }

    public function test_student_cannot_edit_another_students_activity(): void
    {
        $owner = $this->student('owner@test.local');
        [$activity] = $this->activity($owner);
        $otherStudent = $this->student('other@test.local');

        $this->actingAs($otherStudent)
            ->get(route('kegiatan.edit', $activity->getKey()))
            ->assertNotFound();
    }
}
