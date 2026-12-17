<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_mahasiswa', function (Blueprint $table) {
            $table->id('id_notifikasi_mahasiswa');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('jenis', 32);
            $table->string('sumber', 32);
            $table->unsignedBigInteger('id_sumber');
            $table->string('aksi', 32);
            $table->string('judul');
            $table->text('pesan');
            $table->string('tautan', 500)->nullable();
            $table->timestamps();
            $table->index(['id_user', 'created_at']);
            $table->index(['id_user', 'sumber', 'id_sumber']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_mahasiswa');
    }
};
