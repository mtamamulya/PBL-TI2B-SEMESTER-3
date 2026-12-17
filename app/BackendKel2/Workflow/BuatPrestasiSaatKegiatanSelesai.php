<?php

namespace App\BackendKel2\Workflow;

use App\Models\Kegiatan;
use App\Support\TingkatPrestasi;
use Illuminate\Support\Facades\DB;

class BuatPrestasiSaatKegiatanSelesai
{
    public function handle(StatusChanged $event): void
    {
        if (! $event->became(KegiatanWorkflow::KEY, 'selesai')) {
            return;
        }

        $kegiatan = $event->subject;
        if (! $kegiatan instanceof Kegiatan) {
            return;
        }

        // Idempoten: jangan duplikasi jika prestasi untuk kegiatan ini sudah dibuat
        if (DB::table('prestasi')->where('id_kegiatan', $kegiatan->id_kegiatan)->exists()) {
            return;
        }

        $tingkat = TingkatPrestasi::label($kegiatan->nilaiIsian('tingkat_kejuaraan') ?? $kegiatan->nilaiIsian('tingkat') ?? $kegiatan->nilaiIsian('level'));

        DB::table('prestasi')->insert([
            'id_user' => $kegiatan->id_user,
            'created_by' => $event->actor?->getKey() ?? $kegiatan->id_user,
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'nama_lomba' => $kegiatan->nama_kegiatan,
            'penyelenggara' => $kegiatan->nilaiIsian('penyelenggara') ?? '-',
            'lokasi' => $kegiatan->nilaiIsian('lokasi') ?? '-',
            'tingkat_kejuaraan' => strtolower($tingkat ?: 'Tidak Berlaku'),
            'capaian' => $kegiatan->nilaiIsian('capaian') ?? 'Peserta',
            'jenis_prestasi' => 'akademik',
            'tanggal_mulai' => $kegiatan->nilaiIsian('tanggal_mulai') ?? now()->toDateString(),
            'tanggal_selesai' => $kegiatan->nilaiIsian('tanggal_selesai') ?? now()->toDateString(),
            'bentuk_partisipasi' => $kegiatan->anggota()->count() > 1 ? 'tim' : 'individu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
