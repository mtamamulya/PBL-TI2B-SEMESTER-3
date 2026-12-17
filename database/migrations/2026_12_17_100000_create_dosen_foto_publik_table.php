<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_foto_publik', function (Blueprint $table) {
            $table->foreignId('id_dosen')->primary()->constrained('dosen', 'id_dosen')->cascadeOnDelete();
            $table->binary('image_data');
            $table->string('mime_type', 30);
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE dosen_foto_publik MODIFY image_data MEDIUMBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_foto_publik');
    }
};
