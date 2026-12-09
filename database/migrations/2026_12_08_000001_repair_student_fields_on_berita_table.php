<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('berita', 'sumber_kegiatan')) {
            Schema::table('berita', function (Blueprint $table) {
                $table->string('sumber_kegiatan', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('berita', 'kategori_berita')) {
            Schema::table('berita', function (Blueprint $table) {
                $table->string('kategori_berita', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('berita', 'nama_kegiatan_terkait')) {
            Schema::table('berita', function (Blueprint $table) {
                $table->string('nama_kegiatan_terkait', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        // These columns are also defined by an earlier migration, so rollback must preserve them.
    }
};
