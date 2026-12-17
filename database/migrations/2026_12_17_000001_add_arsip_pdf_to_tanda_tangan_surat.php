<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tanda_tangan_surat', function (Blueprint $table) {
            $table->longText('pdf_base64')->nullable();
            $table->char('pdf_sha256', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('tanda_tangan_surat')->whereNotNull('pdf_base64')->exists()) {
            throw new RuntimeException('Rollback dibatalkan karena ada arsip surat final.');
        }

        Schema::table('tanda_tangan_surat', function (Blueprint $table) {
            $table->dropColumn(['pdf_base64', 'pdf_sha256']);
        });
    }
};
