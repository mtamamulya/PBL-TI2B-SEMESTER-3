<?php

/**
 * Membuat SATU contoh pengajuan dari mahasiswa untuk sebuah kategori, dicari dari NAMA (bawaan: "Pengajuan Lomba").
 * Nomor di tabel web hanyalah nomor urut, bukan id asli, jadi kategori dicari lewat nama.
 * Isiannya dibuat otomatis dari isian_kategori milik kategori itu, jadi cocok dengan template/form yang sudah dibuat admin.
 *
 * Jalankan dari root project API (yang terhubung ke TiDB):
 *   php artisan tinker --execute="require base_path('uji-pengajuan.php');"
 * Kategori lain / jumlah lain: ubah $NAMA_KATEGORI dan $JUMLAH di bawah.
 * Hapus contoh yang dibuat skrip ini:
 *   php artisan tinker --execute="App\Models\Kegiatan::where('nama_kegiatan','like','[CONTOH]%')->get()->each->delete();"
 */

use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

$NAMA_KATEGORI = 'Pengajuan Lomba';
$JUMLAH = 1;

$cocok = Kategori::with('isianKategori')->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower($NAMA_KATEGORI)])->get();
if ($cocok->isEmpty()) {
    echo "Kategori bernama \"{$NAMA_KATEGORI}\" tidak ditemukan. Kategori yang ada:\n";
    Kategori::orderBy('id_kategori')->get(['id_kategori', 'nama_kategori'])
        ->each(fn ($k) => print ("  [{$k->id_kategori}] {$k->nama_kategori}\n"));

    return;
}
if ($cocok->count() > 1) {
    echo "Ada {$cocok->count()} kategori bernama \"{$NAMA_KATEGORI}\" (id: ".$cocok->pluck('id_kategori')->implode(', ')."). Memakai yang terbaru.\n";
}
$kategori = $cocok->sortByDesc('id_kategori')->first();
echo "Memakai kategori id asli {$kategori->getKey()}\n";
echo "Kategori: {$kategori->nama_kategori} (kebutuhan: ".($kategori->kebutuhan ?? '-').")\n";

// ---------- akun mahasiswa contoh ----------
$idRole = DB::table('roles')->whereRaw('LOWER(nama_role) = ?', ['mahasiswa'])->value('id_role')
    ?? DB::table('roles')->insertGetId(['nama_role' => 'mahasiswa'], 'id_role');

$user = User::where('email', 'contoh.mahasiswa@uji.test')->first()
    ?? User::create(['id_role' => $idRole, 'email' => 'contoh.mahasiswa@uji.test', 'password' => Hash::make('password')]);

if (! DB::table('mahasiswa')->where('id_user', $user->getKey())->exists()) {
    DB::table('mahasiswa')->insert([
        'id_user' => $user->getKey(), 'nim' => '3.34.24.0.99', 'nama' => 'Contoh Mahasiswa',
        'tahun_masuk' => 2024, 'created_at' => now(), 'updated_at' => now(),
    ]);
}
echo "Pengaju: {$user->email} (password: password)\n";

// ---------- dosen contoh (hanya bila kategori punya isian bertipe dosen dan tabel dosen kosong) ----------
$idDosen = null;
if ($kategori->isianKategori->contains('jenis_input', 'dosen')) {
    $idDosen = DB::table('dosen')->value('id_dosen');
    if (! $idDosen) {
        $roleDosen = DB::table('roles')->whereRaw('LOWER(nama_role) = ?', ['dosen'])->value('id_role')
            ?? DB::table('roles')->insertGetId(['nama_role' => 'dosen'], 'id_role');
        $userDosen = User::where('email', 'contoh.dosen@uji.test')->first()
            ?? User::create(['id_role' => $roleDosen, 'email' => 'contoh.dosen@uji.test', 'password' => Hash::make('password')]);
        $idDosen = DB::table('dosen')->insertGetId([
            'id_user' => $userDosen->getKey(), 'nip' => '198001012005011001', 'nama' => 'Contoh Dosen Pembimbing',
            'created_at' => now(), 'updated_at' => now(),
        ], 'id_dosen');
        echo "Dosen contoh dibuat: contoh.dosen@uji.test\n";
    }
}

