<?php

namespace App\Support;

use App\Models\Kegiatan;
use App\Models\Prestasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class PencatatNotifikasiMahasiswa
{
    /** @return list<int> */
    public function penerimaKegiatan(Kegiatan $kegiatan): array
    {
        return collect([(int) $kegiatan->id_user])
            ->merge(DB::table('anggota_kegiatan')
                ->where('id_kegiatan', $kegiatan->getKey())
                ->pluck('id_user')
                ->map(fn ($id) => (int) $id))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /** @return list<int> */
    public function penerimaPrestasi(Prestasi $prestasi): array
    {
        return $prestasi->daftarPenerima()
            ->pluck('id_user')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function kegiatanDitambahkan(Kegiatan $kegiatan): void
    {
        $nama = (string) ($kegiatan->nama_kegiatan ?: 'Kegiatan #'.$kegiatan->getKey());
        $href = $this->href('kegiatan.show', $kegiatan->getKey(), 'kegiatan.index');
        $notifikasi = [
            (int) $kegiatan->id_user => [
                'jenis' => 'kegiatan',
                'judul' => 'Kegiatan ditambahkan ke riwayat',
                'pesan' => "Kegiatan \"{$nama}\" berhasil ditambahkan ke riwayat.",
                'tautan' => $href,
            ],
        ];

        foreach (array_diff($this->penerimaKegiatan($kegiatan), [(int) $kegiatan->id_user]) as $idUser) {
            $notifikasi[$idUser] = [
                'jenis' => 'tim',
                'judul' => 'Anda ditambahkan ke kegiatan',
                'pesan' => "Anda ditambahkan sebagai anggota pada kegiatan \"{$nama}\".",
                'tautan' => $href,
            ];
        }

        $this->catat($notifikasi, 'kegiatan', (int) $kegiatan->getKey(), 'ditambahkan');
    }

    /**
     * @param  list<int>  $penerimaSebelum
     */
    public function kegiatanDiperbarui(
        Kegiatan $kegiatan,
        array $penerimaSebelum,
        string $sumber,
        bool $dikirimUlang = false
    ): void {
        $nama = (string) ($kegiatan->nama_kegiatan ?: 'Kegiatan #'.$kegiatan->getKey());
        $penerimaSesudah = $this->penerimaKegiatan($kegiatan);
        $ditambahkan = array_diff($penerimaSesudah, $penerimaSebelum);
        $dihapus = array_diff($penerimaSebelum, $penerimaSesudah);
        $penerima = $dikirimUlang
            ? $dihapus
            : array_unique([...$penerimaSebelum, ...$penerimaSesudah]);
        $judul = $sumber === 'pengajuan' ? 'Pengajuan diperbarui' : 'Kegiatan diperbarui';
        $hrefAktif = $sumber === 'pengajuan'
            ? $this->href('pengajuan.show', $kegiatan->getKey(), 'pengajuan.index')
            : $this->href('kegiatan.show', $kegiatan->getKey(), 'kegiatan.index');
        $tautanDaftar = $sumber === 'pengajuan'
            ? $this->href('pengajuan.index')
            : $this->href('kegiatan.index');
        $notifikasi = [];

        foreach ($penerima as $idUser) {
            if (in_array($idUser, $ditambahkan, true) && ! $dikirimUlang) {
                $notifikasi[$idUser] = [
                    'jenis' => 'tim',
                    'judul' => $sumber === 'pengajuan' ? 'Anda ditambahkan ke pengajuan' : 'Anda ditambahkan ke kegiatan',
                    'pesan' => "Anda ditambahkan sebagai anggota pada \"{$nama}\".",
                    'tautan' => $hrefAktif,
                ];

                continue;
            }

            $masihTerlibat = in_array($idUser, $penerimaSesudah, true);
            $notifikasi[$idUser] = [
                'jenis' => $sumber,
                'judul' => $judul,
                'pesan' => $sumber === 'pengajuan'
                    ? "Pengajuan \"{$nama}\" telah diperbarui."
                    : "Kegiatan \"{$nama}\" telah diperbarui.",
                'tautan' => $masihTerlibat ? $hrefAktif : $tautanDaftar,
            ];
        }

        $this->catat($notifikasi, $sumber, (int) $kegiatan->getKey(), 'diperbarui');
    }

    public function kegiatanDihapus(Kegiatan $kegiatan, string $sumber = 'pengajuan'): void
    {
        $nama = (string) ($kegiatan->nama_kegiatan ?: 'Kegiatan #'.$kegiatan->getKey());
        $notifikasi = [];
        foreach ($this->penerimaKegiatan($kegiatan) as $idUser) {
            $notifikasi[$idUser] = [
                'jenis' => $sumber,
                'judul' => $sumber === 'pengajuan' ? 'Pengajuan dihapus' : 'Kegiatan dihapus',
                'pesan' => $sumber === 'pengajuan'
                    ? "Pengajuan \"{$nama}\" telah dihapus."
                    : "Kegiatan \"{$nama}\" telah dihapus.",
                'tautan' => $sumber === 'pengajuan'
                    ? $this->href('pengajuan.index')
                    : $this->href('kegiatan.index'),
            ];
        }

        $this->catat($notifikasi, $sumber, (int) $kegiatan->getKey(), 'dihapus');
    }

    public function prestasiDitambahkan(Prestasi $prestasi): void
    {
        $nama = (string) ($prestasi->nama_lomba ?: 'Prestasi #'.$prestasi->getKey());
        $href = $this->href('mahasiswa.prestasi', null, null, ['detail' => $prestasi->getKey()]);
        $notifikasi = [];

        foreach ($this->penerimaPrestasi($prestasi) as $idUser) {
            $isPemilik = (int) $prestasi->id_user === $idUser;
            $notifikasi[$idUser] = [
                'jenis' => $isPemilik ? 'prestasi' : 'tim',
                'judul' => $isPemilik ? 'Prestasi berhasil diajukan' : 'Anda ditambahkan ke prestasi',
                'pesan' => $isPemilik
                    ? "Prestasi \"{$nama}\" telah diajukan."
                    : "Anda terdaftar sebagai anggota tim pada prestasi \"{$nama}\".",
                'tautan' => $href,
            ];
        }

        $this->catat($notifikasi, 'prestasi', (int) $prestasi->getKey(), 'ditambahkan');
    }

    /**
     * @param  list<int>  $penerimaSebelum
     */
    public function prestasiDiperbarui(Prestasi $prestasi, array $penerimaSebelum): void
    {
        $nama = (string) ($prestasi->nama_lomba ?: 'Prestasi #'.$prestasi->getKey());
        $penerimaSesudah = $this->penerimaPrestasi($prestasi);
        $ditambahkan = array_diff($penerimaSesudah, $penerimaSebelum);
        $href = $this->href('mahasiswa.prestasi', null, null, ['detail' => $prestasi->getKey()]);
        $notifikasi = [];

        foreach (array_unique([...$penerimaSebelum, ...$penerimaSesudah]) as $idUser) {
            $isBaru = in_array($idUser, $ditambahkan, true);
            $notifikasi[$idUser] = [
                'jenis' => $isBaru ? 'tim' : 'prestasi',
                'judul' => $isBaru ? 'Anda ditambahkan ke prestasi' : 'Prestasi diperbarui',
                'pesan' => $isBaru
                    ? "Anda ditambahkan ke tim prestasi \"{$nama}\"."
                    : "Prestasi \"{$nama}\" telah diperbarui.",
                'tautan' => in_array($idUser, $penerimaSesudah, true)
                    ? $href
                    : $this->href('mahasiswa.prestasi'),
            ];
        }

        $this->catat($notifikasi, 'prestasi', (int) $prestasi->getKey(), 'diperbarui');
    }

    /**
     * @param  list<int>  $penerima
     */
    public function prestasiDihapus(string $nama, int $idPrestasi, array $penerima): void
    {
        $notifikasi = [];
        foreach ($penerima as $idUser) {
            $notifikasi[$idUser] = [
                'jenis' => 'prestasi',
                'judul' => 'Prestasi dihapus',
                'pesan' => "Prestasi \"{$nama}\" telah dihapus.",
                'tautan' => $this->href('mahasiswa.prestasi'),
            ];
        }

        $this->catat($notifikasi, 'prestasi', $idPrestasi, 'dihapus');
    }

    /**
     * @param  array<int, array{jenis: string, judul: string, pesan: string, tautan: ?string}>  $notifikasi
     */
    private function catat(array $notifikasi, string $sumber, int $idSumber, string $aksi): void
    {
        if ($notifikasi === []) {
            return;
        }

        $idMahasiswa = DB::table('users')
            ->join('roles', 'roles.id_role', '=', 'users.id_role')
            ->whereIn('users.id_user', array_keys($notifikasi))
            ->whereRaw('LOWER(roles.nama_role) = ?', ['mahasiswa'])
            ->pluck('users.id_user')
            ->map(fn ($id) => (int) $id)
            ->all();
        $waktu = now();
        $rows = [];

        foreach ($idMahasiswa as $idUser) {
            $item = $notifikasi[$idUser];
            $rows[] = [
                'id_user' => $idUser,
                'jenis' => $item['jenis'],
                'sumber' => $sumber,
                'id_sumber' => $idSumber,
                'aksi' => $aksi,
                'judul' => $item['judul'],
                'pesan' => $item['pesan'],
                'tautan' => $item['tautan'],
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        }

        if ($rows !== []) {
            DB::table('notifikasi_mahasiswa')->insert($rows);
        }
    }

    private function href(string $route, int|string|null $id = null, ?string $fallback = null, array $query = []): string
    {
        if (Route::has($route)) {
            return route($route, $id === null ? $query : [$id], false);
        }

        return $fallback !== null && Route::has($fallback)
            ? route($fallback, [], false)
            : '#';
    }
}
