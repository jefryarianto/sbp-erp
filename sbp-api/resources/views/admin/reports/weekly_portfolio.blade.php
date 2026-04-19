@php
    $summary = is_array($summary ?? null) ? $summary : [];
    $portfolioTrend = is_array($portfolioTrend ?? null) ? $portfolioTrend : [];
    $topRiskProjects = is_array($topRiskProjects ?? null) ? $topRiskProjects : [];
    $priorityActions = is_array($priorityActions ?? null) ? $priorityActions : [];
    $recommendationHighlights = is_array($recommendationHighlights ?? null) ? $recommendationHighlights : [];
    $weekFilter = (string) ($weekFilter ?? 'current');
    $insight = (string) ($portfolioTrend['insight'] ?? 'stable');
    $dangerChange = (int) ($portfolioTrend['danger_change'] ?? 0);
    $spiChange = (float) ($portfolioTrend['spi_change'] ?? 0);
    $progressChange = (float) ($portfolioTrend['progress_change'] ?? 0);
@endphp

<x-layout title="Laporan Mingguan Portfolio">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Weekly Portfolio Report</h1>
            <p class="mt-1 text-sm text-gray-600">Executive summary for current portfolio performance</p>
        </div>
        <form method="GET" action="{{ route('admin.reports.weekly-portfolio.pdf') }}" class="m-0">
            <input type="hidden" name="week" value="{{ $weekFilter }}">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Export PDF
            </button>
        </form>
    </div>

    <!-- Week Filter -->
    <x-card>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-semibold text-gray-700">Periode:</span>
            <a href="{{ route('admin.reports.weekly-portfolio', ['week' => 'current']) }}" class="rounded-full px-3 py-1 text-xs font-semibold {{ $weekFilter === 'current' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Minggu Ini</a>
            <a href="{{ route('admin.reports.weekly-portfolio', ['week' => 'previous']) }}" class="rounded-full px-3 py-1 text-xs font-semibold {{ $weekFilter === 'previous' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">Minggu Lalu</a>
        </div>
    </x-card>

    <!-- Executive Summary -->
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-gray-900">Executive Portfolio Summary</h2>
        <div class="mt-3 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-gray-700">
            {{ (string) ($portfolioExecutiveSummary ?? 'Executive summary is not available for this report.') }}
        </div>
    </x-card>

    <!-- KPI Row -->
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-gray-900">KPI Portfolio</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs text-gray-500">Total Proyek</div>
                <div class="text-lg font-semibold">{{ number_format((float) ($summary['total_projects'] ?? 0), 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs text-gray-500">Proyek Aktif</div>
                <div class="text-lg font-semibold">{{ number_format((float) ($summary['active_projects'] ?? 0), 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs text-gray-500">Proyek Selesai</div>
                <div class="text-lg font-semibold">{{ number_format((float) ($summary['completed_projects'] ?? 0), 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs text-gray-500">Rata-rata SPI</div>
                <div class="text-lg font-semibold">{{ number_format((float) ($summary['average_spi'] ?? 0), 2, ',', '.') }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs text-gray-500">Rata-rata CPI</div>
                <div class="text-lg font-semibold">{{ ($summary['average_cpi'] ?? null) !== null ? number_format((float) $summary['average_cpi'], 2, ',', '.') : '-' }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs text-gray-500">Rata-rata Progress</div>
                <div class="text-lg font-semibold">{{ number_format((float) ($summary['average_progress'] ?? 0), 2, ',', '.') }}%</div>
            </div>
        </div>
    </x-card>

    <!-- Portfolio Trend -->
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-gray-900">Trend Portfolio</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs uppercase tracking-wide text-gray-500">Proyek Berisiko</div>
                <div class="mt-1 text-xl font-semibold {{ $dangerChange > 0 ? 'text-red-600' : ($dangerChange < 0 ? 'text-green-600' : '') }}">{{ $dangerChange > 0 ? '+' : '' }}{{ number_format((float) $dangerChange, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs uppercase tracking-wide text-gray-500">Perubahan SPI</div>
                <div class="mt-1 text-xl font-semibold {{ $spiChange > 0 ? 'text-green-600' : ($spiChange < 0 ? 'text-red-600' : '') }}">{{ $spiChange > 0 ? '+' : '' }}{{ number_format($spiChange, 2, ',', '.') }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="text-xs uppercase tracking-wide text-gray-500">Perubahan Progress</div>
                <div class="mt-1 text-xl font-semibold {{ $progressChange > 0 ? 'text-green-600' : ($progressChange < 0 ? 'text-red-600' : '') }}">{{ $progressChange > 0 ? '+' : '' }}{{ number_format($progressChange, 2, ',', '.') }}%</div>
            </div>
        </div>
        <p class="mt-3 text-sm text-gray-600">Insight: <span class="font-semibold uppercase">{{ $insight }}</span></p>
    </x-card>

    <!-- Top Risk Projects -->
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-gray-900">Proyek Berisiko Tinggi</h2>
        @if(count($topRiskProjects) > 0)
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Nama Proyek</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Skor Risiko</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Level Risiko</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">SPI</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($topRiskProjects as $project)
                            <tr>
                                <td class="px-3 py-2">{{ $project['project_name'] ?? 'Unnamed Project' }}</td>
                                <td class="px-3 py-2">{{ number_format((float) ($project['risk_score'] ?? 0), 0, ',', '.') }}</td>
                                <td class="px-3 py-2">{{ strtoupper((string) ($project['risk_level'] ?? '-')) }}</td>
                                <td class="px-3 py-2">{{ number_format((float) ($project['spi'] ?? 0), 2, ',', '.') }}</td>
                                <td class="px-3 py-2">{{ strtoupper((string) ($project['status'] ?? '-')) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state message="Tidak ada proyek berisiko tinggi" />
        @endif
    </x-card>

    <!-- Priority Actions -->
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-gray-900">Aksi Prioritas</h2>
        @if(count($priorityActions) > 0)
            <div class="mt-3 space-y-2">
                @foreach ($priorityActions as $project)
                    <div class="rounded-lg bg-gray-50 px-4 py-3 text-sm">
                        <div class="font-semibold">{{ $project['project_name'] ?? 'Unnamed Project' }}</div>
                        <div class="text-gray-600">{{ (string) ($project['top_recommendation'] ?? 'No recommendation available.') }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state message="Tidak ada aksi prioritas" />
        @endif
    </x-card>

    <!-- Recommendation Highlights -->
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-gray-900">Rekomendasi</h2>
        @if(count($recommendationHighlights) > 0)
            <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-gray-700">
                @foreach ($recommendationHighlights as $highlight)
                    <li>{{ $highlight }}</li>
                @endforeach
            </ul>
        @else
            <x-empty-state message="Tidak ada rekomendasi untuk minggu ini" />
        @endif
    </x-card>
</x-layout>