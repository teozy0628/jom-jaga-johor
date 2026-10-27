@extends('layouts.app')

@section('title', 'Track Complaint Reference — Jom Jaga Johor')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Header -->
    <div class="text-center max-w-xl mx-auto mb-10">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-johor-blue to-sky-600 text-white shadow-lg mb-3">
            <i class="fa-solid fa-magnifying-glass-location text-2xl"></i>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Public Case Tracker</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Enter your unique complaint reference code (e.g. <span class="font-mono text-johor-blue font-bold">CMP-2026-0001</span>) to check live status and municipal council resolution progress.
        </p>
    </div>

    <!-- Reference Search Form Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl mb-10">
        <form action="{{ route('complaints.track') }}" method="GET" class="space-y-4">
            <div>
                <label for="reference" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Complaint Reference Number
                </label>
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-receipt text-sm"></i>
                        </div>
                        <input type="text" id="reference" name="reference" value="{{ old('reference', $complaintNo) }}" required
                            placeholder="e.g. CMP-2026-0001"
                            class="w-full pl-10 pr-3 py-3 text-sm font-mono uppercase tracking-wider rounded-xl border border-slate-300 focus:ring-2 focus:ring-johor-blue focus:border-johor-blue">
                    </div>
                    <button type="submit" class="bg-gradient-to-r from-johor-blue to-johor-dark hover:from-johor-dark hover:to-slate-900 text-white font-extrabold text-sm px-8 py-3 rounded-xl shadow-md transition transform hover:-translate-y-0.5">
                        Track Status
                    </button>
                </div>
            </div>

            <!-- Quick helper chips -->
            <div class="flex items-center space-x-2 text-xs text-slate-400 pt-1">
                <span>Try demo cases:</span>
                <a href="{{ route('complaints.track', ['reference' => 'CMP-2026-0001']) }}" class="font-mono text-johor-blue hover:underline">CMP-2026-0001</a>
                <span>•</span>
                <a href="{{ route('complaints.track', ['reference' => 'CMP-2026-0002']) }}" class="font-mono text-johor-blue hover:underline">CMP-2026-0002</a>
                <span>•</span>
                <a href="{{ route('complaints.track', ['reference' => 'CMP-2026-0004']) }}" class="font-mono text-johor-blue hover:underline">CMP-2026-0004</a>
            </div>
        </form>
    </div>

    <!-- Search Result Section -->
    @if($complaint)
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-8 animate-fadeIn">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
                <div>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Report Found</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 font-mono mt-0.5">{{ $complaint->complaint_no }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Submitted on {{ $complaint->created_at->format('d M Y, h:i A') }}</p>
                </div>

                <div>
                    <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold border {{ $complaint->status_badge['bg'] }}">
                        <span class="w-2 h-2 rounded-full mr-2 {{ $complaint->status_badge['dot'] }}"></span>
                        {{ $complaint->status_badge['label'] }}
                    </span>
                </div>
            </div>

            <!-- Stepper -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Stage Progression</h3>
                @php
                    $stages = ['Pending' => 'Received', 'Under Review' => 'Review', 'In Progress' => 'Remediation', 'Resolved' => 'Resolved'];
                    $ranks = ['Pending' => 1, 'Under Review' => 2, 'In Progress' => 3, 'Resolved' => 4];
                    $cur = $ranks[$complaint->status] ?? 1;
                @endphp
                <div class="grid grid-cols-4 gap-2 text-center text-xs">
                    @foreach($stages as $statusKey => $statusLabel)
                        @php
                            $r = $ranks[$statusKey];
                            $done = $r < $cur;
                            $active = $r === $cur;
                        @endphp
                        <div class="p-3 rounded-2xl {{ $active ? 'bg-blue-50 border border-blue-200' : 'bg-slate-50' }}">
                            <div class="w-8 h-8 rounded-full mx-auto flex items-center justify-center font-bold text-xs mb-1.5
                                {{ $done ? 'bg-emerald-500 text-white' : ($active ? 'bg-johor-blue text-white ring-2 ring-blue-100' : 'bg-slate-200 text-slate-500') }}">
                                @if($done) <i class="fa-solid fa-check"></i> @else {{ $r }} @endif
                            </div>
                            <span class="font-extrabold text-slate-800 text-[11px] block">{{ $statusLabel }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Incident Particulars -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">Category</span>
                    <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $complaint->category->category_name }}</p>
                </div>
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">Landmark / Location</span>
                    <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $complaint->attraction ? $complaint->attraction->attraction_name : $complaint->location }}</p>
                </div>
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">Assigned Council</span>
                    <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $complaint->authority ? $complaint->authority->authority_name : 'Tourism Johor Triage' }}</p>
                </div>
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">GPS Coordinates</span>
                    <p class="font-mono text-slate-800 text-xs mt-0.5">{{ $complaint->latitude }}, {{ $complaint->longitude }}</p>
                </div>
            </div>

            <!-- Audit Trail Remarks -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Resolution Log</h3>
                <div class="space-y-3">
                    @foreach($complaint->statusHistories as $item)
                        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100 text-xs space-y-1">
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="font-extrabold text-slate-900">{{ $item->status }}</span>
                                <span class="font-mono text-slate-400">{{ $item->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <p class="text-slate-600">{{ $item->remarks ?? 'Status updated by system/officer.' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    @elseif($complaintNo)
        <div class="bg-white rounded-3xl p-10 text-center border border-slate-200 shadow-sm">
            <i class="fa-solid fa-file-circle-question text-4xl text-slate-300 mb-3"></i>
            <h3 class="text-base font-bold text-slate-800">No report found for "{{ $complaintNo }}"</h3>
            <p class="text-xs text-slate-500 mt-1">Please double check your reference number or contact Tourism Johor support.</p>
        </div>
    @endif

</div>
@endsection
