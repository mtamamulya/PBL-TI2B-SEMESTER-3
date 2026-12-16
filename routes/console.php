<?php

use App\Repositories\SuratPersetujuanStore;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
