<?php

namespace Database\Seeders;

use App\Models\JenisKegiatan;
use App\Models\Kategori;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriPrestasiDosenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $jenis = JenisKegiatan::firstOrCreate(['nama_jenis_kegiatan' => 'Kegiatan Dosen']);
            $jenis->newQuery()->whereKey($jenis->getKey())->lockForUpdate()->firstOrFail();

            Kategori::firstOrCreate([
                'id_jenis_kegiatan' => $jenis->getKey(),
                'nama_kategori' => 'Prestasi',
                'kebutuhan' => 'kegiatan',
            ]);
        });
    }
}
