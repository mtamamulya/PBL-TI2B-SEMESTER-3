<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ERD final: berita.status enum (publish, draft). UI berita punya lima status.
 * Menambah diajukan, revisi, ditolak. Kode 'publish' dipertahankan (label UI: Dipublikasikan),
 * kode 'revisi' mengikuti BeritaController dan migrasi BE-7.
 * Hanya untuk MySQL/MariaDB (tes di SQLite melewati migrasi ini).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('berita') || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Pastikan kolom mendukung kedua nilai sementara sebelum menyusutkan enum ke 'revisi'
        DB::statement("ALTER TABLE berita MODIFY status ENUM('draft','diajukan','revisi','direvisi','publish','ditolak') NOT NULL DEFAULT 'draft'");
        DB::table('berita')->where('status', 'direvisi')->update(['status' => 'revisi']);
        DB::statement("ALTER TABLE berita MODIFY status ENUM('draft','diajukan','revisi','publish','ditolak') NOT NULL DEFAULT 'draft'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('berita') || ! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::table('berita')->whereIn('status', ['diajukan', 'revisi', 'ditolak'])->update(['status' => 'draft']);
        DB::statement("ALTER TABLE berita MODIFY status ENUM('publish','draft') NOT NULL DEFAULT 'draft'");
    }
};
