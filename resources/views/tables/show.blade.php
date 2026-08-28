@extends('layouts.app')

@section('title', $tableInfo['title'])
@section('page_title', $tableInfo['title'])

@section('content')
<div class="max-w-7xl mx-auto space-y-6" 
     x-data="{ 
         selectedRecord: null, 
         modalDetailOpen: false,
         modalFormOpen: false,
         modalDeleteOpen: false,
         isEdit: false,
         formAction: '',
         formData: {},
         deleteAction: '',
         deleteTargetName: '',
         tableSearch: '{{ addslashes($search ?? '') }}',
         isSearching: false,
         imagePreviewUrl: '',
         isImgBbDetected: false,

         openCreateModal() {
             this.isEdit = false;
             this.formAction = '{{ route('table.store', $table) }}';
             this.formData = {};
             this.imagePreviewUrl = '';
             this.isImgBbDetected = false;
             this.modalFormOpen = true;
         },

         openEditModal(record) {
             this.isEdit = true;
             this.formAction = '/table/{{ $table }}/' + record.id;
             this.formData = { ...record };
             const initialImg = record.foto_profil || record.cover_image || record.file_url || record.gambar_utama || record.banner_image || '';
             this.onImageInputChange(initialImg);
             this.modalFormOpen = true;
         },

         openDeleteModal(record, displayName) {
             this.deleteAction = '/table/{{ $table }}/' + record.id;
             this.deleteTargetName = displayName || ('ID #' + record.id);
             this.modalDeleteOpen = true;
         },

         onImageInputChange(val) {
             if (!val || typeof val !== 'string' || !val.trim()) {
                 this.imagePreviewUrl = '';
                 this.isImgBbDetected = false;
                 return;
             }
             val = val.trim();
             this.isImgBbDetected = /ibb\.co(\.com)?\//i.test(val);
             
             if (this.isImgBbDetected) {
                 fetch('{{ route('image.resolve') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'X-CSRF-TOKEN': '{{ csrf_token() }}'
                     },
                     body: JSON.stringify({ url: val })
                 })
                 .then(res => res.json())
                 .then(data => {
                     this.imagePreviewUrl = data.resolved;
                 })
                 .catch(() => {
                     this.imagePreviewUrl = val;
                 });
             } else {
                 this.imagePreviewUrl = val;
             }
         },

         async performTableLiveSearch() {
             this.isSearching = true;
             const q = this.tableSearch.trim();
             try {
                 const url = new URL(window.location.href);
                 if (q) {
                     url.searchParams.set('search', q);
                 } else {
                     url.searchParams.delete('search');
                 }
                 window.history.replaceState({}, '', url.toString());

                 const res = await fetch(url.toString(), {
                     headers: { 'X-Requested-With': 'XMLHttpRequest' }
                 });
                 const html = await res.text();
                 const parser = new DOMParser();
                 const doc = parser.parseFromString(html, 'text/html');
                 
                 const newTable = doc.getElementById('main-table-container');
                 const currentTable = document.getElementById('main-table-container');
                 if (newTable && currentTable) {
                     currentTable.innerHTML = newTable.innerHTML;
                 }

                 const newTotal = doc.getElementById('total-badge-count');
                 const currentTotal = document.getElementById('total-badge-count');
                 if (newTotal && currentTotal) {
                     currentTotal.innerHTML = newTotal.innerHTML;
                 }
             } catch(e) {
                 console.error('Table live search error:', e);
             } finally {
                 this.isSearching = false;
             }
         },

         resetTableSearch() {
             this.tableSearch = '';
             this.performTableLiveSearch();
         }
     }">

    <!-- FLASH NOTIFICATIONS -->
    @if(session('success'))
        <div class="p-4 sm:p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 flex items-center justify-between shadow-sm animate-fade-in" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/80 flex items-center justify-center text-emerald-600 dark:text-emerald-400 font-bold text-base">
                    <i class="fa-solid fa-check"></i>
                </div>
                <div>
                    <p class="text-sm sm:text-base font-bold">{{ session('success') }}</p>
                </div>
            </div>
            <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-200 p-2">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 sm:p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 flex items-center justify-between shadow-sm" x-data="{ show: true }" x-show="show">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-900/80 flex items-center justify-center text-rose-600 dark:text-rose-400 font-bold text-base">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <p class="text-sm sm:text-base font-bold">{{ session('error') }}</p>
                </div>
            </div>
            <button @click="show = false" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-200 p-2">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>
    @endif

    <!-- HEADER SECTION -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-7 border border-slate-200/80 dark:border-slate-800 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5 transition-colors duration-200">
        <div class="flex items-start sm:items-center gap-4.5">
            <div class="w-16 h-16 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-3xl shadow-inner flex-shrink-0">
                <i class="fa-solid {{ $tableInfo['icon'] }}"></i>
            </div>
            <div>
                <div class="flex items-center gap-3 flex-wrap">
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-slate-100 tracking-tight">{{ $tableInfo['title'] }}</h2>
                    <span id="total-badge-count" class="px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 text-xs sm:text-sm font-extrabold">
                        {{ $records->total() }} Total Data
                    </span>
                </div>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">{{ $tableInfo['desc'] }}</p>
            </div>
        </div>

        <!-- ACTIONS: LIVE SEARCH & TAMBAH DATA -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5">
            
            <!-- Real-time Live Search Input -->
            <div class="relative flex-1 sm:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-sm pointer-events-none" :class="{ 'text-indigo-500': isSearching }"></i>
                
                <input type="text" 
                       x-model="tableSearch" 
                       @input.debounce.250ms="performTableLiveSearch()"
                       placeholder="Live search data {{ $tableInfo['title'] }}..." 
                       class="w-full pl-11 pr-10 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white dark:focus:bg-slate-900 transition-all font-medium">

                <!-- Loading Spinner or Clear Button -->
                <div class="absolute right-3.5 top-1/2 -translate-y-1/2 flex items-center">
                    <template x-if="isSearching">
                        <i class="fa-solid fa-circle-notch fa-spin text-indigo-500 text-sm"></i>
                    </template>
                    <button x-show="!isSearching && tableSearch.length > 0" 
                            @click="resetTableSearch()" 
                            type="button"
                            class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1">
                        <i class="fa-solid fa-circle-xmark text-sm"></i>
                    </button>
                </div>
            </div>

            <!-- Tombol Tambah Data -->
            <button @click="openCreateModal()" 
                    class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition-all shadow-md shadow-indigo-600/20 flex items-center justify-center gap-2.5 flex-shrink-0">
                <i class="fa-solid fa-plus text-sm"></i>
                <span>Tambah {{ $tableInfo['title'] }}</span>
            </button>
        </div>
    </div>

    <!-- MAIN TABLE CONTAINER (Dynamically Replaced during Live Search) -->
    <div id="main-table-container" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-200">
        
        @if($records->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-800 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-4 px-4 sm:px-6 w-20">#ID</th>
                            
                            @if($table === 'alumni')
                                <th class="py-4 px-4">Foto & Nama Alumni</th>
                                <th class="py-4 px-4">Angkatan & Kelas</th>
                                <th class="py-4 px-4">Kontak & Alamat</th>
                                <th class="py-4 px-4">Pekerjaan Saat Ini</th>
                            @elseif($table === 'angkatan')
                                <th class="py-4 px-4">Tahun Angkatan</th>
                                <th class="py-4 px-4">Nama / Julukan Angkatan</th>
                                <th class="py-4 px-4">Total Kelas</th>
                                <th class="py-4 px-4">Total Alumni</th>
                            @elseif($table === 'kelas')
                                <th class="py-4 px-4">Nama Kelas</th>
                                <th class="py-4 px-4">Tahun Angkatan</th>
                                <th class="py-4 px-4">Total Siswa Terdata</th>
                            @elseif($table === 'users')
                                <th class="py-4 px-4">Username</th>
                                <th class="py-4 px-4">Email</th>
                                <th class="py-4 px-4">Role Akses</th>
                                <th class="py-4 px-4">Status Alumni</th>
                            @elseif($table === 'albums')
                                <th class="py-4 px-4">Cover Image</th>
                                <th class="py-4 px-4">Nama Album</th>
                                <th class="py-4 px-4">Deskripsi</th>
                                <th class="py-4 px-4">Jumlah Foto</th>
                            @elseif($table === 'galleries')
                                <th class="py-4 px-4">Preview Foto (ImgBB / URL)</th>
                                <th class="py-4 px-4">Album</th>
                                <th class="py-4 px-4">Caption Foto</th>
                            @elseif($table === 'artikels')
                                <th class="py-4 px-4">Cover</th>
                                <th class="py-4 px-4">Judul Artikel</th>
                                <th class="py-4 px-4">Status</th>
                                <th class="py-4 px-4">Author</th>
                            @elseif($table === 'events')
                                <th class="py-4 px-4">Banner</th>
                                <th class="py-4 px-4">Nama Event</th>
                                <th class="py-4 px-4">Jadwal Pelaksanaan</th>
                                <th class="py-4 px-4">Lokasi</th>
                            @elseif($table === 'pengurus_alumni')
                                <th class="py-4 px-4">Nama Alumni</th>
                                <th class="py-4 px-4">Jabatan Organisasi</th>
                                <th class="py-4 px-4">Periode Menjabat</th>
                            @elseif($table === 'prestasi_alumni')
                                <th class="py-4 px-4">Nama Prestasi & Penghargaan</th>
                                <th class="py-4 px-4">Pemenang (Alumni)</th>
                                <th class="py-4 px-4">Tingkat & Tahun</th>
                            @elseif($table === 'testimonies')
                                <th class="py-4 px-4">Alumni</th>
                                <th class="py-4 px-4">Pesan Testimoni</th>
                                <th class="py-4 px-4">Status</th>
                            @elseif($table === 'contents')
                                <th class="py-4 px-4">Key Identifier</th>
                                <th class="py-4 px-4">Judul Konten</th>
                                <th class="py-4 px-4">Isi Konten Ringkas</th>
                            @endif

                            <th class="py-4 px-4 text-center w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm sm:text-base text-slate-700 dark:text-slate-300">
                        @foreach($records as $row)
                            <tr class="hover:bg-indigo-50/40 dark:hover:bg-slate-800/50 transition-colors">
                                <!-- ID -->
                                <td class="py-4.5 px-4 sm:px-6 font-mono text-sm font-bold text-slate-400 dark:text-slate-500">
                                    #{{ $row->id }}
                                </td>

                                <!-- 1. ALUMNI -->
                                @if($table === 'alumni')
                                    <td class="py-4.5 px-4">
                                        <div class="flex items-center gap-3.5">
                                            <img src="{{ $row->foto_profil }}" 
                                                 onerror="this.onerror=null; this.src='https://i.pravatar.cc/300?img={{ ($row->id % 70) + 1 }}'"
                                                 alt="{{ $row->nama_lengkap }}" 
                                                 class="w-12 h-12 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 shadow-sm flex-shrink-0">
                                            <div>
                                                <div class="font-bold text-slate-900 dark:text-white leading-snug text-base sm:text-lg">{{ $row->nama_lengkap }}</div>
                                                <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-mono mt-0.5">NISN: {{ $row->nisn ?? '-' }} • {{ $row->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4">
                                        <div class="font-bold text-slate-800 dark:text-slate-200 text-sm sm:text-base">{{ $row->angkatan->nama_angkatan ?? '-' }}</div>
                                        <div class="text-sm text-indigo-600 dark:text-indigo-400 font-semibold">{{ $row->kelas->nama_kelas ?? '-' }}</div>
                                    </td>
                                    <td class="py-4.5 px-4">
                                        <div class="text-slate-800 dark:text-slate-200 font-semibold text-sm"><i class="fa-solid fa-phone text-slate-400 dark:text-slate-500 text-xs mr-1"></i> {{ $row->telepon ?? '-' }}</div>
                                        <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 truncate max-w-xs mt-0.5"><i class="fa-solid fa-location-dot text-slate-400 dark:text-slate-500 text-xs mr-1"></i> {{ $row->alamat ?? '-' }}</div>
                                    </td>
                                    <td class="py-4.5 px-4">
                                        <span class="inline-block font-semibold text-slate-800 dark:text-slate-200 bg-slate-100 dark:bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-sm">
                                            {{ $row->pekerjaan_saat_ini ?? 'Belum ada data' }}
                                        </span>
                                    </td>

                                <!-- 2. ANGKATAN -->
                                @elseif($table === 'angkatan')
                                    <td class="py-4.5 px-4">
                                        <span class="font-bold text-sm text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 px-3.5 py-1.5 rounded-xl border border-indigo-200 dark:border-indigo-800">
                                            {{ $row->tahun_angkatan }}
                                        </span>
                                    </td>
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-base sm:text-lg">{{ $row->nama_angkatan }}</td>
                                    <td class="py-4.5 px-4">
                                        <span class="font-semibold text-slate-700 dark:text-slate-300 text-sm sm:text-base">{{ $row->kelas_count }} Kelas</span>
                                    </td>
                                    <td class="py-4.5 px-4">
                                        <span class="font-semibold text-slate-700 dark:text-slate-300 text-sm sm:text-base">{{ $row->alumni_count }} Alumni</span>
                                    </td>

                                <!-- 3. KELAS -->
                                @elseif($table === 'kelas')
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-base sm:text-lg">{{ $row->nama_kelas }}</td>
                                    <td class="py-4.5 px-4">
                                        <span class="bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-bold px-3 py-1.5 rounded-xl text-xs sm:text-sm">
                                            {{ $row->angkatan->nama_angkatan ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="py-4.5 px-4">
                                        <div x-data="{ 
                                                openStudents: false, 
                                                openUpward: false,
                                                toggle() {
                                                    if (!this.openStudents) {
                                                        const rect = this.$refs.btn.getBoundingClientRect();
                                                        const spaceBelow = window.innerHeight - rect.bottom;
                                                        this.openUpward = spaceBelow < 320;
                                                    }
                                                    this.openStudents = !this.openStudents;
                                                }
                                             }" 
                                             class="relative inline-block text-left">
                                            @if(($row->alumni_count ?? 0) > 0)
                                                <button x-ref="btn"
                                                        @click="toggle()" 
                                                        type="button"
                                                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-bold bg-indigo-50/90 dark:bg-indigo-950/70 hover:bg-indigo-100 dark:hover:bg-indigo-900 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 transition-all shadow-sm group">
                                                    <i class="fa-solid fa-users text-sm text-indigo-500 group-hover:scale-110 transition-transform"></i>
                                                    <span>{{ $row->alumni_count }} Siswa Terdaftar</span>
                                                    <i class="fa-solid text-xs transition-transform duration-200" 
                                                       :class="openUpward ? (openStudents ? 'fa-chevron-down' : 'fa-chevron-up') : (openStudents ? 'fa-chevron-up' : 'fa-chevron-down')"></i>
                                                </button>

                                                <!-- Dropdown / Dropup Popover List of Students -->
                                                <div x-cloak x-show="openStudents" 
                                                     @click.outside="openStudents = false"
                                                     x-transition:enter="transition ease-out duration-150 transform"
                                                     x-transition:enter-start="opacity-0 scale-95"
                                                     x-transition:enter-end="opacity-100 scale-100"
                                                     x-transition:leave="transition ease-in duration-100 transform"
                                                     x-transition:leave-start="opacity-100 scale-100"
                                                     x-transition:leave-end="opacity-0 scale-95"
                                                     :class="openUpward ? 'bottom-full mb-2.5' : 'top-full mt-2.5'"
                                                     class="absolute left-0 w-80 max-h-72 overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 z-50 p-3 custom-scrollbar">
                                                    
                                                    <div class="px-2.5 py-1.5 mb-2 text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                                        <span>Daftar Siswa {{ $row->nama_kelas }}</span>
                                                        <span class="bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 px-2 py-0.5 rounded-lg font-extrabold text-xs">{{ $row->alumni_count }}</span>
                                                    </div>

                                                    <div class="py-1 space-y-1.5">
                                                        @foreach($row->alumni as $student)
                                                            <a href="{{ route('table.show', ['table' => 'alumni', 'search' => $student->nama_lengkap]) }}" 
                                                               class="flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-slate-800 transition-colors group">
                                                                <img src="{{ $student->foto_profil }}" 
                                                                     onerror="this.onerror=null; this.src='https://i.pravatar.cc/100?img={{ ($student->id % 70) + 1 }}'"
                                                                     class="w-9 h-9 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 flex-shrink-0 shadow-sm">
                                                                <div class="min-w-0 flex-1">
                                                                    <p class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate group-hover:text-indigo-600 dark:group-hover:text-indigo-400">
                                                                        {{ $student->nama_lengkap }}
                                                                    </p>
                                                                    <p class="text-xs text-slate-400 dark:text-slate-500 truncate">
                                                                        {{ $student->nisn ? 'NISN: '.$student->nisn : ($student->pekerjaan_saat_ini ?? 'Alumni') }}
                                                                    </p>
                                                                </div>
                                                                <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-300 dark:text-slate-600 group-hover:text-indigo-500"></i>
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-sm font-medium text-slate-400 dark:text-slate-500 bg-slate-100/60 dark:bg-slate-800/40 border border-slate-200/60 dark:border-slate-800">
                                                    <i class="fa-regular fa-circle-user text-xs"></i> 0 Siswa Terdaftar
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                <!-- 4. USERS -->
                                @elseif($table === 'users')
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-sm sm:text-base">
                                        <div class="flex items-center gap-2.5">
                                            <i class="fa-regular fa-user text-slate-400 dark:text-slate-500 text-sm"></i>
                                            <span>{{ $row->username }}</span>
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4 text-slate-600 dark:text-slate-400 font-mono text-sm">{{ $row->email }}</td>
                                    <td class="py-4.5 px-4">
                                        @if($row->role === 'admin')
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800">ADMIN</span>
                                        @elseif($row->role === 'moderator')
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">MODERATOR</span>
                                        @else
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">USER</span>
                                        @endif
                                    </td>
                                    <td class="py-4.5 px-4">
                                        @if($row->alumni)
                                            <span class="text-sm text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1.5">
                                                <i class="fa-solid fa-check-circle text-base"></i> {{ $row->alumni->nama_lengkap }}
                                            </span>
                                        @else
                                            <span class="text-xs sm:text-sm text-slate-400 dark:text-slate-500 italic">Bukan Profil Alumni</span>
                                        @endif
                                    </td>

                                <!-- 5. ALBUMS -->
                                @elseif($table === 'albums')
                                    <td class="py-4.5 px-4">
                                        <div class="relative group">
                                            <img src="{{ $row->cover_image }}" 
                                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=300&auto=format&fit=crop&q=80'"
                                                 alt="Cover" 
                                                 class="w-20 h-14 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 shadow-sm">
                                            @if(str_contains($row->cover_image, 'ibb.co'))
                                                <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-indigo-600 text-[10px] text-white font-bold leading-none">
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-base sm:text-lg">{{ $row->nama_album }}</td>
                                    <td class="py-4.5 px-4 text-slate-600 dark:text-slate-400 text-sm line-clamp-2 max-w-xs leading-relaxed">{{ $row->deskripsi }}</td>
                                    <td class="py-4.5 px-4 font-bold text-indigo-600 dark:text-indigo-400 text-sm sm:text-base">{{ $row->galleries_count }} Foto</td>

                                <!-- 6. GALLERIES -->
                                @elseif($table === 'galleries')
                                    <td class="py-4.5 px-4">
                                        <div class="relative inline-block">
                                            <img src="{{ $row->file_url }}" 
                                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=300&auto=format&fit=crop&q=80'"
                                                 alt="Gallery" 
                                                 class="w-20 h-14 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 shadow-sm">
                                            @if(str_contains($row->file_url, 'ibb.co'))
                                                <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-indigo-600 text-[10px] text-white font-bold leading-none">
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-base">{{ $row->album->nama_album ?? '-' }}</td>
                                    <td class="py-4.5 px-4 text-slate-600 dark:text-slate-400 text-sm leading-relaxed">{{ $row->caption }}</td>

                                <!-- 7. ARTIKELS -->
                                @elseif($table === 'artikels')
                                    <td class="py-4.5 px-4">
                                        <img src="{{ $row->gambar_utama }}" 
                                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=300&auto=format&fit=crop&q=80'"
                                             alt="Artikel" 
                                             class="w-18 h-12 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 shadow-sm">
                                    </td>
                                    <td class="py-4.5 px-4">
                                        <div class="font-bold text-slate-900 dark:text-white leading-snug text-base sm:text-lg">{{ $row->judul }}</div>
                                    </td>
                                    <td class="py-4.5 px-4">
                                        @if($row->status === 'published')
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">Published</span>
                                        @else
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">Draft</span>
                                        @endif
                                    </td>
                                    <td class="py-4.5 px-4 text-sm font-semibold text-slate-600 dark:text-slate-400">{{ $row->user->username ?? 'Admin' }}</td>

                                <!-- 8. EVENTS -->
                                @elseif($table === 'events')
                                    <td class="py-4.5 px-4">
                                        <img src="{{ $row->banner_image }}" 
                                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=300&auto=format&fit=crop&q=80'"
                                             alt="Event" 
                                             class="w-20 h-14 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-slate-700 shadow-sm">
                                    </td>
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-base sm:text-lg">{{ $row->nama_event }}</td>
                                    <td class="py-4.5 px-4 text-sm">
                                        <div class="font-bold text-slate-800 dark:text-slate-200">
                                            {{ $row->tanggal_mulai ? $row->tanggal_mulai->format('d M Y, H:i') : '-' }}
                                        </div>
                                        <div class="text-slate-400 dark:text-slate-500 text-xs mt-0.5">
                                            s/d {{ $row->tanggal_selesai ? $row->tanggal_selesai->format('d M Y, H:i') : '-' }}
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4 text-slate-700 dark:text-slate-300 font-semibold text-sm">{{ $row->lokasi }}</td>

                                <!-- 9. PENGURUS ALUMNI -->
                                @elseif($table === 'pengurus_alumni')
                                    <td class="py-4.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $row->alumni->foto_profil ?? 'https://i.pravatar.cc/100' }}" 
                                                 onerror="this.onerror=null; this.src='https://i.pravatar.cc/100'"
                                                 alt="Alumni" 
                                                 class="w-11 h-11 rounded-full object-cover">
                                            <div>
                                                <div class="font-bold text-slate-900 dark:text-white text-base">{{ $row->alumni->nama_lengkap ?? '-' }}</div>
                                                <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">{{ $row->alumni->angkatan->nama_angkatan ?? '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4 font-bold text-rose-700 dark:text-rose-300 bg-rose-50/50 dark:bg-rose-950/40 px-3.5 py-1.5 rounded-xl text-sm">
                                        {{ $row->jabatan }}
                                    </td>
                                    <td class="py-4.5 px-4 text-sm font-mono text-slate-600 dark:text-slate-400">
                                        {{ $row->periode_mulai ? $row->periode_mulai->format('Y') : '-' }} - {{ $row->periode_selesai ? $row->periode_selesai->format('Y') : 'Sekarang' }}
                                    </td>

                                <!-- 10. PRESTASI ALUMNI -->
                                @elseif($table === 'prestasi_alumni')
                                    <td class="py-4.5 px-4">
                                        <div class="font-bold text-slate-900 dark:text-white leading-snug text-base">{{ $row->nama_prestasi }}</div>
                                        <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 line-clamp-1 leading-relaxed">{{ $row->deskripsi }}</div>
                                    </td>
                                    <td class="py-4.5 px-4 font-bold text-slate-800 dark:text-slate-200 text-sm sm:text-base">{{ $row->alumni->nama_lengkap ?? '-' }}</td>
                                    <td class="py-4.5 px-4">
                                        <span class="px-3 py-1.5 rounded-xl text-xs sm:text-sm font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                            {{ $row->tingkat }} • {{ $row->tahun_perolehan }}
                                        </span>
                                    </td>

                                <!-- 11. TESTIMONIES -->
                                @elseif($table === 'testimonies')
                                    <td class="py-4.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $row->alumni->foto_profil ?? 'https://i.pravatar.cc/100' }}" 
                                                 onerror="this.onerror=null; this.src='https://i.pravatar.cc/100'"
                                                 alt="Alumni" 
                                                 class="w-11 h-11 rounded-full object-cover">
                                            <div>
                                                <div class="font-bold text-slate-900 dark:text-white text-base">{{ $row->alumni->nama_lengkap ?? '-' }}</div>
                                                <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">{{ $row->alumni->angkatan->nama_angkatan ?? '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4.5 px-4 text-slate-600 dark:text-slate-400 text-sm italic max-w-sm leading-relaxed">"{{ $row->pesan }}"</td>
                                    <td class="py-4.5 px-4">
                                        @if($row->status === 'approved')
                                            <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">Approved</span>
                                        @else
                                            <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">Pending</span>
                                        @endif
                                    </td>

                                <!-- 12. CONTENTS -->
                                @elseif($table === 'contents')
                                    <td class="py-4.5 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400 text-sm">{{ $row->key_identifier }}</td>
                                    <td class="py-4.5 px-4 font-bold text-slate-900 dark:text-white text-base">{{ $row->judul }}</td>
                                    <td class="py-4.5 px-4 text-slate-600 dark:text-slate-400 text-sm max-w-xs truncate">{{ $row->isi }}</td>
                                @endif

                                <!-- AKSI: DETAIL, EDIT, HAPUS -->
                                <td class="py-4.5 px-4 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <!-- Detail Button -->
                                        <button @click="selectedRecord = {{ json_encode($row) }}; modalDetailOpen = true" 
                                                title="Lihat Detail"
                                                class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white dark:hover:bg-indigo-600 text-slate-600 dark:text-slate-300 text-sm font-bold transition-colors flex items-center justify-center border border-slate-200/60 dark:border-slate-700 shadow-sm">
                                            <i class="fa-solid fa-eye text-sm"></i>
                                        </button>

                                        <!-- Edit Button -->
                                        <button @click="openEditModal({{ json_encode($row) }})" 
                                                title="Edit Data"
                                                class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-500 hover:text-white dark:hover:bg-amber-500 text-amber-700 dark:text-amber-400 text-sm font-bold transition-colors flex items-center justify-center border border-amber-200/60 dark:border-amber-800/60 shadow-sm">
                                            <i class="fa-solid fa-pen-to-square text-sm"></i>
                                        </button>

                                        <!-- Delete Button -->
                                        @php
                                            $displayName = $row->nama_lengkap ?? $row->nama_angkatan ?? $row->nama_kelas ?? $row->username ?? $row->nama_album ?? $row->judul ?? $row->nama_event ?? $row->jabatan ?? $row->nama_prestasi ?? ('#'.$row->id);
                                        @endphp
                                        <button @click="openDeleteModal({{ json_encode($row) }}, '{{ addslashes($displayName) }}')" 
                                                title="Hapus Data"
                                                class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 text-rose-700 dark:text-rose-400 text-sm font-bold transition-colors flex items-center justify-center border border-rose-200/60 dark:border-rose-800/60 shadow-sm">
                                            <i class="fa-solid fa-trash-can text-sm"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <div class="p-5 sm:p-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 text-sm sm:text-base">
                {{ $records->links() }}
            </div>

        @else
            <!-- EMPTY STATE -->
            <div class="py-16 text-center">
                <div class="w-18 h-18 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center text-3xl mx-auto mb-4">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h4 class="font-extrabold text-slate-800 dark:text-slate-100 text-lg">Tidak ada data ditemukan</h4>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto leading-relaxed">
                    @if($search)
                        Pencarian kata kunci "<span class="font-bold text-slate-800 dark:text-slate-200">{{ $search }}</span>" tidak membuahkan hasil.
                    @else
                        Tabel ini saat ini masih belum memiliki data.
                    @endif
                </p>
                <div class="mt-5 flex items-center justify-center gap-3">
                    @if($search)
                        <button @click="resetTableSearch()" class="text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                            Reset Pencarian
                        </button>
                    @endif
                    <button @click="openCreateModal()" class="px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-bold hover:bg-indigo-700 transition-colors shadow-sm">
                        Tambah Data Pertama
                    </button>
                </div>
            </div>
        @endif

    </div>

    <!-- MODAL 1: FORM TAMBAH / EDIT DATA WITH LIVE IMGBB RESOLVER & PREVIEW -->
    <div x-cloak x-show="modalFormOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div x-show="modalFormOpen" 
             x-transition:enter="transition ease-out duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="modalFormOpen = false" 
             class="fixed inset-0 bg-slate-950/70"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div x-show="modalFormOpen" 
                 x-transition:enter="transition ease-out duration-300 transform" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave="transition ease-in duration-200 transform" 
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95" 
                 class="relative w-full max-w-2xl bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden transition-colors duration-200">
                
                <form :action="formAction" method="POST">
                    @csrf
                    <template x-if="isEdit">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <!-- Header Form Modal -->
                    <div class="px-6 py-4.5 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/80 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-bold text-base">
                                <i class="fa-solid" :class="isEdit ? 'fa-pen-to-square' : 'fa-plus'"></i>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-base" x-text="isEdit ? 'Edit {{ $tableInfo['title'] }}' : 'Tambah {{ $tableInfo['title'] }} Baru'"></h3>
                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Dukungan penuh URL gambar langsung dan link ImgBB (ibb.co).</p>
                            </div>
                        </div>
                        <button type="button" @click="modalFormOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 p-1.5">
                            <i class="fa-solid fa-xmark text-xl"></i>
                        </button>
                    </div>

                    <!-- Body Dynamic Form Fields -->
                    <div class="p-6 max-h-[70vh] overflow-y-auto space-y-4.5 custom-scrollbar text-sm">
                        
                        <!-- 1. ALUMNI FORM -->
                        @if($table === 'alumni')
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4.5">
                                <div class="sm:col-span-2">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Nama Lengkap *</label>
                                    <input type="text" name="nama_lengkap" x-model="formData.nama_lengkap" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">NISN</label>
                                    <input type="text" name="nisn" x-model="formData.nisn" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Jenis Kelamin</label>
                                    <select name="jenis_kelamin" x-model="formData.jenis_kelamin" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tahun Angkatan</label>
                                    <select name="angkatan_id" x-model="formData.angkatan_id" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['angkatan'] as $ang)
                                            <option value="{{ $ang->id }}">{{ $ang->nama_angkatan }} ({{ $ang->tahun_angkatan }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Kelas</label>
                                    <select name="kelas_id" x-model="formData.kelas_id" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['kelas'] as $k)
                                            <option value="{{ $k->id }}">{{ $k->nama_kelas }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Telepon / WhatsApp</label>
                                    <input type="text" name="telepon" x-model="formData.telepon" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Pekerjaan Saat Ini</label>
                                    <input type="text" name="pekerjaan_saat_ini" x-model="formData.pekerjaan_saat_ini" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Alamat Lengkap</label>
                                    <textarea name="alamat" x-model="formData.alamat" rows="2" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">URL Foto Profil (ImgBB / Direct Link)</label>
                                    <input type="text" 
                                           name="foto_profil" 
                                           x-model="formData.foto_profil" 
                                           @input="onImageInputChange($event.target.value)"
                                           placeholder="Contoh: https://ibb.co/238QSMxg atau https://..." 
                                           class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                            </div>

                        <!-- 2. ANGKATAN FORM -->
                        @elseif($table === 'angkatan')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tahun Angkatan (contoh: 2024) *</label>
                                    <input type="number" name="tahun_angkatan" x-model="formData.tahun_angkatan" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Nama / Julukan Angkatan *</label>
                                    <input type="text" name="nama_angkatan" x-model="formData.nama_angkatan" required placeholder="Angkatan 2024 (Danadyaksa)" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                            </div>

                        <!-- 3. KELAS FORM -->
                        @elseif($table === 'kelas')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tahun Angkatan *</label>
                                    <select name="angkatan_id" x-model="formData.angkatan_id" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['angkatan'] as $ang)
                                            <option value="{{ $ang->id }}">{{ $ang->nama_angkatan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Nama Kelas *</label>
                                    <input type="text" name="nama_kelas" x-model="formData.nama_kelas" required placeholder="XII RPL 1" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                            </div>

                        <!-- 4. USERS FORM -->
                        @elseif($table === 'users')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Username *</label>
                                    <input type="text" name="username" x-model="formData.username" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Email *</label>
                                    <input type="email" name="email" x-model="formData.email" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Password <span x-show="isEdit" class="text-slate-400 text-xs font-normal">(Kosongkan jika tidak ingin ganti)</span></label>
                                    <input type="password" name="password" :required="!isEdit" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Role Akses *</label>
                                    <select name="role" x-model="formData.role" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        <option value="user">User</option>
                                        <option value="moderator">Moderator</option>
                                        <option value="admin">Admin</option>
                                    </select>
                                </div>
                            </div>

                        <!-- 5. ALBUMS FORM -->
                        @elseif($table === 'albums')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Nama Album *</label>
                                    <input type="text" name="nama_album" x-model="formData.nama_album" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Deskripsi Album</label>
                                    <textarea name="deskripsi" x-model="formData.deskripsi" rows="3" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Cover Image URL (Dukungan ImgBB: https://ibb.co/...)</label>
                                    <input type="text" 
                                           name="cover_image" 
                                           x-model="formData.cover_image" 
                                           @input="onImageInputChange($event.target.value)"
                                           placeholder="Contoh: https://ibb.co/238QSMxg atau https://images.unsplash..." 
                                           class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                            </div>

                        <!-- 6. GALLERIES FORM -->
                        @elseif($table === 'galleries')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Album Foto *</label>
                                    <select name="album_id" x-model="formData.album_id" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['albums'] as $alb)
                                            <option value="{{ $alb->id }}">{{ $alb->nama_album }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">File URL Gambar (ImgBB / URL Langsung) *</label>
                                    <input type="text" 
                                           name="file_url" 
                                           x-model="formData.file_url" 
                                           @input="onImageInputChange($event.target.value)"
                                           required 
                                           placeholder="Contoh: https://ibb.co/238QSMxg" 
                                           class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Caption Foto</label>
                                    <textarea name="caption" x-model="formData.caption" rows="2" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                            </div>

                        <!-- 7. ARTIKELS FORM -->
                        @elseif($table === 'artikels')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Judul Artikel *</label>
                                    <input type="text" name="judul" x-model="formData.judul" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Konten Artikel</label>
                                    <textarea name="konten" x-model="formData.konten" rows="5" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4.5">
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Gambar Utama URL</label>
                                        <input type="text" 
                                               name="gambar_utama" 
                                               x-model="formData.gambar_utama" 
                                               @input="onImageInputChange($event.target.value)"
                                               placeholder="https://..." 
                                               class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Status Publikasi</label>
                                        <select name="status" x-model="formData.status" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                            <option value="published">Published</option>
                                            <option value="draft">Draft</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                        <!-- 8. EVENTS FORM -->
                        @elseif($table === 'events')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Nama Event / Acara *</label>
                                    <input type="text" name="nama_event" x-model="formData.nama_event" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Deskripsi Kegiatan</label>
                                    <textarea name="deskripsi" x-model="formData.deskripsi" rows="3" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4.5">
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tanggal Mulai *</label>
                                        <input type="datetime-local" name="tanggal_mulai" x-model="formData.tanggal_mulai" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tanggal Selesai</label>
                                        <input type="datetime-local" name="tanggal_selesai" x-model="formData.tanggal_selesai" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Lokasi Kegiatan</label>
                                    <input type="text" name="lokasi" x-model="formData.lokasi" placeholder="Auditorium / Gedung..." class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Banner Image URL</label>
                                    <input type="text" 
                                           name="banner_image" 
                                           x-model="formData.banner_image" 
                                           @input="onImageInputChange($event.target.value)"
                                           placeholder="Contoh: https://ibb.co/238QSMxg atau https://..." 
                                           class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                            </div>

                        <!-- 9. PENGURUS ALUMNI FORM -->
                        @elseif($table === 'pengurus_alumni')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Alumni *</label>
                                    <select name="alumni_id" x-model="formData.alumni_id" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['alumni'] as $alm)
                                            <option value="{{ $alm->id }}">{{ $alm->nama_lengkap }} ({{ $alm->angkatan->nama_angkatan ?? '' }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Jabatan *</label>
                                    <input type="text" name="jabatan" x-model="formData.jabatan" required placeholder="Ketua Umum / Sekretaris..." class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4.5">
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Periode Mulai *</label>
                                        <input type="date" name="periode_mulai" x-model="formData.periode_mulai" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Periode Selesai</label>
                                        <input type="date" name="periode_selesai" x-model="formData.periode_selesai" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                    </div>
                                </div>
                            </div>

                        <!-- 10. PRESTASI ALUMNI FORM -->
                        @elseif($table === 'prestasi_alumni')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Alumni *</label>
                                    <select name="alumni_id" x-model="formData.alumni_id" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['alumni'] as $alm)
                                            <option value="{{ $alm->id }}">{{ $alm->nama_lengkap }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Nama Prestasi & Penghargaan *</label>
                                    <input type="text" name="nama_prestasi" x-model="formData.nama_prestasi" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4.5">
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tingkat Prestasi</label>
                                        <select name="tingkat" x-model="formData.tingkat" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                            <option value="Sekolah">Sekolah</option>
                                            <option value="Kabupaten/Kota">Kabupaten/Kota</option>
                                            <option value="Provinsi">Provinsi</option>
                                            <option value="Nasional">Nasional</option>
                                            <option value="Internasional">Internasional</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Tahun Perolehan</label>
                                        <input type="number" name="tahun_perolehan" x-model="formData.tahun_perolehan" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Deskripsi Prestasi</label>
                                    <textarea name="deskripsi" x-model="formData.deskripsi" rows="2" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                            </div>

                        <!-- 11. TESTIMONIES FORM -->
                        @elseif($table === 'testimonies')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Alumni *</label>
                                    <select name="alumni_id" x-model="formData.alumni_id" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        @foreach($relational['alumni'] as $alm)
                                            <option value="{{ $alm->id }}">{{ $alm->nama_lengkap }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Pesan Testimoni *</label>
                                    <textarea name="pesan" x-model="formData.pesan" rows="4" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Status Moderasi</label>
                                    <select name="status" x-model="formData.status" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                        <option value="approved">Approved</option>
                                        <option value="pending">Pending</option>
                                    </select>
                                </div>
                            </div>

                        <!-- 12. CONTENTS FORM -->
                        @elseif($table === 'contents')
                            <div class="space-y-4.5">
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Key Identifier (contoh: hero_section) *</label>
                                    <input type="text" name="key_identifier" x-model="formData.key_identifier" :readonly="isEdit" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Judul Konten *</label>
                                    <input type="text" name="judul" x-model="formData.judul" required class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1.5 text-sm">Isi Teks</label>
                                    <textarea name="isi" x-model="formData.isi" rows="4" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 font-medium"></textarea>
                                </div>
                            </div>
                        @endif

                        <!-- LIVE IMAGE PREVIEW BOX (Displays for tables with images) -->
                        @if(in_array($table, ['alumni', 'albums', 'galleries', 'artikels', 'events']))
                            <div x-show="imagePreviewUrl" class="p-4 rounded-2xl bg-slate-100/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                        <i class="fa-regular fa-image text-indigo-500 text-base"></i> Live Preview Gambar:
                                    </span>
                                    <template x-if="isImgBbDetected">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950/80 border border-indigo-200 dark:border-indigo-800 text-indigo-600 dark:text-indigo-300 text-xs font-bold">
                                            <i class="fa-solid fa-bolt text-amber-500"></i> Link ImgBB Terdeteksi & Otomatis Dikonversi
                                        </span>
                                    </template>
                                </div>
                                <div class="flex items-center gap-4">
                                    <img :src="imagePreviewUrl" 
                                         onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=300&auto=format&fit=crop&q=80'"
                                         class="w-24 h-16 rounded-xl object-cover ring-1 ring-black/10 shadow-sm flex-shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs sm:text-sm font-mono text-slate-500 dark:text-slate-400 truncate" x-text="imagePreviewUrl"></p>
                                        <p class="text-xs text-emerald-600 dark:text-emerald-400 font-bold mt-1 flex items-center gap-1">
                                            <i class="fa-solid fa-check"></i> Siap ditampilkan di sistem
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                    </div>

                    <!-- Footer Form Modal -->
                    <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 flex items-center justify-end gap-3">
                        <button type="button" @click="modalFormOpen = false" class="px-5 py-2.5 bg-slate-200 dark:bg-slate-700 hover:bg-slate-300 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl text-sm font-bold transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold transition-colors shadow-md shadow-indigo-600/20">
                            <span x-text="isEdit ? 'Simpan Perubahan' : 'Tambah Data'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: KONFIRMASI HAPUS DATA -->
    <div x-cloak x-show="modalDeleteOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div x-show="modalDeleteOpen" 
             x-transition:enter="transition ease-out duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="modalDeleteOpen = false" 
             class="fixed inset-0 bg-slate-950/70"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div x-show="modalDeleteOpen" 
                 x-transition:enter="transition ease-out duration-300 transform" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 class="relative w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 p-6 sm:p-7 text-center space-y-4.5">
                
                <div class="w-16 h-16 rounded-2xl bg-rose-100 dark:bg-rose-950 text-rose-600 dark:text-rose-400 flex items-center justify-center text-3xl mx-auto shadow-inner">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>

                <div>
                    <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-lg">Konfirmasi Hapus Data</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                        Apakah Anda yakin ingin menghapus data <strong class="text-slate-800 dark:text-slate-200" x-text="deleteTargetName"></strong>? Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <form :action="deleteAction" method="POST" class="flex items-center justify-center gap-3 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="modalDeleteOpen = false" class="px-5 py-3 bg-slate-200 dark:bg-slate-700 hover:bg-slate-300 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl text-sm font-bold transition-colors w-1/2">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-sm font-bold transition-colors shadow-md shadow-rose-600/20 w-1/2">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: DETAIL RECORD JSON -->
    <div x-cloak x-show="modalDetailOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div x-show="modalDetailOpen" 
             x-transition:enter="transition ease-out duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="modalDetailOpen = false" 
             class="fixed inset-0 bg-slate-950/70"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div x-show="modalDetailOpen" 
                 x-transition:enter="transition ease-out duration-300 transform" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 class="relative w-full max-w-2xl bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden transition-colors duration-200">
                
                <div class="px-6 py-4.5 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/80 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-bold text-base">
                            <i class="fa-solid fa-database"></i>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-slate-800 dark:text-slate-100 text-base">Detail Data Lengkap</h3>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">{{ $tableInfo['title'] }}</p>
                        </div>
                    </div>
                    <button @click="modalDetailOpen = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 p-1.5">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <div class="p-6 max-h-[70vh] overflow-y-auto space-y-4 custom-scrollbar">
                    <template x-if="selectedRecord">
                        <div class="space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <template x-for="(value, key) in selectedRecord" :key="key">
                                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-100 dark:border-slate-700/60" x-show="typeof value !== 'object'">
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500" x-text="key"></p>
                                        <p class="text-sm sm:text-base font-semibold text-slate-800 dark:text-slate-200 mt-1 break-words leading-relaxed" x-text="value ?? '-'"></p>
                                    </div>
                                </template>
                            </div>

                            <div class="mt-4 pt-3.5 border-t border-slate-100 dark:border-slate-800">
                                <p class="text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center gap-2">
                                    <i class="fa-solid fa-code text-indigo-500"></i> Raw JSON Output:
                                </p>
                                <pre class="p-4 bg-slate-950 text-emerald-400 rounded-xl text-xs font-mono overflow-x-auto border border-slate-800" x-text="JSON.stringify(selectedRecord, null, 2)"></pre>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 flex justify-end">
                    <button @click="modalDetailOpen = false" class="px-5 py-2.5 bg-slate-200 dark:bg-slate-700 hover:bg-slate-300 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-xl text-sm font-bold transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
