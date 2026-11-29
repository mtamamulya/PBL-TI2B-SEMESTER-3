<?php

namespace App\BackendKel1\NotifikasiStaf;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NotifikasiStafController extends Controller
{
    public function __construct(private readonly SumberNotifikasi $sumber) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::ok($this->sumber->daftar($request->user(), $this->peran($request)));
    }

    public function jumlah(Request $request): JsonResponse
    {
        $daftar = $this->sumber->daftar($request->user(), $this->peran($request));

        return ApiResponse::ok(['belum_dibaca' => count(array_filter($daftar, fn (array $item): bool => $item['unread']))]);
    }

    public function baca(Request $request, string $id): JsonResponse
    {
        $daftar = $this->sumber->daftar($request->user(), $this->peran($request));
        if (! collect($daftar)->contains(fn (array $item): bool => $item['id'] === $id)) {
            return ApiResponse::gagal('Notifikasi tidak ditemukan.', 404);
        }

        $this->tandai($request->user(), [$id]);

        return ApiResponse::ok(['id' => $id, 'belum_dibaca' => false]);
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        $user = $request->user();
        $kejadian = $this->sumber->kejadian($user, $this->peran($request));
        $kunci = array_column(array_filter($kejadian, static fn (array $item): bool => Carbon::parse($item['waktu_iso'])->greaterThan(now()->subDays(30))
        ), 'id');

        return ApiResponse::ok(['jumlah_ditandai' => $this->tandai($user, $kunci)]);
    }

    /** Peran ditentukan route yang sudah dijaga middleware, bukan input klien. */
    private function peran(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), 'api.admin.notifikasi.')
            ? 'admin' : 'kaprodi';
    }

    /** @param list<string> $kunci */
    private function tandai(User $user, array $kunci): int
    {
        if ($kunci === []) {
            return 0;
        }

        $tercatat = 0;
        $waktu = now();
        foreach (array_chunk(array_unique($kunci), 300) as $batch) {
            $rows = array_map(static fn (string $id): array => [
                'id_user' => $user->getKey(),
                'kunci' => $id,
                'dibaca_pada' => $waktu,
            ], $batch);
            // Idempoten dan aman terhadap panggilan serentak karena indeks unik.
            $tercatat += DB::table('notifikasi_staf_dibaca')->insertOrIgnore($rows);
        }

        return $tercatat;
    }
}
