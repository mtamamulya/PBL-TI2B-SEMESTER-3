<?php

namespace App\BackendKel1\ProfilProdi;

use App\Http\Controllers\Controller;
use App\Models\FasilitasProdi;
use App\Models\FotoFasilitasProdi;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class FasilitasProdiController extends Controller
{
    public function index()
    {
        $daftar = FasilitasProdi::with('foto')->where('tampil', true)->orderBy('urutan')->orderBy('id')->get();

        return response()->json(['data' => $daftar->map(fn (FasilitasProdi $item) => $this->data($item))]);
    }

    public function tampilkanFoto(Request $request, FotoFasilitasProdi $foto)
    {
        abort_unless($foto->fasilitas->tampil || in_array((int) $request->user()?->id_role, [1, 2], true), 404);
        abort_if($foto->eksternal || ! Storage::disk('local')->exists($foto->sumber), 404);

        return Storage::disk('local')->response($foto->sumber, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $foto = $request->validate(['foto' => ['required', 'array', 'min:1', 'max:10'], 'foto.*' => $this->aturanFoto()])['foto'];
        $item = $this->simpanFoto($foto, fn () => FasilitasProdi::create($data));

        return $this->hasil($request, $item, 'Fasilitas ditambahkan.', 201);
    }

    public function update(Request $request, FasilitasProdi $fasilitas)
    {
        $fasilitas->update($this->validasi($request));

        return $this->hasil($request, $fasilitas, 'Fasilitas diperbarui.');
    }

    public function destroy(Request $request, FasilitasProdi $fasilitas)
    {
        DB::transaction(function () use ($fasilitas) {
            $item = FasilitasProdi::lockForUpdate()->findOrFail($fasilitas->id);
            $berkas = $item->foto()->where('eksternal', false)->pluck('sumber')->unique()->values()->all();
            $item->foto()->delete();
            $item->delete();

            if ($berkas !== []) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($berkas));
            }
        });

        $pesan = 'Fasilitas dan fotonya telah dihapus.';

        if ($request->routeIs('api.*')) {
            return ApiResponse::ok(null, $pesan);
        }

        return redirect()->to(route('admin.prodi.profil').'#fasilitas-prodi')->with('status-fasilitas', $pesan);
    }

    public function tambahFoto(Request $request, FasilitasProdi $fasilitas)
    {
        $foto = $request->validate(['foto' => ['required', 'array', 'min:1', 'max:10'], 'foto.*' => $this->aturanFoto()])['foto'];
        $item = $this->simpanFoto($foto, fn () => FasilitasProdi::lockForUpdate()->findOrFail($fasilitas->id));

        return $this->hasil($request, $item, 'Foto ditambahkan.', 201);
    }

    public function jadikanUtama(Request $request, FasilitasProdi $fasilitas, int $foto)
    {
        $item = DB::transaction(function () use ($fasilitas, $foto) {
            $item = FasilitasProdi::lockForUpdate()->findOrFail($fasilitas->id);
            $item->foto_utama_id = $item->foto()->findOrFail($foto)->id;
            $item->save();

            return $item;
        });

        return $this->hasil($request, $item, 'Foto utama diperbarui.');
    }

    public function hapusFoto(Request $request, FasilitasProdi $fasilitas, int $foto)
    {
        $gambar = DB::transaction(function () use ($fasilitas, $foto) {
            $item = FasilitasProdi::lockForUpdate()->findOrFail($fasilitas->id);
            $gambar = $item->foto()->findOrFail($foto);
            if ($gambar->id === $item->foto_utama_id) {
                throw ValidationException::withMessages(['foto' => 'Pilih foto utama pengganti sebelum menghapus foto ini.']);
            }
            $gambar->delete();

            return $gambar;
        });

        if (! $gambar->eksternal) {
            Storage::disk('local')->delete($gambar->sumber);
        }

        return $this->hasil($request, $fasilitas->refresh(), 'Foto dihapus.');
    }

    private function simpanFoto(array $unggahan, callable $ambilFasilitas): FasilitasProdi
    {
        $paths = [];
        try {
            foreach ($unggahan as $file) {
                $path = $file->store('fasilitas-prodi', 'local');
                abort_if($path === false, 500, 'Foto gagal disimpan.');
                $paths[] = $path;
            }

            return DB::transaction(function () use ($paths, $ambilFasilitas) {
                $item = $ambilFasilitas();
                foreach ($paths as $path) {
                    $foto = $item->foto()->create(['sumber' => $path]);
                    $item->foto_utama_id ??= $foto->id;
                }
                $item->save();

                return $item;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($paths);

            throw $e;
        }
    }

    private function aturanFoto(): array
    {
        return ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'urutan' => ['required', 'integer', 'between:0,999999'],
            'tampil' => ['required', 'boolean'],
        ]);
    }

    private function hasil(Request $request, FasilitasProdi $item, string $pesan, int $status = 200)
    {
        if ($request->routeIs('api.*')) {
            return response()->json(['data' => $this->data($item->load('foto')) + ['tampil' => $item->tampil]], $status);
        }

        return redirect()->to(route('admin.prodi.profil').'#fasilitas-prodi')->with('status-fasilitas', $pesan);
    }

    private function data(FasilitasProdi $item): array
    {
        return [
            'id' => $item->id,
            'nama' => $item->nama,
            'deskripsi' => $item->deskripsi,
            'urutan' => $item->urutan,
            'foto_utama_id' => $item->foto_utama_id,
            'foto' => $item->foto->map(fn (FotoFasilitasProdi $foto) => ['id' => $foto->id, 'url' => $foto->url()]),
        ];
    }
}
