<?php

namespace App\BackendKel1\KegiatanAdmin;

use App\BackendKel1\KategoriKegiatan\PilihanBaku;
use App\Models\JenisDokumen;
use App\Models\Kategori;
use App\Models\KelompokBidang;
use App\Models\Skim;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class IsianKegiatanAdmin
{
    /** Opsi untuk isian pilihan yang sudah ada sebelum tipe pilihan baku diperkenalkan. */
    public static function pilihanLama(string $nama, string $tipe): ?array
    {
        if ($tipe !== 'pilihan') {
            return null;
        }

        $opsi = match ($nama) {
            'skim' => Skim::query()->orderBy('nama_skim')->pluck('nama_skim'),
            'kelompok_bidang' => KelompokBidang::query()->orderBy('nama_kelompok_bidang')->pluck('nama_kelompok_bidang'),
            default => null,
        };

        return $opsi?->map(fn ($nilai) => ['nilai' => $nilai, 'label' => $nilai])->all();
    }

    /** Dipanggil di dalam transaksi simpan setelah kategori dikunci. */
    public static function validasi(Kategori $kategori, array $jawaban, array $jenisDokumen = [], array $anggotaTim = []): array
    {
        $fields = $kategori->isianKategori()->orderBy('id_isian_kategori')->lockForUpdate()->get()
            ->map(fn ($field) => [
                'id' => $field->getKey(),
                'input' => $field->input,
                'jenis_input' => $field->jenis_input,
                'wajib' => strtoupper(trim((string) $field->aturan)) === 'NOT NULL',
                'jumlah_isian' => $field->jumlah_isian,
            ])->keyBy('id');

        $rules = [];
        $attributes = [];
        foreach ($jawaban as $id => $baris) {
            if (! $fields->has($id) || array_filter(array_keys($baris), fn ($key) => ! is_int($key) || $key < 0)) {
                throw ValidationException::withMessages(['detail' => 'Daftar isian kategori berubah atau tidak valid. Periksa kembali isian yang tersedia.']);
            }
            $jawaban[$id] = array_filter($baris, fn ($value) => $value !== null && $value !== '');
        }

        $jenis = $kategori->jenisKegiatan?->nama_jenis_kegiatan ?? '';
        $isianPeserta = $fields->filter(fn (array $field) => PesertaKegiatan::isian($jenis, $field));

        $fieldKepesertaan = $fields->first(fn (array $field) => $field['jenis_input'] === 'kepesertaan'
            || strcasecmp(trim($field['input']), 'Kepesertaan') === 0);
        $nilaiKepesertaan = $fieldKepesertaan
            ? strtolower(trim((string) (reset($jawaban[$fieldKepesertaan['id']] ?? []) ?: '')))
            : null;

        if ($fieldKepesertaan && $nilaiKepesertaan !== 'tim') {
            foreach ($isianPeserta as $id => $field) {
                $jawaban[$id] = [];
            }
            $anggotaTim = [];
        }

        foreach ($fields as $id => $field) {
            $key = "detail.$id";
            $isPesertaDanBukanTim = $isianPeserta->has($id) && $fieldKepesertaan && $nilaiKepesertaan !== 'tim';
            $rules[$key] = [($field['wajib'] && ! $isPesertaDanBukanTim) ? 'required' : 'sometimes', 'array'];
            if ($isianPeserta->has($id)) {
                $rules["$key.*"] = ['required', 'string', 'max:30', PesertaKegiatan::FORMAT];
            } else {
                $rules["$key.*"] = ['required', ...self::aturanNilai($field)];
            }
            if (! $isianPeserta->has($id) && $field['jumlah_isian'] > 0) {
                $rules[$key][] = 'max:'.$field['jumlah_isian'];
            }
            $attributes[$key] = $attributes["$key.*"] = $field['input'];
        }

        if ($anggotaTim !== []) {
            $rules['anggota_tim'] = ['array'];
            $rules['anggota_tim.*'] = ['required', 'string', 'max:30', PesertaKegiatan::FORMAT];
            $attributes['anggota_tim'] = $attributes['anggota_tim.*'] = 'Anggota Kegiatan';
        }

        Validator::make(['detail' => $jawaban, 'anggota_tim' => $anggotaTim], $rules, [], $attributes)->validate();

        if ($fieldKepesertaan && $nilaiKepesertaan === 'tim') {
            $adaPeserta = $anggotaTim !== [] || $isianPeserta->contains(fn ($f, $id) => ! empty($jawaban[$id]));
            if (! $adaPeserta) {
                $targetGalat = $isianPeserta->isNotEmpty()
                    ? 'detail.'.$isianPeserta->keys()->first()
                    : 'anggota_tim';
                throw ValidationException::withMessages([
                    $targetGalat => 'Pilih minimal satu anggota kegiatan untuk kepesertaan Tim.',
                ]);
            }
        }

        $dokumenIsian = [];
        $dokumenFields = $fields->filter(fn (array $field) => in_array($field['jenis_input'], ['tautan', 'berkas'], true));
        foreach ($dokumenFields as $id => $field) {
            $barisIsian = $jawaban[$id] ?? [];
            $barisJenis = is_array($jenisDokumen[$id] ?? null) ? $jenisDokumen[$id] : [];

            foreach ($barisJenis as $idx => $idJenisDok) {
                if (($idJenisDok !== null && $idJenisDok !== '') && ! array_key_exists($idx, $barisIsian)) {
                    throw ValidationException::withMessages([
                        "detail.$id.$idx" => "{$field['input']} wajib diisi jika jenis dokumen dipilih.",
                    ]);
                }
            }

            foreach ($barisIsian as $idx => $nilai) {
                $idJenisDok = $barisJenis[$idx] ?? null;
                $masterJenis = ($idJenisDok !== null && $idJenisDok !== '' && ctype_digit((string) $idJenisDok))
                    ? JenisDokumen::query()->find((int) $idJenisDok)
                    : null;

                if (! $masterJenis) {
                    throw ValidationException::withMessages([
                        "detail_jenis_dokumen.$id.$idx" => "Jenis dokumen wajib dipilih untuk {$field['input']}.",
                    ]);
                }

                $dokumenIsian[] = [
                    'id_isian' => $id,
                    'baris' => $idx,
                    'label_isian' => $field['input'],
                    'jenis_input' => $field['jenis_input'],
                    'nilai' => $nilai,
                    'id_jenis_dokumen' => (int) $masterJenis->id_jenis_dokumen,
                    'nama_jenis_dokumen' => (string) $masterJenis->nama_jenis_dokumen,
                ];
            }
        }

        $tanggal = $fields->where('jenis_input', 'tanggal')->keyBy('input');
        $awal = $tanggal['tanggal_mulai']['id'] ?? null;
        $akhir = $tanggal['tanggal_selesai']['id'] ?? null;
        if ($awal && $akhir && ! empty($jawaban[$awal]) && ! empty($jawaban[$akhir])
            && reset($jawaban[$akhir]) < reset($jawaban[$awal])) {
            throw ValidationException::withMessages(["detail.$akhir" => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);
        }

        $peserta = [];
        foreach ($isianPeserta as $id => $field) {
            if (empty($jawaban[$id])) {
                continue;
            }
            [$idPeserta, $ringkasan] = PesertaKegiatan::pilih($jenis, $jawaban[$id], "detail.$id");
            $peserta = array_merge($peserta, $idPeserta);
            $jawaban[$id] = [$ringkasan];
        }

        if ($anggotaTim !== []) {
            [$idPesertaTim] = PesertaKegiatan::pilih($jenis, $anggotaTim, 'anggota_tim');
            $peserta = array_merge($peserta, $idPesertaTim);
        }

        return [$fields, $jawaban, array_values(array_unique($peserta)), $dokumenIsian];
    }

    private static function aturanNilai(array $field): array
    {
        $tipe = $field['jenis_input'];
        $opsi = PilihanBaku::nilai($tipe) ?? collect(self::pilihanLama($field['input'], $tipe))->pluck('nilai')->all();
        if ($opsi !== [] || $tipe === 'dosen' || ($tipe === 'pilihan' && in_array($field['input'], ['skim', 'kelompok_bidang'], true))) {
            return ['string', Rule::in($opsi)];
        }

        return match ($tipe) {
            'angka' => ['numeric'],
            'rupiah' => ['numeric', 'min:0'],
            'tanggal' => ['date_format:Y-m-d'],
            'tautan' => ['url', 'max:2048'],
            'berkas' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt', 'max:5120'],
            default => ['string', 'max:10000'],
        };
    }
}
