<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

class Skim extends Model
{
    protected $table = 'skim';

    protected $primaryKey = 'id_skim';

    protected $fillable = ['nama_skim'];

    public static function untukPengabdian(Builder $query): Builder
    {
        return Schema::hasColumn('skim', 'ranah')
            ? $query->where('ranah', 'pengabdian')
            : $query->where('nama_skim', 'like', 'Pengabdian%');
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(Kegiatan::class, 'id_skim', 'id_skim');
    }
}
