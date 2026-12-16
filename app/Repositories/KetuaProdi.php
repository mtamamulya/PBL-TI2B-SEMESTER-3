<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KetuaProdi
{
    public static function profil(bool $kunci = false): ?object
    {
        $query = DB::table('prodi')->orderBy('id_prodi');

        return ($kunci ? $query->lockForUpdate() : $query)->first();
    }

    public static function identitas(bool $kunci = false): ?array
    {
        $profil = self::profil($kunci);
        if (blank($profil?->nama_kaprodi) || blank($profil?->nip_kaprodi)) {
            return null;
        }

        return ['nama' => $profil->nama_kaprodi, 'nip' => $profil->nip_kaprodi];
    }

    public static function simpan(array $data): bool
    {
        return DB::transaction(function () use ($data) {
            $profil = self::profil(true);
            if (! $profil) {
                throw ValidationException::withMessages(['nama_kaprodi' => 'Simpan identitas program studi terlebih dahulu.']);
            }

            // Spasi hanya untuk tampilan. Pengisian pertama mempertahankan tanda tangan yang ada.
            $lama = str_replace(' ', '', (string) $profil->nip_kaprodi);
            $ganti = $lama !== '' && $lama !== str_replace(' ', '', $data['nip_kaprodi']);
            DB::table('prodi')->where('id_prodi', $profil->id_prodi)->update($data + ['updated_at' => now()]);

            if ($ganti) {
                User::whereHas('role', fn ($q) => $q->where('nama_role', 'kaprodi'))
                    ->whereNotNull('tanda_tangan_path')->update(['tanda_tangan_path' => null]);
            }

            return $ganti;
        });
    }
}
