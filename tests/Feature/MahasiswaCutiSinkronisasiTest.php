<?php

namespace Tests\Feature;

use App\Models\EnrollmentMataKuliah;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\TahunAkademik;
use App\Models\Tingkat;
use App\Models\User;
use App\Repositories\PenempatanKelasMahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MahasiswaCutiSinkronisasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_cuti_kembali_aktif_masuk_tingkat_dan_paket_sesuai_semester_aktual(): void
    {
        Role::firstOrCreate(['nama_role' => 'admin']);
        Role::firstOrCreate(['nama_role' => 'kaprodi']);
        Role::firstOrCreate(['nama_role' => 'dosen']);
        DB::table('roles')->where('nama_role', 'mahasiswa')->where('id_role', '!=', 4)->delete();
        DB::table('roles')->updateOrInsert(
            ['id_role' => 4],
            ['nama_role' => 'mahasiswa', 'created_at' => now(), 'updated_at' => now()]
        );

        $prodi = Prodi::create(['kode_prodi' => 'TRK', 'nama_prodi' => 'Teknologi Rekayasa Komputer', 'jenjang' => 'D4']);
        Kelas::create(['jenis_kelas' => 'A', 'keterangan' => 'Kelas A']);
        Kelas::create(['jenis_kelas' => 'B', 'keterangan' => 'Kelas B']);
        Kelas::create(['jenis_kelas' => 'C', 'keterangan' => 'Kelas C']);
        Tingkat::create(['tingkat' => 1, 'keterangan' => 'Tingkat 1']);
        Tingkat::create(['tingkat' => 2, 'keterangan' => 'Tingkat 2']);
        Tingkat::create(['tingkat' => 3, 'keterangan' => 'Tingkat 3']);
        Tingkat::create(['tingkat' => 4, 'keterangan' => 'Tingkat 4']);

        $taGanjil25 = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2025/2026', 'status' => false]);
        $taGenap25 = TahunAkademik::create(['tahun_akademik' => 'Genap 2025/2026', 'status' => false]);
        $taGanjil26 = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2026/2027', 'status' => false]);
        $taGenap26 = TahunAkademik::create(['tahun_akademik' => 'Genap 2026/2027', 'status' => false]);
        $taGanjil27 = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2027/2028', 'status' => true]);

        $userMhs = User::factory()->create([
            'email' => 'cuti@mhs.polines.ac.id',
            'id_role' => 4,
            'status' => true,
        ]);

        $mhs = Mahasiswa::create([
            'id_user' => $userMhs->id_user,
            'nim' => '4.33.25.1.01',
            'nama' => 'Mahasiswa Cuti',
            'tahun_masuk' => 2025,
            'status_mahasiswa' => 'Aktif',
        ]);

        $penempatan = app(PenempatanKelasMahasiswa::class);

        // 1. Tahun 2025/2026: Aktif menempuh Tingkat 1 (Semester 1 & 2)
        $this->assertSame('dibuat', $penempatan->tempatkan($mhs, $taGanjil25));
        $this->assertSame('dibuat', $penempatan->tempatkan($mhs, $taGenap25));

        // 2. Tahun 2026/2027: Cuti -> dilewati saat sinkronisasi rombel
        $mhs->update(['status_mahasiswa' => 'Cuti']);
        $userMhs->update(['status' => false]);

        $ringkasan26 = $penempatan->buatUntukSemester($taGanjil26->id_tahun_akademik);
        $this->assertSame(0, $ringkasan26['dibuat']);
        $this->assertNull($penempatan->kelasSaatIni($mhs->id_mahasiswa, $taGanjil26));

        // 3. Tahun 2027/2028: Cuti Masuk -> kembali Aktif, harus masuk Tingkat 2 (bukan Tingkat 3)
        $mhs->update(['status_mahasiswa' => 'Aktif']);
        $userMhs->update(['status' => true]);

        $ringkasan27 = $penempatan->buatUntukSemester($taGanjil27->id_tahun_akademik);
        $this->assertSame(1, $ringkasan27['dibuat']);

        $kelas27 = $penempatan->kelasSaatIni($mhs->id_mahasiswa, $taGanjil27);
        $this->assertSame(2, $kelas27['tingkat']);
        $this->assertSame('TI-2B', $kelas27['label']);
        $this->assertSame('4.33.25.1.01', $mhs->fresh()->nim);
        $this->assertSame(2025, (int) $mhs->fresh()->tahun_masuk);

        // 4. Paket mata kuliah yang tampil adalah paket Tingkat 2 (kohort 2026 pada 2027/2028)
        $idKurikulum = DB::table('kurikulum')->insertGetId([
            'id_prodi' => $prodi->id_prodi,
            'nama_kurikulum' => 'K2024',
            'status' => true,
        ], 'id_kurikulum');

        $mkTingkat2 = MataKuliah::create([
            'id_kurikulum' => $idKurikulum,
            'semester' => 3,
            'kode_mk' => 'TRK301',
            'nama_mk' => 'Basis Data Lanjut',
            'sks_teori' => 2,
            'sks_praktik' => 2,
            'jam_teori' => 2,
            'jam_praktek' => 4,
        ]);

        $emk27 = EnrollmentMataKuliah::create([
            'id_mk' => $mkTingkat2->id_mk,
            'id_tahun_akademik' => $taGanjil27->id_tahun_akademik,
        ]);

        DB::table('paket_pengajaran')->insert([
            'id_enrollment_mk' => $emk27->id_enrollment_mk,
            'angkatan' => 2026,
            'jumlah_pertemuan' => 16,
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($userMhs);
        $this->getJson("/api/v1/penetapan-pengajaran/mahasiswa?id_tahun_akademik={$taGanjil27->id_tahun_akademik}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_mk', 'TRK301');

        // 5. Tahun 2029/2030: secara kalender tahun ke-5, tapi baru semester aktif ke-7 -> belum Skripsi/TA
        $taGenap27 = TahunAkademik::create(['tahun_akademik' => 'Genap 2027/2028', 'status' => false]);
        $taGanjil28 = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2028/2029', 'status' => false]);
        $taGenap28 = TahunAkademik::create(['tahun_akademik' => 'Genap 2028/2029', 'status' => false]);
        $taGanjil29 = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2029/2030', 'status' => false]);

        $penempatan->tempatkan($mhs, $taGenap27); // sem 4 (Tingkat 2)
        $penempatan->tempatkan($mhs, $taGanjil28); // sem 5 (Tingkat 3)
        $penempatan->tempatkan($mhs, $taGenap28); // sem 6 (Tingkat 3)

        $hasil29 = $penempatan->tempatkan($mhs, $taGanjil29); // sem 7 (Tingkat 4)
        $this->assertSame('dibuat', $hasil29);
        $this->assertSame('Aktif', $mhs->fresh()->status_mahasiswa);
        $this->assertSame(4, $penempatan->kelasSaatIni($mhs->id_mahasiswa, $taGanjil29)['tingkat']);
    }
}
