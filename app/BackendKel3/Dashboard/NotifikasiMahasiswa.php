<?php

namespace App\BackendKel3\Dashboard;

use App\BackendKel1\NotifikasiStaf\NotifikasiStafDibaca;
use App\Models\Berita;
use App\Models\Prestasi;
use App\Models\Timeline;
use App\Models\User;
use App\Support\NotifikasiStaf as FormatNotifikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class NotifikasiMahasiswa
{
    private const PERAN_STAF = [1, 2, 3];

    public const BATAS_DAFTAR = 50;

    /** @return list<array<string, mixed>> */
    public function daftar(User $user, int $batas = self::BATAS_DAFTAR): array
    {
        $daftar = array_merge(
            $this->notifikasiPeristiwa($user, $batas),
            $this->notifikasiKegiatan($user, $batas),
            $this->notifikasiPrestasi($user, $batas),
            $this->notifikasiBerita($batas)
        );

        usort($daftar, static fn (array $a, array $b): int => strcmp($b['_urut'], $a['_urut']) ?: strnatcmp($b['id'], $a['id']));
        $daftar = array_slice($daftar, 0, $batas);
        $kunci = array_column($daftar, 'id');
        $dibaca = $kunci === []
            ? collect()
            : NotifikasiStafDibaca::query()
                ->where('id_user', $user->getKey())
                ->whereIn('kunci', $kunci)
                ->pluck('kunci')
                ->flip();
        $batasWaktu = now()->subDays(30);

        foreach ($daftar as &$item) {
            $item['unread'] = ! $dibaca->has($item['id'])
                && Carbon::parse($item['waktu_iso'])->greaterThan($batasWaktu);
            unset($item['_urut']);
        }
        unset($item);

        return $daftar;
    }

    public function jumlahBelumDibaca(User $user): int
    {
        return count(array_filter($this->daftar($user), static fn (array $item): bool => $item['unread']));
    }

    /** @return array{jumlah_belum_dibaca: int, terbaru: array<string, mixed>|null} */
    public function ringkasan(User $user): array
    {
        $daftar = $this->daftar($user);

        return [
            'jumlah_belum_dibaca' => count(array_filter($daftar, static fn (array $item): bool => $item['unread'])),
            'terbaru' => $daftar[0] ?? null,
        ];
    }

    public function tandaiDibaca(User $user, string $kunci): bool
    {
        $boleh = match (true) {
            preg_match('/^k-(\d+)$/', $kunci, $cocok) === 1 => Timeline::query()
                ->whereKey((int) $cocok[1])
                ->whereHas('kegiatan', fn ($query) => $query->untukUser($user))
                ->exists(),
            preg_match('/^p-(\d+)$/', $kunci, $cocok) === 1 => Prestasi::query()
                ->whereKey((int) $cocok[1])
                ->untukUser($user)
                ->exists(),
            preg_match('/^e-(\d+)$/', $kunci, $cocok) === 1 => DB::table('notifikasi_mahasiswa')
                ->where('id_notifikasi_mahasiswa', (int) $cocok[1])
                ->where('id_user', $user->getKey())
                ->exists(),
            preg_match('/^b-(\d+)$/', $kunci, $cocok) === 1 => $this->beritaStafQuery()
                ->whereKey((int) $cocok[1])
                ->exists(),
            default => false,
        };

        if (! $boleh) {
            return false;
        }

        NotifikasiStafDibaca::query()->insertOrIgnore([
            'id_user' => $user->getKey(),
            'kunci' => $kunci,
            'dibaca_pada' => now(),
        ]);

        return true;
    }

    public function tandaiSemuaDibaca(User $user): int
    {
        $prestasiDenganPeristiwa = DB::table('notifikasi_mahasiswa')
            ->where('id_user', $user->getKey())
            ->where('sumber', 'prestasi')
            ->where('jenis', 'tim')
            ->pluck('id_sumber');
        $prestasiLama = Prestasi::query()
            ->untukUser($user)
            ->when($prestasiDenganPeristiwa->isNotEmpty(), fn ($query) => $query->whereNotIn('id_prestasi', $prestasiDenganPeristiwa))
            ->pluck('id_prestasi')
            ->map(fn ($id) => 'p-'.$id);
        $kunci = Timeline::query()
            ->whereHas('kegiatan', fn ($query) => $query->untukUser($user))
            ->pluck('id_timeline')
            ->map(fn ($id) => 'k-'.$id)
            ->merge($prestasiLama)
            ->merge(DB::table('notifikasi_mahasiswa')
                ->where('id_user', $user->getKey())
                ->pluck('id_notifikasi_mahasiswa')
                ->map(fn ($id) => 'e-'.$id))
            ->merge($this->beritaStafQuery()->pluck('id_berita')->map(fn ($id) => 'b-'.$id))
            ->unique()
            ->values();
        $jumlah = $kunci->count();

        foreach ($kunci->chunk(500) as $paket) {
            NotifikasiStafDibaca::query()->insertOrIgnore(
                $paket->map(fn (string $id) => [
                    'id_user' => $user->getKey(),
                    'kunci' => $id,
                    'dibaca_pada' => now(),
                ])->all()
            );
        }

        return $jumlah;
    }

    /** @return list<array<string, mixed>> */
    private function notifikasiKegiatan(User $user, int $batas): array
    {
        $timeline = Timeline::query()
            ->whereHas('kegiatan', fn ($query) => $query->untukUser($user))
            ->with('kegiatan.kategori')
            ->orderByDesc('tanggal_status')
            ->orderByDesc('id_timeline')
            ->limit($batas)
            ->get();

        $hasil = [];
        foreach ($timeline as $item) {
            $kegiatan = $item->kegiatan;
            if (! $kegiatan) {
                continue;
            }

            $status = strtolower((string) $item->status);
            $judulKegiatan = (string) ($kegiatan->nama_kegiatan ?: 'Kegiatan #'.$kegiatan->getKey());
            $isAnggota = (int) $kegiatan->id_user !== (int) $user->getKey();
            $isRiwayatKegiatan = strtolower((string) ($kegiatan->kategori?->kebutuhan ?? '')) === 'kegiatan';
            $catatan = trim((string) ($item->catatan_revisi ?? ''));
            $tambahan = $catatan === '' ? '' : ' Catatan: '.$catatan;

            if ($isAnggota && $status === 'diajukan') {
                $judul = 'Anda ditambahkan ke kegiatan';
                $isi = "Anda terdaftar sebagai anggota pada kegiatan \"{$judulKegiatan}\".";
            } else {
                [$judul, $isi] = match ($status) {
                    'diajukan' => ['Pengajuan terkirim', "Pengajuan \"{$judulKegiatan}\" menunggu peninjauan."],
                    'direview' => ['Pengajuan sedang ditinjau', "Pengajuan \"{$judulKegiatan}\" sedang ditinjau admin atau dosen."],
                    'direvisi' => ['Pengajuan perlu direvisi', "Pengajuan \"{$judulKegiatan}\" dikembalikan untuk diperbaiki.".$tambahan],
                    'diterima' => ['Pengajuan diterima', "Pengajuan \"{$judulKegiatan}\" telah diterima."],
                    'ditolak' => ['Pengajuan ditolak', "Pengajuan \"{$judulKegiatan}\" ditolak.".$tambahan],
                    'selesai' => ['Kegiatan selesai', "Kegiatan \"{$judulKegiatan}\" telah ditandai selesai."],
                    default => ['Status kegiatan diperbarui', "Status \"{$judulKegiatan}\" diperbarui menjadi {$status}.".$tambahan],
                };
            }

            $waktu = $this->waktu($item->tanggal_status ?? $item->created_at);
            $tujuan = $isAnggota || $isRiwayatKegiatan ? 'kegiatan.show' : 'pengajuan.show';
            $href = Route::has($tujuan) ? route($tujuan, $kegiatan->getKey(), false) : '#';
            $jenis = $isAnggota ? 'tim' : ($isRiwayatKegiatan ? 'kegiatan' : 'pengajuan');

            $hasil[] = $this->item('k-'.$item->getKey(), $jenis, $judul, $isi, $waktu, $href);
        }

        return $hasil;
    }

    /** @return list<array<string, mixed>> */
    private function notifikasiPeristiwa(User $user, int $batas): array
    {
        $event = DB::table('notifikasi_mahasiswa')
            ->where('id_user', $user->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id_notifikasi_mahasiswa')
            ->limit($batas)
            ->get();

        return $event->map(fn ($item) => $this->item(
            'e-'.$item->id_notifikasi_mahasiswa,
            $item->jenis,
            $item->judul,
            $item->pesan,
            $this->waktu($item->created_at),
            $item->tautan ?: '#'
        ))->all();
    }

    /** @return list<array<string, mixed>> */
    private function notifikasiPrestasi(User $user, int $batas): array
    {
        $sudahDitag = DB::table('notifikasi_mahasiswa')
            ->where('id_user', $user->getKey())
            ->where('sumber', 'prestasi')
            ->where('jenis', 'tim')
            ->pluck('id_sumber');
        $prestasi = Prestasi::query()
            ->untukUser($user)
            ->when($sudahDitag->isNotEmpty(), fn ($query) => $query->whereNotIn('id_prestasi', $sudahDitag))
            ->orderByDesc('created_at')
            ->orderByDesc('id_prestasi')
            ->limit($batas)
            ->get();

        $hasil = [];
        foreach ($prestasi as $item) {
            $isAnggota = (int) $item->id_user !== (int) $user->getKey();
            $namaPrestasi = (string) ($item->nama_lomba ?: 'Prestasi #'.$item->getKey());
            if ($isAnggota) {
                $judul = 'Anda ditambahkan ke prestasi';
                $isi = "Anda terdaftar sebagai anggota tim pada prestasi \"{$namaPrestasi}\".";
            } else {
                $judul = 'Prestasi berhasil diajukan';
                $isi = "Prestasi \"{$namaPrestasi}\" telah diajukan.";
            }

            $href = Route::has('mahasiswa.prestasi')
                ? route('mahasiswa.prestasi', ['detail' => $item->getKey()], false)
                : '#';

            $hasil[] = $this->item(
                'p-'.$item->getKey(),
                $isAnggota ? 'tim' : 'prestasi',
                $judul,
                $isi,
                $this->waktu($item->created_at ?? $item->updated_at),
                $href
            );
        }

        return $hasil;
    }

    /** @return list<array<string, mixed>> */
    private function notifikasiBerita(int $batas): array
    {
        $berita = $this->beritaStafQuery()
            ->with('user.dosen')
            ->orderByRaw('coalesce(tanggal_publish, updated_at, created_at) desc')
            ->limit($batas)
            ->get(['id_berita', 'id_user', 'judul_berita', 'isi_berita', 'tanggal_publish', 'updated_at', 'created_at']);

        $hasil = [];
        foreach ($berita as $item) {
            $waktu = $this->waktu($item->tanggal_publish ?? $item->updated_at ?? $item->created_at);
            $pengirim = $item->user?->dosen?->nama ?? $item->user?->email ?? 'Admin atau dosen';
            $isi = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $item->isi_berita)) ?? ''), 180);
            $href = Route::has('publik.berita.show')
                ? route('publik.berita.show', $item->getKey(), false)
                : '#';

            $hasil[] = $this->item(
                'b-'.$item->getKey(),
                'sistem',
                (string) $item->judul_berita,
                "Informasi dari {$pengirim}. {$isi}",
                $waktu,
                $href
            );
        }

        return $hasil;
    }

    private function beritaStafQuery(): Builder
    {
        return Berita::query()
            ->where('status', 'publish')
            ->whereIn('id_user', User::query()->whereIn('id_role', self::PERAN_STAF)->select('id_user'));
    }

    private function waktu(mixed $waktu): Carbon
    {
        return Carbon::parse($waktu)
            ->timezone(config('app.display_timezone', 'Asia/Jakarta'))
            ->locale('id');
    }

    /** @return array<string, mixed> */
    private function item(string $id, string $jenis, string $judul, string $isi, Carbon $waktu, string $href): array
    {
        return [
            'id' => $id,
            'g' => $waktu->isToday() ? 'Hari ini' : $waktu->translatedFormat('j F Y'),
            'type' => $jenis,
            'title' => $judul,
            'body' => $isi,
            'time' => FormatNotifikasi::formatWaktu($waktu),
            'unread' => false,
            'href' => $href,
            'waktu_iso' => $waktu->toIso8601String(),
            '_urut' => $waktu->format('Y-m-d H:i:s.u'),
        ];
    }
}
