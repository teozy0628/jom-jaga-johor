<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Portal — Tourism Complaint Management System')</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        johor: {
                            blue: '#002B7F',
                            red: '#DA291C',
                            dark: '#001A4E',
                            gold: '#F59E0B',
                        }
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>

    <!-- Chart.js 4 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    @stack('styles')
</head>
<body class="flex h-full antialiased font-sans text-slate-800" x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" class="fixed inset-0 z-40 bg-slate-900/60 lg:hidden" @click="sidebarOpen = false" style="display: none;"></div>

    <!-- Sidebar Navigation -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-white flex flex-col transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0 shadow-2xl">
        
        <!-- Brand Header -->
        <div class="h-20 flex items-center px-6 bg-slate-950 border-b border-slate-800 space-x-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-johor-blue to-johor-red flex items-center justify-center text-white font-extrabold shadow">
                <i class="fa-solid fa-shield-halved text-lg"></i>
            </div>
            <div>
                <span class="font-extrabold text-sm tracking-tight text-white block">JJJ ADMIN</span>
                <span class="text-[10px] text-amber-400 font-semibold tracking-wider uppercase">Tourism Year 2026</span>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            <div class="text-[10px] font-extrabold uppercase text-slate-500 px-3 pb-2 tracking-wider">
                Operations & Analytics
            </div>

            <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-johor-blue text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                <span>Analytics Dashboard</span>
            </a>

            <a href="{{ route('admin.complaints.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.complaints.*') ? 'bg-johor-blue text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <i class="fa-solid fa-list-check w-5 text-center"></i>
                <span>Complaints Intake</span>
            </a>

            <div class="text-[10px] font-extrabold uppercase text-slate-500 px-3 pt-6 pb-2 tracking-wider">
                Jurisdiction & Directory
            </div>

            <a href="{{ route('admin.attractions.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.attractions.*') ? 'bg-johor-blue text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <i class="fa-solid fa-monument w-5 text-center"></i>
                <span>Tourist Attractions</span>
            </a>

            <a href="{{ route('admin.authorities.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.authorities.*') ? 'bg-johor-blue text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <i class="fa-solid fa-building-columns w-5 text-center"></i>
                <span>Local Councils (PBT)</span>
            </a>

            <a href="{{ route('admin.categories.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.categories.*') ? 'bg-johor-blue text-white shadow-md' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <i class="fa-solid fa-tags w-5 text-center"></i>
                <span>Issue Categories</span>
            </a>

            <div class="text-[10px] font-extrabold uppercase text-slate-500 px-3 pt-6 pb-2 tracking-wider">
                Portal Switching
            </div>

            <a href="{{ route('home') }}" target="_blank" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-xs font-bold text-slate-400 hover:text-amber-400 hover:bg-slate-800/60 transition">
                <i class="fa-solid fa-arrow-up-right-from-square w-5 text-center"></i>
                <span>View Public Portal</span>
            </a>
        </nav>

        <!-- Officer Profile in Footer -->
        <div class="p-4 bg-slate-950 border-t border-slate-800 flex items-center justify-between">
            <div class="flex items-center space-x-2.5 overflow-hidden">
                <div class="w-8 h-8 rounded-full bg-johor-red text-white flex items-center justify-center font-bold text-xs flex-shrink-0">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="truncate">
                    <p class="text-xs font-bold text-white truncate">{{ Auth::user()->name }}</p>
                    <p class="text-[10px] text-slate-400 uppercase tracking-wider">Officer</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-slate-400 hover:text-red-400 p-1.5 transition" title="Logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </button>
            </form>
        </div>

    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        <!-- Top Administrative Navbar -->
        <header class="bg-white border-b border-slate-200 h-20 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-30 shadow-sm">
            <div class="flex items-center space-x-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 text-slate-600 hover:text-johor-blue rounded-lg">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div class="hidden sm:block">
                    <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Johor Tourism Enforcement Command</h2>
                    <p class="text-[11px] text-slate-400 font-medium">State Vandalism & Historical Complaints Monitoring System</p>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                <a href="{{ route('admin.complaints.export.csv') }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-sm transition">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>Export CSV</span>
                </a>

                <div class="h-6 w-px bg-slate-200"></div>

                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-bold text-slate-600">Database Live</span>
                </div>
            </div>
        </header>

        <!-- Flash Message Alerts -->
        <div class="px-4 sm:px-8 pt-4">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" class="mb-4 bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-start space-x-3 text-emerald-800 shadow-sm">
                    <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 text-lg"></i>
                    <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
                    <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" class="mb-4 bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start space-x-3 text-red-800 shadow-sm">
                    <i class="fa-solid fa-triangle-exclamation text-red-600 mt-0.5 text-lg"></i>
                    <div class="flex-1 text-sm font-medium">{{ session('error') }}</div>
                    <button @click="show = false" class="text-red-500 hover:text-red-700"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endif
        </div>

        <!-- Content -->
        <main class="flex-1 p-4 sm:p-8">
            @yield('content')
        </main>

    </div>

    @stack('scripts')
</body>
</html>
