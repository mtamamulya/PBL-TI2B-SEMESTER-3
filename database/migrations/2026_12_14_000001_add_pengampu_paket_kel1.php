<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket_pengajaran', function (Blueprint $t) {
            $t->foreignId('id_dosen_utama')->nullable()->constrained('dosen', 'id_dosen');
        });
        Schema::table('enrollment_kelas_mata_kuliah', function (Blueprint $t) {
            // Penugasan sebelum migrasi tetap merupakan pilihan per kelas.
            $t->boolean('ikuti_paket')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_kelas_mata_kuliah', fn (Blueprint $t) => $t->dropColumn('ikuti_paket'));
        Schema::table('paket_pengajaran', fn (Blueprint $t) => $t->dropConstrainedForeignId('id_dosen_utama'));
    }
};
