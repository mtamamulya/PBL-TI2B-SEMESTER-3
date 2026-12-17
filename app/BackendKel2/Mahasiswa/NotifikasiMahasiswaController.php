<?php

namespace App\BackendKel2\Mahasiswa;

use App\BackendKel3\Dashboard\NotifikasiMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiMahasiswaController extends Controller
{
    public function index(Request $request, NotifikasiMahasiswa $notifikasi): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return ApiResponse::ok(
            $notifikasi->daftar($user),
            'Daftar notifikasi mahasiswa berhasil dimuat.'
        );
    }

    public function ringkasan(Request $request, NotifikasiMahasiswa $notifikasi): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return ApiResponse::ok(
            $notifikasi->ringkasan($user),
            'Ringkasan notifikasi mahasiswa berhasil dimuat.'
        );
    }

    public function tandaiDibaca(Request $request, NotifikasiMahasiswa $notifikasi, string $kunci): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! $notifikasi->tandaiDibaca($user, $kunci)) {
            return ApiResponse::gagal('Notifikasi tidak ditemukan.', 404);
        }

        return ApiResponse::ok(['kunci' => $kunci, 'belum_dibaca' => false], 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiSemuaDibaca(Request $request, NotifikasiMahasiswa $notifikasi): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return ApiResponse::ok(
            ['jumlah_ditandai' => $notifikasi->tandaiSemuaDibaca($user)],
            'Semua notifikasi ditandai sudah dibaca.'
        );
    }
}
