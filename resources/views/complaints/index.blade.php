@extends('layouts.app')

@section('title', 'My Submitted Complaints — Jom Jaga Johor')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 mb-8 gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-johor-blue">{{ __('jjj.complaints.portal_tag') }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.complaints.my_title') }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('jjj.complaints.my_sub') }}</p>
        </div>
        <a href="{{ route('complaints.create') }}" class="inline-flex items-center space-x-2 bg-johor-red hover:bg-red-700 text-white font-bold text-xs px-5 py-3 rounded-xl shadow transition self-start sm:self-auto">
            <i class="fa-solid fa-plus-circle"></i>
            <span>{{ __('jjj.complaints.submit_new') }}</span>
        </a>
    </div>

    <!-- User KPI Metrics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
        <a href="{{ route('complaints.index') }}" class="bg-white rounded-2xl p-4 border {{ !request('status') ? 'border-johor-blue ring-2 ring-johor-blue/20' : 'border-slate-200' }} shadow-sm hover:shadow transition">
            <span class="text-[11px] font-bold text-slate-500 uppercase">{{ __('jjj.complaints.all_reports') }}</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $userStats['total'] }}</p>
        </a>
        <a href="{{ route('complaints.index', ['status' => 'Pending']) }}" class="bg-amber-50/60 rounded-2xl p-4 border {{ request('status') === 'Pending' ? 'border-amber-400 ring-2 ring-amber-300' : 'border-amber-200/70' }} shadow-sm hover:shadow transition">
            <span class="text-[11px] font-bold text-amber-700 uppercase">{{ __('jjj.statuses.Pending') }}</span>
            <p class="text-2xl font-extrabold text-amber-800 mt-1">{{ $userStats['pending'] }}</p>
        </a>
        <a href="{{ route('complaints.index', ['status' => 'Under Review']) }}" class="bg-sky-50/60 rounded-2xl p-4 border {{ request('status') === 'Under Review' ? 'border-sky-400 ring-2 ring-sky-300' : 'border-sky-200/70' }} shadow-sm hover:shadow transition">
            <span class="text-[11px] font-bold text-sky-700 uppercase">{{ __('jjj.statuses.Under Review') }}</span>
            <p class="text-2xl font-extrabold text-sky-800 mt-1">{{ $userStats['under_review'] }}</p>
        </a>
        <a href="{{ route('complaints.index', ['status' => 'In Progress']) }}" class="bg-indigo-50/60 rounded-2xl p-4 border {{ request('status') === 'In Progress' ? 'border-indigo-400 ring-2 ring-indigo-300' : 'border-indigo-200/70' }} shadow-sm hover:shadow transition">
            <span class="text-[11px] font-bold text-indigo-700 uppercase">{{ __('jjj.statuses.In Progress') }}</span>
            <p class="text-2xl font-extrabold text-indigo-800 mt-1">{{ $userStats['in_progress'] }}</p>
        </a>
        <a href="{{ route('complaints.index', ['status' => 'Resolved']) }}" class="bg-emerald-50/60 rounded-2xl p-4 border {{ request('status') === 'Resolved' ? 'border-emerald-400 ring-2 ring-emerald-300' : 'border-emerald-200/70' }} shadow-sm hover:shadow transition">
            <span class="text-[11px] font-bold text-emerald-700 uppercase">{{ __('jjj.statuses.Resolved') }}</span>
            <p class="text-2xl font-extrabold text-emerald-800 mt-1">{{ $userStats['resolved'] }}</p>
        </a>
    </div>

    <!-- Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 mb-6">
        <form action="{{ route('complaints.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Complaint No (e.g. CMP-2026-0001), landmark or keywords..."
                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="bg-johor-blue hover:bg-johor-dark text-white font-bold text-xs px-5 py-2.5 rounded-xl transition">
                    {{ __('jjj.common.search') }}
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('complaints.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs px-3 py-2.5 rounded-xl transition">
                        {{ __('jjj.common.reset') }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Complaints Cards Grid -->
    <div class="space-y-4">
        @forelse($complaints as $complaint)
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    
                    <div class="flex items-center space-x-3">
                        <span class="font-mono text-base font-extrabold text-slate-900 tracking-tight">
                            {{ $complaint->complaint_no }}
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $complaint->status_badge['bg'] }}">
                            <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $complaint->status_badge['dot'] }}"></span>
                            {{ $complaint->status_badge['label'] }}
                        </span>
                        <span class="text-xs text-slate-400">
                            • {{ $complaint->created_at->format('d M Y, h:i A') }}
                        </span>
                    </div>

                    <a href="{{ route('complaints.show', $complaint) }}" class="inline-flex items-center space-x-1.5 text-xs font-bold text-johor-blue hover:text-johor-dark bg-blue-50 hover:bg-blue-100 px-4 py-2 rounded-xl transition self-start md:self-auto">
                        <span>{{ __('jjj.complaints.view_timeline') }}</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 mt-4 items-center">
                    
                    <div class="md:col-span-8 space-y-2">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="bg-slate-100 text-slate-700 font-semibold px-2.5 py-0.5 rounded-md">
                                <i class="fa-solid fa-tag text-slate-400 mr-1"></i> {{ \App\Support\JjjLocalizer::category($complaint->category->category_name) }}
                            </span>
                            @if($complaint->attraction)
                                <span class="bg-rose-50 text-rose-700 font-semibold px-2.5 py-0.5 rounded-md">
                                    <i class="fa-solid fa-landmark text-rose-400 mr-1"></i> {{ \App\Support\JjjLocalizer::attractionName($complaint->attraction->attraction_name) }}
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                            {{ $complaint->description }}
                        </p>

                        <p class="text-[11px] text-slate-400 flex items-center">
                            <i class="fa-solid fa-location-dot mr-1.5 text-rose-500"></i>
                            <span>{{ $complaint->location }}</span>
                        </p>
                    </div>

                    <div class="md:col-span-4 flex items-center justify-start md:justify-end space-x-3 text-xs">
                        @if($complaint->authority)
                            <div class="text-right">
                                <span class="block text-[10px] uppercase font-bold text-slate-400">{{ __('jjj.complaints.assigned_council') }}</span>
                                <span class="font-bold text-slate-700 text-xs">{{ $complaint->authority->authority_name }}</span>
                            </div>
                        @else
                            <div class="text-right text-slate-400">
                                <span class="block text-[10px] uppercase font-bold">{{ __('jjj.complaints.assigned_council') }}</span>
                                <span class="text-xs">{{ __('jjj.complaints.pending_triage') }}</span>
                            </div>
                        @endif

                        <div class="pl-3 border-l border-slate-200 text-center">
                            <span class="block text-base font-extrabold text-slate-800">
                                <i class="fa-solid fa-image text-slate-400 mr-1"></i>{{ $complaint->evidence->count() }}
                            </span>
                            <span class="text-[10px] text-slate-400">{{ __('jjj.common.photos') }}</span>
                        </div>
                    </div>

                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl p-12 text-center border border-slate-200 shadow-sm">
                <i class="fa-solid fa-clipboard-check text-4xl text-slate-300 mb-3"></i>
                <h3 class="text-base font-bold text-slate-700">{{ __('jjj.complaints.empty_title') }}</h3>
                <p class="text-xs text-slate-400 mt-1">{{ __('jjj.complaints.empty_desc') }}</p>
                <a href="{{ route('complaints.create') }}" class="inline-block mt-4 bg-johor-red text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow hover:bg-red-700 transition">
                    {{ __('jjj.complaints.lodge_new') }}
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-8">
        {{ $complaints->links() }}
    </div>

</div>
@endsection
