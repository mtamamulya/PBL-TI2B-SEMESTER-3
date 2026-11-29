<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_staf_dibaca', function (Blueprint $table) {
            $table->id('id_notifikasi_staf_dibaca');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('kunci', 64);
            $table->dateTime('dibaca_pada');
            $table->unique(['id_user', 'kunci']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_staf_dibaca');
    }
};
