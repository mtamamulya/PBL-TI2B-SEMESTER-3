<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tanda_tangan_surat', function (Blueprint $table) {
            $table->foreignId('id_kegiatan')->primary()->constrained('kegiatan', 'id_kegiatan')->cascadeOnDelete();
            $table->json('metadata');
            $table->longText('png_base64');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tanda_tangan_surat');
    }
};
