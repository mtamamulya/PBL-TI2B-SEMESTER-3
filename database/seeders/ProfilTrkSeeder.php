<?php

namespace Database\Seeders;

use App\Support\ProfilProdiLanding;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProfilTrkSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $prodi = DB::table('prodi')->where('kode_prodi', 'TRK')->lockForUpdate()->firstOrFail();
            $isi = [];
            if (blank($prodi->deskripsi)) {
                $isi['deskripsi'] = 'TRK (Teknologi Rekayasa Komputer) adalah program studi yang mempelajari perangkat keras & lunak komputer dan elektronika. Mengedepankan inovasi dan karakter, kami menumbuhkan generasi pelopor teknologi dan informasi untuk Indonesia Emas 2045.';
            }
            if (blank($prodi->visi)) {
                $isi['visi'] = 'Program Studi Teknologi Rekayasa Komputer Politeknik Negeri Semarang menjadi program studi yang unggul, inovatif, dan berkarakter dalam penerapan Ilmu Pengetahuan dan Teknologi Informatika';
            }
            if (blank($prodi->misi) || json_decode($prodi->misi) === []) {
                $isi['misi'] = json_encode([
                    'Melaksanakan pendidikan tinggi vokasi bidang teknologi informatika yang unggul, inovatif dan berkarakter.',
                    'Melaksanakan dan mengembangkan penelitian terapan dan pengabdian kepada masyarakat dalam bidang teknologi informatika yang relevan dengan kebutuhan industri dan masyarakat.',
                    'Melaksanakan tata kelola program studi melalui perbaikan berkelanjutan.',
                    'Menerapkan budaya akademik yang berkarakter.',
                    'Mengembangkan kerjasama dengan pemangku kepentingan.',
                ], JSON_THROW_ON_ERROR);
            }

            if ($isi) {
                DB::table('prodi')->where('id_prodi', $prodi->id_prodi)->update($isi + ['updated_at' => now()]);
            }
        });

        Cache::forget(ProfilProdiLanding::CACHE_KEY);
        Cache::forget(ProfilProdiLanding::CACHE_GAGAL);
    }
}
