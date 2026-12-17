<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('berita') || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE berita MODIFY status ENUM('draft','diajukan','revisi','direvisi','publish','ditolak') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('berita') || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::table('berita')->where('status', 'direvisi')->update(['status' => 'revisi']);
        DB::statement("ALTER TABLE berita MODIFY status ENUM('draft','diajukan','revisi','publish','ditolak') NOT NULL DEFAULT 'draft'");
    }
};
