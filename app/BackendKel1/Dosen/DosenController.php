<?php

namespace App\BackendKel1\Dosen;

use App\Http\Controllers\Controller;
use App\Repositories\DosenDbStore;
use App\Repositories\DosenStore;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DosenController extends Controller
{
    public function __construct(private DosenStore $store) {}

    /**
     * GET /api/v1/dosen
     */
    public function index(Request $request): JsonResponse
    {
        $dosen = array_map(fn ($r) => [
            'id' => $r['id'],
            'nip' => $r['nip'],
            'nama' => $r['nama'],
            'jabatan' => $r['jabatan'],
            'golongan' => $r['golongan'],
            'status' => $r['status'],
        ], $this->store->all());

        if ($request->filled('q')) {
            $q = mb_strtolower($request->query('q'));
            $dosen = array_filter($dosen, fn ($d) => str_contains(mb_strtolower($d['nama']), $q) ||
                str_contains(mb_strtolower($d['nip']), $q)
            );
        }

        if ($request->filled('jabatan') && $request->query('jabatan') !== 'all') {
            $dosen = array_filter($dosen, fn ($d) => $d['jabatan'] === $request->query('jabatan'));
        }

        if ($request->filled('status') && $request->query('status') !== 'all') {
            $dosen = array_filter($dosen, fn ($d) => $d['status'] === $request->query('status'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Data dosen berhasil diambil.',
            'meta' => [
                'total' => count($dosen),
                'opsi_pangkat' => $this->store->opsiPangkat(),
                'opsi_golongan' => $this->store->opsiGolongan(),
                'roles' => DosenStore::ROLE,
            ],
            'data' => array_values($dosen),
        ], 200);
    }

    /**
     * GET /api/v1/dosen/{id}
     */
    public function show(string $id): JsonResponse
    {
        $row = $this->store->find($id);

        if (! $row) {
            return response()->json([
                'success' => false,
                'message' => 'Data dosen tidak ditemukan.',
            ], 404);
        }

        $riwayat = [];
        foreach ($row['riwayat'] as $i => $r) {
            $riwayat[] = [
                'pangkat' => $r['pangkat'],
                'golongan' => $r['golongan'],
                'sk' => $r['sk'],
                'tanggal' => $r['tanggal'],
                'tanggal_formatted' => Carbon::parse($r['tanggal'])->locale('id')->translatedFormat('j F Y'),
                'now' => $i === 0,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail dosen berhasil diambil.',
            'data' => [
                'profil' => [
                    'id' => $row['id'],
                    'nama' => $row['nama'],
                    'nip' => $row['nip'],
                    'email' => $row['email'],
                    'role' => DosenStore::ROLE[$row['role']] ?? 'Dosen',
                    'role_key' => $row['role'],
                    'jabatan' => $row['jabatan'],
                    'golongan' => $row['golongan'],
                    'status' => $row['status'],
                    'status_akun' => $row['status_akun'],
                    'foto' => ! empty($row['foto']) ? (str_starts_with($row['foto'], '/') ? $row['foto'] : Storage::disk('public')->url($row['foto'])) : null,
                    'foto_publik' => $this->store instanceof DosenDbStore
                        ? DosenDbStore::urlFotoPublik($row['foto_publik'] ?? null, (int) $row['id'])
                        : DosenDbStore::urlFotoPublik($row['foto_publik'] ?? null),
                ],
                'riwayat' => $riwayat,
                'aktivitas' => $this->aktivitas($row),
            ],
        ], 200);
    }

    /**
     * POST /api/v1/dosen
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'regex:/^\d{8,20}$/', function ($attr, $value, $fail) {
                if ($this->store->exists('nip', $value)) {
                    $fail('NIP sudah terdaftar.');
                }
            }],
            'status_dosen' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'email' => ['required', 'email', 'max:150', function ($attr, $value, $fail) {
                if ($this->store->exists('email', $value)) {
                    $fail('Email sudah dipakai akun lain.');
                }
            }],
            'role' => ['required', Rule::in(array_keys(DosenStore::ROLE))],
            'password' => ['required', 'string', 'min:8'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_publik' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'pangkat' => ['required', Rule::in($this->store->opsiPangkat())],
            'golongan' => ['required', Rule::in($this->store->opsiGolongan())],
            'nomor_sk' => ['required', 'string', 'max:100'],
            'tanggal_sk' => ['required', 'date'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex' => 'NIP harus berupa angka 8–20 digit.',
            'email.required' => 'Email akun wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_publik.image' => 'File foto publik harus berupa gambar.',
            'foto_publik.mimes' => 'Foto publik harus JPG, PNG, atau WebP.',
            'foto_publik.max' => 'Ukuran foto publik maksimal 2 MB.',
            'pangkat.required' => 'Pangkat wajib dipilih.',
            'golongan.required' => 'Golongan wajib dipilih.',
            'nomor_sk.required' => 'Nomor SK wajib diisi.',
            'tanggal_sk.required' => 'Tanggal SK wajib diisi.',
            'tanggal_sk.date' => 'Tanggal SK tidak valid.',
        ]);

        $row = $this->store->create([
            'nama' => $data['nama_lengkap'],
            'nip' => $data['nip'],
            'status' => $data['status_dosen'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => $data['password'],
            'pangkat' => $data['pangkat'],
            'golongan' => $data['golongan'],
            'sk' => $data['nomor_sk'],
            'tanggal' => $data['tanggal_sk'],
        ] + $this->fotoPublikUntukSimpan($request) + $this->fotoAkun($request));

        return response()->json([
            'success' => true,
            'message' => 'Dosen baru berhasil ditambahkan.',
            'data' => $row,
        ], 201);
    }

    /**
     * PUT /api/v1/dosen/{id}
     * Memperbarui data dosen (dapat diakses oleh Admin atau Dosen yang bersangkutan).
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $lama = $this->store->find($id);

        if (! $lama) {
            return response()->json([
                'success' => false,
                'message' => 'Data dosen tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        $isAdmin = ($user->role->nama_role ?? $user->role ?? '') === 'admin'
            || (int) ($user->id_role ?? 0) === 1;

        $isPemilik = (isset($lama['id_user']) && (string) $lama['id_user'] === (string) $user->id)
            || (($lama['email'] ?? '') === $user->email);

        if (! $isAdmin && ! $isPemilik) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengubah data dosen ini.',
            ], 403);
        }

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'regex:/^\d{8,20}$/', function ($attr, $value, $fail) use ($id) {
                if ($this->store->usedByOther('nip', $value, $id)) {
                    $fail('NIP sudah dipakai dosen lain.');
                }
            }],
            'status_dosen' => [$isAdmin ? 'required' : 'nullable', Rule::in(['aktif', 'nonaktif'])],
            'email' => ['required', 'email', 'max:150', function ($attr, $value, $fail) use ($id) {
                if ($this->store->usedByOther('email', $value, $id)) {
                    $fail('Email sudah dipakai akun lain.');
                }
            }],
            'role' => [$isAdmin ? 'required' : 'nullable', Rule::in(array_keys(DosenStore::ROLE))],
            'status_akun' => [$isAdmin ? 'required' : 'nullable', Rule::in(['aktif', 'nonaktif'])],
            'password' => ['nullable', 'string', 'min:8'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_publik' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'pangkat' => ['nullable', 'required_with:golongan,nomor_sk,tanggal_sk', Rule::in($this->store->opsiPangkat())],
            'golongan' => ['nullable', 'required_with:pangkat,nomor_sk,tanggal_sk', Rule::in($this->store->opsiGolongan())],
            'nomor_sk' => ['nullable', 'required_with:pangkat,golongan,tanggal_sk', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'required_with:pangkat,golongan,nomor_sk', 'date'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex' => 'NIP harus berupa angka 8–20 digit.',
            'email.required' => 'Email akun wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_publik.image' => 'File foto publik harus berupa gambar.',
            'foto_publik.mimes' => 'Foto publik harus JPG, PNG, atau WebP.',
            'foto_publik.max' => 'Ukuran foto publik maksimal 2 MB.',
            'pangkat.required_with' => 'Pangkat wajib diisi bila menambah riwayat.',
            'golongan.required_with' => 'Golongan wajib diisi bila menambah riwayat.',
            'nomor_sk.required_with' => 'Nomor SK wajib diisi bila menambah riwayat.',
            'tanggal_sk.required_with' => 'Tanggal SK wajib diisi bila menambah riwayat.',
            'tanggal_sk.date' => 'Tanggal SK tidak valid.',
        ]);

        $riwayatBaru = ! empty($data['pangkat'])
            ? [
                'pangkat' => $data['pangkat'],
                'golongan' => $data['golongan'],
                'sk' => $data['nomor_sk'],
                'tanggal' => $data['tanggal_sk'],
            ]
            : null;

        // Foto publik (tampil di landing page) hanya boleh diatur admin; dosen pemilik akun tidak bisa mengubahnya.
        $fotoPublik = $isAdmin ? $this->fotoPublikUntukSimpan($request) : [];
        $updated = $this->store->update($id, [
            'nama' => $data['nama_lengkap'],
            'nip' => $data['nip'],
            'status' => $isAdmin ? $data['status_dosen'] : $lama['status'],
            'email' => $data['email'],
            'role' => $isAdmin ? $data['role'] : $lama['role'],
            'status_akun' => $isAdmin ? $data['status_akun'] : $lama['status_akun'],
            'password' => $data['password'] ?? null,
        ] + $fotoPublik + $this->fotoAkun($request), $riwayatBaru);

        if (! ($this->store instanceof DosenDbStore) && $updated && $request->hasFile('foto')
            && str_starts_with($lama['foto'] ?? '', 'foto-dosen/')) {
            Storage::disk('public')->delete($lama['foto']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Perubahan data dosen berhasil disimpan.',
            'data' => $updated ?? $this->store->find($id),
        ], 200);
    }

    private function fotoAkun(Request $request): array
    {
        $file = $request->file('foto');
        if (! $file) {
            return [];
        }
        if ($this->store instanceof DosenDbStore) {
            return ['unggahan_foto' => $file];
        }

        return ['foto' => $file->store('foto-dosen', 'public') ?: throw new \RuntimeException('Foto gagal disimpan.')];
    }

    private function fotoPublikUntukSimpan(Request $request): array
    {
        $foto = $request->file('foto_publik');
        if ($foto === null) {
            return [];
        }

        if (! ($this->store instanceof DosenDbStore)) {
            return ['foto_publik' => $foto->store('foto-dosen-publik', 'public')];
        }

        if (! Schema::hasTable('dosen_foto_publik')) {
            throw ValidationException::withMessages([
                'foto_publik' => 'Fitur foto publik belum aktif. Jalankan migrasi database terlebih dahulu.',
            ]);
        }

        return ['foto_publik_data' => [
            'image_data' => $foto->getContent(),
            'mime_type' => $foto->getMimeType(),
        ]];
    }

    private function aktivitas(array $row): array
    {
        $dariStore = $this->store->aktivitas((string) $row['id']);
        if ($dariStore !== null) {
            return $dariStore;
        }

        $strukturKosong = [
            'penelitian' => ['label' => 'Penelitian', 'items' => []],
            'pengabdian' => ['label' => 'Pengabdian', 'items' => []],
            'pengajaran' => ['label' => 'Pengajaran', 'items' => []],
            'kegiatan' => ['label' => 'Kegiatan',   'items' => []],
        ];

        if ((int) $row['id'] > 100) {
            return $strukturKosong;
        }

        return [
            'penelitian' => ['label' => 'Penelitian', 'items' => [
                ['title' => 'Deteksi hoaks dengan machine learning', 'year' => '2026', 'type' => 'Penelitian Terapan', 'role' => 'Ketua'],
                ['title' => 'Analisis sentimen ulasan aplikasi', 'year' => '2025', 'type' => 'Penelitian Dasar', 'role' => 'Anggota'],
                ['title' => 'Sistem rekomendasi mata kuliah', 'year' => '2025', 'type' => 'Penelitian Pengembangan', 'role' => 'Anggota'],
            ]],
            'pengabdian' => ['label' => 'Pengabdian', 'items' => [
                ['title' => 'Pelatihan sensor sederhana pada sistem terbenam', 'year' => '2025', 'type' => 'Pengabdian kepada Masyarakat', 'role' => 'Ketua'],
                ['title' => 'Pendampingan digitalisasi UMKM', 'year' => '2024', 'type' => 'Pengabdian kepada Masyarakat', 'role' => 'Anggota'],
            ]],
            'pengajaran' => ['label' => 'Pengajaran', 'items' => [
                ['title' => 'Pemrograman Web Lanjut', 'year' => '2026', 'type' => 'Semester Ganjil · 3 SKS', 'role' => 'Pengampu'],
                ['title' => 'Basis Data II', 'year' => '2026', 'type' => 'Semester Ganjil · 3 SKS', 'role' => 'Pengampu'],
                ['title' => 'Jaringan Komputer', 'year' => '2025', 'type' => 'Semester Genap · 3 SKS', 'role' => 'Koordinator'],
            ]],
            'kegiatan' => ['label' => 'Kegiatan', 'items' => [
                ['title' => 'Seminar Nasional AI', 'year' => '2026', 'type' => 'Seminar', 'role' => 'Pemateri'],
                ['title' => 'Pelatihan Industri', 'year' => '2025', 'type' => 'Pelatihan', 'role' => 'Peserta'],
                ['title' => 'Kunjungan Industri', 'year' => '2025', 'type' => 'Kunjungan Industri', 'role' => 'Pendamping'],
            ]],
        ];
    }
}
