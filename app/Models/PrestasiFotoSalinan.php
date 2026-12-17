<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrestasiFotoSalinan extends Model
{
    protected $table = 'prestasi_foto_salinan';

    protected $primaryKey = 'id_bukti_prestasi';

    public $incrementing = false;

    public $timestamps = false;

    protected $hidden = ['image_data'];
}
