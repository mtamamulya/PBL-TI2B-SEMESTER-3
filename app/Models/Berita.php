<?php

namespace App\Models;

use App\BackendKel2\Workflow\HasWorkflow;
use App\BackendKel2\Workflow\Workflowable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Berita extends Model implements Workflowable
{
    use HasWorkflow;

    public const STATUSES = ['draft', 'diajukan', 'direvisi', 'revisi', 'ditolak', 'publish'];

    protected $table = 'berita';

    protected $primaryKey = 'id_berita';

    protected $fillable = [
        'id_kegiatan',
        'id_prestasi',
        'id_user',
        'id_kategori',
        'sumber_kegiatan',
        'kategori_berita',
        'nama_kegiatan_terkait',
        'judul_berita',
        'isi_berita',
        'status',
        'tanggal_publish',
        'sampul',
        'sampul_data',
        'sampul_mime',
        'catatan_revisi',
    ];

    protected $hidden = [
        'sampul_data',
        'sampul_mime',
    ];

    protected $appends = [
        'sampul_url',
    ];

    protected $casts = [
        'tanggal_publish' => 'datetime',
    ];

    public static function workflowKey(): string
    {
        return 'berita';
    }

    public function workflowOwnerId(): int|string|null
    {
        return $this->id_user;
    }

    public function getSampulUrlAttribute(): ?string
    {
        if ($this->getAttribute('sampul_data') !== null) {
            return route('berita.sampul', ['berita' => $this->getKey()], false);
        }

        $path = $this->sampul;
        if (! $path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = preg_replace('#^/?storage/#', '', $path) ?? $path;

        return asset('storage/'.ltrim($path, '/'), false);
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function gambarBerita(): HasMany
    {
        return $this->hasMany(GambarBerita::class, 'id_berita', 'id_berita');
    }
}
