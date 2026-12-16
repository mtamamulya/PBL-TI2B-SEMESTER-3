<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kurikulum', function (Blueprint $table) {
            $table->unique(['id_prodi', 'id_kurikulum'], 'kurikulum_prodi_pair');
        });
        Schema::create('kurikulum_angkatan', function (Blueprint $table) {
            $table->id('id_kurikulum_angkatan');
            $table->foreignId('id_prodi');
            $table->foreignId('id_kurikulum');
            $table->unsignedSmallInteger('angkatan');
            $table->timestamps();
            $table->unique(['id_prodi', 'angkatan']);
            $table->foreign(['id_prodi', 'id_kurikulum'], 'ka_kurikulum_fk')
                ->references(['id_prodi', 'id_kurikulum'])->on('kurikulum')->restrictOnDelete();
        });

        $this->petakanDataLama();
    }

    public function petakanDataLama(): void
    {
        DB::transaction(function () {
            $prodi = DB::table('prodi')->orderBy('id_prodi')->pluck('id_prodi');
            foreach ($prodi as $id) {
                // Tanpa penempatan kelas, mahasiswa hanya dapat dipetakan jika prodi tunggal.
                $tahun = DB::table('mahasiswa as m')->whereBetween('m.tahun_masuk', [2000, 2100]);
                if ($prodi->count() > 1) {
                    $tahun->join('enrollment_mahasiswa_tingkat_kelas as em', 'em.id_mahasiswa', '=', 'm.id_mahasiswa')
                        ->join('enrollment_tingkat_kelas as ek', 'ek.id_enrollment_tingkat_kelas', '=', 'em.id_enrollment_tingkat_kelas')
                        ->where('ek.id_prodi', $id);
                }
                $kurikulum = DB::table('kurikulum')->where('id_prodi', $id)->whereNotNull('tahun_terbit')
                    ->orderByDesc('tahun_terbit')->orderByDesc('id_kurikulum')->get();
                $rows = [];
                foreach ($tahun->distinct()->pluck('m.tahun_masuk') as $angkatan) {
                    $lama = $kurikulum->firstWhere('tahun_terbit', '<=', (int) $angkatan);
                    if ($lama) {
                        $rows[] = [
                            'id_prodi' => $id, 'id_kurikulum' => $lama->id_kurikulum, 'angkatan' => (int) $angkatan,
                            'created_at' => now(), 'updated_at' => now(),
                        ];
                    }
                }
                if ($rows) {
                    DB::table('kurikulum')->whereIn('id_kurikulum', array_unique(array_column($rows, 'id_kurikulum')))
                        ->where('status', false)->update(['status' => true, 'updated_at' => now()]);
                    DB::table('kurikulum_angkatan')->insert($rows);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kurikulum_angkatan');

        // InnoDB dapat mengganti indeks otomatis FK prodi dengan indeks gabungan.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            && ! Schema::hasIndex('kurikulum', ['id_prodi'])) {
            Schema::table('kurikulum', fn (Blueprint $table) => $table->index('id_prodi'));
        }

        Schema::table('kurikulum', fn (Blueprint $table) => $table->dropUnique('kurikulum_prodi_pair'));
    }
};
