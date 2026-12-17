@props(['rows', 'listRoute'])

<tbody>
    @foreach ($rows as $row)
        <tr>
            <td class="truncate" title="{{ $row['kegiatan'] }}">{{ $row['kegiatan'] }}</td>
            <td class="truncate" title="{{ $row['dosen'] }}">{{ $row['dosen'] }}</td>
            <td class="truncate" title="{{ $row['tanggal'] }}">{{ $row['tanggal'] }}</td>
            <td>
                <a href="{{ route($listRoute, ['sorot' => $row['id']]) }}"
                   title="Lihat di daftar pengajuan" aria-label="Lihat di daftar pengajuan {{ $row['kegiatan'] }}"
                   class="flex size-7 items-center justify-center rounded-md bg-[#FBE5CB] text-[#FFAA49] hover:bg-[#F8D9B5] sm:size-8">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 17 17 7M7 7h10v10" />
                    </svg>
                </a>
            </td>
        </tr>
    @endforeach
</tbody>
