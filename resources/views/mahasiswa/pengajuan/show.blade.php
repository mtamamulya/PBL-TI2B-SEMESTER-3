@extends('layouts.pengajuan-app')
@section('title', 'Detail pengajuan')
@section('content')
@php
    $status = $row['status'];
    $advisor = $item['dosen_pendamping'] ?? data_get($item, 'data.advisor');
    $badge = [
        'Diajukan' => 'bg-[#DBEAFE] text-[#1D4ED8]',
        'Disetujui' => 'bg-[#ECFDF5] text-[#047857]',
        'Direview' => 'bg-[#FFE1A0] text-[#B96300]',
        'Selesai' => 'bg-[#E6F3D3] text-[#3F6212]',
        'Ditolak' => 'bg-[#FEE2E2] text-[#B91C1C]',
        'Perlu revisi' => 'bg-[#FFEDD5] text-[#B45309]',
    ];
    $withNote = in_array($status, ['Ditolak', 'Perlu revisi']);
    $submitted = $row['submitted_at']->copy()->locale('id')->translatedFormat('d M Y');
    $footnote = [
        'Ditolak' => 'Ditolak adalah status akhir. Pengajuan ini tidak dilanjutkan ke Diterima atau Selesai.',
        'Perlu revisi' => 'Setelah diperbaiki, pengajuan dapat diajukan ulang dan direview kembali.',
        'Diajukan' => 'Pengajuan masih dapat diedit sebelum mulai ditinjau oleh tim administrasi.',
    ][$status] ?? null;
    $resultNote = [
        'Disetujui' => 'Surat persetujuan telah diterbitkan dan siap diunduh.',
        'Selesai' => 'Pengajuan telah selesai diproses.',
        'Ditolak' => 'Dokumen hasil tidak diterbitkan karena pengajuan ditolak.',
        'Perlu revisi' => 'Dokumen hasil belum tersedia karena pengajuan perlu diperbaiki.',
    ][$status] ?? 'Dokumen hasil akan tersedia setelah pengajuan selesai diproses.';
    $card = 'rounded-2xl border border-[#E5E7EB] bg-white p-5 shadow-[0_4px_12px_rgba(0,0,0,0.05)] sm:p-7';
