<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use App\Models\Prestasi;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $user?->loadMissing(['mahasiswa', 'dosen', 'role']);
        $profile = $user?->mahasiswa ?? $user?->dosen;
        $nama = $profile?->nama ?? $user?->email ?? config('mahasiswa.nama');
        $role = $user?->role?->nama_role ?? ($user?->dosen ? 'Dosen' : 'Mahasiswa');
        $labelIdentitas = $user?->dosen && ! $user?->mahasiswa ? 'NIP' : 'NIM';
        $nomorIdentitas = $user?->mahasiswa?->nim
            ?? ($user?->dosen ? $user->dosen->nip : ($user ? '—' : config('mahasiswa.nim')));
        $angkatan = $user?->mahasiswa?->tahun_masuk ?? ($user ? '—' : config('mahasiswa.angkatan'));
        $statusAkun = $user ? ($user->status ? 'Aktif' : 'Nonaktif') : config('mahasiswa.status');

        if (! $user) {
            return view('mahasiswa.dashboard.dashboard', [
                'user' => null,
                'profile' => null,
                'nama' => $nama,
                'role' => $role,
                'labelIdentitas' => $labelIdentitas,
                'nomorIdentitas' => $nomorIdentitas,
                'angkatan' => $angkatan,
                'statusAkun' => $statusAkun,
                'lastLoginAt' => null,
                'pengajuanRoute' => 'pengajuan.index',
                'totalPengajuan' => 0,
                'totalKegiatan' => 0,
                'totalPrestasi' => 0,
                'pengajuanTerbaru' => collect(),
            ]);
        }

        $pengajuan = app(PengajuanController::class)->dashboardItems();
        $query = Kegiatan::untukUser($user);
<<<<<<< HEAD
        // Ringkasan aktif mencakup kegiatan yang diikuti; daftar pengajuan terbaru hanya milik akun.
        $pengajuan = Kegiatan::where('id_user', $user->getKey());
        $semesterStart = now()->startOfYear()->month(now()->month >= 8 ? 8 : (now()->month >= 2 ? 2 : 8));
        if (now()->month === 1) {
            $semesterStart->subYear();
        }
=======
>>>>>>> origin/develop

        return view('mahasiswa.dashboard.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'nama' => $nama,
            'role' => $role,
            'labelIdentitas' => $labelIdentitas,
            'nomorIdentitas' => $nomorIdentitas,
            'angkatan' => $angkatan,
            'statusAkun' => $statusAkun,
            'lastLoginAt' => $user->latestSuccessfulLoginAt(),
            'pengajuanRoute' => $user->dosen ? 'pengajuan.dosen' : 'pengajuan.index',
<<<<<<< HEAD
            'totalPengajuan' => (clone $query)->pengajuanAktif()->count(),
=======
            'totalPengajuan' => $pengajuan->count(),
>>>>>>> origin/develop
            'totalKegiatan' => (clone $query)->count(),
            'totalPrestasi' => Prestasi::query()->untukUser($user)->count(),
            'pengajuanTerbaru' => $pengajuan->take(5),
        ]);
    }
}
