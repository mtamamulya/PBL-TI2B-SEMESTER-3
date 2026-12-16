<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profile_photos', function (Blueprint $table) {
            $table->foreignId('id_user')
                ->primary()
                ->constrained('users', 'id_user')
                ->cascadeOnDelete();
            $table->binary('image_data');
            $table->string('mime_type', 30);
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE user_profile_photos MODIFY image_data MEDIUMBLOB NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profile_photos');
    }
};
