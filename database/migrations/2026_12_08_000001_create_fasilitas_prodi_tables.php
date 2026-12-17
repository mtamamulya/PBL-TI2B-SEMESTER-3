<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fasilitas_prodi', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan');
            $table->boolean('tampil')->default(false);
            $table->unsignedBigInteger('foto_utama_id')->nullable();
            $table->timestamps();
            $table->index(['tampil', 'urutan', 'id']);
        });

        Schema::create('foto_fasilitas_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fasilitas_id')->constrained('fasilitas_prodi');
            $table->string('sumber', 2048);
            $table->boolean('eksternal')->default(false);
        });

        DB::transaction(function () {
            foreach (config('fasilitas.daftar', []) as $index => $item) {
                $fasilitas = DB::table('fasilitas_prodi')->insertGetId([
                    'nama' => $item['nama'],
                    'deskripsi' => $item['deskripsi'],
                    'urutan' => $index + 1,
                    'tampil' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $foto = DB::table('foto_fasilitas_prodi')->insertGetId([
                    'fasilitas_id' => $fasilitas,
                    'sumber' => $item['foto'],
                    'eksternal' => true,
                ]);
                DB::table('fasilitas_prodi')->where('id', $fasilitas)->update(['foto_utama_id' => $foto]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_fasilitas_prodi');
        Schema::dropIfExists('fasilitas_prodi');
    }
};
