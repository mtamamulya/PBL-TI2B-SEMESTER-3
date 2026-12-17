<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pengajuan')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_trk remove.png') }}?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.31.0/dist/tabler-icons.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="frontend-shell mahasiswa-shell pengajuan-shell min-h-dvh overflow-x-hidden bg-page font-sans text-gray-900 antialiased">
<div class="flex min-h-dvh overflow-visible bg-page text-gray-900 lg:h-full lg:min-h-0 lg:overflow-hidden" data-frontend-shell>
    @include('layouts.partials.pengajuan-sidebar')

    <div class="flex min-w-0 flex-1 flex-col lg:ml-60">
        @include('layouts.partials.pengajuan-header')
        <main class="frontend-main flex min-h-0 min-w-0 flex-1 flex-col overflow-visible lg:overflow-y-auto">
            @if (session('success'))
                <div class="mx-4 mt-4 rounded-lg bg-[#ECFDF5] px-4 py-3 text-sm text-[#047857] sm:mx-6 lg:mx-12">{{ session('success') }}</div>
            @endif
            @if (request()->routeIs('mahasiswa.*'))
                <div class="min-w-0 px-4 py-6 sm:px-6 lg:px-8">
            @endif
            @yield('content')
            @if (request()->routeIs('mahasiswa.*'))
                </div>
            @endif
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>