<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_pengajaran', function (Blueprint $t) {
            $t->id('id_paket');
            $t->foreignId('id_enrollment_mk')->constrained('enrollment_mata_kuliah', 'id_enrollment_mk');
            $t->unsignedSmallInteger('angkatan');
            $t->unsignedSmallInteger('jumlah_pertemuan');
            $t->boolean('aktif')->nullable()->default(true);
            $t->softDeletes();
            $t->timestamps();
            $t->unique(['id_enrollment_mk', 'angkatan', 'aktif'], 'paket_aktif_unique');
        });
        Schema::table('enrollment_kelas_mata_kuliah', function (Blueprint $t) {
            $t->foreignId('id_paket')->nullable()->constrained('paket_pengajaran', 'id_paket');
            $t->boolean('aktif')->nullable()->default(true);
            $t->softDeletes();
            $t->unique(['id_enrollment_tingkat_kelas', 'id_enrollment_mk', 'aktif'], 'ekmk_aktif_unique');
        });
        Schema::table('enrollment_kelas_mata_kuliah', fn (Blueprint $t) => $t->dropUnique('ekmk_tingkat_kelas_mk_unique'));
    }

    public function down(): void
    {
        // Pulihkan batasan lama lebih dahulu. Jika arsip berulang, rollback berhenti tanpa menghapus riwayat.
        Schema::table('enrollment_kelas_mata_kuliah', fn (Blueprint $t) => $t->unique(['id_enrollment_tingkat_kelas', 'id_enrollment_mk'], 'ekmk_tingkat_kelas_mk_unique'));
        Schema::table('enrollment_kelas_mata_kuliah', function (Blueprint $t) {
            $t->dropUnique('ekmk_aktif_unique');
            $t->dropConstrainedForeignId('id_paket');
            $t->dropColumn(['aktif', 'deleted_at']);
        });
        Schema::dropIfExists('paket_pengajaran');
    }
};
