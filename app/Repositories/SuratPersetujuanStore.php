<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Metadata surat per pengajuan, dengan dukungan arsip JSON lama. */
class SuratPersetujuanStore
{
    private const FILE = 'admin/surat-persetujuan.json';

    public function find(string $id): ?array
    {
        $snapshot = Storage::disk('local')->json("surat/persetujuan/{$id}.json");

        return $snapshot ?? $this->all()[$id] ?? null;
    }

    public function tandatangani(string $id, User $kaprodi): void
    {
        $path = app(TandaTanganStore::class)->salinKeSurat((string) $kaprodi->getKey(), $id);
        if (! $path) {
            throw ValidationException::withMessages(['tanda_tangan' => 'Unggah tanda tangan kaprodi terlebih dahulu.']);
        }

        $data = [
            'tanda_tangan_path' => $path,
            'ditandatangani_pada' => now()->toIso8601String(),
            'kaprodi' => ['nama' => $kaprodi->dosen?->nama ?? 'Kaprodi', 'nip' => $kaprodi->dosen?->nip ?? '-'],
        ];
        $disk = Storage::disk('local');
        if (! $disk->put("surat/persetujuan/{$id}.json", json_encode($data, JSON_THROW_ON_ERROR))) {
            $disk->delete($path);
            throw new \RuntimeException('Snapshot surat gagal disimpan.');
        }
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
