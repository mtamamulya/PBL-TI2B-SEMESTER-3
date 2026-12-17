<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengganti_pengajaran', function (Blueprint $t) {
            $t->id('id_pengganti');
            $t->foreignId('id_penugasan')->constrained('enrollment_kelas_mata_kuliah', 'id_enrollment_kelas_mk');
            $t->foreignId('id_dosen')->constrained('dosen', 'id_dosen');
            $t->unsignedSmallInteger('pertemuan_mulai');
            $t->unsignedSmallInteger('pertemuan_sampai');
            $t->softDeletes();
            $t->timestamps();

            $t->index(['id_penugasan', 'deleted_at'], 'pengganti_penugasan_aktif_idx');
            $t->index(['id_dosen', 'deleted_at'], 'pengganti_dosen_aktif_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengganti_pengajaran');
    }
};
