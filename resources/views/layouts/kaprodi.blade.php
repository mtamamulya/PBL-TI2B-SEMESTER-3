<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Dashboard') · Kaprodi TRK</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo_trk remove.png') }}?v=1">
    <link rel="apple-touch-icon" href="{{ asset('images/logo_trk remove.png') }}?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        // Skala panel otomatis: lebar kerja panel dibuat setara 1440px di semua ukuran laptop.
        (function () {
            var BASE = 1440, MIN = 0.75, MAX = 1.6;   // ubah BASE untuk memperbesar/memperkecil semua halaman
            function skala() {
                var w = window.innerWidth;
                document.documentElement.style.zoom = w < 1024 ? 1 : Math.min(MAX, Math.max(MIN, w / BASE));
            }
            skala();
            window.addEventListener('resize', skala);
        })();
    </script>
</head>
<body class="bg-[#F5F5F5] font-['Plus_Jakarta_Sans',sans-serif] text-[#111] antialiased"
      x-data="{
          menuBuka: false,
          layarSempit: window.innerWidth < 1024,
          perbaruiLayar() {
              this.layarSempit = window.innerWidth < 1024;
              if (!this.layarSempit && this.menuBuka) {
                  this.menuBuka = false;
                  document.body.classList.remove('overflow-hidden');
              }
          },
          bukaMenu() {
              this.menuBuka = true;
              if (this.layarSempit) {
                  document.body.classList.add('overflow-hidden');
              }
              this.$nextTick(() => {
                  this.$refs.tombolTutupMenu?.focus();
              });
          },
          tutupMenu(kembalikanFokus = true) {
              this.menuBuka = false;
              document.body.classList.remove('overflow-hidden');
              if (kembalikanFokus) {
                  this.$nextTick(() => {
                      this.$refs.tombolMenu?.focus();
                  });
              }
          },
          toggleMenu() {
              this.menuBuka ? this.tutupMenu(true) : this.bukaMenu();
          }
      }"
      x-on:resize.window="perbaruiLayar()"
      x-on:keydown.escape.window="if (menuBuka) tutupMenu(true)">

    <aside id="sidebar-kaprodi"
           x-bind:inert="!menuBuka && layarSempit"
           :class="menuBuka ? 'translate-x-0 visible' : '-translate-x-full invisible lg:visible lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 flex w-60 -translate-x-full invisible flex-col overflow-y-hidden overscroll-y-contain bg-[linear-gradient(180deg,#1F66E5_0%,#1550BD_50%,#0B2F7A_100%)] text-white shadow-[2px_0_12px_rgba(0,0,0,0.18)] transition-transform lg:visible lg:translate-x-0 lg:shadow-none">
        <div class="flex h-[70px] shrink-0 items-center justify-between gap-2 px-4 lg:justify-center lg:px-6">
            <a href="{{ route('kaprodi.dashboard') }}" class="flex items-center justify-center">
                <img src="{{ asset('images/logo-trk new.png') }}" alt="Teknologi Rekayasa Komputer" class="h-13 w-auto object-contain">
            </a>
            <button type="button"
                    x-ref="tombolTutupMenu"
                    x-on:click="tutupMenu(true)"
                    aria-label="Tutup menu navigasi"
                    class="inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-md text-white/90 transition-colors hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white lg:hidden">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6l-12 12"/>
                </svg>
            </button>
        </div>
        <x-kaprodi.sidebar />
    </aside>

    <div x-show="menuBuka"
         x-cloak
         x-on:click="tutupMenu(true)"
         aria-hidden="true"
         class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>

    <div class="relative min-w-0 lg:ml-60">
        {{-- Header --}}
        <header class="sticky top-0 z-30 flex h-[70px] items-center gap-4 bg-white px-3">
            <button type="button"
                    x-ref="tombolMenu"
                    x-on:click="toggleMenu()"
                    :aria-expanded="menuBuka.toString()"
                    aria-controls="sidebar-kaprodi"
                    :aria-label="menuBuka ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                    class="inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-md border border-[#E4E4E7] text-[#111] transition-colors hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1F66E5] lg:hidden">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <x-notifikasi-lonceng prefix="kaprodi" />

            <div class="shrink-0 pr-4">
                <x-user-menu :nama="session('kaprodi.nama', 'Kaprodi TRK')" peran="Kaprodi"
             :logout="route('kaprodi.logout')" :profil="route('kaprodi.profil')" />
            </div>
        </header>

        <div class="relative min-w-0">
            @yield('content')
        </div>
    </div>

    @include('admin-kaprodi.dialog-kel-1')
    @include('layouts.kel_1-success-banner-script')
    @stack('scripts')
</body>
</html>