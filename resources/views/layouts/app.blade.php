<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Jom Jaga Johor — Tourism Complaints & Vandalism Reporting')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="flex flex-col min-h-screen text-slate-800 antialiased font-sans">

    <!-- Top Ribbon: Johor Tourism Year 2026 -->
    <div class="bg-gradient-to-r from-johor-blue via-johor-dark to-johor-red text-white text-xs font-semibold py-1.5 px-4 text-center tracking-wide flex items-center justify-center space-x-2">
        <span class="bg-amber-400 text-slate-900 text-[10px] uppercase font-extrabold px-2 py-0.5 rounded-full shadow-sm">{{ __('jjj.portal.official_badge') }}</span>
        <span>✨ {{ __('jjj.portal.ribbon') }}</span>
    </div>

    <!-- Main Navigation Bar -->
    <nav x-data="{ mobileMenuOpen: false }" class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                
                <!-- Brand / Logo -->
                <div class="flex items-center space-x-3">
                    <a href="{{ route('home') }}" class="flex items-center space-x-3 group">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-johor-blue to-johor-red flex items-center justify-center text-white shadow-md group-hover:scale-105 transition transform">
                            <i class="fa-solid fa-landmark-flag text-xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center space-x-1.5">
                                <span class="text-xl font-extrabold tracking-tight text-johor-blue">JOM JAGA</span>
                                <span class="text-xl font-extrabold tracking-tight text-johor-red">JOHOR</span>
                            </div>
                            <p class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">{{ __('jjj.portal.brand_subtitle') }}</p>
                        </div>
                    </a>
                </div>

                <!-- Desktop Nav Links -->
                <div class="hidden md:flex items-center space-x-6 text-sm font-semibold">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-johor-blue font-bold' : 'text-slate-600 hover:text-johor-blue' }} transition">
                        <i class="fa-solid fa-house mr-1 text-slate-400"></i> {{ __('jjj.nav.home') }}
                    </a>
                    <a href="{{ route('attractions.index') }}" class="{{ request()->routeIs('attractions.*') ? 'text-johor-blue font-bold' : 'text-slate-600 hover:text-johor-blue' }} transition">
                        <i class="fa-solid fa-map-location-dot mr-1 text-slate-400"></i> {{ __('jjj.nav.attractions') }}
                    </a>
                    <a href="{{ route('complaints.track') }}" class="{{ request()->routeIs('complaints.track') ? 'text-johor-blue font-bold' : 'text-slate-600 hover:text-johor-blue' }} transition">
                        <i class="fa-solid fa-magnifying-glass-location mr-1 text-slate-400"></i> {{ __('jjj.nav.track_case') }}
                    </a>

                    @auth
                        <a href="{{ route('complaints.index') }}" class="{{ request()->routeIs('complaints.index') ? 'text-johor-blue font-bold' : 'text-slate-600 hover:text-johor-blue' }} transition">
                            <i class="fa-solid fa-clock-rotate-left mr-1 text-slate-400"></i> {{ __('jjj.nav.my_reports') }}
                        </a>
                    @endauth
                </div>

                <!-- Right Actions: Language, Notification & Auth -->
                <div class="hidden md:flex items-center space-x-3">
                    @include('partials.locale-switcher')
                    @auth
                        <!-- Notification Dropdown -->
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                            @php
                                $unreadCount = Auth::user()->notifications()->where('is_read', false)->count();
                                $recentNotifications = Auth::user()->notifications()->latest('created_at')->take(4)->get();
                            @endphp
                            <button @click="open = !open" type="button" class="relative p-2.5 text-slate-500 hover:text-johor-blue hover:bg-slate-100 rounded-full transition focus:outline-none">
                                <i class="fa-regular fa-bell text-lg"></i>
                                @if($unreadCount > 0)
                                    <span class="absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-johor-red text-[10px] font-bold text-white ring-2 ring-white animate-pulse">
                                        {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                    </span>
                                @endif
                            </button>

                            <!-- Dropdown Menu -->
                            <div x-show="open" x-transition.origin.top.right class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-100 py-2 z-50 overflow-hidden" style="display: none;">
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                                    <div class="flex items-center space-x-2">
                                        <i class="fa-solid fa-bell text-johor-blue"></i>
                                        <span class="font-bold text-sm text-slate-800">{{ __('jjj.nav.notifications') }}</span>
                                        @if($unreadCount > 0)
                                            <span class="bg-red-100 text-red-700 text-xs font-semibold px-2 py-0.5 rounded-full">{{ $unreadCount }}</span>
                                        @endif
                                    </div>
                                    @if($unreadCount > 0)
                                        <form action="{{ route('notifications.read_all') }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="text-xs text-johor-blue hover:underline font-medium">{{ __('jjj.nav.mark_all_read') }}</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                                    @forelse($recentNotifications as $notif)
                                        <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="w-full text-left p-3 hover:bg-slate-50 transition flex space-x-3 items-start {{ !$notif->is_read ? 'bg-blue-50/60' : '' }}">
                                                <div class="w-2 h-2 rounded-full mt-2 {{ !$notif->is_read ? 'bg-johor-red' : 'bg-transparent' }}"></div>
                                                <div class="flex-1">
                                                    <p class="text-xs text-slate-700 font-medium leading-relaxed">{{ $notif->message }}</p>
                                                    <span class="text-[10px] text-slate-400 mt-1 block">{{ $notif->created_at->diffForHumans() }}</span>
                                                </div>
                                            </button>
                                        </form>
                                    @empty
                                        <div class="p-6 text-center text-xs text-slate-400">
                                            <i class="fa-regular fa-bell-slash text-2xl mb-2 text-slate-300"></i>
                                            <p>{{ __('jjj.nav.no_notifications') }}</p>
                                        </div>
                                    @endforelse
                                </div>
                                <div class="p-2 border-t border-slate-100 bg-slate-50 text-center">
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-johor-blue hover:text-johor-dark">{{ __('jjj.nav.view_all_notifications') }} &rarr;</a>
                                </div>
                            </div>
                        </div>

                        <!-- User Profile Dropdown -->
                        <div class="relative" x-data="{ userOpen: false }" @click.outside="userOpen = false">
                            <button @click="userOpen = !userOpen" class="flex items-center space-x-2.5 p-1.5 pl-3 rounded-full hover:bg-slate-100 border border-slate-200 transition focus:outline-none">
                                <span class="text-xs font-bold text-slate-700 max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-johor-blue to-sky-600 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </div>
                            </button>

                            <div x-show="userOpen" x-transition.origin.top.right class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50" style="display: none;">
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <p class="text-xs font-semibold text-slate-500">{{ __('jjj.nav.signed_in_as') }}</p>
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ Auth::user()->email }}</p>
                                    <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ Auth::user()->isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                                        {{ Auth::user()->isAdmin() ? __('jjj.nav.role_admin') : __('jjj.nav.role_user') }}
                                    </span>
                                </div>

                                @if(Auth::user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-2.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 transition">
                                        <i class="fa-solid fa-gauge-high mr-2"></i> {{ __('jjj.nav.admin_dashboard') }}
                                    </a>
                                @endif

                                <a href="{{ route('complaints.index') }}" class="flex items-center px-4 py-2.5 text-xs text-slate-700 hover:bg-slate-50 transition">
                                    <i class="fa-solid fa-list-check mr-2 text-slate-400"></i> {{ __('jjj.nav.my_complaints') }}
                                </a>
                                <a href="{{ route('profile') }}" class="flex items-center px-4 py-2.5 text-xs text-slate-700 hover:bg-slate-50 transition">
                                    <i class="fa-solid fa-user-gear mr-2 text-slate-400"></i> {{ __('jjj.nav.profile_settings') }}
                                </a>
                                <div class="border-t border-slate-100 my-1"></div>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center px-4 py-2 text-xs font-medium text-red-600 hover:bg-red-50 transition">
                                        <i class="fa-solid fa-arrow-right-from-bracket mr-2"></i> {{ __('jjj.nav.logout') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Report Button -->
                        <a href="{{ route('complaints.create') }}" class="inline-flex items-center space-x-2 bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-md hover:shadow-lg transition transform hover:-translate-y-0.5">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>{{ __('jjj.nav.report_issue') }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-johor-blue transition">
                            {{ __('jjj.nav.login') }}
                        </a>
                        <a href="{{ route('register') }}" class="text-sm font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 px-4 py-2 rounded-xl transition">
                            {{ __('jjj.nav.register') }}
                        </a>
                        <a href="{{ route('complaints.create') }}" class="inline-flex items-center space-x-2 bg-gradient-to-r from-johor-blue to-johor-dark hover:from-johor-dark hover:to-slate-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-md hover:shadow-lg transition transform hover:-translate-y-0.5">
                            <i class="fa-solid fa-circle-plus"></i>
                            <span>{{ __('jjj.nav.submit_report') }}</span>
                        </a>
                    @endauth
                </div>

                <!-- Mobile Menu Button -->
                <div class="flex md:hidden items-center space-x-2">
                    @include('partials.locale-switcher')
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button" class="p-2 text-slate-600 hover:text-johor-blue rounded-lg">
                        <i class="fa-solid fa-bars text-xl" x-show="!mobileMenuOpen"></i>
                        <i class="fa-solid fa-xmark text-xl" x-show="mobileMenuOpen" style="display: none;"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Dropdown -->
        <div x-show="mobileMenuOpen" class="md:hidden border-t border-slate-200 bg-white px-4 pt-3 pb-5 space-y-3" style="display: none;">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('jjj.nav.home') }}</a>
            <a href="{{ route('attractions.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('jjj.nav.attractions') }}</a>
            <a href="{{ route('complaints.track') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('jjj.nav.track_case') }}</a>
            @auth
                <a href="{{ route('complaints.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('jjj.nav.my_reports') }}</a>
                <a href="{{ route('notifications.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-50">{{ __('jjj.nav.notifications') }}</a>
                <a href="{{ route('complaints.create') }}" class="block w-full text-center bg-johor-red text-white py-2.5 rounded-xl font-bold text-sm shadow">{{ __('jjj.nav.report_issue') }}</a>
                <form action="{{ route('logout') }}" method="POST" class="pt-2">
                    @csrf
                    <button type="submit" class="block w-full text-left px-3 py-2 text-sm text-red-600 font-semibold">{{ __('jjj.nav.logout') }}</button>
                </form>
            @else
                <a href="{{ route('complaints.create') }}" class="block w-full text-center bg-johor-red text-white py-2.5 rounded-xl font-bold text-sm shadow">{{ __('jjj.nav.submit_report') }}</a>
                <div class="grid grid-cols-2 gap-2 pt-2">
                    <a href="{{ route('login') }}" class="text-center py-2 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700">{{ __('jjj.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="text-center py-2 bg-johor-blue text-white rounded-xl text-sm font-semibold">{{ __('jjj.nav.register') }}</a>
                </div>
            @endauth
        </div>
    </nav>

    <!-- Global Flash Alerts -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-start space-x-3 text-emerald-800 shadow-sm">
                <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 text-lg"></i>
                <div class="flex-1 text-sm font-medium">{{ session('success') }}</div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
            </div>
        @endif

        @if(session('info'))
            <div x-data="{ show: true }" x-show="show" class="mb-4 bg-sky-50 border border-sky-200 rounded-2xl p-4 flex items-start space-x-3 text-sky-800 shadow-sm">
                <i class="fa-solid fa-circle-info text-sky-600 mt-0.5 text-lg"></i>
                <div class="flex-1 text-sm font-medium">{{ session('info') }}</div>
                <button @click="show = false" class="text-sky-500 hover:text-sky-700"><i class="fa-solid fa-xmark"></i></button>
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

    <!-- Main Content Area -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 text-sm mt-16 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
                <div class="space-y-3 md:col-span-1">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-johor-blue to-johor-red flex items-center justify-center text-white">
                            <i class="fa-solid fa-landmark text-sm"></i>
                        </div>
                        <span class="text-lg font-bold text-white tracking-tight">JJJ Apps</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        {{ __('jjj.footer.desc') }}
                    </p>
                    <p class="text-[11px] text-amber-400 font-semibold">
                        <i class="fa-solid fa-shield-halved mr-1"></i> {{ __('jjj.footer.jurisdiction') }}
                    </p>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-3">{{ __('jjj.footer.quick_links') }}</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ route('home') }}" class="hover:text-white transition">{{ __('jjj.footer.link_home') }}</a></li>
                        <li><a href="{{ route('attractions.index') }}" class="hover:text-white transition">{{ __('jjj.footer.link_attractions') }}</a></li>
                        <li><a href="{{ route('complaints.create') }}" class="hover:text-white transition">{{ __('jjj.footer.link_lodge') }}</a></li>
                        <li><a href="{{ route('complaints.track') }}" class="hover:text-white transition">{{ __('jjj.footer.link_track') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-3">{{ __('jjj.footer.districts_title') }}</h4>
                    <ul class="grid grid-cols-2 gap-1 text-[11px]">
                        <li>• Johor Bahru</li>
                        <li>• Batu Pahat</li>
                        <li>• Kluang</li>
                        <li>• Kota Tinggi</li>
                        <li>• Kulai</li>
                        <li>• Mersing</li>
                        <li>• Muar</li>
                        <li>• Pontian</li>
                        <li>• Segamat</li>
                        <li>• Tangkak</li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-3">{{ __('jjj.footer.contact_title') }}</h4>
                    <div class="space-y-2 text-xs">
                        <p><i class="fa-solid fa-phone mr-2 text-amber-400"></i> Tourism Johor: <span class="text-slate-200">07-223 4935</span></p>
                        <p><i class="fa-solid fa-envelope mr-2 text-amber-400"></i> <span class="text-slate-200">aduan@johortourism.gov.my</span></p>
                        <p><i class="fa-solid fa-clock mr-2 text-amber-400"></i> {{ __('jjj.footer.operating') }} <span class="text-slate-200">{{ __('jjj.footer.operating_hours') }}</span></p>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-800 pt-6 flex flex-col md:flex-row justify-between items-center text-xs text-slate-500">
                <p>&copy; {{ date('Y') }} {{ __('jjj.portal.all_rights') }}</p>
                <p class="mt-2 md:mt-0">{{ __('jjj.portal.motto') }}</p>
            </div>
        </div>
    </footer>

    @include('partials.chatbot-widget')

    @stack('scripts')
</body>
</html>
