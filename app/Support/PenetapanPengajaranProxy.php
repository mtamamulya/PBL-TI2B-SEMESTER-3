<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class PenetapanPengajaranProxy
{
    public static function get(string $subPath, array $query = []): JsonResponse
    {
        return self::kirimKeApi(fn () => ApiClient::pengguna()->get('/penetapan-pengajaran'.$subPath, $query));
    }

    public static function post(string $subPath, array $payload = []): JsonResponse
    {
        return self::kirimKeApi(fn () => ApiClient::pengguna()->post('/penetapan-pengajaran'.$subPath, $payload), 201);
    }

    public static function patch(string $subPath, array $payload = []): JsonResponse
    {
        return self::kirimKeApi(fn () => ApiClient::pengguna()->patch('/penetapan-pengajaran'.$subPath, $payload));
    }

    public static function delete(string $subPath): JsonResponse
    {
        return self::kirimKeApi(fn () => ApiClient::pengguna()->delete('/penetapan-pengajaran'.$subPath));
    }

    private static function kirimKeApi(callable $aksi, int $statusSukses = 200): JsonResponse
    {
        try {
            $hasil = $aksi();
            if (($hasil['success'] ?? false) !== true || ! array_key_exists('data', $hasil)) {
                throw new ApiException(502, 'Respons API tidak valid.');
            }

            return response()->json([
                'success' => true,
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
}
