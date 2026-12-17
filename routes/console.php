<?php

use App\Repositories\SuratPersetujuanStore;
use App\Support\SalinFotoPrestasi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('surat:impor-ttd {id}', function (SuratPersetujuanStore $store) {
    $id = $this->argument('id');
    if (! ctype_digit($id)) {
        $this->error('Gunakan ID pengajuan berupa angka.');

        return 1;
    }
    try {
        $baru = $store->imporArsip($id);
    } catch (DomainException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info($baru ? 'Tanda tangan asli tersimpan untuk surat ini.' : 'Tanda tangan surat sudah tersimpan.');

    return 0;
})->purpose('Salin arsip tanda tangan asli satu surat dari server persetujuan ke database bersama');

Artisan::command('prestasi:salin-foto {--limit=10}', function (SalinFotoPrestasi $salinFoto) {
    if (! Schema::hasTable('prestasi_foto_salinan')) {
        $this->error('Jalankan migrasi foto Prestasi terlebih dahulu.');

        return 1;
    }

    $jumlah = $salinFoto->jalankan(max(1, min(100, (int) $this->option('limit'))));
    $this->info("Bukti foto Prestasi diproses: {$jumlah}.");

    return 0;
})->purpose('Simpan salinan foto Prestasi dari Google Drive untuk halaman publik');

Schedule::command('prestasi:salin-foto')->everyMinute()->withoutOverlapping(15);
