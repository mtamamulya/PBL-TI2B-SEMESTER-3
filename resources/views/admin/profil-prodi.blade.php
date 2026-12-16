@extends($layout ?? 'layouts.admin')

@section('title', 'Profil Prodi')

@section('content')
@php
    $prefix = $prefix ?? 'admin';
    $crumbs = $prefix === 'admin'
        ? [['Dashboard', 'admin.dashboard'], ['Data Prodi'], ['Profil Prodi']]
        : [['Dashboard', 'kaprodi.dashboard'], ['Data Prodi'], ['Profil Prodi']];
@endphp
<main class="p-4 pb-10 sm:p-6">
    <h1 class="mt-[6px] text-[32px] font-bold leading-10 tracking-[-0.3px]">Profil Prodi</h1>
    <x-admin.breadcrumb :items="$crumbs" />

    @if ($dummy ?? false)
        <p class="mt-4 max-w-[1152px] rounded-lg border border-[#F5D58A] bg-[#FFF8E6] px-4 py-2 text-sm text-[#8A5A00]">
            Mode dummy: data disimpan sementara di session, belum ke database.
        </p>
    @endif

    {{-- Tiap bagian = satu file sendiri (pembagian kerja Fase 2). Kirim $profil, $prefix. --}}
    <div class="mt-6 max-w-[1152px] space-y-6">
        @if ($prefix === 'admin')
        @include('admin.profil-prodi._identitas')         {{-- Fase 2A --}}
        @include('admin.profil-prodi._ketua')
        @include('admin.profil-prodi._visi-deskripsi')    {{-- Fase 2A --}}
        @include('admin.profil-prodi._daftar-poin')       {{-- Fase 2B --}}
        @include('admin.profil-prodi._kontak-sosial')     {{-- Fase 2A --}}
        @include('admin.profil-prodi._logo')              {{-- Fase 2B --}}
        @else
            @include('admin.profil-prodi._hanya-baca')
            @include('admin.profil-prodi._ketua')
        @endif
        @include('admin.profil-prodi._slideshow')
        @include('admin.profil-prodi._fasilitas')
    </div>
</main>
@endsection
