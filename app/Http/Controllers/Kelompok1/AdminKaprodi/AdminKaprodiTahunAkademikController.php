<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Http\Controllers\Controller;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\SemesterAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminKaprodiTahunAkademikController extends Controller
{
    public function index(Request $request)
    {
        $hasil = ApiClient::publik()->get('/tahun-akademik');
        // API mendahulukan periode aktif. Tabel kedua peran selalu dimulai dari periode terbaru.
        $list = collect($hasil['data'] ?? [])
            ->sortByDesc(fn ($item) => SemesterAkademik::urutan($item['tahun_akademik'] ?? ''))
            ->values();

        $aktif = $list->first(function ($item) {
            return in_array(strtolower((string) ($item['status'] ?? '')), ['1', 'true', 'aktif'], true);
        });

        $periodeBerikutnya = $this->hitungPeriodeBerikutnya($list->first()['tahun_akademik'] ?? '');
        $isAdmin = request()->routeIs('admin.*');

        return view($isAdmin ? 'admin.tahun-akademik' : 'kaprodi.tahun-akademik', [
            'tahunAkademikList' => $list->all(),
            'tahunAkademikAktif' => $aktif,
            'defaultSemester' => $periodeBerikutnya['semester'],
            'defaultTahunAjaran' => $periodeBerikutnya['tahun_ajaran'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403, 'Hanya Admin yang dapat menambahkan tahun akademik.');

        $validated = $request->validate([
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ]);

        try {
            $hasil = ApiClient::pengguna()->post('/tahun-akademik', $validated);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 422) {
                return back()
                    ->withInput()
                    ->withErrors($e->errors ?: ['tahun_ajaran' => [$e->getMessage()]]);
            }

            return back()
                ->withInput()
                ->withErrors(['tahun_ajaran' => [$e->getMessage()]]);
        }

        return redirect()
            ->route('admin.kurikulum.tahun-akademik')
            ->with('status', $hasil['message'] ?? 'Tahun akademik baru berhasil ditambahkan dan diaktifkan.');
    }

    private function hitungPeriodeBerikutnya(string $labelTerbaru): array
    {
        $terbaru = SemesterAkademik::parse($labelTerbaru);
        $lanjutGenap = ($terbaru['jenis'] ?? null) === 'ganjil';
        $tahun = $terbaru ? $terbaru['tahun_awal'] + ($lanjutGenap ? 0 : 1) : (int) date('Y');

        return [
            'semester' => $lanjutGenap ? 'Genap' : 'Ganjil',
            'tahun_ajaran' => $tahun.'/'.($tahun + 1),
        ];
    }

    private function isAdmin(Request $request): bool
    {
        $user = $request->user();
        $roleName = strtolower((string) ($user->role->nama_role ?? $user->role ?? session('role', '')));

        return $roleName === 'admin' || (int) ($user->id_role ?? 0) === 1;
    }
}
