<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfilePhoto extends Model
{
    protected $table = 'user_profile_photos';

    protected $primaryKey = 'id_user';

    public $incrementing = false;

    protected $fillable = [
        'id_user',
        'image_data',
        'mime_type',
    ];

    protected $hidden = [
        'image_data',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
