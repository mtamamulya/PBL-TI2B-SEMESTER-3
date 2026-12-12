<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class PenetapanPengajaranProxy
{
    private const SESSION_KEY = 'penetapan_pengajaran_simulasi_v1';

    public static function get(string $subPath, array $query = []): JsonResponse
    {
        if (! self::endpointTersedia('GET', $subPath)) {
            return self::simulasi('GET', $subPath, $query);
        }

        return self::kirimKeApi(fn () => ApiClient::pengguna()->get('/penetapan-pengajaran'.$subPath, $query));
    }

    public static function post(string $subPath, array $payload = []): JsonResponse
    {
        if (! self::endpointTersedia('POST', $subPath)) {
            return self::simulasi('POST', $subPath, $payload, 201);
        }

        return self::kirimKeApi(fn () => ApiClient::pengguna()->post('/penetapan-pengajaran'.$subPath, $payload), 201);
    }

    public static function patch(string $subPath, array $payload = []): JsonResponse
    {
        if (! self::endpointTersedia('PATCH', $subPath)) {
            return self::simulasi('PATCH', $subPath, $payload);
        }

        return self::kirimKeApi(fn () => ApiClient::pengguna()->patch('/penetapan-pengajaran'.$subPath, $payload));
    }

    public static function delete(string $subPath): JsonResponse
    {
        if (! self::endpointTersedia('DELETE', $subPath)) {
            return self::simulasi('DELETE', $subPath);
        }

        return self::kirimKeApi(fn () => ApiClient::pengguna()->delete('/penetapan-pengajaran'.$subPath));
    }

    public static function endpointTersedia(string $method, string $subPath): bool
    {
        if ((bool) env('PENETAPAN_PENGAJARAN_DUMMY', false)) {
            return false;
        }

        try {
            Route::getRoutes()->match(Request::create('/api/v1/penetapan-pengajaran'.$subPath, $method));

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private static function kirimKeApi(callable $aksi, int $statusSukses = 200): JsonResponse
    {
        try {
            $hasil = $aksi();

            return response()->json([
                'success' => (bool) ($hasil['success'] ?? true),
                'message' => (string) ($hasil['message'] ?? 'Berhasil.'),
                'data' => $hasil['data'] ?? null,
            ], $statusSukses);
        } catch (ApiException $e) {
            $status = $e->getStatusCode() ?: 502;
            $pesanAsli = $e->getMessage();
            $pesan = self::sanitasiPesanError($status, $pesanAsli);

            // Jika tabel backend belum dimigrasi, kembalikan 503 Service Unavailable
            if ($status >= 500 && str_contains($pesanAsli, '42S02')) {
                $status = 503;
            }

            $badan = [
                'success' => false,
                'message' => $pesan,
                'data' => null,
            ];
            if ($status === 422 && $e->errors !== []) {
                $badan['errors'] = $e->errors;
            }

            return response()->json($badan, $status);
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan penetapan pengajaran tidak dapat dihubungi.',
                'data' => null,
            ], 503);
        }
    }

    private static function sanitasiPesanError(int $status, string $pesan): string
    {
        if (str_contains($pesan, 'pengganti_pengajaran') && (str_contains($pesan, '42S02') || str_contains($pesan, "doesn't exist"))) {
            return 'Layanan dosen pengganti belum tersedia karena tabel pengganti_pengajaran di server backend belum dimigrasi.';
        }

        if ($status >= 500 || str_contains($pesan, 'SQLSTATE')) {
            return 'Terjadi gangguan pada layanan server saat memproses permintaan. Silakan coba beberapa saat lagi.';
        }

        return $pesan !== '' ? $pesan : 'Terjadi kesalahan saat memproses permintaan.';
    }

    /**
     * Simulasi stateful lokal sesuai kontrak API selama endpoint backend belum di-merge.
     */
    private static function simulasi(string $method, string $subPath, array $input = [], int $statusSukses = 200): JsonResponse
    {
        $state = session(self::SESSION_KEY, self::dataAwalSimulasi());

        // GET /opsi
        if ($method === 'GET' && $subPath === '/opsi') {
            $periodeId = (int) ($input['id_tahun_akademik'] ?? 8);
            $angkatan = (int) ($input['angkatan'] ?? 2025);

            $mkList = array_values(array_filter(
                $state['master_mk'],
                fn (array $m) => in_array($angkatan, $m['angkatan_berlaku'], true)
            ));
            $mkBersih = array_map(fn (array $m) => [
                'id_mk' => $m['id_mk'],
                'kode_mk' => $m['kode_mk'],
                'nama_mk' => $m['nama_mk'],
                'semester' => $m['semester'],
                'sks_teori' => $m['sks_teori'],
                'sks_praktik' => $m['sks_praktik'],
            ], $mkList);

            $kelasList = array_values(array_filter(
                $state['master_kelas'],
                fn (array $k) => $k['id_tahun_akademik'] === $periodeId && $k['angkatan'] === $angkatan
            ));
            $kelasBersih = array_map(fn (array $k) => [
                'id_enrollment_tingkat_kelas' => $k['id_enrollment_tingkat_kelas'],
                'id_prodi' => 1,
                'nama_kelas' => $k['nama_kelas'],
            ], $kelasList);

            return response()->json([
                'success' => true,
                'message' => 'Opsi penetapan pengajaran (mode simulasi lokal).',
                'data' => [
                    'periode' => $state['periode'],
                    'angkatan' => $state['angkatan'],
                    'mata_kuliah' => $mkBersih,
                    'kelas' => $kelasBersih,
                    'dosen' => $state['dosen'],
                ],
                'meta' => ['simulasi' => true],
            ]);
        }

        // GET /paket
        if ($method === 'GET' && $subPath === '/paket') {
            $periodeId = (int) ($input['id_tahun_akademik'] ?? 0);
            $angkatan = (int) ($input['angkatan'] ?? 0);
            if ($periodeId <= 0 || $angkatan <= 0) {
                return response()->json(['success' => false, 'message' => 'Periode dan angkatan wajib dipilih.', 'errors' => ['id_tahun_akademik' => ['Periode wajib diisi.']]], 422);
            }

            $rows = array_values(array_filter(
                $state['paket'],
                fn (array $p) => $p['id_tahun_akademik'] === $periodeId && $p['angkatan'] === $angkatan
            ));

            return response()->json(['success' => true, 'message' => 'Daftar paket mata kuliah.', 'data' => $rows]);
        }

        // POST /paket
        if ($method === 'POST' && $subPath === '/paket') {
            $periodeId = (int) ($input['id_tahun_akademik'] ?? 0);
            $angkatan = (int) ($input['angkatan'] ?? 0);
            $idMk = (int) ($input['id_mk'] ?? 0);
            $pertemuan = (int) ($input['jumlah_pertemuan'] ?? 0);

            $errors = [];
            if ($periodeId <= 0) {
                $errors['id_tahun_akademik'] = ['Periode akademik wajib dipilih.'];
            }
            if ($angkatan <= 0) {
                $errors['angkatan'] = ['Angkatan wajib dipilih.'];
            }
            if ($idMk <= 0) {
                $errors['id_mk'] = ['Mata kuliah wajib dipilih.'];
            }
            if ($pertemuan < 1 || $pertemuan > 64) {
                $errors['jumlah_pertemuan'] = ['Jumlah pertemuan minimal 1 dan maksimal 64.'];
            }
            if ($errors !== []) {
                return response()->json(['success' => false, 'message' => 'Validasi gagal.', 'errors' => $errors], 422);
            }

            foreach ($state['paket'] as $ada) {
                if ($ada['id_tahun_akademik'] === $periodeId && $ada['angkatan'] === $angkatan && $ada['id_mk'] === $idMk) {
                    return response()->json(['success' => false, 'message' => 'Mata kuliah tersebut sudah terdaftar pada paket periode dan angkatan ini.'], 409);
                }
            }

            $mk = collect($state['master_mk'])->firstWhere('id_mk', $idMk);
            if (! $mk) {
                return response()->json(['success' => false, 'message' => 'Mata kuliah tidak ditemukan pada kurikulum angkatan ini.'], 422);
            }

            $idBaru = $state['seq']['paket']++;
            $baru = [
                'id' => $idBaru,
                'id_tahun_akademik' => $periodeId,
                'angkatan' => $angkatan,
                'id_mk' => $idMk,
                'kode_mk' => $mk['kode_mk'],
                'nama_mk' => $mk['nama_mk'],
                'semester' => $mk['semester'],
                'sks_teori' => $mk['sks_teori'],
                'sks_praktik' => $mk['sks_praktik'],
                'jumlah_pertemuan' => $pertemuan,
            ];
            $state['paket'][] = $baru;
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Paket mata kuliah berhasil ditambahkan.', 'data' => $baru], $statusSukses);
        }

        // PATCH /paket/{id}
        if ($method === 'PATCH' && preg_match('#^/paket/(\d+)$#', $subPath, $m)) {
            $idPaket = (int) $m[1];
            $pertemuan = (int) ($input['jumlah_pertemuan'] ?? 0);
            if ($pertemuan < 1 || $pertemuan > 64) {
                return response()->json(['success' => false, 'message' => 'Validasi gagal.', 'errors' => ['jumlah_pertemuan' => ['Jumlah pertemuan minimal 1 dan maksimal 64.']]], 422);
            }

            $idx = collect($state['paket'])->search(fn (array $p) => $p['id'] === $idPaket);
            if ($idx === false) {
                return response()->json(['success' => false, 'message' => 'Paket mata kuliah tidak ditemukan atau sudah diarsipkan.'], 404);
            }

            $penugasanIds = collect($state['pengampu'])->where('id_paket', $idPaket)->pluck('id')->all();
            foreach ($state['pengganti'] as $pg) {
                if (in_array($pg['id_penugasan'], $penugasanIds, true) && $pg['pertemuan_sampai'] > $pertemuan) {
                    return response()->json([
                        'success' => false,
                        'message' => "Jumlah pertemuan tidak dapat dikurangi menjadi {$pertemuan} karena terdapat dosen pengganti hingga pertemuan ke-{$pg['pertemuan_sampai']}.",
                    ], 409);
                }
            }

            $state['paket'][$idx]['jumlah_pertemuan'] = $pertemuan;
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Jumlah pertemuan paket berhasil diperbarui.', 'data' => $state['paket'][$idx]]);
        }

        // DELETE /paket/{id}
        if ($method === 'DELETE' && preg_match('#^/paket/(\d+)$#', $subPath, $m)) {
            $idPaket = (int) $m[1];
            $idx = collect($state['paket'])->search(fn (array $p) => $p['id'] === $idPaket);
            if ($idx === false) {
                return response()->json(['success' => false, 'message' => 'Paket mata kuliah tidak ditemukan atau sudah diarsipkan.'], 404);
            }

            $penugasanIds = collect($state['pengampu'])->where('id_paket', $idPaket)->pluck('id')->all();
            array_splice($state['paket'], $idx, 1);
            $state['pengampu'] = array_values(array_filter($state['pengampu'], fn (array $row) => $row['id_paket'] !== $idPaket));
            $state['pengganti'] = array_values(array_filter($state['pengganti'], fn (array $row) => ! in_array($row['id_penugasan'], $penugasanIds, true)));
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Paket mata kuliah dan seluruh penugasan terkait berhasil diarsipkan.', 'data' => null]);
        }

        // GET /pengampu
        if ($method === 'GET' && $subPath === '/pengampu') {
            $idPaket = (int) ($input['id_paket'] ?? 0);
            $paket = collect($state['paket'])->firstWhere('id', $idPaket);
            if (! $paket) {
                return response()->json(['success' => false, 'message' => 'Paket mata kuliah tidak ditemukan atau sudah diarsipkan.'], 404);
            }

            $rows = array_values(array_filter($state['pengampu'], fn (array $row) => $row['id_paket'] === $idPaket));

            return response()->json(['success' => true, 'message' => 'Daftar dosen pengampu.', 'data' => $rows]);
        }

        // POST /pengampu
        if ($method === 'POST' && $subPath === '/pengampu') {
            $idPaket = (int) ($input['id_paket'] ?? 0);
            $idKelas = (int) ($input['id_enrollment_tingkat_kelas'] ?? 0);
            $idDosen = (int) ($input['id_dosen'] ?? 0);

            $errors = [];
            if ($idKelas <= 0) {
                $errors['id_enrollment_tingkat_kelas'] = ['Kelas wajib dipilih.'];
            }
            if ($idDosen <= 0) {
                $errors['id_dosen'] = ['Dosen pengampu wajib dipilih.'];
            }
            if ($errors !== []) {
                return response()->json(['success' => false, 'message' => 'Validasi gagal.', 'errors' => $errors], 422);
            }

            $paket = collect($state['paket'])->firstWhere('id', $idPaket);
            if (! $paket) {
                return response()->json(['success' => false, 'message' => 'Paket mata kuliah tidak ditemukan atau sudah diarsipkan.'], 404);
            }

            foreach ($state['pengampu'] as $ada) {
                if ($ada['id_paket'] === $idPaket && $ada['id_enrollment_tingkat_kelas'] === $idKelas) {
                    return response()->json(['success' => false, 'message' => "Kelas {$ada['nama_kelas']} sudah memiliki pengampu utama aktif ({$ada['nama_dosen']}). Ubah atau lepas pengampu yang ada terlebih dahulu."], 409);
                }
            }

            $kelas = collect($state['master_kelas'])->firstWhere('id_enrollment_tingkat_kelas', $idKelas);
            $dosen = collect($state['dosen'])->firstWhere('id_dosen', $idDosen);
            if (! $kelas || ! $dosen) {
                return response()->json(['success' => false, 'message' => 'Kelas atau dosen tidak valid.'], 422);
            }

            $baru = [
                'id' => $state['seq']['pengampu']++,
                'id_paket' => $idPaket,
                'id_enrollment_tingkat_kelas' => $idKelas,
                'nama_kelas' => $kelas['nama_kelas'],
                'id_dosen' => $idDosen,
                'nama_dosen' => $dosen['nama_dosen'],
            ];
            $state['pengampu'][] = $baru;
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Dosen pengampu utama berhasil ditetapkan.', 'data' => $baru], $statusSukses);
        }

        // PATCH /pengampu/{id}
        if ($method === 'PATCH' && preg_match('#^/pengampu/(\d+)$#', $subPath, $m)) {
            $idPenugasan = (int) $m[1];
            $idDosen = (int) ($input['id_dosen'] ?? 0);
            if ($idDosen <= 0) {
                return response()->json(['success' => false, 'message' => 'Validasi gagal.', 'errors' => ['id_dosen' => ['Dosen pengampu wajib dipilih.']]], 422);
            }

            $idx = collect($state['pengampu'])->search(fn (array $row) => $row['id'] === $idPenugasan);
            if ($idx === false) {
                return response()->json(['success' => false, 'message' => 'Penugasan pengampu tidak ditemukan atau sudah diarsipkan.'], 404);
            }

            foreach ($state['pengganti'] as $pg) {
                if ($pg['id_penugasan'] === $idPenugasan && $pg['id_dosen'] === $idDosen) {
                    return response()->json(['success' => false, 'message' => 'Dosen tersebut masih terdaftar sebagai dosen pengganti pada kelas ini. Hapus data penggantinya terlebih dahulu.'], 409);
                }
            }

            $dosen = collect($state['dosen'])->firstWhere('id_dosen', $idDosen);
            if (! $dosen) {
                return response()->json(['success' => false, 'message' => 'Dosen tidak valid.'], 422);
            }

            $state['pengampu'][$idx]['id_dosen'] = $idDosen;
            $state['pengampu'][$idx]['nama_dosen'] = $dosen['nama_dosen'];
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Dosen pengampu utama berhasil diperbarui.', 'data' => $state['pengampu'][$idx]]);
        }

        // DELETE /pengampu/{id}
        if ($method === 'DELETE' && preg_match('#^/pengampu/(\d+)$#', $subPath, $m)) {
            $idPenugasan = (int) $m[1];
            $idx = collect($state['pengampu'])->search(fn (array $row) => $row['id'] === $idPenugasan);
            if ($idx === false) {
                return response()->json(['success' => false, 'message' => 'Penugasan pengampu tidak ditemukan atau sudah diarsipkan.'], 404);
            }

            array_splice($state['pengampu'], $idx, 1);
            $state['pengganti'] = array_values(array_filter($state['pengganti'], fn (array $row) => $row['id_penugasan'] !== $idPenugasan));
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Penugasan dosen pengampu berhasil dilepas.', 'data' => null]);
        }

        // GET /pengampu/{id}/pengganti
        if ($method === 'GET' && preg_match('#^/pengampu/(\d+)/pengganti$#', $subPath, $m)) {
            $idPenugasan = (int) $m[1];
            $penugasan = collect($state['pengampu'])->firstWhere('id', $idPenugasan);
            if (! $penugasan) {
                return response()->json(['success' => false, 'message' => 'Penugasan pengampu tidak ditemukan.'], 404);
            }

            $rows = array_values(array_filter($state['pengganti'], fn (array $row) => $row['id_penugasan'] === $idPenugasan));
            usort($rows, fn (array $a, array $b) => $a['pertemuan_mulai'] <=> $b['pertemuan_mulai']);

            return response()->json(['success' => true, 'message' => 'Daftar dosen pengganti.', 'data' => $rows]);
        }

        // POST & PATCH /pengampu/{id}/pengganti[/{id_pengganti}]
        if (in_array($method, ['POST', 'PATCH'], true) && preg_match('#^/pengampu/(\d+)/pengganti(?:/(\d+))?$#', $subPath, $m)) {
            $idPenugasan = (int) $m[1];
            $idPengganti = isset($m[2]) ? (int) $m[2] : null;

            $penugasan = collect($state['pengampu'])->firstWhere('id', $idPenugasan);
            if (! $penugasan) {
                return response()->json(['success' => false, 'message' => 'Penugasan kelas tidak ditemukan atau sudah diarsipkan.'], 404);
            }
            $paket = collect($state['paket'])->firstWhere('id', $penugasan['id_paket']);
            $maxPertemuan = (int) ($paket['jumlah_pertemuan'] ?? 16);

            $idDosen = (int) ($input['id_dosen'] ?? 0);
            $mulai = (int) ($input['pertemuan_mulai'] ?? 0);
            $sampai = (int) ($input['pertemuan_sampai'] ?? 0);

            $errors = [];
            if ($idDosen <= 0) {
                $errors['id_dosen'] = ['Dosen pengganti wajib dipilih.'];
            } elseif ($idDosen === $penugasan['id_dosen']) {
                $errors['id_dosen'] = ['Dosen pengganti tidak boleh sama dengan pengampu utama kelas ini.'];
            }
            if ($mulai < 1 || $mulai > $maxPertemuan) {
                $errors['pertemuan_mulai'] = ["Pertemuan mulai harus antara 1 sampai {$maxPertemuan}."];
            }
            if ($sampai < 1 || $sampai > $maxPertemuan) {
                $errors['pertemuan_sampai'] = ["Pertemuan sampai harus antara 1 sampai {$maxPertemuan}."];
            } elseif ($mulai > 0 && $sampai < $mulai) {
                $errors['pertemuan_sampai'] = ['Pertemuan sampai tidak boleh lebih kecil dari pertemuan mulai.'];
            }
            if ($errors !== []) {
                return response()->json(['success' => false, 'message' => 'Validasi dosen pengganti gagal.', 'errors' => $errors], 422);
            }

            foreach ($state['pengganti'] as $ada) {
                if ($ada['id_penugasan'] !== $idPenugasan) {
                    continue;
                }
                if ($idPengganti !== null && $ada['id'] === $idPengganti) {
                    continue;
                }
                if ($mulai <= $ada['pertemuan_sampai'] && $sampai >= $ada['pertemuan_mulai']) {
                    return response()->json([
                        'success' => false,
                        'message' => "Rentang pertemuan {$mulai}–{$sampai} bertumpang tindih dengan pengganti {$ada['nama_dosen']} (pertemuan {$ada['pertemuan_mulai']}–{$ada['pertemuan_sampai']}).",
                    ], 409);
                }
            }

            $dosen = collect($state['dosen'])->firstWhere('id_dosen', $idDosen);
            if (! $dosen) {
                return response()->json(['success' => false, 'message' => 'Dosen pengganti tidak valid.'], 422);
            }

            if ($method === 'POST') {
                $baru = [
                    'id' => $state['seq']['pengganti']++,
                    'id_penugasan' => $idPenugasan,
                    'id_dosen' => $idDosen,
                    'nama_dosen' => $dosen['nama_dosen'],
                    'pertemuan_mulai' => $mulai,
                    'pertemuan_sampai' => $sampai,
                ];
                $state['pengganti'][] = $baru;
                session([self::SESSION_KEY => $state]);

                return response()->json(['success' => true, 'message' => 'Dosen pengganti berhasil ditambahkan.', 'data' => $baru], $statusSukses);
            }

            $idx = collect($state['pengganti'])->search(fn (array $row) => $row['id'] === $idPengganti && $row['id_penugasan'] === $idPenugasan);
            if ($idx === false) {
                return response()->json(['success' => false, 'message' => 'Data dosen pengganti tidak ditemukan.'], 404);
            }

            $state['pengganti'][$idx]['id_dosen'] = $idDosen;
            $state['pengganti'][$idx]['nama_dosen'] = $dosen['nama_dosen'];
            $state['pengganti'][$idx]['pertemuan_mulai'] = $mulai;
            $state['pengganti'][$idx]['pertemuan_sampai'] = $sampai;
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Data dosen pengganti berhasil diperbarui.', 'data' => $state['pengganti'][$idx]]);
        }

        // DELETE /pengampu/{id}/pengganti/{id_pengganti}
        if ($method === 'DELETE' && preg_match('#^/pengampu/(\d+)/pengganti/(\d+)$#', $subPath, $m)) {
            $idPenugasan = (int) $m[1];
            $idPengganti = (int) $m[2];
            $idx = collect($state['pengganti'])->search(fn (array $row) => $row['id'] === $idPengganti && $row['id_penugasan'] === $idPenugasan);
            if ($idx === false) {
                return response()->json(['success' => false, 'message' => 'Data dosen pengganti tidak ditemukan.'], 404);
            }

            array_splice($state['pengganti'], $idx, 1);
            session([self::SESSION_KEY => $state]);

            return response()->json(['success' => true, 'message' => 'Dosen pengganti berhasil dihapus.', 'data' => null]);
        }

        return response()->json(['success' => false, 'message' => 'Endpoint simulasi tidak dikenali.'], 404);
    }

    /** @return array<string, mixed> */
    private static function dataAwalSimulasi(): array
    {
        return [
            'seq' => ['paket' => 30, 'pengampu' => 50, 'pengganti' => 70],
            'periode' => [
                ['id_tahun_akademik' => 8, 'label' => 'Ganjil 2026/2027'],
                ['id_tahun_akademik' => 7, 'label' => 'Genap 2025/2026'],
                ['id_tahun_akademik' => 6, 'label' => 'Ganjil 2025/2026'],
            ],
            'angkatan' => [2026, 2025, 2024, 2023],
            'master_mk' => [
                ['id_mk' => 14, 'kode_mk' => 'TRK210', 'nama_mk' => 'Pemrograman Web', 'semester' => 3, 'sks_teori' => 1, 'sks_praktik' => 2, 'angkatan_berlaku' => [2026, 2025, 2024, 2023]],
                ['id_mk' => 15, 'kode_mk' => 'TRK212', 'nama_mk' => 'Sistem Tertanam & Mikrokontroler', 'semester' => 3, 'sks_teori' => 1, 'sks_praktik' => 2, 'angkatan_berlaku' => [2026, 2025, 2024, 2023]],
                ['id_mk' => 16, 'kode_mk' => 'TRK214', 'nama_mk' => 'Jaringan Komputer Lanjut', 'semester' => 3, 'sks_teori' => 1, 'sks_praktik' => 2, 'angkatan_berlaku' => [2026, 2025, 2024, 2023]],
                ['id_mk' => 17, 'kode_mk' => 'TRK216', 'nama_mk' => 'Basis Data Terdistribusi', 'semester' => 3, 'sks_teori' => 2, 'sks_praktik' => 1, 'angkatan_berlaku' => [2026, 2025, 2024]],
            ],
            'master_kelas' => [
                ['id_enrollment_tingkat_kelas' => 9, 'id_tahun_akademik' => 8, 'angkatan' => 2025, 'nama_kelas' => 'TI-2A'],
                ['id_enrollment_tingkat_kelas' => 10, 'id_tahun_akademik' => 8, 'angkatan' => 2025, 'nama_kelas' => 'TI-2B'],
                ['id_enrollment_tingkat_kelas' => 11, 'id_tahun_akademik' => 8, 'angkatan' => 2026, 'nama_kelas' => 'TI-1A'],
                ['id_enrollment_tingkat_kelas' => 12, 'id_tahun_akademik' => 8, 'angkatan' => 2026, 'nama_kelas' => 'TI-1B'],
                ['id_enrollment_tingkat_kelas' => 13, 'id_tahun_akademik' => 7, 'angkatan' => 2025, 'nama_kelas' => 'TI-1A'],
                ['id_enrollment_tingkat_kelas' => 14, 'id_tahun_akademik' => 7, 'angkatan' => 2025, 'nama_kelas' => 'TI-1B'],
            ],
            'dosen' => [
                ['id_dosen' => 7, 'nama_dosen' => 'Kuwat Santoso, S.T., M.Kom.'],
                ['id_dosen' => 8, 'nama_dosen' => 'Ir. Prayitno, S.ST., M.T., Ph.D.'],
                ['id_dosen' => 11, 'nama_dosen' => 'Prof. Dr. Ir. Kurnianingsih, S.T., M.T.'],
                ['id_dosen' => 12, 'nama_dosen' => 'Muttabik Fathul Lathief, S.Kom., M.Eng.'],
                ['id_dosen' => 13, 'nama_dosen' => 'Wiktasari, S.T., M.Kom.'],
            ],
            'paket' => [
                [
                    'id' => 21,
                    'id_tahun_akademik' => 8,
                    'angkatan' => 2025,
                    'id_mk' => 14,
                    'kode_mk' => 'TRK210',
                    'nama_mk' => 'Pemrograman Web',
                    'semester' => 3,
                    'sks_teori' => 1,
                    'sks_praktik' => 2,
                    'jumlah_pertemuan' => 16,
                ],
                [
                    'id' => 22,
                    'id_tahun_akademik' => 8,
                    'angkatan' => 2025,
                    'id_mk' => 15,
                    'kode_mk' => 'TRK212',
                    'nama_mk' => 'Sistem Tertanam & Mikrokontroler',
                    'semester' => 3,
                    'sks_teori' => 1,
                    'sks_praktik' => 2,
                    'jumlah_pertemuan' => 16,
                ],
            ],
            'pengampu' => [
                [
                    'id' => 32,
                    'id_paket' => 21,
                    'id_enrollment_tingkat_kelas' => 9,
                    'nama_kelas' => 'TI-2A',
                    'id_dosen' => 7,
                    'nama_dosen' => 'Kuwat Santoso, S.T., M.Kom.',
                ],
                [
                    'id' => 33,
                    'id_paket' => 21,
                    'id_enrollment_tingkat_kelas' => 10,
                    'nama_kelas' => 'TI-2B',
                    'id_dosen' => 8,
                    'nama_dosen' => 'Ir. Prayitno, S.ST., M.T., Ph.D.',
                ],
            ],
            'pengganti' => [
                [
                    'id' => 45,
                    'id_penugasan' => 32,
                    'id_dosen' => 11,
                    'nama_dosen' => 'Prof. Dr. Ir. Kurnianingsih, S.T., M.T.',
                    'pertemuan_mulai' => 5,
                    'pertemuan_sampai' => 6,
                ],
            ],
        ];
    }
}
