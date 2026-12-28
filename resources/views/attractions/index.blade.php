@extends('layouts.app')

@section('title', 'Johor Tourist Attractions Directory — Jom Jaga Johor')

@section('content')
<div class="bg-slate-900 text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold tracking-tight">{{ __('jjj.attractions.title') }}</h1>
        <p class="text-sm text-slate-300 mt-2">{{ __('jjj.attractions.subtitle') }}</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 mb-8">
        <form action="{{ route('attractions.index') }}" method="GET" class="flex flex-col md:flex-row gap-4">
            
            <!-- District Filter -->
            <div class="w-full md:w-64">
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('jjj.attractions.filter_district') }}</label>
                <select name="district" onchange="this.form.submit()" class="w-full text-xs font-semibold px-3 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                    <option value="">{{ __('jjj.attractions.all_districts') }}</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}" {{ request('district') == $district->id ? 'selected' : '' }}>
                            {{ $district->district_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Keyword Search -->
            <div class="flex-1">
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('jjj.attractions.search_label') }}</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </div>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('jjj.attractions.search_placeholder') }}"
                        class="w-full pl-9 pr-3 py-2.5 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex items-end space-x-2">
                <button type="submit" class="bg-johor-blue hover:bg-johor-dark text-white font-bold text-xs px-5 py-2.5 rounded-xl transition">
                    {{ __('jjj.common.filter') }}
                </button>
                @if(request()->hasAny(['district', 'search']))
                    <a href="{{ route('attractions.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs px-3 py-2.5 rounded-xl transition">
                        {{ __('jjj.common.reset') }}
                    </a>
                @endif
            </div>

        </form>
    </div>

    <!-- Attractions Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @forelse($attractions as $attraction)
            <div class="bg-white rounded-3xl overflow-hidden border border-slate-200 shadow-sm hover:shadow-xl transition group flex flex-col justify-between">
                <div>
                    <div class="h-52 overflow-hidden relative bg-slate-200">
                        <img src="{{ $attraction->image_url ?? 'https://images.unsplash.com/photo-1596422846543-75c6fc197f07?auto=format&fit=crop&w=800&q=80' }}"
                            alt="{{ \App\Support\JjjLocalizer::attractionName($attraction->attraction_name) }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <span class="absolute top-3 left-3 bg-slate-900/85 backdrop-blur text-white text-[11px] font-bold px-3 py-1 rounded-full shadow">
                            <i class="fa-solid fa-map-pin text-amber-400 mr-1"></i> {{ \App\Support\JjjLocalizer::district($attraction->district->district_name) }}
                        </span>
                        @if($attraction->complaints_count ?? $attraction->complaints->count() > 0)
                            <span class="absolute top-3 right-3 bg-amber-500/90 backdrop-blur text-slate-900 text-[10px] font-extrabold px-2.5 py-1 rounded-full shadow">
                                <i class="fa-solid fa-shield-virus mr-1"></i> {{ $attraction->complaints->count() }} {{ __('jjj.attractions.attraction_recent_reports_suffix') }}
                            </span>
                        @endif
                    </div>

                    <div class="p-6">
                        <h3 class="font-extrabold text-base text-slate-900 group-hover:text-johor-blue transition">
                            {{ \App\Support\JjjLocalizer::attractionName($attraction->attraction_name) }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-2 line-clamp-3 leading-relaxed">
                            {{ \App\Support\JjjLocalizer::attractionDesc($attraction->attraction_name, $attraction->description) }}
                        </p>
                        <p class="text-[11px] text-slate-400 mt-4 flex items-center">
                            <i class="fa-solid fa-location-dot text-rose-500 mr-1.5 flex-shrink-0"></i>
                            <span class="truncate">{{ $attraction->location }}</span>
                        </p>
                    </div>
                </div>

                <div class="p-6 pt-0 border-t border-slate-100 flex items-center justify-between mt-3">
                    <a href="{{ route('attractions.show', $attraction) }}" class="text-xs font-bold text-slate-600 hover:text-johor-blue flex items-center space-x-1">
                        <span>{{ __('jjj.attractions.attraction_info') }}</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                    <a href="{{ route('complaints.create', ['attraction_id' => $attraction->id]) }}" class="inline-flex items-center space-x-1.5 bg-rose-50 hover:bg-rose-100 text-johor-red text-xs font-bold px-3 py-1.5 rounded-xl transition">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>{{ __('jjj.nav.report_issue') }}</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-3 bg-white rounded-3xl p-12 text-center border border-slate-200">
                <i class="fa-solid fa-compass text-4xl text-slate-300 mb-3"></i>
                <h3 class="text-base font-bold text-slate-700">{{ __('jjj.attractions.empty_title') }}</h3>
                <p class="text-xs text-slate-400 mt-1">{{ __('jjj.attractions.empty_desc') }}</p>
                <a href="{{ route('attractions.index') }}" class="inline-block mt-4 text-xs font-bold text-johor-blue hover:underline">{{ __('jjj.attractions.clear_filters') }}</a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-8">
        {{ $attractions->links() }}
    </div>

</div>
@endsection
