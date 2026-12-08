@extends('layouts.admin')

@section('title', 'Admin Dashboard & Analytics — JJJ Apps')

@section('content')
<div class="space-y-8">
    
    <!-- Title & Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Tourism Complaint & Analytics Dashboard</h1>
            <p class="text-xs text-slate-500 mt-0.5">High-level operational overview for Johor Tourism Year 2026 heritage preservation.</p>
        </div>
        <div class="flex items-center space-x-3">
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
                <span class="text-[11px] font-bold uppercase tracking-wider">Total Reports</span>
                <i class="fa-solid fa-folder-open text-slate-400"></i>
            </div>
            <p class="text-2xl font-extrabold text-slate-900">{{ number_format($kpis['total']) }}</p>
            <span class="text-[10px] text-slate-400">All registered cases</span>
        </div>

        <!-- Pending -->
        <div class="bg-amber-50/60 rounded-2xl p-4 border border-amber-200 shadow-sm">
            <div class="flex items-center justify-between text-amber-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">Pending</span>
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <p class="text-2xl font-extrabold text-amber-900">{{ number_format($kpis['pending']) }}</p>
            <span class="text-[10px] text-amber-700">Requires triage</span>
        </div>

        <!-- Under Review -->
        <div class="bg-sky-50/60 rounded-2xl p-4 border border-sky-200 shadow-sm">
            <div class="flex items-center justify-between text-sky-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">Under Review</span>
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <p class="text-2xl font-extrabold text-sky-900">{{ number_format($kpis['under_review']) }}</p>
            <span class="text-[10px] text-sky-700">In verification</span>
        </div>

        <!-- In Progress -->
        <div class="bg-indigo-50/60 rounded-2xl p-4 border border-indigo-200 shadow-sm">
            <div class="flex items-center justify-between text-indigo-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">In Progress</span>
                <i class="fa-solid fa-person-digging"></i>
            </div>
            <p class="text-2xl font-extrabold text-indigo-900">{{ number_format($kpis['in_progress']) }}</p>
            <span class="text-[10px] text-indigo-700">Council dispatched</span>
        </div>

        <!-- Resolved -->
        <div class="bg-emerald-50/60 rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <div class="flex items-center justify-between text-emerald-600 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">Resolved</span>
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <p class="text-2xl font-extrabold text-emerald-900">{{ number_format($kpis['resolved']) }}</p>
            <span class="text-[10px] text-emerald-700">Restored & closed</span>
        </div>

        <!-- Resolution Rate -->
        <div class="bg-gradient-to-br from-johor-blue to-johor-dark text-white rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between text-amber-400 mb-2">
                <span class="text-[11px] font-bold uppercase tracking-wider">Clearance</span>
                <i class="fa-solid fa-percent"></i>
            </div>
            <p class="text-2xl font-extrabold text-white">{{ $kpis['resolution_rate'] }}%</p>
            <span class="text-[10px] text-slate-300">Resolution efficiency</span>
        </div>

    </div>

    <!-- 2. Chart.js Visualizations Section -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Monthly Trend Line Chart (7 cols) -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Monthly Inflow vs Resolution Trend</h2>
                    <p class="text-xs text-slate-400">Total complaints lodged against issues successfully rectified</p>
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
                    <h2 class="text-sm font-extrabold text-slate-900">Issue Category Distribution</h2>
                    <p class="text-xs text-slate-400">Classification breakdown of vandalism & defects</p>
                </div>
                <span class="text-xs font-bold text-slate-400"><i class="fa-solid fa-chart-pie mr-1"></i> Share</span>
            </div>
            <div class="h-72 flex items-center justify-center">
                <canvas id="categoryDoughnutChart"></canvas>
            </div>
        </div>

        <!-- District Complaints Distribution (Full Width or 12 cols) -->
        <div class="lg:col-span-12 bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Complaints Volume by District Jurisdiction</h2>
                    <p class="text-xs text-slate-400">Comparison across the 10 administrative districts of Johor</p>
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
                <h2 class="text-base font-extrabold text-slate-900">Recent Complaints Queue</h2>
                <p class="text-xs text-slate-400">Latest incident submissions awaiting review or in active remediation</p>
            </div>
            <a href="{{ route('admin.complaints.index') }}" class="text-xs font-bold text-johor-blue hover:text-johor-dark flex items-center space-x-1">
                <span>View Full Intake Queue</span>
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
                                    <span>Review</span>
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

    });
</script>
@endpush
@endsection
