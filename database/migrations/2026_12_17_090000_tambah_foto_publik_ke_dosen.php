<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database dipakai bersama; pengecekan ini mencegah error kalau temanmu menjalankan migrate setelah kolomnya ada.
        if (! Schema::hasColumn('dosen', 'foto_publik')) {
            Schema::table('dosen', function (Blueprint $table) {
                $table->string('foto_publik')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('dosen', 'foto_publik')) {
            Schema::table('dosen', function (Blueprint $table) {
                $table->dropColumn('foto_publik');
            });
        }
    }
};
