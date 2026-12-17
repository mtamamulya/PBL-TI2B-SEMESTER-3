<?php

namespace App\BackendKel1\ProfilProdi;

use App\Http\Controllers\Controller;
use App\Repositories\KetuaProdi;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SlideshowController extends Controller
{
    // Menampilkan semua slide yang tersedia, kecuali yang nonaktif
    public function index(): JsonResponse
    {
        return ApiResponse::ok(SlideshowProdi::daftar());
    }

    // Menampilkan semua slide yang tersedia, termasuk yang nonaktif
    public function staf(): JsonResponse
    {
        return ApiResponse::ok(SlideshowProdi::daftar(true))->header('Cache-Control', 'private, no-store');
    }

    // Menampilkan slide ber-id tertentu
    public function foto(int $id): Response
    {
        return $this->gambar($id, false);
    }

    // Menampilkan slide ber-id tertentu, termasuk yang nonaktif
    public function fotoStaf(int $id): Response
    {
        return $this->gambar($id, true);
    }

    // Mendapatkan gambar/foto dari slide dan menampilkannya ke client
    private function gambar(int $id, bool $staf): Response
    {
        $rows = DB::table('slideshow_prodi as s')
            ->join('slideshow_prodi_foto as f', 's.id_slideshow', '=', 'f.id_slideshow')
            ->where('s.id_prodi', KetuaProdi::profil()?->id_prodi)
            ->where('s.id_slideshow', $id)
            ->when(! $staf, fn ($q) => $q->where('s.aktif', true))
            ->orderBy('f.bagian')->get(['s.mime_type', 'f.isi']);
        abort_if($rows->isEmpty(), 404);

        return response($rows->implode('isi', ''), 200, [
            'Content-Type' => $rows->first()->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Membuat slide berdasarkan isi yang dikirim ke server
    public function store(Request $request): JsonResponse
    {
        return $this->simpan($request, null);
    }

    // Mengubah slide berdasarkan isi yang dikirim ke server
    public function update(Request $request, int $id): JsonResponse
    {
        return $this->simpan($request, $id);
    }

    // Fungsi untuk memeriksa permintaan tambah slide dan menyimpannya di database
    private function simpan(Request $request, ?int $id): JsonResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:100'],
            'keterangan' => ['required', 'string', 'max:300'],
            'aktif' => ['required', 'boolean'],
            'foto' => [$id ? 'sometimes' : 'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.max' => 'Ukuran foto maksimal 10 MB.',
            'foto.mimes' => 'Gunakan foto JPG, PNG atau WebP.',
            'foto.image' => 'Berkas harus berupa gambar.',
        ]);
        $file = $request->file('foto');
        unset($data['foto']);
        if ($file) {
            $data['nama_file'] = mb_substr($file->getClientOriginalName(), 0, 255);
            $data['mime_type'] = $file->getMimeType();
        }

        $hasil = DB::transaction(function () use ($id, $data, $file) {
            [$prodi, $slides] = $this->kunci($id);
            $this->cekAktif($slides->where('aktif', true)->count()
                - (int) ($slides->get($id)?->aktif ?? false) + (int) $data['aktif']);
            $data['updated_at'] = now();
            if ($id === null) {
                $id = DB::table('slideshow_prodi')->insertGetId($data + [
                    'id_prodi' => $prodi, 'urutan' => $slides->count() + 1, 'created_at' => now(),
                ], 'id_slideshow');
            } else {
                DB::table('slideshow_prodi')->where('id_slideshow', $id)->update($data);
            }
            if ($file) {
                DB::table('slideshow_prodi_foto')->where('id_slideshow', $id)->delete();
                SlideshowProdi::simpanFoto($id, $file->getPathname());
            }

            return $id;
        }, 3);

        return ApiResponse::ok(['id' => $hasil], 'Slide berhasil disimpan.', $id ? 200 : 201);
    }

    // Memindahkan urutan slide
    public function geser(Request $request, int $id): JsonResponse
    {
        $arah = $request->validate(['arah' => ['required', 'in:naik,turun']])['arah'];
        DB::transaction(function () use ($id, $arah) {
            [, $slides] = $this->kunci($id);
            $posisi = $slides[$id]->urutan;
            $tujuan = $posisi + ($arah === 'naik' ? -1 : 1);
            $lain = $slides->firstWhere('urutan', $tujuan);
            if (! $lain) {
                throw ValidationException::withMessages(['arah' => 'Slide sudah berada di batas urutan.']);
            }
            DB::table('slideshow_prodi')->where('id_slideshow', $lain->id_slideshow)->update(['urutan' => $posisi, 'updated_at' => now()]);
            DB::table('slideshow_prodi')->where('id_slideshow', $id)->update(['urutan' => $tujuan, 'updated_at' => now()]);
        }, 3);

        return ApiResponse::ok(['id' => $id], 'Urutan slide diperbarui.');
    }

    // Menghapus slide sesuai id yang dikirim
    public function destroy(int $id): JsonResponse
    {
        DB::transaction(function () use ($id) {
            [$prodi, $slides] = $this->kunci($id);
            $this->cekAktif($slides->except($id)->where('aktif', true)->count());
            DB::table('slideshow_prodi')->where('id_slideshow', $id)->delete();
            DB::table('slideshow_prodi')->where('id_prodi', $prodi)
                ->where('urutan', '>', $slides[$id]->urutan)->decrement('urutan');
        }, 3);

        return ApiResponse::ok(null, 'Slide dihapus.');
    }

    // Kunci induk juga saat daftar kosong agar dua admin tidak melampaui batas bersamaan.
    private function kunci(?int $id): array
    {
        $prodi = KetuaProdi::profil(true)?->id_prodi;
        abort_unless($prodi, 422, 'Simpan identitas prodi terlebih dahulu.');
        $slides = DB::table('slideshow_prodi')->where('id_prodi', $prodi)->lockForUpdate()
            ->get(['id_slideshow', 'aktif', 'urutan'])->keyBy('id_slideshow');
        abort_if($id !== null && ! $slides->has($id), 404, 'Slide tidak ditemukan.');

        return [$prodi, $slides];
    }

    // Memeriksa apakah jumlah slide yang aktif melebihi atau kurang dari batas (minimum satu, maksimal lima)
    private function cekAktif(int $jumlah): void
    {
        if ($jumlah < 1 || $jumlah > 5) {
            throw ValidationException::withMessages(['aktif' => $jumlah < 1
                ? 'Minimal satu slide harus tetap aktif.' : 'Maksimal lima slide aktif. Nonaktifkan slide lain dahulu.']);
        }
    }
}
