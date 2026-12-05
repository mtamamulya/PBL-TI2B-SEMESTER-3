<?php

namespace App\BackendKel1\NotifikasiStaf;

use App\Models\Berita;
use App\Models\Timeline;
use App\Models\User;
use App\Support\NotifikasiStaf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/** Menurunkan kejadian notifikasi dari sumber resmi tanpa menggandakan isi ke tabel baru. */
class SumberNotifikasi
{
    public const BATAS_DAFTAR = 50;

    /**
     * Semua kejadian, termasuk di luar batas daftar, untuk baca-semua.
     *
     * @return list<array<string, mixed>>
     */
    public function kejadian(User $penerima, string $peran): array
    {
        return $this->ambilKejadian($penerima, $peran, null, false);
    }

    /** @return list<array<string, mixed>> */
    public function daftar(User $penerima, string $peran): array
    {
        return $this->berikanStatusBaca(
            $this->ambilKejadian($penerima, $peran, self::BATAS_DAFTAR, false),
            $penerima
        );
    }

    public function jumlahBelumDibaca(User $penerima, string $peran): int
    {
        $daftar = $this->berikanStatusBaca(
            $this->ambilKejadian($penerima, $peran, self::BATAS_DAFTAR, true),
            $penerima
        );

        return count(array_filter($daftar, static fn (array $item): bool => $item['unread']));
    }

    /**
     * Ambil paling banyak N kandidat valid per sumber sebelum memilih N terbaru
     * gabungan. Tidak ada penyaringan unread sebelum pemotongan daftar.
     *
     * @return list<array<string, mixed>>
     */
    private function ambilKejadian(User $penerima, string $peran, ?int $batas, bool $ringkas): array
    {
        $hasil = array_merge(
            $this->kegiatan($penerima, $peran, $batas, $ringkas),
            $this->berita($penerima, $peran, $batas, $ringkas)
        );

        usort($hasil, static fn (array $a, array $b): int => strcmp($b['_urut'], $a['_urut']) ?: strnatcmp($b['id'], $a['id']));
        if ($batas !== null) {
            $hasil = array_slice($hasil, 0, $batas);
        }

        return array_map(static function (array $item): array {
            unset($item['_urut']);

            return $item;
        }, $hasil);
    }

    /** @param list<array<string, mixed>> $kejadian
     * @return list<array<string, mixed>>
     */
    public function berikanStatusBaca(array $kejadian, User $penerima): array
    {
        if ($kejadian === []) {
            return [];
        }

        $kunci = array_column($kejadian, 'id');
        $dibaca = NotifikasiStafDibaca::query()
            ->where('id_user', $penerima->getKey())
            ->whereIn('kunci', $kunci)
            ->pluck('kunci')->flip();
        $batas = now()->subDays(30);

        foreach ($kejadian as &$item) {
            $item['unread'] = ! $dibaca->has($item['id'])
                && Carbon::parse($item['waktu_iso'])->greaterThan($batas);
        }
        unset($item);

        return $kejadian;
    }

    /** Kandidat valid sebelum LIMIT; riwayat diperiksa di database, bukan dimuat ke PHP. */
    private function kandidatTimeline(User $penerima, string $peran): Builder
    {
        $query = Timeline::query()
            ->whereHas('kegiatan')
            ->whereNotNull('timeline.tanggal_status')
            ->where(fn ($q) => $q->whereNull('timeline.id_user')->orWhere('timeline.id_user', '!=', $penerima->getKey()));

        if ($peran === 'admin') {
            $query->where(function ($q) {
                $q->where('timeline.status', 'diajukan')->orWhere(function ($keputusan) {
                    $keputusan->whereIn('timeline.status', ['diterima', 'direvisi', 'ditolak'])
                        // Pendahulu harus benar-benar tepat, termasuk jika waktunya sama.
                        ->whereRaw('(select sebelumnya.status from timeline as sebelumnya
                            where sebelumnya.id_kegiatan = timeline.id_kegiatan
                            and (sebelumnya.tanggal_status < timeline.tanggal_status
                                or (sebelumnya.tanggal_status = timeline.tanggal_status
                                    and sebelumnya.id_timeline < timeline.id_timeline))
                            order by sebelumnya.tanggal_status desc, sebelumnya.id_timeline desc
                            limit 1) = ?', ['direview'])
                        // Aktor null/tidak dikenal tetap mengikuti fallback riwayat lama.
                        ->whereNotExists(function ($pelaku) {
                            $pelaku->selectRaw('1')->from('users as pelaku')
                                ->whereColumn('pelaku.id_user', 'timeline.id_user')
                                ->where('pelaku.id_role', '!=', 2);
                        });
                });
            });
        } else {
            $query->where('timeline.status', 'direview');
        }

        return $query->orderByDesc('timeline.tanggal_status')->orderByDesc('timeline.id_timeline');
    }

