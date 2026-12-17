@extends('layouts.publik')

@section('title', 'Fasilitas - Teknologi Rekayasa Komputer')
@section('description', 'Fasilitas Teknologi Rekayasa Komputer')

@php
    $first = $daftar[$aktif] ?? null;
    $galeriAwal = $first['foto'] ?? [];
    $fotoUtamaAwal = $first['foto_utama']['url'] ?? ($galeriAwal[0]['url'] ?? null);
@endphp

@section('content')
    <style>
        .fas-fade {
            transition: opacity .22s ease-out;
        }

        .fas-hide {
            opacity: 0;
        }
    </style>

    <div class="flex min-h-screen flex-col overflow-x-clip bg-[#F8F9FC] font-['Plus_Jakarta_Sans',sans-serif] text-[#4F4F4F]">

        <x-navbar-publik />

        {{-- Jarak atas mengimbangi navbar fixed (64px mobile, 70px md+) agar breadcrumb kembali selalu terlihat --}}
        <main class="mx-auto w-full max-w-[1080px] flex-1 px-4 pt-20 pb-8 sm:px-6 sm:pt-24 sm:pb-10 md:pt-[90px] lg:px-8">

            {{-- Tombol Kembali --}}
            <a href="{{ route('home') }}#fasilitas"
                class="mb-4 inline-flex min-h-[36px] items-center gap-2 rounded-full bg-[#27F] py-1 pl-1 pr-3.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3A8C] focus-visible:ring-offset-2 sm:mb-5 sm:text-sm">
                <span class="flex size-[26px] shrink-0 items-center justify-center rounded-full bg-[#5695FB]">
                    <x-icon name="chevron-left" :size="14" :stroke="2.5" class="text-white" />
                </span>
                Kembali
            </a>

            @if ($gagal ?? false)
                <div role="alert"
                    class="flex min-h-[300px] flex-col items-center justify-center gap-2.5 rounded-[24px] bg-white px-6 py-12 text-center shadow-[0_0_0_4px_#E3E3E3]">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-red-50 text-red-600">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 8v4M12 16h.01" />
                        </svg>
                    </span>
                    <h1 class="text-lg font-bold text-[#111827] sm:text-xl">Gagal memuat data fasilitas</h1>
                    <p class="max-w-md text-sm leading-relaxed text-[#6B7280]">
                        Terjadi kendala saat mengambil informasi fasilitas dari server. Silakan muat ulang halaman beberapa saat lagi.
                    </p>
                </div>
            @elseif ($first)
                {{-- Card Fasilitas --}}
                <section id="fas-card"
                    class="flex flex-col rounded-[20px] bg-white p-3.5 shadow-[0_0_0_4px_#E3E3E3] sm:rounded-[26px] sm:p-5 lg:p-6">

                    {{-- Header Mini Card (khusus HP) --}}
                    <div class="mb-2.5 flex items-center justify-between sm:hidden">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#EBF3FE] px-2.5 py-0.5 text-[11px] font-semibold text-[#0043AD]">
                            Fasilitas TRK
                        </span>
                        <span id="fas-counter" class="text-xs font-medium text-[#737C8D]">
                            {{ $aktif + 1 }} dari {{ count($daftar) }}
                        </span>
                    </div>

                    {{-- Grid Utama: Foto di kiri, Judul & Deskripsi di kanan --}}
                    <div class="grid items-center gap-3.5 sm:gap-5 lg:grid-cols-[1.25fr_1fr] lg:gap-7">

                        {{-- Kolom Kiri: Foto Utama + Kontrol Galeri (hanya muncul jika foto > 1) --}}
                        <div class="flex min-w-0 flex-col gap-2.5">
                            <div id="fas-galeri-stage" tabindex="0" aria-label="Area foto fasilitas"
                                class="relative aspect-[16/10] w-full overflow-hidden rounded-[14px] bg-[#E4EDFB] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2277FF] sm:max-h-[265px] sm:rounded-[18px] lg:max-h-[285px]">

                                {{-- Placeholder tetap berukuran sama saat tidak ada foto atau gambar gagal dimuat --}}
                                <div id="fas-placeholder" aria-hidden="true"
                                    class="{{ $fotoUtamaAwal ? 'hidden' : 'flex' }} absolute inset-0 flex-col items-center justify-center gap-2 bg-[linear-gradient(135deg,#DCE8FA,#C5DAFA)] px-4 text-center text-[#0B3A8C]">
                                    <svg class="size-10 opacity-70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="16" rx="2.5" />
                                        <circle cx="8.5" cy="9.5" r="1.5" />
                                        <path d="M21 15l-4.5-4.5a1.5 1.5 0 0 0-2.1 0L6 19" />
                                    </svg>
                                    <span class="text-xs font-semibold opacity-80">Foto fasilitas belum tersedia</span>
                                </div>

                                <img id="fas-main"
                                    src="{{ $fotoUtamaAwal ?? '' }}"
                                    alt="{{ $first['nama'] }}"
                                    class="fas-fade absolute inset-0 h-full w-full object-cover {{ $fotoUtamaAwal ? '' : 'hidden' }}">

                                {{-- Kontrol Prev/Next Foto (hanya tampil bila fasilitas punya > 1 foto) --}}
                                <div id="fas-photo-controls" class="{{ count($galeriAwal) > 1 ? '' : 'hidden' }}">
                                    <button type="button" id="fas-photo-prev"
                                        aria-label="Foto fasilitas sebelumnya"
                                        class="absolute left-2.5 top-1/2 z-10 flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-black/75 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        <x-icon name="chevron-left" :size="16" :stroke="2.2" />
                                    </button>
                                    <button type="button" id="fas-photo-next"
                                        aria-label="Foto fasilitas berikutnya"
                                        class="absolute right-2.5 top-1/2 z-10 flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-black/75 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        <x-icon name="chevron-right" :size="16" :stroke="2.2" />
                                    </button>
                                    <span id="fas-photo-badge"
                                        class="absolute bottom-2.5 right-2.5 rounded-full bg-black/60 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-xs">
                                        1 / {{ max(count($galeriAwal), 1) }}
                                    </span>
                                </div>
                            </div>

                            {{-- Thumbnail Foto Tambahan (hanya tampil bila fasilitas punya > 1 foto) --}}
                            <div id="fas-photo-strip-wrap" class="{{ count($galeriAwal) > 1 ? 'flex' : 'hidden' }} items-center gap-2">
                                <span id="label-pilih-foto" class="shrink-0 text-[10px] font-bold uppercase tracking-wider text-[#737C8D]">
                                    Foto:
                                </span>
                                <div id="fas-photo-thumbs" role="group" aria-labelledby="label-pilih-foto"
                                    class="flex min-w-0 flex-1 gap-2 overflow-x-auto py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                    @if (count($galeriAwal) > 1)
                                        @foreach ($galeriAwal as $idxFoto => $fotoItem)
                                            <button type="button"
                                                data-photo-index="{{ $idxFoto }}"
                                                aria-pressed="{{ $idxFoto === 0 ? 'true' : 'false' }}"
                                                aria-label="Pilih foto {{ $idxFoto + 1 }} dari {{ count($galeriAwal) }} untuk {{ $first['nama'] }}"
                                                class="relative h-[44px] w-[66px] shrink-0 cursor-pointer overflow-hidden rounded-lg bg-[#E4EDFB] ring-2 ring-offset-1 transition focus:outline-none focus-visible:ring-[#0B3A8C] {{ $idxFoto === 0 ? 'ring-[#2277FF]' : 'ring-transparent opacity-75 hover:opacity-100' }}">
                                                <img src="{{ $fotoItem['url'] }}" alt="" loading="lazy"
                                                    onerror="this.classList.add('hidden');"
                                                    class="h-full w-full object-cover">
                                            </button>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Kolom Kanan: Badge + Judul + Deskripsi --}}
                        <div id="fas-text" class="fas-fade flex min-w-0 flex-col justify-center gap-2 px-0.5 sm:gap-2.5 sm:px-0">
                            <div
                                class="hidden w-fit items-center gap-1.5 rounded-full bg-[#EBF3FE] px-3 py-1 text-[11px] font-semibold text-[#0043AD] sm:inline-flex">
                                Fasilitas Laboratorium &amp; Ruang
                            </div>
                            <h1 id="fas-title"
                                class="break-words text-lg font-bold leading-tight tracking-[-0.3px] text-[#111827] sm:text-2xl lg:text-[26px] xl:text-[28px]">
                                {{ $first['nama'] }}
                            </h1>
                            <p id="fas-desc"
                                class="{{ filled($first['deskripsi']) ? '' : 'hidden' }} break-words text-[13px] leading-relaxed text-[#4F4F4F] sm:text-sm sm:leading-6 lg:text-[14px] lg:leading-relaxed">
                                {{ $first['deskripsi'] }}
                            </p>
                        </div>
                    </div>

                    {{-- Navigasi Bawah: Thumbnail Slider Pilih Fasilitas (seperti desain Foto 1) --}}
                    <div class="mt-3.5 border-t border-[#EEF2F6] pt-3 sm:mt-4 sm:pt-3.5">
                        <div class="mb-2 flex items-center justify-between">
                            <span id="label-pilih-fasilitas" class="text-[11px] font-bold uppercase tracking-wider text-[#737C8D]">
                                Pilih Fasilitas
                            </span>
                            <span id="fas-counter-desktop" class="hidden text-xs font-medium text-[#737C8D] sm:inline">
                                {{ $aktif + 1 }} dari {{ count($daftar) }}
                            </span>
                        </div>

                        <div class="relative flex items-center gap-2 sm:gap-2.5">
                            <button type="button" id="fas-prev" aria-label="Fasilitas sebelumnya"
                                class="flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-full bg-[#5695FB] text-white transition-colors hover:bg-[#3F82F2] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3A8C] sm:size-8">
                                <x-icon name="chevron-left" :size="15" :stroke="2" />
                            </button>

                            <div id="fas-scroller" role="group" aria-labelledby="label-pilih-fasilitas"
                                class="flex min-w-0 flex-1 gap-2.5 overflow-x-auto py-1.5 scroll-smooth [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:gap-3">
                                @foreach ($daftar as $i => $f)
                                    @php $thumbUrl = $f['foto_utama']['url'] ?? null; @endphp
                                    <button type="button"
                                        data-fas-thumb="{{ $i }}"
                                        data-active="{{ $i === $aktif ? 'true' : 'false' }}"
                                        aria-pressed="{{ $i === $aktif ? 'true' : 'false' }}"
                                        aria-label="Pilih fasilitas: {{ $f['nama'] }}"
                                        title="{{ $f['nama'] }}"
                                        class="group relative w-[108px] shrink-0 cursor-pointer rounded-[12px] ring-2 ring-transparent ring-offset-2 transition-all hover:opacity-95 focus:outline-none focus-visible:ring-[#0B3A8C] data-[active=true]:ring-[#2277FF] sm:w-[152px] sm:rounded-[14px] lg:w-[162px]">
                                        <span
                                            class="relative block h-[68px] w-full overflow-hidden rounded-[10px] bg-[linear-gradient(135deg,#CDDEF9,#9DBFF0)] sm:h-[84px] sm:rounded-[12px] lg:h-[90px]">
                                            @if ($thumbUrl)
                                                <img src="{{ $thumbUrl }}" alt="" loading="lazy"
                                                    onerror="this.classList.add('hidden');"
                                                    class="h-full w-full object-cover">
                                            @endif
                                            <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 via-black/30 to-transparent px-2 py-1 text-left text-[10px] font-semibold leading-tight text-white line-clamp-1">
                                                {{ $f['nama'] }}
                                            </span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <button type="button" id="fas-next" aria-label="Fasilitas berikutnya"
                                class="flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-full bg-[#5695FB] text-white transition-colors hover:bg-[#3F82F2] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3A8C] sm:size-8">
                                <x-icon name="chevron-right" :size="15" :stroke="2" />
                            </button>
                        </div>
                    </div>
                </section>
            @else
                <div
                    class="flex min-h-[300px] flex-col items-center justify-center gap-2.5 rounded-[24px] bg-white px-6 py-12 text-center shadow-[0_0_0_4px_#E3E3E3]">
                    <h1 class="text-lg font-bold text-[#0B3A8C] sm:text-xl">Fasilitas belum tersedia</h1>
                    <p class="max-w-md text-sm leading-relaxed text-[#6B7280]">
                        Data fasilitas Program Studi Teknologi Rekayasa Komputer belum tersedia saat ini.
                    </p>
                </div>
            @endif
        </main>

        <x-footer />
    </div>
