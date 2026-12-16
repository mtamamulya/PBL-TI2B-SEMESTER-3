<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LAMA = ['kabupaten/kota', 'provinsi', 'nasional', 'internasional'];

    private const BARU = [...self::LAMA, 'internal', 'tidak berlaku'];

    public function up(): void
    {
        $this->ubah(self::LAMA, self::BARU);
    }

    public function down(): void
    {
        if (DB::table('prestasi')->whereNotIn('tingkat_kejuaraan', self::LAMA)->exists()) {
            throw new RuntimeException('Rollback dibatalkan karena tingkat baru masih dipakai prestasi.');
        }

        $this->ubah(self::BARU, self::LAMA);
    }

    private function ubah(array $asal, array $tujuan): void
    {
        if (DB::getDriverName() === 'mysql') {
            // TiDB/MySQL menyimpan ENUM menurut posisi. Jangan menimpa opsi tambahan tim lain.
            $kolom = DB::selectOne("SHOW COLUMNS FROM prestasi LIKE 'tingkat_kejuaraan'");
            $enum = static fn (array $nilai) => "enum('".implode("','", $nilai)."')";
            if ($kolom->Type === $enum($tujuan)) {
                return;
            }
            if ($kolom->Type !== $enum($asal) || $kolom->Null !== 'NO' || $kolom->Default !== null) {
                throw new RuntimeException('Struktur tingkat_kejuaraan berbeda. Periksa skema sebelum migrasi.');
            }
        }

        Schema::table('prestasi', function (Blueprint $table) use ($tujuan) {
            $table->enum('tingkat_kejuaraan', $tujuan)->change();
            if (DB::getDriverName() === 'sqlite') {
                // SQLite membangun ulang tabel. Pertahankan CHECK kedua enum lainnya.
                $table->enum('jenis_prestasi', ['akademik', 'non-akademik'])->change();
                $table->enum('bentuk_partisipasi', ['individu', 'tim'])->change();
            }
        });
    }
};
