@extends('layouts.admin')

@section('title', 'Edit Mata Kuliah')

@section('content')
        <main class="px-4 py-8 sm:px-6">
            <h1 class="text-[32px] font-bold leading-[38px] tracking-[-0.2px]">Edit Mata Kuliah</h1>
            <div class="mt-2">
                <x-admin.breadcrumb :items="[['Dashboard', 'admin.dashboard'], ['Kurikulum'], ['Mata Kuliah', 'admin.kurikulum.mata-kuliah'], ['Edit']]" />
            </div>

            @include('kaprodi.partials.mata-kuliah-form', [
                'action' => route('admin.kurikulum.mata-kuliah.update', $mk['id']),
                'method' => 'PUT',
                'routeDaftar' => 'admin.kurikulum.mata-kuliah',
                'kurikulumOptions' => $kurikulumOptions,
                'nilai' => $nilai,
            ])
        </main>
@endsection
