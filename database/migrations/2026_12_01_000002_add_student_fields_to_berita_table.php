<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('berita', function (Blueprint $table) {
            $table->string('sumber_kegiatan', 20)->nullable()->after('id_kegiatan');
            $table->string('kategori_berita', 100)->nullable()->after('id_kategori');
            $table->string('nama_kegiatan_terkait', 255)->nullable()->after('id_kegiatan');
        });
    }

    public function down(): void
    {
        Schema::table('berita', function (Blueprint $table) {
            $table->dropColumn(['sumber_kegiatan', 'kategori_berita', 'nama_kegiatan_terkait']);
        });
    }
};
