<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'id_role',
        'email',
        'password',
        'status',
        'foto_profil',
        'tanda_tangan_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->dosen?->nama
            ?? $this->mahasiswa?->nama
            ?? $this->email;
    }

    public function urlFotoProfil(): ?string
    {
        $fotoTersimpan = $this->relationLoaded('fotoProfilTersimpan')
            ? $this->getRelation('fotoProfilTersimpan')
            : $this->fotoProfilTersimpan()->first(['id_user']);

        if ($fotoTersimpan || $this->pathFotoProfilLokal() !== null) {
            return route('profile-photos.show', ['user' => $this->getKey()]);
        }

        $foto = $this->foto_profil;
        if (! $foto || str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
            return $foto ?: null;
        }

        $path = ltrim($foto, '/');

        return str_starts_with($path, 'storage/') ? '/'.$path : '/storage/'.$path;
    }

    public function pathFotoProfilLokal(): ?string
    {
        $path = ltrim($this->foto_profil ?? '', '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return preg_match('/\Afoto-profil\/[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp)\z/i', $path) === 1
            ? $path : null;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'boolean',
            'last_login' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class, 'id_user', 'id_user');
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'id_user', 'id_user');
    }

    public function fotoProfilTersimpan(): HasOne
    {
        return $this->hasOne(UserProfilePhoto::class, 'id_user', 'id_user');
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(Kegiatan::class, 'id_user', 'id_user');
    }

    public function anggotaKegiatan(): HasMany
    {
        return $this->hasMany(AnggotaKegiatan::class, 'id_user', 'id_user');
    }

    public function akreditasi(): HasMany
    {
        return $this->hasMany(Akreditasi::class, 'id_user', 'id_user');
    }

    public function latestSuccessfulLoginAt(): ?Carbon
    {
        $createdAt = DB::table('login_logs')
            ->where('id_user', $this->getKey())
            ->where('successful', true)
            ->max('created_at');

        $lastLoginAt = $this->last_login;
        $latestSuccessfulLoginAt = $createdAt
            ? Carbon::parse($createdAt)->timezone(config('app.timezone'))
            : null;

        if ($lastLoginAt && (! $latestSuccessfulLoginAt || $lastLoginAt->greaterThan($latestSuccessfulLoginAt))) {
            return $lastLoginAt;
        }

        return $latestSuccessfulLoginAt;
    }
}
