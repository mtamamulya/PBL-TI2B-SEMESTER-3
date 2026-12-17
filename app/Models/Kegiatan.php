<?php

namespace App\Models;

use App\BackendKel2\Workflow\HasWorkflow;
use App\BackendKel2\Workflow\Workflowable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class Kegiatan extends Model implements Workflowable
{
    use HasWorkflow {
        timeline as workflowTimeline;
    }

    public const ACTIVE_SUBMISSION_STATUSES = ['diajukan', 'direview', 'diterima', 'direvisi'];

    protected $table = 'kegiatan';

    protected $primaryKey = 'id_kegiatan';

    protected $fillable = [
        'id_kategori', 'id_user', 'id_skim', 'id_kelompok_bidang',
        'nama_kegiatan', 'dosen_pendamping', 'nomor_sk', 'tanggal_sk',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
        ];
    }

    public static function workflowKey(): string
    {
        return 'kegiatan';
    }

    public function workflowOwnerId(): int|string|null
    {
        return $this->id_user;
    }

    protected static function booted(): void
    {
        static::updating(function (self $activity) {
            if ($activity->isDirty('id_kategori') && $activity->detail()->exists()) {
                throw ValidationException::withMessages(['id_kategori' => 'Kategori kegiatan yang sudah memiliki jawaban tidak dapat langsung diubah.']);
            }
        });
    }

    public function statusTerkini(): HasOne
    {
        return $this->hasOne(Timeline::class, 'id_kegiatan', 'id_kegiatan')
            ->latestOfMany('tanggal_status');
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(Timeline::class, 'id_kegiatan', 'id_kegiatan')
            ->orderBy('tanggal_status')->orderBy('id_timeline');
    }

    public function scopeUntukUser(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $q) => $q->where('id_user', $user->getKey())
            ->orWhereHas('anggota', fn (Builder $q) => $q->where('id_user', $user->getKey())));
    }

    /** Hanya pengajuan mahasiswa yang sudah dikirim ke pembimbing ini. */
    public function scopeBimbinganDosen(Builder $query, User $user): Builder
    {
        $nama = trim((string) $user->dosen?->nama);
        // Form lama menyimpan nama. Jangan cocokkan nama ambigu atau sebagian.
        if ($nama === '' || Dosen::where('nama', $nama)->count() !== 1) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('user.mahasiswa')
            ->whereHas('kategori', fn ($q) => $q->butuhSurat())
            ->whereHas('timeline', fn ($q) => $q->where('status', 'diajukan'))
            ->where(function (Builder $q) use ($nama) {
                $q->where('dosen_pendamping', $nama)
                    ->orWhereHas('detail', fn ($d) => $d->where('isian', $nama)
                        ->whereHas('isianKategori', fn ($field) => $field->whereIn(
                            DB::raw("LOWER(TRIM(REPLACE(input, '_', ' ')))"), ['dosen pembimbing', 'dosen pendamping', 'advisor', 'advisors', 'supervisor', 'supervisors']
                        )));
            });
    }

    public function scopePenelitianDosen(Builder $query): Builder
    {
        return $query->whereHas('kategori', fn (Builder $kategori) => $kategori
            ->where('nama_kategori', 'like', 'Penelitian%')
            ->whereHas('jenisKegiatan', fn (Builder $jenis) => $jenis->where('nama_jenis_kegiatan', 'Kegiatan Dosen')));
    }

    public function scopePengajuanAktif(Builder $query): Builder
    {
        return $query->whereHas('statusTerkini', fn (Builder $status) => $status
            ->whereIn('status', self::ACTIVE_SUBMISSION_STATUSES));
    }

    public function scopeUntukPrestasi(Builder $query, ?User $pemilik): Builder
    {
        return $query->untukUser($pemilik)->where(function (Builder $opsi) use ($pemilik) {
            $opsi->whereHas('statusTerkini', fn (Builder $status) => $status->whereIn('status', ['diterima', 'selesai']));

            // Draf surat juga bisa belum memiliki timeline.
            if (strtolower($pemilik?->role?->nama_role ?? '') === 'dosen') {
                $opsi->orWhere(fn (Builder $langsung) => $langsung->whereDoesntHave('timeline')
                    ->whereHas('kategori', fn (Builder $kategori) => $kategori->where('kebutuhan', 'kegiatan')));
            }
        });
    }

    /** Satu baris per kegiatan, termasuk kegiatan yang belum memiliki tanggal. */
    public static function tabelDenganTanggal(): QueryBuilder
    {
        // Older installations still retain physical date columns. Exclude them
        // so the derived table exposes each detail-based date exactly once.
        $columns = array_map(
            fn (string $column) => 'kegiatan.'.$column,
            array_values(array_diff(Schema::getColumnListing('kegiatan'), ['tanggal_mulai', 'tanggal_selesai']))
        );
        $kegiatan = DB::table('kegiatan')->select($columns);
        foreach (['tanggal_mulai', 'tanggal_selesai'] as $input) {
            $aliases = $input === 'tanggal_mulai'
                ? ['tanggal', 'tanggal mulai', 'tanggal mulai kegiatan', 'tanggal mulai pelaksanaan', 'tanggal pelaksanaan', 'tanggal kegiatan', 'waktu mulai', 'start date']
                : ['tanggal selesai', 'tanggal selesai kegiatan', 'tanggal selesai pelaksanaan', 'waktu selesai', 'end date'];
            $tanggal = DB::table('detail_kegiatan as d')
                ->join('isian_kategori as i', 'i.id_isian_kategori', '=', 'd.id_isian_kategori')
                ->whereColumn('d.id_kegiatan', 'kegiatan.id_kegiatan')
                ->whereIn(DB::raw("LOWER(REPLACE(REPLACE(TRIM(i.input), '_', ' '), '-', ' '))"), $aliases)
                ->whereNotNull('d.isian')
                ->whereRaw("TRIM(d.isian) <> ''")
                ->orderBy('d.id_detail_kegiatan')->limit(1)->select('d.isian');
            $kegiatan->selectSub($tanggal, $input);
        }

        return $kegiatan;
    }

    public function scopeDenganTanggal(Builder $query): Builder
    {
        return $query->fromSub(self::tabelDenganTanggal(), 'kegiatan');
    }

    private function tanggalDetail(string $input): ?Carbon
    {
        $nilai = $this->nilaiIsian($input);
        if (! is_string($nilai) || trim($nilai) === '') {
            $nilai = $this->attributes[$input] ?? null;
        }

        return is_string($nilai) && Carbon::hasFormat($nilai, 'Y-m-d')
            ? Carbon::createFromFormat('!Y-m-d', $nilai)
            : null;
    }

    public function getTanggalMulaiAttribute(): ?Carbon
    {
        return $this->tanggalDetail('tanggal_mulai');
    }

    public function getTanggalSelesaiAttribute(): ?Carbon
    {
        return $this->tanggalDetail('tanggal_selesai');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori');
    }

    public function skim(): BelongsTo
    {
        return $this->belongsTo(Skim::class, 'id_skim', 'id_skim');
    }

    public function kelompokBidang(): BelongsTo
    {
        return $this->belongsTo(KelompokBidang::class, 'id_kelompok_bidang', 'id_kelompok_bidang');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailKegiatan::class, 'id_kegiatan', 'id_kegiatan')->orderBy('id_detail_kegiatan');
    }

    public function prestasi(): HasMany
    {
        return $this->hasMany(Prestasi::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function berita(): HasMany
    {
        return $this->hasMany(Berita::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function nilaiIsian(string $input): ?string
    {
        $details = $this->relationLoaded('detail') ? $this->detail : $this->detail()->with('isianKategori')->get();
        $identitas = $this->identitasIsian($input);

        return $details->first(fn ($detail) => $detail->isianKategori
            && $this->identitasIsian($detail->isianKategori->input) === $identitas)?->isian;
    }

    private function identitasIsian(string $input): string
    {
        $identitas = mb_strtolower(trim(preg_replace('/[\s_-]+/u', ' ', $input) ?? $input));
        $identitas = trim(preg_replace('/\s*\((?:optional|opsional)\)\s*$/u', '', $identitas) ?? $identitas);
        $kata = trim(preg_replace('/[^\pL\pN]+/u', ' ', $identitas) ?? $identitas);

        if (preg_match('/\b(penyelenggara|organizer|organiser|perusahaan|instansi|organisasi|tempat magang)\b/u', $kata) === 1) {
            return 'penyelenggara';
        }

        if ($kata === 'tanggal') {
            return 'tanggal mulai';
        }

        if (preg_match('/\b(selesai|berakhir|akhir|end)\b/u', $kata) === 1
            && preg_match('/\b(tanggal|waktu|date|end)\b/u', $kata) === 1) {
            return 'tanggal selesai';
        }

        if (preg_match('/\b(mulai|awal|start|pelaksanaan|kegiatan)\b/u', $kata) === 1
            && preg_match('/\b(tanggal|waktu|date|start)\b/u', $kata) === 1) {
            return 'tanggal mulai';
        }

        return $kata;
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'id_kegiatan')->orderBy('id_dokumen');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaKegiatan::class, 'id_kegiatan');
    }
}
