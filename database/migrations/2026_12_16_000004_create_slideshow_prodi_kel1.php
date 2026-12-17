<?php

use App\BackendKel1\ProfilProdi\SlideshowProdi;
use App\Repositories\KetuaProdi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slideshow_prodi', function (Blueprint $table) {
            $table->id('id_slideshow');
            $table->foreignId('id_prodi')->constrained('prodi', 'id_prodi')->cascadeOnDelete();
            $table->string('judul', 100);
            $table->string('keterangan', 300);
            $table->string('nama_file');
            $table->string('mime_type', 40);
            $table->unsignedInteger('urutan');
            $table->boolean('aktif');
            $table->timestamps();
        });

        Schema::create('slideshow_prodi_foto', function (Blueprint $table) {
            $table->foreignId('id_slideshow')->constrained('slideshow_prodi', 'id_slideshow')->cascadeOnDelete();
            $table->unsignedSmallInteger('bagian');
            $table->binary('isi');
            $table->primary(['id_slideshow', 'bagian']);
        });
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE slideshow_prodi_foto MODIFY isi MEDIUMBLOB NOT NULL');
        }
        DB::transaction(function () {
            if ($prodi = KetuaProdi::profil(true)) {
                SlideshowProdi::isiAwal($prodi);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slideshow_prodi_foto');
        Schema::dropIfExists('slideshow_prodi');
    }
};
