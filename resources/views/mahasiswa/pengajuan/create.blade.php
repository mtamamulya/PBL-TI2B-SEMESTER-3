@extends(($formDosen ?? false) ? 'layouts.app' : 'layouts.pengajuan-app')
@section('title', request()->routeIs('kegiatan.create') ? 'Tambah Kegiatan' : (request()->routeIs('kegiatan.edit') ? 'Edit Kegiatan' : ($item ? 'Edit Pengajuan' : 'Pengajuan Kegiatan Baru')))
@section('content')
@php
    $isActivityHistory = $isActivityHistory ?? false;
    $d = $item['data'] ?? [];
    $categoriesList = ($categoriesData ?? collect($categoriesList ?? []))->values()->all();
    $mahasiswaOptionsList = ($mahasiswaList ?? collect())->values()->all();
    $dosenOptionsList = ($dosenList ?? collect())->values()->all();
    $initialCategoryId = (string) old('id_kategori', $d['id_kategori'] ?? ($item['id_kategori'] ?? ($initialCategoryId ?? '')));
    $initialTitle = (string) old('judul', old('title', $d['title'] ?? ($item['title'] ?? ($initialTitle ?? ''))));
    $initialParticipation = old('participation', $d['participation'] ?? 'Individu');
    $initialMemberIds = array_map('intval', (array) old('member_ids', $d['member_ids'] ?? []));
    $initialMemberRoles = (array) old('member_roles', $d['member_roles'] ?? []);
    $savedDetails = old('detail', $d['detail'] ?? ($savedDetails ?? []));
    $savedLinkDetails = old('detail_tautan', []);
    $initialDocuments = old('documents', $item['documents'] ?? []);
    $initialDocuments = is_array($initialDocuments) ? array_values($initialDocuments) : [];

    $sectionClass = 'mahasiswa-form-section flex flex-col gap-4.5 rounded-lg border border-gray-300 bg-white p-4.5';
    $numClass     = 'flex size-[26px] shrink-0 items-center justify-center rounded-full bg-brand text-[13px] font-semibold text-white';
    $input        = 'h-[42px] w-full rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-brand';
    $textarea     = 'min-h-[104px] w-full rounded-lg border border-gray-300 bg-white p-3.5 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-brand';
    $select       = $input.' appearance-none pr-9';

    $cancelUrl = $item
        ? ($isActivityHistory ? route('kegiatan.index') : route('pengajuan.show', $item['id']))
        : ($isActivityHistory ? route('kegiatan.index') : route('pengajuan.index'));
    $formAction = $item
        ? ($isActivityHistory ? route('kegiatan.update', $item['id']) : route('pengajuan.update', $item['id']))
        : ($isActivityHistory ? route('kegiatan.store') : route('pengajuan.store'));
    if ($formDosen ?? false) {
        $cancelUrl = route('pengajuan.dosen');
        $formAction = route('pengajuan.dosen.store');
    }
@endphp

