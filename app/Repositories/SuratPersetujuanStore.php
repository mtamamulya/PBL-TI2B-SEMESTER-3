<?php

namespace App\Repositories;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Metadata surat per pengajuan, dengan dukungan arsip JSON lama. */
class SuratPersetujuanStore
{
    private const FILE = 'admin/surat-persetujuan.json';

    public function find(string $id): ?array
    {
        $row = DB::table('tanda_tangan_surat')->where('id_kegiatan', $id)->first(['metadata', 'png_base64']);
        if ($row) {
            return json_decode($row->metadata, true, flags: JSON_THROW_ON_ERROR) + ['png_base64' => $row->png_base64];
        }

        return $this->arsipLokal($id);
    }

    private function arsipLokal(string $id): ?array
    {
        $snapshot = Storage::disk('local')->json("surat/persetujuan/{$id}.json");

        return $snapshot ?? $this->all()[$id] ?? null;
    }

    public function tandatangani(string $id, User $kaprodi): void
    {
        $ketua = KetuaProdi::identitas(true);
        // Baca ulang setelah mengunci profil agar sesi lama tidak memakai tanda tangan nonaktif.
        $path = User::whereKey($kaprodi->getKey())->lockForUpdate()->value('tanda_tangan_path');
        $png = $path && Storage::disk('local')->exists($path) ? Storage::disk('local')->get($path) : null;
        if (! $png) {
            throw ValidationException::withMessages(['tanda_tangan' => 'Unggah tanda tangan kaprodi terlebih dahulu.']);
        }

        if (! $ketua) {
            throw ValidationException::withMessages(['nama_kaprodi' => 'Minta Admin melengkapi nama dan NIP Ketua Prodi di Profil Prodi sebelum menyetujui surat.']);
        }

        $this->simpan($id, [
            'ditandatangani_pada' => now()->toIso8601String(),
            'kaprodi' => $ketua,
        ], $png);
    }

    private function simpan(string $id, array $metadata, string $png): void
    {
        DB::table('tanda_tangan_surat')->insert([
            'id_kegiatan' => $id,
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'png_base64' => base64_encode($png),
        ]);
    }

    public function gambar(string $id, ?array $snapshot): ?string
    {
        if (isset($snapshot['png_base64'])) {
            return base64_decode($snapshot['png_base64'], true) ?: null;
        }

        $path = $snapshot['tanda_tangan_path'] ?? '';
        if (! is_string($path) || ! preg_match('#^surat/tanda-tangan/'.preg_quote($id, '#').'-[a-zA-Z0-9]+\.png$#D', $path)) {
            return null;
        }

        return Storage::disk('local')->get($path);
    }

    public function imporArsip(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            $kegiatan = Kegiatan::lockForUpdate()->findOrFail($id);
            if (DB::table('tanda_tangan_surat')->where('id_kegiatan', $id)->exists()) {
                return false;
            }
            if (! in_array($kegiatan->statusTerkini?->status, ['diterima', 'selesai'], true)) {
                throw new \DomainException('Surat belum disetujui.');
            }
            $arsip = $this->arsipLokal($id);
            $png = $this->gambar($id, ['tanda_tangan_path' => $arsip['tanda_tangan_path'] ?? null]);
            if (! $png || (@getimagesizefromstring($png)[2] ?? null) !== IMAGETYPE_PNG) {
                throw new \DomainException("Arsip tanda tangan asli untuk pengajuan {$id} tidak ditemukan atau tidak valid di server ini.");
            }
            $waktu = strtotime($arsip['ditandatangani_pada'] ?? '');
            $persetujuan = $kegiatan->timeline()->reorder()->where('status', 'diterima')->latest('tanggal_status')->first();
            if (! $waktu || ! $persetujuan || abs($persetujuan->tanggal_status->timestamp - $waktu) > 60 || empty($arsip['kaprodi']['nama'])) {
                throw new \DomainException('Metadata arsip tidak cocok dengan persetujuan surat di database.');
            }
            $this->simpan($id, [
                'ditandatangani_pada' => $arsip['ditandatangani_pada'],
                'kaprodi' => $arsip['kaprodi'],
            ], $png);

            return true;
        });
    }

    public function delete(string $id): void
    {
        Storage::disk('local')->delete("surat/persetujuan/{$id}.json");
        $rows = $this->all();
        if (isset($rows[$id])) {
            unset($rows[$id]);
            $this->write($rows);
        }
    }

    private function all(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::FILE)) {
            return [];
        }

        return json_decode($disk->get(self::FILE), true) ?: [];
    }

    private function write(array $rows): void
    {
        Storage::disk('local')->put(
            self::FILE,
            json_encode((object) $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }
}
