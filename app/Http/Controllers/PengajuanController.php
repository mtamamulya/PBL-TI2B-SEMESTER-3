<?php

namespace App\Http\Controllers;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\BackendKel2\PengajuanMahasiswa\PengajuanMahasiswaController;
use App\BackendKel3\Pengajuan\AlurPengajuan;
use App\Models\JenisDokumen;
use App\Models\Kegiatan;
use App\Models\Skim;
use App\Models\Timeline;
use App\Models\User;
use App\Repositories\SuratPersetujuanStore;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use App\Support\PencatatNotifikasiMahasiswa;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengajuanController extends Controller
{
    use PanggilApiWeb;

    private const KEY = 'pengajuan.items';

    private const DELETED_KEY = 'pengajuan.deleted';

    private const EDITABLE = ['Diajukan', 'Direview', 'Perlu revisi', 'Direvisi'];

    private const LOMBA_LEVELS = ['Kabupaten', 'Provinsi', 'Nasional', 'Internasional'];

    private const KEPESERTAAN_OPTIONS = [
        ['nilai' => 'Individu', 'label' => 'Individu'],
        ['nilai' => 'Tim', 'label' => 'Tim'],
    ];

    private function canUseExternalApi(): bool
    {
        return ! app()->runningUnitTests() && filled(session('api_token'));
    }

    private function mapStatusLabel(?string $rawStatus): string
    {
        return match (strtolower((string) $rawStatus)) {
            'diajukan' => 'Diajukan',
            'direview' => 'Direview',
            'diterima' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'direvisi' => 'Perlu revisi',
            'selesai' => 'Selesai',
            default => 'Diajukan',
        };
    }

    private function studentProfile(?User $user = null): array
    {
        $user = $user ?: Auth::user();
        $mhs = $user?->mahasiswa;
        $penempatan = $user && $mhs
            ? DB::table('enrollment_mahasiswa_tingkat_kelas as emtk')
                ->join('enrollment_tingkat_kelas as etk', 'etk.id_enrollment_tingkat_kelas', '=', 'emtk.id_enrollment_tingkat_kelas')
                ->join('tahun_akademik as ta', 'ta.id_tahun_akademik', '=', 'etk.id_tahun_akademik')
                ->join('prodi as p', 'p.id_prodi', '=', 'etk.id_prodi')
                ->where('emtk.id_mahasiswa', $mhs->getKey())
                ->orderByDesc('ta.status')
                ->orderByDesc('ta.id_tahun_akademik')
                ->value('p.nama_prodi')
            : null;

        return [
            'name' => $mhs?->nama ?? $user?->email ?? config('mahasiswa.nama'),
            'nim' => $mhs?->nim ?? ($user ? '—' : config('mahasiswa.nim')),
            'prodi' => $penempatan ?? ($user ? '—' : config('mahasiswa.prodi')),
            'angkatan' => $mhs?->tahun_masuk ?? ($user ? '—' : config('mahasiswa.angkatan')),
            'status' => $mhs?->status_mahasiswa ?? ($user ? 'Belum terhubung' : config('mahasiswa.status')),
        ];
    }

    private function databaseKegiatan(): Collection
    {
        $user = Auth::user();

        if (! $user) {
            return collect();
        }

        return Kegiatan::where('id_user', $user->getKey())
            ->with(['kategori', 'statusTerkini', 'timeline', 'user.mahasiswa', 'detail.isianKategori', 'dokumen'])
            ->orderByDesc('id_kegiatan')
            ->get();
    }

    private function items(): array
    {
        return session(self::KEY, []);
    }

    private function all(): Collection
    {
        $mine = collect($this->items())->keyBy('id');
        $deleted = collect(session(self::DELETED_KEY, []));

        return $mine
            ->reject(fn (array $item) => $deleted->contains($item['id']))
            ->values();
    }

    public function activityOptions(): Collection
    {
        $fromDb = null;

        if ($this->canUseExternalApi()) {
            try {
                $hasil = ApiClient::pengguna()->get('/pengajuan-mahasiswa');
                $daftar = $hasil['data'] ?? [];
                if (isset($daftar['data']) && is_array($daftar['data'])) {
                    $daftar = $daftar['data'];
                }

                $fromDb = collect($daftar)->map(function (array $item) {
                    $category = $item['kategori']['nama_kategori'] ?? 'Kegiatan';
                    $rawDate = $item['tanggal_mulai'] ?? ($item['created_at'] ?? now()->toDateString());
                    $date = Carbon::parse($rawDate)->toDateString();
                    $details = collect($item['detail'] ?? []);
                    $nilaiIsian = fn (string $kode) => $details->first(
                        fn (array $d) => ($d['isian_kategori']['input'] ?? '') === $kode
                    )['isian'] ?? null;
                    $dokumen = collect($item['dokumen'] ?? []);
                    $statusRaw = $item['status_terkini']['status'] ?? null;

                    return [
                        'id' => (int) ($item['id_kegiatan'] ?? 0),
                        'title' => (string) ($item['nama_kegiatan'] ?? ''),
                        'name' => (string) ($item['nama_kegiatan'] ?? ''),
                        'category' => $category,
                        'type' => $category,
                        'date' => Carbon::parse($date)->locale('id')->translatedFormat('d M Y'),
                        'raw_date' => $date,
                        'status' => $this->mapStatusLabel($statusRaw),
                        'note' => $nilaiIsian('deskripsi'),
                        'capaian' => $nilaiIsian('posisi_dalam_kegiatan') ?? 'Peserta',
                        'tingkat' => $nilaiIsian('tingkat_kejuaraan') ?? '—',
                        'penyelenggara' => $nilaiIsian('penyelenggara') ?? '—',
                        'file_name' => $dokumen->first()['nama_file'] ?? null,
                        'members' => $nilaiIsian('anggota') ? json_decode((string) $nilaiIsian('anggota'), true) : [],
                        'documents' => $dokumen->map(fn (array $doc) => [
                            'name' => $doc['nama_file'] ?? '',
                            'type' => $doc['tipe_dokumen'] ?? '',
                            'url' => $doc['link_dokumen'] ?? '',
                        ])->all(),
                    ];
                });
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }
            }
        }

        if ($fromDb === null) {
            $fromDb = $this->databaseKegiatan()->map(function (Kegiatan $kegiatan) {
                $category = $kegiatan->kategori?->nama_kategori ?? 'Kegiatan';
                $date = $kegiatan->tanggal_mulai?->toDateString() ?? Carbon::parse($kegiatan->created_at)->toDateString();

                return [
                    'id' => $kegiatan->getKey(),
                    'title' => $kegiatan->nama_kegiatan,
                    'name' => $kegiatan->nama_kegiatan,
                    'category' => $category,
                    'type' => $category,
                    'date' => Carbon::parse($date)->locale('id')->translatedFormat('d M Y'),
                    'raw_date' => $date,
                    'status' => $this->mapStatusLabel($kegiatan->statusTerkini?->status),
                    'note' => $kegiatan->nilaiIsian('deskripsi'),
                    'capaian' => $kegiatan->nilaiIsian('posisi_dalam_kegiatan') ?? 'Peserta',
                    'tingkat' => $kegiatan->nilaiIsian('tingkat_kejuaraan') ?? '—',
                    'penyelenggara' => $kegiatan->nilaiIsian('penyelenggara') ?? '—',
                    'file_name' => $kegiatan->dokumen->first()?->nama_file,
                    'members' => $kegiatan->nilaiIsian('anggota') ? json_decode((string) $kegiatan->nilaiIsian('anggota'), true) : [],
                    'documents' => $kegiatan->dokumen->map(fn ($document) => [
                        'name' => $document->nama_file,
                        'type' => $document->tipe_dokumen,
                        'url' => $document->link_dokumen,
                    ])->all(),
                ];
            });
        }

        $fromSession = $this->all()
            ->concat(collect(session('kegiatan.history', [])))
            ->map(function (array $item) {
                $data = $item['data'] ?? [];
                $date = $data['start_date'] ?? Carbon::parse($item['submitted_at'])->toDateString();

                return [
                    'id' => $item['id'],
                    'title' => $item['title'],
                    'name' => $item['title'],
                    'category' => $item['category'],
                    'type' => $item['category'],
                    'date' => Carbon::parse($date)->locale('id')->translatedFormat('d M Y'),
                    'raw_date' => $date,
                    'status' => $item['status'],
                    'note' => $data['description'] ?? null,
                    'capaian' => $data['role'] ?? 'Peserta',
                    'tingkat' => $data['level'] ?? $data['scope'] ?? '—',
                    'penyelenggara' => $data['organizer'] ?? '—',
                    'file_name' => $item['documents'][0]['name'] ?? null,
                    'members' => $data['members'] ?? [],
                    'documents' => $item['documents'] ?? [],
                ];
            });

        return $fromDb->concat($fromSession)->values();
    }

    private function find(int $id): array
    {
        $item = $this->all()->firstWhere('id', $id);
        abort_if(! $item, 404);

        return $item;
    }

    private function canEdit(array $item): bool
    {
        return in_array($item['status'], self::EDITABLE, true);
    }

    private function findEditable(int $id): array
    {
        $item = $this->find($id);
        abort_unless($this->canEdit($item), 403, 'Pengajuan dengan status '.$item['status'].' tidak dapat diedit.');

        return $item;
    }

    private function rows(): Collection
    {
        if ($this->canUseExternalApi()) {
            try {
                $hasil = ApiClient::pengguna()->get('/pengajuan-mahasiswa', ['only_pengajuan' => 1]);
                $daftar = $hasil['data'] ?? [];
                if (isset($daftar['data']) && is_array($daftar['data'])) {
                    $daftar = $daftar['data'];
                }

                return collect($daftar)
                    ->map(function (array $item) {
                        $timelines = collect($item['timeline'] ?? []);
                        $latestStatus = $item['status_terkini']['status']
                            ?? ($timelines->last()['status'] ?? 'diajukan');
                        $statusLabel = $this->mapStatusLabel($latestStatus);
                        $categoryName = $item['kategori']['nama_kategori'] ?? 'Kegiatan';
                        $submittedAt = $timelines->first()['tanggal_status']
                            ?? $item['created_at']
                            ?? now();

                        return [
                            'id' => (int) ($item['id_kegiatan'] ?? 0),
                            'title' => (string) ($item['nama_kegiatan'] ?? ''),
                            'category' => $categoryName,
                            'type' => $this->typeFor($categoryName),
                            'status' => $statusLabel,
                            'submitted_at' => Carbon::parse($submittedAt),
                            'editable' => in_array($statusLabel, self::EDITABLE, true),
                        ];
                    })
                    ->sortByDesc(fn ($r) => $r['submitted_at']->timestamp * 1000 + $r['id'])
                    ->values();
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }

                \Log::warning('Gagal memuat daftar pengajuan dari API, menggunakan fallback lokal: '.$e->getMessage());
            }
        }

        return $this->databaseKegiatan()
            ->filter(fn (Kegiatan $k) => $k->timeline->isNotEmpty())
            ->map(function (Kegiatan $k) {
                $statusLabel = $this->mapStatusLabel($k->statusTerkini?->status);
                $categoryName = $k->kategori?->nama_kategori ?? 'Kegiatan';
                $submittedAt = $k->timeline->first()?->tanggal_status
                    ?? $k->created_at
                    ?? now();

                return [
                    'id' => $k->id_kegiatan,
                    'title' => $k->nama_kegiatan,
                    'category' => $categoryName,
                    'type' => $this->typeFor($categoryName),
                    'status' => $statusLabel,
                    'submitted_at' => Carbon::parse($submittedAt),
                    'editable' => in_array($statusLabel, self::EDITABLE, true),
                ];
            })
            ->sortByDesc(fn ($r) => $r['submitted_at']->timestamp * 1000 + $r['id'])
            ->values();
    }

    public function dashboardItems(): Collection
    {
        return $this->rows();
    }

    public function index(Request $request)
    {
        return $this->renderIndex($request, 'mahasiswa.pengajuan.index');
    }

    public function dashboard()
    {
        $submissions = $this->rows();
        $profile = $this->studentProfile();

        return view('mahasiswa.pengajuan.dashboard', [
            'mahasiswa' => array_merge(config('mahasiswa', []), [
                'nama' => $profile['name'],
                'nim' => $profile['nim'],
                'prodi' => $profile['prodi'],
                'angkatan' => $profile['angkatan'],
                'status' => $profile['status'],
                'foto_profil' => Auth::user()?->urlFotoProfil(),
            ]),
            'totalPengajuan' => $submissions->count(),
            'totalKegiatan' => $submissions->count(),
            'lastLoginAt' => Auth::user()?->latestSuccessfulLoginAt(),
            'latestSubmissions' => $submissions->take(3),
        ]);
    }

    private function renderIndex(Request $request, string $view)
    {
        $all = $this->rows();
        $q = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $statusAktif = ['Diajukan', 'Direview', 'Perlu revisi'];
        $isDate = fn ($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        $from = $isDate($request->string('from')->toString());
        $to = $isDate($request->string('to')->toString());

        $filtered = $all->filter(function ($r) use ($q, $status, $statusAktif, $from, $to) {
            $date = $r['submitted_at']->toDateString();

            return (! $status
                    || ($status === 'Aktif' && in_array($r['status'], $statusAktif, true))
                    || ($status !== 'Aktif' && $r['status'] === $status))
                && (! $q || str_contains(mb_strtolower($r['title'].' '.$r['category']), mb_strtolower($q)))
                && (! $from || $date >= $from)
                && (! $to || $date <= $to);
        })->values();

        $perPage = $request->boolean('semua') ? max(1, $filtered->count()) : 10;
        $page = max(1, (int) $request->input('page', 1));
        $rows = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $counts = $all->countBy('status');

        return view($view, compact('rows', 'all', 'counts', 'q', 'status', 'from', 'to'));
    }

    private function isKategoriButuhSurat(?string $kebutuhan): bool
    {
        return in_array(mb_strtolower(trim((string) $kebutuhan)), ['surat', 'butuh_surat', 'butuh surat'], true);
    }

    private function filterCategoriesByRole(Collection $categories, ?string $targetRole, bool $onlySurat = false): Collection
    {
        $filtered = $categories->filter(function (array $kat) use ($targetRole, $onlySurat) {
            if ($onlySurat && ! $this->isKategoriButuhSurat($kat['kebutuhan'] ?? null)) {
                return false;
            }

            if ($targetRole === null || $kat['jenis'] === '') {
                return true;
            }

            $jenisLower = mb_strtolower($kat['jenis']);

            return match ($targetRole) {
                'mahasiswa' => $jenisLower === 'kegiatan mahasiswa',
                'dosen' => str_contains($jenisLower, 'dosen'),
                default => true,
            };
        })->values();

        if ($targetRole !== 'mahasiswa') {
            return $filtered;
        }

        return $filtered
            ->sortBy(fn (array $category) => (int) ($category['id_kategori'] ?? 0))
            ->values();
    }

    private function normalizeTautanChoices(array $rawChoices): array
    {
        return collect($rawChoices)
            ->map(function ($row) {
                if (! is_array($row)) {
                    return null;
                }

                $id = trim((string) ($row['nilai'] ?? $row['id_jenis_dokumen'] ?? $row['id_jenis'] ?? $row['id'] ?? ''));
                $label = trim((string) ($row['label'] ?? $row['nama_jenis_dokumen'] ?? $row['nama_jenis'] ?? $row['nama'] ?? ''));

                if ($id === '' || $label === '' || strcasecmp($label, 'Surat hasil') === 0) {
                    return null;
                }

                return [
                    'nilai' => $id,
                    'label' => $label,
                ];
            })
            ->filter()
            ->unique('nilai')
            ->values()
            ->all();
    }

    private function tautanDocumentChoices(): array
    {
        $fallback = [
            ['nilai' => '1', 'label' => 'Sertifikat'],
            ['nilai' => '2', 'label' => 'Dokumentasi Kegiatan'],
            ['nilai' => '3', 'label' => 'Surat Tugas'],
            ['nilai' => '4', 'label' => 'Dokumen Pendukung'],
        ];

        if ($this->canUseExternalApi()) {
            try {
                $res = ApiClient::pengguna()->get('/jenis-dokumen', ['per_page' => 100]);
                $rows = $res['data'] ?? [];
                if (isset($rows['data']) && is_array($rows['data'])) {
                    $rows = $rows['data'];
                }

                $normalized = $this->normalizeTautanChoices(is_array($rows) ? $rows : []);
                if ($normalized !== []) {
                    return $normalized;
                }
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }
            }
        }

        if (! Schema::hasTable('jenis_dokumen')) {
            return $fallback;
        }

        $kolomId = Schema::hasColumn('jenis_dokumen', 'id_jenis_dokumen') ? 'id_jenis_dokumen' : 'id';
        $kolomNama = Schema::hasColumn('jenis_dokumen', 'nama_jenis_dokumen')
            ? 'nama_jenis_dokumen'
            : (Schema::hasColumn('jenis_dokumen', 'nama_jenis') ? 'nama_jenis' : 'nama');

        $rows = DB::table('jenis_dokumen')
            ->orderBy($kolomId)
            ->get([$kolomId, $kolomNama])
            ->map(fn ($row) => [
                'nilai' => (string) $row->{$kolomId},
                'label' => (string) ($row->{$kolomNama} ?? ''),
            ])
            ->all();

        $normalized = $this->normalizeTautanChoices($rows);

        return $normalized !== [] ? $normalized : $fallback;
    }

    private function localDynamicCategories(?string $targetRole = null, bool $onlySurat = false): Collection
    {
        $rows = DB::table('kategori')
            ->leftJoin('jenis_kegiatan', 'kategori.id_jenis_kegiatan', '=', 'jenis_kegiatan.id_jenis_kegiatan')
            ->select('kategori.*', 'jenis_kegiatan.nama_jenis_kegiatan as jenis')
            ->orderBy('kategori.id_kategori')
            ->get();

        $isianByKategori = DB::table('isian_kategori')
            ->whereIn('id_kategori', $rows->pluck('id_kategori'))
            ->orderBy('id_isian_kategori')
            ->get()
            ->groupBy('id_kategori');

        $hasPilihanColumn = Schema::hasColumn('isian_kategori', 'pilihan');
        $docChoices = $this->tautanDocumentChoices();

        $categories = $rows->map(function ($row) use ($isianByKategori, $hasPilihanColumn, $docChoices) {
            $isian = ($isianByKategori->get($row->id_kategori) ?? collect())
                ->map(function ($i) use ($hasPilihanColumn, $docChoices) {
                    $jenisInput = $i->jenis_input ?? 'teks';
                    $pilihan = null;

                    if ($hasPilihanColumn && filled($i->pilihan ?? null)) {
                        $decoded = json_decode((string) $i->pilihan, true);
                        if (is_array($decoded)) {
                            $pilihan = $decoded;
                        }
                    }

                    if ($jenisInput === 'kepesertaan' && empty($pilihan)) {
                        $pilihan = self::KEPESERTAAN_OPTIONS;
                    }

                    return [
                        'id_isian_kategori' => (int) $i->id_isian_kategori,
                        'input' => $i->input,
                        'jenis_input' => $jenisInput,
                        'wajib' => in_array(mb_strtoupper((string) ($i->aturan ?? '')), ['NOT NULL', 'WAJIB', 'REQUIRED'], true),
                        'jumlah_isian' => $i->jumlah_isian,
                        'pilihan' => $pilihan,
                        'jenis_dokumen_pilihan' => $jenisInput === 'tautan' ? $docChoices : null,
                    ];
                })
                ->values()
                ->all();

            return [
                'id_kategori' => (int) $row->id_kategori,
                'nama_kategori' => $row->nama_kategori ?? '',
                'jenis' => (string) ($row->jenis ?? ''),
                'deskripsi' => $row->deskripsi ?? null,
                'kebutuhan' => $row->kebutuhan ?? 'kegiatan',
                'lampiran_peserta' => false,
                'isian' => $isian,
            ];
        });

        return $this->filterCategoriesByRole($categories, $targetRole, $onlySurat);
    }

    private function dynamicCategories(?string $targetRole = null, bool $onlySurat = false): Collection
    {
        $useApi = $this->canUseExternalApi();
        $cacheKey = sprintf('pengajuan.categories.v3.%s.%d.%d', $targetRole ?? 'all', (int) $onlySurat, (int) $useApi);
        $usedLocalFallback = false;

        $categories = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($targetRole, $onlySurat, $useApi, &$usedLocalFallback) {
            if (! $useApi) {
                return $this->localDynamicCategories($targetRole, $onlySurat);
            }

            try {
                $hasil = ApiClient::pengguna()->get('/kategori-kegiatan', ['per_page' => 100]);
                $daftar = $hasil['data'] ?? [];

                if (isset($daftar['data']) && is_array($daftar['data'])) {
                    $daftar = $daftar['data'];
                }

                $categories = collect($daftar)
                    ->map(function (array $item) {
                        $idKategori = (int) ($item['id_kategori'] ?? 0);
                        $jenis = (string) ($item['jenis']
                            ?? $item['nama_jenis_kegiatan']
                            ?? ($item['jenis_kegiatan']['nama_jenis_kegiatan'] ?? ''));

                        return [
                            'id_kategori' => $idKategori,
                            'nama_kategori' => $item['nama_kategori'] ?? '',
                            'jenis' => $jenis,
                            'deskripsi' => $item['deskripsi'] ?? null,
                            'kebutuhan' => $item['kebutuhan'] ?? null,
                            'lampiran_peserta' => (bool) ($item['lampiran_peserta'] ?? false),
                            'isian' => $item['isian'] ?? null,
                        ];
                    });

                $roleFiltered = $this->filterCategoriesByRole($categories, $targetRole, false)
                    ->map(function (array $category) use (&$usedLocalFallback) {
                        $hasMissingTautanOptions = is_array($category['isian']) && collect($category['isian'])
                            ->contains(fn ($f) => is_array($f) && ($f['jenis_input'] ?? '') === 'tautan' && ! array_key_exists('jenis_dokumen_pilihan', $f));

                        if (is_array($category['isian']) && $category['kebutuhan'] !== null && ! $hasMissingTautanOptions) {
                            return $category;
                        }

                        $detail = $this->detailKategoriApi((int) $category['id_kategori']);
                        $usedLocalFallback = $usedLocalFallback || ! empty($detail['_local_fallback']);

                        return array_merge($category, [
                            'kebutuhan' => $detail['kebutuhan'] ?? $category['kebutuhan'] ?? 'kegiatan',
                            'lampiran_peserta' => (bool) ($detail['lampiran_peserta'] ?? $category['lampiran_peserta']),
                            'isian' => $detail['isian'] ?? [],
                        ]);
                    });

                $filteredCategories = $this->filterCategoriesByRole($roleFiltered, $targetRole, $onlySurat);

                if ($filteredCategories->isEmpty() && $targetRole !== 'mahasiswa') {
                    $usedLocalFallback = true;

                    return $this->localDynamicCategories($targetRole, $onlySurat);
                }

                return $filteredCategories;
            } catch (ApiException $e) {
                if ($e->getStatusCode() !== 503) {
                    throw $e;
                }

                \Log::warning('Gagal memuat kategori kegiatan dari API: '.$e->getMessage());
                $usedLocalFallback = true;

                return $this->localDynamicCategories($targetRole, $onlySurat);
            }
        });

        if ($usedLocalFallback) {
            Cache::forget($cacheKey);
        }

        return $this->withFormFields($categories);
    }

    private function withFormFields(Collection $categories): Collection
    {
        $docChoices = null;

        return $categories->map(function (array $category) use (&$docChoices) {
            $fields = [];
            $fieldIndexes = [];
            $isLomba = mb_strtolower(trim((string) ($category['nama_kategori'] ?? ''))) === 'lomba';

            foreach ($category['isian'] ?? [] as $field) {
                if (! is_array($field)) {
                    continue;
                }

                $identity = $this->formFieldIdentity((string) ($field['input'] ?? 'Isian'));
                if ($this->isFormFieldManagedSeparately($identity)) {
                    continue;
                }

                $field['wajib'] = $this->fieldRequired($field)
                    || ($isLomba && $identity === 'level');
                if ($isLomba && $identity === 'level' && empty($field['pilihan'])) {
                    $field['pilihan'] = array_map(
                        fn (string $level) => ['nilai' => $level, 'label' => $level],
                        self::LOMBA_LEVELS
                    );
                }

                if (($field['jenis_input'] ?? null) === 'tautan') {
                    $normalized = $this->normalizeTautanChoices((array) ($field['jenis_dokumen_pilihan'] ?? []));
                    if ($normalized === []) {
                        $docChoices ??= $this->tautanDocumentChoices();
                        $normalized = $docChoices;
                    }
                    $field['jenis_dokumen_pilihan'] = $normalized;
                }

                if (($field['jenis_input'] ?? null) === 'kepesertaan' && empty($field['pilihan'])) {
                    $field['pilihan'] = self::KEPESERTAAN_OPTIONS;
                }

                $isRepeatable = (int) ($field['jumlah_isian'] ?? 1) === 0;
                $isFile = ($field['jenis_input'] ?? null) === 'berkas';
                $key = $isRepeatable || $isFile
                    ? $identity.':'.($field['id_isian_kategori'] ?? count($fields))
                    : $identity;

                if (! array_key_exists($key, $fieldIndexes)) {
                    $field['key'] = $identity;
                    $field['label'] = $this->formFieldLabel($identity);
                    $field['alias_ids'] = [];
                    $fieldIndexes[$key] = count($fields);
                    $fields[] = $field;

                    continue;
                }

                $index = $fieldIndexes[$key];
                $fields[$index]['wajib'] = $fields[$index]['wajib'] || $field['wajib'];
                if (isset($field['id_isian_kategori'])) {
                    $fields[$index]['alias_ids'][] = $field['id_isian_kategori'];
                }
            }

            $category['form_isian'] = $fields;

            return $category;
        });
    }

    private function fieldRequired(array $field): bool
    {
        $aturan = mb_strtoupper(trim((string) ($field['aturan'] ?? '')));

        return filter_var($field['wajib'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || in_array($aturan, ['NOT NULL', 'WAJIB', 'REQUIRED'], true);
    }

    private function isFormFieldManagedSeparately(string $identity): bool
    {
        return false;
    }

    private function formFieldIdentity(string $input): string
    {
        $identity = mb_strtolower(trim(preg_replace('/[\s_-]+/', ' ', $input) ?? $input));
        $identity = trim(preg_replace('/\s*\((?:optional|opsional)\)\s*$/u', '', $identity) ?? $identity);

        return match ($identity) {
            'organizer', 'nama penyelenggara', 'nama perusahaan', 'perusahaan / penyelenggara', 'company / organizer' => 'penyelenggara',
            'start date' => 'tanggal mulai',
            'end date' => 'tanggal selesai',
            'tingkat lomba', 'tingkat kejuaraan', 'competition level' => 'level',
            'advisor', 'advisors', 'advisor(s)', 'advisor name', 'advisors name',
            'dosen pendamping', 'supervisor', 'supervisors' => 'dosen pembimbing',
            'member', 'members', 'member(s)', 'team member', 'team members', 'anggota', 'nama anggota' => 'anggota tim',
            default => $identity,
        };
    }

    private function formFieldLabel(string $identity): string
    {
        return match ($identity) {
            'role' => 'Peran / Posisi',
            'penyelenggara' => 'Perusahaan / Penyelenggara',
            'level' => 'Tingkat Lomba / Kejuaraan',
            'duration months' => 'Durasi Magang (bulan)',
            'info url' => 'Tautan Informasi Lomba',
            'tanggal mulai' => 'Tanggal Mulai',
            'tanggal selesai' => 'Tanggal Selesai',
            'dosen pembimbing' => 'Dosen Pembimbing',
            'anggota tim' => 'Anggota Tim',
            'deskripsi' => 'Deskripsi Kegiatan',
            'kelompok bidang' => 'Kelompok Bidang',
            'kepesertaan' => 'Kepesertaan',
            default => mb_convert_case($identity, MB_CASE_TITLE, 'UTF-8'),
        };
    }

    private function detailKategoriApi(int $idKategori): array
    {
        if ($idKategori <= 0) {
            return [];
        }

        $useApi = $this->canUseExternalApi();
        $cacheKey = "pengajuan.kategori_detail.{$idKategori}.".((int) $useApi);

        if (! $useApi) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && $cached !== []) {
                return $cached;
            }

            $local = $this->localDynamicCategories(null, false)->firstWhere('id_kategori', $idKategori);
            $data = is_array($local) ? $local : [];
            if ($data !== []) {
                Cache::put($cacheKey, $data, now()->addMinutes(10));
            }

            return $data;
        }

        try {
            $res = ApiClient::pengguna()->get('/kategori-kegiatan/'.$idKategori);
            $data = $res['data'] ?? [];

            return is_array($data) ? $data : [];
        } catch (ApiException $e) {
            if ($e->getStatusCode() !== 503) {
                throw $e;
            }

            return $this->localFallbackCategory($idKategori) ?? throw $e;
        }
    }

    private function localFallbackCategory(int $idKategori, ?string $expectedName = null): ?array
    {
        $category = $this->localDynamicCategories(null, false)
            ->firstWhere('id_kategori', $idKategori);

        if (! is_array($category)) {
            return null;
        }

        if ($expectedName !== null && mb_strtolower(trim($category['nama_kategori'])) !== mb_strtolower(trim($expectedName))) {
            return null;
        }

        $category['_local_fallback'] = true;

        return $category;
    }

    private function mahasiswaOptions(): Collection
    {
        $currentUserId = (int) (Auth::id() ?? 0);
        $useApi = $this->canUseExternalApi();

        $allMahasiswa = Cache::remember('pengajuan.mahasiswa_all.'.((int) $useApi), now()->addMinutes(10), function () use ($useApi) {
            if ($useApi) {
                try {
                    $res = ApiClient::pengguna()->get('/mahasiswa', ['per_page' => 200]);
                    $rows = $res['data'] ?? [];
                    if (isset($rows['data']) && is_array($rows['data'])) {
                        $rows = $rows['data'];
                    }

                    $mapped = collect($rows)
                        ->map(fn (array $m) => [
                            'id_user' => (int) ($m['id_user'] ?? ($m['user']['id_user'] ?? 0)),
                            'nim' => (string) ($m['nim'] ?? ''),
                            'nama' => (string) ($m['nama'] ?? ''),
                        ])
                        ->filter(fn (array $m) => $m['id_user'] > 0 && $m['nama'] !== '')
                        ->sortBy('nama')
                        ->map(fn (array $m) => [
                            'id_user' => $m['id_user'],
                            'nim' => $m['nim'],
                            'nama' => $m['nama'],
                            'tipe' => 'Mahasiswa',
                            'label' => "{$m['nama']} ({$m['nim']})",
                        ])
                        ->values();

                    if ($mapped->isNotEmpty()) {
                        return $mapped;
                    }
                } catch (ApiException $e) {
                    if ($e->getStatusCode() === 401) {
                        throw $e;
                    }
                }
            }

            if (! Schema::hasTable('mahasiswa')) {
                return collect();
            }

            return DB::table('mahasiswa')
                ->orderBy('nama')
                ->select('id_mahasiswa', 'id_user', 'nim', 'nama')
                ->get()
                ->map(fn ($m) => [
                    'id_user' => (int) $m->id_user,
                    'nim' => (string) $m->nim,
                    'nama' => (string) $m->nama,
                    'tipe' => 'Mahasiswa',
                    'label' => "{$m->nama} ({$m->nim})",
                ])
                ->values();
        });

        return $allMahasiswa
            ->when($currentUserId > 0, fn (Collection $list) => $list->filter(fn (array $m) => $m['id_user'] !== $currentUserId))
            ->values();
    }

    private function dosenParticipantOptions(): Collection
    {
        $currentUserId = (int) (Auth::id() ?? 0);
        $useApi = $this->canUseExternalApi();

        $allDosen = Cache::remember('pengajuan.dosen_participants.'.((int) $useApi), now()->addMinutes(10), function () use ($useApi) {
            if ($useApi) {
                try {
                    $res = ApiClient::pengguna()->get('/dosen', ['per_page' => 200]);
                    $rows = $res['data'] ?? [];
                    if (isset($rows['data']) && is_array($rows['data'])) {
                        $rows = $rows['data'];
                    }

                    $mapped = collect($rows)
                        ->map(fn (array $d) => [
                            'id_user' => (int) ($d['id_user'] ?? ($d['user']['id_user'] ?? 0)),
                            'nim' => (string) ($d['nidn'] ?? $d['nip'] ?? ''),
                            'nama' => (string) ($d['nama'] ?? ''),
                        ])
                        ->filter(fn (array $d) => $d['id_user'] > 0 && $d['nama'] !== '')
                        ->sortBy('nama')
                        ->map(fn (array $d) => [
                            'id_user' => $d['id_user'],
                            'nim' => $d['nim'],
                            'nama' => $d['nama'],
                            'tipe' => 'Dosen',
                            'label' => $d['nim'] !== '' ? "{$d['nama']} (Dosen - {$d['nim']})" : "{$d['nama']} (Dosen)",
                        ])
                        ->values();

                    if ($mapped->isNotEmpty()) {
                        return $mapped;
                    }
                } catch (\Throwable) {
                }
            }

            if (! Schema::hasTable('dosen') || ! Schema::hasColumn('dosen', 'id_user')) {
                return collect();
            }

            $idCol = Schema::hasColumn('dosen', 'nidn') ? 'nidn' : (Schema::hasColumn('dosen', 'nip') ? 'nip' : null);
            $select = ['id_user', 'nama'];
            if ($idCol) {
                $select[] = $idCol;
            }

            return DB::table('dosen')
                ->whereNotNull('id_user')
                ->orderBy('nama')
                ->select($select)
                ->get()
                ->map(function ($d) use ($idCol) {
                    $kode = $idCol ? (string) ($d->{$idCol} ?? '') : '';

                    return [
                        'id_user' => (int) $d->id_user,
                        'nim' => $kode,
                        'nama' => (string) $d->nama,
                        'tipe' => 'Dosen',
                        'label' => $kode !== '' ? "{$d->nama} (Dosen - {$kode})" : "{$d->nama} (Dosen)",
                    ];
                })
                ->values();
        });

        return $allDosen
            ->when($currentUserId > 0, fn (Collection $list) => $list->filter(fn (array $d) => $d['id_user'] !== $currentUserId))
            ->values();
    }

    private function savedTeamData(int $idKegiatan): array
    {
        if (! Schema::hasTable('anggota_kegiatan')) {
            return ['participation' => 'Individu', 'member_ids' => [], 'member_roles' => []];
        }

        $currentUserId = (int) (Auth::id() ?? 0);
        $rows = DB::table('anggota_kegiatan')
            ->where('id_kegiatan', $idKegiatan)
            ->orderBy('id_anggota_kegiatan')
            ->get();

        if ($rows->isEmpty()) {
            return ['participation' => 'Individu', 'member_ids' => [], 'member_roles' => []];
        }

        $memberRows = $rows
            ->filter(fn ($r) => (int) $r->id_user !== $currentUserId && mb_strtolower((string) $r->peran) !== 'ketua')
            ->values();

        $memberIds = $memberRows
            ->pluck('id_user')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $memberRoles = [];
        foreach ($memberRows as $row) {
            $memberRoles[(string) ((int) $row->id_user)] = (string) ($row->peran ?: 'Anggota');
        }

        $hasTeam = $memberIds !== [] || $rows->contains(fn ($r) => mb_strtolower((string) $r->peran) === 'ketua');

        return [
            'participation' => $hasTeam ? 'Tim' : 'Individu',
            'member_ids' => $memberIds,
            'member_roles' => $memberRoles,
        ];
    }

    private function savedDetailValues(int $idKegiatan): array
    {
        $rows = DB::table('detail_kegiatan')
            ->join('isian_kategori', 'detail_kegiatan.id_isian_kategori', '=', 'isian_kategori.id_isian_kategori')
            ->where('detail_kegiatan.id_kegiatan', $idKegiatan)
            ->orderBy('detail_kegiatan.id_detail_kegiatan')
            ->select('detail_kegiatan.id_isian_kategori', 'detail_kegiatan.isian', 'isian_kategori.jumlah_isian')
            ->get();

        $values = [];
        foreach ($rows as $row) {
            $idIsian = (int) $row->id_isian_kategori;
            $isMultiple = empty($row->jumlah_isian);

            if ($isMultiple) {
                $values[$idIsian][] = $row->isian;
            } else {
                $values[$idIsian] = $row->isian;
            }
        }

        return $values;
    }

    public function create()
    {
        @set_time_limit(120);

        return view('mahasiswa.pengajuan.create', [
            'item' => null,
            'advisors' => $this->advisorOptions(),
            'categoriesData' => $this->dynamicCategories('mahasiswa', onlySurat: true),
            'mahasiswaList' => $this->mahasiswaOptions(),
            'dosenList' => $this->dosenParticipantOptions(),
            'documentTypes' => $this->documentTypeOptions(),
        ]);
    }

    public function createActivity()
    {
        @set_time_limit(120);

        return view('mahasiswa.pengajuan.create', [
            'item' => null,
            'advisors' => $this->advisorOptions(),
            'categoriesData' => $this->dynamicCategories('mahasiswa', onlySurat: false),
            'mahasiswaList' => $this->mahasiswaOptions(),
            'dosenList' => $this->dosenParticipantOptions(),
            'documentTypes' => $this->documentTypeOptions(),
            'isActivityHistory' => true,
        ]);
    }

    private function denganMasterRiset(array $kategori): array
    {
        $ranah = strtolower(trim($kategori['nama_kategori'] ?? ''));
        if (! in_array($ranah, ['penelitian', 'pengabdian'], true)) {
            return $kategori;
        }

        $skim = DB::table('skim');
        if ($ranah === 'pengabdian') {
            Skim::untukPengabdian($skim);
        } elseif (Schema::hasColumn('skim', 'ranah')) {
            $skim->where('ranah', 'penelitian');
        } else {
            $skim->where('nama_skim', 'not like', 'Pengabdian%');
        }

        $fields = collect($kategori['isian'] ?? []);
        foreach ([
            'skim' => $skim->orderBy('nama_skim')->pluck('id_skim', 'nama_skim'),
            'kelompok_bidang' => DB::table('kelompok_bidang')->orderBy('nama_kelompok_bidang')->pluck('id_kelompok_bidang', 'nama_kelompok_bidang'),
        ] as $nama => $master) {
            $index = $fields->search(fn ($field) => $field['input'] === $nama);
            $field = $index === false
                ? ['input' => $nama, 'id_isian_kategori' => $nama, 'wajib' => false]
                : $fields[$index];
            $field['jenis_input'] = 'pilihan';
            $field['jumlah_isian'] = 1;
            $field['pilihan'] = $master->map(fn ($id, $label) => ['nilai' => $label, 'label' => $label, 'id' => $id])->values()->all();
            $fields->put($index === false ? $fields->count() : $index, $field);
        }
        $kategori['isian'] = $fields->values()->all();

        return $kategori;
    }

    public function createDosen()
    {
        return view('dosen.pengajuan.create', [
            'item' => null,
            'advisors' => $this->advisorOptions(),
            'categoriesData' => $this->dynamicCategories('dosen', onlySurat: true)->map(fn ($kategori) => $this->denganMasterRiset($kategori)),
        ]);
    }

    public function edit(int $id)
    {
        $isActivityHistory = request()->routeIs('kegiatan.edit');
        $role = request()->routeIs('pengajuan.dosen.*') ? 'dosen' : 'mahasiswa';
        $currentUserId = (int) (Auth::id() ?? 0);

        if ($this->canUseExternalApi()) {
            try {
                $apiData = ApiClient::pengguna()->get('/pengajuan-mahasiswa/'.$id)['data'] ?? null;

                if (is_array($apiData) && ! empty($apiData)) {
                    if ($isActivityHistory) {
                        abort_unless((int) ($apiData['id_user'] ?? 0) === $currentUserId, 404);
                    }

                    $timelines = collect($apiData['timeline'] ?? []);
                    $rawStatus = $apiData['status_terkini']['status']
                        ?? ($timelines->last()['status'] ?? 'diajukan');
                    $status = $this->mapStatusLabel($rawStatus);

                    abort_unless(in_array($status, self::EDITABLE, true), 403, 'Pengajuan dengan status '.$status.' tidak dapat diedit.');

                    $anggota = collect($apiData['anggota'] ?? []);
                    $memberRows = $anggota
                        ->filter(fn (array $r) => (int) ($r['id_user'] ?? 0) !== $currentUserId && mb_strtolower((string) ($r['peran'] ?? '')) !== 'ketua')
                        ->values();
                    $memberIds = $memberRows
                        ->pluck('id_user')
                        ->map(fn ($uid) => (int) $uid)
                        ->values()
                        ->all();
                    $memberRoles = [];
                    foreach ($memberRows as $r) {
                        $memberRoles[(string) ((int) ($r['id_user'] ?? 0))] = (string) ($r['peran'] ?? 'Anggota');
                    }
                    $hasTeam = $memberIds !== [] || $anggota->contains(fn (array $r) => mb_strtolower((string) ($r['peran'] ?? '')) === 'ketua');

                    $detailValues = [];
                    foreach ($apiData['detail'] ?? [] as $d) {
                        $idIsian = (int) ($d['id_isian_kategori'] ?? 0);
                        if ($idIsian <= 0) {
                            continue;
                        }
                        $isMultiple = empty($d['isian_kategori']['jumlah_isian']);
                        if ($isMultiple) {
                            $detailValues[$idIsian][] = $d['isian'] ?? '';
                        } else {
                            $detailValues[$idIsian] = $d['isian'] ?? '';
                        }
                    }

                    $categoryName = $apiData['kategori']['nama_kategori'] ?? 'Kegiatan';
                    $submittedAt = $timelines->first()['tanggal_status'] ?? ($apiData['created_at'] ?? now());

                    $item = [
                        'id' => (int) $apiData['id_kegiatan'],
                        'id_kategori' => (int) $apiData['id_kategori'],
                        'title' => (string) ($apiData['nama_kegiatan'] ?? ''),
                        'category' => $categoryName,
                        'type' => $this->typeFor($categoryName),
                        'status' => $status,
                        'submitted_at' => Carbon::parse($submittedAt)->toIso8601String(),
                        'data' => [
                            'id_kategori' => (int) $apiData['id_kategori'],
                            'title' => (string) ($apiData['nama_kegiatan'] ?? ''),
                            'participation' => $hasTeam ? 'Tim' : 'Individu',
                            'member_ids' => $memberIds,
                            'member_roles' => $memberRoles,
                            'detail' => $detailValues,
                        ],
                        'documents' => collect($apiData['dokumen'] ?? [])
                            ->reject(fn (array $doc) => strcasecmp((string) ($doc['tipe_dokumen'] ?? ''), 'Surat hasil') === 0)
                            ->map(fn (array $doc) => [
                                'name' => $doc['nama_file'] ?? 'Dokumen',
                                'type' => $doc['tipe_dokumen'] ?? 'Dokumentasi',
                                'url' => $doc['link_dokumen'] ?? '',
                            ])
                            ->values()
                            ->all(),
                    ];

                    return view('mahasiswa.pengajuan.create', [
                        'item' => $item,
                        'advisors' => $this->advisorOptions(),
                        'categoriesData' => $this->dynamicCategories($role, onlySurat: ! $isActivityHistory),
                        'mahasiswaList' => $this->mahasiswaOptions(),
                        'dosenList' => $this->dosenParticipantOptions(),
                        'documentTypes' => collect($this->documentTypeOptions())
                            ->concat(collect($item['documents'] ?? [])->pluck('type'))
                            ->filter()
                            ->unique()
                            ->values()
                            ->all(),
                        'isActivityHistory' => $isActivityHistory,
                    ]);
                }
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }
                if ($e->getStatusCode() === 403) {
                    abort(403, $e->getMessage());
                }
            }
        }

        $kegiatan = Kegiatan::where('id_user', Auth::id())->with(['kategori', 'dokumen'])->find($id);
        if ($isActivityHistory && ! $kegiatan) {
            abort(404);
        }

        if ($kegiatan) {
            $backend = new PengajuanMahasiswaController;
            $detail = $backend->showDetailData($id);
            $row = $detail['row'];
            $status = $row['status'] ?? 'Diajukan';

            abort_unless(in_array($status, self::EDITABLE, true), 403, 'Pengajuan dengan status '.$status.' tidak dapat diedit.');

            $teamData = $this->savedTeamData($id);

            $item = [
                'id' => $kegiatan->id_kegiatan,
                'id_kategori' => $kegiatan->id_kategori,
                'title' => $kegiatan->nama_kegiatan,
                'category' => $kegiatan->kategori?->nama_kategori ?? 'Kegiatan',
                'type' => $row['type'] ?? 'Kegiatan',
                'status' => $status,
                'submitted_at' => Carbon::parse($row['submitted_at'])->toIso8601String(),
                'data' => [
                    'id_kategori' => $kegiatan->id_kategori,
                    'title' => $kegiatan->nama_kegiatan,
                    'participation' => $teamData['participation'],
                    'member_ids' => $teamData['member_ids'],
                    'member_roles' => $teamData['member_roles'] ?? [],
                    'detail' => $this->savedDetailValues($id),
                ],
                'documents' => $kegiatan->dokumen->map(fn ($doc) => [
                    'name' => $doc->nama_file ?? $doc->nama_dokumen ?? 'Dokumen',
                    'type' => $doc->tipe_dokumen ?? 'Dokumentasi',
                    'url' => $doc->link_dokumen ?? '',
                ])->all(),
            ];

            return view('mahasiswa.pengajuan.create', [
                'item' => $item,
                'advisors' => $this->advisorOptions(),
                'categoriesData' => $this->dynamicCategories($role, onlySurat: ! $isActivityHistory),
                'mahasiswaList' => $this->mahasiswaOptions(),
                'dosenList' => $this->dosenParticipantOptions(),
                'documentTypes' => collect($this->documentTypeOptions())
                    ->concat(collect($item['documents'] ?? [])->pluck('type'))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all(),
                'isActivityHistory' => $isActivityHistory,
            ]);
        }

        $item = $this->findEditable($id);

        return view('mahasiswa.pengajuan.create', [
            'item' => $item,
            'advisors' => $this->advisorOptions(),
            'categoriesData' => $this->dynamicCategories($role, onlySurat: true),
            'mahasiswaList' => $this->mahasiswaOptions(),
            'dosenList' => $this->dosenParticipantOptions(),
            'documentTypes' => collect($this->documentTypeOptions())
                ->concat(collect($item['documents'] ?? [])->pluck('type'))
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'isActivityHistory' => $isActivityHistory,
        ]);
    }

    private function advisorOptions(): Collection
    {
        return collect(config('mahasiswa.dosen_mata_kuliah', []));
    }

    private function documentTypeOptions(): array
    {
        $fallback = ['Dokumen Pendukung', 'Dokumentasi', 'Surat Mitra', 'Surat Mahasiswa', 'Surat Pengabdian'];
        $useApi = $this->canUseExternalApi();

        return Cache::remember('pengajuan.document_types.'.((int) $useApi), now()->addMinutes(10), function () use ($fallback, $useApi) {
            if ($useApi) {
                try {
                    $res = ApiClient::pengguna()->get('/jenis-dokumen', ['per_page' => 100]);
                    $rows = $res['data'] ?? [];
                    if (isset($rows['data']) && is_array($rows['data'])) {
                        $rows = $rows['data'];
                    }

                    $list = collect($rows)
                        ->map(fn (array $row) => trim((string) ($row['nama_jenis_dokumen'] ?? $row['nama_jenis'] ?? $row['nama'] ?? '')))
                        ->filter(fn (string $nama) => $nama !== '' && strcasecmp($nama, 'Surat hasil') !== 0)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();

                    if ($list !== []) {
                        return collect(['Dokumen Pendukung'])
                            ->concat($list)
                            ->unique()
                            ->values()
                            ->all();
                    }
                } catch (ApiException $e) {
                    if ($e->getStatusCode() === 401) {
                        throw $e;
                    }
                }
            }

            if (! Schema::hasTable('jenis_dokumen')) {
                return $fallback;
            }

            $kolomNama = Schema::hasColumn('jenis_dokumen', 'nama_jenis_dokumen')
                ? 'nama_jenis_dokumen'
                : (Schema::hasColumn('jenis_dokumen', 'nama_jenis') ? 'nama_jenis' : 'nama');

            $list = DB::table('jenis_dokumen')
                ->orderBy($kolomNama)
                ->pluck($kolomNama)
                ->map(fn ($nama) => trim((string) $nama))
                ->filter(fn (string $nama) => $nama !== '' && strcasecmp($nama, 'Surat hasil') !== 0)
                ->unique()
                ->values()
                ->all();

            return collect(['Dokumen Pendukung'])
                ->concat($list !== [] ? $list : $fallback)
                ->unique()
                ->values()
                ->all();
        });
    }

    public function show(int $id)
    {
        $kegiatan = Kegiatan::untukUser(Auth::user())
            ->with(['kategori', 'user.mahasiswa', 'timeline', 'dokumen.jenisDokumen'])
            ->findOrFail($id);

        $student = $this->studentProfile($kegiatan->user);

        $actorMap = [
            'diajukan' => $student['name'],
            'direview' => 'Tim administrasi',
            'diterima' => 'Reviewer akademik',
            'ditolak' => 'Reviewer akademik',
            'direvisi' => 'Reviewer akademik',
            'selesai' => 'Tim administrasi',
        ];

        $defaultNoteMap = [
            'diajukan' => 'Pengajuan dikirim untuk ditinjau.',
            'direview' => 'Verifikasi persyaratan dan periode pengajuan.',
            'diterima' => 'Pengajuan disetujui. Menunggu penerbitan dokumen hasil.',
            'ditolak' => 'Pengajuan ditolak. Proses dihentikan.',
            'direvisi' => 'Perlu perbaikan sesuai catatan reviewer.',
            'selesai' => 'Dokumen diterbitkan dan proses pengajuan ditutup.',
        ];

        $apiKegiatan = null;
        $apiPengajuanDetail = null;
        try {
            if ($this->canUseExternalApi()) {
                $responsApi = $this->apiGet('mahasiswa/timeline', [
                    'id_kegiatan' => $id,
                    'per_page' => 1,
                ]);
                $apiKegiatan = $responsApi['data'][0] ?? null;
                $apiPengajuanDetail = ApiClient::pengguna()->get('/pengajuan-mahasiswa/'.$id)['data'] ?? null;
            }
        } catch (\Throwable) {
        }

        if (is_array($apiKegiatan) && ! empty($apiKegiatan['timeline'])) {
            $apiTimelines = collect($apiKegiatan['timeline']);
            $latestApi = $apiTimelines->last();

            $statusLabel = $this->mapStatusLabel($apiKegiatan['status'] ?? ($latestApi['status'] ?? 'diajukan'));
            $submittedAt = $apiTimelines->first()['tanggal_status'] ?? $kegiatan->created_at ?? now();
            $reviewNote = $latestApi['catatan_revisi'] ?? null;

            $steps = $apiTimelines->map(function (array $t) use ($actorMap, $defaultNoteMap) {
                $statusKey = strtolower((string) ($t['status'] ?? 'diajukan'));

                return [
                    'title' => $t['label_status'] ?? $this->mapStatusLabel($statusKey),
                    'at' => Carbon::parse($t['tanggal_status'] ?? now())->setTimezone('Asia/Jakarta'),
                    'actor' => $actorMap[$statusKey] ?? 'Tim administrasi',
                    'note' => ! empty($t['catatan_revisi'])
                        ? $t['catatan_revisi']
                        : ($defaultNoteMap[$statusKey] ?? 'Status pengajuan diperbarui.'),
                ];
            });
        } else {
            $timelines = $kegiatan->timeline;
            $latestTimeline = $timelines->last();
            $statusLabel = $this->mapStatusLabel($latestTimeline?->status);
            $submittedAt = $timelines->first()?->tanggal_status ?? $kegiatan->created_at ?? now();
            $reviewNote = $latestTimeline?->catatan_revisi;

            $steps = $timelines->isNotEmpty()
                ? $timelines->map(function (Timeline $t) use ($actorMap, $defaultNoteMap) {
                    $statusKey = strtolower($t->status);

                    return [
                        'title' => $this->mapStatusLabel($statusKey),
                        'at' => Carbon::parse($t->tanggal_status ?? $t->created_at)->setTimezone('Asia/Jakarta'),
                        'actor' => $actorMap[$statusKey] ?? 'Tim administrasi',
                        'note' => $t->catatan_revisi ?: ($defaultNoteMap[$statusKey] ?? 'Status pengajuan diperbarui.'),
                    ];
                })
                : collect([[
                    'title' => 'Diajukan',
                    'at' => Carbon::parse($submittedAt)->setTimezone('Asia/Jakarta'),
                    'actor' => $student['name'],
                    'note' => 'Pengajuan dikirim untuk ditinjau.',
                ]]);
        }

        $categoryName = $apiKegiatan['kategori']
            ?? ($apiPengajuanDetail['kategori']['nama_kategori'] ?? ($kegiatan->kategori?->nama_kategori ?? 'Kegiatan'));

        $row = [
            'id' => $kegiatan->id_kegiatan,
            'title' => $apiKegiatan['nama_kegiatan'] ?? ($apiPengajuanDetail['nama_kegiatan'] ?? $kegiatan->nama_kegiatan),
            'category' => $categoryName,
            'type' => $this->typeFor($categoryName),
            'status' => $statusLabel,
            'submitted_at' => Carbon::parse($submittedAt)->setTimezone('Asia/Jakarta'),
            'editable' => in_array($statusLabel, self::EDITABLE, true),
            'review_note' => $reviewNote,
            'nomor_sk' => $apiKegiatan['nomor_sk'] ?? null,
            'tanggal_sk' => $apiKegiatan['tanggal_sk'] ?? null,
        ];

        $detailRows = is_array($apiPengajuanDetail) && ! empty($apiPengajuanDetail['detail'])
            ? collect($apiPengajuanDetail['detail'])->map(fn (array $d) => (object) [
                'input' => $d['isian_kategori']['input'] ?? 'Isian',
                'jenis_input' => $d['isian_kategori']['jenis_input'] ?? 'teks',
                'isian' => $d['isian'] ?? null,
            ])
            : DB::table('detail_kegiatan')
                ->join('isian_kategori', 'detail_kegiatan.id_isian_kategori', '=', 'isian_kategori.id_isian_kategori')
                ->where('detail_kegiatan.id_kegiatan', $id)
                ->orderBy('detail_kegiatan.id_detail_kegiatan')
                ->select('isian_kategori.input', 'isian_kategori.jenis_input', 'detail_kegiatan.isian')
                ->get();

        $detailUploadedFiles = $detailRows
            ->where('jenis_input', 'berkas')
            ->filter(fn ($d) => filled($d->isian))
            ->map(function ($d) {
                $path = (string) $d->isian;
                $url = str_starts_with($path, 'http') ? $path : asset('storage/'.$path);

                return [
                    'name' => $d->input.' ('.basename($path).')',
                    'meta' => strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: 'FILE'),
                    'url' => $url,
                ];
            });

        $files = $kegiatan->dokumen->map(function ($doc) {
            $path = $doc->link_dokumen ?? $doc->path ?? $doc->file_path ?? $doc->url ?? null;
            $name = $doc->nama_file ?? $doc->nama_dokumen ?? $doc->name ?? ($path ? basename($path) : 'Dokumen pendukung');

            return [
                'name' => $name,
                'meta' => $doc->jenisDokumen?->nama_jenis_dokumen ?? $doc->tipe_dokumen ?? $doc->jenis_dokumen ?? $doc->type ?? strtoupper(pathinfo($name, PATHINFO_EXTENSION) ?: 'FILE'),
                'url' => $path ? (str_starts_with($path, 'http') ? $path : asset('storage/'.$path)) : null,
            ];
        })->reject(fn (array $file) => strcasecmp((string) $file['meta'], 'Surat hasil') === 0)
            ->concat($detailUploadedFiles)
            ->values()
            ->all();

        try {
            $dokumenApi = $this->apiGet('kegiatan/'.$id.'/dokumen')['data'] ?? [];
            if (is_array($dokumenApi) && ! empty($dokumenApi)) {
                $files = collect($dokumenApi)
                    ->reject(fn (array $doc) => strcasecmp((string) ($doc['jenis_dokumen'] ?? ''), 'Surat hasil') === 0)
                    ->map(fn (array $doc) => [
                        'name' => $doc['nama_file'] ?? 'Dokumen pendukung',
                        'meta' => $doc['jenis_dokumen'] ?? $doc['tipe_dokumen'] ?? 'Dokumen',
                        'url' => $doc['url'] ?? $doc['link_dokumen'] ?? null,
                        'preview_url' => $doc['link_preview'] ?? $doc['url'] ?? $doc['link_dokumen'] ?? null,
                    ])
                    ->concat($detailUploadedFiles)
                    ->values()
                    ->all();
            }
        } catch (\Throwable) {
        }

        $resultDocuments = [];
        $resultError = null;
        try {
            $hasilApi = $statusLabel === 'Selesai' ? ($this->apiGet('kegiatan/'.$id.'/dokumen-hasil')['data'] ?? []) : [];
            if (isset($hasilApi[0])) {
                $hasil = $hasilApi[0];
                $resultDocuments[] = [
                    'name' => $hasil['nama_file'] ?? 'Dokumen hasil',
                    'meta' => $hasil['jenis_dokumen'] ?? $hasil['tipe_dokumen'] ?? 'Dokumen hasil',
                    'url' => $hasil['url'] ?? $hasil['link_dokumen'] ?? null,
                    'preview_url' => $hasil['link_preview'] ?? $hasil['url'] ?? $hasil['link_dokumen'] ?? null,
                ];
            }
        } catch (ApiException $e) {
            if (in_array($e->getStatusCode(), [401, 403], true)) {
                throw $e;
            }
            $resultError = 'Dokumen hasil gagal dimuat. Silakan muat ulang halaman.';
        }

        $item = $kegiatan->toArray();
        $docChoiceMap = collect($this->tautanDocumentChoices())->pluck('label', 'nilai')->all();

        $detailFields = $detailRows
            ->map(function ($d) use ($docChoiceMap) {
                $nilai = $d->isian;
                if ($d->jenis_input === 'dosen' && is_numeric($nilai)) {
                    $nilai = DB::table('dosen')->where('id_dosen', (int) $nilai)->value('nama') ?? $nilai;
                } elseif ($d->jenis_input === 'berkas' && filled($nilai)) {
                    $nilai = str_starts_with((string) $nilai, 'http') ? $nilai : asset('storage/'.$nilai);
                } elseif ($d->jenis_input === 'tautan' && is_string($nilai) && str_starts_with(trim($nilai), '{')) {
                    $decoded = json_decode($nilai, true);
                    if (is_array($decoded)) {
                        $docLabel = $docChoiceMap[(string) ($decoded['id_jenis_dokumen'] ?? '')] ?? 'Tautan';
                        $url = (string) ($decoded['url'] ?? '');
                        $nilai = $url !== '' ? "{$docLabel}: {$url}" : $docLabel;
                    }
                }

                return [
                    'label' => $d->input,
                    'value' => $nilai,
                    'is_file' => $d->jenis_input === 'berkas',
                ];
            })
            ->all();

        $teamMembers = [];
        if (is_array($apiPengajuanDetail) && ! empty($apiPengajuanDetail['anggota'])) {
            $teamMembers = collect($apiPengajuanDetail['anggota'])
                ->map(fn (array $m) => [
                    'nama' => $m['nama'] ?? $m['email'] ?? '-',
                    'nim' => $m['nim'] ?? '-',
                    'peran' => ucfirst((string) ($m['peran'] ?? 'Anggota')),
                ])
                ->all();
        } elseif (Schema::hasTable('anggota_kegiatan')) {
            $teamMembers = DB::table('anggota_kegiatan')
                ->leftJoin('mahasiswa', 'anggota_kegiatan.id_user', '=', 'mahasiswa.id_user')
                ->leftJoin('dosen', 'anggota_kegiatan.id_user', '=', 'dosen.id_user')
                ->leftJoin('users', 'anggota_kegiatan.id_user', '=', 'users.id_user')
                ->where('anggota_kegiatan.id_kegiatan', $id)
                ->orderBy('anggota_kegiatan.id_anggota_kegiatan')
                ->select(
                    'anggota_kegiatan.peran',
                    'mahasiswa.nama as nama_mhs',
                    'mahasiswa.nim',
                    'dosen.nama as nama_dosen',
                    'users.email'
                )
                ->get()
                ->map(fn ($m) => [
                    'nama' => $m->nama_mhs ?? $m->nama_dosen ?? $m->email ?? '-',
                    'nim' => $m->nim ?? '-',
                    'peran' => ucfirst((string) ($m->peran ?? 'Anggota')),
                ])
                ->all();
        }

        return view('mahasiswa.pengajuan.show', compact('row', 'steps', 'student', 'files', 'resultDocuments', 'resultError', 'item', 'detailFields', 'teamMembers'));
    }

    public function destroy(int $id)
    {
        $kegiatan = Kegiatan::where('id_user', Auth::id())->find($id);

        if ($kegiatan) {
            if ($this->canUseExternalApi()) {
                try {
                    ApiClient::pengguna()->delete('/pengajuan-mahasiswa/'.$id);

                    return redirect()->route('pengajuan.index')
                        ->with('success', 'Pengajuan berhasil dihapus.');
                } catch (ApiException $e) {
                    if ($e->getStatusCode() === 401) {
                        throw $e;
                    }

                    return back()->with('error', 'Gagal menghapus pengajuan melalui API: '.$e->getMessage());
                }
            }

            DB::transaction(function () use ($kegiatan) {
                app(PencatatNotifikasiMahasiswa::class)->kegiatanDihapus($kegiatan, 'pengajuan');
                $kegiatan->delete();
            });

            return redirect()->route('pengajuan.index')
                ->with('success', 'Pengajuan berhasil dihapus.');
        }

        $this->find($id);

        $items = collect($this->items())
            ->reject(fn (array $item) => $item['id'] === $id)
            ->values()
            ->all();
        $deleted = collect(session(self::DELETED_KEY, []))
            ->push($id)
            ->unique()
            ->values()
            ->all();

        session([
            self::KEY => $items,
            self::DELETED_KEY => $deleted,
        ]);

        return redirect()->route('pengajuan.index')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $members = ['exclude_unless:participation,Tim', 'required', 'json', function ($attr, $value, $fail) {
            if (count(json_decode($value, true) ?? []) < 1) {
                $fail('Tambahkan minimal satu anggota tim.');
            }
        }];

        $common = [
            'category' => ['required', Rule::in(['Lomba', 'Volunteer', 'Magang', 'Pengabdian'])],
            'location' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['required', 'array:name,type,url'],
            'documents.*.name' => ['required', 'string', 'max:255', 'regex:/\S/'],
            'documents.*.type' => ['required', Rule::in($this->documentTypeOptions())],
            'documents.*.url' => ['required', 'url', 'max:500'],
        ];

        $specific = match ($request->input('category')) {
            'Lomba' => [
                'title' => ['required', 'string', 'max:255'],
                'participation' => ['required', Rule::in(['Individu', 'Tim'])],
                'members' => $members,
                'level' => ['required', Rule::in(['Kabupaten', 'Provinsi', 'Nasional', 'Internasional'])],
                'organizer' => ['required', 'string', 'max:255'],
                'info_url' => ['nullable', 'url'],
                'advisors' => ['nullable', 'array'],
                'advisors.*' => ['required', 'string', Rule::in($this->advisorOptions()->pluck('nama')->all())],
            ],
            'Volunteer' => [
                'title' => ['required', 'string', 'max:255'],
                'organizer' => ['required', 'string', 'max:255'],
                'role' => ['required', 'string', 'max:255'],
            ],
            'Magang' => [
                'role' => ['required', 'string', 'max:255'],
                'organizer' => ['required', 'string', 'max:255'],
                'duration_months' => ['required', 'integer', 'min:1', 'max:60'],
            ],
            'Pengabdian' => [
                'title' => ['required', 'string', 'max:255'],
                'organizer' => ['required', 'string', 'max:255'],
                'info_url' => ['nullable', 'url'],
                'advisor' => ['nullable', 'string', 'max:255'],
            ],
            default => [],
        };

        $data = $request->validate($common + $specific);

        if ($data['category'] === 'Magang') {
            $data['title'] = 'Magang '.$data['role'].' di '.$data['organizer'];
        }

        if ($data['category'] === 'Lomba') {
            $data['advisors'] = array_values(array_unique($data['advisors'] ?? []));
            $data['advisor'] = $data['advisors'][0] ?? null;
        }

        if (isset($data['members'])) {
            $data['members'] = json_decode($data['members'], true);
        }

        $data['documents'] = $this->normalizeDocumentNames($data['documents'] ?? []);

        return $data;
    }

    private function typeFor(string $category): string
    {
        return match ($category) {
            'Lomba', 'Volunteer', 'Magang' => 'Dukungan '.strtolower($category).' mahasiswa',
            default => 'Kegiatan '.$category,
        };
    }

    public function store(Request $request)
    {
        return $this->saveSubmission($request, 'pengajuan.show');
    }

    public function storeActivity(Request $request)
    {
        if ($request->filled('id_kategori')) {
            $validated = $this->validateDynamicSubmission($request, isUpdate: false);
            $allDocuments = array_merge($validated['documents'] ?? [], $validated['tautan_documents'] ?? []);

            if ($this->canUseExternalApi() && empty($validated['kategori_api']['_local_fallback'])) {
                $berkasApi = $this->extractFlatDetailFiles($request);
                $detailTeks = collect($validated['detail'])
                    ->reject(fn ($val, $idIsian) => isset($request->file('detail_files', [])[$idIsian]))
                    ->all();

                try {
                    ApiClient::pengguna()->post('/pengajuan-mahasiswa', [
                        'id_kategori' => $validated['kategori_api']['id_kategori'],
                        'nama_kegiatan' => $validated['title'],
                        'participation' => $validated['participation'],
                        'member_ids' => $validated['member_ids'],
                        'member_roles' => $validated['member_roles'] ?? [],
                        'detail' => $detailTeks,
                        'documents' => $allDocuments,
                        'tanpa_timeline' => 1,
                    ], $berkasApi);

                    return redirect()->route('kegiatan.index')
                        ->with('success', 'Kegiatan berhasil ditambahkan ke riwayat melalui API.');
                } catch (ApiException $e) {
                    if ($e->getStatusCode() === 401) {
                        throw $e;
                    }

                    return back()
                        ->withInput()
                        ->with('error', 'Gagal menyimpan kegiatan ke API: '.$e->getMessage());
                }
            }

            $idUser = auth()->id() ?? DB::table('users')->value('id_user');

            $kegiatan = Kegiatan::create([
                'id_kategori' => $validated['kategori_api']['id_kategori'],
                'id_user' => $idUser,
                'nama_kegiatan' => $validated['title'],
            ]);

            $this->syncDetailKegiatan((int) $kegiatan->id_kegiatan, $validated['detail']);
            $this->syncDokumenKegiatan((int) $kegiatan->id_kegiatan, $allDocuments);
            $this->syncAnggotaKegiatan((int) $kegiatan->id_kegiatan, $validated['participation'], $validated['member_ids'], $validated['member_roles'] ?? []);
            app(PencatatNotifikasiMahasiswa::class)->kegiatanDitambahkan($kegiatan);

            return redirect()->route('kegiatan.index')
                ->with('success', 'Kegiatan berhasil ditambahkan ke riwayat.');
        }

        $data = $this->validated($request);
        $documents = $data['documents'] ?? [];
        unset($data['documents']);

        $history = collect(session('kegiatan.history', []));
        $id = max(1000, (int) $history->max('id') + 1);
        $history->push([
            'id' => $id,
            'title' => $data['title'],
            'category' => $data['category'],
            'type' => $data['category'],
            'status' => 'Tercatat',
            'submitted_at' => now()->toIso8601String(),
            'data' => $data,
            'documents' => $documents,
        ]);
        session(['kegiatan.history' => $history->all()]);

        return redirect()->route('kegiatan.index')
            ->with('success', 'Kegiatan berhasil ditambahkan ke riwayat.');
    }

    public function storeDosen(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($user->status && $user->role?->nama_role === 'dosen', 403);
        $request->validate(['lampiran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048']]);
        $validated = $this->validateDynamicSubmission($request);
        $file = $request->file('lampiran');
        $paths = $validated['uploaded_paths'];
        try {
            $path = $file->store('lampiran-pengajuan', 'public');
            throw_unless($path, new \RuntimeException('Lampiran gagal disimpan.'));
            $paths[] = $path;
            $kegiatan = DB::transaction(function () use ($validated, $file, $path, $user) {
                $kegiatan = Kegiatan::create([
                    'id_kategori' => $validated['id_kategori'], 'id_user' => $user->getKey(),
                    'id_skim' => $validated['id_skim'] ?? null,
                    'id_kelompok_bidang' => $validated['id_kelompok_bidang'] ?? null,
                    'nama_kegiatan' => $validated['title'],
                ]);
                $this->syncDetailKegiatan($kegiatan->getKey(), $validated['detail']);
                $jenis = JenisDokumen::firstOrCreate(['nama_jenis_dokumen' => 'Dokumen Pendukung']);
                $kegiatan->dokumen()->create([
                    'id_jenis_dokumen' => $jenis->getKey(), 'nama_file' => $file->getClientOriginalName(),
                    'tipe_dokumen' => $file->getClientMimeType(), 'link_dokumen' => $path, 'is_lampiran' => $validated['kategori_api']['lampiran_peserta'] ?? false,
                ]);
                app(AlurPengajuan::class)->ajukanBaru($kegiatan->getKey(), $user->getKey());

                return $kegiatan;
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($paths);
            throw $error;
        }

        return redirect()->route('pengajuan.dosen.show', $kegiatan->getKey())->with('success', 'Pengajuan berhasil dikirim.');
    }

    private function extractFlatDetailFiles(Request $request): array
    {
        $flat = [];
        $uploadedFiles = $request->file('detail_files', []);
        if (! is_array($uploadedFiles)) {
            return $flat;
        }

        foreach ($uploadedFiles as $idIsian => $fileOrList) {
            if (is_array($fileOrList)) {
                foreach (array_values($fileOrList) as $idx => $file) {
                    if ($file instanceof UploadedFile && $file->isValid()) {
                        $flat["detail_files[{$idIsian}][{$idx}]"] = $file;
                    }
                }
            } elseif ($fileOrList instanceof UploadedFile && $fileOrList->isValid()) {
                $flat["detail_files[{$idIsian}]"] = $fileOrList;
            }
        }

        return $flat;
    }

    private function validateDynamicSubmission(Request $request, bool $isUpdate = false): array
    {
        if (! $request->filled('title') && $request->filled('judul')) {
            $request->merge(['title' => $request->input('judul')]);
        }

        $idKategori = (int) $request->input('id_kategori');
        $isDosenRoute = $request->routeIs('pengajuan.dosen.*');
        $kategoriApi = $isDosenRoute && $idKategori > 0
            ? ($this->apiGet('/kategori-kegiatan/'.$idKategori)['data'] ?? [])
            : $this->detailKategoriApi($idKategori);

        if ($isDosenRoute && $kategoriApi) {
            $kategoriApi = $this->denganMasterRiset($kategoriApi);
        }

        $kepesertaanIsian = collect($kategoriApi['isian'] ?? [])
            ->first(fn ($item) => is_array($item) && ($item['jenis_input'] ?? '') === 'kepesertaan');

        $effectiveParticipation = (string) $request->input('participation', 'Individu');
        if (is_array($kepesertaanIsian)) {
            $rawKepesertaan = trim((string) data_get($request->input('detail', []), (string) $kepesertaanIsian['id_isian_kategori'], ''));
            if ($rawKepesertaan !== '') {
                $effectiveParticipation = strcasecmp($rawKepesertaan, 'Tim') === 0 ? 'Tim' : 'Individu';
            }
        }
        $isTim = strcasecmp($effectiveParticipation, 'Tim') === 0;

        $rules = [
            'id_kategori' => ['required', 'integer', function ($attr, $value, $fail) use ($request, $kategoriApi, $isDosenRoute) {
                if (empty($kategoriApi)) {
                    $fail('Kategori kegiatan tidak valid atau tidak ditemukan di API.');

                    return;
                }

                if (! $request->routeIs('kegiatan.*') && ! $this->isKategoriButuhSurat($kategoriApi['kebutuhan'] ?? null)) {
                    $fail('Kategori ini tidak memerlukan surat. Silakan daftarkan langsung melalui menu Kegiatan.');

                    return;
                }

                $jenisLower = mb_strtolower((string) ($kategoriApi['jenis']
                    ?? $kategoriApi['jenis_kegiatan']['nama_jenis_kegiatan']
                    ?? ''));

                if ($jenisLower !== '') {
                    if ($isDosenRoute && ! str_contains($jenisLower, 'dosen')) {
                        $fail('Kategori ini bukan untuk pengajuan dosen.');
                    }
                    if (! $isDosenRoute && ! str_contains($jenisLower, 'mahasiswa')) {
                        $fail('Kategori ini bukan untuk pengajuan mahasiswa.');
                    }
                }

                if (! $isDosenRoute) {
                    $namaKategori = $kategoriApi['nama_kategori']
                        ?? DB::table('kategori')->where('id_kategori', $value)->value('nama_kategori')
                        ?? '';
                    if (trim((string) $namaKategori) === '') {
                        $fail('Pilih salah satu kategori kegiatan mahasiswa yang tersedia.');
                    }
                }
            }],
            'title' => ['nullable', 'string', 'max:255'],
            'participation' => ['nullable', Rule::in(['Individu', 'Tim'])],
            'member_ids' => $isTim ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'member_ids.*' => $isTim
                ? ['required', 'integer', 'distinct', 'exists:users,id_user', Rule::notIn([(int) (Auth::id() ?? 0)])]
                : ['nullable'],
            'member_roles' => ['nullable', 'array'],
            'member_roles.*' => ['nullable', 'string', 'max:100'],
            'detail' => ['nullable', 'array'],
            'detail_tautan' => ['nullable', 'array'],
            'detail_files.*' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $files = is_array($value) ? $value : [$value];
                    foreach ($files as $file) {
                        if (! $file instanceof UploadedFile || ! $file->isValid()) {
                            $fail("The {$attribute} field must be a file.");

                            return;
                        }
                        $ext = strtolower($file->getClientOriginalExtension());
                        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                            $fail("The {$attribute} field must be a file of type: pdf, jpg, jpeg, png.");

                            return;
                        }
                        if ($file->getSize() > 2048 * 1024) {
                            $fail("The {$attribute} field must not be greater than 2048 kilobytes.");

                            return;
                        }
                    }
                },
            ],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['required', 'array:name,type,url'],
            'documents.*.name' => ['required', 'string', 'max:255', 'regex:/\S/'],
            'documents.*.type' => ['required', Rule::in($this->documentTypeOptions())],
            'documents.*.url' => ['required', 'url', 'max:500'],
        ];

        $messages = [
            'id_kategori.required' => 'Kategori kegiatan wajib dipilih.',
            'title.required' => 'Nama / judul kegiatan wajib diisi.',
            'member_ids.required' => 'Tambahkan minimal satu anggota kegiatan jika memilih kepesertaan Tim.',
            'member_ids.min' => 'Tambahkan minimal satu anggota kegiatan jika memilih kepesertaan Tim.',
            'member_ids.*.distinct' => 'Anggota kegiatan yang dipilih tidak boleh duplikat.',
            'member_ids.*.not_in' => 'Anda otomatis tercatat sebagai Ketua Tim, tidak perlu memilih diri sendiri.',
        ];
        $isLombaCategory = mb_strtolower(trim((string) ($kategoriApi['nama_kategori'] ?? ''))) === 'lomba';

        foreach ($kategoriApi['isian'] ?? [] as $isian) {
            $idIsian = $isian['id_isian_kategori'];
            $label = $isian['input'] ?? 'Isian';
            $identity = $this->formFieldIdentity((string) $label);
            if ($this->isFormFieldManagedSeparately($identity)) {
                continue;
            }

            $jenisInput = $isian['jenis_input'] ?? 'teks';
            $wajib = $this->fieldRequired($isian) || ($isLombaCategory && $identity === 'level');
            if ($identity === 'anggota tim' && ! $isTim) {
                $wajib = false;
            }
            $isMultiple = empty($isian['jumlah_isian']);

            if ($jenisInput === 'berkas' || $jenisInput === 'tautan') {
                continue;
            }

            if ($jenisInput === 'kepesertaan') {
                $allowedKepesertaan = collect($isian['pilihan'] ?? self::KEPESERTAAN_OPTIONS)
                    ->pluck('nilai')
                    ->filter(fn ($v) => is_string($v) && $v !== '')
                    ->all();
                $rules["detail.{$idIsian}"] = [$wajib ? 'required' : 'nullable', 'string', Rule::in($allowedKepesertaan ?: ['Individu', 'Tim'])];
                $messages["detail.{$idIsian}.required"] = "{$label} wajib dipilih.";
                $messages["detail.{$idIsian}.in"] = 'Pilih jenis kepesertaan yang tersedia (Individu atau Tim).';

                continue;
            }

            if ($isMultiple) {
                $rules["detail.{$idIsian}"] = [$wajib ? 'required' : 'nullable', 'array', $wajib ? 'min:1' : 'min:0'];
                $rules["detail.{$idIsian}.*"] = [$wajib ? 'required' : 'nullable', 'string', 'max:2000'];
                $messages["detail.{$idIsian}.required"] = "{$label} wajib diisi minimal satu.";
                $messages["detail.{$idIsian}.*.required"] = "Semua baris {$label} wajib diisi.";
            } else {
                if ($identity === 'info url') {
                    $typeRule = ['url', 'max:500'];
                } elseif ($isLombaCategory && $identity === 'level') {
                    $levelOptions = collect($isian['pilihan'] ?? [])
                        ->pluck('nilai')
                        ->filter(fn ($value) => is_string($value) && $value !== '')
                        ->all();
                    $typeRule = ['string', Rule::in($levelOptions ?: self::LOMBA_LEVELS)];
                } else {
                    $typeRule = match ($jenisInput) {
                        'pilihan' => $isDosenRoute && in_array($label, ['skim', 'kelompok_bidang'], true) && isset($isian['pilihan']) ? ['string', Rule::in(array_column($isian['pilihan'], 'nilai'))] : ['string', 'max:2000'],
                        'angka' => ['numeric'],
                        'tanggal' => ['date'],
                        default => ['string', 'max:2000'],
                    };
                }
                $rules["detail.{$idIsian}"] = array_merge([$wajib ? 'required' : 'nullable'], $typeRule);
                $messages["detail.{$idIsian}.required"] = "{$label} wajib diisi.";
                if ($isLombaCategory && $identity === 'level') {
                    $messages["detail.{$idIsian}.in"] = 'Pilih tingkat lomba yang tersedia.';
                }
            }
        }

        $validated = $request->validate($rules, $messages);

        $detail = $validated['detail'] ?? [];
        $tautanErrors = [];
        $tautanDocuments = [];

        foreach ($kategoriApi['isian'] ?? [] as $isian) {
            if (($isian['jenis_input'] ?? '') !== 'tautan') {
                continue;
            }

            $idIsian = $isian['id_isian_kategori'];
            $label = (string) ($isian['input'] ?? 'Link Dokumentasi');
            $wajib = $this->fieldRequired($isian);
            $isMultiple = empty($isian['jumlah_isian']);
            $normalizedChoices = $this->normalizeTautanChoices((array) ($isian['jenis_dokumen_pilihan'] ?? []));
            $choices = collect($normalizedChoices !== [] ? $normalizedChoices : $this->tautanDocumentChoices());
            $choiceLabelMap = $choices->pluck('label', 'nilai')->mapWithKeys(fn ($v, $k) => [(string) $k => (string) $v])->all();
            $allowedDocIds = array_map('strval', array_keys($choiceLabelMap));

            $rawInput = data_get($request->input('detail_tautan', []), (string) $idIsian);
            $rows = [];
            if (is_array($rawInput)) {
                $rows = $isMultiple
                    ? array_values($rawInput)
                    : [is_array($rawInput[0] ?? null) ? $rawInput[0] : $rawInput];
            }

            $validJsonEntries = [];
            foreach ($rows as $idx => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $idJenis = trim((string) ($row['id_jenis_dokumen'] ?? ''));
                $url = trim((string) ($row['url'] ?? ''));

                if ($url === '' && (! $wajib || count($rows) > 1)) {
                    continue;
                }

                $errorPrefix = $isMultiple ? "detail_tautan.{$idIsian}.{$idx}" : "detail_tautan.{$idIsian}";
                $isValidDocId = $allowedDocIds === []
                    || in_array($idJenis, $allowedDocIds, true)
                    || ($this->canUseExternalApi() && ctype_digit($idJenis) && (int) $idJenis > 0);

                if ($idJenis === '') {
                    $tautanErrors["{$errorPrefix}.id_jenis_dokumen"] = "Pilih jenis dokumen untuk {$label}.";
                } elseif (! $isValidDocId) {
                    $tautanErrors["{$errorPrefix}.id_jenis_dokumen"] = "Jenis dokumen pada {$label} tidak valid.";
                }

                if ($url === '') {
                    $tautanErrors["{$errorPrefix}.url"] = "Tautan URL untuk {$label} wajib diisi.";
                } elseif (filter_var($url, FILTER_VALIDATE_URL) === false) {
                    $tautanErrors["{$errorPrefix}.url"] = "Format tautan URL pada {$label} tidak valid.";
                }

                if ($idJenis !== '' && $isValidDocId && $url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false) {
                    $payloadObj = [
                        'id_jenis_dokumen' => $idJenis,
                        'url' => $url,
                    ];
                    $validJsonEntries[] = json_encode($payloadObj, JSON_UNESCAPED_SLASHES);

                    $docLabel = $choiceLabelMap[$idJenis] ?? $label;
                    $tautanDocuments[] = [
                        'id_jenis_dokumen' => (int) $idJenis,
                        'name' => $docLabel,
                        'type' => $docLabel,
                        'url' => $url,
                    ];
                }
            }

            if ($wajib && $validJsonEntries === [] && ! array_key_exists("detail_tautan.{$idIsian}.url", $tautanErrors) && ! array_key_exists("detail_tautan.{$idIsian}.0.url", $tautanErrors)) {
                $tautanErrors["detail_tautan.{$idIsian}"] = "{$label} wajib diisi minimal satu tautan.";
            }

            if ($validJsonEntries !== []) {
                $detail[$idIsian] = $isMultiple ? $validJsonEntries : $validJsonEntries[0];
            } else {
                unset($detail[$idIsian]);
            }
        }

        if ($tautanErrors !== []) {
            throw ValidationException::withMessages($tautanErrors);
        }

        $validated['uploaded_paths'] = [];
        if ($isDosenRoute) {
            foreach ($kategoriApi['isian'] ?? [] as $field) {
                if (! in_array($field['input'], ['skim', 'kelompok_bidang'], true) || ! isset($field['pilihan'])) {
                    continue;
                }
                $key = $field['id_isian_kategori'];
                $selected = collect($field['pilihan'])->firstWhere('nilai', $detail[$key] ?? null);
                $validated['id_'.$field['input']] = $selected['id'] ?? null;
                if (! is_numeric($key)) {
                    unset($detail[$key]);
                }
            }
            $detail = array_intersect_key($detail, array_flip(array_column($kategoriApi['isian'] ?? [], 'id_isian_kategori')));
        }

        if ($isDosenRoute || ! $this->canUseExternalApi() || ! empty($kategoriApi['_local_fallback'])) {
            $detail = $this->storeDetailFiles($request, $detail, $validated['uploaded_paths']);
        }

        $validated['participation'] = $isTim ? 'Tim' : 'Individu';
        $validated['member_ids'] = $isTim
            ? array_values(array_unique(array_map('intval', $request->input('member_ids', []))))
            : [];
        $rawMemberRoles = $request->input('member_roles', []);
        $memberRoles = [];
        if ($isTim && is_array($rawMemberRoles)) {
            foreach ($validated['member_ids'] as $memberId) {
                $roleLabel = trim((string) ($rawMemberRoles[$memberId] ?? $rawMemberRoles[(string) $memberId] ?? 'Anggota'));
                $memberRoles[$memberId] = $roleLabel !== '' ? $roleLabel : 'Anggota';
            }
        }
        $validated['member_roles'] = $memberRoles;
        $validated['detail'] = $detail;
        $validated['documents'] = $this->normalizeDocumentNames($validated['documents'] ?? []);
        $validated['tautan_documents'] = $tautanDocuments;
        $validated['kategori_api'] = $kategoriApi;

        $resolvedTitle = trim((string) ($validated['title'] ?? ''));
        if ($resolvedTitle === '') {
            foreach ($kategoriApi['isian'] ?? [] as $isian) {
                $idIsian = $isian['id_isian_kategori'] ?? null;
                $identity = $this->formFieldIdentity((string) ($isian['input'] ?? ''));
                if ($idIsian !== null && in_array($identity, ['judul', 'judul kegiatan', 'nama kegiatan', 'nama lomba', 'topik', 'tema'], true)) {
                    $rawVal = $detail[$idIsian] ?? null;
                    $candidate = is_array($rawVal) ? implode(', ', array_filter($rawVal)) : trim((string) $rawVal);
                    if ($candidate !== '') {
                        $resolvedTitle = $candidate;
                        break;
                    }
                }
            }
        }

        $validated['title'] = $resolvedTitle !== ''
            ? $resolvedTitle
            : (trim((string) ($kategoriApi['nama_kategori'] ?? '')) ?: 'Pengajuan Kegiatan');

        return $validated;
    }

    private function normalizeDocumentNames(array $documents): array
    {
        return array_values(array_map(static function (array $document): array {
            $document['name'] = trim((string) ($document['name'] ?? ''))
                ?: (trim((string) ($document['type'] ?? '')) ?: 'Dokumen');

            return $document;
        }, $documents));
    }

    private function storeDetailFiles(Request $request, array $detail, array &$uploadedPaths): array
    {
        $uploadedFiles = $request->file('detail_files', []);
        if (! is_array($uploadedFiles)) {
            return $detail;
        }

        foreach ($uploadedFiles as $idIsian => $uploadedFile) {
            $files = is_array($uploadedFile) ? array_values($uploadedFile) : [$uploadedFile];
            $paths = [];

            foreach ($files as $file) {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    continue;
                }

                $path = $file->store('lampiran-isian', 'public');
                if (! is_string($path) || $path === '') {
                    throw new \RuntimeException('Lampiran isian gagal disimpan.');
                }

                $paths[] = $path;
                $uploadedPaths[] = $path;
            }

            if ($paths !== []) {
                $detail[$idIsian] = is_array($uploadedFile) ? $paths : $paths[0];
            }
        }

        return $detail;
    }

    private function syncDetailKegiatan(int $idKegiatan, array $detail): void
    {
        foreach ($detail as $idIsian => $nilai) {
            DB::table('detail_kegiatan')
                ->where('id_kegiatan', $idKegiatan)
                ->where('id_isian_kategori', (int) $idIsian)
                ->delete();

            $items = is_array($nilai) ? $nilai : [$nilai];

            foreach ($items as $val) {
                if ($val === null || trim((string) $val) === '') {
                    continue;
                }

                DB::table('detail_kegiatan')->insert([
                    'id_kegiatan' => $idKegiatan,
                    'id_isian_kategori' => (int) $idIsian,
                    'isian' => (string) $val,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function syncDokumenKegiatan(int $idKegiatan, array $documents): void
    {
        DB::table('dokumen')->where('id_kegiatan', $idKegiatan)->delete();

        foreach ($documents as $doc) {
            if (empty($doc['url'])) {
                continue;
            }

            $tipeDokumen = $doc['type'] ?? 'Dokumentasi';
            $idJenisDokumen = isset($doc['id_jenis_dokumen']) && is_numeric($doc['id_jenis_dokumen'])
                ? (int) $doc['id_jenis_dokumen']
                : null;

            if (Schema::hasTable('jenis_dokumen') && Schema::hasColumn('dokumen', 'id_jenis_dokumen')) {
                $kolomId = Schema::hasColumn('jenis_dokumen', 'id_jenis_dokumen') ? 'id_jenis_dokumen' : 'id';
                $kolomNama = Schema::hasColumn('jenis_dokumen', 'nama_jenis_dokumen')
                    ? 'nama_jenis_dokumen'
                    : (Schema::hasColumn('jenis_dokumen', 'nama_jenis') ? 'nama_jenis' : 'nama');

                if ($idJenisDokumen !== null) {
                    $existingById = DB::table('jenis_dokumen')->where($kolomId, $idJenisDokumen)->first();
                    if (! $existingById) {
                        $idJenisDokumen = null;
                    } elseif (empty($doc['type']) && ! empty($existingById->{$kolomNama})) {
                        $tipeDokumen = (string) $existingById->{$kolomNama};
                    }
                }

                if ($idJenisDokumen === null) {
                    $jenis = DB::table('jenis_dokumen')->where($kolomNama, $tipeDokumen)->first();

                    if ($jenis) {
                        $idJenisDokumen = $jenis->id_jenis_dokumen ?? $jenis->id;
                    } else {
                        $insertJenis = [$kolomNama => $tipeDokumen];
                        if (Schema::hasColumn('jenis_dokumen', 'created_at')) {
                            $insertJenis['created_at'] = now();
                            $insertJenis['updated_at'] = now();
                        }
                        $idJenisDokumen = DB::table('jenis_dokumen')->insertGetId($insertJenis);
                    }
                }
            }

            $payload = [
                'id_kegiatan' => $idKegiatan,
                'nama_file' => $doc['name'] ?? $tipeDokumen,
                'tipe_dokumen' => $tipeDokumen,
                'link_dokumen' => $doc['url'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($idJenisDokumen !== null) {
                $payload['id_jenis_dokumen'] = $idJenisDokumen;
            }

            DB::table('dokumen')->insert($payload);
        }
    }

    private function syncAnggotaKegiatan(int $idKegiatan, string $participation, array $memberIds, array $memberRoles = []): void
    {
        if (! Schema::hasTable('anggota_kegiatan')) {
            return;
        }

        DB::table('anggota_kegiatan')->where('id_kegiatan', $idKegiatan)->delete();

        if (strcasecmp($participation, 'Tim') !== 0) {
            return;
        }

        $leaderId = (int) (Auth::id() ?? DB::table('kegiatan')->where('id_kegiatan', $idKegiatan)->value('id_user'));
        $uniqueMembers = collect($memberIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && $id !== $leaderId)
            ->unique()
            ->values();

        if ($leaderId > 0) {
            DB::table('anggota_kegiatan')->insert([
                'id_kegiatan' => $idKegiatan,
                'id_user' => $leaderId,
                'peran' => 'Ketua',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($uniqueMembers as $memberUserId) {
            $peran = trim((string) ($memberRoles[$memberUserId] ?? $memberRoles[(string) $memberUserId] ?? 'Anggota'));

            DB::table('anggota_kegiatan')->insert([
                'id_kegiatan' => $idKegiatan,
                'id_user' => $memberUserId,
                'peran' => $peran !== '' ? $peran : 'Anggota',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function saveSubmission(Request $request, string $showRoute)
    {
        if ($request->filled('id_kategori')) {
            $validated = $this->validateDynamicSubmission($request, isUpdate: false);
            $kategoriApi = $validated['kategori_api'];
            $allDocuments = array_merge($validated['documents'] ?? [], $validated['tautan_documents'] ?? []);

            $idUser = auth()->id()
                ?? DB::table('users')->value('id_user');

            if (! $this->canUseExternalApi() || ! empty($kategoriApi['_local_fallback'])) {
                $kegiatan = Kegiatan::create([
                    'id_kategori' => $kategoriApi['id_kategori'],
                    'id_user' => $idUser,
                    'nama_kegiatan' => $validated['title'],
                ]);

                DB::table('timeline')->insert([
                    'id_kegiatan' => $kegiatan->id_kegiatan,
                    'status' => 'diajukan',
                    'tanggal_status' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->syncDetailKegiatan((int) $kegiatan->id_kegiatan, $validated['detail']);
                $this->syncDokumenKegiatan((int) $kegiatan->id_kegiatan, $allDocuments);
                $this->syncAnggotaKegiatan((int) $kegiatan->id_kegiatan, $validated['participation'], $validated['member_ids'], $validated['member_roles'] ?? []);

                return redirect()->route($showRoute, $kegiatan->id_kegiatan)
                    ->with('success', 'Pengajuan berhasil dikirim.');
            }

            $berkasApi = $this->extractFlatDetailFiles($request);
            $detailTeks = collect($validated['detail'])
                ->reject(fn ($val, $idIsian) => isset($request->file('detail_files', [])[$idIsian]))
                ->all();

            $payload = [
                'id_kategori' => $kategoriApi['id_kategori'],
                'nama_kegiatan' => $validated['title'],
                'participation' => $validated['participation'],
                'member_ids' => $validated['member_ids'],
                'member_roles' => $validated['member_roles'] ?? [],
                'detail' => $detailTeks,
                'documents' => $allDocuments,
            ];

            try {
                $result = ApiClient::pengguna()->post('/pengajuan-mahasiswa', $payload, $berkasApi);
                $newId = $result['data']['id_kegiatan'] ?? null;

                if ($newId) {
                    return redirect()->route($showRoute, $newId)
                        ->with('success', 'Pengajuan berhasil dikirim melalui API.');
                }
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }

                return back()
                    ->withInput()
                    ->with('error', 'Gagal menyimpan pengajuan ke API: '.$e->getMessage());
            }
        }

        $data = $this->validated($request);
        $documents = $data['documents'] ?? [];
        unset($data['documents']);

        $items = $this->items();
        $id = max(100, (int) collect($items)->max('id')) + 1;

        $items[] = [
            'id' => $id,
            'title' => $data['title'],
            'category' => $data['category'],
            'type' => $this->typeFor($data['category']),
            'status' => 'Diajukan',
            'submitted_at' => now()->toIso8601String(),
            'data' => $data,
            'documents' => $documents,
        ];
        session([self::KEY => $items]);

        return redirect()->route($showRoute, $id)
            ->with('success', 'Pengajuan berhasil dikirim.');
    }

    public function update(Request $request, int $id)
    {
        $isActivityHistory = $request->routeIs('kegiatan.update');
        if ($isActivityHistory && $this->canUseExternalApi()) {
            return $this->updateActivityThroughApi($request, $id);
        }

        $kegiatan = Kegiatan::where('id_user', Auth::id())->find($id);
        if ($isActivityHistory && ! $kegiatan) {
            abort(404);
        }

        if ($kegiatan) {
            $backend = new PengajuanMahasiswaController;
            $detail = $backend->showDetailData($id);
            $status = $detail['row']['status'] ?? 'Diajukan';

            abort_unless(in_array($status, self::EDITABLE, true), 403, 'Pengajuan dengan status '.$status.' tidak dapat diedit.');

            $validated = $this->validateDynamicSubmission($request, isUpdate: true);
            $allDocuments = array_merge($validated['documents'] ?? [], $validated['tautan_documents'] ?? []);
            $showRoute = $isActivityHistory
                ? 'kegiatan.index'
                : (request()->routeIs('pengajuan.dosen.*') ? 'pengajuan.dosen.show' : 'pengajuan.show');

            if (! $this->canUseExternalApi()) {
                $pencatat = app(PencatatNotifikasiMahasiswa::class);
                $penerimaSebelum = $pencatat->penerimaKegiatan($kegiatan);
                $kegiatan->update([
                    'id_kategori' => $validated['kategori_api']['id_kategori'],
                    'nama_kegiatan' => $validated['title'],
                ]);

                $this->syncDetailKegiatan($id, $validated['detail']);
                $this->syncDokumenKegiatan($id, $allDocuments);
                $this->syncAnggotaKegiatan($id, $validated['participation'], $validated['member_ids'], $validated['member_roles'] ?? []);

                $dikirimUlang = in_array(strtolower(trim((string) $status)), ['perlu revisi', 'direvisi'], true);
                if ($dikirimUlang) {
                    DB::table('timeline')->insert([
                        'id_kegiatan' => $id,
                        'status' => 'diajukan',
                        'tanggal_status' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $pencatat->kegiatanDiperbarui(
                    $kegiatan,
                    $penerimaSebelum,
                    $isActivityHistory ? 'kegiatan' : 'pengajuan',
                    $dikirimUlang
                );

                $redirect = $isActivityHistory
                    ? redirect()->route('kegiatan.index')
                    : redirect()->route($showRoute, $id);

                return $redirect
                    ->with('success', $isActivityHistory
                        ? 'Perubahan kegiatan berhasil disimpan.'
                        : 'Perubahan pengajuan berhasil disimpan.');
            }

            $berkasApi = $this->extractFlatDetailFiles($request);
            $detailTeks = collect($validated['detail'])
                ->reject(fn ($val, $idIsian) => isset($request->file('detail_files', [])[$idIsian]))
                ->all();

            $payload = [
                'id_kategori' => $validated['kategori_api']['id_kategori'],
                'nama_kegiatan' => $validated['title'],
                'participation' => $validated['participation'],
                'member_ids' => $validated['member_ids'],
                'member_roles' => $validated['member_roles'] ?? [],
                'detail' => $detailTeks,
                'documents' => $allDocuments,
            ];

            try {
                ApiClient::pengguna()->post('/pengajuan-mahasiswa/'.$id, $payload, $berkasApi);

                return redirect()->route($showRoute, $id)
                    ->with('success', 'Perubahan pengajuan berhasil disimpan melalui API.');
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }

                return back()
                    ->withInput()
                    ->with('error', 'Gagal memperbarui pengajuan ke API: '.$e->getMessage());
            }
        }

        $item = $this->findEditable($id);
        $data = $this->validated($request);
        $documents = $data['documents'] ?? [];
        unset($data['documents']);

        $updated = array_merge($item, [
            'title' => $data['title'],
            'category' => $data['category'],
            'type' => $this->typeFor($data['category']),
            'data' => $data,
            'documents' => $documents,
            'updated_at' => now()->toIso8601String(),
        ]);

        $items = collect($this->items())->reject(fn ($i) => $i['id'] === $id)->push($updated)->values()->all();
        session([self::KEY => $items]);

        return redirect()->route('pengajuan.show', $id)
            ->with('success', 'Perubahan pengajuan berhasil disimpan.');
    }

    private function updateActivityThroughApi(Request $request, int $id)
    {
        try {
            $apiData = ApiClient::pengguna()->get('/pengajuan-mahasiswa/'.$id)['data'] ?? null;
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            return back()->withInput()->with('error', 'Gagal memuat kegiatan dari API: '.$e->getMessage());
        }

        abort_unless(is_array($apiData) && ! empty($apiData), 404);
        abort_unless((int) ($apiData['id_user'] ?? 0) === (int) Auth::id(), 404);

        $timelines = collect($apiData['timeline'] ?? []);
        $status = $this->mapStatusLabel(
            $apiData['status_terkini']['status'] ?? ($timelines->last()['status'] ?? 'diajukan')
        );
        abort_unless(in_array($status, self::EDITABLE, true), 403, 'Kegiatan dengan status '.$status.' tidak dapat diedit.');

        $validated = $this->validateDynamicSubmission($request, isUpdate: true);
        $allDocuments = array_merge($validated['documents'] ?? [], $validated['tautan_documents'] ?? []);
        $berkasApi = $this->extractFlatDetailFiles($request);
        $detailTeks = collect($validated['detail'])
            ->reject(fn ($value, $idIsian) => isset($request->file('detail_files', [])[$idIsian]))
            ->all();

        try {
            ApiClient::pengguna()->post('/pengajuan-mahasiswa/'.$id, [
                'id_kategori' => $validated['kategori_api']['id_kategori'],
                'nama_kegiatan' => $validated['title'],
                'participation' => $validated['participation'],
                'member_ids' => $validated['member_ids'],
                'member_roles' => $validated['member_roles'] ?? [],
                'detail' => $detailTeks,
                'documents' => $allDocuments,
            ], $berkasApi);

            return redirect()->route('kegiatan.index')
                ->with('success', 'Perubahan kegiatan berhasil disimpan melalui API.');
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 401) {
                throw $e;
            }

            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui kegiatan melalui API: '.$e->getMessage());
        }
    }

    private function arsipSurat(int $id)
    {
        $pdf = app(SuratHasilService::class)->ambilPdf($id);
        abort_unless($pdf !== null, 404, 'Arsip surat tidak tersedia. Hubungi admin untuk memulihkan PDF asli.');

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Surat-'.$id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function surat(int $id)
    {
        if ($this->canUseExternalApi()) {
            try {
                $apiData = ApiClient::pengguna()->get('/pengajuan-mahasiswa/'.$id)['data'] ?? null;

                if (is_array($apiData) && ! empty($apiData)) {
                    $timelines = collect($apiData['timeline'] ?? []);
                    $latestTimelineStatus = strtolower((string) ($timelines->sortByDesc('id_timeline')->first()['status'] ?? ''));
                    $statusTerkini = strtolower(trim((string) ($apiData['status_terkini']['status'] ?? '')));

                    $isApproved = in_array($latestTimelineStatus, ['diterima', 'selesai'], true)
                        || in_array($statusTerkini, ['disetujui', 'diterima', 'selesai'], true);

                    abort_unless(
                        $isApproved,
                        403,
                        'Surat hasil hanya tersedia untuk pengajuan yang sudah disetujui.'
                    );

                    $student = $apiData['student'] ?? $this->studentProfile();
                    if (app(SuratPersetujuanStore::class)->find((string) $id) !== null) {
                        return $this->arsipSurat($id);
                    }

                    $isianMap = [];
                    foreach ($apiData['detail'] ?? [] as $row) {
                        $label = $row['isian_kategori']['input'] ?? '';
                        if ($label !== '') {
                            $isianMap[strtolower(trim((string) $label))] = $row['isian'] ?? '-';
                        }
                    }

                    $pickTanggal = function (array $keys) use ($isianMap): ?string {
                        foreach ($keys as $key) {
                            $val = trim((string) ($isianMap[$key] ?? ''));
                            if ($val !== '' && $val !== '-') {
                                return $val;
                            }
                        }

                        return null;
                    };

                    $rawMulai = $kegiatan->tanggal_mulai
                        ?? $pickTanggal(['tanggal mulai', 'tanggal', 'tanggal kegiatan', 'tanggal pelaksanaan', 'tgl kegiatan', 'tgl mulai']);
                    $rawSelesai = $kegiatan->tanggal_selesai
                        ?? $pickTanggal(['tanggal selesai', 'tanggal akhir', 'tgl selesai']);
                    $mulai = $rawMulai ? Carbon::parse($rawMulai)->locale('id')->translatedFormat('j F Y') : '-';
                    $selesai = $rawSelesai ? Carbon::parse($rawSelesai)->locale('id')->translatedFormat('j F Y') : null;
                    $tanggal = ($selesai && $selesai !== $mulai) ? "{$mulai} s.d. {$selesai}" : $mulai;

                    $lokasi = $isianMap['lokasi']
                        ?? $isianMap['tempat magang']
                        ?? $isianMap['tempat']
                        ?? $isianMap['penyelenggara']
                        ?? '-';

                    $nomorSurat = $apiData['nomor_sk'] ?? null;
                    $tanggalSurat = ! empty($apiData['tanggal_sk'])
                        ? Carbon::parse($apiData['tanggal_sk'])->locale('id')->translatedFormat('j F Y')
                        : Carbon::now()->locale('id')->translatedFormat('j F Y');

                    $template = ($apiData['kategori']['isi_surat'] ?? null)
                        ?: ($apiData['kategori']['template_surat'] ?? null)
                        ?: "Dengan hormat,\n\nBerdasarkan pengajuan kegiatan mahasiswa Program Studi Teknologi Rekayasa Komputer, dengan ini Ketua Program Studi menerangkan dan menyetujui pelaksanaan kegiatan berikut:\n\nNama : [NAMA_PENGAJU]\nNIM / Identitas : [IDENTITAS]\nNama Kegiatan : [NAMA_KEGIATAN]\nTanggal : [TANGGAL]\nLokasi : [LOKASI]\n\nDemikian surat ini diterbitkan agar dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.";

                    $pemetaan = [
                        '[NAMA_PENGAJU]' => $student['name'] ?? '-',
                        '[IDENTITAS]' => $student['nim'] ?? '-',
                        '[NAMA_KEGIATAN]' => $apiData['nama_kegiatan'] ?? '-',
                        '[TANGGAL]' => $tanggal,
                        '[LOKASI]' => $lokasi,
                        '[TANGGAL_SURAT]' => $tanggalSurat,
                        '[NOMOR_SURAT]' => (string) ($nomorSurat ?: '-'),
                    ];

                    $isiSurat = nl2br(e(str_replace(array_keys($pemetaan), array_values($pemetaan), $template)));

                    $peserta = collect($apiData['anggota'] ?? [])
                        ->map(fn (array $a) => [$a['nama'] ?? $a['email'] ?? '-', ucfirst((string) ($a['peran'] ?? 'Anggota'))])
                        ->all();

                    $lampiranDokumen = collect($apiData['dokumen'] ?? [])
                        ->filter(fn (array $d) => (bool) ($d['is_lampiran'] ?? false))
                        ->pluck('nama_file')
                        ->values()
                        ->all();

                    return view('mahasiswa.pengajuan.surat', [
                        'id' => $id,
                        'judul' => $apiData['nama_kegiatan'] ?? '-',
                        'nomorSurat' => $nomorSurat,
                        'tanggalSurat' => $tanggalSurat,
                        'isiSurat' => $isiSurat,
                        'namaKaprodi' => 'Ketua Program Studi',
                        'nipKaprodi' => '-',
                        'ttdUrl' => null,
                        'adaLampiran' => (bool) ($apiData['lampiran_peserta'] ?? false),
                        'peserta' => $peserta,
                        'lampiranDokumen' => $lampiranDokumen,
                        'autoPrint' => request()->boolean('print'),
                    ]);
                }
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }
                if ($e->getStatusCode() === 404) {
                    abort(404);
                }
            }
        }

        $kegiatan = Kegiatan::untukUser(Auth::user())
            ->with(['kategori', 'user.mahasiswa', 'dokumen', 'timeline'])
            ->findOrFail($id);

        $latestTimelineStatus = strtolower((string) ($kegiatan->timeline->sortByDesc('id_timeline')->first()?->status ?? ''));
        $backend = new PengajuanMahasiswaController;
        $detail = $backend->showDetailData($id);
        $status = strtolower(trim((string) ($detail['row']['status'] ?? '')));

        $isApproved = in_array($latestTimelineStatus, ['diterima', 'selesai'], true)
            || in_array($status, ['disetujui', 'diterima', 'selesai'], true);

        abort_unless(
            $isApproved,
            403,
            'Surat hasil hanya tersedia untuk pengajuan yang sudah disetujui.'
        );

        $student = $this->studentProfile($kegiatan->user);
        if (app(SuratPersetujuanStore::class)->find((string) $id) !== null) {
            return $this->arsipSurat($id);
        }

        $detailRows = DB::table('detail_kegiatan')
            ->join('isian_kategori', 'detail_kegiatan.id_isian_kategori', '=', 'isian_kategori.id_isian_kategori')
            ->where('detail_kegiatan.id_kegiatan', $id)
            ->select('isian_kategori.input', 'detail_kegiatan.isian')
            ->get();

        $isianMap = [];
        foreach ($detailRows as $row) {
            if (! empty($row->input)) {
                $isianMap[strtolower(trim((string) $row->input))] = $row->isian ?? '-';
            }
        }

        $pickTanggal = function (array $keys) use ($isianMap): ?string {
            foreach ($keys as $key) {
                $val = trim((string) ($isianMap[$key] ?? ''));
                if ($val !== '' && $val !== '-') {
                    return $val;
                }
            }

            return null;
        };

        $rawMulai = $kegiatan->tanggal_mulai
            ?? $pickTanggal(['tanggal mulai', 'tanggal', 'tanggal kegiatan', 'tanggal pelaksanaan', 'tgl kegiatan', 'tgl mulai']);
        $rawSelesai = $kegiatan->tanggal_selesai
            ?? $pickTanggal(['tanggal selesai', 'tanggal akhir', 'tgl selesai']);
        $mulai = $rawMulai ? Carbon::parse($rawMulai)->locale('id')->translatedFormat('j F Y') : '-';
        $selesai = $rawSelesai ? Carbon::parse($rawSelesai)->locale('id')->translatedFormat('j F Y') : null;
        $tanggal = ($selesai && $selesai !== $mulai) ? "{$mulai} s.d. {$selesai}" : $mulai;

        $lokasi = $isianMap['lokasi']
            ?? $isianMap['tempat magang']
            ?? $isianMap['tempat']
            ?? $isianMap['penyelenggara']
            ?? '-';

        $nomorSurat = $kegiatan->nomor_sk ?? null;
        $tanggalSurat = ! empty($kegiatan->tanggal_sk)
            ? Carbon::parse($kegiatan->tanggal_sk)->locale('id')->translatedFormat('j F Y')
            : Carbon::now()->locale('id')->translatedFormat('j F Y');

        $template = $kegiatan->kategori?->isi_surat
            ?: $kegiatan->kategori?->template_surat
            ?: "Dengan hormat,\n\nBerdasarkan pengajuan kegiatan mahasiswa Program Studi Teknologi Rekayasa Komputer, dengan ini Ketua Program Studi menerangkan dan menyetujui pelaksanaan kegiatan berikut:\n\nNama : [NAMA_PENGAJU]\nNIM / Identitas : [IDENTITAS]\nNama Kegiatan : [NAMA_KEGIATAN]\nTanggal : [TANGGAL]\nLokasi : [LOKASI]\n\nDemikian surat ini diterbitkan agar dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.";

        $pemetaan = [
            '[NAMA_PENGAJU]' => $student['name'] ?? '-',
            '[IDENTITAS]' => $student['nim'] ?? '-',
            '[NAMA_KEGIATAN]' => $kegiatan->nama_kegiatan ?? '-',
            '[TANGGAL]' => $tanggal,
            '[LOKASI]' => $lokasi,
            '[TANGGAL_SURAT]' => $tanggalSurat,
            '[NOMOR_SURAT]' => (string) ($nomorSurat ?: '-'),
        ];

        $isiSurat = nl2br(e(str_replace(array_keys($pemetaan), array_values($pemetaan), $template)));

        $peserta = [];
        if (Schema::hasTable('anggota_kegiatan')) {
            $peserta = DB::table('anggota_kegiatan')
                ->leftJoin('mahasiswa', 'anggota_kegiatan.id_user', '=', 'mahasiswa.id_user')
                ->leftJoin('dosen', 'anggota_kegiatan.id_user', '=', 'dosen.id_user')
                ->leftJoin('users', 'anggota_kegiatan.id_user', '=', 'users.id_user')
                ->where('anggota_kegiatan.id_kegiatan', $id)
                ->orderBy('anggota_kegiatan.id_anggota_kegiatan')
                ->select(
                    'mahasiswa.nama as nama_mhs',
                    'dosen.nama as nama_dosen',
                    'users.email as nama_user',
                    'anggota_kegiatan.peran'
                )
                ->get()
                ->map(fn ($a) => [$a->nama_mhs ?? $a->nama_dosen ?? $a->nama_user ?? '-', ucfirst((string) ($a->peran ?? 'Anggota'))])
                ->all();
        }

        $lampiranDokumen = $kegiatan->dokumen
            ->filter(fn ($d) => (bool) ($d->is_lampiran ?? false))
            ->pluck('nama_file')
            ->values()
            ->all();

        return view('mahasiswa.pengajuan.surat', [
            'id' => $id,
            'judul' => $kegiatan->nama_kegiatan ?? '-',
            'nomorSurat' => $nomorSurat,
            'tanggalSurat' => $tanggalSurat,
            'isiSurat' => $isiSurat,
            'namaKaprodi' => 'Ketua Program Studi',
            'nipKaprodi' => '-',
            'ttdUrl' => null,
            'adaLampiran' => (bool) ($kegiatan->lampiran_peserta ?? false),
            'peserta' => $peserta,
            'lampiranDokumen' => $lampiranDokumen,
            'autoPrint' => request()->boolean('print'),
        ]);
    }

    public function ttdSurat(int $id)
    {
        if ($this->canUseExternalApi()) {
            try {
                ApiClient::pengguna()->get('/pengajuan-mahasiswa/'.$id);
            } catch (ApiException $e) {
                if ($e->getStatusCode() === 401) {
                    throw $e;
                }
                abort(404);
            }
        } else {
            Kegiatan::untukUser(Auth::user())->findOrFail($id);
        }

        $store = app(SuratPersetujuanStore::class);
        $png = $store->gambar((string) $id, $store->find((string) $id));
        abort_unless($png, 404);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
