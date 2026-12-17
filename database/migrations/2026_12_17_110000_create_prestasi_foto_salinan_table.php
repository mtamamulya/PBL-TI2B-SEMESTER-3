<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestasi_foto_salinan', function (Blueprint $table) {
            $table->foreignId('id_bukti_prestasi')->primary()->constrained('bukti_prestasi', 'id_bukti_prestasi')->cascadeOnDelete();
            $table->char('link_hash', 64);
            $table->binary('image_data')->nullable();
            $table->boolean('siap')->default(false);
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->timestamp('coba_lagi_pada')->nullable();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE prestasi_foto_salinan MODIFY image_data MEDIUMBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prestasi_foto_salinan');
    }
};
