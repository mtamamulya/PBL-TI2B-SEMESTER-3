<?php

namespace App\BackendKel1\NotifikasiStaf;

use App\Models\Berita;
use App\Models\Timeline;
use App\Models\User;
use App\Support\NotifikasiStaf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/** Menurunkan kejadian notifikasi dari sumber resmi tanpa menggandakan isi ke tabel baru. */
class SumberNotifikasi
{
    public const BATAS_DAFTAR = 50;

    /**
     * Semua kejadian untuk penerima. Riwayat timeline dibaca lengkap agar penentuan
     * pengajuan ulang dan aktor keputusan tetap benar walau kejadian lampau lebih tua.
     *
     * @return list<array<string, mixed>>
     */
    public function kejadian(User $penerima, string $peran): array
    {
        $hasil = array_merge($this->kegiatan($penerima, $peran), $this->berita($penerima, $peran));

        usort($hasil, static fn (array $a, array $b): int => strcmp($b['_urut'], $a['_urut']) ?: strnatcmp($b['id'], $a['id']));

        return array_map(static function (array $item): array {
            unset($item['_urut']);

            return $item;
        }, $hasil);
    }

    /** @return list<array<string, mixed>> */
    public function daftar(User $penerima, string $peran): array
    {
        return $this->berikanStatusBaca(
            array_slice($this->kejadian($penerima, $peran), 0, self::BATAS_DAFTAR),
            $penerima
        );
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

    /** @return list<array<string, mixed>> */
    private function kegiatan(User $penerima, string $peran): array
    {
        // Eager-load semua pengaju pada satu query. Riwayat semua status diperlukan
        // untuk menentukan pendahulu tepat dan pernah tidaknya ada revisi.
        $timeline = Timeline::query()
            ->with(['kegiatan.user.mahasiswa', 'kegiatan.user.dosen', 'kegiatan.user.role'])
            ->orderBy('tanggal_status')->orderBy('id_timeline')->get();

        $pelaku = User::query()->whereIn('id_user', $timeline->pluck('id_user')->filter()->unique())
            ->get(['id_user', 'id_role'])->keyBy('id_user');
        $sebelumnya = [];
        $pernahRevisi = [];
        $hasil = [];

        foreach ($timeline as $baris) {
            $idKegiatan = (int) $baris->id_kegiatan;
            $status = (string) $baris->status;
            $pendahulu = $sebelumnya[$idKegiatan] ?? null;
            $pernahDirevisi = $pernahRevisi[$idKegiatan] ?? false;
            $kegiatan = $baris->kegiatan;
            $aksiSendiri = $baris->id_user !== null
                && (int) $baris->id_user === (int) $penerima->getKey();

            if ($kegiatan && ! $aksiSendiri) {
                $judul = (string) $kegiatan->nama_kegiatan;
                $judulKutip = '"'.$judul.'"';
                $berkas = null;

                if ($peran === 'admin') {
                    if ($status === 'diajukan') {
                        $pengaju = $kegiatan->user;
                        $nama = $pengaju?->mahasiswa?->nama ?? $pengaju?->dosen?->nama ?? $pengaju?->email ?? 'Pengaju';
                        $tipe = ((int) ($pengaju?->id_role ?? 0)) === 4 ? 'Mahasiswa' : 'Dosen';
                        if ($pernahDirevisi) {
                            $berkas = ['Pengajuan diajukan ulang', "{$nama} memperbaiki dan mengajukan ulang {$judulKutip}."];
                        } else {
                            $berkas = ['Pengajuan baru masuk', "Kegiatan {$judulKutip} diajukan oleh {$nama} ({$tipe}) dan menunggu peninjauan."];
                        }
                    } elseif (in_array($status, ['diterima', 'direvisi', 'ditolak'], true) && $pendahulu === 'direview') {
                        // Keputusan Admin juga dapat muncul setelah direview. Bila aktor
                        // dikenal, hanya Kaprodi (role 2) boleh menghasilkan notifikasi ini.
                        $idPelaku = $baris->id_user;
                        $peranPelaku = $idPelaku !== null ? $pelaku->get((int) $idPelaku)?->id_role : null;
                        $kaprodi = $idPelaku === null || $peranPelaku === null || (int) $peranPelaku === 2;
                        if ($kaprodi) {
                            $catatan = trim((string) ($baris->catatan_revisi ?? ''));
                            $tambahan = $catatan === '' ? '' : ' Catatan: '.$catatan;
                            $berkas = match ($status) {
                                'diterima' => ['Kaprodi menyetujui pengajuan', "Surat untuk {$judulKutip} sudah ditandatangani Kaprodi."],
                                'direvisi' => ['Kaprodi mengembalikan pengajuan', "Pengajuan {$judulKutip} dikembalikan untuk direvisi.".$tambahan],
                                'ditolak' => ['Kaprodi menolak pengajuan', "Pengajuan {$judulKutip} ditolak Kaprodi.".$tambahan],
                            };
                        }
                    }
                } elseif ($peran === 'kaprodi' && $status === 'direview') {
                    $berkas = ['Menunggu tanda tangan Anda', "Pengajuan {$judulKutip} disetujui admin dan diteruskan kepada Anda untuk ditandatangani."];
                }

                if ($berkas && $baris->tanggal_status) {
                    $hasil[] = $this->item(
                        'k-'.$baris->id_timeline, 'kegiatan', $berkas[0], $berkas[1],
                        $baris->tanggal_status,
                        $this->tautan($peran.'.pengajuan.show', $idKegiatan)
                    );
                }
            }

            $sebelumnya[$idKegiatan] = $status;
            if ($status === 'direvisi') {
                $pernahRevisi[$idKegiatan] = true;
            }
        }

        return $hasil;
    }

    /** @return list<array<string, mixed>> */
    private function berita(User $penerima, string $peran): array
    {
        $query = Berita::query()->with(['user.mahasiswa', 'user.dosen']);
        if ($peran === 'admin') {
            $query->where('status', 'diajukan');
        } else {
            $query->where('id_user', $penerima->getKey())
                ->whereIn('status', ['publish', 'direvisi', 'revisi', 'ditolak']);
        }

        $hasil = [];
        foreach ($query->get() as $berita) {
            $status = (string) $berita->status;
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

            $waktu = $status === 'publish'
                ? ($berita->tanggal_publish ?? $berita->updated_at ?? $berita->created_at)
                : ($berita->updated_at ?? $berita->created_at);
            if ($waktu) {
                $hasil[] = $this->item(
                    'b-'.$berita->id_berita.'-'.$status,
                    'berita', $judul, $isi, $waktu,
                    $this->tautan($peran.'.berita.show', (int) $berita->id_berita)
                );
            }
        }

        return $hasil;
    }

    private function tautan(string $nama, int $id): string
    {
        return Route::has($nama) ? route($nama, $id, false) : '#';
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
