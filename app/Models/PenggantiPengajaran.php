<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PenggantiPengajaran extends Model
{
    use SoftDeletes;

    protected $table = 'pengganti_pengajaran';

    protected $primaryKey = 'id_pengganti';

    protected $fillable = [
        'id_penugasan',
        'id_dosen',
        'pertemuan_mulai',
        'pertemuan_sampai',
    ];

    protected function casts(): array
    {
        return [
            'id_penugasan' => 'integer',
            'id_dosen' => 'integer',
            'pertemuan_mulai' => 'integer',
            'pertemuan_sampai' => 'integer',
        ];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(EnrollmentKelasMataKuliah::class, 'id_penugasan', 'id_enrollment_kelas_mk');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id_dosen');
    }
}
