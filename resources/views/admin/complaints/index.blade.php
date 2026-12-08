@extends('layouts.admin')

@section('title', 'Complaints Intake & Assignment — JJJ Admin')

@section('content')
<div class="space-y-6">

    <!-- Header & Export Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Tourism Complaints Intake & Triage</h1>
            <p class="text-xs text-slate-500 mt-0.5">Filter, assign to local municipal councils, and update enforcement progress.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.complaints.batch_triage') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center space-x-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>AI Batch Triage & Route</span>
                </button>
            </form>
            <a href="{{ route('admin.complaints.export.csv', request()->query()) }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition">
                <i class="fa-solid fa-file-csv"></i>
                <span>Export Filtered CSV</span>
            </a>
        </div>
    </div>

    <!-- Administrative Filters Card -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
        <form action="{{ route('admin.complaints.index') }}" method="GET" class="space-y-4">
            
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
                
                <!-- Search Keyword -->
                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Search Keywords</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Case no, description, citizen name..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                    </div>
                </div>

                <!-- Status Filter -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-johor-blue">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Complaint::STATUSES as $status)
                            <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                                {{ $status }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- AI Priority Filter -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">AI Priority</label>
                    <select name="priority" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-johor-blue">
                        <option value="">All Priorities</option>
                        @foreach(\App\Models\Complaint::PRIORITIES as $priority)
                            <option value="{{ $priority }}" {{ request('priority') === $priority ? 'selected' : '' }}>
                                {{ $priority }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Category Filter -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Category</label>
                    <select name="category_id" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-johor-blue">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->category_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- District Filter -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">District</label>
                    <select name="district_id" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-johor-blue">
                        <option value="">All Districts</option>
                        @foreach($districts as $district)
                            <option value="{{ $district->id }}" {{ request('district_id') == $district->id ? 'selected' : '' }}>
                                {{ $district->district_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Council Authority Filter -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Authority Council</label>
                    <select name="authority_id" class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-johor-blue">
                        <option value="">All Councils</option>
                        @foreach($authorities as $authority)
                            <option value="{{ $authority->id }}" {{ request('authority_id') == $authority->id ? 'selected' : '' }}>
                                {{ $authority->authority_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Date Range From -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Date From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                        class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>

                <!-- Date Range To -->
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Date To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                        class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                </div>

                <!-- Action Buttons -->
                <div class="sm:col-span-2 flex items-end space-x-2">
                    <button type="submit" class="bg-johor-blue hover:bg-johor-dark text-white font-bold text-xs px-5 py-2 rounded-xl transition">
                        Apply Filters
                    </button>
                    <a href="{{ route('admin.complaints.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs px-3 py-2 rounded-xl transition">
                        Reset
                    </a>
                </div>

            </div>

        </form>
    </div>

    <!-- Complaints Master Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between text-xs text-slate-500 bg-slate-50">
            <span>Showing <strong>{{ $complaints->firstItem() ?? 0 }}</strong> to <strong>{{ $complaints->lastItem() ?? 0 }}</strong> of <strong>{{ $complaints->total() }}</strong> entries</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-6">Reference No</th>
                        <th class="py-3.5 px-4">Citizen / Tourist</th>
                        <th class="py-3.5 px-4">Category</th>
                        <th class="py-3.5 px-4">AI Priority</th>
                        <th class="py-3.5 px-4">Landmark / Location</th>
                        <th class="py-3.5 px-4">Assigned Authority</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Evidence</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($complaints as $complaint)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <a href="{{ route('admin.complaints.show', $complaint) }}" class="text-johor-blue hover:underline">
                                    {{ $complaint->complaint_no }}
                                </a>
                                <span class="block text-[10px] text-slate-400 font-sans mt-0.5">{{ $complaint->created_at->format('d M Y, h:i A') }}</span>
                            </td>

                            <td class="py-4 px-4">
                                <span class="font-bold text-slate-800 block">{{ $complaint->user->name }}</span>
                                <span class="text-[11px] text-slate-400 block">{{ $complaint->user->email }}</span>
                            </td>

                            <td class="py-4 px-4 font-semibold text-slate-700">
                                {{ $complaint->category->category_name }}
                            </td>

                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $complaint->priority_badge['bg'] }}">
                                    <i class="{{ $complaint->priority_badge['icon'] }} mr-1"></i>
                                    {{ $complaint->priority_badge['label'] }}
                                </span>
                                @if($complaint->ai_confidence)
                                    <span class="block text-[10px] text-slate-400 font-mono mt-0.5">{{ $complaint->ai_confidence }}% conf.</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 max-w-xs">
                                <span class="font-bold text-slate-800 block truncate">{{ $complaint->attraction ? $complaint->attraction->attraction_name : 'General Location' }}</span>
                                <span class="text-[11px] text-slate-400 block truncate">{{ $complaint->location }}</span>
                            </td>

                            <td class="py-4 px-4">
                                @if($complaint->authority)
                                    <span class="font-bold text-slate-700 block truncate">{{ $complaint->authority->authority_name }}</span>
                                @else
                                    <span class="bg-amber-100 text-amber-800 px-2.5 py-0.5 rounded-full text-[10px] font-bold">Unassigned</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $complaint->status_badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $complaint->status_badge['dot'] }}"></span>
                                    {{ $complaint->status_badge['label'] }}
                                </span>
                            </td>

                            <td class="py-4 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs">
                                    <i class="fa-solid fa-camera mr-1 text-slate-400"></i> {{ $complaint->evidence->count() }}
                                </span>
                            </td>

                            <td class="py-4 px-6 text-right whitespace-nowrap">
                                <a href="{{ route('admin.complaints.show', $complaint) }}" class="inline-flex items-center space-x-1.5 bg-johor-blue hover:bg-johor-dark text-white font-bold px-3.5 py-1.5 rounded-xl transition text-xs shadow-sm">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    <span>Triage & Assign</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-xs text-slate-400">
                                <i class="fa-solid fa-clipboard-question text-3xl mb-2 text-slate-300"></i>
                                <p>No complaints matched your filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $complaints->links() }}
        </div>
    </div>

</div>
@endsection
