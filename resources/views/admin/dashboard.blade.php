@extends('layouts.admin')

@section('title', 'Admin Dashboard & Analytics — JJJ Apps')

@section('content')
<div class="space-y-8">
    
    <!-- Title & Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{!! __('jjj.admin.dashboard_title') !!}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('jjj.admin.dashboard_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(($kpis['sla_overdue'] ?? 0) > 0)
                <a href="{{ route('admin.complaints.index', ['sla_overdue' => 1]) }}" class="inline-flex items-center space-x-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold px-3.5 py-1.5 rounded-full shadow-sm transition animate-pulse">
                    <i class="fa-solid fa-bell"></i>
                    <span>{{ __('jjj.sla.overdue_alert', ['count' => $kpis['sla_overdue']]) }}</span>
                </a>
            @endif
            @if(($kpis['urgent'] ?? 0) > 0)
                <a href="{{ route('admin.complaints.index', ['priority' => 'Critical']) }}" class="inline-flex items-center space-x-1.5 bg-rose-100 hover:bg-rose-200 text-rose-800 border border-rose-300 text-xs font-extrabold px-3.5 py-1.5 rounded-full transition">
                    <i class="fa-solid fa-fire text-rose-600"></i>
                    <span>{{ $kpis['urgent'] }} Urgent / High Priority Active</span>
                </a>
            @endif
            <span class="text-xs text-slate-400 font-medium">AI Triaged: {{ $kpis['ai_triaged'] ?? 0 }} / {{ $kpis['total'] }}</span>
        </div>
    </div>

    <!-- 1. KPI Cards Grid -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        
        <!-- Total -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('jjj.admin.total_reports') }}</span>
                <i class="fa-solid fa-folder-open text-slate-400"></i>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ number_format($kpis['total']) }}</p>
            <span class="text-[10px] text-slate-400">{{ __('jjj.admin.all_registered') }}</span>
        </div>

        <!-- Pending -->
        <div class="bg-amber-50/60 rounded-2xl p-4 border border-amber-200 shadow-sm">
            <div class="flex items-center justify-between text-amber-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('jjj.statuses.Pending') }}</span>
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <p class="text-2xl font-extrabold text-amber-900">{{ number_format($kpis['pending']) }}</p>
            <span class="text-[10px] text-amber-700">{{ __('jjj.admin.requires_triage') }}</span>
        </div>

        <!-- Under Review -->
        <div class="bg-sky-50/60 rounded-2xl p-4 border border-sky-200 shadow-sm">
            <div class="flex items-center justify-between text-sky-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('jjj.statuses.Under Review') }}</span>
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <p class="text-2xl font-extrabold text-sky-900">{{ number_format($kpis['under_review']) }}</p>
            <span class="text-[10px] text-sky-700">{{ __('jjj.admin.in_verification') }}</span>
        </div>

        <!-- In Progress -->
        <div class="bg-indigo-50/60 rounded-2xl p-4 border border-indigo-200 shadow-sm">
            <div class="flex items-center justify-between text-indigo-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('jjj.statuses.In Progress') }}</span>
                <i class="fa-solid fa-person-digging"></i>
            </div>
            <p class="text-2xl font-extrabold text-indigo-900">{{ number_format($kpis['in_progress']) }}</p>
            <span class="text-[10px] text-indigo-700">{{ __('jjj.admin.council_dispatched') }}</span>
        </div>

        <!-- Resolved -->
        <div class="bg-emerald-50/60 rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <div class="flex items-center justify-between text-emerald-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('jjj.statuses.Resolved') }}</span>
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <p class="text-2xl font-extrabold text-emerald-900">{{ number_format($kpis['resolved']) }}</p>
            <span class="text-[10px] text-emerald-700">{{ __('jjj.admin.restored_closed') }}</span>
        </div>

        <!-- Resolution Rate -->
        <div class="bg-gradient-to-br from-johor-blue to-johor-dark text-white rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between text-amber-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">{{ __('jjj.admin.clearance') }}</span>
                <i class="fa-solid fa-percent"></i>
            </div>
            <p class="text-2xl font-extrabold text-white">{{ $kpis['resolution_rate'] }}%</p>
            <span class="text-[10px] text-slate-300">{{ __('jjj.admin.resolution_efficiency') }}</span>
        </div>

    </div>

    <!-- 2. Johor-Wide GIS Hotspot & Cluster Map -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-8 h-8 rounded-xl bg-rose-100 text-johor-red flex items-center justify-center text-sm">
                        <i class="fa-solid fa-map-location-dot"></i>
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">{{ __('jjj.gis.title') }}</h2>
                        <p class="text-xs text-slate-400">{{ __('jjj.gis.subtitle') }}</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Scope Filter -->
                <div class="inline-flex bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs font-bold">
                    <button type="button" data-gis-filter="open" class="gis-filter-btn px-3 py-1.5 rounded-lg bg-johor-blue text-white shadow-sm transition">
                        {{ __('jjj.gis.filter_open') }}
                    </button>
                    <button type="button" data-gis-filter="all" class="gis-filter-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition">
                        {{ __('jjj.gis.filter_all') }}
                    </button>
                    <button type="button" data-gis-filter="overdue" class="gis-filter-btn px-3 py-1.5 rounded-lg text-rose-600 hover:text-rose-800 transition">
                        <i class="fa-solid fa-clock mr-1"></i>{{ __('jjj.gis.filter_overdue') }}
                    </button>
                </div>

                <!-- Layer Mode Toggle -->
                <div class="inline-flex bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs font-bold">
                    <button type="button" data-gis-mode="cluster" class="gis-mode-btn px-3 py-1.5 rounded-lg bg-slate-900 text-white shadow-sm transition">
                        <i class="fa-solid fa-circle-nodes mr-1"></i>{{ __('jjj.gis.mode_cluster') }}
                    </button>
                    <button type="button" data-gis-mode="heat" class="gis-mode-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition">
                        <i class="fa-solid fa-fire-flame-curved mr-1"></i>{{ __('jjj.gis.mode_heat') }}
                    </button>
                </div>

                <span id="gisPointCountBadge" class="text-[11px] font-mono font-bold text-slate-500 bg-slate-100 px-2.5 py-1.5 rounded-xl border border-slate-200">
                    {{ count($mapComplaints) }} pts
                </span>
            </div>
        </div>

        <div class="rounded-2xl overflow-hidden border border-slate-200 relative">
            <div id="johorHotspotMap" class="w-full h-96 bg-slate-100 z-10"></div>
        </div>

        <!-- Color-coded Map Legend -->
        <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] font-semibold text-slate-600 pt-1">
            <div class="flex flex-wrap items-center gap-4">
                <span class="inline-flex items-center space-x-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 ring-2 ring-amber-200"></span><span>{{ __('jjj.gis.legend_pending') }}</span></span>
                <span class="inline-flex items-center space-x-1.5"><span class="w-3 h-3 rounded-full bg-sky-500 ring-2 ring-sky-200"></span><span>{{ __('jjj.gis.legend_review') }}</span></span>
                <span class="inline-flex items-center space-x-1.5"><span class="w-3 h-3 rounded-full bg-indigo-500 ring-2 ring-indigo-200"></span><span>{{ __('jjj.gis.legend_progress') }}</span></span>
                <span class="inline-flex items-center space-x-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-emerald-200"></span><span>{{ __('jjj.gis.legend_resolved') }}</span></span>
                <span class="inline-flex items-center space-x-1.5 text-rose-700 font-bold"><span class="w-3 h-3 rounded-full bg-rose-600 ring-2 ring-rose-300 animate-pulse"></span><span>{{ __('jjj.gis.legend_sla') }}</span></span>
            </div>
            <span class="text-[10px] text-slate-400">Johor State Bounding Box • Click any pin to inspect & triage</span>
        </div>
    </div>

    <!-- 3. Chart.js Visualizations Section -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Monthly Trend Line Chart (7 cols) -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">{{ __('jjj.admin.trend_title') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('jjj.admin.trend_sub') }}</p>
                </div>
                <span class="text-xs font-bold text-slate-400"><i class="fa-solid fa-calendar-days mr-1"></i> Past 6 Months</span>
            </div>
            <div class="h-72">
                <canvas id="monthlyTrendChart"></canvas>
            </div>
        </div>

        <!-- Category Breakdown Doughnut Chart (5 cols) -->
        <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">{{ __('jjj.admin.category_chart_title') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('jjj.admin.category_chart_sub') }}</p>
                </div>
                <span class="text-xs font-bold text-slate-400"><i class="fa-solid fa-chart-pie mr-1"></i> %</span>
            </div>
            <div class="h-72 flex items-center justify-center">
                <canvas id="categoryDoughnutChart"></canvas>
            </div>
        </div>

        <!-- District Complaints Distribution (Full Width or 12 cols) -->
        <div class="lg:col-span-12 bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">{{ __('jjj.admin.district_chart_title') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('jjj.admin.district_chart_sub') }}</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="districtBarChart"></canvas>
            </div>
        </div>

    </div>

    <!-- 3. Recent Complaints Quick Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">{{ __('jjj.admin.recent_queue_title') }}</h2>
                <p class="text-xs text-slate-400">{{ __('jjj.admin.recent_queue_sub') }}</p>
            </div>
            <a href="{{ route('admin.complaints.index') }}" class="text-xs font-bold text-johor-blue hover:text-johor-dark flex items-center space-x-1">
                <span>{{ __('jjj.admin.view_full_queue') }}</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-6">Case No</th>
                        <th class="py-3.5 px-4">Category</th>
                        <th class="py-3.5 px-4">Landmark / Location</th>
                        <th class="py-3.5 px-4">Assigned Authority</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Date</th>
                        <th class="py-3.5 px-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentComplaints as $c)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6 font-mono font-bold text-slate-900">
                                {{ $c->complaint_no }}
                                @if($c->isSlaBreached())
                                    <span class="inline-flex items-center ml-1 px-1.5 py-0.5 rounded bg-red-600 text-white text-[9px] font-extrabold font-sans">
                                        {{ __('jjj.sla.overdue_badge') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-semibold text-slate-700">
                                {{ $c->category->category_name }}
                            </td>
                            <td class="py-4 px-4 text-slate-600 max-w-xs truncate">
                                <span class="font-bold text-slate-800 block truncate">{{ $c->attraction ? $c->attraction->attraction_name : 'General Public' }}</span>
                                <span class="text-[11px] text-slate-400 block truncate">{{ $c->location }}</span>
                            </td>
                            <td class="py-4 px-4">
                                @if($c->authority)
                                    <span class="font-bold text-slate-700 block truncate">{{ $c->authority->authority_name }}</span>
                                @else
                                    <span class="text-amber-600 bg-amber-50 px-2 py-0.5 rounded text-[10px] font-bold">Unassigned</span>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $c->status_badge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $c->status_badge['dot'] }}"></span>
                                    {{ $c->status_badge['label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-400 whitespace-nowrap">
                                {{ $c->created_at->format('d M, H:i') }}
                            </td>
                            <td class="py-4 px-6 text-right">
                                <a href="{{ route('admin.complaints.show', $c) }}" class="inline-flex items-center space-x-1 bg-slate-100 hover:bg-johor-blue hover:text-white text-slate-700 font-bold px-3 py-1.5 rounded-lg transition text-[11px]">
                                    <span>{{ __('jjj.admin.review') }}</span>
                                    <i class="fa-solid fa-chevron-right text-[9px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-400">No complaints registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        
        // 1. Monthly Trends Chart (Line Chart)
        const trendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($trendChart['labels']) !!},
                datasets: [
                    {
                        label: 'Complaints Received',
                        data: {!! json_encode($trendChart['received']) !!},
                        borderColor: '#002B7F', // Johor Blue
                        backgroundColor: 'rgba(0, 43, 127, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#002B7F',
                        pointRadius: 4,
                    },
                    {
                        label: 'Cases Resolved',
                        data: {!! json_encode($trendChart['resolved']) !!},
                        borderColor: '#10B981', // Emerald
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#10B981',
                        pointRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 12, font: { size: 11, family: 'Plus Jakarta Sans' } }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    }
                }
            }
        });

        // 2. Category Breakdown Chart (Doughnut Chart)
        const catCtx = document.getElementById('categoryDoughnutChart').getContext('2d');
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($categoryChart['labels']) !!},
                datasets: [{
                    data: {!! json_encode($categoryChart['data']) !!},
                    backgroundColor: {!! json_encode($categoryChart['colors']) !!},
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 10, family: 'Plus Jakarta Sans' } }
                    }
                },
                cutout: '65%'
            }
        });

        // 3. District Breakdown Bar Chart
        const distCtx = document.getElementById('districtBarChart').getContext('2d');
        new Chart(distCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($districtChart['labels']) !!},
                datasets: [{
                    label: 'Reported Incidents',
                    data: {!! json_encode($districtChart['data']) !!},
                    backgroundColor: '#DA291C', // Johor Red
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { size: 11 } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { size: 11 } },
                        grid: { display: false }
                    }
                }
            }
        });

        // 4. Johor-Wide GIS Hotspot & Cluster Map
        const mapEl = document.getElementById('johorHotspotMap');
        if (mapEl && typeof window.L !== 'undefined') {
            const allPoints = @json($mapComplaints);
            const gisMap = L.map('johorHotspotMap').setView([1.85, 103.35], 9);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap'
            }).addTo(gisMap);

            let activeLayer = null;
            let currentFilter = 'open';
            let currentMode = 'cluster';

            const statusColors = {
                'Pending': '#F59E0B',
                'Under Review': '#0EA5E9',
                'In Progress': '#6366F1',
                'Resolved': '#10B981'
            };

            const priorityWeights = {
                'Critical': 1.0,
                'High': 0.8,
                'Medium': 0.55,
                'Low': 0.35
            };

            function escapeHtml(str) {
                if (!str) return '';
                return String(str).replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
            }

            function renderGisLayer() {
                if (activeLayer) {
                    gisMap.removeLayer(activeLayer);
                    activeLayer = null;
                }

                const filtered = allPoints.filter(p => {
                    if (currentFilter === 'open') return p.status !== 'Resolved';
                    if (currentFilter === 'overdue') return p.is_sla_overdue;
                    return true;
                });

                const countBadge = document.getElementById('gisPointCountBadge');
                if (countBadge) {
                    countBadge.innerText = `${filtered.length} pt${filtered.length === 1 ? '' : 's'}`;
                }

                if (currentMode === 'heat' && typeof L.heatLayer === 'function') {
                    const heatPoints = filtered.map(p => [
                        p.latitude,
                        p.longitude,
                        p.is_sla_overdue ? 1.0 : (priorityWeights[p.ai_priority] || 0.5)
                    ]);
                    activeLayer = L.heatLayer(heatPoints, {
                        radius: 28,
                        blur: 20,
                        maxZoom: 15,
                        gradient: { 0.25: '#38BDF8', 0.55: '#F59E0B', 0.8: '#EA580C', 1.0: '#DC2626' }
                    }).addTo(gisMap);
                } else {
                    const group = typeof L.markerClusterGroup === 'function'
                        ? L.markerClusterGroup({ maxClusterRadius: 42, spiderfyOnMaxZoom: true, showCoverageOnHover: false })
                        : L.layerGroup();

                    const bounds = [];
                    filtered.forEach(p => {
                        const color = statusColors[p.status] || '#64748B';
                        const ring = p.is_sla_overdue ? 'box-shadow: 0 0 0 4px rgba(225,29,72,0.45); border: 2px solid #fff;' : 'border: 2px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.35);';
                        const icon = L.divIcon({
                            className: '',
                            html: `<div style="width:16px;height:16px;border-radius:9999px;background:${color};${ring}"></div>`,
                            iconSize: [16, 16],
                            iconAnchor: [8, 8]
                        });

                        const marker = L.marker([p.latitude, p.longitude], { icon });
                        const slaHtml = p.is_sla_overdue
                            ? `<div style="margin-top:4px;padding:2px 6px;border-radius:6px;background:#DC2626;color:#fff;font-size:10px;font-weight:700;display:inline-block;">SLA Overdue (+${p.overdue_hours}h)</div>`
                            : '';
                        const dupHtml = p.is_duplicate
                            ? `<span style="margin-left:4px;padding:1px 5px;border-radius:5px;background:#EDE9FE;color:#6D28D9;font-size:10px;font-weight:700;">Linked</span>`
                            : '';

                        marker.bindPopup(`
                            <div style="min-width:210px;font-family:sans-serif;font-size:12px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
                                    <strong style="font-family:monospace;color:#002B7F;">${escapeHtml(p.complaint_no)}</strong>${dupHtml}
                                    <span style="font-size:10px;font-weight:700;color:${color};">${escapeHtml(p.status)}</span>
                                </div>
                                <div style="font-weight:700;color:#0f172a;">${escapeHtml(p.category)} • ${escapeHtml(p.district)}</div>
                                <div style="color:#475569;font-size:11px;margin-top:2px;">${escapeHtml(p.attraction || p.location)}</div>
                                <div style="color:#64748b;font-size:10px;margin-top:2px;">Council: ${escapeHtml(p.authority)}</div>
                                ${slaHtml}
                                <div style="margin-top:8px;padding-top:6px;border-top:1px solid #e2e8f0;">
                                    <a href="${escapeHtml(p.show_url)}" style="color:#002B7F;font-weight:700;text-decoration:none;font-size:11px;">Review & Triage →</a>
                                </div>
                            </div>
                        `);
                        group.addLayer(marker);
                        bounds.push([p.latitude, p.longitude]);
                    });

                    activeLayer = group.addTo(gisMap);
                    if (bounds.length > 0) {
                        gisMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 });
                    }
                }
            }

            document.querySelectorAll('.gis-filter-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    currentFilter = this.getAttribute('data-gis-filter');
                    document.querySelectorAll('.gis-filter-btn').forEach(b => {
                        b.className = 'gis-filter-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition';
                    });
                    this.className = 'gis-filter-btn px-3 py-1.5 rounded-lg bg-johor-blue text-white shadow-sm transition';
                    renderGisLayer();
                });
            });

            document.querySelectorAll('.gis-mode-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    currentMode = this.getAttribute('data-gis-mode');
                    document.querySelectorAll('.gis-mode-btn').forEach(b => {
                        b.className = 'gis-mode-btn px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition';
                    });
                    this.className = 'gis-mode-btn px-3 py-1.5 rounded-lg bg-slate-900 text-white shadow-sm transition';
                    renderGisLayer();
                });
            });

            renderGisLayer();
        }

    });
</script>
@endpush
@endsection
