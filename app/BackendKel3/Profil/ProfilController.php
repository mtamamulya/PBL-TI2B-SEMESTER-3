<?php

namespace App\BackendKel3\Profil;

use App\BackendKel1\Autentikasi\PemulihanController;
use App\Http\Controllers\Controller;
use App\Models\UserProfilePhoto;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function simpanSandi(Request $request, PemulihanController $pemulihan): JsonResponse
    {
        return DB::transaction(function () use ($request, $pemulihan) {
            $response = $pemulihan->simpanSandiProfilOtp($request);
            if ($response->isSuccessful() && $request->hasSession() && $request->session()->has('api_token')) {
                $request->session()->put('api_token', $response->getData()->data->token);
            }

            return $response;
        });
    }

    /**
     * GET /api/v1/dosen/profil
     * Mengambil profil dosen yang sedang login beserta pangkat terakhir.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $dosen = $user?->dosen;

        if (! $dosen) {
            return ApiResponse::gagal('Data profil dosen tidak ditemukan untuk akun ini.', 404);
        }

        $pangkatTerakhir = $dosen->historiPangkatGolongan()
            ->orderByDesc('tanggal_sk')
            ->orderByDesc('id_histori_pangkat_golongan')
            ->first();

        $data = [
            'id_dosen' => $dosen->id_dosen,
            'nama' => $dosen->nama,
            'nip' => $dosen->nip,
            'email' => $user->email,
            'foto_profil' => $user->urlFotoProfil(),
            'pangkat_terakhir' => $pangkatTerakhir ? [
                'pangkat' => $pangkatTerakhir->pangkat,
                'golongan' => $pangkatTerakhir->golongan,
                'nomor_sk' => $pangkatTerakhir->nomor_sk,
                'tanggal_sk' => $pangkatTerakhir->tanggal_sk?->format('Y-m-d'),
            ] : null,
        ];

        return ApiResponse::ok($data, 'Profil dosen berhasil diambil.');
    }

    /**
     * PATCH /api/v1/dosen/profil
     * Mengubah foto profil dosen yang sedang login.
     */
    public function update(UpdateProfilRequest $request): JsonResponse
    {
        $user = $request->user();
        $dosen = $user?->dosen;

        if (! $dosen || ! $user) {
            return ApiResponse::gagal('Data profil dosen tidak ditemukan untuk akun ini.', 404);
        }

        if ($request->hasFile('foto_profil')) {
            $foto = $request->file('foto_profil');
            $isi = $foto->get();
            $mime = $foto->getMimeType();
            if (! is_string($isi) || $isi === '' || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return ApiResponse::gagal('Foto profil gagal diunggah.', 500);
            }

            $fotoLama = DB::transaction(function () use ($user, $isi, $mime) {
                $akun = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());
                $lama = $akun->pathFotoProfilLokal();

                UserProfilePhoto::upsert([[
                    'id_user' => $akun->getKey(),
                    'image_data' => $isi,
                    'mime_type' => $mime,
                ]], ['id_user'], ['image_data', 'mime_type']);

                if (! $akun->update(['foto_profil' => null])) {
                    throw new \RuntimeException('Gagal memperbarui foto profil dosen.');
                }

                return $lama;
            });

            if ($fotoLama !== null) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($fotoLama));
            }
            $user->refresh();
        }

        $pangkatTerakhir = $dosen->historiPangkatGolongan()
            ->orderByDesc('tanggal_sk')
            ->orderByDesc('id_histori_pangkat_golongan')
            ->first();

        $data = [
            'id_dosen' => $dosen->id_dosen,
            'nama' => $dosen->nama,
            'nip' => $dosen->nip,
            'email' => $user->email,
            'foto_profil' => $user->urlFotoProfil(),
            'pangkat_terakhir' => $pangkatTerakhir ? [
                'pangkat' => $pangkatTerakhir->pangkat,
                'golongan' => $pangkatTerakhir->golongan,
                'nomor_sk' => $pangkatTerakhir->nomor_sk,
                'tanggal_sk' => $pangkatTerakhir->tanggal_sk?->format('Y-m-d'),
            ] : null,
        ];

        return ApiResponse::ok($data, 'Profil berhasil diperbarui.');
    }

    /**
     * GET /api/v1/dosen/riwayat-pangkat
     * Mengambil daftar riwayat SK pangkat/golongan dosen, diurutkan dari yang terbaru.
     */
    public function riwayatPangkat(Request $request): JsonResponse
    {
        $dosen = $request->user()?->dosen;

        if (! $dosen) {
            return ApiResponse::gagal('Data profil dosen tidak ditemukan untuk akun ini.', 404);
        }

        $riwayat = $dosen->historiPangkatGolongan()
            ->orderByDesc('tanggal_sk')
            ->orderByDesc('id_histori_pangkat_golongan')
            ->get()
            ->map(fn ($item) => [
                'id_histori_pangkat_golongan' => $item->id_histori_pangkat_golongan,
                'pangkat' => $item->pangkat,
                'golongan' => $item->golongan,
                'nomor_sk' => $item->nomor_sk,
                'tanggal_sk' => $item->tanggal_sk?->format('Y-m-d'),
            ])
            ->values()
            ->all();

        return ApiResponse::ok($riwayat, 'Riwayat pangkat dan golongan berhasil diambil.');
    }
}
