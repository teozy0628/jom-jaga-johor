@extends('layouts.app')

@section('title', 'Track Complaint Reference — Jom Jaga Johor')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    
    <!-- Header -->
    <div class="text-center max-w-xl mx-auto mb-10">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-johor-blue to-sky-600 text-white shadow-lg mb-3">
            <i class="fa-solid fa-magnifying-glass-location text-2xl"></i>
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ __('jjj.track.title') }}</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            {{ __('jjj.track.subtitle') }}
        </p>
    </div>

    <!-- Reference Search Form Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl mb-10">
        <form action="{{ route('complaints.track') }}" method="GET" class="space-y-4">
            <div>
                <label for="reference" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    {{ __('jjj.track.ref_label') }}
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
                        {{ __('jjj.track.track_btn') }}
                    </button>
                </div>
            </div>

            <!-- Quick helper chips -->
            <div class="flex items-center space-x-2 text-xs text-slate-400 pt-1">
                <span>{{ __('jjj.track.try_demo') }}</span>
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
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">{{ __('jjj.track.report_found') }}</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 font-mono mt-0.5">{{ $complaint->complaint_no }}</h2>
                    <p class="text-xs text-slate-500 mt-1">{{ $complaint->created_at->format('d M Y, h:i A') }}</p>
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
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">{{ __('jjj.track.stage_progression') }}</h3>
                @php
                    $stages = [
                        'Pending' => __('jjj.statuses.Pending'),
                        'Under Review' => __('jjj.statuses.Under Review'),
                        'In Progress' => __('jjj.statuses.In Progress'),
                        'Resolved' => __('jjj.statuses.Resolved'),
                    ];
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
                    <span class="text-slate-400 uppercase font-bold text-[10px]">{{ __('jjj.common.category') }}</span>
                    <p class="font-bold text-slate-800 text-sm mt-0.5">{{ \App\Support\JjjLocalizer::category($complaint->category->category_name) }}</p>
                </div>
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">{{ __('jjj.complaints.registered_landmark') }}</span>
                    <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $complaint->attraction ? \App\Support\JjjLocalizer::attractionName($complaint->attraction->attraction_name) : $complaint->location }}</p>
                </div>
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">{{ __('jjj.complaints.assigned_council') }}</span>
                    <p class="font-bold text-slate-800 text-sm mt-0.5">{{ $complaint->authority ? $complaint->authority->authority_name : __('jjj.complaints.triage_unit') }}</p>
                </div>
                <div>
                    <span class="text-slate-400 uppercase font-bold text-[10px]">{{ __('jjj.complaints.gps_coordinates') }}</span>
                    <p class="font-mono text-slate-800 text-xs mt-0.5">{{ $complaint->latitude }}, {{ $complaint->longitude }}</p>
                </div>
            </div>

            @if($complaint->parentComplaint)
                <div class="bg-violet-50 border border-violet-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-violet-900">
                    <span class="font-bold"><i class="fa-solid fa-layer-group mr-1.5 text-violet-600"></i>{{ __('jjj.duplicate.master_banner', ['complaint_no' => $complaint->parentComplaint->complaint_no]) }}</span>
                    <a href="{{ route('complaints.track', ['reference' => $complaint->parentComplaint->complaint_no]) }}" class="font-bold text-violet-700 hover:underline">{{ __('jjj.duplicate.view_existing') }} &rarr;</a>
                </div>
            @endif

            <!-- Before & After Restoration Photos Side-by-Side Comparison -->
            @php
                $beforePhotos = $complaint->beforeEvidence;
                $afterPhotos = $complaint->afterEvidence->isNotEmpty()
                    ? $complaint->afterEvidence
                    : ($complaint->parentComplaint?->afterEvidence ?? collect());
            @endphp
            <div class="border border-slate-200 rounded-2xl p-5 bg-slate-50/70 space-y-4" x-data="{ trackModalImg: null }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-johor-blue">{{ __('jjj.before_after.title') }}</h3>
                        <p class="text-[11px] text-slate-500">{{ __('jjj.before_after.subtitle') }}</p>
                    </div>
                    @if($afterPhotos->isNotEmpty())
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200 self-start sm:self-auto">
                            <i class="fa-solid fa-circle-check mr-1"></i> {{ __('jjj.before_after.verified_badge') }}
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Before Column -->
                    <div class="bg-white rounded-2xl p-3.5 border border-rose-200 space-y-2.5">
                        <span class="inline-flex items-center text-[11px] font-extrabold uppercase text-rose-700">
                            <span class="w-2 h-2 rounded-full bg-rose-500 mr-1.5"></span>{{ __('jjj.before_after.before_label') }}
                        </span>
                        <div class="grid grid-cols-2 gap-2.5">
                            @forelse($beforePhotos as $idx => $item)
                                <div class="relative aspect-square rounded-xl overflow-hidden border border-slate-200 cursor-pointer group" @click="trackModalImg = '{{ $item->url }}'">
                                    <img src="{{ $item->url }}" alt="Before Photo" class="w-full h-full object-cover group-hover:scale-105 transition">
                                    <span class="absolute bottom-1.5 left-1.5 bg-rose-700/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded">Before #{{ $idx + 1 }}</span>
                                </div>
                            @empty
                                <p class="col-span-2 text-xs text-slate-400 py-4 text-center">No before photos.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- After Column -->
                    <div class="bg-white rounded-2xl p-3.5 border border-emerald-200 space-y-2.5">
                        <span class="inline-flex items-center text-[11px] font-extrabold uppercase text-emerald-700">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span>{{ __('jjj.before_after.after_label') }}
                        </span>
                        <div class="grid grid-cols-2 gap-2.5">
                            @forelse($afterPhotos as $idx => $item)
                                <div class="relative aspect-square rounded-xl overflow-hidden border-2 border-emerald-300 cursor-pointer group" @click="trackModalImg = '{{ $item->url }}'">
                                    <img src="{{ $item->url }}" alt="After Restoration Photo" class="w-full h-full object-cover group-hover:scale-105 transition">
                                    <span class="absolute bottom-1.5 left-1.5 bg-emerald-600/95 text-white text-[9px] font-bold px-1.5 py-0.5 rounded">After #{{ $idx + 1 }}</span>
                                    @if($item->caption)
                                        <span class="absolute top-1.5 left-1.5 right-1.5 bg-black/65 text-white text-[9px] px-1.5 py-0.5 rounded truncate">{{ $item->caption }}</span>
                                    @endif
                                </div>
                            @empty
                                <div class="col-span-2 text-center py-6 px-3 text-xs text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                                    {{ __('jjj.before_after.no_after') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Lightbox Modal -->
                <div x-show="trackModalImg !== null" class="fixed inset-0 z-50 bg-black/85 flex items-center justify-center p-4" style="display: none;" @click="trackModalImg = null">
                    <div class="relative max-w-4xl max-h-[90vh]" @click.stop>
                        <img :src="trackModalImg" class="max-w-full max-h-[85vh] rounded-2xl shadow-2xl object-contain">
                        <button type="button" @click="trackModalImg = null" class="absolute -top-10 right-0 text-white text-lg hover:text-amber-400">
                            <i class="fa-solid fa-xmark"></i> Close
                        </button>
                    </div>
                </div>
            </div>

            <!-- Audit Trail Remarks -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">{{ __('jjj.track.resolution_log') }}</h3>
                <div class="space-y-3">
                    @foreach($complaint->statusHistories as $item)
                        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-100 text-xs space-y-1">
                            <div class="flex justify-between items-center text-[11px]">
                                <span class="font-extrabold text-slate-900">{{ \App\Support\JjjLocalizer::status($item->status) }}</span>
                                <span class="font-mono text-slate-400">{{ $item->created_at->format('d M Y, h:i A') }}</span>
                            </div>
                            <p class="text-slate-600">{{ $item->remarks ? \App\Support\JjjLocalizer::systemRemarks($item->remarks) : '—' }}</p>
                            @if($item->translated_remarks && $item->translated_remarks !== $item->remarks)
                                <p class="text-[11px] text-indigo-800 bg-indigo-50 border border-indigo-100 rounded-xl px-2.5 py-1.5 mt-1">
                                    <i class="fa-solid fa-language mr-1"></i> {{ $item->translated_remarks }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    @elseif($complaintNo)
        <div class="bg-white rounded-3xl p-10 text-center border border-slate-200 shadow-sm">
            <i class="fa-solid fa-file-circle-question text-4xl text-slate-300 mb-3"></i>
            <h3 class="text-base font-bold text-slate-800">{{ __('jjj.track.not_found_title', ['ref' => $complaintNo]) }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ __('jjj.track.not_found_desc') }}</p>
        </div>
    @endif

</div>
@endsection
