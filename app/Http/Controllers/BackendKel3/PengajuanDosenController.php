<?php

namespace App\Http\Controllers\BackendKel3;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanDosenController extends Controller
{
    public function mahasiswa(Request $request): View
    {
        $daftar = Kegiatan::bimbinganDosen($request->user())
            ->with(['user.mahasiswa', 'kategori', 'statusTerkini'])
            ->withMin(['timeline as diajukan_pada' => fn ($q) => $q->where('status', 'diajukan')], 'tanggal_status')
            ->withCasts(['diajukan_pada' => 'datetime'])
            ->orderByDesc('diajukan_pada')
            ->get()
            ->map(fn (Kegiatan $k) => [
                'id' => $k->getKey(),
                'judul' => $k->nama_kegiatan,
                'oleh' => $k->user->mahasiswa->nama,
                'nim' => $k->user->mahasiswa->nim,
                'kategori' => $k->kategori->nama_kategori,
                'tanggal' => $k->diajukan_pada?->translatedFormat('j F Y'),
                'status' => ucfirst($k->statusTerkini->status),
                'catatan' => $k->statusTerkini->catatan_revisi,
            ])->all();

        return view('pengajuan.mahasiswa', [
            'daftar' => $daftar,
            'dosenPembimbing' => $request->user()->dosen?->nama ?? '',
        ]);
    }

    public function tinjau(Request $request, int $id): View
    {
        $kegiatan = Kegiatan::bimbinganDosen($request->user())->with('user.mahasiswa')->findOrFail($id);

        return view('dosen.pengajuan.show', [
            'asal' => 'mahasiswa',
            'id' => $id,
            'pengaju' => $kegiatan->user->mahasiswa->nama,
        ]);
    }

    public function verifikasi(Request $request, int $id)
    {
        $kegiatan = Kegiatan::where('id_user', $request->user()->getKey())
            ->whereHas('kategori', fn ($q) => $q->butuhSurat())
            ->findOrFail($id);

        return redirect()->route('pengajuan.dosen.show', $kegiatan);
    }
}
