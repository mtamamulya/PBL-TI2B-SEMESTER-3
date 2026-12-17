<?php

namespace App\Http\Controllers;

use App\BackendKel1\KategoriKegiatan\PilihanBaku;
use App\Models\IsianKategori;
use App\Models\JenisDokumen;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Skim;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\PencatatNotifikasiMahasiswa;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KegiatanController extends Controller
{
    public function index(Request $request)
    {
        $isDosen = $request->routeIs('dosen.*');
        $kegiatan = Kegiatan::untukUser($request->user())
            ->with(['kategori.jenisKegiatan', 'statusTerkini', 'detail.isianKategori', 'prestasi', 'dokumen.jenisDokumen', 'anggota.user.mahasiswa', 'anggota.user.dosen'])
            ->withCount('anggota')->denganTanggal()->orderByDesc('id_kegiatan')->get();
        $allActivities = $kegiatan->map(function ($k) use ($isDosen) {
            $members = $k->anggota->map(fn ($member) => [
                'name' => $member->user?->mahasiswa?->nama ?? $member->user?->dosen?->nama ?? $member->user?->email ?? '—',
                'role' => $member->peran,
            ])->values();
            $penyelenggara = $k->nilaiIsian('penyelenggara');
            $lokasi = $k->nilaiIsian('lokasi');
            if ($members->isEmpty() && $k->nilaiIsian('anggota')) {
                $members = collect(json_decode($k->nilaiIsian('anggota'), true) ?? []);
            }

            $editable = $isDosen ? $this->canEdit($k) : $this->canStudentEdit($k);

            return [
                'id' => $isDosen ? $k->getKey() : 'kegiatan-'.$k->getKey(),
                'category_id' => (int) $k->id_kategori,
                'name' => $k->nama_kegiatan,
                'peran' => (int) $k->id_user === (int) auth()->id() ? 'Ketua' : 'Anggota',
                'editable' => $editable,
                'edit_url' => ! $isDosen && $editable ? route('kegiatan.edit', $k->getKey()) : null,
                'type' => $k->kategori?->nama_kategori ?? '—',
                'date' => $k->tanggal_mulai?->locale('id')->translatedFormat('d M Y') ?? '—',
                'raw_date' => $k->tanggal_mulai?->toDateString() ?? '',
                'submitted_date' => $k->created_at?->locale('id')->translatedFormat('d M Y') ?? '—',
                'submitted_raw_date' => $k->created_at?->toDateString() ?? '',
                'status' => match ($k->statusTerkini?->status) {
                    'diajukan' => 'Diajukan',
                    'direview' => 'Direview',
                    'diterima' => 'Disetujui',
                    'direvisi' => $isDosen ? 'Direvisi' : 'Perlu revisi',
                    'ditolak' => 'Ditolak',
                    'selesai' => 'Selesai',
                    default => 'Tercatat',
                },
                'note' => $k->nilaiIsian('deskripsi') ?? $k->statusTerkini?->catatan_revisi,
                'capaian' => $k->nilaiIsian('posisi_dalam_kegiatan') ?? '—',
                'tingkat' => ucfirst($k->nilaiIsian('tingkat_kejuaraan') ?? '—'),
                'penyelenggara' => filled($penyelenggara) ? $penyelenggara : ($lokasi ?: '—'),
                'lokasi' => filled($penyelenggara) ? ($lokasi ?: '—') : '—',
                'jenis' => $k->prestasi->first()?->jenis_prestasi ?? $k->nilaiIsian('jenis_prestasi') ?? '—',
                'bentuk' => $k->nilaiIsian('bentuk_partisipasi') ?? ($k->anggota_count > 1 ? 'Tim' : 'Individu'),
                'detail_url' => $isDosen ? route('dosen.kegiatan.show', $k->getKey()) : route('kegiatan.show', $k->getKey()),
                'edit_url' => $isDosen
                    ? ($this->canEdit($k) ? route('dosen.kegiatan.edit', $k->getKey()) : null)
                    : ($this->canStudentEdit($k) ? route('kegiatan.edit', $k->getKey()) : null),
                'file_name' => $k->dokumen->first()?->nama_file,
                'members' => $members,
                'documents' => $k->dokumen->map(fn ($document) => [
                    'name' => $document->nama_file,
                    'type' => $document->tipe_dokumen,
                    'url' => $this->documentUrl(
                        $document->link_dokumen,
                        $k->getKey(),
                        $document->jenisDokumen?->nama_jenis_dokumen,
                        $isDosen
                    ),
                ]),
            ];
        })->values();
        $studentCategories = $isDosen ? collect() : $this->studentCategories();
        $activityCounts = $allActivities->countBy('category_id');
        $summaryCards = $studentCategories->map(fn (array $category) => [
            'label' => $category['nama_kategori'],
            'value' => $activityCounts->get($category['id_kategori'], 0),
            'unit' => 'Kegiatan',
            'category' => $category['nama_kategori'],
        ])->all();
        $categoryCounts = collect($summaryCards)->mapWithKeys(fn (array $category) => [
            mb_strtoupper($category['label']) => $category['value'],
        ])->all();

        // Semester ganjil dimulai Agustus, semester genap Februari.
        $year = $request->user()?->mahasiswa?->tahun_masuk
            ?? (now()->month >= 8 ? now()->year : now()->year - 1);
        $start = Carbon::create($year, 8, 1)->startOfDay();
        $semesterCount = max(6, (int) floor($start->diffInMonths(now(), false) / 6) + 1);
        $semesters = collect(range(1, $semesterCount))->map(function ($number) use ($start, $allActivities) {
            $from = $start->copy()->addMonths(($number - 1) * 6);
            $until = $from->copy()->addMonths(6);

            return ['label' => 'Sem '.$number, 'value' => $allActivities->filter(fn ($activity) => $activity['raw_date'] && Carbon::parse($activity['raw_date'])->gte($from) && Carbon::parse($activity['raw_date'])->lt($until))->count()];
        });

        return view($request->routeIs('dosen.*') ? 'dosen.kegiatan.index' : 'mahasiswa.kegiatan.index', [
            'categoryCounts' => $categoryCounts,
            'summaryCards' => $summaryCards,
            'categories' => $allActivities->pluck('type')->filter(fn ($category) => $category !== '—')->unique()->sort()->values(),
            'semesters' => $semesters,
            'chartMax' => max(20, (int) (ceil((int) $semesters->max('value') / 4) * 4)),
            'allActivities' => $allActivities,
        ]);
    }

    private function studentCategories(): Collection
    {
        if (! app()->runningUnitTests() && filled(session('api_token'))) {
            try {
                $response = ApiClient::pengguna()->get('/kategori-kegiatan', [
                    'jenis' => 'Kegiatan Mahasiswa',
                    'per_page' => 100,
                ]);
                $rows = $response['data'] ?? [];
                if (isset($rows['data']) && is_array($rows['data'])) {
                    $rows = $rows['data'];
                }

                return collect($rows)
                    ->filter(fn (array $row) => ($row['jenis'] ?? $row['nama_jenis_kegiatan'] ?? '') === 'Kegiatan Mahasiswa')
                    ->map(fn (array $row) => [
                        'id_kategori' => (int) $row['id_kategori'],
                        'nama_kategori' => (string) $row['nama_kategori'],
                    ])
                    ->values();
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }

                \Log::warning('Gagal memuat kategori kartu kegiatan dari API: '.$e->getMessage());
            }
        }

        return Kategori::query()
            ->whereHas('jenisKegiatan', fn ($query) => $query->where('nama_jenis_kegiatan', 'Kegiatan Mahasiswa'))
            ->orderBy('id_kategori')
            ->get(['id_kategori', 'nama_kategori'])
            ->map(fn (Kategori $category) => [
                'id_kategori' => (int) $category->getKey(),
                'nama_kategori' => $category->nama_kategori,
            ]);
    }

    private function canEdit(Kegiatan $kegiatan): bool
    {
        return (int) $kegiatan->id_user === (int) auth()->id()
            && in_array($kegiatan->statusTerkini?->status, [null, 'draft', 'direvisi'], true);
    }

    private function canStudentEdit(Kegiatan $kegiatan): bool
    {
        return (int) $kegiatan->id_user === (int) auth()->id()
            && in_array($kegiatan->statusTerkini?->status, [null, 'diajukan', 'direview', 'direvisi'], true);
    }

    private function editableFields(Kegiatan $kegiatan, bool $draft): Collection
    {
        $types = ['teks', 'angka', 'rupiah', 'tanggal'];
        if ($draft) {
            $types = [...$types, 'paragraf', 'tautan', ...array_keys(PilihanBaku::TETAP), ...array_keys(PilihanBaku::MASTER), ...array_keys(PilihanBaku::DAFTAR)];
        }

        return $kegiatan->kategori->isianKategori->filter(fn ($field) => in_array($field->jenis_input, $types, true)
            && ($field->jumlah_isian === 1 || ($draft && $kegiatan->detail->where('id_isian_kategori', $field->getKey())->count() <= 1)));
    }

    private function pilihanDraft(Kegiatan $kegiatan, Collection $fields): array
    {
        $pilihan = [];
        foreach ($fields->pluck('jenis_input')->unique() as $tipe) {
            if ($tipe !== 'skim') {
                $pilihan[$tipe] = PilihanBaku::opsi($tipe);

                continue;
            }

            $kategori = strtolower(trim($kegiatan->kategori->nama_kategori));
            $skim = DB::table('skim');
            if (str_starts_with($kategori, 'pengabdian')) {
                Skim::untukPengabdian($skim);
            } elseif ($kategori === 'penelitian') {
                Schema::hasColumn('skim', 'ranah')
                    ? $skim->where('ranah', 'penelitian')
                    : $skim->where('nama_skim', 'not like', 'Pengabdian%');
            }
            $pilihan[$tipe] = $skim->orderBy('nama_skim')->get()
                ->map(fn ($row) => ['nilai' => (string) $row->id_skim, 'label' => $row->nama_skim])->all();
        }

        return $pilihan;
    }

    public function edit(int $id)
    {
        $kegiatan = Kegiatan::with(['kategori.isianKategori', 'detail', 'statusTerkini', 'dokumen' => fn ($q) => $q->withExists('buktiHistory')])->findOrFail($id);
        abort_unless($this->canEdit($kegiatan), 403);
        if (request()->routeIs('kegiatan.*') && $kegiatan->statusTerkini?->status === 'direvisi') {
            return redirect()->route('pengajuan.edit', $id);
        }

        $draft = request()->routeIs('dosen.kegiatan.edit') && request('asal') === 'pengajuan';
        abort_if($draft && $kegiatan->statusTerkini, 403);
        $fields = $this->editableFields($kegiatan, $draft);

        return view('dosen.kegiatan.edit', [
            'kegiatan' => $kegiatan,
            'draft' => $draft,
            'fields' => $fields,
            'pilihan' => $draft ? $this->pilihanDraft($kegiatan, $fields) : [],
            'isStudent' => request()->routeIs('kegiatan.*'),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $draft = $request->routeIs('dosen.kegiatan.update') && $request->input('asal') === 'pengajuan';
        $paths = [];
        try {
            DB::transaction(function () use ($request, $id, $draft, &$paths) {
                $kegiatan = Kegiatan::with(['kategori.isianKategori', 'detail'])->lockForUpdate()->findOrFail($id);
                abort_unless($this->canEdit($kegiatan), 403);
                abort_if($draft && $kegiatan->statusTerkini, 403);
                abort_unless(
                    ! $request->routeIs('kegiatan.*') || $kegiatan->statusTerkini?->status !== 'direvisi',
                    403,
                    'Pengajuan revisi harus diperbarui melalui formulir pengajuan.'
                );
                $pencatat = app(PencatatNotifikasiMahasiswa::class);
                $penerimaSebelum = $pencatat->penerimaKegiatan($kegiatan);

                $rules = ['nama_kegiatan' => ['required', 'string', 'max:255']];
                $fields = $this->editableFields($kegiatan, $draft);
                $pilihan = $draft ? $this->pilihanDraft($kegiatan, $fields) : [];
                foreach ($fields as $field) {
                    $rules['detail.'.$field->getKey()] = ['sometimes', ! $draft && $field->aturan === 'NOT NULL' ? 'required' : 'nullable', match ($field->jenis_input) {
                        'angka', 'rupiah' => 'numeric',
                        'tanggal' => 'date_format:Y-m-d',
                        'tautan' => 'url:http,https',
                        default => isset($pilihan[$field->jenis_input])
                            ? Rule::in(array_column($pilihan[$field->jenis_input], 'nilai'))
                            : 'string',
                    }];
                }
                if ($draft) {
                    $files = $kegiatan->kategori->isianKategori->whereIn('jenis_input', ['berkas', 'file'])->keyBy('id_isian_kategori');
                    $fileRules = ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'];
                    $rules['detail_files'] = $files->isEmpty() ? ['prohibited'] : ['array:'.$files->keys()->implode(',')];
                    $rules['detail_files.*'] = $fileRules;
                    $rules['lampiran'] = $fileRules;
                }
                $data = $request->validate($rules);
                $kegiatan->nama_kegiatan = $data['nama_kegiatan'];
                foreach ($fields as $field) {
                    $key = $field->getKey();
                    if (! array_key_exists($key, $data['detail'] ?? [])) {
                        continue;
                    }
                    $answer = $kegiatan->detail->firstWhere('id_isian_kategori', $key);
                    $value = $data['detail'][$key];
                    if (in_array($field->jenis_input, ['skim', 'kelompok_bidang'], true)) {
                        $kegiatan->{'id_'.$field->jenis_input} = $value;
                    }
                    if ($value === null) {
                        if ($answer?->dokumen()->exists()) {
                            throw ValidationException::withMessages(['detail.'.$key => 'Isian yang terhubung ke dokumen tidak bisa dikosongkan.']);
                        }
                        if ($answer) {
                            $answer->delete();
                        }
                    } elseif (! $answer || $answer->isian !== (string) $value) {
                        $kegiatan->detail()->updateOrCreate(['id_isian_kategori' => $key], ['isian' => (string) $value]);
                    }
                }
                $kegiatan->save();
                if ($draft) {
                    foreach ($data['detail_files'] ?? [] as $key => $file) {
                        if ($file) {
                            $this->simpanBerkasDraft($kegiatan, $file, $paths, $files[$key]);
                        }
                    }
                    if (isset($data['lampiran'])) {
                        $this->simpanBerkasDraft($kegiatan, $data['lampiran'], $paths);
                    }
                }
                if (! $draft) {
                    $pencatat->kegiatanDiperbarui($kegiatan, $penerimaSebelum, 'kegiatan');
                }
            });
        } catch (\Throwable $error) {
            if ($paths) {
                Storage::disk('public')->delete($paths);
            }
            throw $error;
        }

        if ($draft) {
            return redirect()->route('pengajuan.dosen.show', $id)->with('success', 'Draft berhasil disimpan.');
        }

        $destination = $request->routeIs('kegiatan.*')
            ? 'kegiatan.index'
            : 'dosen.kegiatan.show';

        return redirect()->route($destination, $destination === 'kegiatan.index' ? [] : [$id])
            ->with('success', 'Perubahan kegiatan berhasil disimpan.');
    }

    private function simpanBerkasDraft(Kegiatan $kegiatan, UploadedFile $file, array &$paths, ?IsianKategori $field = null): void
    {
        $path = $file->store('lampiran-isian', 'public');
        abort_unless($path, 500, 'Gagal menyimpan berkas.');
        $paths[] = $path;

        $detail = null;
        if ($field) {
            $key = ['id_isian_kategori' => $field->getKey()];
            $detail = $field->jumlah_isian === 1
                ? $kegiatan->detail()->updateOrCreate($key, ['isian' => $path])
                : $kegiatan->detail()->create($key + ['isian' => $path]);
        }
        $dokumen = $detail ? $detail->dokumen()->lockForUpdate()->first() : null;
        abort_if($dokumen?->buktiHistory()->exists(), 403);
        $values = [
            'nama_file' => $file->getClientOriginalName(),
            'tipe_dokumen' => $file->getMimeType(),
            'link_dokumen' => Storage::disk('public')->url($path),
        ];
        if ($dokumen) {
            $dokumen->update($values);

            return;
        }

        $jenis = JenisDokumen::firstOrCreate(['nama_jenis_dokumen' => 'Dokumen Pendukung']);
        $kegiatan->dokumen()->create($values + [
            'id_jenis_dokumen' => $jenis->getKey(),
            'id_detail_kegiatan' => $detail?->getKey(),
            'is_lampiran' => ! $field && $kegiatan->kategori->lampiran_peserta,
        ]);
    }

    public function gantiLampiran(Request $request, int $id, int $dokumenId)
    {
        $request->validate(['file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120']);
        $disk = Storage::disk('public');
        $path = null;
        try {
            DB::transaction(function () use ($request, $id, $dokumenId, $disk, &$path) {
                $kegiatan = Kegiatan::where('id_user', $request->user()->getKey())->lockForUpdate()->findOrFail($id);
                abort_unless($kegiatan->statusTerkini?->status === 'direvisi', 403);
                $dokumen = $kegiatan->dokumen()->lockForUpdate()->findOrFail($dokumenId);
                abort_if($dokumen->buktiHistory()->exists(), 403);

                $file = $request->file('file');
                $path = $file->store('dokumen_perbaikan', 'public');
                abort_unless($path, 500, 'Gagal menyimpan berkas.');
                $dokumen->update([
                    'nama_file' => $file->getClientOriginalName(),
                    'tipe_dokumen' => $file->getMimeType(),
                    'link_dokumen' => $disk->url($path),
                ]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                $disk->delete($path);
            }
            throw $e;
        }

        return redirect()->route('dosen.kegiatan.edit', $id)->with('success', 'Lampiran berhasil diganti.');
    }

    public function show(Request $request, int $id)
    {
        $kegiatan = Kegiatan::untukUser($request->user())->with([
            'kategori.jenisKegiatan', 'detail.isianKategori', 'statusTerkini', 'dokumen.jenisDokumen',
            'timeline', 'user.mahasiswa', 'anggota.user.mahasiswa', 'anggota.user.dosen', 'anggota.user.role',
        ])->findOrFail($id);
        $penyelenggara = $kegiatan->nilaiIsian('penyelenggara');
        $lokasi = $kegiatan->nilaiIsian('lokasi');

        return view($request->routeIs('dosen.*') ? 'dosen.kegiatan.show' : 'kegiatan.show', [
            'id' => $kegiatan->getKey(),
            'catatan' => $kegiatan->statusTerkini?->catatan_revisi,
            'editable' => $this->canEdit($kegiatan),
            'k' => [
                'nama' => $kegiatan->nama_kegiatan,
                'kategori' => $kegiatan->kategori?->nama_kategori ?? '—',
                'jenis' => $kegiatan->kategori?->jenisKegiatan?->nama_jenis_kegiatan ?? '—',
                'penyelenggara' => filled($penyelenggara) ? $penyelenggara : ($lokasi ?: '—'),
                'lokasi' => filled($penyelenggara) ? ($lokasi ?: '—') : '—',
                'tahun' => $kegiatan->tanggal_mulai?->year ?? '—',
                'mulai' => $kegiatan->tanggal_mulai?->locale('id')->translatedFormat('j F Y') ?? '—',
                'selesai' => $kegiatan->tanggal_selesai?->locale('id')->translatedFormat('j F Y') ?? '—',
                'status' => ucfirst($kegiatan->statusTerkini?->status ?? 'Belum diajukan'),
            ],
            'pengaju' => $kegiatan->user?->mahasiswa?->nama ?? $kegiatan->user?->email ?? '—',
            'riwayat' => $kegiatan->timeline->map(fn ($item) => [
                'status' => ucfirst((string) $item->status),
                'tanggal' => ($item->tanggal_status ?? $item->created_at)?->locale('id')->translatedFormat('j F Y, H.i') ?? '—',
                'catatan' => $item->catatan_revisi,
            ]),
            'anggota' => $kegiatan->anggota->map(fn ($a) => [
                'nama' => $a->user?->mahasiswa?->nama ?? $a->user?->dosen?->nama ?? $a->user?->email ?? '—',
                'status' => $a->user?->role?->nama_role ?? '—',
            ]),
            'dokumen' => $kegiatan->dokumen->map(fn ($d) => [
                'file' => $d->nama_file, 'nama' => $d->nama_file,
                'url' => $this->documentUrl(
                    $d->link_dokumen,
                    $kegiatan->getKey(),
                    $d->jenisDokumen?->nama_jenis_dokumen,
                    $request->routeIs('dosen.*')
                ),
                'jenis' => $d->jenisDokumen?->nama_jenis_dokumen ?? $d->tipe_dokumen,
                'keterangan' => null,
                'tautan' => $this->documentUrl(
                    $d->link_dokumen,
                    $kegiatan->getKey(),
                    $d->jenisDokumen?->nama_jenis_dokumen,
                    $request->routeIs('dosen.*')
                ),
            ]),
        ]);
    }

    private function documentUrl(?string $link, int|string $kegiatanId, ?string $jenisDokumen, bool $isDosen): ?string
    {
        if (! $link || $link === '#') {
            return null;
        }
        if (! $isDosen && (
            mb_strtolower(trim((string) $jenisDokumen)) === 'surat hasil'
            || preg_match('~(?:^|/)surat-hasil/\d+$~i', $link) === 1
        )) {
            return route('pengajuan.surat', $kegiatanId);
        }
        if (preg_match('~^https?://~i', $link)) {
            return $link;
        }
        if (str_starts_with($link, '/') && ! str_starts_with($link, '//')) {
            return $link;
        }
        if (parse_url($link, PHP_URL_SCHEME) !== null || str_starts_with($link, '//')) {
            return null;
        }

        return Storage::disk('public')->url($link);
    }
}
