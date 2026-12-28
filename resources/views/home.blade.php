@extends('layouts.app')

@section('title', 'Jom Jaga Johor — Tourism Complaints & Historical Vandalism Reporting')

@section('content')
<!-- Hero Section -->
<div class="relative bg-gradient-to-br from-johor-dark via-johor-blue to-slate-900 text-white overflow-hidden py-16 md:py-24">
    <!-- Background patterns -->
    <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:16px_16px]"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <div class="inline-flex items-center space-x-2 bg-white/10 backdrop-blur-md border border-white/20 px-3.5 py-1.5 rounded-full text-xs font-semibold text-amber-300">
                    <i class="fa-solid fa-gem"></i>
                    <span>{{ __('jjj.home.initiative') }}</span>
                </div>
                
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight">
                    {{ __('jjj.home.hero_title_1') }} <br class="hidden sm:inline">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-rose-300 to-amber-100">{{ __('jjj.home.hero_title_2') }}</span>
                </h1>

                <p class="text-base sm:text-lg text-slate-300 max-w-2xl font-normal leading-relaxed">
                    {{ __('jjj.home.hero_desc') }}
                </p>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3 pt-2">
                    <a href="{{ route('complaints.create') }}" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2.5 bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold px-6 py-3.5 rounded-2xl shadow-xl hover:shadow-2xl transition transform hover:-translate-y-0.5 text-sm">
                        <i class="fa-solid fa-camera text-base"></i>
                        <span>{{ __('jjj.home.cta_lodge') }}</span>
                    </a>
                    <a href="{{ route('attractions.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 bg-white/10 hover:bg-white/20 text-white border border-white/20 font-bold px-6 py-3.5 rounded-2xl backdrop-blur transition text-sm">
                        <i class="fa-solid fa-map-marked-alt text-base"></i>
                        <span>{{ __('jjj.home.cta_explore') }}</span>
                    </a>
                </div>

                <!-- Instant Track Reference Search Bar -->
                <div class="pt-6 border-t border-white/10">
                    <form action="{{ route('complaints.track') }}" method="GET" class="max-w-md mx-auto lg:mx-0">
                        <label class="block text-xs font-semibold text-slate-300 mb-2">{{ __('jjj.home.track_prompt') }}</label>
                        <div class="flex bg-white/10 backdrop-blur-md rounded-2xl p-1.5 border border-white/20 shadow-inner">
                            <div class="pl-3 flex items-center pointer-events-none text-slate-300">
                                <i class="fa-solid fa-receipt text-sm"></i>
                            </div>
                            <input type="text" name="reference" placeholder="e.g. CMP-2026-0001" required
                                class="bg-transparent border-none text-white placeholder-slate-400 text-xs sm:text-sm px-3 py-2 focus:outline-none flex-1 font-mono uppercase">
                            <button type="submit" class="bg-amber-400 hover:bg-amber-500 text-slate-900 font-extrabold text-xs px-4 py-2 rounded-xl transition">
                                {{ __('jjj.home.track_btn') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Stats & Visual Card -->
            <div class="lg:col-span-5">
                <div class="bg-white/10 backdrop-blur-xl border border-white/20 rounded-3xl p-6 shadow-2xl text-white">
                    <div class="flex items-center justify-between border-b border-white/10 pb-4 mb-6">
                        <div>
                            <h3 class="text-sm font-bold">{{ __('jjj.home.watch_title') }}</h3>
                            <p class="text-[11px] text-slate-300">{{ __('jjj.home.watch_sub') }}</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping mr-1.5"></span> {{ __('jjj.home.live') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
                            <p class="text-xs text-slate-300 font-medium">{{ __('jjj.home.total_cases') }}</p>
                            <p class="text-3xl font-extrabold text-amber-300 mt-1">{{ number_format($stats['total_complaints']) }}</p>
                            <span class="text-[10px] text-slate-400">{{ __('jjj.home.total_cases_sub') }}</span>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
                            <p class="text-xs text-slate-300 font-medium">{{ __('jjj.home.resolved_cases') }}</p>
                            <p class="text-3xl font-extrabold text-emerald-400 mt-1">{{ number_format($stats['resolved_complaints']) }}</p>
                            <span class="text-[10px] text-emerald-300">{{ __('jjj.home.resolved_cases_sub') }}</span>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
                            <p class="text-xs text-slate-300 font-medium">{{ __('jjj.home.monitored_sites') }}</p>
                            <p class="text-3xl font-extrabold text-sky-300 mt-1">{{ number_format($stats['attractions_count']) }}</p>
                            <span class="text-[10px] text-slate-400">{{ __('jjj.home.monitored_sites_sub') }}</span>
                        </div>
                        <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
                            <p class="text-xs text-slate-300 font-medium">{{ __('jjj.home.active_enforcements') }}</p>
                            <p class="text-3xl font-extrabold text-rose-300 mt-1">{{ number_format($stats['in_progress']) }}</p>
                            <span class="text-[10px] text-slate-400">{{ __('jjj.home.active_enforcements_sub') }}</span>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-slate-300">
                        <span><i class="fa-solid fa-clock text-amber-400 mr-1"></i> {{ __('jjj.home.avg_response') }} <strong class="text-white">{{ __('jjj.home.avg_response_val') }}</strong></span>
                        <a href="{{ route('complaints.create') }}" class="text-amber-300 hover:underline font-bold">{{ __('jjj.home.report_now') }} &rarr;</a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- How It Works Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="text-center max-w-3xl mx-auto mb-12">
        <h2 class="text-xs font-extrabold text-johor-blue uppercase tracking-widest">{{ __('jjj.home.how_eyebrow') }}</h2>
        <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">{{ __('jjj.home.how_title') }}</p>
        <p class="text-sm text-slate-500 mt-2">{{ __('jjj.home.how_sub') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm hover:shadow-md transition text-center group">
            <div class="w-16 h-16 rounded-2xl bg-blue-50 text-johor-blue flex items-center justify-center mx-auto text-2xl group-hover:scale-110 transition">
                <i class="fa-solid fa-camera-retro"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mt-5">{{ __('jjj.home.step1_title') }}</h3>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                {{ __('jjj.home.step1_desc') }}
            </p>
        </div>

        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm hover:shadow-md transition text-center group">
            <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto text-2xl group-hover:scale-110 transition">
                <i class="fa-solid fa-arrows-split-up-and-left"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mt-5">{{ __('jjj.home.step2_title') }}</h3>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                {{ __('jjj.home.step2_desc') }}
            </p>
        </div>

        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm hover:shadow-md transition text-center group">
            <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto text-2xl group-hover:scale-110 transition">
                <i class="fa-solid fa-square-check"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mt-5">{{ __('jjj.home.step3_title') }}</h3>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                {{ __('jjj.home.step3_desc') }}
            </p>
        </div>
    </div>
</div>

<!-- Featured Attractions Preview -->
<div class="bg-slate-100/70 py-16 border-y border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10">
            <div>
                <h2 class="text-xs font-extrabold text-johor-red uppercase tracking-widest">{{ __('jjj.home.featured_eyebrow') }}</h2>
                <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">{{ __('jjj.home.featured_title') }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ __('jjj.home.featured_sub') }}</p>
            </div>
            <a href="{{ route('attractions.index') }}" class="mt-4 md:mt-0 text-xs font-bold text-johor-blue hover:text-johor-dark flex items-center space-x-1">
                <span>{{ __('jjj.home.view_all_attractions', ['count' => $stats['attractions_count']]) }}</span>
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($featuredAttractions as $attraction)
                <div class="bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-sm hover:shadow-xl transition group flex flex-col justify-between">
                    <div>
                        <div class="h-48 overflow-hidden relative bg-slate-200">
                            <img src="{{ $attraction->image_url ?? 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80' }}"
                                alt="{{ \App\Support\JjjLocalizer::attractionName($attraction->attraction_name) }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <span class="absolute top-3 left-3 bg-slate-900/80 backdrop-blur-md text-white text-[11px] font-bold px-3 py-1 rounded-full shadow">
                                <i class="fa-solid fa-location-dot text-amber-400 mr-1"></i> {{ \App\Support\JjjLocalizer::district($attraction->district->district_name) }}
                            </span>
                        </div>

                        <div class="p-6">
                            <h3 class="font-extrabold text-base text-slate-900 group-hover:text-johor-blue transition">
                                {{ \App\Support\JjjLocalizer::attractionName($attraction->attraction_name) }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                                {{ \App\Support\JjjLocalizer::attractionDesc($attraction->attraction_name, $attraction->description) }}
                            </p>
                            <p class="text-[11px] text-slate-400 mt-3 truncate">
                                <i class="fa-solid fa-map-pin mr-1 text-slate-400"></i> {{ $attraction->location }}
                            </p>
                        </div>
                    </div>

                    <div class="p-6 pt-0 border-t border-slate-100 flex items-center justify-between mt-2">
                        <a href="{{ route('attractions.show', $attraction) }}" class="text-xs font-bold text-slate-600 hover:text-johor-blue">
                            {{ __('jjj.common.details') }}
                        </a>
                        <a href="{{ route('complaints.create', ['attraction_id' => $attraction->id]) }}" class="inline-flex items-center space-x-1.5 bg-rose-50 hover:bg-rose-100 text-johor-red text-xs font-bold px-3 py-1.5 rounded-xl transition">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>{{ __('jjj.nav.report_issue') }}</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</div>

<!-- Call to Action Banner -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="bg-gradient-to-r from-johor-blue to-johor-red rounded-3xl p-8 md:p-12 text-white shadow-2xl relative overflow-hidden flex flex-col md:flex-row items-center justify-between gap-8">
        <div class="space-y-3 text-center md:text-left z-10">
            <span class="text-xs font-extrabold uppercase tracking-widest text-amber-300">{{ __('jjj.home.initiative') }}</span>
            <h3 class="text-2xl sm:text-4xl font-extrabold tracking-tight">{{ __('jjj.home.cta_banner_title') }}</h3>
            <p class="text-sm text-slate-100 max-w-xl">{{ __('jjj.home.cta_banner_desc') }}</p>
        </div>
        <div class="z-10">
            <a href="{{ route('complaints.create') }}" class="inline-flex items-center space-x-2 bg-white text-slate-900 hover:bg-amber-300 font-extrabold text-sm px-8 py-4 rounded-2xl shadow-xl transition transform hover:scale-105">
                <i class="fa-solid fa-plus-circle text-johor-red"></i>
                <span>{{ __('jjj.home.cta_banner_btn') }}</span>
            </a>
        </div>
    </div>
</div>
@endsection
