<?php

namespace App\BackendKel1\ProfilProdi;

use App\Repositories\KetuaProdi;
use App\Support\ApiClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class SlideshowProdi
{
    public static function bawaan(string $namaProdi): array
    {
        return [
            ['img' => 'images/slides/PBL.jpeg', 'title' => 'Pembelajaran Based-Learning (PBL)', 'text' => 'Mahasiswa '.$namaProdi.' mengimplementasikan Kecerdasan Buatan dengan meciptakan Alat Pendeteksi Suhu & Kelembapan dan Program monitoring berbasis website  yang bekerjasama dengan Rumah Sakit Nasional Diponegoro (RSND).'],
            ['img' => 'images/slides/KKL.jpg', 'title' => 'Kuliah Kerja Lapangan (KKL)', 'text' => 'Mahasiswa '.$namaProdi.' melaksanakan Kuliah Kerja Lapangan (KKL) dengan mengunjungi AirNav Indonesia Kantor Cabang Denpasar untuk mempelajari sistem navigasi penerbangan dan teknologi komunikasi udara berbasis industri.'],
            ['img' => 'images/slides/tefa.jpg', 'title' => 'Teaching Factory (TeFa)', 'text' => 'Mahasiswa '.$namaProdi.' melaksanakan kegiatan Teaching Factory (TeFa) melalui praktik langsung pengembangan perangkat lunak dan manajemen sistem jaringan untuk mempersiapkan keterampilan teknis yang siap kerja di industri.'],
            ['img' => 'images/slides/magang.jpg', 'title' => 'Magang Industri', 'text' => 'Mahasiswa '.$namaProdi.' melaksanakan kegiatan Magang di Paragon Technology and Innovation untuk mendapatkan pengalaman kerja nyata dan mengimplementasikan solusi teknologi dalam mendukung inovasi perusahaan.'],
        ];
    }

    public static function isiAwal(object $prodi): void
    {
        foreach (self::bawaan($prodi->nama_prodi) as $i => $slide) {
            $id = DB::table('slideshow_prodi')->insertGetId([
                'id_prodi' => $prodi->id_prodi,
                'judul' => $slide['title'],
                'keterangan' => mb_substr($slide['text'], 0, 300),
                'urutan' => $i + 1,
                'aktif' => true,
                'mime_type' => 'image/jpeg',
                'nama_file' => basename($slide['img']),
                'created_at' => now(), 'updated_at' => now(),
            ], 'id_slideshow');
            self::simpanFoto($id, public_path($slide['img']));
        }
    }

    public static function simpanFoto(int $id, string $path): void
    {
        // Hindari satu baris besar di TiDB. Pemanggil membungkus penggantian foto dalam transaksi.
        $file = new \SplFileObject($path, 'rb');
        $bagian = 0;
        while (! $file->eof()) {
            $isi = $file->fread(1024 * 1024);
            if ($isi === false) {
                throw new \RuntimeException('Foto tidak dapat dibaca.');
            }
            if ($isi !== '') {
                DB::table('slideshow_prodi_foto')->insert([
                    'id_slideshow' => $id, 'bagian' => $bagian++, 'isi' => $isi,
                ]);
            }
        }
        if (! $bagian) {
            throw ValidationException::withMessages(['foto' => 'Foto kosong.']);
        }
    }

    public static function daftar(bool $semua = false): array
    {
        $prodi = KetuaProdi::profil();
        if (! $prodi || ! Schema::hasTable('slideshow_prodi')) {
            return [];
        }

        return DB::table('slideshow_prodi')->where('id_prodi', $prodi->id_prodi)
            ->when(! $semua, fn ($q) => $q->where('aktif', true)->limit(5))
            ->orderBy('urutan')->orderBy('id_slideshow')->get()
            ->map(fn ($s) => [
                'id' => (int) $s->id_slideshow,
                'judul' => $s->judul,
                'keterangan' => $s->keterangan,
                'urutan' => (int) $s->urutan,
                'aktif' => (bool) $s->aktif,
                'foto_url' => route($semua ? 'api.slideshow.staf.foto' : 'api.slideshow.foto', $s->id_slideshow, false),
            ])->all();
    }

    public static function beranda(string $namaProdi): array
    {
        try {
            $items = ApiClient::satuAplikasi() ? self::daftar() : (ApiClient::publik()->get('/prodi/slideshow')['data'] ?? []);
            $slides = collect($items)->filter(fn ($s) => ($s['aktif'] ?? false) && filled($s['judul'] ?? null)
                && filled($s['keterangan'] ?? null) && is_numeric($s['id'] ?? null))
                ->take(5)->map(fn ($s) => [
                    'img' => route('api.slideshow.foto', $s['id'], false),
                    'title' => $s['judul'], 'text' => $s['keterangan'],
                ])->values()->all();
            if ($slides) {
                return $slides;
            }
        } catch (Throwable $e) {
            report($e);
        }

        return self::bawaan($namaProdi);
    }
}
