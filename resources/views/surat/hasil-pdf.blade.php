{{-- resources/views/surat/hasil-pdf.blade.php — surat persetujuan final (dompdf, CSS sederhana tanpa Tailwind) --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Persetujuan Kegiatan</title>
<style>
    @page { margin: 2cm 2.2cm; }
    body { font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; color: #000; }
    .kop { width: 100%; border-bottom: 2px solid #444; padding-bottom: 6px; margin-bottom: 14px; }
    .kop td { vertical-align: middle; }
    .kop .teks { text-align: center; line-height: 1.3; }
    .kop .t1 { font-size: 12pt; text-transform: uppercase; }
    .kop .t2 { font-size: 10pt; }
    .kanan { text-align: right; }
    .meta td { vertical-align: top; padding: 0 6px 0 0; }
    .isi { text-align: justify; margin-top: 16px; }
    .ttd { margin-top: 36px; margin-left: 58%; }
    .ttd img { max-height: 70px; max-width: 200px; }
    .garis { page-break-before: always; }
    table.daftar { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.daftar th, table.daftar td { border: 1px solid #000; padding: 3px 6px; }
    table.daftar th { text-align: left; }
    .tengah { text-align: center; }
</style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width:80px">@if ($logo)<img src="{{ $logo }}" style="width:72px" alt="">@endif</td>
            <td class="teks">
                <div class="t1">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</div>
                <div class="t1">Politeknik Negeri Semarang</div>
                <div class="t2">Jalan Prof. H. Soedarto, S.H., Tembalang, Semarang 50275</div>
                <div class="t2">Telepon (024) 7473417, 7499585, 7499586</div>
                <div class="t2">Laman www.polines.ac.id, Surel sekretariat@polines.ac.id</div>
            </td>
            <td style="width:80px"></td>
        </tr>
    </table>

    <div class="kanan">Semarang, {{ $tanggalSurat }}</div>

    <table class="meta">
        <tr><td>Nomor</td><td>:</td><td>{{ $nomor }}</td></tr>
        @if ($jumlahLampiran > 0)
            <tr><td>Lampiran</td><td>:</td><td>{{ $jumlahLampiran }} berkas</td></tr>
        @endif
        <tr><td>Hal</td><td>:</td><td><strong>Persetujuan Kegiatan</strong></td></tr>
    </table>

    <div class="isi">{!! nl2br(e($isiSurat)) !!}</div>

    <div class="ttd">
        <div>Ketua Program Studi,</div>
        <div style="height:75px"><img src="{{ $ttd }}" alt="Tanda tangan"></div>
        <div><strong><u>{{ $namaKaprodi }}</u></strong></div>
        <div>NIP. {{ $nipKaprodi }}</div>
    </div>

    @if ($jumlahLampiran > 0)
        <div class="garis">
            <table class="meta">
                <tr><td>Lampiran</td><td>:</td><td>Surat Persetujuan Kegiatan</td></tr>
                <tr><td>Nomor</td><td>:</td><td>{{ $nomor }}</td></tr>
                <tr><td>Tanggal</td><td>:</td><td>{{ $tanggalSurat }}</td></tr>
            </table>

            <p style="margin-top:14px"><strong>Daftar Lampiran</strong></p>
            <ol>
                @if ($adaLampiran)<li>Daftar Peserta (halaman ini)</li>@endif
                @foreach ($lampiranDokumen as $nama)<li>{{ $nama }}</li>@endforeach
            </ol>

            @if ($adaLampiran)
                <p class="tengah" style="margin-top:18px"><strong>DAFTAR PESERTA</strong><br>{{ $judul }}</p>
                <table class="daftar">
                    <thead><tr><th style="width:40px" class="tengah">No</th><th>Nama</th><th style="width:130px">Keterangan</th></tr></thead>
                    <tbody>
                        @foreach ($peserta as $i => [$nama, $peran])
                            <tr><td class="tengah">{{ $i + 1 }}</td><td>{{ $nama }}</td><td>{{ $peran }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="ttd">
                <div>Ketua Program Studi,</div>
                <div style="height:75px"><img src="{{ $ttd }}" alt="Tanda tangan"></div>
                <div><strong><u>{{ $namaKaprodi }}</u></strong></div>
                <div>NIP. {{ $nipKaprodi }}</div>
            </div>
        </div>
    @endif
</body>
</html>