@extends('layouts.app')

@section('title', 'Tracking Complaint ' . $complaint->complaint_no . ' — Jom Jaga Johor')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <!-- Top Navigation & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 mb-8 gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('complaints.index') }}" class="text-xs font-bold text-slate-500 hover:text-johor-blue flex items-center space-x-1">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>{{ __('jjj.complaints.back_to_reports') }}</span>
                </a>
                <span class="text-slate-300">•</span>
                <span class="text-xs text-slate-400">Lodged on {{ $complaint->created_at->format('M d, Y') }}</span>
            </div>
            <div class="flex items-center space-x-3 mt-1">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">{{ $complaint->complaint_no }}</h1>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $complaint->status_badge['bg'] }}">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $complaint->status_badge['dot'] }}"></span>
                    {{ $complaint->status_badge['label'] }}
                </span>
                @if($complaint->ai_priority)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $complaint->priority_badge['bg'] }}">
                        <i class="{{ $complaint->priority_badge['icon'] }} mr-1.5"></i>
                        {{ $complaint->priority_badge['label'] }} Priority
                    </span>
                @endif
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="navigator.clipboard.writeText('{{ $complaint->complaint_no }}'); alert('Reference number copied!');"
                class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition">
                <i class="fa-regular fa-copy"></i>
                <span>{{ __('jjj.complaints.copy_ref') }}</span>
            </button>
            <a href="{{ route('complaints.track', ['reference' => $complaint->complaint_no]) }}" target="_blank"
                class="inline-flex items-center space-x-1.5 bg-blue-50 hover:bg-blue-100 text-johor-blue text-xs font-bold px-4 py-2.5 rounded-xl transition">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                <span>{{ __('jjj.complaints.public_tracker_link') }}</span>
            </a>
        </div>
    </div>

    <!-- Real-Time Status Timeline Stepper -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm mb-8">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-6">{{ __('jjj.complaints.progression_title') }}</h2>

        @php
            $stages = [
                'Pending' => ['label' => __('jjj.statuses.Pending'), 'desc' => ''],
                'Under Review' => ['label' => __('jjj.statuses.Under Review'), 'desc' => ''],
                'In Progress' => ['label' => __('jjj.statuses.In Progress'), 'desc' => ''],
                'Resolved' => ['label' => __('jjj.statuses.Resolved'), 'desc' => ''],
            ];

            $statusRank = [
                'Pending' => 1,
                'Under Review' => 2,
                'In Progress' => 3,
                'Resolved' => 4,
            ];

            $currentRank = $statusRank[$complaint->status] ?? 1;
        @endphp

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 relative">
            @foreach($stages as $key => $stage)
                @php
                    $stepRank = $statusRank[$key];
                    $isCompleted = $stepRank < $currentRank;
                    $isCurrent = $stepRank === $currentRank;
                @endphp

                <div class="flex flex-col items-center text-center p-3 rounded-2xl relative {{ $isCurrent ? 'bg-blue-50/70 border border-blue-200' : '' }}">
                    
                    <!-- Circle indicator -->
                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center font-bold text-base shadow-sm mb-3 transition
                        {{ $isCompleted ? 'bg-emerald-500 text-white' : ($isCurrent ? 'bg-johor-blue text-white ring-4 ring-blue-100 animate-pulse' : 'bg-slate-100 text-slate-400') }}">
                        @if($isCompleted)
                            <i class="fa-solid fa-check text-lg"></i>
                        @elseif($isCurrent)
                            <i class="fa-solid fa-hourglass-half text-lg"></i>
                        @else
                            <span>{{ $stepRank }}</span>
                        @endif
                    </div>

                    <span class="text-xs font-extrabold text-slate-900">{{ $stage['label'] }}</span>
                    <span class="text-[11px] text-slate-400 mt-0.5">{{ $stage['desc'] }}</span>

                    @if($isCurrent)
                        <span class="mt-2 text-[10px] font-bold text-johor-blue uppercase px-2 py-0.5 rounded-full bg-blue-100">
                            {{ __('jjj.complaints.current_stage') }}
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Main Content Layout -->
    @if($complaint->parentComplaint)
        <div class="mb-6 bg-violet-50 border border-violet-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-violet-900">
            <div class="flex items-center space-x-2.5">
                <i class="fa-solid fa-layer-group text-violet-600 text-base"></i>
                <span class="font-bold">{{ __('jjj.duplicate.master_banner', ['complaint_no' => $complaint->parentComplaint->complaint_no]) }}</span>
            </div>
            <a href="{{ route('complaints.track', ['reference' => $complaint->parentComplaint->complaint_no]) }}" target="_blank" class="inline-flex items-center space-x-1 bg-violet-600 hover:bg-violet-700 text-white font-bold px-3.5 py-1.5 rounded-xl transition self-start sm:self-auto">
                <span>{{ __('jjj.duplicate.view_existing') }}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left Column: Details & Audit Trail -->
        <div class="lg:col-span-7 space-y-6">
            
            <!-- Complaint Details Card -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm space-y-5">
                <h3 class="text-sm font-bold uppercase tracking-wider text-johor-blue border-b border-slate-100 pb-3">
                    {{ __('jjj.complaints.incident_particulars') }}
                </h3>

                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="block text-slate-400 font-semibold uppercase text-[10px]">{{ __('jjj.common.category') }}</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ \App\Support\JjjLocalizer::category($complaint->category->category_name) }}</span>
                    </div>
                    <div>
                        <span class="block text-slate-400 font-semibold uppercase text-[10px]">{{ __('jjj.complaints.registered_landmark') }}</span>
                        <span class="font-bold text-slate-800 text-sm mt-0.5 block">
                            {{ $complaint->attraction ? \App\Support\JjjLocalizer::attractionName($complaint->attraction->attraction_name) : __('jjj.complaints.general_location') }}
                        </span>
                    </div>
                    <div class="col-span-2">
                        <span class="block text-slate-400 font-semibold uppercase text-[10px]">{{ __('jjj.complaints.location_address') }}</span>
                        <span class="font-bold text-slate-800 text-xs mt-0.5 flex items-center">
                            <i class="fa-solid fa-location-dot text-rose-500 mr-1.5"></i>
                            {{ $complaint->location }}
                        </span>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <span class="block text-slate-400 font-semibold uppercase text-[10px] mb-1">{{ __('jjj.complaints.citizen_observations') }}</span>
                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        {{ $complaint->description }}
                    </p>
                </div>
            </div>

            <!-- Before & After Restoration Photos Gallery -->
            @php
                $afterItems = $complaint->afterEvidence->isNotEmpty()
                    ? $complaint->afterEvidence
                    : ($complaint->parentComplaint?->afterEvidence ?? collect());
            @endphp
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm space-y-6" x-data="{ activeModal: null }">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-johor-blue border-b border-slate-100 pb-2 mb-1 flex items-center justify-between">
                        <span>{{ __('jjj.before_after.title') }}</span>
                        <span class="text-xs font-normal text-slate-400">{{ $complaint->beforeEvidence->count() }} Before • {{ $afterItems->count() }} After</span>
                    </h3>
                    <p class="text-xs text-slate-400">{{ __('jjj.before_after.subtitle') }}</p>
                </div>

                <!-- BEFORE -->
                <div>
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700 mb-3 flex items-center">
                        <span class="w-2 h-2 rounded-full bg-rose-500 mr-2"></span>
                        {{ __('jjj.before_after.before_label') }}
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @forelse($complaint->beforeEvidence as $index => $item)
                            <div class="relative rounded-2xl overflow-hidden aspect-square border border-rose-200 shadow-sm group cursor-pointer bg-slate-100"
                                @click="activeModal = '{{ $item->url }}'">
                                <img src="{{ $item->url }}" alt="Before Evidence Photo" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white">
                                    <i class="fa-solid fa-magnifying-glass-plus text-xl"></i>
                                </div>
                                <span class="absolute bottom-2 left-2 bg-rose-700/90 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow">
                                    Before #{{ $index + 1 }}
                                </span>
                            </div>
                        @empty
                            <div class="col-span-3 text-center py-6 text-xs text-slate-400">No photos attached.</div>
                        @endforelse
                    </div>
                </div>

                <!-- AFTER -->
                <div class="border-t border-slate-100 pt-5">
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 mb-3 flex items-center">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-2"></span>
                        {{ __('jjj.before_after.after_label') }}
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @forelse($afterItems as $index => $item)
                            <div class="relative rounded-2xl overflow-hidden aspect-square border-2 border-emerald-300 shadow-sm group cursor-pointer bg-slate-100"
                                @click="activeModal = '{{ $item->url }}'">
                                <img src="{{ $item->url }}" alt="After Restoration Photo" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white">
                                    <i class="fa-solid fa-magnifying-glass-plus text-xl"></i>
                                </div>
                                <span class="absolute bottom-2 left-2 bg-emerald-600/95 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow">
                                    After #{{ $index + 1 }}
                                </span>
                                @if($item->caption)
                                    <span class="absolute top-2 left-2 right-2 bg-black/65 text-white text-[10px] px-2 py-0.5 rounded truncate">{{ $item->caption }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="col-span-3 text-center py-5 text-xs text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                {{ __('jjj.before_after.no_after') }}
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Lightbox Modal -->
                <div x-show="activeModal !== null" class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4" style="display: none;" @click="activeModal = null">
                    <div class="relative max-w-4xl max-h-[90vh] bg-transparent" @click.stop>
                        <img :src="activeModal" class="max-w-full max-h-[85vh] rounded-2xl shadow-2xl object-contain">
                        <button type="button" @click="activeModal = null" class="absolute -top-10 right-0 text-white text-xl hover:text-amber-400">
                            <i class="fa-solid fa-xmark"></i> Close
                        </button>
                    </div>
                </div>
            </div>

            <!-- Historical Status Audit Trail -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold uppercase tracking-wider text-johor-blue border-b border-slate-100 pb-3 mb-6">
                    {{ __('jjj.complaints.audit_log_title') }}
                </h3>

                <ol class="relative border-l border-slate-200 ml-4 space-y-6">
                    @forelse($complaint->statusHistories as $history)
                        <li class="ml-6">
                            <span class="absolute -left-3 flex items-center justify-center w-6 h-6 rounded-full bg-blue-100 ring-4 ring-white text-johor-blue text-[10px]">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </span>
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 shadow-sm">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-1.5">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs font-extrabold text-slate-900">{{ \App\Support\JjjLocalizer::status($history->status) }}</span>
                                        <span class="text-[10px] text-slate-500">• {{ __('jjj.complaints.by_prefix') }} {{ $history->updater->name }} ({{ $history->updater->isAdmin() ? __('jjj.complaints.role_officer') : __('jjj.complaints.role_citizen') }})</span>
                                    </div>
                                    <span class="text-[11px] font-mono text-slate-400">{{ $history->created_at->format('d M Y, h:i A') }}</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">
                                    {{ $history->remarks ? \App\Support\JjjLocalizer::systemRemarks($history->remarks) : '—' }}
                                </p>
                                @if($history->translated_remarks && $history->translated_remarks !== $history->remarks)
                                    <div class="mt-2 p-2.5 bg-indigo-50/80 border border-indigo-100 rounded-xl text-xs text-indigo-900">
                                        <span class="text-[10px] font-bold uppercase text-indigo-600 block mb-0.5"><i class="fa-solid fa-language mr-1"></i> AI Auto-Translation</span>
                                        {{ $history->translated_remarks }}
                                    </div>
                                @endif
                            </div>
                        </li>
                    @empty
                        <p class="text-xs text-slate-400 ml-6">No historical records available.</p>
                    @endforelse
                </ol>
            </div>

        </div>

        <!-- Right Column: Map Location & Authority Assignment -->
        <div class="lg:col-span-5 space-y-6">
            
            <!-- Map Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold uppercase tracking-wider text-johor-blue mb-3 flex items-center">
                    <i class="fa-solid fa-map-pin text-rose-500 mr-2"></i>
                    {{ __('jjj.complaints.gps_coordinates') }}
                </h3>

                <!-- Map Container -->
                <div class="rounded-2xl overflow-hidden border border-slate-200 relative mb-3">
                    <div id="showMap" class="w-full h-72 bg-slate-100"></div>
                </div>

                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs font-mono space-y-1">
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-semibold">{{ __('jjj.complaints.latitude_label') }}:</span>
                        <span class="text-slate-800 font-bold">{{ $complaint->latitude }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-semibold">{{ __('jjj.complaints.longitude_label') }}:</span>
                        <span class="text-slate-800 font-bold">{{ $complaint->longitude }}</span>
                    </div>
                </div>

                <div class="mt-3">
                    <a href="https://maps.google.com/?q={{ $complaint->latitude }},{{ $complaint->longitude }}" target="_blank"
                        class="w-full inline-flex items-center justify-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold py-2.5 rounded-xl transition">
                        <i class="fa-solid fa-diamond-turn-right text-johor-blue"></i>
                        <span>{{ __('jjj.complaints.open_google_maps') }}</span>
                    </a>
                </div>
            </div>

            <!-- Assigned Local Council Authority -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold uppercase tracking-wider text-johor-blue mb-3 flex items-center">
                    <i class="fa-solid fa-building-shield text-johor-blue mr-2"></i>
                    {{ __('jjj.complaints.assigned_municipal_council') }}
                </h3>

                @if($complaint->authority)
                    <div class="bg-gradient-to-br from-blue-50/60 to-slate-50 p-4 rounded-2xl border border-blue-100">
                        <h4 class="text-xs font-extrabold text-slate-900">{{ $complaint->authority->authority_name }}</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ __('jjj.complaints.district_label') }}: {{ \App\Support\JjjLocalizer::district($complaint->authority->district->district_name) }}</p>
                        <div class="mt-3 text-xs text-slate-600 whitespace-pre-line leading-relaxed border-t border-blue-100/60 pt-2 font-mono">
                            {{ \App\Support\JjjLocalizer::contactInfo($complaint->authority->contact_info) }}
                        </div>
                    </div>
                @else
                    <div class="p-4 bg-amber-50 rounded-2xl border border-amber-200 text-xs text-amber-800">
                        <i class="fa-solid fa-triangle-exclamation mr-1 text-amber-600"></i>
                        <span>{{ __('jjj.complaints.pending_ops') }}</span>
                    </div>
                @endif
            </div>

        </div>

    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const pinLat = {{ $complaint->latitude }};
        const pinLng = {{ $complaint->longitude }};

        const map = L.map('showMap').setView([pinLat, pinLng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        const marker = L.marker([pinLat, pinLng]).addTo(map);
        marker.bindPopup("<b>{{ $complaint->complaint_no }}</b><br>{{ $complaint->location }}").openPopup();
    });
</script>
@endpush
@endsection
