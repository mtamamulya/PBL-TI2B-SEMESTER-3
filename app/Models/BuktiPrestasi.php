<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class BuktiPrestasi extends Model
{
    protected $table = 'bukti_prestasi';

    protected $primaryKey = 'id_bukti_prestasi';

    protected $fillable = ['id_prestasi', 'id_jenis_dokumen', 'link', 'nama_file'];

    protected static function booted(): void
    {
        static::saved(function (self $bukti) {
            if ($bukti->wasChanged(['link', 'id_jenis_dokumen', 'nama_file']) && Schema::hasTable('prestasi_foto_salinan')) {
                $bukti->fotoSalinan()->delete();
            }
        });
    }

    public function fotoSalinan(): HasOne
    {
        return $this->hasOne(PrestasiFotoSalinan::class, 'id_bukti_prestasi');
    }

    public function prestasi(): BelongsTo
    {
        return $this->belongsTo(Prestasi::class, 'id_prestasi', 'id_prestasi');
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'id_jenis_dokumen', 'id_jenis_dokumen');
    }
}
