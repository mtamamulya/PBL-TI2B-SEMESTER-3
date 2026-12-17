@extends('layouts.mahasiswa-tim')

@section('title', 'Riwayat Kegiatan')

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">Riwayat Kegiatan</h1>
            <p class="text-2xl text-gray-400">{{ $k['nama'] }}</p>
            <x-mahasiswa.breadcrumb :items="[
                ['Dashboard', 'mahasiswa.dashboard'],
                ['Kegiatan', 'kegiatan.index'],
                ['Riwayat Kegiatan'],
            ]" />
        </div>
        <a href="{{ route('kegiatan.index') }}"
           class="mt-2 flex h-11 items-center gap-2 rounded-lg bg-blue-100 px-4 text-base font-medium text-brand hover:bg-blue-200">
            Kembali ke kegiatan
        </a>
    </div>

    <section class="flex flex-col gap-5 rounded-lg bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">{{ $k['nama'] }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $k['kategori'] }} · Diajukan oleh {{ $pengaju }}</p>
            </div>
            <span class="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-700">{{ $k['status'] }}</span>
        </div>

        <dl class="grid grid-cols-1 gap-4 border-t border-gray-200 pt-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">Jenis kegiatan</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $k['jenis'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Penyelenggara</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $k['penyelenggara'] }}</dd>
            </div>
            @if ($k['lokasi'] !== '—')
                <div>
                    <dt class="text-sm text-gray-500">Lokasi</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $k['lokasi'] }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-sm text-gray-500">Tanggal mulai</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $k['mulai'] }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Tanggal selesai</dt>
                <dd class="mt-1 font-medium text-gray-900">{{ $k['selesai'] }}</dd>
            </div>
        </dl>
    </section>

    <section class="flex flex-col gap-4 rounded-lg bg-white p-5 shadow-sm" aria-labelledby="riwayat-status">
        <h2 id="riwayat-status" class="text-xl font-semibold text-gray-900">Riwayat status</h2>
        @forelse ($riwayat as $item)
            <article class="border-l-2 border-blue-200 pl-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-medium text-gray-900">{{ $item['status'] }}</h3>
                    <time class="text-sm text-gray-500">{{ $item['tanggal'] }}</time>
                </div>
                @if ($item['catatan'])
                    <p class="mt-1 text-sm text-gray-600">{{ $item['catatan'] }}</p>
                @endif
            </article>
        @empty
            <p class="text-sm text-gray-500">Belum ada riwayat status kegiatan.</p>
        @endforelse
    </section>

    <section class="flex flex-col gap-4 rounded-lg bg-white p-5 shadow-sm" aria-labelledby="anggota-kegiatan">
        <h2 id="anggota-kegiatan" class="text-xl font-semibold text-gray-900">Anggota kegiatan</h2>
        @forelse ($anggota as $member)
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                <span class="font-medium text-gray-900">{{ $member['nama'] }}</span>
                <span class="text-sm text-gray-500">{{ $member['status'] }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">Belum ada anggota kegiatan.</p>
        @endforelse
    </section>

    <section class="flex flex-col gap-4 rounded-lg bg-white p-5 shadow-sm" aria-labelledby="dokumen-kegiatan">
        <h2 id="dokumen-kegiatan" class="text-xl font-semibold text-gray-900">Dokumen pendukung</h2>
        @forelse ($dokumen as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                <div>
                    <p class="font-medium text-gray-900">{{ $document['file'] }}</p>
                    <p class="text-sm text-gray-500">{{ $document['jenis'] }}</p>
                </div>
                @if ($document['url'])
                    <a href="{{ $document['url'] }}" target="_blank" rel="noopener noreferrer"
                       class="text-sm font-medium text-brand hover:underline">Buka dokumen</a>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500">Belum ada dokumen pendukung.</p>
        @endforelse
    </section>
</div>
@endsection