// ---------- nilai contoh per isian ----------
$contoh = function ($isian, int $n) use ($idDosen) {
    $nama = strtolower(str_replace([' ', '-'], '_', trim($isian->input)));
    $has = fn (string ...$kata) => collect($kata)->contains(fn ($k) => str_contains($nama, $k));

    switch ($isian->jenis_input) {
        case 'angka':
            return $has('biaya', 'dana') ? '500000' : '1';
        case 'tanggal':
            return $has('selesai', 'akhir')
                ? now()->addDays(15)->toDateString()
                : now()->addDays(14)->toDateString();
        case 'paragraf':
            return 'Mengikuti lomba untuk mengasah kemampuan dan mewakili Prodi TRK Polines. (contoh data)';
        case 'tingkat_kejuaraan':
            return 'nasional';
        case 'jenis_prestasi':
            return 'non-akademik';
        case 'dosen':
            return $idDosen ? (string) $idDosen : null;
        case 'berkas':
            return null; // berkas tidak dibuat otomatis
        default: // teks
            return match (true) {
                $has('lokasi', 'tempat') => 'Politeknik Negeri Semarang',
                $has('penyelenggara') => 'Himpunan Mahasiswa Teknologi Informasi',
                $has('nama_lomba', 'lomba', 'nama_kegiatan') => 'Lomba Web Design Nasional',
                $has('link', 'website', 'url', 'tautan') => 'https://contoh.test/lomba',
                $has('posisi', 'peran') => 'Peserta',
                $has('bidang') => 'Web Design',
                $has('tim') => 'Tim Contoh '.$n,
                default => 'Contoh '.$isian->input,
            };
    }
};

// ---------- buat pengajuan ----------
for ($i = 1; $i <= $JUMLAH; $i++) {
    DB::transaction(function () use ($kategori, $user, $contoh, $i) {
        $kegiatan = Kegiatan::create([
            'id_kategori' => $kategori->getKey(),
            'id_user' => $user->getKey(),
            'nama_kegiatan' => '[CONTOH] '.$kategori->nama_kategori.' '.now()->format('d/m H:i').' #'.$i,
        ]);

        $kegiatan->anggota()->create(['id_user' => $user->getKey(), 'peran' => 'ketua']);

        $dilewati = [];
        foreach ($kategori->isianKategori as $isian) {
            $nilai = $contoh($isian, $i);
            if ($nilai === null) {
                $dilewati[] = $isian->input.' ('.$isian->jenis_input.')'.($isian->aturan === 'NOT NULL' ? ' WAJIB' : '');

                continue;
            }
            try {
                $kegiatan->detail()->create(['id_isian_kategori' => $isian->getKey(), 'isian' => $nilai]);
            } catch (Throwable $e) {
                $dilewati[] = $isian->input.' -> '.$e->getMessage();
            }
        }

        // Tabel timeline versi terbaru punya kolom id_user (pencatat status); diisi bila kolomnya ada.
        $baris = ['status' => 'diajukan', 'tanggal_status' => now()];
        if (Schema::hasColumn('timeline', 'id_user')) {
            $baris['id_user'] = $user->getKey();
        }
        $kegiatan->timeline()->forceCreate($baris);

        echo "Dibuat: kegiatan #{$kegiatan->getKey()} {$kegiatan->nama_kegiatan}\n";
        foreach ($dilewati as $d) {
            echo "  dilewati: {$d}\n";
        }
    });
}

echo "Selesai. Lihat di halaman Pengajuan (admin) — statusnya 'diajukan'.\n";
