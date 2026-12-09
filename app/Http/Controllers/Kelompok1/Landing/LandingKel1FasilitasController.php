<?php

namespace App\Http\Controllers\Kelompok1\Landing;

use App\Http\Controllers\Controller;
use App\Support\FasilitasPublik;
use Illuminate\Http\Request;

class LandingKel1FasilitasController extends Controller
{
    /** /fasilitas atau /fasilitas?fasilitas=<id> (juga mendukung parameter lama ?f=<indeks>). */
    public function index(Request $request)
    {
        $hasil = FasilitasPublik::ambil();
        $daftar = $hasil['daftar'];
        $aktif = 0;

        if ($daftar !== []) {
            if ($request->filled('fasilitas')) {
                $targetId = (int) $request->query('fasilitas');
                $indeks = collect($daftar)->search(fn (array $f): bool => $f['id'] === $targetId);
                $aktif = $indeks !== false ? (int) $indeks : 0;
            } elseif ($request->filled('f')) {
                $indeksLama = (int) $request->query('f', 0);
                $aktif = ($indeksLama >= 0 && $indeksLama < count($daftar)) ? $indeksLama : 0;
            }
        }

        return view('fasilitas', [
            'daftar' => $daftar,
            'aktif' => $aktif,
            'gagal' => $hasil['gagal'],
        ]);
    }
}
