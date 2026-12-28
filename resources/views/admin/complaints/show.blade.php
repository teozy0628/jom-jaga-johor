@extends('layouts.admin')

@section('title', 'Triage Complaint ' . $complaint->complaint_no . ' — JJJ Admin')

@section('content')
<div class="space-y-6">

    <!-- Top Navigation & Summary Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.complaints.index') }}" class="hover:text-johor-blue font-bold flex items-center space-x-1">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>{{ __('jjj.admin.all_complaints_back') }}</span>
                </a>
                <span>•</span>
                <span>Lodged {{ $complaint->created_at->format('M d, Y @ h:i A') }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-mono tracking-tight">{{ $complaint->complaint_no }}</h1>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $complaint->status_badge['bg'] }}">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $complaint->status_badge['dot'] }}"></span>
                    {{ $complaint->status_badge['label'] }}
                </span>
                @if($complaint->ai_priority)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold border {{ $complaint->priority_badge['bg'] }}">
                        <i class="{{ $complaint->priority_badge['icon'] }} mr-1.5"></i>
                        {{ $complaint->priority_badge['label'] }} Priority
                    </span>
                @endif
                @if($complaint->isSlaBreached())
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-red-600 text-white shadow-sm animate-pulse">
                        <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>
                        {{ __('jjj.sla.breached_detail', ['hours' => $complaint->sla_overdue_hours, 'target' => $complaint->sla_target_hours]) }}
                    </span>
                @elseif($complaint->sla_target_hours && $complaint->status !== \App\Models\Complaint::STATUS_RESOLVED)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="fa-regular fa-clock mr-1.5"></i>
                        {{ __('jjj.sla.compliant_detail', ['hours' => max(0, $complaint->sla_remaining_hours), 'target' => $complaint->sla_target_hours]) }}
                    </span>
                @endif
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <a href="https://maps.google.com/?q={{ $complaint->latitude }},{{ $complaint->longitude }}" target="_blank"
                class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold px-3.5 py-2.5 rounded-xl transition">
                <i class="fa-solid fa-map-location-dot text-rose-500"></i>
                <span>Google Maps</span>
            </a>
            <a href="{{ route('complaints.track', ['reference' => $complaint->complaint_no]) }}" target="_blank"
                class="inline-flex items-center space-x-1.5 bg-blue-50 hover:bg-blue-100 text-johor-blue text-xs font-bold px-3.5 py-2.5 rounded-xl transition">
                <i class="fa-solid fa-eye"></i>
                <span>Public View</span>
            </a>
        </div>
    </div>

    <!-- SLA Overdue / Duplicate Cluster Alerts -->
    @if($complaint->parentComplaint)
        <div class="bg-violet-50 border border-violet-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-violet-900">
            <div class="flex items-center space-x-2.5">
                <i class="fa-solid fa-link text-violet-600 text-base"></i>
                <span class="font-bold">{{ __('jjj.duplicate.master_banner', ['complaint_no' => $complaint->parentComplaint->complaint_no]) }}</span>
            </div>
            <a href="{{ route('admin.complaints.show', $complaint->parentComplaint) }}" class="inline-flex items-center space-x-1 bg-violet-600 hover:bg-violet-700 text-white font-bold px-3 py-1.5 rounded-xl transition self-start sm:self-auto">
                <span>{{ __('jjj.duplicate.view_existing') }}</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    @endif

    @if($complaint->duplicates->isNotEmpty())
        <div class="bg-indigo-50/70 border border-indigo-200 rounded-2xl p-4 space-y-2 text-xs">
            <div class="flex items-center justify-between">
                <span class="font-extrabold text-indigo-900"><i class="fa-solid fa-layer-group mr-1.5 text-indigo-600"></i>{{ __('jjj.duplicate.cluster_title', ['count' => $complaint->duplicates->count()]) }}</span>
                <span class="text-[11px] text-indigo-600">{{ __('jjj.duplicate.cluster_desc') }}</span>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($complaint->duplicates as $dup)
                    <a href="{{ route('admin.complaints.show', $dup) }}" class="inline-flex items-center space-x-1.5 bg-white hover:bg-indigo-100 border border-indigo-200 px-3 py-1 rounded-xl font-mono font-bold text-indigo-800 transition">
                        <span>{{ $dup->complaint_no }}</span>
                        <span class="text-[10px] font-sans text-slate-500">({{ $dup->user?->name }} • {{ $dup->created_at->diffForHumans() }})</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 2-Column Administrative Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left Column: Incident Details, Map, Evidence Photos (7 cols) -->
        <div class="lg:col-span-7 space-y-6">
            
            <!-- Citizen & Incident Details Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-johor-blue border-b border-slate-100 pb-2 flex items-center justify-between">
                    <span>{{ __('jjj.admin.incident_particulars') }}</span>
                    <span class="text-slate-400 font-normal">ID: #{{ $complaint->id }}</span>
                </h3>

                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Citizen / Tourist</span>
                        <p class="font-extrabold text-slate-800 text-sm mt-0.5">{{ $complaint->user->name }}</p>
                        <p class="text-slate-500 text-[11px]">{{ $complaint->user->email }} • {{ $complaint->user->phone ?? 'No phone' }}</p>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('jjj.admin.col_cat_short') }}</span>
                        <p class="font-bold text-slate-800 text-sm mt-0.5">{{ \App\Support\JjjLocalizer::category($complaint->category->category_name) }}</p>
                    </div>

                    <div class="col-span-2">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('jjj.complaints.location_address') }}</span>
                        <p class="font-bold text-slate-800 text-xs mt-0.5 flex items-center">
                            <i class="fa-solid fa-location-dot text-rose-500 mr-1.5"></i>
                            {{ $complaint->location }}
                            @if($complaint->attraction)
                                <span class="ml-2 bg-blue-50 text-johor-blue text-[10px] px-2 py-0.5 rounded font-bold">
                                    {{ \App\Support\JjjLocalizer::attractionName($complaint->attraction->attraction_name) }}
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold uppercase text-slate-400">{{ __('jjj.complaints.citizen_observations') }}</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                            <i class="fa-solid fa-language mr-1"></i> Detected: {{ $complaint->source_language_label }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-700 leading-relaxed bg-slate-50 p-4 rounded-2xl border border-slate-100 whitespace-pre-line">
                        {{ $complaint->description }}
                    </p>
                    @if($complaint->translated_description_ms && $complaint->source_language !== 'ms')
                        <div class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-3.5 text-xs space-y-1">
                            <span class="text-[10px] font-extrabold uppercase text-emerald-700 flex items-center">
                                <i class="fa-solid fa-robot mr-1.5"></i> Terjemahan Automatik AI (Bahasa Melayu Rasmi untuk PBT)
                            </span>
                            <p class="text-slate-700 leading-relaxed">{{ $complaint->translated_description_ms }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Map Location Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-johor-blue flex items-center">
                        <i class="fa-solid fa-map-pin text-rose-500 mr-2"></i>
                        {{ __('jjj.complaints.gps_coordinates') }}
                    </h3>
                    <span class="text-xs font-mono text-slate-500">{{ $complaint->latitude }}, {{ $complaint->longitude }}</span>
                </div>

                <div class="rounded-2xl overflow-hidden border border-slate-200 relative">
                    <div id="adminDetailMap" class="w-full h-64 bg-slate-100"></div>
                </div>
            </div>

            <!-- Before & After Evidence Photos Gallery -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-6" x-data="{ modalImg: null }">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-johor-blue border-b border-slate-100 pb-2 mb-1 flex items-center justify-between">
                        <span>{{ __('jjj.before_after.title') }}</span>
                        <span class="text-[11px] text-slate-400 font-normal">{{ $complaint->beforeEvidence->count() }} Before • {{ $complaint->afterEvidence->count() }} After</span>
                    </h3>
                    <p class="text-[11px] text-slate-400 mb-4">{{ __('jjj.before_after.subtitle') }}</p>
                </div>

                <!-- BEFORE (Citizen Evidence) -->
                <div>
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700 mb-2.5 flex items-center">
                        <span class="w-2 h-2 rounded-full bg-rose-500 mr-2"></span>
                        {{ __('jjj.before_after.before_label') }}
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @forelse($complaint->beforeEvidence as $index => $item)
                            <div class="relative rounded-2xl overflow-hidden aspect-square border border-rose-200 shadow-sm group cursor-pointer bg-slate-100"
                                @click="modalImg = '{{ $item->url }}'">
                                <img src="{{ $item->url }}" alt="Before Evidence Photo" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white">
                                    <i class="fa-solid fa-magnifying-glass-plus text-xl"></i>
                                </div>
                                <span class="absolute bottom-2 left-2 bg-rose-700/90 text-white text-[10px] font-bold px-2 py-0.5 rounded shadow">
                                    Before #{{ $index + 1 }}
                                </span>
                            </div>
                        @empty
                            <div class="col-span-3 text-center py-6 text-xs text-slate-400">No citizen evidence photos uploaded.</div>
                        @endforelse
                    </div>
                </div>

                <!-- AFTER (Officer Restoration Proof) -->
                <div class="border-t border-slate-100 pt-5">
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 mb-2.5 flex items-center">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-2"></span>
                        {{ __('jjj.before_after.after_label') }}
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @forelse($complaint->afterEvidence as $index => $item)
                            <div class="relative rounded-2xl overflow-hidden aspect-square border-2 border-emerald-300 shadow-sm group cursor-pointer bg-slate-100"
                                @click="modalImg = '{{ $item->url }}'">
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
                                <i class="fa-solid fa-broom text-lg mb-1 text-slate-300 block"></i>
                                {{ __('jjj.before_after.no_after') }}
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Shared Zoom Lightbox -->
                <div x-show="modalImg !== null" class="fixed inset-0 z-50 bg-black/85 flex items-center justify-center p-4" style="display: none;" @click="modalImg = null">
                    <div class="relative max-w-4xl max-h-[90vh]" @click.stop>
                        <img :src="modalImg" class="max-w-full max-h-[85vh] rounded-2xl shadow-2xl object-contain">
                        <button type="button" @click="modalImg = null" class="absolute -top-10 right-0 text-white text-xl hover:text-amber-400">
                            <i class="fa-solid fa-xmark"></i> Close
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column: AI Triage, Council Assignment & Status Update Actions (5 cols) -->
        <div class="lg:col-span-5 space-y-6">

            <!-- AI Automated Classification & Smart Routing Panel -->
            <div class="bg-gradient-to-br from-indigo-50/90 to-white rounded-3xl p-6 border border-indigo-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-indigo-100 pb-3">
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow-sm">
                            <i class="fa-solid fa-robot"></i>
                        </div>
                        <div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-900">{{ __('jjj.admin.ai_panel_title') }}</h3>
                            <p class="text-[11px] text-slate-500">
                                @if($complaint->ai_triaged_at)
                                    {{ __('jjj.create.ai_engine') }}: <span class="font-mono font-bold text-indigo-700">{{ $complaint->ai_provider }}</span> • {{ $complaint->ai_triaged_at->diffForHumans() }}
                                @else
                                    {{ __('jjj.admin.ai_not_triaged') }}
                                @endif
                            </p>
                        </div>
                    </div>

                    @if($complaint->ai_priority)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $complaint->priority_badge['bg'] }}">
                            <i class="{{ $complaint->priority_badge['icon'] }} mr-1"></i>
                            {{ $complaint->priority_badge['label'] }}
                        </span>
                    @endif
                </div>

                @if($complaint->ai_triaged_at)
                    <!-- Confidence Meter -->
                    <div>
                        <div class="flex items-center justify-between text-[11px] font-bold mb-1">
                            <span class="text-slate-600">{{ __('jjj.admin.ai_confidence_score') }}</span>
                            <span class="text-indigo-700 font-mono">{{ number_format($complaint->ai_confidence ?? 0, 1) }}%</span>
                        </div>
                        <div class="w-full bg-indigo-100 rounded-full h-2 overflow-hidden">
                            <div class="bg-gradient-to-r from-indigo-500 to-violet-600 h-2 rounded-full" style="width: {{ min(100, max(0, $complaint->ai_confidence ?? 0)) }}%"></div>
                        </div>
                    </div>

                    <!-- Suggested Classification & Target Council -->
                    <div class="grid grid-cols-1 gap-2.5 text-xs bg-white rounded-2xl p-3.5 border border-indigo-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('jjj.admin.ai_suggested_cat') }}</span>
                            <div class="flex items-center justify-between mt-0.5">
                                <span class="font-extrabold text-slate-900">{{ $complaint->aiSuggestedCategory ? \App\Support\JjjLocalizer::category($complaint->aiSuggestedCategory->category_name) : 'N/A' }}</span>
                                @if($complaint->ai_suggested_category_id === $complaint->category_id)
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">{{ __('jjj.admin.ai_matched') }}</span>
                                @else
                                    <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">{{ __('jjj.admin.ai_differs') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-2">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">{{ __('jjj.admin.ai_routed_council') }}</span>
                            <div class="flex items-center justify-between mt-0.5">
                                <span class="font-extrabold text-johor-blue">
                                    {{ $complaint->aiSuggestedAuthority?->authority_name ?? 'N/A' }}
                                </span>
                                @if($complaint->ai_suggested_authority_id === $complaint->authority_id)
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">{{ __('jjj.admin.ai_routed') }}</span>
                                @else
                                    <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">{{ __('jjj.admin.ai_suggested') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($complaint->ai_reasoning)
                        <p class="text-[11px] text-slate-600 leading-relaxed bg-white/70 p-3 rounded-xl border border-indigo-100/80">
                            <i class="fa-solid fa-lightbulb text-amber-500 mr-1"></i>
                            {{ \App\Support\JjjLocalizer::aiReasoning($complaint->ai_reasoning) }}
                        </p>
                    @endif
                @endif

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <form action="{{ route('admin.complaints.ai_triage', $complaint) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-xs py-2 px-3 rounded-xl transition">
                            <i class="fa-solid fa-rotate mr-1"></i> {{ __('jjj.admin.ai_refresh') }}
                        </button>
                    </form>
                    <form action="{{ route('admin.complaints.ai_triage', $complaint) }}" method="POST">
                        @csrf
                        <input type="hidden" name="apply" value="1">
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs py-2 px-3 rounded-xl shadow-sm transition">
                            <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> {{ __('jjj.admin.apply_route') }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Action 1: Authority Assignment Box -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-johor-blue flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-building-shield"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">{{ __('jjj.admin.assign_step_title') }}</h3>
                        <p class="text-[11px] text-slate-400">{{ __('jjj.admin.assign_step_sub') }}</p>
                    </div>
                </div>

                @if($complaint->authority)
                    <div class="p-3.5 bg-blue-50/60 rounded-2xl border border-blue-100 text-xs">
                        <span class="text-[10px] font-bold uppercase text-johor-blue block">{{ __('jjj.admin.currently_assigned_to') }}:</span>
                        <p class="font-extrabold text-slate-900 text-sm mt-0.5">{{ $complaint->authority->authority_name }}</p>
                        <p class="text-slate-500 text-[11px] mt-0.5">{{ __('jjj.complaints.district_label') }}: {{ \App\Support\JjjLocalizer::district($complaint->authority->district->district_name) }}</p>
                    </div>
                @else
                    <div class="p-3 bg-amber-50 rounded-2xl border border-amber-200 text-xs text-amber-800">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> {{ __('jjj.admin.not_assigned_yet') }}
                    </div>
                @endif

                <form action="{{ route('admin.complaints.assign', $complaint) }}" method="POST" class="space-y-3">
                    @csrf

                    <div>
                        <label for="authority_id" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">
                            {{ __('jjj.admin.select_council') }} <span class="text-red-500">*</span>
                        </label>
                        <select id="authority_id" name="authority_id" required
                            class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-johor-blue">
                            <option value="">{{ __('jjj.admin.choose_council') }}</option>
                            @foreach($districts as $d)
                                <optgroup label="{{ __('jjj.complaints.district_label') }}: {{ \App\Support\JjjLocalizer::district($d->district_name) }}">
                                    @foreach($d->authorities as $auth)
                                        <option value="{{ $auth->id }}" {{ $complaint->authority_id == $auth->id ? 'selected' : '' }}>
                                            {{ $auth->authority_name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('authority_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="assign_remarks" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">
                            {{ __('jjj.admin.assign_notes_optional') }}
                        </label>
                        <input type="text" id="assign_remarks" name="remarks" placeholder="{{ __('jjj.admin.assign_notes_ph') }}"
                            class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2">
                    </div>

                    <button type="submit" class="w-full bg-johor-blue hover:bg-johor-dark text-white font-bold text-xs py-2.5 rounded-xl shadow transition">
                        {{ __('jjj.admin.confirm_assignment') }}
                    </button>
                </form>
            </div>

            <!-- Action 2: Status Transition Workflow Box -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-arrows-rotate"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">{{ __('jjj.admin.status_step_title') }}</h3>
                        <p class="text-[11px] text-slate-400">{{ __('jjj.admin.status_step_sub') }}</p>
                    </div>
                </div>

                <form action="{{ route('admin.complaints.status', $complaint) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf

                    <div>
                        <label for="status" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">
                            {{ __('jjj.admin.new_status') }} <span class="text-red-500">*</span>
                        </label>
                        <select id="status" name="status" required
                            class="w-full text-xs font-bold rounded-xl border border-slate-300 px-3 py-2.5 focus:ring-2 focus:ring-johor-blue">
                            @foreach(\App\Models\Complaint::STATUSES as $status)
                                <option value="{{ $status }}" {{ $complaint->status === $status ? 'selected' : '' }}>
                                    {{ \App\Support\JjjLocalizer::status($status) }}
                                </option>
                            @endforeach
                        </select>
                        @error('status') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="status_remarks" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">
                            {{ __('jjj.admin.official_remarks') }} <span class="text-red-500">*</span>
                        </label>
                        <textarea id="status_remarks" name="remarks" rows="3" required minlength="5"
                            placeholder="{{ __('jjj.admin.remarks_ph') }}"
                            class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2.5 leading-relaxed">{{ old('remarks') }}</textarea>
                        @error('remarks') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        <p class="text-[10px] text-slate-400 mt-1">{!! __('jjj.admin.audit_translation_note', ['lang' => '<strong>' . e($complaint->source_language_label) . '</strong>']) !!}</p>
                    </div>

                    <!-- After-Restoration Proof Photos Upload -->
                    <div class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-3.5 space-y-2.5">
                        <div>
                            <label for="after_images" class="block text-[11px] font-extrabold uppercase text-emerald-800">
                                <i class="fa-solid fa-camera-retro mr-1"></i> {{ __('jjj.before_after.upload_label') }}
                            </label>
                            <p class="text-[10px] text-emerald-700 mt-0.5">{{ __('jjj.before_after.upload_hint') }}</p>
                        </div>

                        <input type="file" id="after_images" name="after_images[]" multiple accept="image/jpeg,image/png,image/jpg,image/webp"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        @error('after_images') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                        @error('after_images.*') <p class="text-xs text-red-500">{{ $message }}</p> @enderror

                        <div>
                            <label for="resolution_caption" class="block text-[10px] font-bold uppercase text-emerald-800 mb-1">
                                {{ __('jjj.before_after.caption_label') }}
                            </label>
                            <input type="text" id="resolution_caption" name="resolution_caption" value="{{ old('resolution_caption') }}"
                                placeholder="{{ __('jjj.before_after.caption_placeholder') }}"
                                class="w-full text-xs rounded-xl border border-emerald-200 bg-white px-3 py-2 focus:ring-2 focus:ring-emerald-500">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-gradient-to-r from-johor-red to-red-600 hover:from-red-600 hover:to-red-700 text-white font-extrabold text-xs py-2.5 rounded-xl shadow transition">
                        {{ __('jjj.admin.update_status_btn') }}
                    </button>
                </form>
            </div>

            <!-- Action 3: Historical Audit Trail Log -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3 mb-4">
                    {{ __('jjj.admin.audit_trail') }}
                </h3>

                <ol class="relative border-l border-slate-200 ml-3 space-y-4">
                    @forelse($complaint->statusHistories as $history)
                        <li class="ml-4">
                            <span class="absolute -left-2 flex items-center justify-center w-4 h-4 rounded-full bg-slate-300 ring-4 ring-white"></span>
                            <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-slate-900">{{ \App\Support\JjjLocalizer::status($history->status) }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $history->created_at->format('d/m/y H:i') }}</span>
                                </div>
                                <p class="text-slate-600 leading-relaxed text-[11px]">{{ $history->remarks ? \App\Support\JjjLocalizer::systemRemarks($history->remarks) : '—' }}</p>
                                @if($history->translated_remarks && $history->translated_remarks !== $history->remarks)
                                    <p class="text-[11px] text-indigo-700 bg-indigo-50/80 px-2.5 py-1.5 rounded-lg border border-indigo-100 mt-1">
                                        <i class="fa-solid fa-language mr-1"></i> {{ $history->translated_remarks }}
                                    </p>
                                @endif
                                <span class="text-[10px] text-slate-400 block pt-1">{{ __('jjj.admin.officer_label') }}: {{ $history->updater->name }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="ml-4 text-xs text-slate-400">No logs.</li>
                    @endforelse
                </ol>
            </div>

        </div>

    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const pinLat = {{ $complaint->latitude }};
        const pinLng = {{ $complaint->longitude }};

        const map = L.map('adminDetailMap').setView([pinLat, pinLng], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(map);

        const marker = L.marker([pinLat, pinLng]).addTo(map);
        marker.bindPopup("<b>{{ $complaint->complaint_no }}</b><br>{{ $complaint->location }}").openPopup();
    });
</script>
@endpush
@endsection
