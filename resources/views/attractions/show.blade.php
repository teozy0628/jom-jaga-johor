@extends('layouts.app')

@section('title', $attraction->attraction_name . ' — Johor Attractions')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center space-x-2 text-xs font-semibold text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-johor-blue">{{ __('jjj.nav.home') }}</a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
        <a href="{{ route('attractions.index') }}" class="hover:text-johor-blue">{{ __('jjj.nav.attractions_dir') }}</a>
        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
        <span class="text-slate-800">{{ \App\Support\JjjLocalizer::district($attraction->district->district_name) }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Main Attraction Info -->
        <div class="lg:col-span-8 space-y-6">
            <div class="bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-sm">
                <div class="h-80 sm:h-96 w-full relative bg-slate-900">
                    <img src="{{ $attraction->image_url ?? 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=1200&q=80' }}"
                        alt="{{ $attraction->attraction_name }}"
                        class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/30 to-transparent"></div>
                    <div class="absolute bottom-6 left-6 right-6 text-white">
                        <span class="bg-amber-400 text-slate-950 text-xs font-extrabold px-3 py-1 rounded-full uppercase tracking-wider">
                            {{ \App\Support\JjjLocalizer::district($attraction->district->district_name) }}
                        </span>
                        <h1 class="text-2xl sm:text-4xl font-extrabold mt-2 leading-tight">{{ \App\Support\JjjLocalizer::attractionName($attraction->attraction_name) }}</h1>
                        <p class="text-xs sm:text-sm text-slate-200 mt-1 flex items-center">
                            <i class="fa-solid fa-location-dot text-rose-400 mr-2"></i>
                            {{ $attraction->location }}
                        </p>
                    </div>
                </div>

                <div class="p-8 space-y-6">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-johor-blue mb-2">{{ __('jjj.attractions.historical_bg') }}</h2>
                        <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-line">
                            {{ \App\Support\JjjLocalizer::attractionDesc($attraction->attraction_name, $attraction->description) }}
                        </p>
                    </div>

                    <!-- Action Banner -->
                    <div class="bg-gradient-to-r from-rose-50 to-amber-50 border border-rose-200 rounded-2xl p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ __('jjj.attractions.spot_cta_title') }}</h3>
                            <p class="text-xs text-slate-600 mt-0.5">{{ __('jjj.attractions.spot_cta_desc') }}</p>
                        </div>
                        <a href="{{ route('complaints.create', ['attraction_id' => $attraction->id]) }}" class="inline-flex items-center space-x-2 bg-johor-red hover:bg-red-700 text-white font-bold text-xs px-5 py-3 rounded-xl shadow-md transition transform hover:-translate-y-0.5 flex-shrink-0">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>{{ __('jjj.attractions.report_here') }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Complaints for this Attraction -->
            @if($attraction->complaints->isNotEmpty())
                <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 mb-4 flex items-center justify-between">
                        <span>{{ __('jjj.attractions.recent_reports') }}</span>
                        <span class="text-xs font-normal text-slate-400">{{ $attraction->complaints->count() }}</span>
                    </h3>
                    <div class="space-y-3">
                        @foreach($attraction->complaints as $cmp)
                            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
                                <div class="space-y-1">
                                    <div class="flex items-center space-x-2">
                                        <span class="font-mono text-xs font-bold text-slate-800">{{ $cmp->complaint_no }}</span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $cmp->status_badge['bg'] }}">
                                            {{ $cmp->status_badge['label'] }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 line-clamp-1">{{ $cmp->description }}</p>
                                </div>
                                <a href="{{ route('complaints.track', ['reference' => $cmp->complaint_no]) }}" class="text-xs text-johor-blue font-bold hover:underline ml-4 flex-shrink-0">
                                    {{ __('jjj.attractions.track_arrow') }} &rarr;
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar Authorities -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-1 flex items-center">
                    <i class="fa-solid fa-building-columns text-johor-blue mr-2"></i>
                    {{ __('jjj.attractions.governing_authorities') }}
                </h3>
                <p class="text-xs text-slate-500 mb-4">{{ __('jjj.attractions.governing_desc') }}</p>

                <div class="space-y-4">
                    @forelse($attraction->district->authorities as $authority)
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                            <h4 class="text-xs font-bold text-slate-800">{{ $authority->authority_name }}</h4>
                            <div class="mt-2 text-xs text-slate-600 whitespace-pre-line leading-relaxed">
                                {{ \App\Support\JjjLocalizer::contactInfo($authority->contact_info) }}
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Tourism Johor State Operations Unit</p>
                    @endforelse
                </div>
            </div>

            <!-- Quick Report Widget -->
            <div class="bg-gradient-to-br from-johor-dark to-johor-blue text-white rounded-3xl p-6 shadow-md">
                <h3 class="font-extrabold text-base mb-2">{{ __('jjj.attractions.notice_title') }}</h3>
                <p class="text-xs text-slate-300 leading-relaxed mb-4">
                    {{ __('jjj.attractions.notice_desc') }}
                </p>
                <a href="{{ route('complaints.create', ['attraction_id' => $attraction->id]) }}" class="block w-full text-center bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs py-3 rounded-xl transition shadow">
                    {{ __('jjj.attractions.lodge_for_site') }}
                </a>
            </div>
        </div>

    </div>
</div>
@endsection
