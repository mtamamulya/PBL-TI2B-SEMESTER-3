<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DosenFotoPublik extends Model
{
    protected $table = 'dosen_foto_publik';

    protected $primaryKey = 'id_dosen';

    public $incrementing = false;

    protected $hidden = ['image_data'];

    public const MIME = ['image/jpeg', 'image/png', 'image/webp'];
}
