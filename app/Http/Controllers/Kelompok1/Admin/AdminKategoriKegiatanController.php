<?php

namespace App\Http\Controllers\Kelompok1\Admin;

use App\Http\Controllers\Controller;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminKategoriKegiatanController extends Controller
{
    use PanggilApiWeb;

    private const JENIS_FORM = ['Kegiatan Mahasiswa', 'Kegiatan Dosen', 'Kegiatan Prodi'];

    public function index()
    {
        try {
            $hasil = ApiClient::pengguna()->get('/kategori-kegiatan', ['per_page' => 100]);
            $daftar = $hasil['data'] ?? [];
            // Respons paginasi bisa berbentuk data.data; ambil daftar barisnya
            if (isset($daftar['data']) && is_array($daftar['data'])) {
                $daftar = $daftar['data'];
            }
            $rows = array_values(array_map(fn (array $item) => $this->bentukBaris($item), $daftar));
            $jenis = $this->daftarJenis();
            $apiError = null;
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            \Log::error('Gagal memuat daftar kategori: '.$e->getMessage().' (Code: '.$e->getStatusCode().')');
            $rows = [];
            $jenis = [];
            $apiError = $e->getMessage().' (Status: '.$e->getStatusCode().')';
        }

        return view('admin.kategori-kegiatan', [
            'rows' => $rows,
            'jenis' => $jenis,
            'apiError' => $apiError,
        ]);
    }

    public function create()
    {
        return view('admin.kategori-kegiatan-form', [
            'ketua' => $this->apiGet('/prodi/profil/ketua')['data'] ?? [],
            'row' => null,
            'jenis' => self::JENIS_FORM,
            'tipeIsian' => $this->daftarTipeIsian(),
            'apiError' => null,
        ]);
    }

    public function edit(int $id)
    {
        try {
            $res = ApiClient::pengguna()->get('/kategori-kegiatan/'.$id);
            $item = $this->bentukBaris($res['data'] ?? []);
            $apiError = null;
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            \Log::error('Gagal memuat form edit kategori: '.$e->getMessage().' (Code: '.$e->getStatusCode().')');

            return redirect()
                ->route('admin.kegiatan.kategori-kegiatan')
                ->with('error', 'Gagal mengambil data dari API: '.$e->getMessage());
        }

        return view('admin.kategori-kegiatan-form', [
            'ketua' => $this->apiGet('/prodi/profil/ketua')['data'] ?? [],
            'row' => $item,
            'jenis' => self::JENIS_FORM,
            'tipeIsian' => $this->daftarTipeIsian(),
            'apiError' => $apiError,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $hasil = ApiClient::pengguna()->post('/kategori-kegiatan', $this->payloadApi($request));
            $row = $this->bentukBaris($hasil['data'] ?? []);
            $this->clearCategoryCache(isset($row['id']) ? (int) $row['id'] : null);

            return response()->json([
                'ok' => true,
                'row' => $row,
            ]);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            return $this->responsGagal($e);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $hasil = ApiClient::pengguna()->put('/kategori-kegiatan/'.$id, $this->payloadApi($request));
            $row = $this->bentukBaris($hasil['data'] ?? []);
            $this->clearCategoryCache((int) $id);

            return response()->json([
                'ok' => true,
                'row' => $row,
            ]);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            return $this->responsGagal($e);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            ApiClient::pengguna()->delete('/kategori-kegiatan/'.$id);
            $this->clearCategoryCache((int) $id);

            return response()->json(['ok' => true]);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            return $this->responsGagal($e);
        }
    }

    private function payloadApi(Request $request): array
    {
        $payload = [
            'jenis' => $request->input('jenis'),
            'id_jenis_kegiatan' => $request->input('id_jenis_kegiatan'),
            'nama_kategori' => $request->input('nama_kategori', $request->input('name')),
            'deskripsi' => $request->input('deskripsi', $request->input('description')),
            'kebutuhan' => $request->input('kebutuhan', 'surat'),
            'isi_surat' => $request->input('isi_surat', $request->input('template_surat')),
        ];

        if ($request->has('lampiran_peserta')) {
            $payload['lampiran_peserta'] = $request->boolean('lampiran_peserta');
        }

        // Bentuk isian dari form sudah sama dengan API; cukup disaring field-nya.
        // jumlah_isian selalu dikirim: 1 = satu isian, 0 = lebih dari satu.
        if ($request->has('isian')) {
            $payload['isian'] = array_values(array_map(function ($item) {
                $item = is_array($item) ? $item : [];
                $baris = [
                    'input' => trim((string) ($item['input'] ?? '')),
                    'jenis_input' => $item['jenis_input'] ?? 'teks',
                    'wajib' => filter_var($item['wajib'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'jumlah_isian' => filter_var($item['jumlah_isian'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
                ];
                if (! empty($item['id_isian_kategori'])) {
                    $baris['id_isian_kategori'] = (int) $item['id_isian_kategori'];
                }

                return $baris;
            }, (array) $request->input('isian', [])));
        }

        $payload = array_filter($payload, fn ($v) => $v !== null);

        // Template/keterangan yang dikosongkan harus ikut terkirim agar bisa dihapus
        foreach (['isi_surat', 'deskripsi'] as $k) {
            if ($request->hasAny([$k, $k === 'isi_surat' ? 'template_surat' : 'description'])) {
                $payload[$k] ??= '';
            }
        }

        return $payload;
    }

    private function clearCategoryCache(?int $id = null): void
    {
        foreach ([0, 1] as $onlySurat) {
            foreach ([0, 1] as $useApi) {
                Cache::forget("pengajuan.categories.mahasiswa.{$onlySurat}.{$useApi}");
            }
        }

        if ($id !== null) {
            Cache::forget("pengajuan.kategori_detail.{$id}.0");
            Cache::forget("pengajuan.kategori_detail.{$id}.1");
        }
    }

    private function bentukBaris(array $item): array
    {
        return array_merge($item, [
            'id' => $item['id_kategori'] ?? null,
            'name' => $item['nama_kategori'] ?? '',
            // Nama jenis dipakai view daftar dan form edit; bentuk respons API dicoba beberapa kemungkinan
            'jenis' => $item['jenis']
                ?? $item['nama_jenis_kegiatan']
                ?? (is_array($item['jenis_kegiatan'] ?? null)
                    ? ($item['jenis_kegiatan']['nama_jenis_kegiatan'] ?? '')
                    : ($item['jenis_kegiatan'] ?? '')),
            'description' => $item['deskripsi'] ?? null,
            'template_surat' => $item['isi_surat'] ?? null,
            'isian' => $item['isian'] ?? [],
        ]);
    }

    private function daftarJenis(): array
    {
        $hasil = ApiClient::pengguna()->get('/jenis-kegiatan');

        return array_column($hasil['data'] ?? [], 'nama_jenis_kegiatan');
    }

    private function daftarTipeIsian(): array
    {
        try {
            $hasil = ApiClient::pengguna()->get('/tipe-isian');

            return $hasil['data'] ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function responsGagal(ApiException $e): JsonResponse
    {
        $status = $e->getStatusCode();
        if ($status < 400 || $status > 599) {
            $status = 500;
        }

        return response()->json([
            'ok' => false,
            'message' => $e->getMessage(),
            'errors' => property_exists($e, 'errors') ? $e->errors : null,
        ], $status);
    }
}
