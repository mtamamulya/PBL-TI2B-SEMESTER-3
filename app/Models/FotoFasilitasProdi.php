<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoFasilitasProdi extends Model
{
    protected $table = 'foto_fasilitas_prodi';

    public $timestamps = false;

    protected $fillable = ['sumber', 'eksternal'];

    protected $casts = ['eksternal' => 'boolean'];

    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(FasilitasProdi::class, 'fasilitas_id');
    }

    public function url(): string
    {
        return $this->eksternal ? $this->sumber : route('fasilitas.foto', $this);
    }
}
