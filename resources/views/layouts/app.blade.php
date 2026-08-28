<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Alumni Portal') - Database Explorer & Dashboard</title>
    
    <!-- Anti-FOUC Script for Instant Theme & Font Size Initialization -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('theme');
                const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (savedTheme === 'dark' || (!savedTheme && systemDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }

                const savedLargeFont = localStorage.getItem('largeFont');
                if (savedLargeFont === 'true') {
                    document.documentElement.classList.add('font-size-large');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    
    <!-- Styles / Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #0f172a;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #475569;
            border-radius: 9999px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }
        .highlight-match {
            background-color: rgba(245, 158, 11, 0.25);
            color: #d97706;
            font-weight: 700;
            border-radius: 2px;
            padding: 0 2px;
        }
        .dark .highlight-match {
            background-color: rgba(245, 158, 11, 0.35);
            color: #fbbf24;
        }
    </style>
</head>
<body class="h-full bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 antialiased flex flex-col transition-colors duration-200" 
      x-data="{ 
          mobileSidebarOpen: false,
          searchModalOpen: false,
          searchQuery: '',
          searchResults: [],
          searchTotal: 0,
          searchLoading: false,
          activeCategory: 'all',
          selectedIndex: 0,
          flatResults: [],
          isDark: document.documentElement.classList.contains('dark'),
          isLargeFont: localStorage.getItem('largeFont') === 'true',
          
          toggleTheme() {
              this.isDark = !this.isDark;
              if (this.isDark) {
                  document.documentElement.classList.add('dark');
                  localStorage.setItem('theme', 'dark');
              } else {
                  document.documentElement.classList.remove('dark');
                  localStorage.setItem('theme', 'light');
              }
          },

          toggleFontSize() {
              this.isLargeFont = !this.isLargeFont;
              if (this.isLargeFont) {
                  document.documentElement.classList.add('font-size-large');
                  localStorage.setItem('largeFont', 'true');
              } else {
                  document.documentElement.classList.remove('font-size-large');
                  localStorage.setItem('largeFont', 'false');
              }
          },

          openSearch() {
              this.searchModalOpen = true;
              this.selectedIndex = 0;
              this.$nextTick(() => {
                  if (this.$refs.globalSearchInput) {
                      this.$refs.globalSearchInput.focus();
                  }
              });
          },

          closeSearch() {
              this.searchModalOpen = false;
          },

          async performLiveSearch() {
              const q = this.searchQuery.trim();
              if (!q || q.length < 1) {
                  this.searchResults = [];
                  this.searchTotal = 0;
                  this.flatResults = [];
                  this.searchLoading = false;
                  return;
              }

              this.searchLoading = true;
              try {
                  const res = await fetch('/live-search?q=' + encodeURIComponent(q));
                  const data = await res.json();
                  if (this.searchQuery.trim() === q) {
                      this.searchResults = data.results || [];
                      this.searchTotal = data.total || 0;
                      this.updateFlatResults();
                      this.selectedIndex = 0;
                  }
              } catch (err) {
                  console.error('Error live search:', err);
              } finally {
                  this.searchLoading = false;
              }
          },

          updateFlatResults() {
              const flat = [];
              this.getFilteredResults().forEach(cat => {
                  cat.items.forEach(item => {
                      flat.push({ ...item, category: cat.category, color: cat.color, icon: cat.icon });
                  });
              });
              this.flatResults = flat;
          },

          getFilteredResults() {
              if (this.activeCategory === 'all') {
                  return this.searchResults;
              }
              return this.searchResults.filter(cat => cat.table === this.activeCategory);
          },

          handleKeydown(e) {
              if (!this.searchModalOpen) {
                  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                      e.preventDefault();
                      this.openSearch();
                  } else if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                      e.preventDefault();
                      this.openSearch();
                  }
                  return;
              }

              if (e.key === 'Escape') {
                  this.closeSearch();
              } else if (e.key === 'ArrowDown') {
                  e.preventDefault();
                  if (this.flatResults.length > 0) {
                      this.selectedIndex = (this.selectedIndex + 1) % this.flatResults.length;
                      this.scrollToSelected();
                  }
              } else if (e.key === 'ArrowUp') {
                  e.preventDefault();
                  if (this.flatResults.length > 0) {
                      this.selectedIndex = (this.selectedIndex - 1 + this.flatResults.length) % this.flatResults.length;
                      this.scrollToSelected();
                  }
              } else if (e.key === 'Enter') {
                  if (this.flatResults.length > 0 && this.flatResults[this.selectedIndex]) {
                      e.preventDefault();
                      window.location.href = this.flatResults[this.selectedIndex].url;
                  }
              }
          },

          scrollToSelected() {
              this.$nextTick(() => {
                  const el = document.getElementById('search-item-' + this.selectedIndex);
                  if (el) {
                      el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                  }
              });
          }
      }"
      @keydown.window="handleKeydown($event)">

    @php
        $dbConnected = false;
        $dbName = config('database.connections.mysql.database', 'db_alumni');
        try {
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            $dbConnected = true;
        } catch (\Throwable $e) {
            $dbConnected = false;
        }
    @endphp

    <div class="flex h-screen overflow-hidden">
        <!-- SIDEBAR FOR DESKTOP -->
        <aside class="hidden lg:flex lg:flex-col lg:w-80 bg-slate-900 dark:bg-slate-950 text-slate-200 border-r border-slate-800 dark:border-slate-800/80 shadow-xl z-20">
            <!-- Brand Logo -->
            <div class="h-18 flex items-center justify-between px-6 border-b border-slate-800/80 bg-slate-950/40">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3.5 group">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-cyan-400 flex items-center justify-center text-white shadow-lg shadow-indigo-500/25 group-hover:scale-105 transition-transform duration-200">
                        <i class="fa-solid fa-graduation-cap text-xl"></i>
                    </div>
                    <div>
                        <h1 class="font-extrabold text-lg text-white tracking-tight leading-tight">AlumniHub</h1>
                        <p class="text-xs text-indigo-300 font-semibold">Portal Database Alumni</p>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto px-4 py-5 space-y-6 custom-scrollbar">
                
                <!-- Main Category -->
                <div>
                    <div class="px-3 mb-2 text-xs font-bold uppercase tracking-wider text-slate-400">
                        Overview
                    </div>
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center justify-between px-3.5 py-3 rounded-xl font-semibold text-sm transition-all duration-150 {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <div class="flex items-center gap-3.5">
                            <i class="fa-solid fa-chart-pie w-6 text-center text-base {{ request()->routeIs('dashboard') ? 'text-white' : 'text-indigo-400' }}"></i>
                            <span class="text-sm sm:text-base">Dashboard Utama</span>
                        </div>
                    </a>
                </div>

                <!-- Master Data Tables Category -->
                <div>
                    <div class="px-3 mb-2 text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                        <span>Master Database</span>
                        <span class="text-xs text-slate-400 font-bold bg-slate-800 px-2 py-0.5 rounded">12 Tabel</span>
                    </div>

                    <div class="space-y-1">
                        @php
                            $sidebarItems = [
                                ['key' => 'alumni', 'title' => 'Data Alumni', 'icon' => 'fa-user-graduate', 'color' => 'text-blue-400'],
                                ['key' => 'angkatan', 'title' => 'Tahun Angkatan', 'icon' => 'fa-graduation-cap', 'color' => 'text-amber-400'],
                                ['key' => 'kelas', 'title' => 'Daftar Kelas', 'icon' => 'fa-chalkboard-user', 'color' => 'text-emerald-400'],
                                ['key' => 'users', 'title' => 'Users / Akun', 'icon' => 'fa-users-gear', 'color' => 'text-purple-400'],
                                ['key' => 'pengurus_alumni', 'title' => 'Pengurus Alumni', 'icon' => 'fa-sitemap', 'color' => 'text-rose-400'],
                                ['key' => 'prestasi_alumni', 'title' => 'Prestasi Alumni', 'icon' => 'fa-trophy', 'color' => 'text-yellow-400'],
                                ['key' => 'artikels', 'title' => 'Artikel & Berita', 'icon' => 'fa-newspaper', 'color' => 'text-cyan-400'],
                                ['key' => 'events', 'title' => 'Event & Acara', 'icon' => 'fa-calendar-days', 'color' => 'text-orange-400'],
                                ['key' => 'albums', 'title' => 'Album Foto', 'icon' => 'fa-images', 'color' => 'text-pink-400'],
                                ['key' => 'galleries', 'title' => 'Galeri Foto', 'icon' => 'fa-camera-retro', 'color' => 'text-indigo-400'],
                                ['key' => 'testimonies', 'title' => 'Testimoni Alumni', 'icon' => 'fa-comment-dots', 'color' => 'text-teal-400'],
                                ['key' => 'contents', 'title' => 'Konten Halaman', 'icon' => 'fa-file-lines', 'color' => 'text-sky-400'],
                            ];
                        @endphp

                        @foreach($sidebarItems as $item)
                            @php
                                $isActive = request()->is('table/' . $item['key']);
                                $count = $counts[$item['key']] ?? 0;
                            @endphp
                            <a href="{{ route('table.show', $item['key']) }}" 
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium text-sm transition-all duration-150 group {{ $isActive ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30 font-bold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <div class="flex items-center gap-3.5 truncate">
                                    <i class="fa-solid {{ $item['icon'] }} w-6 text-center text-base {{ $isActive ? 'text-white' : $item['color'] }} group-hover:scale-110 transition-transform"></i>
                                    <span class="truncate text-sm sm:text-base">{{ $item['title'] }}</span>
                                </div>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-md transition-colors {{ $isActive ? 'bg-indigo-800 text-white' : 'bg-slate-800 text-slate-300 group-hover:bg-slate-700 group-hover:text-white' }}">
                                    {{ $count }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>

            </div>

            <!-- Desktop Sidebar Bottom Profile & Logout -->
            <div class="p-4 border-t border-slate-800/80 bg-slate-950/60">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <img src="{{ Auth::user()->profile_photo_url ?? 'https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff' }}" 
                             onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->username ?? 'User') }}&background=6366f1&color=fff'"
                             alt="Avatar" class="w-10 h-10 rounded-xl ring-1 ring-slate-700 object-cover flex-shrink-0">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-white truncate leading-snug">{{ Auth::user()->display_name ?? 'Admin Alumni' }}</p>
                            <p class="text-xs text-slate-400 truncate capitalize">{{ Auth::user()->role ?? 'Administrator' }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar (Logout)" class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-400 hover:text-white flex items-center justify-center transition-colors shadow-sm">
                            <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- MOBILE SIDEBAR DRAWER -->
        <div x-cloak x-show="mobileSidebarOpen" class="fixed inset-0 z-50 lg:hidden flex" role="dialog" aria-modal="true">
            <div x-show="mobileSidebarOpen" 
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="transition-opacity ease-linear duration-300" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 @click="mobileSidebarOpen = false" 
                 class="fixed inset-0 bg-slate-950/70"></div>

            <div x-show="mobileSidebarOpen" 
                 x-transition:enter="transition ease-in-out duration-300 transform" 
                 x-transition:enter-start="-translate-x-full" 
                 x-transition:enter-end="translate-x-0" 
                 x-transition:leave="transition ease-in-out duration-300 transform" 
                 x-transition:leave-start="translate-x-0" 
                 x-transition:leave-end="-translate-x-full" 
                 class="relative flex-1 flex flex-col max-w-xs w-full bg-slate-900 text-slate-200">
                
                <div class="h-18 flex items-center justify-between px-6 border-b border-slate-800 bg-slate-950">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-white text-lg">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <span class="font-extrabold text-base text-white">AlumniHub</span>
                    </div>
                    <button @click="mobileSidebarOpen = false" class="text-slate-400 hover:text-white p-2">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-4 py-4 space-y-4 custom-scrollbar">
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center justify-between px-3 py-3 rounded-xl font-bold text-base {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-chart-pie text-lg"></i>
                            <span>Dashboard Utama</span>
                        </div>
                    </a>

                    <div class="space-y-1">
                        @foreach($sidebarItems as $item)
                            <a href="{{ route('table.show', $item['key']) }}" 
                               @click="mobileSidebarOpen = false" 
                               class="flex items-center justify-between px-3 py-2.5 rounded-xl text-base font-medium {{ request()->is('table/' . $item['key']) ? 'bg-indigo-600 text-white font-bold' : 'text-slate-300 hover:bg-slate-800' }}">
                                <div class="flex items-center gap-3 truncate">
                                    <i class="fa-solid {{ $item['icon'] }} w-6 text-center text-lg"></i>
                                    <span>{{ $item['title'] }}</span>
                                </div>
                                <span class="text-xs bg-slate-800 px-2.5 py-1 rounded font-bold">{{ $counts[$item['key']] ?? 0 }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Mobile Drawer Bottom Profile & Logout -->
                <div class="p-4 border-t border-slate-800 bg-slate-950">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <img src="{{ Auth::user()->profile_photo_url ?? 'https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff' }}" 
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->username ?? 'User') }}&background=6366f1&color=fff'"
                                 alt="Avatar" class="w-10 h-10 rounded-xl ring-1 ring-slate-700 object-cover flex-shrink-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-white truncate">{{ Auth::user()->display_name ?? 'Admin Alumni' }}</p>
                                <p class="text-xs text-slate-400 truncate capitalize">{{ Auth::user()->role ?? 'Administrator' }}</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" title="Keluar (Logout)" class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-400 hover:text-white flex items-center justify-center transition-colors">
                                <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- MAIN WRAPPER -->
        <div class="flex-1 flex flex-col overflow-hidden bg-slate-100/70 dark:bg-slate-950 transition-colors duration-200">
            
            <!-- TOP NAVBAR -->
            <header class="h-18 bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-8 flex items-center justify-between z-10 shadow-sm transition-colors duration-200">
                
                <!-- Left: Mobile Toggle & Breadcrumb -->
                <div class="flex items-center gap-4">
                    <button @click="mobileSidebarOpen = true" class="lg:hidden text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white p-2.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800">
                        <i class="fa-solid fa-bars-staggered text-xl"></i>
                    </button>

                    <div class="flex items-center gap-2.5 text-sm sm:text-base text-slate-500 dark:text-slate-400">
                        <a href="{{ route('dashboard') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-semibold flex items-center gap-2">
                            <i class="fa-solid fa-house text-sm"></i>
                            <span>Home</span>
                        </a>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400 dark:text-slate-600"></i>
                        <span class="font-extrabold text-slate-800 dark:text-slate-100">@yield('page_title', 'Dashboard')</span>
                    </div>
                </div>

                <!-- Center: Global Quick Live Search Bar (Only on Dashboard) -->
                @if(request()->routeIs('dashboard'))
                    <div class="hidden md:flex items-center flex-1 max-w-lg mx-6">
                        <button @click="openSearch()" 
                                type="button"
                                class="w-full flex items-center justify-between px-4 py-2.5 bg-slate-100 dark:bg-slate-800/80 hover:bg-slate-200/80 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl text-sm font-medium border border-slate-200/80 dark:border-slate-700/80 transition-all duration-200 shadow-inner group">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 dark:text-slate-500 group-hover:text-indigo-500 text-base transition-colors"></i>
                                <span class="truncate">Live search database (alumni, event, album...)...</span>
                            </div>
                            <kbd class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 text-xs font-mono font-bold bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 rounded-lg border border-slate-200 dark:border-slate-700 shadow-sm">
                                <span class="text-xs">⌘</span>K
                            </kbd>
                        </button>
                    </div>
                @endif

                <!-- Right Header Actions -->
                <div class="flex items-center gap-3 sm:gap-4">
                    
                    <!-- FONT SIZE TOGGLE (A- / A+ for accessibility) -->
                    <button @click="toggleFontSize()" 
                            type="button"
                            :title="isLargeFont ? 'Ubah ke Ukuran Teks Standar' : 'Perbesar Ukuran Teks (Ramah Lansia)'"
                            class="relative h-10 w-10 sm:w-auto sm:px-3 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-slate-700 hover:text-indigo-600 dark:hover:text-indigo-400 flex items-center justify-center gap-1.5 transition-all duration-200 border border-slate-200 dark:border-slate-700 shadow-sm font-bold text-sm">
                        <i class="fa-solid fa-font text-base"></i>
                        <span class="hidden sm:inline font-bold" x-text="isLargeFont ? 'Teks: Besar' : 'Teks: Normal'"></span>
                    </button>

                    <!-- Global Search Button (Always available on mobile, or on desktop when not on dashboard) -->
                    <button @click="openSearch()" 
                            title="Global Search (Ctrl+K)"
                            class="{{ request()->routeIs('dashboard') ? 'md:hidden' : 'flex' }} h-10 w-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-slate-200/80 dark:hover:bg-slate-700 items-center justify-center border border-slate-200/80 dark:border-slate-700 transition-colors">
                        <i class="fa-solid fa-magnifying-glass text-base"></i>
                    </button>

                    <!-- Dynamic Database Status Pill -->
                    @if($dbConnected)
                        <div class="hidden xl:flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/80 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 text-xs font-bold">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                            <span>Database: Connected</span>
                        </div>
                    @else
                        <div class="hidden xl:flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-rose-50 dark:bg-rose-950/50 border border-rose-200/80 dark:border-rose-800 text-rose-700 dark:text-rose-400 text-xs font-bold">
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                            <span>Database: Disconnected</span>
                        </div>
                    @endif

                    <!-- DARK / LIGHT MODE SWITCHER BUTTON -->
                    <button @click="toggleTheme()" 
                            type="button"
                            title="Beralih Tema (Dark / Light Mode)"
                            class="relative h-10 w-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-amber-400 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center transition-all duration-200 border border-slate-200 dark:border-slate-700 shadow-sm group">
                        <template x-if="isDark">
                            <i class="fa-solid fa-sun text-base group-hover:rotate-45 transition-transform"></i>
                        </template>
                        <template x-if="!isDark">
                            <i class="fa-solid fa-moon text-base text-slate-700 group-hover:-rotate-12 transition-transform"></i>
                        </template>
                    </button>

                    <!-- Refresh Button -->
                    <a href="{{ url()->current() }}" title="Refresh Halaman" class="h-10 w-10 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-slate-700 hover:text-indigo-600 dark:hover:text-indigo-400 text-slate-600 dark:text-slate-300 flex items-center justify-center transition-colors border border-slate-200/60 dark:border-slate-700">
                        <i class="fa-solid fa-rotate text-base"></i>
                    </a>

                    <!-- Admin Profile Dropdown & Logout -->
                    <div x-data="{ userMenuOpen: false }" class="relative pl-3 border-l border-slate-200 dark:border-slate-800">
                        <button @click="userMenuOpen = !userMenuOpen" 
                                type="button"
                                class="flex items-center gap-3 text-left focus:outline-none group p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <img src="{{ Auth::user()->profile_photo_url ?? 'https://ui-avatars.com/api/?name=Admin&background=6366f1&color=fff' }}" 
                                 onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->username ?? 'User') }}&background=6366f1&color=fff'"
                                 alt="Avatar" class="w-9 h-9 rounded-full ring-2 ring-indigo-500/20 object-cover">
                            <div class="hidden sm:block">
                                <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 leading-tight">
                                    {{ Auth::user()->display_name ?? 'Admin Alumni' }}
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium capitalize">
                                    {{ Auth::user()->role ?? 'Administrator' }}
                                </p>
                            </div>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-transform duration-200" :class="{ 'rotate-180': userMenuOpen }"></i>
                        </button>

                        <!-- User Profile / Logout Dropdown Menu -->
                        <div x-cloak x-show="userMenuOpen" 
                             @click.outside="userMenuOpen = false"
                             x-transition:enter="transition ease-out duration-150 transform"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100 transform"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                             class="absolute right-0 mt-2 w-56 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 z-50 p-2 text-sm">
                            
                            <div class="px-3 py-2 border-b border-slate-100 dark:border-slate-800 mb-1">
                                <p class="font-bold text-slate-900 dark:text-white truncate">
                                    {{ Auth::user()->display_name ?? 'Admin Alumni' }}
                                </p>
                                <p class="text-xs text-slate-400 truncate">
                                    {{ Auth::user()->email ?? 'admin@alumni.sch.id' }}
                                </p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                                    {{ Auth::user()->role ?? 'User' }}
                                </span>
                            </div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" 
                                        class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 font-bold transition-colors text-left text-xs sm:text-sm">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                    <span>Keluar (Logout)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- MAIN BODY CONTENT -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-8 custom-scrollbar">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- GLOBAL SPOTLIGHT LIVE SEARCH MODAL -->
    <div x-cloak x-show="searchModalOpen" 
         class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20" 
         role="dialog" 
         aria-modal="true">
        
        <!-- Backdrop -->
        <div x-show="searchModalOpen" 
             x-transition:enter="transition ease-out duration-200" 
             x-transition:enter-start="opacity-0" 
             x-transition:enter-end="opacity-100" 
             x-transition:leave="transition ease-in duration-150" 
             x-transition:leave-start="opacity-100" 
             x-transition:leave-end="opacity-0" 
             @click="closeSearch()" 
             class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm"></div>

        <!-- Search Dialog Box -->
        <div class="flex min-h-full items-start justify-center pt-8 sm:pt-12">
            <div x-show="searchModalOpen" 
                 x-transition:enter="transition ease-out duration-200 transform" 
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-4" 
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0" 
                 x-transition:leave="transition ease-in duration-150 transform" 
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0" 
                 x-transition:leave-end="opacity-0 scale-95 -translate-y-4" 
                 @click.outside="closeSearch()"
                 class="relative w-full max-w-2xl rounded-2xl bg-white dark:bg-slate-900 shadow-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden">

                <!-- Search Input Bar -->
                <div class="relative flex items-center px-4 sm:px-6 py-4.5 border-b border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900">
                    <i class="fa-solid fa-magnifying-glass text-indigo-500 text-xl mr-4"></i>
                    
                    <input type="text" 
                           x-ref="globalSearchInput"
                           x-model="searchQuery" 
                           @input.debounce.150ms="performLiveSearch()"
                           placeholder="Ketik untuk mencari (nama alumni, event, album, artikel, prestasi...)..."
                           class="w-full bg-transparent text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-base sm:text-lg focus:outline-none font-semibold">

                    <!-- Right Controls: Clear & Close / Loading Indicator -->
                    <div class="flex items-center gap-2.5 ml-2 flex-shrink-0">
                        <template x-if="searchLoading">
                            <i class="fa-solid fa-circle-notch fa-spin text-indigo-500 text-base"></i>
                        </template>

                        <button x-show="searchQuery.length > 0" 
                                @click="searchQuery = ''; performLiveSearch(); $refs.globalSearchInput.focus()" 
                                type="button" 
                                class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1">
                            <i class="fa-solid fa-circle-xmark text-base"></i>
                        </button>

                        <kbd @click="closeSearch()" class="cursor-pointer text-xs font-mono font-bold px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-700">
                            ESC
                        </kbd>
                    </div>
                </div>

                <!-- Category Filters (When Results Exist) -->
                <template x-if="searchResults.length > 0 && searchQuery.trim().length > 0">
                    <div class="flex items-center gap-2 px-4 sm:px-6 py-3 bg-slate-50/80 dark:bg-slate-950/40 border-b border-slate-100 dark:border-slate-800 overflow-x-auto text-xs sm:text-sm">
                        <button @click="activeCategory = 'all'; updateFlatResults()" 
                                :class="activeCategory === 'all' ? 'bg-indigo-600 text-white font-bold shadow-sm' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-300 dark:hover:bg-slate-700'"
                                class="px-3 py-1.5 rounded-xl transition-colors flex-shrink-0 font-bold">
                            Semua (<span x-text="searchTotal"></span>)
                        </button>
                        <template x-for="cat in searchResults" :key="cat.table">
                            <button @click="activeCategory = cat.table; updateFlatResults()" 
                                    :class="activeCategory === cat.table ? 'bg-indigo-600 text-white font-bold shadow-sm' : 'bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-300 dark:hover:bg-slate-700'"
                                    class="px-3 py-1.5 rounded-xl transition-colors flex items-center gap-2 flex-shrink-0 font-semibold">
                                <i :class="'fa-solid ' + cat.icon" class="text-xs"></i>
                                <span x-text="cat.category"></span>
                                <span class="opacity-80 text-xs font-bold" x-text="'(' + cat.items.length + ')'"></span>
                            </button>
                        </template>
                    </div>
                </template>

                <!-- Results Scroll Container -->
                <div class="max-h-[60vh] overflow-y-auto p-4 sm:p-6 custom-scrollbar space-y-5">
                    
                    <!-- STATE 1: EMPTY QUERY (Suggestions & Quick Tables) -->
                    <template x-if="!searchQuery.trim()">
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-3">
                                    Pintas Cepat Database
                                </h4>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-sm">
                                    <a href="{{ route('table.show', 'alumni') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center gap-3 group transition-colors">
                                        <i class="fa-solid fa-user-graduate text-blue-500 text-lg group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Data Alumni</p>
                                            <p class="text-xs text-slate-400">Profil & Pekerjaan</p>
                                        </div>
                                    </a>
                                    <a href="{{ route('table.show', 'events') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center gap-3 group transition-colors">
                                        <i class="fa-solid fa-calendar-days text-orange-500 text-lg group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Agenda & Event</p>
                                            <p class="text-xs text-slate-400">Jadwal Temu & Acara</p>
                                        </div>
                                    </a>
                                    <a href="{{ route('table.show', 'albums') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center gap-3 group transition-colors">
                                        <i class="fa-solid fa-images text-pink-500 text-lg group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Album Foto</p>
                                            <p class="text-xs text-slate-400">Koleksi Dokumentasi</p>
                                        </div>
                                    </a>
                                    <a href="{{ route('table.show', 'galleries') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center gap-3 group transition-colors">
                                        <i class="fa-solid fa-camera-retro text-indigo-500 text-lg group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Galeri Foto</p>
                                            <p class="text-xs text-slate-400">Semua Foto & ImgBB</p>
                                        </div>
                                    </a>
                                    <a href="{{ route('table.show', 'artikels') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center gap-3 group transition-colors">
                                        <i class="fa-solid fa-newspaper text-cyan-500 text-lg group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Artikel & Berita</p>
                                            <p class="text-xs text-slate-400">Kabar Terkini</p>
                                        </div>
                                    </a>
                                    <a href="{{ route('table.show', 'prestasi_alumni') }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50 dark:hover:bg-slate-800 border border-slate-200/60 dark:border-slate-700/60 flex items-center gap-3 group transition-colors">
                                        <i class="fa-solid fa-trophy text-yellow-500 text-lg group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-100 text-sm sm:text-base">Prestasi Alumni</p>
                                            <p class="text-xs text-slate-400">Capaian Juara</p>
                                        </div>
                                    </a>
                                </div>
                            </div>

                            <div class="p-4 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/50 text-indigo-900 dark:text-indigo-300 text-sm flex items-center gap-3.5">
                                <i class="fa-solid fa-lightbulb text-amber-500 text-xl flex-shrink-0"></i>
                                <p class="leading-relaxed">
                                    <span class="font-bold">Tips Keterbacaan:</span> Anda dapat mengetik kata kunci apa saja seperti nama alumni, tahun angkatan, judul event, atau topik berita untuk pencarian instan.
                                </p>
                            </div>
                        </div>
                    </template>

                    <!-- STATE 2: LOADING STATE -->
                    <template x-if="searchLoading && searchResults.length === 0">
                        <div class="py-14 text-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-spinner fa-spin text-4xl text-indigo-500 mb-3"></i>
                            <p class="text-sm font-bold">Mencari data di 12 tabel database...</p>
                        </div>
                    </template>

                    <!-- STATE 3: RESULTS FOUND -->
                    <template x-if="getFilteredResults().length > 0">
                        <div class="space-y-6">
                            <template x-for="(cat, cIdx) in getFilteredResults()" :key="cat.table">
                                <div>
                                    <div class="flex items-center justify-between mb-2.5">
                                        <div class="flex items-center gap-2 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            <i :class="'fa-solid ' + cat.icon" class="text-indigo-500 text-sm"></i>
                                            <span x-text="cat.category"></span>
                                        </div>
                                        <a :href="'/table/' + cat.table + '?search=' + encodeURIComponent(searchQuery)" 
                                           class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            Lihat di Tabel &rarr;
                                        </a>
                                    </div>

                                    <div class="space-y-2">
                                        <template x-for="item in cat.items" :key="item.id">
                                            @php
                                                $itemIdx = '$data.flatResults.findIndex(f => f.id === item.id && f.category === cat.category)';
                                            @endphp
                                            <a :href="item.url" 
                                               :id="'search-item-' + (flatResults.findIndex(f => f.id === item.id && f.category === cat.category))"
                                               :class="(selectedIndex === flatResults.findIndex(f => f.id === item.id && f.category === cat.category)) ? 'bg-indigo-600 text-white shadow-md' : 'bg-slate-50 dark:bg-slate-800/60 hover:bg-indigo-50/70 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200/60 dark:border-slate-700/60'"
                                               class="p-3.5 rounded-xl flex items-center justify-between gap-3.5 transition-all duration-150 group">
                                                
                                                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                                    <!-- Image Thumbnail if available -->
                                                    <template x-if="item.image">
                                                        <img :src="item.image" 
                                                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=200&auto=format&fit=crop&q=80'"
                                                             alt="" 
                                                             class="w-12 h-12 rounded-xl object-cover ring-1 ring-black/10 flex-shrink-0 shadow-sm">
                                                    </template>

                                                    <template x-if="!item.image">
                                                        <div :class="(selectedIndex === flatResults.findIndex(f => f.id === item.id && f.category === cat.category)) ? 'bg-indigo-500 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
                                                             class="w-12 h-12 rounded-xl flex items-center justify-center text-lg flex-shrink-0 shadow-inner">
                                                            <i :class="'fa-solid ' + cat.icon"></i>
                                                        </div>
                                                    </template>

                                                    <div class="min-w-0 flex-1">
                                                        <h5 class="text-sm sm:text-base font-bold truncate leading-snug" 
                                                            x-text="item.title"></h5>
                                                        <p :class="(selectedIndex === flatResults.findIndex(f => f.id === item.id && f.category === cat.category)) ? 'text-indigo-100' : 'text-slate-500 dark:text-slate-400'"
                                                           class="text-xs sm:text-sm truncate mt-0.5" 
                                                           x-text="item.subtitle"></p>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-2.5 flex-shrink-0">
                                                    <span :class="(selectedIndex === flatResults.findIndex(f => f.id === item.id && f.category === cat.category)) ? 'bg-indigo-700 text-white' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
                                                          class="text-xs font-mono px-2.5 py-1 rounded-md font-bold">
                                                        #<span x-text="item.id"></span>
                                                    </span>
                                                    <i :class="(selectedIndex === flatResults.findIndex(f => f.id === item.id && f.category === cat.category)) ? 'text-white' : 'text-slate-400 group-hover:translate-x-1 transition-transform'"
                                                       class="fa-solid fa-chevron-right text-sm"></i>
                                                </div>
                                            </a>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- STATE 4: NO RESULTS FOUND -->
                    <template x-if="searchQuery.trim().length > 0 && !searchLoading && searchResults.length === 0">
                        <div class="py-14 text-center">
                            <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center text-3xl mx-auto mb-3.5">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </div>
                            <h5 class="text-base font-bold text-slate-800 dark:text-slate-200">Tidak ada hasil ditemukan</h5>
                            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                                Kata kunci "<span class="font-bold text-indigo-500" x-text="searchQuery"></span>" tidak cocok dengan data di tabel manapun.
                            </p>
                        </div>
                    </template>

                </div>

                <!-- Modal Footer Info & Keyboard Controls -->
                <div class="px-4 sm:px-6 py-3.5 bg-slate-50 dark:bg-slate-950/60 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <div class="flex items-center gap-3.5">
                        <span class="flex items-center gap-1.5 font-semibold">
                            <kbd class="font-mono bg-white dark:bg-slate-900 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-800 text-xs font-bold">↑</kbd>
                            <kbd class="font-mono bg-white dark:bg-slate-900 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-800 text-xs font-bold">↓</kbd>
                            Pilih
                        </span>
                        <span class="flex items-center gap-1.5 font-semibold">
                            <kbd class="font-mono bg-white dark:bg-slate-900 px-2 py-0.5 rounded border border-slate-200 dark:border-slate-800 text-xs font-bold">↵</kbd>
                            Buka
                        </span>
                    </div>

                    <div>
                        <span x-show="searchTotal > 0" class="font-bold text-sm text-indigo-600 dark:text-indigo-400" x-text="searchTotal + ' data ditemukan'"></span>
                    </div>
                </div>

            </div>
        </div>
    </div>

</body>
</html>
