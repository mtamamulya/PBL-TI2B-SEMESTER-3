<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FasilitasProdi extends Model
{
    protected $table = 'fasilitas_prodi';

    protected $fillable = ['nama', 'deskripsi', 'urutan', 'tampil'];

    protected $casts = ['tampil' => 'boolean', 'foto_utama_id' => 'integer', 'urutan' => 'integer'];

    public function foto(): HasMany
    {
        return $this->hasMany(FotoFasilitasProdi::class, 'fasilitas_id')->orderBy('id');
    }
}
