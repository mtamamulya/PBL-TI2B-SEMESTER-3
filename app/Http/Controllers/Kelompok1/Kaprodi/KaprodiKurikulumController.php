<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Kelompok1\Admin\AdminKurikulumController;

/** Kurikulum TRK untuk kaprodi: logika sama dengan admin (lewat API), hanya tampilannya berbeda. */
class KaprodiKurikulumController extends AdminKurikulumController
{
    protected string $tampilan = 'kaprodi.kurikulum';
}