@endsection

@if ($first)
    @push('scripts')
        <script>
            (function () {
                var items = @json($daftar);
                var n = items.length;
                if (!n) return;

                var mainImg = document.getElementById('fas-main');
                var placeholder = document.getElementById('fas-placeholder');
                var textWrap = document.getElementById('fas-text');
                var titleEl = document.getElementById('fas-title');
                var descEl = document.getElementById('fas-desc');
                var counterEl = document.getElementById('fas-counter');
                var counterDesktopEl = document.getElementById('fas-counter-desktop');
                var scroller = document.getElementById('fas-scroller');
                var thumbs = Array.prototype.slice.call(document.querySelectorAll('[data-fas-thumb]'));
                var btnPrev = document.getElementById('fas-prev');
                var btnNext = document.getElementById('fas-next');

                var galeriStage = document.getElementById('fas-galeri-stage');
                var photoControls = document.getElementById('fas-photo-controls');
                var photoPrev = document.getElementById('fas-photo-prev');
                var photoNext = document.getElementById('fas-photo-next');
                var photoBadge = document.getElementById('fas-photo-badge');
                var photoStripWrap = document.getElementById('fas-photo-strip-wrap');
                var photoThumbsEl = document.getElementById('fas-photo-thumbs');

                var currentFacility = {{ $aktif }};
                var currentPhoto = 0;
                var fadeTimer = null;

                function tampilkanPlaceholder() {
                    if (mainImg) {
                        mainImg.classList.add('hidden');
                        mainImg.removeAttribute('src');
                    }
                    if (placeholder) {
                        placeholder.classList.remove('hidden');
                        placeholder.classList.add('flex');
                    }
                }

                function muatGambar(url, altText, onSelesai) {
                    if (!url) {
                        tampilkanPlaceholder();
                        if (onSelesai) onSelesai();
                        return;
                    }

                    if (placeholder) {
                        placeholder.classList.add('hidden');
                        placeholder.classList.remove('flex');
                    }
                    if (mainImg) {
                        mainImg.classList.remove('hidden');
                        mainImg.alt = altText;
                        mainImg.onerror = function () {
                            tampilkanPlaceholder();
                            if (onSelesai) onSelesai();
                        };
                        mainImg.onload = function () {
                            if (onSelesai) onSelesai();
                        };
                        mainImg.src = url;
                    }
                }

                if (mainImg && mainImg.getAttribute('src')) {
                    mainImg.onerror = function () {
                        tampilkanPlaceholder();
                    };
                }

                function renderFoto(idxFoto, onSelesai) {
                    var fas = items[currentFacility];
                    var fotos = Array.isArray(fas.foto) ? fas.foto : [];
                    var totalFoto = fotos.length;

                    if (totalFoto === 0) {
                        currentPhoto = 0;
                        tampilkanPlaceholder();
                        if (onSelesai) onSelesai();
                        return;
                    }

                    currentPhoto = (idxFoto + totalFoto) % totalFoto;
                    muatGambar(fotos[currentPhoto].url, fas.nama, onSelesai);

                    if (photoBadge && totalFoto > 1) {
                        photoBadge.textContent = (currentPhoto + 1) + ' / ' + totalFoto;
                    }

                    if (photoThumbsEl) {
                        var btns = photoThumbsEl.querySelectorAll('[data-photo-index]');
                        btns.forEach(function (btn, k) {
                            var aktif = (k === currentPhoto);
                            btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                            if (aktif) {
                                btn.classList.add('ring-[#2277FF]');
                                btn.classList.remove('ring-transparent', 'opacity-75');
                                btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
                            } else {
                                btn.classList.remove('ring-[#2277FF]');
                                btn.classList.add('ring-transparent', 'opacity-75');
                            }
                        });
                    }
                }

                function bangunKontrolGaleri(fas) {
                    var fotos = Array.isArray(fas.foto) ? fas.foto : [];
                    var punyaBanyakFoto = fotos.length > 1;

                    if (photoControls) {
                        photoControls.classList.toggle('hidden', !punyaBanyakFoto);
                    }
                    if (photoStripWrap) {
                        photoStripWrap.classList.toggle('hidden', !punyaBanyakFoto);
                        photoStripWrap.classList.toggle('flex', punyaBanyakFoto);
                    }

                    if (!photoThumbsEl) return;
                    photoThumbsEl.innerHTML = '';

                    if (!punyaBanyakFoto) return;

                    fotos.forEach(function (fotoItem, idx) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.dataset.photoIndex = String(idx);
                        btn.setAttribute('aria-pressed', idx === 0 ? 'true' : 'false');
                        btn.setAttribute('aria-label', 'Pilih foto ' + (idx + 1) + ' dari ' + fotos.length + ' untuk ' + fas.nama);
                        btn.className = 'relative h-[44px] w-[66px] shrink-0 cursor-pointer overflow-hidden rounded-lg bg-[#E4EDFB] ring-2 ring-offset-1 transition focus:outline-none focus-visible:ring-[#0B3A8C] ' +
                            (idx === 0 ? 'ring-[#2277FF]' : 'ring-transparent opacity-75 hover:opacity-100');

                        var img = document.createElement('img');
                        img.src = fotoItem.url;
                        img.alt = '';
                        img.loading = 'lazy';
                        img.className = 'h-full w-full object-cover';
                        img.onerror = function () {
                            img.classList.add('hidden');
                        };

                        btn.appendChild(img);
                        btn.addEventListener('click', function () {
                            renderFoto(idx);
                        });
                        photoThumbsEl.appendChild(btn);
                    });
                }

                function pilihFasilitas(idx) {
                    currentFacility = (idx + n) % n;
                    currentPhoto = 0; // Kembali ke foto utama fasilitas baru

                    thumbs.forEach(function (t, k) {
                        var aktif = (k === currentFacility);
                        t.dataset.active = aktif ? 'true' : 'false';
                        t.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                    });

                    if (thumbs[currentFacility] && scroller) {
                        thumbs[currentFacility].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                    }

                    var labelCounter = (currentFacility + 1) + ' dari ' + n;
                    if (counterEl) counterEl.textContent = labelCounter;
                    if (counterDesktopEl) counterDesktopEl.textContent = labelCounter;

                    if (mainImg) mainImg.classList.add('fas-hide');
                    if (textWrap) textWrap.classList.add('fas-hide');

                    clearTimeout(fadeTimer);
                    fadeTimer = setTimeout(function () {
                        var fas = items[currentFacility];
                        if (titleEl) titleEl.textContent = fas.nama;
                        if (descEl) {
                            if (fas.deskripsi) {
                                descEl.textContent = fas.deskripsi;
                                descEl.classList.remove('hidden');
                            } else {
                                descEl.textContent = '';
                                descEl.classList.add('hidden');
                            }
                        }

                        bangunKontrolGaleri(fas);
                        renderFoto(0, function () {
                            if (mainImg) mainImg.classList.remove('fas-hide');
                            if (textWrap) textWrap.classList.remove('fas-hide');
                        });
                        setTimeout(function () {
                            if (mainImg) mainImg.classList.remove('fas-hide');
                            if (textWrap) textWrap.classList.remove('fas-hide');
                        }, 120);
                    }, 160);

                    history.replaceState(null, '', '?fasilitas=' + encodeURIComponent(items[currentFacility].id));
                }

                thumbs.forEach(function (t, k) {
                    t.addEventListener('click', function () {
                        pilihFasilitas(k);
                    });
                });

                if (btnPrev) {
                    btnPrev.addEventListener('click', function () {
                        pilihFasilitas(currentFacility - 1);
                    });
                }

                if (btnNext) {
                    btnNext.addEventListener('click', function () {
                        pilihFasilitas(currentFacility + 1);
                    });
                }

                if (photoPrev) {
                    photoPrev.addEventListener('click', function () {
                        renderFoto(currentPhoto - 1);
                    });
                }

                if (photoNext) {
                    photoNext.addEventListener('click', function () {
                        renderFoto(currentPhoto + 1);
                    });
                }

                if (galeriStage) {
                    galeriStage.addEventListener('keydown', function (e) {
                        var fotos = items[currentFacility].foto || [];
                        if (fotos.length <= 1) return;
                        if (e.key === 'ArrowLeft') {
                            e.preventDefault();
                            renderFoto(currentPhoto - 1);
                        } else if (e.key === 'ArrowRight') {
                            e.preventDefault();
                            renderFoto(currentPhoto + 1);
                        }
                    });
                }

                if (photoThumbsEl) {
                    photoThumbsEl.querySelectorAll('[data-photo-index]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            renderFoto(parseInt(btn.dataset.photoIndex, 10) || 0);
                        });
                    });
                }
            })();
        </script>
    @endpush
@endif