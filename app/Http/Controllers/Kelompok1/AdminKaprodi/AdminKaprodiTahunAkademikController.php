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
            ->map(function ($item) {
                $item['tahun_akademik'] = SemesterAkademik::label($item['tahun_akademik'] ?? '');

                return $item;
            })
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
            'semester' => ['required', 'in:Gasal,Ganjil,Genap'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ]);

        try {
            $hasil = ApiClient::pengguna()->post('/tahun-akademik', $validated + ['aktifkan' => false]);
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
            ->with('status', $hasil['message'] ?? 'Periode baru disimpan.');
    }

    public function aktifkan(Request $request): RedirectResponse
    {
        abort_unless($this->isAdmin($request), 403);
        $data = $request->validate(['id_tahun_akademik' => ['required', 'integer', 'min:1']]);

        try {
            $hasil = ApiClient::pengguna()->patch('/tahun-akademik/aktif', $data);
        } catch (ApiException $e) {
            return back()->withErrors(['id_tahun_akademik' => $e->getMessage()]);
        }

        return redirect()->route('admin.kurikulum.tahun-akademik')
            ->with('status', $hasil['message'] ?? 'Periode aktif diperbarui.');
    }

    private function hitungPeriodeBerikutnya(string $labelTerbaru): array
    {
        $terbaru = SemesterAkademik::parse($labelTerbaru);
        $periode = $terbaru ?? SemesterAkademik::berjalan();
        $lanjutGenap = $terbaru ? $terbaru['jenis'] === 'ganjil' : $periode['jenis'] === 'genap';
        $tahun = $periode['tahun_awal'] + ($terbaru && ! $lanjutGenap ? 1 : 0);

        return [
            'semester' => $lanjutGenap ? 'Genap' : 'Gasal',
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
