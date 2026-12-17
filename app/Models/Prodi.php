<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prodi extends Model
{
    protected $table = 'prodi';

    protected $primaryKey = 'id_prodi';

    protected $hidden = ['nama_kaprodi', 'nip_kaprodi'];

    protected $fillable = [
        'kode_prodi',
        'nama_prodi',
        'jenjang',
    ];

    public function kurikulum(): HasMany
    {
        return $this->hasMany(Kurikulum::class, 'id_prodi', 'id_prodi');
    }

    public function enrollmentTingkatKelas(): HasMany
    {
        return $this->hasMany(EnrollmentTingkatKelas::class, 'id_prodi', 'id_prodi');
    }
}