<div class="flex flex-col gap-6 px-3 py-5 sm:px-5 sm:py-6 lg:px-8 lg:py-7"
     x-data="{
         categories: @js($categoriesList),
         allStudents: @js($mahasiswaOptionsList),
         allDosen: @js($dosenOptionsList),
         advisorOptions: @js(collect($advisors ?? [])->values()->all()),
         selectedCategoryId: @js($initialCategoryId),
         categoryOpen: false,
         title: @js($initialTitle),
         participation: @js($initialParticipation),
         selectedMemberIds: @js($initialMemberIds),
         memberRoles: @js($initialMemberRoles),
         memberSearch: '',
         advisorOpen: {},
         savedDetails: @js($savedDetails),
         savedLinkDetails: @js($savedLinkDetails),
         fieldValues: {},
         linkValues: {},
         choiceSearches: {},
         choiceOpen: {},
         multiValues: {},
         autoEndDate: false,
         isTautanField(field) {
             return field.jenis_input === 'tautan';
         },
         isKepesertaanField(field) {
             return field.jenis_input === 'kepesertaan';
         },
         isTeamKepesertaan(field) {
             return String(this.fieldValues[String(field.id_isian_kategori)] || '').trim().toLowerCase() === 'tim';
         },
         onKepesertaanChange(field) {
             const isTim = this.isTeamKepesertaan(field);
             this.participation = isTim ? 'Tim' : 'Individu';
             if (!isTim) {
                 this.selectedMemberIds = [];
                 this.memberRoles = {};
                 this.memberSearch = '';
             }
         },
         docOptions(field) {
             const raw = Array.isArray(field.jenis_dokumen_pilihan) ? field.jenis_dokumen_pilihan : [];
             return raw
                 .map(opt => ({
                     nilai: String(opt?.nilai ?? opt?.id_jenis_dokumen ?? opt?.id_jenis ?? opt?.id ?? '').trim(),
                     label: String(opt?.label ?? opt?.nama_jenis_dokumen ?? opt?.nama_jenis ?? opt?.nama ?? '').trim(),
                 }))
                 .filter(opt => opt.nilai !== '' && opt.label !== '');
         },
         defaultJenisDokumen(field) {
             const options = this.docOptions(field);
             return options.length ? options[0].nilai : '';
         },
         parseTautanEntry(raw, fallbackDoc = '', validIds = []) {
             let idJenis = fallbackDoc;
             let url = '';
             if (raw && typeof raw === 'object') {
                 idJenis = String(raw.id_jenis_dokumen ?? fallbackDoc);
                 url = String(raw.url ?? '');
             } else if (typeof raw === 'string' && raw.trim().startsWith('{')) {
                 try {
                     const parsed = JSON.parse(raw);
                     idJenis = String(parsed?.id_jenis_dokumen ?? fallbackDoc);
                     url = String(parsed?.url ?? '');
                 } catch (e) {}
             } else if (typeof raw === 'string') {
                 url = raw;
             }
             if (validIds.length > 0 && !validIds.includes(idJenis)) {
                 idJenis = fallbackDoc;
             }
             return { id_jenis_dokumen: idJenis, url };
         },
         initLinkValues() {
             for (const field of this.nonFileFields) {
                 if (!this.isTautanField(field)) continue;
                 const key = String(field.id_isian_kategori);
                 const validIds = this.docOptions(field).map(opt => opt.nilai);
                 const fallbackDoc = validIds.length ? validIds[0] : '';
                 const fromOld = this.savedLinkDetails[key];
                 const fromSaved = this.savedDetails[key];

                 if (Number(field.jumlah_isian) === 0) {
                     const sourceRows = Array.isArray(fromOld) && fromOld.length > 0
                         ? fromOld
                         : (Array.isArray(fromSaved) && fromSaved.length > 0 ? fromSaved : null);

                     this.linkValues[key] = sourceRows
                         ? sourceRows.map(item => this.parseTautanEntry(item, fallbackDoc, validIds))
                         : [{ id_jenis_dokumen: fallbackDoc, url: '' }];
                 } else {
                     const sourceRow = (fromOld && typeof fromOld === 'object') ? fromOld : fromSaved;
                     this.linkValues[key] = sourceRow
                         ? this.parseTautanEntry(sourceRow, fallbackDoc, validIds)
                         : { id_jenis_dokumen: fallbackDoc, url: '' };
                 }
             }
         },
         addLinkRow(field) {
             const key = String(field.id_isian_kategori);
             if (!Array.isArray(this.linkValues[key])) {
                 this.linkValues[key] = [];
             }
             this.linkValues[key].push({
                 id_jenis_dokumen: this.defaultJenisDokumen(field),
                 url: '',
             });
         },
         removeLinkRow(idIsian, idx) {
             const key = String(idIsian);
             if (Array.isArray(this.linkValues[key]) && this.linkValues[key].length > 1) {
                 this.linkValues[key].splice(idx, 1);
             }
         },
         isDosenField(field) {
             return field.jenis_input === 'dosen' || /dosen/i.test(String(field.key || field.label || field.input || ''));
         },
         filteredChoices(field) {
             const q = String(this.choiceSearches[String(field.id_isian_kategori)] || '').trim().toLowerCase();
             if (!q || !Array.isArray(field.pilihan)) return [];
             return field.pilihan
                 .filter(opt => String(opt.label || '').toLowerCase().includes(q))
                 .slice(0, 10);
         },
         selectChoice(field, opt) {
             const key = String(field.id_isian_kategori);
             this.fieldValues[key] = String(opt.nilai);
             this.choiceSearches[key] = String(opt.label);
             this.choiceOpen[key] = false;
         },
         clearChoice(field) {
             const key = String(field.id_isian_kategori);
             this.fieldValues[key] = '';
             this.choiceSearches[key] = '';
             this.choiceOpen[key] = false;
         },

         documents: @js(array_values($initialDocuments)),
         documentTypes: @js($documentTypes ?? ['Dokumentasi', 'Surat Mitra', 'Surat Mahasiswa', 'Surat Pengabdian']),
         maxDocuments: 5,
         submitting: false,
         get allParticipants() {
             const map = new Map();
             for (const m of this.allStudents) {
                 map.set(Number(m.id_user), { ...m, tipe: m.tipe || 'Mahasiswa' });
             }
             for (const d of this.allDosen) {
                 if (!map.has(Number(d.id_user))) {
                     map.set(Number(d.id_user), { ...d, tipe: d.tipe || 'Dosen' });
                 }
             }
             return Array.from(map.values());
         },
         get filteredStudents() {
             const q = this.memberSearch.trim().toLowerCase();
             return this.allParticipants
                 .filter(s => !this.selectedMemberIds.includes(Number(s.id_user)))
                 .filter(s => !q || String(s.nama || '').toLowerCase().includes(q) || String(s.nim || '').toLowerCase().includes(q))
                 .slice(0, 8);
         },
         get selectedMembers() {
             return this.selectedMemberIds
                 .map(id => this.allParticipants.find(s => Number(s.id_user) === Number(id)))
                 .filter(Boolean);
         },
         addMember(student) {
             const id = Number(student.id_user);
             if (!this.selectedMemberIds.includes(id)) {
                 this.selectedMemberIds.push(id);
                 if (!this.memberRoles[String(id)]) {
                     this.memberRoles[String(id)] = 'Anggota';
                 }
             }
             this.memberSearch = '';
         },
         removeMember(idUser) {
             const id = Number(idUser);
             this.selectedMemberIds = this.selectedMemberIds.filter(item => Number(item) !== id);
             delete this.memberRoles[String(id)];
         },
         addDocument() {
             if (this.documents.length >= this.maxDocuments) return;
             const defaultType = this.documentTypes.includes('Dokumen Pendukung')
                 ? 'Dokumen Pendukung'
                 : (this.documentTypes[0] ?? 'Dokumentasi');
             this.documents.push({ name: '', type: defaultType, url: '' });
         },
         removeDocument(index) {
             this.documents.splice(index, 1);
         },
         get activeCategory() {
             return this.categories.find(c => String(c.id_kategori) === String(this.selectedCategoryId)) || null;
         },
         categoryKey(cat) {
             const name = String(cat.nama_kategori || '').toLowerCase().replace(/\s*\([^)]*\)\s*$/, '').trim();
             return name === 'kuliah kerja lapangan' ? 'kkl' : name;
         },
         categoryTitle(cat) {
             return cat.nama_kategori;
         },
         categoryInfo(cat) {
             const preset = {
                 lomba: { icon: 'ti-trophy', iconBg: 'bg-[#EFF6FF] text-[#2563EB]', description: 'Kompetisi, perlombaan, atau pencapaian mahasiswa.' },
                 volunteer: { icon: 'ti-heart-handshake', iconBg: 'bg-[#FFF7ED] text-[#EA580C]', description: 'Kegiatan kerelawanan dan kontribusi sosial.' },
                 kkl: { icon: 'ti-building-community', iconBg: 'bg-[#ECFDF5] text-[#059669]', description: 'Kuliah Kerja Lapangan dan kegiatan kunjungan lapangan.' },
                 magang: { icon: 'ti-briefcase', iconBg: 'bg-[#F5F3FF] text-[#7C3AED]', description: 'Praktik kerja atau pengalaman magang profesional.' },
                 pengabdian: { icon: 'ti-users-group', iconBg: 'bg-[#FDF2F8] text-[#DB2777]', description: 'Kegiatan pengabdian kepada masyarakat.' },
                 penelitian: { icon: 'ti-microscope', iconBg: 'bg-[#ECFEFF] text-[#0891B2]', description: 'Riset, penelitian, dan kegiatan ilmiah mahasiswa.' }
             };
             const name = this.categoryKey(cat);
             const match = Object.keys(preset).find(key => name === key || name.includes(key));
             const info = preset[match] || { icon: 'ti-category', iconBg: 'bg-[#F3F4F6] text-[#4B5563]', description: 'Pilih kategori yang sesuai dengan kegiatan Anda.' };

             return { ...info, description: cat.deskripsi || info.description };
         },
         get nonFileFields() {
             const fields = this.activeCategory?.form_isian ?? this.activeCategory?.isian;
             return Array.isArray(fields) ? fields.filter(f => f.jenis_input !== 'berkas') : [];
         },

         get memberFields() {
             const fields = this.activeCategory?.form_isian ?? this.activeCategory?.isian;
             return Array.isArray(fields) ? fields.filter(f => f.jenis_input !== 'berkas' && this.isMemberField(f)) : [];
         },
         isAdvisorField(field) {
             return ['dosen pembimbing', 'advisor', 'advisors', 'supervisor', 'supervisors']
                 .includes(String(field.key || field.input || '').toLowerCase().trim());
         },
         isMemberField(field) {
            return ['anggota tim', 'nama anggota', 'anggota', 'member', 'members', 'team member', 'team members']
                .includes(String(field.key || field.input || '').toLowerCase().trim());
        },
         isDurationField(field) {
             return ['duration months', 'durasi bulan', 'durasi magang']
                 .includes(String(field.key || field.input || '').toLowerCase().trim());
         },
         isStartDateField(field) {
             return ['tanggal mulai', 'start date']
                 .includes(String(field.key || field.input || '').toLowerCase().trim());
         },
         isEndDateField(field) {
             return ['tanggal selesai', 'end date']
                 .includes(String(field.key || field.input || '').toLowerCase().trim());
         },
         advisorMatches(field) {
             const query = String(this.fieldValues[String(field.id_isian_kategori)] || '').trim().toLowerCase();
             if (!query) return [];
             return this.advisorOptions
                 .filter(dosen => String(dosen.nama || '').toLowerCase().includes(query))
                 .slice(0, 8);
         },
         chooseAdvisor(field, dosen) {
             if (!dosen) return;
             const key = String(field.id_isian_kategori);
             this.fieldValues[key] = dosen.nama;
             this.advisorOpen[key] = false;
         },
         memberDetailValues(field) {
             const names = this.selectedMembers.map(student => student.nama);
             if (names.length) return names;
             const saved = this.savedDetails[String(field.id_isian_kategori)];
             if (Array.isArray(saved) && saved.length) return saved.map(String);
             return saved ? [String(saved)] : [''];
         },
         syncEndDateFromDuration(force = false) {
             const startField = this.nonFileFields.find(field => this.isStartDateField(field));
             const endField = this.nonFileFields.find(field => this.isEndDateField(field));
             const durationField = this.nonFileFields.find(field => this.isDurationField(field));
             if (!startField || !endField || !durationField) return;

             const startKey = String(startField.id_isian_kategori);
             const endKey = String(endField.id_isian_kategori);
             const start = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(this.fieldValues[startKey] || ''));
             const months = Number(this.fieldValues[String(durationField.id_isian_kategori)]);
             if (!start || !Number.isInteger(months) || months < 1) {
                 if (force && this.autoEndDate) this.fieldValues[endKey] = '';
                 this.autoEndDate = false;
                 return;
             }

             const year = Number(start[1]);
             const monthIndex = Number(start[2]) - 1 + months;
             const targetYear = year + Math.floor(monthIndex / 12);
             const targetMonth = monthIndex % 12;
             const day = Math.min(
                 Number(start[3]),
                 new Date(Date.UTC(targetYear, targetMonth + 1, 0)).getUTCDate()
             );
             const calculated = [
                 String(targetYear).padStart(4, '0'),
                 String(targetMonth + 1).padStart(2, '0'),
                 String(day).padStart(2, '0')
             ].join('-');

             if (force || !this.fieldValues[endKey]) {
                 this.fieldValues[endKey] = calculated;
                 this.autoEndDate = true;
             }
         },
         initMultiValues() {
             for (const field of this.nonFileFields) {
                 if (this.isTautanField(field) || this.isKepesertaanField(field) || this.isMemberField(field)) continue;
                 if (Number(field.jumlah_isian) === 0) {
                     const key = String(field.id_isian_kategori);
                     if (!Array.isArray(this.multiValues[key])) {
                         const existing = this.savedDetails[key];
                         this.multiValues[key] = Array.isArray(existing) && existing.length > 0 ? [...existing] : [''];
                     }
                 }
             }
         },
         initFieldValues() {
             for (const field of this.nonFileFields) {
                 if (this.isTautanField(field)) continue;
                 if (!this.isKepesertaanField(field) && Number(field.jumlah_isian) === 0) continue;
                 const key = String(field.id_isian_kategori);
                 const ids = [field.id_isian_kategori, ...(field.alias_ids || [])];
                 const existing = ids
                     .map(id => this.savedDetails[String(id)])
                     .find(value => value !== undefined && value !== null && value !== '');
                 let value = existing ?? '';
                 if (this.isKepesertaanField(field) && !value && this.participation === 'Tim') {
                     value = 'Tim';
                 }
                 this.fieldValues[key] = field.jenis_input === 'tanggal' && value
                     ? String(value).slice(0, 10)
                     : value;

                 if (this.isKepesertaanField(field)) {
                     this.participation = this.isTeamKepesertaan(field) ? 'Tim' : 'Individu';
                 }

                 if (Array.isArray(field.pilihan) && existing !== undefined && existing !== null && existing !== '') {
                     const matched = field.pilihan.find(opt => String(opt.nilai) === String(existing));
                     this.choiceSearches[key] = matched ? String(matched.label) : String(existing);
                 }
             }
         },

         addMultiRow(idIsian) {
             const key = String(idIsian);
             if (!Array.isArray(this.multiValues[key])) this.multiValues[key] = [''];
             this.multiValues[key].push('');
         },
         removeMultiRow(idIsian, idx) {
             const key = String(idIsian);
             if (this.multiValues[key] && this.multiValues[key].length > 1) {
                 this.multiValues[key].splice(idx, 1);
             }
         }
     }"
     x-init="
         initMultiValues();
         initFieldValues();
         initLinkValues();
         syncEndDateFromDuration();
         $watch('selectedCategoryId', () => {
             multiValues = {};
             fieldValues = {};
             linkValues = {};
             advisorOpen = {};
             choiceSearches = {};
             choiceOpen = {};
             selectedMemberIds = [];
             memberRoles = {};
             memberSearch = '';
             participation = 'Individu';
             autoEndDate = false;
             initMultiValues();
             initFieldValues();
             initLinkValues();
             syncEndDateFromDuration();
         })
     ">

    {{-- Header Halaman (Style Halaman Kegiatan Mahasiswa) --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-3xl font-bold tracking-tight text-gray-900">{{ $isActivityHistory ? ($item ? 'Edit Kegiatan' : 'Tambah Kegiatan') : ($item ? 'Edit Pengajuan' : 'Pengajuan Kegiatan Baru') }}</h1>
            <p class="text-2xl text-gray-400">
                <a href="{{ ($formDosen ?? false) ? $cancelUrl : ($isActivityHistory ? route('kegiatan.index') : route('pengajuan.index')) }}" class="hover:text-gray-600">{{ $isActivityHistory ? 'Riwayat Kegiatan' : 'Pengajuan' }}</a>
                / {{ $isActivityHistory ? ($item ? 'Edit Kegiatan' : 'Tambah Kegiatan') : ($item ? 'Edit Pengajuan' : 'Pengajuan Baru') }} /
                <span class="font-medium text-brand" x-text="activeCategory ? activeCategory.nama_kategori : 'Pilih Kategori'"></span>
            </p>
            <p class="pt-0.5 text-sm text-gray-500">{{ $isActivityHistory ? ($item ? 'Perbarui data kegiatan Anda, lalu simpan perubahan.' : 'Lengkapi data untuk langsung menambahkan kegiatan ke riwayat Anda.') : ($item ? 'Perbarui isian pengajuan Anda, lalu simpan perubahan.' : 'Lengkapi formulir berikut untuk mengajukan kegiatan baru.') }}</p>
        </div>
        <a href="{{ $cancelUrl }}"
           class="mt-1 flex items-center gap-2 rounded-lg bg-blue-100 px-4 py-2 text-[15px] font-medium text-brand hover:bg-blue-200">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Periksa kembali isian formulir:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kontainer Utama Form (Style Halaman Kegiatan Mahasiswa) --}}
    <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data"
          @submit="if (!activeCategory) { categoryOpen = true; $refs.categoryTrigger.focus(); $event.preventDefault(); } else { submitting = true; }"
          class="flex flex-col gap-5 rounded-lg bg-white p-4 shadow-sm">
        @csrf
        @if ($item) @method('PUT') @endif

        {{-- 1. KATEGORI KEGIATAN --}}
        <section class="{{ $sectionClass }}" aria-labelledby="h-kategori">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">1</span>
                <h2 id="h-kategori" class="text-lg font-medium text-gray-900">Kategori Kegiatan</h2>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-gray-700">
                    Kategori Kegiatan <span class="text-red-500">*</span>
                </label>
                <input id="id_kategori" type="hidden" name="id_kategori" x-model="selectedCategoryId">
                <div class="relative" x-bind:class="categoryOpen ? 'z-40' : ''" x-on:click.outside="categoryOpen = false" x-on:keydown.escape.window="categoryOpen = false">
                    <button x-ref="categoryTrigger" type="button" aria-label="Pilih kategori kegiatan"
                            aria-controls="kategori-dropdown" :aria-expanded="categoryOpen"
                            x-on:click="categoryOpen = !categoryOpen"
                            class="flex min-h-[68px] w-full items-center gap-3 rounded-xl border border-[#D1D5DB] bg-white p-3 text-left transition hover:border-[#93B4F5] focus:border-[#2277FF] focus:outline-none focus:ring-4 focus:ring-[#2277FF]/10">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl text-lg"
                              :class="activeCategory ? categoryInfo(activeCategory).iconBg : 'bg-[#F3F4F6] text-[#6B7280]'">
                            <i class="ti" :class="activeCategory ? categoryInfo(activeCategory).icon : 'ti-category'" aria-hidden="true"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-[#111827]"
                                  x-text="activeCategory ? categoryTitle(activeCategory) : 'Pilih kategori kegiatan'"></span>
                            <span class="mt-0.5 block truncate text-xs text-[#6B7280]"
                                  x-text="activeCategory ? categoryInfo(activeCategory).description : 'Pilih kategori yang tersedia.'"></span>
                        </span>
                        <i class="ti ti-chevron-down shrink-0 text-[#6B7280] transition-transform" :class="categoryOpen ? 'rotate-180' : ''" aria-hidden="true"></i>
                    </button>
                    <div id="kategori-dropdown" x-show="categoryOpen" x-cloak x-transition
                         class="absolute left-0 right-0 top-full z-40 mt-2 max-h-96 overscroll-contain overflow-y-auto rounded-xl border border-[#E5E7EB] bg-white p-2 shadow-xl"
                         aria-label="Daftar kategori kegiatan">
                        <template x-if="categories.length === 0">
                            <p class="rounded-lg bg-[#F9FAFB] px-3 py-4 text-center text-xs text-[#6B7280]">
                                Kategori kegiatan belum tersedia. Silakan hubungi admin.
                            </p>
                        </template>
                        <template x-for="cat in categories" :key="cat.id_kategori">
                            <button type="button"
                                    x-on:click="selectedCategoryId = String(cat.id_kategori); categoryOpen = false"
                                    :aria-pressed="String(selectedCategoryId) === String(cat.id_kategori)"
                                    class="flex w-full items-start gap-3 rounded-lg border border-transparent p-3 text-left transition hover:border-[#DCE7FB] hover:bg-[#F8FAFF]"
                                    :class="String(selectedCategoryId) === String(cat.id_kategori) ? 'border-[#C9DAFF] bg-[#F5F9FF]' : ''">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl text-lg"
                                      :class="categoryInfo(cat).iconBg">
                                    <i class="ti" :class="categoryInfo(cat).icon" aria-hidden="true"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-[#111827]" x-text="categoryTitle(cat)"></span>
                                        <i x-show="String(selectedCategoryId) === String(cat.id_kategori)"
                                           class="ti ti-circle-check-filled text-lg text-[#2277FF]" aria-hidden="true"></i>
                                    </span>
                                    <span class="mt-1 block text-xs leading-5 text-[#6B7280]" x-text="categoryInfo(cat).description"></span>
                                    <span class="mt-2 inline-flex rounded-full bg-[#F3F4F6] px-2 py-0.5 text-[10px] font-medium text-[#6B7280]"
                                          x-text="cat.jenis || 'Kegiatan Mahasiswa'"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>
                @error('id_kategori')<p class="text-xs text-[#FF3F3F]">{{ $message }}</p>@enderror
            </div>
        </section>

        {{-- 2. DETAIL KEGIATAN --}}
        <section x-show="activeCategory !== null" x-cloak class="{{ $sectionClass }}" aria-labelledby="h-detail">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">2</span>
                <h2 id="h-detail" class="text-lg font-medium text-gray-900">Detail Kegiatan</h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">

                {{-- Isian Dinamis Non-Berkas dari Kategori Admin --}}
               <template x-for="field in nonFileFields" :key="field.id_isian_kategori">
                    <div x-show="!isMemberField(field)"
                        class="flex flex-col gap-2"
                        :class="(() => {
                            const v = nonFileFields.filter(f => !isMemberField(f));
                            const lebar = f => f.jenis_input === 'paragraf' || f.key === 'deskripsi' || isTautanField(f) || isKepesertaanField(f);
                            if (lebar(field)) return 'sm:col-span-2';
                            let c = 0;
                            for (const f of v) { if (f === field) break; c = lebar(f) ? 0 : (c + 1) % 2; }
                            return (v[v.length - 1] === field && c === 0) ? 'sm:col-span-2' : '';
                        })()">
                        <label class="text-sm font-medium text-gray-700">
                            <span x-text="field.key === 'level' ? (participation === 'Tim' ? 'Tingkat Kejuaraan' : 'Tingkat Lomba') : (field.label || field.input)"></span>
                            <span x-show="field.wajib" class="text-red-500">*</span>
                            <span x-show="!field.wajib" class="font-normal text-gray-400">(opsional)</span>
                        </label>
                        <template x-for="aliasId in (field.alias_ids || [])" :key="aliasId">
                            <input type="hidden"
                                   :name="'detail[' + aliasId + ']'"
                                   :value="fieldValues[String(field.id_isian_kategori)] ?? ''">
                        </template>

                        {{-- TIPE KHUSUS A: TAUTAN (Dropdown Jenis Dokumen + Input URL) --}}
                        <template x-if="isTautanField(field) && Number(field.jumlah_isian) !== 0">
                            <div class="grid gap-2.5 sm:grid-cols-[220px_1fr]">
                                <div class="relative">
                                    <select :name="'detail_tautan[' + field.id_isian_kategori + '][id_jenis_dokumen]'"
                                            x-model="linkValues[String(field.id_isian_kategori)].id_jenis_dokumen"
                                            :required="field.wajib"
                                            class="{{ $select }}">
                                        <option value="">Pilih jenis dokumen...</option>
                                        <template x-for="opt in docOptions(field)" :key="opt.nilai">
                                            <option :value="opt.nilai"
                                                    :selected="opt.nilai === String(linkValues[String(field.id_isian_kategori)]?.id_jenis_dokumen || '')"
                                                    x-text="opt.label"></option>
                                        </template>
                                    </select>
                                    <i class="ti ti-chevron-down pointer-events-none absolute right-3.5 top-3 text-base text-gray-400"></i>
                                </div>
                                <input type="url"
                                       :name="'detail_tautan[' + field.id_isian_kategori + '][url]'"
                                       x-model="linkValues[String(field.id_isian_kategori)].url"
                                       :required="field.wajib"
                                       placeholder="https://drive.google.com/..."
                                       class="{{ $input }}">
                            </div>
                        </template>

                        <template x-if="isTautanField(field) && Number(field.jumlah_isian) === 0">
                            <div class="flex flex-col gap-2.5">
                                <template x-for="(row, idx) in (linkValues[String(field.id_isian_kategori)] || [])" :key="idx">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        <div class="relative sm:w-56 shrink-0">
                                            <select :name="'detail_tautan[' + field.id_isian_kategori + '][' + idx + '][id_jenis_dokumen]'"
                                                    x-model="row.id_jenis_dokumen"
                                                    :required="field.wajib && idx === 0"
                                                    class="{{ $select }}">
                                                <option value="">Pilih jenis dokumen...</option>
                                                <template x-for="opt in docOptions(field)" :key="opt.nilai">
                                                    <option :value="opt.nilai"
                                                            :selected="opt.nilai === String(row.id_jenis_dokumen || '')"
                                                            x-text="opt.label"></option>
                                                </template>
                                            </select>
                                            <i class="ti ti-chevron-down pointer-events-none absolute right-3.5 top-3 text-base text-gray-400"></i>
                                        </div>
                                        <input type="url"
                                               :name="'detail_tautan[' + field.id_isian_kategori + '][' + idx + '][url]'"
                                               x-model="row.url"
                                               :required="field.wajib && idx === 0"
                                               placeholder="https://drive.google.com/..."
                                               class="{{ $input }} min-w-0 flex-1">
                                        <button type="button"
                                                x-show="(linkValues[String(field.id_isian_kategori)] || []).length > 1"
                                                x-on:click="removeLinkRow(field.id_isian_kategori, idx)"
                                                class="flex size-[42px] shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50">
                                            <i class="ti ti-trash text-base"></i>
                                        </button>
                                    </div>
                                </template>
                                <button type="button"
                                        x-on:click="addLinkRow(field)"
                                        class="flex h-9 w-fit items-center gap-1.5 rounded-lg bg-blue-100 px-3.5 text-sm font-medium text-brand hover:bg-blue-200">
                                    <i class="ti ti-plus text-sm"></i>
                                    <span x-text="'Tambah ' + (field.input || 'Link Dokumentasi')"></span>
                                </button>
                            </div>
                        </template>

                        {{-- TIPE KHUSUS B: KEPESERTAAN (Individu / Tim + Anggota Kegiatan Kondisional) --}}
                        <template x-if="isKepesertaanField(field)">
                            <div class="flex flex-col gap-3">
                                <input type="hidden" name="participation" :value="isTeamKepesertaan(field) ? 'Tim' : 'Individu'">
                                <div class="relative">
                                    <select :name="'detail[' + field.id_isian_kategori + ']'"
                                            x-model="fieldValues[String(field.id_isian_kategori)]"
                                            x-on:change="onKepesertaanChange(field)"
                                            :required="field.wajib"
                                            class="{{ $select }}">
                                        <option value="">Pilih kepesertaan...</option>
                                        <template x-for="opt in (field.pilihan || [])" :key="opt.nilai">
                                            <option :value="String(opt.nilai)" x-text="opt.label"></option>
                                        </template>
                                    </select>
                                    <i class="ti ti-chevron-down pointer-events-none absolute right-3.5 top-3 text-base text-gray-400"></i>
                                </div>

                                <div x-show="isTeamKepesertaan(field)" x-cloak
                                     class="flex flex-col gap-3 rounded-lg border border-blue-200 bg-blue-50/40 p-3.5">
                                    <div class="flex flex-col gap-0.5">
                                        <label class="text-sm font-medium text-gray-800">
                                            Anggota Kegiatan <span class="text-red-500">*</span>
                                        </label>
                                        <p class="text-xs text-gray-500">Anda otomatis tercatat sebagai Ketua. Tambahkan anggota tim (mahasiswa/dosen) beserta perannya.</p>
                                    </div>

                                    <input type="text"
                                           x-model="memberSearch"
                                           :disabled="!isTeamKepesertaan(field)"
                                           x-on:keydown.enter.prevent="if (filteredStudents.length) addMember(filteredStudents[0])"
                                           placeholder="Ketik nama atau NIM/NIDN anggota kegiatan..."
                                           class="{{ $input }}">

                                    <div x-show="memberSearch.trim().length > 0 && filteredStudents.length > 0"
                                         class="max-h-48 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-sm">
                                        <template x-for="student in filteredStudents" :key="student.id_user">
                                            <button type="button"
                                                    x-on:click="addMember(student)"
                                                    class="flex w-full items-center justify-between gap-2 px-3.5 py-2.5 text-left text-sm hover:bg-blue-50">
                                                <span class="font-medium text-gray-900" x-text="student.nama"></span>
                                                <span class="text-xs text-gray-500" x-text="student.tipe + (student.nim ? ' • ' + student.nim : '')"></span>
                                            </button>
                                        </template>
                                    </div>

                                    <div x-show="selectedMembers.length > 0" class="flex flex-col gap-2">
                                        <template x-for="member in selectedMembers" :key="member.id_user">
                                            <div class="flex flex-col gap-2 rounded-lg border border-blue-200 bg-white p-2.5 sm:flex-row sm:items-center sm:justify-between">
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm font-medium text-gray-900" x-text="member.nama"></p>
                                                    <p class="text-xs text-gray-500" x-text="member.tipe + (member.nim ? ' • ' + member.nim : '')"></p>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <input type="hidden"
                                                           name="member_ids[]"
                                                           :value="member.id_user"
                                                           :disabled="!isTeamKepesertaan(field)">
                                                    <input type="text"
                                                           :name="'member_roles[' + member.id_user + ']'"
                                                           x-model="memberRoles[String(member.id_user)]"
                                                           :disabled="!isTeamKepesertaan(field)"
                                                           placeholder="Peran (mis. Anggota)"
                                                           class="h-9 w-40 rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-900 outline-none focus:border-brand">
                                                    <button type="button"
                                                            x-on:click="removeMember(member.id_user)"
                                                            title="Hapus anggota"
                                                            class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-red-200 text-red-600 hover:bg-red-50">
                                                        <i class="ti ti-x text-sm"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- MODE 1: SATU ISIAN (jumlah_isian === 1) --}}
                        <template x-if="!isTautanField(field) && !isKepesertaanField(field) && !isMemberField(field) && Number(field.jumlah_isian) === 1">
                            <div>
                                {{-- Dosen pembimbing --}}
                                <template x-if="isAdvisorField(field) && !Array.isArray(field.pilihan)">
                                    <div class="relative" x-on:click.outside="advisorOpen[String(field.id_isian_kategori)] = false">
                                        <input type="text"
                                               :name="'detail[' + field.id_isian_kategori + ']'"
                                               x-model="fieldValues[String(field.id_isian_kategori)]"
                                               :required="field.wajib"
                                               autocomplete="off"
                                               role="combobox"
                                               aria-autocomplete="list"
                                               :aria-expanded="Boolean(advisorOpen[String(field.id_isian_kategori)] && advisorMatches(field).length)"
                                               x-on:focus="advisorOpen[String(field.id_isian_kategori)] = true"
                                               x-on:input="advisorOpen[String(field.id_isian_kategori)] = true"
                                               x-on:keydown.enter.prevent="chooseAdvisor(field, advisorMatches(field)[0])"
                                               x-on:keydown.escape="advisorOpen[String(field.id_isian_kategori)] = false"
                                               class="{{ $input }}"
                                               placeholder="Ketik nama dosen pembimbing...">
                                        <div x-show="advisorOpen[String(field.id_isian_kategori)] && advisorMatches(field).length > 0"
                                             x-cloak
                                             class="absolute z-20 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg">
                                            <template x-for="dosen in advisorMatches(field)" :key="dosen.nama">
                                                <button type="button"
                                                        x-on:click="chooseAdvisor(field, dosen)"
                                                        class="block w-full px-3.5 py-2.5 text-left text-sm hover:bg-blue-50">
                                                    <span class="block font-medium text-gray-900" x-text="dosen.nama"></span>
                                                    <span class="block text-xs text-gray-500" x-text="(dosen.mata_kuliah || []).join(', ')"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                {{-- Teks Pendek --}}
                                <template x-if="!isAdvisorField(field) && field.jenis_input === 'teks' && !Array.isArray(field.pilihan)">
                                    <input :type="field.key === 'info url' ? 'url' : 'text'"
                                           :name="'detail[' + field.id_isian_kategori + ']'"
                                           x-model="fieldValues[String(field.id_isian_kategori)]"
                                           :required="field.wajib"
                                           class="{{ $input }}"
                                           :placeholder="field.key === 'info url' ? 'https://...' : 'Masukkan ' + (field.label || field.input).toLowerCase() + '...'">
                                </template>

                                {{-- Teks Panjang / Paragraf --}}
                                <template x-if="!isAdvisorField(field) && field.jenis_input === 'paragraf'">
                                    <textarea :name="'detail[' + field.id_isian_kategori + ']'"
                                              x-model="fieldValues[String(field.id_isian_kategori)]"
                                              :required="field.wajib"
                                              class="{{ $textarea }}"
                                              :placeholder="'Tuliskan ' + (field.label || field.input).toLowerCase() + '...'"></textarea>
                                </template>

                                {{-- Angka --}}
                                <template x-if="!isAdvisorField(field) && ['angka', 'rupiah'].includes(field.jenis_input)">
                                    <input type="number"
                                           :name="'detail[' + field.id_isian_kategori + ']'"
                                           x-model="fieldValues[String(field.id_isian_kategori)]"
                                           :required="field.wajib"
                                           x-on:input="$nextTick(() => { if (isDurationField(field)) syncEndDateFromDuration(true) })"
                                           class="{{ $input }}"
                                           placeholder="0">
                                </template>

                                {{-- Tanggal --}}
                                <template x-if="!isAdvisorField(field) && field.jenis_input === 'tanggal'">
                                    <input type="date"
                                           :name="'detail[' + field.id_isian_kategori + ']'"
                                           x-model="fieldValues[String(field.id_isian_kategori)]"
                                           :required="field.wajib"
                                           x-on:input="$nextTick(() => { if (isStartDateField(field)) syncEndDateFromDuration(true) })"
                                           x-on:change="$nextTick(() => { if (isStartDateField(field)) syncEndDateFromDuration(true) })"
                                           class="{{ $input }}">
                                </template>

                                {{-- Pilihan Baku: Autocomplete Ketik 1 Huruf (Dosen Pembimbing) --}}
                                <template x-if="Array.isArray(field.pilihan) && isDosenField(field)">
                                    <div class="relative" @click.outside="choiceOpen[String(field.id_isian_kategori)] = false">
                                        <input type="hidden"
                                               :name="'detail[' + field.id_isian_kategori + ']'"
                                               :value="fieldValues[String(field.id_isian_kategori)] ?? ''">
                                        <input type="text"
                                               tabindex="-1"
                                               aria-hidden="true"
                                               :required="field.wajib"
                                               :value="fieldValues[String(field.id_isian_kategori)] ?? ''"
                                               class="pointer-events-none absolute inset-0 opacity-0">

                                        <div class="relative">
                                            <input type="text"
                                                   x-model="choiceSearches[String(field.id_isian_kategori)]"
                                                   @input="fieldValues[String(field.id_isian_kategori)] = ''; choiceOpen[String(field.id_isian_kategori)] = true"
                                                   @focus="if ((choiceSearches[String(field.id_isian_kategori)] || '').trim().length > 0 && !fieldValues[String(field.id_isian_kategori)]) choiceOpen[String(field.id_isian_kategori)] = true"
                                                   class="{{ $input }} pr-9"
                                                   placeholder="Ketik minimal 1 huruf nama dosen...">

                                            <button type="button"
                                                    x-show="(choiceSearches[String(field.id_isian_kategori)] || '').length > 0"
                                                    @click="clearChoice(field)"
                                                    title="Hapus pilihan"
                                                    class="absolute right-2.5 top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                                <i class="ti ti-x text-sm"></i>
                                            </button>
                                        </div>

                                        <div x-show="choiceOpen[String(field.id_isian_kategori)] && (choiceSearches[String(field.id_isian_kategori)] || '').trim().length > 0"
                                             class="absolute z-20 mt-1 max-h-52 w-full overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-sm">
                                            <template x-for="opt in filteredChoices(field)" :key="opt.nilai">
                                                <button type="button"
                                                        @click="selectChoice(field, opt)"
                                                        class="flex w-full items-center justify-between px-3.5 py-2.5 text-left text-sm hover:bg-blue-50">
                                                    <span class="font-medium text-gray-900" x-text="opt.label"></span>
                                                </button>
                                            </template>
                                            <div x-show="filteredChoices(field).length === 0" class="px-3.5 py-2.5 text-xs text-gray-500">
                                                Dosen tidak ditemukan.
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- Pilihan Baku: Dropdown Standar (Selain Dosen) --}}
                                <template x-if="Array.isArray(field.pilihan) && !isDosenField(field)">
                                    <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.trigger.focus()"
                                         class="mahasiswa-filter-dropdown relative">
                                        <select :name="'detail[' + field.id_isian_kategori + ']'"
                                                x-model="fieldValues[String(field.id_isian_kategori)]"
                                                :required="field.wajib"
                                                x-on:invalid.prevent="$refs.trigger.focus()"
                                                tabindex="-1" aria-hidden="true" class="sr-only">
                                            <option value="">Pilih...</option>
                                            <template x-for="opt in field.pilihan" :key="opt.nilai">
                                                <option :value="String(opt.nilai)"
                                                        x-text="opt.label"></option>
                                            </template>
                                        </select>
                                        <button type="button" x-ref="trigger"
                                                @click="open = !open"
                                                :aria-label="'Pilih ' + (field.label || field.input)"
                                                :aria-controls="'standard-select-' + field.id_isian_kategori"
                                                :aria-expanded="open"
                                                :aria-required="field.wajib"
                                                class="mahasiswa-filter-trigger flex h-[42px] w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3.5 text-left text-sm text-gray-900 outline-none focus:border-brand">
                                            <span class="min-w-0 flex-1 truncate"
                                                  x-text="(field.pilihan || []).find(opt => String(opt.nilai) === String(fieldValues[String(field.id_isian_kategori)]))?.label || 'Pilih...'"></span>
                                            <i class="ti ti-chevron-down shrink-0 text-base text-gray-400" :class="open ? 'rotate-180' : ''"></i>
                                        </button>
                                        <div x-show="open" x-cloak
                                             :id="'standard-select-' + field.id_isian_kategori"
                                             role="group" :aria-label="'Pilihan ' + (field.label || field.input)"
                                             class="mahasiswa-filter-menu absolute left-0 right-0 top-full z-40 mt-1 max-h-40 overflow-y-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg">
                                            <template x-for="opt in field.pilihan" :key="opt.nilai">
                                                <button type="button"
                                                        @click="fieldValues[String(field.id_isian_kategori)] = String(opt.nilai); open = false"
                                                        :class="String(fieldValues[String(field.id_isian_kategori)]) === String(opt.nilai) ? 'bg-blue-50 font-medium text-brand' : 'text-gray-700 hover:bg-blue-50'"
                                                        class="flex min-h-9 w-full items-center rounded-md px-2.5 py-2 text-left text-sm"
                                                        x-text="opt.label"></button>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                            </div>
                        </template>
                        <p x-show="isDurationField(field)" class="text-xs text-gray-500">
                            Tanggal selesai terisi otomatis dari tanggal mulai dan durasi.
                        </p>

                        {{-- MODE 2: LEBIH DARI SATU ISIAN / REPEATABLE (jumlah_isian === 0) --}}
                        <template x-if="!isTautanField(field) && !isKepesertaanField(field) && !isMemberField(field) && Number(field.jumlah_isian) === 0">
                            <div class="flex flex-col gap-2">
                                <template x-for="(val, idx) in (multiValues[field.id_isian_kategori] || [''])" :key="idx">
                                    <div class="flex items-center gap-2">
                                        <template x-if="Array.isArray(field.pilihan)">
                                            <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.trigger.focus()"
                                                 class="mahasiswa-filter-dropdown relative flex-1">
                                                <select :name="'detail[' + field.id_isian_kategori + '][]'"
                                                        x-model="multiValues[field.id_isian_kategori][idx]"
                                                        :required="field.wajib && idx === 0"
                                                        x-on:invalid.prevent="$refs.trigger.focus()"
                                                        tabindex="-1" aria-hidden="true" class="sr-only">
                                                    <option value="">Pilih...</option>
                                                    <template x-for="opt in field.pilihan" :key="opt.nilai">
                                                        <option :value="String(opt.nilai)" x-text="opt.label"></option>
                                                    </template>
                                                </select>
                                                <button type="button" x-ref="trigger"
                                                        @click="open = !open"
                                                        :aria-label="'Pilih ' + (field.label || field.input)"
                                                        :aria-controls="'repeat-select-' + field.id_isian_kategori + '-' + idx"
                                                        :aria-expanded="open"
                                                        :aria-required="field.wajib && idx === 0"
                                                        class="mahasiswa-filter-trigger flex h-[42px] w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3.5 text-left text-sm text-gray-900 outline-none focus:border-brand">
                                                    <span class="min-w-0 flex-1 truncate"
                                                          x-text="(field.pilihan || []).find(opt => String(opt.nilai) === String(multiValues[field.id_isian_kategori][idx]))?.label || 'Pilih...'"></span>
                                                    <i class="ti ti-chevron-down shrink-0 text-base text-gray-400" :class="open ? 'rotate-180' : ''"></i>
                                                </button>
                                                <div x-show="open" x-cloak
                                                     :id="'repeat-select-' + field.id_isian_kategori + '-' + idx"
                                                     role="group" :aria-label="'Pilihan ' + (field.label || field.input)"
                                                     class="mahasiswa-filter-menu absolute left-0 right-0 top-full z-40 mt-1 max-h-40 overflow-y-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg">
                                                    <template x-for="opt in field.pilihan" :key="opt.nilai">
                                                        <button type="button"
                                                                @click="multiValues[field.id_isian_kategori][idx] = String(opt.nilai); open = false"
                                                                :class="String(multiValues[field.id_isian_kategori][idx]) === String(opt.nilai) ? 'bg-blue-50 font-medium text-brand' : 'text-gray-700 hover:bg-blue-50'"
                                                                class="flex min-h-9 w-full items-center rounded-md px-2.5 py-2 text-left text-sm"
                                                                x-text="opt.label"></button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="!Array.isArray(field.pilihan)">
                                            <input :type="['angka', 'rupiah'].includes(field.jenis_input) ? 'number' : (field.jenis_input === 'tanggal' ? 'date' : 'text')"
                                                   :name="'detail[' + field.id_isian_kategori + '][]'"
                                                   x-model="multiValues[field.id_isian_kategori][idx]"
                                                   :required="field.wajib && idx === 0"
                                                   class="{{ $input }} flex-1"
                                                   :placeholder="(field.label || field.input) + ' #' + (idx + 1)">
                                        </template>

                                        <button type="button"
                                                x-show="(multiValues[field.id_isian_kategori] || []).length > 1"
                                                @click="removeMultiRow(field.id_isian_kategori, idx)"
                                                class="flex size-[42px] shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50">
                                            <i class="ti ti-trash text-base"></i>
                                        </button>
                                    </div>
                                </template>
                                <button type="button" @click="addMultiRow(field.id_isian_kategori)"
                                        class="flex h-9 w-fit items-center gap-1.5 rounded-lg bg-blue-100 px-3.5 text-sm font-medium text-brand hover:bg-blue-200">
                                    <i class="ti ti-plus text-sm"></i>
                                    <span x-text="'Tambah ' + field.input"></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </section>

        {{-- 3. DOKUMEN / BERKAS DINAMIS DARI KATEGORI ADMIN --}}
        <section x-show="activeCategory !== null && ({{ ($formDosen ?? false) ? 'true' : 'false' }} || (activeCategory?.isian || []).some(f => f.jenis_input === 'berkas'))"
                 x-cloak
                 class="{{ $sectionClass }}"
                 aria-labelledby="h-dokumen">
            <div class="flex items-center gap-2.5">
                <span class="{{ $numClass }}">3</span>
                <h2 id="h-dokumen" class="text-lg font-medium text-gray-900">Dokumen Pendukung</h2>
            </div>

            <div class="flex flex-col gap-5">
                {{-- Berkas khusus pengajuan dosen --}}
                @if ($formDosen ?? false)
                    <div class="grid gap-2">
                        <label for="lampiran" class="text-sm font-medium text-gray-700">Lampiran pengajuan <span class="text-red-500">*</span></label>
                        <input type="file" id="lampiran" name="lampiran" required accept=".pdf,.jpg,.jpeg,.png" aria-describedby="lampiran-hint"
                               class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        <p id="lampiran-hint" class="text-xs text-gray-500">PDF, JPG, atau PNG. Maksimal 2 MB.</p>
                    </div>
                @endif

                {{-- Berkas dinamis dari isian_kategori admin --}}
                <template x-for="field in (activeCategory?.isian || []).filter(f => f.jenis_input === 'berkas')" :key="field.id_isian_kategori">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700">
                            <span x-text="field.label || field.input"></span>
                            <span x-show="field.wajib" class="text-red-500">*</span>
                            <span x-show="!field.wajib" class="font-normal text-gray-400">(opsional)</span>
                        </label>
                        <input type="file"
                               :name="Number(field.jumlah_isian) === 0 ? 'detail_files[' + field.id_isian_kategori + '][]' : 'detail_files[' + field.id_isian_kategori + ']'"
                               :multiple="Number(field.jumlah_isian) === 0"
                               :required="field.wajib && !fieldValues[String(field.id_isian_kategori)]"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                        <p class="text-xs text-gray-500">Format PDF, JPG, atau PNG. Maksimal 2 MB.</p>
                    </div>
                </template>

                @foreach ($errors->getMessages() as $field => $messages)
                    @if ($field === 'detail_files' || str_starts_with($field, 'detail_files.'))
                        @foreach ($messages as $message)
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @endforeach
                    @endif
                @endforeach
            </div>
        </section>

        {{-- Kotak Status Biru (Style Halaman Kegiatan Mahasiswa) --}}
        <div role="status" class="flex items-center gap-2.5 rounded-lg bg-blue-100 px-4 py-3 text-sm text-brand">
            <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 11v5.5M12 7.5v.5"/></svg>
            <span x-text="activeCategory ? 'Lengkapi semua isian wajib (*) pada kategori ' + activeCategory.nama_kategori + ' sebelum menyimpan.' : 'Pilih kategori kegiatan terlebih dahulu untuk menampilkan formulir isian.'"></span>
        </div>

        {{-- Tombol Aksi --}}
        <div class="flex flex-wrap items-center justify-end gap-2.5">
            <a href="{{ $cancelUrl }}" class="flex h-10 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" :disabled="!selectedCategoryId || submitting"
                    class="flex h-10 items-center gap-2 rounded-lg bg-brand px-5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                <span x-text="submitting ? 'Menyimpan...' : '{{ $isActivityHistory ? ($item ? 'Simpan Perubahan' : 'Simpan ke Riwayat') : ($item ? 'Simpan Perubahan' : 'Kirim Pengajuan') }}'"></span>
                <i class="ti text-xs" :class="submitting ? 'ti-loader-2 animate-spin' : 'ti-arrow-right'"></i>
            </button>
        </div>
    </form>
</div>
@endsection