    /** @return list<array<string, mixed>> */
    private function kegiatan(User $penerima, string $peran, ?int $batas, bool $ringkas): array
    {
        $query = $this->kandidatTimeline($penerima, $peran)
            ->select(['timeline.id_timeline', 'timeline.tanggal_status']);
        if ($batas !== null) {
            $query->limit($batas);
        }

        if (! $ringkas) {
            $query->addSelect(['timeline.id_kegiatan', 'timeline.status', 'timeline.catatan_revisi'])
                ->with(['kegiatan.user.mahasiswa', 'kegiatan.user.dosen']);
            if ($peran === 'admin') {
                // Revisi lama hanya diperlukan untuk menentukan judul/isi pengajuan.
                $query->selectRaw('case when timeline.status = ? and exists (
                    select 1 from timeline as revisi
                    where revisi.id_kegiatan = timeline.id_kegiatan and revisi.status = ?
                    and (revisi.tanggal_status < timeline.tanggal_status
                        or (revisi.tanggal_status = timeline.tanggal_status
                            and revisi.id_timeline < timeline.id_timeline))
                    ) then 1 else 0 end as pernah_direvisi', ['diajukan', 'direvisi']);
            }
        }

        $hasil = [];
        foreach ($query->get() as $baris) {
            $id = 'k-'.$baris->id_timeline;
            if ($ringkas) {
                $hasil[] = $this->metadata($id, $baris->tanggal_status);

                continue;
            }

            $kegiatan = $baris->kegiatan;
            if (! $kegiatan) {
                continue;
            }

            $judulKutip = '"'.(string) $kegiatan->nama_kegiatan.'"';
            $status = (string) $baris->status;
            if ($peran === 'kaprodi') {
                $berkas = ['Menunggu tanda tangan Anda', "Pengajuan {$judulKutip} disetujui admin dan diteruskan kepada Anda untuk ditandatangani."];
            } elseif ($status === 'diajukan') {
                $pengaju = $kegiatan->user;
                $nama = $pengaju?->mahasiswa?->nama ?? $pengaju?->dosen?->nama ?? $pengaju?->email ?? 'Pengaju';
                $tipe = ((int) ($pengaju?->id_role ?? 0)) === 4 ? 'Mahasiswa' : 'Dosen';
                if ($baris->pernah_direvisi) {
                    $berkas = ['Pengajuan diajukan ulang', "{$nama} memperbaiki dan mengajukan ulang {$judulKutip}."];
                } else {
                    $berkas = ['Pengajuan baru masuk', "Kegiatan {$judulKutip} diajukan oleh {$nama} ({$tipe}) dan menunggu peninjauan."];
                }
            } else {
                $catatan = trim((string) ($baris->catatan_revisi ?? ''));
                $tambahan = $catatan === '' ? '' : ' Catatan: '.$catatan;
                $berkas = match ($status) {
                    'diterima' => ['Kaprodi menyetujui pengajuan', "Surat untuk {$judulKutip} sudah ditandatangani Kaprodi."],
                    'direvisi' => ['Kaprodi mengembalikan pengajuan', "Pengajuan {$judulKutip} dikembalikan untuk direvisi.".$tambahan],
                    'ditolak' => ['Kaprodi menolak pengajuan', "Pengajuan {$judulKutip} ditolak Kaprodi.".$tambahan],
                };
            }

            $hasil[] = $this->item(
                $id, 'kegiatan', $berkas[0], $berkas[1], $baris->tanggal_status,
                $this->tautan($peran.'.pengajuan.show', (int) $baris->id_kegiatan)
            );
        }

        return $hasil;
    }

