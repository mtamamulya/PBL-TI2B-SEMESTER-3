<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EnrollmentKelasMataKuliah extends Model
{
    use SoftDeletes;

    protected $table = 'enrollment_kelas_mata_kuliah';

    protected $primaryKey = 'id_enrollment_kelas_mk';

    protected $fillable = [
        'id_enrollment_tingkat_kelas',
        'id_enrollment_mk',
        'id_dosen',
    ];

    public function enrollmentTingkatKelas(): BelongsTo
    {
        return $this->belongsTo(EnrollmentTingkatKelas::class, 'id_enrollment_tingkat_kelas', 'id_enrollment_tingkat_kelas');
    }

    public function enrollmentMataKuliah(): BelongsTo
    {
        return $this->belongsTo(EnrollmentMataKuliah::class, 'id_enrollment_mk', 'id_enrollment_mk');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id_dosen');
    }

    public function pengajaran(): HasMany
    {
        return $this->hasMany(Pengajaran::class, 'id_enrollment_kelas_mk', 'id_enrollment_kelas_mk');
    }

    public function scopeUntukDosen(Builder $query, int $idDosen): Builder
    {
        return $query->where(fn ($q) => $q->where('id_dosen', $idDosen)
            ->orWhereHas('pengganti', fn ($g) => $g->where('id_dosen', $idDosen)));
    }

    public function pengganti(): HasMany
    {
        return $this->hasMany(PenggantiPengajaran::class, 'id_penugasan', 'id_enrollment_kelas_mk');
    }
}
