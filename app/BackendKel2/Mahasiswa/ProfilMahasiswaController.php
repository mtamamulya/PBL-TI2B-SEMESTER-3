<?php

namespace App\BackendKel2\Mahasiswa;

use App\BackendKel2\Dokumen\ImageUploadService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\ApiResponse;
use App\Support\NimMahasiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfilMahasiswaController extends Controller
{
    public function foto(Request $request, ImageUploadService $imageUpload): JsonResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $file = $request->file('foto');
        $mime = $imageUpload->validasi($file, 'foto-profil');
        $realPath = $file->getRealPath();
        $imageData = $realPath === false ? false : file_get_contents($realPath);
        if (! is_string($imageData)) {
            throw new \RuntimeException('Gagal membaca data foto profil yang diunggah.');
        }

        $lama = $user->foto_profil;
        $now = now();
        DB::transaction(function () use ($user, $imageData, $mime, $now): void {
            DB::table('user_profile_photos')->upsert([[
                'id_user' => $user->getKey(),
                'image_data' => $imageData,
                'mime_type' => $mime,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['id_user'], ['image_data', 'mime_type', 'updated_at']);

            if (! $user->update(['foto_profil' => null])) {
                throw new \RuntimeException('Gagal menyimpan foto profil pada akun mahasiswa.');
            }
        });

        $imageUpload->hapus($lama);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'data' => [
                'foto_profil' => route('profile-photos.show', ['user' => $user->getKey()]),
            ],
        ]);
    }

    public function tampilkanFoto(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $this->tampilkanFotoPengguna($user);
    }

    public function tampilkanFotoPengguna(User $user): Response|StreamedResponse
    {
        $fotoTersimpan = DB::table('user_profile_photos')
            ->where('id_user', $user->getKey())
            ->first(['image_data', 'mime_type']);

        if ($fotoTersimpan && in_array($fotoTersimpan->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return response($fotoTersimpan->image_data, 200, [
                'Content-Type' => $fotoTersimpan->mime_type,
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $path = $user->foto_profil;
        abort_unless(
            is_string($path)
                && preg_match('/\Afoto-profil\/[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp)\z/i', $path) === 1
                && Storage::disk('public')->exists($path),
            404
        );

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return view('mahasiswa.mahasiswa.profil', $this->dataProfil($user));
    }

    public function apiShow(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $viewData = $this->dataProfil($user);

        return ApiResponse::ok([
            'profile_incomplete' => $viewData['profileIncomplete'],
            'profil' => $viewData['mahasiswa'],
        ], 'Profil mahasiswa berhasil dimuat.');
    }

    private function dataProfil(User $user): array
    {
        $user->loadMissing('mahasiswa');
        $mahasiswa = $user->mahasiswa;

        $programStudi = $mahasiswa ? DB::table('enrollment_mahasiswa_tingkat_kelas as emtk')
            ->join('enrollment_tingkat_kelas as etk', 'etk.id_enrollment_tingkat_kelas', '=', 'emtk.id_enrollment_tingkat_kelas')
            ->join('prodi as p', 'p.id_prodi', '=', 'etk.id_prodi')
            ->join('tahun_akademik as ta', 'ta.id_tahun_akademik', '=', 'etk.id_tahun_akademik')
            ->where('emtk.id_mahasiswa', $mahasiswa->getKey())
            ->orderByDesc('ta.status')
            ->orderByDesc('ta.id_tahun_akademik')
            ->first(['p.nama_prodi', 'p.jenjang']) : null;

        if ($mahasiswa && $programStudi === null && ($nimData = NimMahasiswa::parse((string) $mahasiswa->nim))) {
            $programStudi = DB::table('prodi')
                ->where('kode_prodi', config('admin.prodi.kode', 'TRK'))
                ->first(['nama_prodi', 'jenjang'])
                ?? (object) [
                    'nama_prodi' => config('admin.prodi.nama'),
                    'jenjang' => $nimData['jenjang'],
                ];
        }

        return [
            'profileIncomplete' => $mahasiswa === null,
            'mahasiswa' => (object) [
                'id_user' => $user->getKey(),
                'nama' => $mahasiswa?->nama ?? 'Mahasiswa',
                'nim' => $mahasiswa?->nim ?? 'Belum tersedia',
                'angkatan' => $mahasiswa?->tahun_masuk ?? '—',
                'email' => $user->email,
                'foto_profil' => $user->urlFotoProfil(),
                'prodi' => $programStudi?->nama_prodi ?? 'Belum ditempatkan',
                'jenjang' => $programStudi?->jenjang,
                'status' => $mahasiswa?->status_mahasiswa ?? ($mahasiswa ? 'Belum diatur' : 'Belum terhubung'),
            ],
        ];
    }

    public function kirimOtp(): JsonResponse
    {
        return $this->proxy(fn () => ApiClient::pengguna()->post('/profil/ganti-sandi/kirim-otp'));
    }

    public function verifikasi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        return $this->proxy(fn () => ApiClient::pengguna()->post('/profil/ganti-sandi/verifikasi', $data));
    }

    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'otp_id' => ['required', 'integer', 'min:1'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        try {
            $hasil = ApiClient::pengguna()->post('/profil/ganti-sandi/simpan', $data);
        } catch (ApiException $e) {
            return $this->apiError($e);
        }

        $tokenBaru = $hasil['data']['token'] ?? null;
        if (! is_string($tokenBaru) || $tokenBaru === '') {
            return response()->json([
                'success' => false,
                'message' => 'API tidak mengembalikan token sesi baru. Silakan masuk kembali.',
            ], 502);
        }

        $request->session()->put('api_token', $tokenBaru);
        unset($hasil['data']['token']);

        return response()->json($hasil);
    }

    private function proxy(callable $request): JsonResponse
    {
        try {
            return response()->json($request());
        } catch (ApiException $e) {
            return $this->apiError($e);
        }
    }

    private function apiError(ApiException $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
            'errors' => $e->errors,
        ], $e->getStatusCode());
    }
}