    /** @return list<array<string, mixed>> */
    private function berita(User $penerima, string $peran, ?int $batas, bool $ringkas): array
    {
        $query = Berita::query()->select(['id_berita', 'status', 'tanggal_publish', 'updated_at', 'created_at']);
        if ($peran === 'admin') {
            $query->where('status', 'diajukan');
        } else {
            $query->where('id_user', $penerima->getKey())
                ->whereIn('status', ['publish', 'direvisi', 'revisi', 'ditolak']);
        }

        $waktuSql = "case when status = 'publish' then coalesce(tanggal_publish, updated_at, created_at)
            else coalesce(updated_at, created_at) end";
        $query->whereRaw('('.$waktuSql.') is not null')
            ->orderByRaw($waktuSql.' desc')->orderByDesc('id_berita');
        if ($batas !== null) {
            $query->limit($batas);
        }
        if (! $ringkas) {
            $query->addSelect(['id_user', 'judul_berita', 'catatan_revisi']);
            if ($peran === 'admin') {
                $query->with(['user.mahasiswa', 'user.dosen']);
            }
        }

        $hasil = [];
        foreach ($query->get() as $berita) {
            $status = (string) $berita->status;
            $id = 'b-'.$berita->id_berita.'-'.$status;
            $waktu = $status === 'publish'
                ? ($berita->tanggal_publish ?? $berita->updated_at ?? $berita->created_at)
                : ($berita->updated_at ?? $berita->created_at);
            if (! $waktu) {
                continue;
            }
            if ($ringkas) {
                $hasil[] = $this->metadata($id, $waktu);

                continue;
            }
            $judulKutip = '"'.(string) $berita->judul_berita.'"';
            $catatan = trim((string) ($berita->catatan_revisi ?? ''));
            $tambahan = $catatan === '' ? '' : ' Catatan: '.$catatan;

            if ($peran === 'admin') {
                $pengaju = $berita->user;
                $nama = $pengaju?->mahasiswa?->nama ?? $pengaju?->dosen?->nama ?? $pengaju?->email ?? 'Pengaju';
                $judul = 'Berita menunggu tinjauan';
                $isi = "Berita {$judulKutip} diajukan oleh {$nama} dan menunggu tinjauan.";
            } elseif ($status === 'publish') {
                $judul = 'Berita Anda dipublikasikan';
                $isi = "Berita {$judulKutip} telah ditinjau admin dan dipublikasikan.";
            } elseif (in_array($status, ['direvisi', 'revisi'], true)) {
                $judul = 'Berita Anda perlu direvisi';
                $isi = "Berita {$judulKutip} dikembalikan admin.".$tambahan;
            } else {
                $judul = 'Berita Anda ditolak';
                $isi = "Berita {$judulKutip} ditolak admin.".$tambahan;
            }

            $hasil[] = $this->item(
                $id, 'berita', $judul, $isi, $waktu,
                $this->tautan($peran.'.berita.show', (int) $berita->id_berita)
            );
        }

        return $hasil;
    }

    private function tautan(string $nama, int $id): string
    {
        return Route::has($nama) ? route($nama, $id, false) : '#';
    }

    /** @return array<string, mixed> */
    private function metadata(string $id, Carbon|string $waktu): array
    {
        $tanggal = $waktu instanceof Carbon ? $waktu : Carbon::parse($waktu);

        return [
            'id' => $id,
            'waktu_iso' => $tanggal->toIso8601String(),
            '_urut' => $tanggal->format('Y-m-d H:i:s.u'),
        ];
    }

    /** @return array<string, mixed> */
    private function item(string $id, string $jenis, string $judul, string $isi, Carbon|string $waktu, string $href): array
    {
        $tanggal = $waktu instanceof Carbon ? $waktu->copy()->locale('id') : Carbon::parse($waktu)->locale('id');

        return [
            'id' => $id,
            'type' => $jenis,
            'title' => $judul,
            'body' => $isi,
            'time' => NotifikasiStaf::formatWaktu($tanggal),
            'g' => NotifikasiStaf::kelompokWaktu($tanggal),
            'unread' => false,
            'href' => $href,
            'waktu_iso' => $tanggal->toIso8601String(),
            '_urut' => $tanggal->format('Y-m-d H:i:s.u'),
        ];
    }
}
