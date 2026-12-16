<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('berita', function (Blueprint $table) {
            if (! Schema::hasColumn('berita', 'sampul_data')) {
                $table->binary('sampul_data')->nullable();
            }

            if (! Schema::hasColumn('berita', 'sampul_mime')) {
                $table->string('sampul_mime', 100)->nullable();
            }
        });

        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('berita', 'sampul_data')) {
            DB::statement('ALTER TABLE `berita` MODIFY `sampul_data` MEDIUMBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::table('berita', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('berita', 'sampul_data')) {
                $columns[] = 'sampul_data';
            }
            if (Schema::hasColumn('berita', 'sampul_mime')) {
                $columns[] = 'sampul_mime';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