@endphp
<div class="flex flex-col gap-6 px-4 pb-10 pt-7 sm:px-6 lg:px-12">
    <div class="flex flex-col gap-[18px]">
        <a href="{{ route('pengajuan.index') }}" class="flex w-fit items-center gap-2 text-sm font-semibold text-[#2563EB]">
            <span class="flex size-8 items-center justify-center rounded-full bg-[#EFF6FF]"><i class="ti ti-chevron-left text-base"></i></span>
            Kembali ke pengajuan
        </a>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-[26px] font-bold leading-9">Detail pengajuan</h1>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge[$status] }}">{{ $status }}</span>
                </div>
                <x-mahasiswa.breadcrumb :items="[
                    ['Dashboard', 'mahasiswa.dashboard'],
                    ['Pengajuan', 'pengajuan.index'],
                    ['Kegiatan Mahasiswa', 'pengajuan.index'],
                    ['Detail Pengajuan'],
                ]" />
                <p class="text-[13px] leading-5 text-[#6B7280]">Informasi dokumen dan perkembangan proses pengajuan Anda.</p>
            </div>

            <div data-pengajuan-actions role="group" aria-label="Aksi pengajuan" class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end">
                <div x-data="{ openHapus: false, submitting: false }" class="inline-flex">
                    <form x-ref="formHapus" method="POST" action="{{ route('pengajuan.destroy', $row['id']) }}">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="openHapus = true"
                                class="flex h-10 cursor-pointer items-center gap-1 whitespace-nowrap rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-2.5 text-[11px] font-semibold text-[#DC2626] transition hover:bg-[#FEE2E2] sm:gap-2 sm:px-4 sm:text-sm">
                            <i class="ti ti-trash text-sm sm:text-base"></i>Hapus pengajuan
                        </button>
                    </form>

                    <div x-show="openHapus" x-cloak
                         @keydown.escape.window="if (!submitting) openHapus = false"
                         class="fixed inset-0 z-50 flex items-center justify-center p-4"
                         role="dialog" aria-modal="true" aria-labelledby="modal-hapus-title">
                        <div x-show="openHapus" x-transition.opacity.duration.150ms
                             @click="if (!submitting) openHapus = false"
                             class="fixed inset-0 bg-gray-900/50 backdrop-blur-xs"></div>

                        <div x-show="openHapus"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="relative z-10 w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                            <div class="flex items-start gap-4">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#FEF2F2] text-[#DC2626]">
                                    <i class="ti ti-alert-triangle text-2xl"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h2 id="modal-hapus-title" class="text-lg font-bold text-gray-900">Hapus Pengajuan?</h2>
                                    <p class="mt-1.5 text-sm leading-relaxed text-gray-600">
                                        Yakin ingin menghapus pengajuan <strong class="font-semibold text-gray-900">{{ $row['title'] ?? 'ini' }}</strong>? Tindakan ini tidak dapat dibatalkan.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-6 flex items-center justify-end gap-2.5">
                                <button type="button" :disabled="submitting" @click="openHapus = false"
                                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                                    Batal
                                </button>
                                <button type="button" :disabled="submitting"
                                        @click="submitting = true; $refs.formHapus.submit()"
                                        class="inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#DC2626] px-4 text-sm font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                                    <i class="ti ti-trash text-base"></i>
                                    <span x-text="submitting ? 'Menghapus...' : 'Ya, Hapus'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($row['editable'])
                    <a href="{{ route('pengajuan.edit', $row['id']) }}"
                       class="flex h-10 items-center gap-1 whitespace-nowrap rounded-lg bg-[#2563EB] px-2.5 text-[11px] font-semibold text-white sm:gap-2 sm:px-4 sm:text-sm">
                        <i class="ti ti-pencil text-sm sm:text-base"></i>Edit pengajuan
                    </a>
                @else
                    <span title="Pengajuan dengan status {{ $status }} tidak dapat diedit" aria-disabled="true"
                          class="flex h-10 cursor-not-allowed items-center gap-1 whitespace-nowrap rounded-lg bg-[#F3F4F6] px-2.5 text-[11px] font-semibold text-[#9CA3AF] sm:gap-2 sm:px-4 sm:text-sm">
                        <i class="ti ti-pencil text-sm sm:text-base"></i>Edit pengajuan
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if ($withNote)
        <div class="flex gap-3 rounded-xl bg-[#EFF6FF] p-4 text-[#003385]">
            <i class="ti ti-info-circle text-xl"></i>
            <div class="flex flex-col gap-1">
                <div class="text-[15px] font-semibold">Contoh tampilan</div>
                <div class="text-[13px]">Pengajuan dan catatan pada halaman ini adalah contoh untuk memperlihatkan status proses.</div>
            </div>
        </div>
    @endif

    <div class="{{ $card }} flex flex-col gap-4">
        <div class="flex flex-col gap-1.5">
            <h2 class="text-xl font-bold">{{ $row['title'] }}</h2>
            <p class="text-sm text-[#6B7280]">Diajukan {{ $submitted }} • {{ $row['type'] }}</p>
        </div>
        <div class="flex items-center gap-4 rounded-xl bg-[#F9FAFB] p-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#EFF6FF] text-sm font-bold text-[#2563EB]">{{ strtoupper(substr($student['name'], 0, 1)) }}</div>
            <div class="flex-1">
                <div class="text-sm font-semibold">{{ $student['name'] }}</div>
                <div class="text-[13px] text-[#6B7280]">NIM {{ $student['nim'] }} • {{ $student['prodi'] }}</div>
            </div>
            <span class="rounded-full border border-[#BFDBFE] bg-[#DBEAFE] px-2.5 py-1 text-xs font-medium text-[#1D4ED8]">Mahasiswa</span>
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
        <div class="flex flex-col gap-6">
            <div class="{{ $card }} flex flex-col gap-5">
                <h2 class="text-xl font-bold">Riwayat proses</h2>
                <div class="flex flex-col">
                    @foreach ($steps as $s)
                        @php $last = $loop->last; @endphp
                        <div class="flex gap-4">
                            <div class="flex flex-col items-center">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-[#2563EB]">
                                    <span class="size-2.5 rounded-full bg-[#2563EB]"></span>
                                </span>
                                @unless ($last)<span class="w-0.5 flex-1 bg-[#BFDBFE]"></span>@endunless
                            </div>
                            <div class="flex flex-1 flex-col gap-1 {{ $last ? '' : 'pb-6' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[15px] font-semibold">{{ $s['title'] }}</span>
                                    @if ($last)<span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $badge[$status] }}">Status terkini</span>@endif
                                </div>
                                <div class="text-[13px] text-[#6B7280]">{{ $s['at']->copy()->locale('id')->translatedFormat('d M Y, H.i') }} WIB • {{ $s['actor'] }}</div>
                                <div class="text-[13px] text-[#4B5563]">{{ $s['note'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if ($footnote)<p class="text-[13px] text-[#6B7280]">{{ $footnote }}</p>@endif
            </div>

            @if ($status === 'Ditolak')
                <div class="{{ $card }} flex flex-col gap-4">
                    <h2 class="text-xl font-bold">Alasan penolakan</h2>
                    <div class="flex gap-3 rounded-xl bg-[#FEF2F2] p-4 text-[#B91C1C]">
                        <i class="ti ti-circle-x text-xl"></i>
                        <div class="flex flex-col gap-1">
                            <div class="text-[15px] font-semibold">Pengajuan tidak dapat dilanjutkan</div>
                            <div class="text-sm">{{ $row['review_note'] ?? 'Pengajuan ditolak oleh reviewer.' }}</div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($status === 'Perlu revisi')
                <div class="{{ $card }} flex flex-col gap-4">
                    <h2 class="text-xl font-bold">Catatan reviewer</h2>
                    <div class="flex gap-3 rounded-xl bg-[#FEF9E7] p-4 text-[#92400E]">
                        <i class="ti ti-info-circle text-xl"></i>
                        <div class="flex flex-col gap-1">
                            <div class="text-[15px] font-semibold">Perbaikan diperlukan</div>
                            <div class="text-sm">{{ $row['review_note'] ?? 'Silakan perbaiki pengajuan sesuai arahan reviewer.' }}</div>
                        </div>
                    </div>
                    <a href="{{ route('pengajuan.edit', $row['id']) }}" class="flex h-11 w-fit items-center gap-2 rounded-lg bg-[#2563EB] px-4 text-sm font-semibold text-white">
                        <i class="ti ti-pencil text-base"></i>Perbaiki pengajuan
                    </a>
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            <div class="{{ $card }} flex flex-col gap-4">
                <h2 class="text-xl font-bold">Informasi pengajuan</h2>
                <div>
                    <div class="text-[13px] text-[#6B7280]">Jenis dokumen</div>
                    <div class="text-[15px] font-semibold">{{ $row['type'] }}</div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <div class="text-[13px] text-[#6B7280]">Tanggal pengajuan</div>
                        <div class="text-[15px] font-semibold">{{ $submitted }}</div>
                    </div>
                    <div>
                        <div class="text-[13px] text-[#6B7280]">Pengaju / NIM</div>
                        <div class="text-[15px] font-semibold">{{ $student['name'] }} / {{ $student['nim'] }}</div>
                    </div>
                </div>
                @if ($advisor && str_contains(strtolower((string) $row['category']), 'magang'))
                    <div>
                        <div class="text-[13px] text-[#6B7280]">Dosen Pendamping</div>
                        <div class="text-[15px] font-semibold">{{ $advisor }}</div>
                    </div>
                @endif

                @if (! empty($detailFields))
                    <div class="grid grid-cols-1 gap-3 border-t border-[#E5E7EB] pt-3 sm:grid-cols-2">
                        @foreach ($detailFields as $field)
                            <div>
                                <div class="text-[13px] text-[#6B7280]">{{ $field['label'] }}</div>
                                @if (! empty($field['is_file']))
                                    <a href="{{ asset('storage/'.$field['value']) }}" target="_blank" rel="noopener noreferrer"
                                       class="text-sm font-semibold text-[#2563EB] hover:underline">Lihat berkas</a>
                                @else
                                    <div class="text-[15px] font-semibold break-words">{{ $field['value'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if (!empty($teamMembers))
                <div class="rounded-2xl border border-[#E5E7EB] bg-white p-5 sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#111827]">Anggota Tim</h2>
                        <span class="rounded-full bg-[#EFF6FF] px-3 py-1 text-xs font-semibold text-[#2277FF]">
                            {{ count($teamMembers) }} Peserta
                        </span>
                    </div>
                    <div class="flex flex-col gap-2.5">
                        @foreach ($teamMembers as $member)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-[#F3F4F6] bg-[#F9FAFB] px-4 py-3">
                                <div class="flex flex-col">
                                    <span class="text-[13px] font-semibold text-[#111827]">{{ $member['nama'] }}</span>
                                    <span class="text-xs text-[#6B7280]">NIM {{ $member['nim'] }}</span>
                                </div>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ strtolower($member['peran']) === 'ketua' ? 'bg-[#DBEAFE] text-[#1D4ED8]' : 'bg-[#F3F4F6] text-[#374151]' }}">
                                    {{ $member['peran'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="{{ $card }} flex flex-col gap-4">
                <h2 class="text-xl font-bold">Dokumen lampiran</h2>
                @forelse ($files as $file)
                    @if (! empty($file['url']))
                        <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center gap-3 rounded-xl bg-[#F9FAFB] p-4 transition hover:bg-[#F3F4F6]">
                            <i class="ti ti-file-text text-xl text-[#2563EB]"></i>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-semibold">{{ $file['name'] }}</div>
                                <div class="text-[13px] text-[#6B7280]">{{ $file['meta'] }}</div>
                            </div>
                            <i class="ti ti-external-link text-lg text-[#6B7280]"></i>
                        </a>
                    @else
                        <div class="flex items-center gap-3 rounded-xl bg-[#F9FAFB] p-4">
                            <i class="ti ti-file-text text-xl text-[#2563EB]"></i>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-semibold">{{ $file['name'] }}</div>
                                <div class="text-[13px] text-[#6B7280]">{{ $file['meta'] }}</div>
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="text-[13px] text-[#6B7280]">Tidak ada dokumen pendukung.</p>
                @endforelse
            </div>

            <div class="{{ $card }} flex flex-col gap-4">
                <h2 class="text-xl font-bold">Dokumen hasil</h2>
                @if (in_array($status, ['Disetujui', 'Selesai'], true))
                    <a href="{{ route('pengajuan.surat', $row['id']) }}" target="_blank" rel="noopener noreferrer"
                       class="flex items-center gap-3 rounded-xl bg-[#F9FAFB] p-4 transition hover:bg-[#F3F4F6]">
                        <i class="ti ti-file-text text-xl text-[#2563EB]"></i>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold">Surat_Persetujuan_{{ $row['id'] }}.pdf</div>
                            <div class="text-[13px] text-[#6B7280]">Surat Resmi • Klik untuk pratinjau</div>
                        </div>
                        <i class="ti ti-external-link text-lg text-[#6B7280]"></i>
                    </a>
                    <a href="{{ route('pengajuan.surat', ['id' => $row['id'], 'print' => 1]) }}" target="_blank" rel="noopener noreferrer"
                       class="flex h-11 w-fit items-center gap-2 rounded-lg bg-[#2563EB] px-4 text-sm font-semibold text-white hover:bg-blue-700">
                        <i class="ti ti-download text-base"></i>Unduh dokumen pengajuan
                    </a>
                @endif

                @forelse ($resultDocuments as $resultDocument)
                    <button type="button" x-data x-on:click="$dispatch('buka-preview', { file: @js($resultDocument['name']), url: @js($resultDocument['preview_url'] ?? $resultDocument['url'] ?? null), jenis: @js($resultDocument['meta']) })" class="flex items-center gap-3 rounded-xl bg-[#F9FAFB] p-4 text-left transition hover:bg-[#F3F4F6]">
                        <i class="ti ti-file-text text-xl text-[#2563EB]"></i>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold">{{ $resultDocument['name'] }}</div>
                            <div class="text-[13px] text-[#6B7280]">{{ $resultDocument['meta'] }}</div>
                        </div>
                        <i class="ti ti-eye text-lg text-[#6B7280]"></i>
                    </button>
                    @if (!empty($resultDocument['url']))
                        <a href="{{ $resultDocument['url'] }}" target="_blank" rel="noopener noreferrer" class="flex h-11 w-fit items-center gap-2 rounded-lg bg-[#2563EB] px-4 text-sm font-semibold text-white">
                            <i class="ti ti-download text-base"></i>Unduh dokumen pengajuan
                        </a>
                    @endif
                @empty
                    @if (!empty($resultError))
                        <p role="alert" class="text-sm text-red-700">{{ $resultError }}</p>
                    @elseif ($status !== 'Disetujui')
                        <p class="text-[13px] text-[#6B7280]">Dokumen hasil belum tersedia.</p>
                    @endif
                @endforelse
                <p class="text-[13px] text-[#6B7280]">{{ $resultNote }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
