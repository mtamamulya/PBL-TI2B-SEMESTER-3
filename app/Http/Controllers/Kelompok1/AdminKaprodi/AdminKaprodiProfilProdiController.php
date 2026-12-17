<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\BackendKel1\ProfilProdi\SlideshowProdi;
use App\Http\Controllers\Controller;
use App\Models\FasilitasProdi;
use App\Repositories\KetuaProdi;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use App\Support\ProfilProdi;
use App\Support\ProfilProdiLanding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/**
 * Halaman Profil Prodi (admin mengelola, kaprodi melihat).
 * Data lewat REST API /api/v1/prodi/profil (app/BackendKel1/ProfilProdi).
 *
 * MODE DUMMY (hanya untuk pengembangan tanpa API): PROFIL_DUMMY=true di .env.
 * Data dummy disimpan di session. Bawaannya mati; tidak pernah aktif saat tes.
 */
class AdminKaprodiProfilProdiController extends Controller
{
    use PanggilApiWeb;

    private const SESSION = 'profil_prodi_dummy';

    public function index(Request $request)
    {
        [$prefix, $layout] = $this->peran($request);
        $profil = $this->ambil($request);
        $dummy = ProfilProdi::modeDummy();
        $fasilitasProdi = Schema::hasTable('fasilitas_prodi')
            ? FasilitasProdi::with('foto')->orderBy('urutan')->orderBy('id')->get()
            : null;

        $ketua = $dummy ? [] : ($this->apiGet('/prodi/profil/ketua')['data'] ?? []);

        $slides = ! $dummy && Schema::hasTable('slideshow_prodi') && KetuaProdi::profil()
            ? SlideshowProdi::daftar(true) : null;

        return view('admin.profil-prodi', compact('ketua', 'profil', 'prefix', 'layout', 'dummy', 'fasilitasProdi', 'slides'));
    }

    public function simpanKetua(Request $request): JsonResponse
    {
        abort_if(ProfilProdi::modeDummy(), 422, 'Data Ketua Prodi tidak dapat diubah di mode dummy.');
        $hasil = $this->apiPut('/prodi/profil/ketua', $request->only('nama_kaprodi', 'nip_kaprodi'));

        return response()->json($hasil);
    }

    public function update(Request $request): JsonResponse
    {
        $input = ProfilProdi::bersihkan($request->all());
        $data = Validator::make($input, ProfilProdi::aturan(), ProfilProdi::pesan())->validate();

        if (ProfilProdi::modeDummy()) {
            $baru = array_merge($this->ambil($request), $data);
            $request->session()->put(self::SESSION, $baru);

            return response()->json(['ok' => true, 'data' => $baru]);
        }

        try {
            $hasil = ApiClient::pengguna()->put('/prodi/profil', $data);
        } catch (ApiException $e) {
            return $this->responGagalApi($e);
        }

        Cache::forget(ProfilProdiLanding::CACHE_KEY);
        Cache::forget(ProfilProdiLanding::CACHE_GAGAL);

        return response()->json(['ok' => true, 'data' => $this->lengkapi($hasil['data'] ?? [])]);
    }

    public function unggahLogo(Request $request): JsonResponse
    {
        if (ProfilProdi::modeDummy()) {
            return response()->json(['message' => 'Unggah logo tidak tersedia di mode dummy.'], 422);
        }

        $data = Validator::make($request->all(), [
            'jenis' => ['required', 'in:utama,footer'],
            'file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'jenis.required' => 'Jenis logo wajib dipilih.',
            'jenis.in' => 'Jenis logo harus utama atau footer.',
            'file.required' => 'Berkas logo wajib dipilih.',
            'file.file' => 'Berkas logo tidak valid.',
            'file.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WEBP.',
            'file.max' => 'Ukuran logo maksimal 2 MB.',
        ])->validate();

        try {
            $hasil = ApiClient::pengguna()->post(
                '/prodi/profil/logo',
                ['jenis' => $data['jenis']],
                ['file' => $request->file('file')]
            );
        } catch (ApiException $e) {
            return $this->responGagalApi($e);
        }

        Cache::forget(ProfilProdiLanding::CACHE_KEY);
        Cache::forget(ProfilProdiLanding::CACHE_GAGAL);

        return response()->json(['ok' => true, 'data' => $this->lengkapi($hasil['data'] ?? [])]);
    }

    public function hapusLogo(string $jenis): JsonResponse
    {
        if (ProfilProdi::modeDummy()) {
            return response()->json(['message' => 'Unggah logo tidak tersedia di mode dummy.'], 422);
        }

        if (! in_array($jenis, ['utama', 'footer'], true)) {
            abort(404);
        }

        try {
            $hasil = ApiClient::pengguna()->delete("/prodi/profil/logo/{$jenis}");
        } catch (ApiException $e) {
            return $this->responGagalApi($e);
        }

        Cache::forget(ProfilProdiLanding::CACHE_KEY);
        Cache::forget(ProfilProdiLanding::CACHE_GAGAL);

        return response()->json(['ok' => true, 'data' => $this->lengkapi($hasil['data'] ?? [])]);
    }

    /** @return array<string, mixed> data sesuai kontrak (semua kunci selalu ada) */
    private function ambil(Request $request): array
    {
        if (ProfilProdi::modeDummy()) {
            return array_merge(ProfilProdi::bawaan(), (array) $request->session()->get(self::SESSION, []));
        }

        $hasil = ApiClient::publik()->get('/prodi/profil');

        return $this->lengkapi($hasil['data'] ?? []);
    }

    /** Pastikan semua kunci kontrak ada (kosong, bukan data contoh). */
    private function lengkapi(array $data): array
    {
        $kosong = array_fill_keys(ProfilProdi::KUNCI, null);
        $kosong['misi'] = $kosong['tujuan'] = $kosong['profil_lulusan'] = [];

        return array_merge($kosong, $data);
    }

    private function responGagalApi(ApiException $e): JsonResponse
    {
        $status = method_exists($e, 'getStatusCode')
            ? $e->getStatusCode()
            : ($e->status ?? ($e->getCode() ?: 422));

        if ($status < 400 || $status > 599) {
            $status = 422;
        }

        return response()->json(['message' => $e->getMessage()], $status);
    }

    /** @return array{0:string,1:string} */
    private function peran(Request $request): array
    {
        $kaprodi = $request->routeIs('kaprodi.*');

        return [$kaprodi ? 'kaprodi' : 'admin', $kaprodi ? 'layouts.kaprodi' : 'layouts.admin'];
    }
}
