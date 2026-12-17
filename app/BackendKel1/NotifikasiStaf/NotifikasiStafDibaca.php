<?php

namespace App\BackendKel1\NotifikasiStaf;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiStafDibaca extends Model
{
    protected $table = 'notifikasi_staf_dibaca';

    protected $primaryKey = 'id_notifikasi_staf_dibaca';

    public $timestamps = false;

    protected $fillable = ['id_user', 'kunci', 'dibaca_pada'];

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
