<section class="rounded-lg bg-white p-5 shadow-sm">
    <h2 class="text-lg font-semibold">Identitas dan informasi program studi</h2>
    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach (['kode_prodi' => 'Kode Prodi', 'nama_prodi' => 'Nama Prodi', 'jenjang' => 'Jenjang', 'email' => 'Email', 'no_wa' => 'WhatsApp', 'alamat' => 'Alamat', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'deskripsi' => 'Deskripsi', 'visi' => 'Visi'] as $key => $label)
            <div>
                <dt class="font-medium">{{ $label }}</dt>
                <dd class="whitespace-pre-line break-words text-sm">{{ $profil[$key] ?: '—' }}</dd>
            </div>
        @endforeach
        @foreach (['misi' => 'Misi', 'tujuan' => 'Tujuan', 'profil_lulusan' => 'Profil Lulusan'] as $key => $label)
            <div>
                <dt class="font-medium">{{ $label }}</dt>
                <dd>
                    <ul class="space-y-2 text-sm">
                        @forelse ($profil[$key] as $poin)
                            <li>
                                @if (is_array($poin))
                                    <strong>{{ $poin['judul'] }}</strong>
                                    @if ($poin['deskripsi'] ?? null)<p>{{ $poin['deskripsi'] }}</p>@endif
                                @else
                                    {{ $poin }}
                                @endif
                            </li>
                        @empty
                            <li>—</li>
                        @endforelse
                    </ul>
                </dd>
            </div>
        @endforeach
        @foreach (['logo_url' => 'Logo Utama', 'logo_footer_url' => 'Logo Footer'] as $key => $label)
            <div>
                <dt class="font-medium">{{ $label }}</dt>
                <dd>
                    @if ($profil[$key])
                        <img src="{{ $profil[$key] }}" alt="{{ $label }}" class="mt-2 h-16 max-w-full object-contain">
                    @else
                        —
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</section>
