@php
    $inputClass   = 'h-11 w-full rounded-lg border border-gray-200 bg-white px-3.5 text-[15px] text-gray-900 placeholder:text-gray-400';
    $selectClass  = 'h-11 w-full appearance-none rounded-lg border border-gray-200 bg-white pr-10 pl-3.5 text-[15px] text-gray-900';
    $lockedClass  = 'h-11 w-full rounded-lg border border-dashed border-gray-300 bg-gray-50 px-3.5 text-[15px] text-gray-500';
    $labelClass   = 'text-[15px] font-medium';
    $sectionClass = 'flex flex-col gap-4.5 rounded-lg border border-gray-200 bg-white p-4.5';
    $numClass     = 'flex size-[26px] shrink-0 items-center justify-center rounded-full bg-brand text-[13px] font-semibold text-white';
    $chevron      = '<svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
@endphp

<form x-data="formPengajaran({{ !empty($isEdit) ? 'true' : 'false' }})" @submit.prevent="submitForm" class="flex flex-col gap-5 rounded-lg bg-white p-4.5 shadow-sm">
    
    {{-- Indikator Loading saat mengambil opsi dari API --}}
    <div x-show="isFetchingOpsi" class="flex items-center justify-center rounded-lg bg-blue-50 p-4 text-brand">
        Memuat data formulir...
    </div>

    <div x-show="!isFetchingOpsi" class="flex flex-col gap-5" x-cloak>
        {{-- 1. KELAS DAN PERIODE --}}
        <section class="{{ $sectionClass }}" aria-labelledby="h-kelas">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">1</span>
                <h2 id="h-kelas" class="text-[15px] font-semibold">Kelas dan Periode</h2>
            </div>

            <div class="grid grid-cols-1 gap-4.5 md:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <label for="tahunAkademik" class="{{ $labelClass }}">Tahun akademik <span class="text-red-500" aria-label="wajib">*</span></label>
                    <div class="relative">
                        <select id="tahunAkademik" required x-model="tahun" class="{{ $selectClass }}">
                            <option value="">Pilih tahun</option>
                            <template x-for="t in daftarTahun" :key="t.id">
                                <option :value="String(t.id)" x-text="t.label"></option>
                            </template>
                        </select>
                        {!! $chevron !!}
                    </div>
                </div>
                
                <div class="flex flex-col gap-2">
                    <label for="semester" class="{{ $labelClass }}">Semester</label>
                    <input id="semester" type="text" readonly :value="semester" placeholder="Terisi otomatis" class="{{ $lockedClass }}">
                </div>

                <div class="flex flex-col gap-2">
                    <label for="prodi" class="{{ $labelClass }}">Program studi <span class="text-red-500" aria-label="wajib">*</span></label>
                    <div class="relative">
                        <select id="prodi" required x-model="prodi" class="{{ $selectClass }}">
                            <option value="">Pilih program studi</option>
                            <template x-for="p in daftarProdi" :key="p">
                                <option :value="p" x-text="p"></option>
                            </template>
                        </select>
                        {!! $chevron !!}
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="kelas" class="{{ $labelClass }}">Kelas <span class="text-red-500" aria-label="wajib">*</span></label>
                    <div class="relative">
                        <select id="kelas" required x-model="rombel" class="{{ $selectClass }}">
                            <option value="">Pilih kelas</option>
                            <template x-for="r in daftarRombel" :key="r.id">
                                <option :value="String(r.id)" x-text="r.kelas"></option>
                            </template>
                        </select>
                        {!! $chevron !!}
                    </div>
                    <template x-if="errors.id_enrollment_tingkat_kelas">
                        <p class="text-[13px] text-red-600" x-text="errors.id_enrollment_tingkat_kelas[0]"></p>
                    </template>
                </div>
            </div>
        </section>

        {{-- 2. MATA KULIAH DAN DOSEN --}}
        <section class="flex flex-col gap-5 rounded-xl border border-gray-200 bg-white p-6">
            <div class="flex items-center gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-semibold text-white">2</span>
                <h2 class="text-base font-semibold text-gray-900">Mata Kuliah dan Dosen</h2>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                {{-- Dropdown Kurikulum (GET /kurikulum) --}}
                <div class="flex flex-col gap-1.5">
                    <label for="kurikulum" class="text-sm font-medium text-gray-800">Kurikulum <span class="text-red-500" aria-label="wajib">*</span></label>
                    <div class="relative">
                        <select id="kurikulum" x-model="kurikulum"
                                class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-white pr-10 pl-3.5 text-sm text-gray-900 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none">
                            <option value="">Pilih kurikulum</option>
                            <template x-for="k in opsi.kurikulum" :key="k.id">
                                <option :value="String(k.id)" x-text="k.label"></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </div>
                </div>

                {{-- Dropdown Mata Kuliah (GET /kurikulum/{id}/mata-kuliah) --}}
                <div class="flex flex-col gap-1.5">
                    <label for="matkul" class="text-sm font-medium text-gray-800">Mata kuliah <span class="text-red-500" aria-label="wajib">*</span></label>
                    <div class="relative">
                        <select id="matkul" required x-model="matkul" :disabled="!kurikulum || isLoadingMatkul"
                                class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-white pr-10 pl-3.5 text-sm text-gray-900 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500">
                            <option value="" x-text="!kurikulum ? 'Pilih kurikulum terlebih dahulu' : (isLoadingMatkul ? 'Memuat mata kuliah...' : 'Pilih mata kuliah')"></option>
                            <template x-for="m in daftarMatkul" :key="m.id">
                                <option :value="String(m.id)" x-text="m.label"></option>
                            </template>
                        </select>
                        <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </div>
                    <template x-if="errors.id_mk">
                        <p class="text-[13px] text-red-600" x-text="errors.id_mk[0]"></p>
                    </template>
                </div>

                {{-- Dosen Pengampu (Otomatis) --}}
                <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label for="dosen_pengampu" class="text-sm font-medium text-gray-800">Dosen pengampu</label>
                    <div class="relative">
                        <select id="dosen_pengampu" disabled
                                class="h-11 w-full appearance-none rounded-lg border border-gray-200 bg-gray-100 pr-10 pl-3.5 text-sm text-gray-600">
                            <option x-text="dosenName"></option>
                        </select>
                        <svg class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 9l6 6 6-6"/>
                        </svg>
                    </div>
                    <p class="text-xs text-gray-500">Dosen pengampu terisi otomatis dari akun yang login.</p>
                </div>
            </div>
        </section>

        {{-- RINGKASAN --}}
        <div role="status" class="flex items-center gap-2.5 rounded-lg bg-blue-100 px-4 py-3.5 text-sm text-brand">
            <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 11v5.5M12 7.5v.5"/></svg>
            <span>Ringkasan : <span x-text="ringkasan"></span></span>
        </div>

        {{-- 3. DOKUMEN PENDUKUNG --}}
        <section class="{{ $sectionClass }}" aria-labelledby="h-dokumen">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">3</span>
                <h2 id="h-dokumen" class="text-[15px] font-semibold">Dokumen Pendukung</h2>
            </div>

            <template x-for="(d, i) in dokumen" :key="d.id">
                <div class="overflow-hidden rounded-lg border border-gray-200">
                    <div class="flex items-center justify-between gap-3 bg-[#02215c] px-3.5 py-3 text-white">
                        <h3 class="text-sm font-semibold" x-text="`Dokumen ${i + 1}`"></h3>
                        <template x-if="i > 0">
                            <button type="button" x-on:click="hapusDokumen(i)" :aria-label="`Hapus Dokumen ${i + 1}`"
                                    class="flex cursor-pointer items-center gap-1.5 rounded-md bg-red-500 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-red-600">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12M10 11v5M14 11v5"/></svg>
                                Hapus
                            </button>
                        </template>
                    </div>

                    <div class="flex flex-col gap-4 p-3.5">
                        <div class="grid grid-cols-1 gap-4.5 md:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <label :for="`nama-${d.id}`" class="{{ $labelClass }}">Nama dokumen <span class="text-red-500" aria-label="wajib">*</span></label>
                                <input :id="`nama-${d.id}`" type="text" required x-model="d.nama"
                                       placeholder="Contoh : RPS Pemrograman Web" class="{{ $inputClass }}">
                                <template x-if="errors[`dokumen.${i}.nama`]">
                                    <p class="text-[13px] text-red-600" x-text="errors[`dokumen.${i}.nama`][0]"></p>
                                </template>
                            </div>
                            <div class="flex flex-col gap-2">
                                <label :for="`jenis-${d.id}`" class="{{ $labelClass }}">Jenis dokumen <span class="text-red-500" aria-label="wajib">*</span></label>
                                <div class="relative">
                                    <select :id="`jenis-${d.id}`" required x-model="d.id_jenis_dokumen" class="{{ $selectClass }}">
                                        <option value="">Pilih jenis dokumen</option>
                                        <template x-for="j in opsi.jenis_dokumen" :key="j.id">
                                            <option :value="String(j.id)" x-text="j.nama"></option>
                                        </template>
                                    </select>
                                    {!! $chevron !!}
                                </div>
                                <template x-if="errors[`dokumen.${i}.id_jenis_dokumen`]">
                                    <p class="text-[13px] text-red-600" x-text="errors[`dokumen.${i}.id_jenis_dokumen`][0]"></p>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label :for="`tautan-${d.id}`" class="{{ $labelClass }}">Tautan dokumen <span class="text-red-500" aria-label="wajib">*</span></label>
                            <input :id="`tautan-${d.id}`" type="url" required x-model="d.tautan"
                                   placeholder="https://drive.google.com/..." class="{{ $inputClass }}">
                            <p class="text-[13px] text-gray-500">Tempel tautan Google Drive, OneDrive, atau cloud lain. Pastikan akses tautan dibuka untuk yang memiliki tautan.</p>
                            <template x-if="errors[`dokumen.${i}.tautan`]">
                                <p class="text-[13px] text-red-600" x-text="errors[`dokumen.${i}.tautan`][0]"></p>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <div>
                <button type="button" x-on:click="tambahDokumen()"
                        class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-md border border-brand bg-white px-4 text-[15px] text-brand hover:bg-blue-50">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah dokumen
                </button>
            </div>
        </section>

        {{-- TOMBOL SUBMIT --}}
        <div class="flex flex-wrap items-center justify-end gap-3 pt-4">
            <a href="{{ route('pengajaran.index') }}"
               class="flex h-11 items-center rounded-md bg-red-500 px-6 text-base text-white hover:bg-red-600">Batal</a>
            <button type="submit" :disabled="isSubmitting"
                    class="h-11 cursor-pointer rounded-md bg-brand px-6 text-base text-white hover:bg-blue-700 disabled:opacity-50">
                <span x-show="!isSubmitting">Simpan</span>
                <span x-show="isSubmitting">Menyimpan...</span>
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('formPengajaran', (isEdit = false) => ({
            opsi: { tahun: [], rombel: [], kurikulum: [], matkul: [], jenis_dokumen: [] },
            tahun: '', prodi: '', rombel: '', kurikulum: '', matkul: '',
            editId: null,

            dosenName: 'Memuat data akun...',
            isFetchingOpsi: true,
            isLoadingMatkul: false,
            isInitializing: true,
            isSubmitting: false,
            errors: {},

            get daftarTahun() {
                const empatTeratas = this.opsi.tahun.slice(0, 4);

                if (this.tahun && !empatTeratas.some(t => String(t.id) === String(this.tahun))) {
                    const terpilih = this.opsi.tahun.find(t => String(t.id) === String(this.tahun));
                    if (terpilih) return [...empatTeratas, terpilih];
                }

                return empatTeratas;
            },
            get daftarProdi() {
                return [...new Set(this.opsi.rombel.filter(r => String(r.ta) === String(this.tahun)).map(r => r.prodi))];
            },
            get daftarRombel() {
                return this.opsi.rombel.filter(r => String(r.ta) === String(this.tahun) && r.prodi === this.prodi);
            },
            get daftarMatkul() {
                return this.opsi.matkul;
            },
            get semester() {
                const t = this.opsi.tahun.find(t => String(t.id) === String(this.tahun));
                return t ? t.semester : '';
            },
            get ringkasan() {
                const r = this.opsi.rombel.find(r => String(r.id) === String(this.rombel));
                const m = this.opsi.matkul.find(m => String(m.id) === String(this.matkul));
                const t = this.opsi.tahun.find(t => String(t.id) === String(this.tahun));
                if (!r && !m) return '-';
                return [m && m.label, r && `Kelas ${r.kelas}`, r && r.prodi, t && t.label].filter(Boolean).join(' · ');
            },

            dokumen: [{ id: 1, nama: '', id_jenis_dokumen: '', tautan: '' }],
            urutDokumen: 1,
            tambahDokumen() {
                this.urutDokumen++;
                this.dokumen.push({ id: this.urutDokumen, nama: '', id_jenis_dokumen: '', tautan: '' });
            },
            hapusDokumen(i) {
                this.dokumen.splice(i, 1);
            },

            header() {
                return {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @js(csrf_token())
                };
            },

            async muatMatkulByKurikulum(idKurikulum) {
                this.opsi.matkul = [];
                if (!idKurikulum) return;

                this.isLoadingMatkul = true;
                try {
                    const templateUrl = @js(route('api.kurikulum.mata-kuliah', ['id' => 0], false));
                    const url = templateUrl.replace('/0/mata-kuliah', `/${encodeURIComponent(idKurikulum)}/mata-kuliah`);

                    const res = await fetch(url, { credentials: 'same-origin', headers: this.header() });
                    const json = await res.json();
                    const list = Array.isArray(json?.data) ? json.data : [];

                    this.opsi.matkul = list.map(m => ({
                        id: m.id_mk,
                        id_kurikulum: m.id_kurikulum,
                        semester: m.semester,
                        label: `${m.nama_mk} (${m.kode_mk}) · Sem ${m.semester}`,
                    }));
                } catch (e) {
                    console.error('Gagal memuat mata kuliah:', e);
                } finally {
                    this.isLoadingMatkul = false;
                }
            },

            async init() {
                this.$watch('tahun', () => {
                    if (this.isInitializing) return;
                    this.prodi = ''; this.rombel = '';
                });
                this.$watch('prodi', () => {
                    if (this.isInitializing) return;
                    this.rombel = '';
                });
                this.$watch('kurikulum', async (val) => {
                    if (this.isInitializing) return;
                    this.matkul = '';
                    await this.muatMatkulByKurikulum(val);
                });

                try {
                    const [res, resKurikulum] = await Promise.all([
                        fetch('/api/v1/pengajaran/opsi', { credentials: 'same-origin', headers: this.header() }),
                        fetch(@js(route('api.kurikulum.index', ['per_page' => 100], false)), {
                            credentials: 'same-origin',
                            headers: this.header()
                        }),
                    ]);

                    if (res.status === 401) {
                        this.dosenName = 'Sesi login berakhir. Silakan masuk kembali.';
                        return;
                    }

                    const json = await res.json();
                    const jsonKurikulum = await resKurikulum.json();
                    const listKurikulum = Array.isArray(jsonKurikulum?.data)
                        ? jsonKurikulum.data
                        : (jsonKurikulum?.data?.data ?? []);

                    if (json.status === 'success') {
                        this.opsi = {
                            tahun: json.data.tahun ?? [],
                            rombel: json.data.rombel ?? [],
                            kurikulum: listKurikulum.map(k => {
                                const tahun = k.tahun_terbit ? ` (${k.tahun_terbit})` : '';
                                const status = k.status === false ? ' [Nonaktif]' : '';
                                return {
                                    id: k.id_kurikulum,
                                    label: `${k.nama_kurikulum}${tahun}${status}`,
                                };
                            }),
                            matkul: [],
                            jenis_dokumen: json.data.jenis_dokumen ?? [],
                        };
                        this.dosenName = (json.data.dosen || 'Akun Anda') + ' (akun Anda)';
                    }

                    if (isEdit) {
                        const segments = window.location.pathname.split('/').filter(Boolean);
                        this.editId = segments[segments.length - 2];

                        const resDetail = await fetch(`/api/v1/pengajaran/${this.editId}`, {
                            credentials: 'same-origin',
                            headers: this.header()
                        });
                        const jsonDetail = await resDetail.json();

                        if (jsonDetail.status === 'success' && jsonDetail.data.form) {
                            const f = jsonDetail.data.form;
                            this.tahun = String(f.tahun);
                            this.prodi = f.prodi;
                            this.rombel = String(f.rombel);

                            if (f.id_kurikulum) {
                                this.kurikulum = String(f.id_kurikulum);
                                await this.muatMatkulByKurikulum(this.kurikulum);
                            }
                            this.matkul = String(f.id_mk ?? f.matkul);

                            if (Array.isArray(jsonDetail.data.dokumen) && jsonDetail.data.dokumen.length > 0) {
                                this.dokumen = jsonDetail.data.dokumen.map((d, idx) => ({
                                    id: idx + 1,
                                    nama: d.nama ?? '',
                                    id_jenis_dokumen: d.id_jenis_dokumen ? String(d.id_jenis_dokumen) : '',
                                    tautan: d.tautan ?? '',
                                }));
                                this.urutDokumen = this.dokumen.length;
                            }
                        }
                    }
                } catch (error) {
                    console.error('Gagal memuat data:', error);
                    this.dosenName = 'Gagal memuat';
                } finally {
                    this.$nextTick(() => { this.isInitializing = false; });
                    this.isFetchingOpsi = false;
                }
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                const payload = {
                    id_enrollment_tingkat_kelas: this.rombel,
                    id_mk: this.matkul,
                    dokumen: this.dokumen.map(d => ({
                        nama: d.nama,
                        id_jenis_dokumen: d.id_jenis_dokumen,
                        tautan: d.tautan,
                    })),
                };

                const url = isEdit ? `/api/v1/pengajaran/${this.editId}` : '/api/v1/pengajaran';
                const method = isEdit ? 'PUT' : 'POST';

                try {
                    const response = await fetch(url, {
                        method,
                        credentials: 'same-origin',
                        headers: { ...this.header(), 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });

                    const result = await response.json();

                    if (response.status === 422) {
                        this.errors = result.errors;
                    } else if (response.ok) {
                        window.location.href = '/pengajaran';
                    } else {
                        alert(result.message || 'Terjadi kesalahan pada server');
                    }
                } catch (error) {
                    console.error('Gagal menyimpan:', error);
                    alert('Terjadi kesalahan jaringan.');
                } finally {
                    this.isSubmitting = false;
                }
            }
        }));
    });
</script>
@endpush