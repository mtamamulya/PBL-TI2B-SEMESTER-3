<?php

namespace App\BackendKel1\KegiatanAdmin;

use App\Models\Kegiatan;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class DokumentasiKegiatanController
{
    private const BATAS = 5;

    private function kegiatan(int $id, bool $kunci = false): Kegiatan
    {
        // Kunci baris induk agar dua unggahan bersamaan tidak melewati batas.
        if ($kunci) {
            DB::table('kegiatan')->where('id_kegiatan', $id)->lockForUpdate()->firstOrFail();
        }

        return KegiatanAdminQuery::dasar()->withoutEagerLoads()->denganTanggal()->findOrFail($id);
    }

    private function tersediaMulai(Kegiatan $k): ?string
    {
        $tanggal = $k->tanggal_selesai ?? $k->tanggal_mulai;

        return $tanggal?->toDateString();
    }

    private function bolehUnggah(Kegiatan $k): bool
    {
        $mulai = $this->tersediaMulai($k);

        return ! $mulai || $mulai <= now(config('app.display_timezone'))->toDateString();
    }

    private function arsip(int $id)
    {
        return DB::table('dokumentasi_kegiatan')->where('id_kegiatan', $id);
    }

    public function index(int $id)
    {
        $k = $this->kegiatan($id);
        $files = $this->arsip($id)->leftJoin('users as u', 'u.id_user', '=', 'dokumentasi_kegiatan.id_user')
            ->orderBy('id_dokumentasi')->get(['id_dokumentasi', 'nama_file', 'tipe_file', 'ukuran_file', 'keterangan',
                'u.email as pengunggah', 'dokumentasi_kegiatan.created_at as waktu']);

        return ApiResponse::ok([
            'berkas' => $files,
            'boleh_unggah' => $this->bolehUnggah($k),
            'tersedia_mulai' => $this->tersediaMulai($k),
            'batas' => self::BATAS,
        ]);
    }

    public function store(Request $request, int $id)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf', 'extensions:jpg,jpeg,png,webp,pdf'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);
        $file = $data['file'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ekstensi = match ($mime) {
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
            default => [],
        };
        if (! in_array(strtolower($file->getClientOriginalExtension()), $ekstensi, true)
            || ($mime !== 'application/pdf' && ! @getimagesize($file->getRealPath()))) {
            throw ValidationException::withMessages(['file' => 'Isi file harus sesuai dengan format foto atau PDF.']);
        }
        $path = null;
        try {
            $fileId = DB::transaction(function () use ($request, $id, $data, $file, $mime, &$path) {
                $k = $this->kegiatan($id, true);
                if (! $this->bolehUnggah($k)) {
                    throw ValidationException::withMessages(['file' => 'Kegiatan belum selesai.']);
                }
                if ($this->arsip($id)->lockForUpdate()->pluck('id_dokumentasi')->count() >= self::BATAS) {
                    throw ValidationException::withMessages(['file' => 'Maksimal 5 file dokumentasi per kegiatan.']);
                }
                $path = $file->store('dokumentasi-kegiatan/'.$id, 'local');
                abort_unless($path, 500, 'File gagal disimpan.');

                return $this->arsip($id)->insertGetId([
                    'id_kegiatan' => $id,
                    'id_user' => $request->user()->getKey(),
                    'nama_file' => $file->getClientOriginalName(),
                    'path_file' => $path,
                    'tipe_file' => $mime,
                    'ukuran_file' => $file->getSize(),
                    'keterangan' => $data['keterangan'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ], 'id_dokumentasi');
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return ApiResponse::ok(['id_dokumentasi' => $fileId], 'Dokumentasi berhasil ditambahkan.', 201);
    }

    public function show(Request $request, int $id, int $file)
    {
        KegiatanAdminQuery::dasar()->withoutEagerLoads()->findOrFail($id, ['id_kegiatan']);
        $row = $this->arsip($id)->where('id_dokumentasi', $file)->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($row->path_file), 404);

        return $disk->response($row->path_file, $row->nama_file, [
            'Content-Type' => $row->tipe_file,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $request->boolean('unduh') ? 'attachment' : 'inline');
    }

    public function destroy(int $id, int $file)
    {
        DB::transaction(function () use ($id, $file) {
            $this->kegiatan($id, true);
            $query = $this->arsip($id)->where('id_dokumentasi', $file);
            $row = $query->lockForUpdate()->firstOrFail();
            $query->delete();
            DB::afterCommit(fn () => Storage::disk('local')->delete($row->path_file));
        });

        return ApiResponse::ok(null, 'Dokumentasi berhasil dihapus.');
    }
}
