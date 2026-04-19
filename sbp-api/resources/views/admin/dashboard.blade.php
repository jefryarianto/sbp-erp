@extends('layouts.admin')

@section('title', 'Portfolio Dashboard')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header class="mb-6 border-b border-slate-200 pb-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.2em] text-slate-500">Admin</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight flex items-center gap-4">
                        Portfolio Dashboard
                        @if ($unreadAlertCount > 0)
                            <span class="inline-flex items-center justify-center rounded-full bg-rose-500 text-white text-xs font-semibold px-3 py-1 h-8">
                                {{ $unreadAlertCount }} Alert
                            </span>
                        @endif
                    </h1>
                    <p class="mt-2 text-sm text-slate-600">Overview of project delivery, performance index, and health.</p>
                </div>
                <div class="flex flex-col items-stretch gap-3 md:flex-row md:items-end">
                    <form method="POST" action="{{ route('admin.dashboard.pdf') }}" class="m-0">
                        @csrf
                        <button
                            id="export-portfolio-pdf"
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100"
                        >
                            Export Portfolio PDF
                        </button>
                    </form>

                    @if ($unreadAlertCount > 0)
                        <form method="POST" action="{{ route('admin.alerts.mark-all-read') }}" class="m-0">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 shadow-sm transition hover:bg-rose-100"
                            >
                                Tandai Semua Dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </header>

        <section class="mb-6 rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Executive Summary</h2>
            <p class="mt-2 text-sm leading-7 text-slate-700">{{ $portfolioExecutiveSummary }}</p>
        </section>

        @if (count($alerts) > 0)
            <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold">Recent Alerts</h2>
                <div class="mt-3 space-y-3">
                    @foreach ($alerts as $alert)
                        @php
                            $alertColors = [
                                'danger' => 'border-rose-200 bg-rose-50 text-rose-700',
                                'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
                                'info' => 'border-sky-200 bg-sky-50 text-sky-700',
                                'normal' => 'border-slate-200 bg-slate-50 text-slate-700',
                            ];
                            $levelClass = $alertColors[$alert['alert_level']] ?? $alertColors['normal'];
                        @endphp
                        <div class="rounded-xl border px-4 py-3 {{ $levelClass }}">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1">
                                    <div class="text-xs font-semibold uppercase tracking-wide">
                                        {{ $alert['scope'] }} · {{ $alert['alert_type'] }} · {{ $alert['detected_at'] }}
                                    </div>
                                    <div class="mt-1 text-sm font-semibold">{{ $alert['title'] }}</div>
                                    <div class="mt-1 text-sm">{{ $alert['message'] }}</div>
                                </div>

                                @if (!$alert['is_read'])
                                    <form method="POST" action="{{ route('admin.alerts.mark-read', $alert['id']) }}" class="m-0">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-100"
                                        >
                                            Tandai Dibaca
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mb-6">
            <h2 class="text-lg font-semibold">KPI Cards</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-8">
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Total Projects</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['total_projects'] ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Active Projects</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['active_projects'] ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Completed Projects</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['completed_projects'] ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Total Budget</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['total_budget'] ?? 0), 2, ',', '.') }}</div>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Total Cost</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['total_actual_cost'] ?? 0), 2, ',', '.') }}</div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Average Progress</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['average_progress'] ?? 0), 2, ',', '.') }}%</div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Average SPI</div>
                    <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($summary['average_spi'] ?? 0), 4, ',', '.') }}</div>
                    <div class="mt-2 text-xs font-semibold uppercase tracking-wide {{ ($summary['average_spi_label'] ?? 'Healthy') === 'Critical' ? 'text-rose-600' : (($summary['average_spi_label'] ?? 'Healthy') === 'Warning' ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $summary['average_spi_label'] ?? 'Healthy' }}
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm text-slate-500">Average CPI</div>
                    <div class="mt-2 text-2xl font-semibold">
                        @if (($summary['average_cpi'] ?? null) === null)
                            <span class="text-slate-500">No cost data</span>
                        @else
                            {{ number_format((float) $summary['average_cpi'], 4, ',', '.') }}
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Financial Summary</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Total Revenue</div>
                    <div class="mt-1 text-xl font-semibold text-slate-700">{{ number_format((float) ($financialSummary['total_revenue'] ?? 0), 2, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Total Expenses</div>
                    <div class="mt-1 text-xl font-semibold text-slate-700">{{ number_format((float) ($financialSummary['total_expenses'] ?? 0), 2, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Profit Margin</div>
                    <div class="mt-1 text-xl font-semibold text-slate-700">{{ number_format((float) ($financialSummary['profit_margin'] ?? 0), 2, ',', '.') }}%</div>
                </div>
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">KPI Widgets</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Projects On Track</div>
                    <div class="mt-1 text-xl font-semibold text-slate-700">{{ number_format((float) ($kpiWidgets['projects_on_track'] ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Overdue Daily Reports</div>
                    <div class="mt-1 text-xl font-semibold text-slate-700">{{ number_format((float) ($kpiWidgets['overdue_daily_reports'] ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 px-4 py-3">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Budget Variance</div>
                    <div class="mt-1 text-xl font-semibold text-slate-700">{{ number_format((float) ($kpiWidgets['budget_variance'] ?? 0), 2, ',', '.') }}%</div>
                </div>
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Most Critical Project</h2>
            @if ($mostCriticalProject !== null)
                <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-slate-500">Project</div>
                        <a class="font-medium text-sky-700 hover:underline" href="{{ route('admin.projects.dashboard', ['project' => $mostCriticalProject['project_id']]) }}">{{ $mostCriticalProject['project_name'] ?? 'Unnamed Project' }}</a>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-slate-500">Risk Score</div>
                        <div class="font-semibold">{{ (int) ($mostCriticalProject['risk_score'] ?? 0) }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-slate-500">SPI</div>
                        <div class="font-semibold">{{ number_format((float) ($mostCriticalProject['spi'] ?? 0), 4, ',', '.') }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-slate-500">Status</div>
                        <div class="font-semibold">{{ strtoupper((string) ($mostCriticalProject['status'] ?? 'in_progress')) }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-slate-500">Health</div>
                        <div class="font-semibold uppercase">{{ (string) ($mostCriticalProject['health'] ?? 'warning') }}</div>
                    </div>
                </div>
            @else
                <p class="mt-2 text-sm text-slate-500">No critical project identified.</p>
            @endif
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Portfolio Health</h2>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500">Status</div>
                    <div class="text-xl font-semibold {{ ($portfolioHealth['status'] ?? 'Healthy') === 'Critical' ? 'text-rose-600' : (($portfolioHealth['status'] ?? 'Healthy') === 'Warning' ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $portfolioHealth['status'] ?? 'Healthy' }}
                    </div>
                </div>
                <div>
                    <div class="text-xs uppercase tracking-wide text-slate-500">Avg SPI</div>
                    <div class="text-xl font-semibold">{{ number_format((float) ($portfolioHealth['avg_spi'] ?? 0), 4, ',', '.') }}</div>
                </div>
            </div>
            <p class="mt-3 text-sm text-slate-600">{{ $portfolioHealth['message'] ?? 'Portfolio health summary is unavailable.' }}</p>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Portfolio Trend</h2>
            @php
                $dangerChange = (int) ($portfolioTrend['danger_change'] ?? 0);
                $spiChange = (float) ($portfolioTrend['spi_change'] ?? 0);
                $progressChange = (float) ($portfolioTrend['progress_change'] ?? 0);
                $trendInsight = (string) ($portfolioTrend['insight'] ?? 'stable');

                $dangerArrow = $dangerChange > 0 ? '↑' : ($dangerChange < 0 ? '↓' : '→');
                $spiArrow = $spiChange > 0 ? '↑' : ($spiChange < 0 ? '↓' : '→');
                $progressArrow = $progressChange > 0 ? '↑' : ($progressChange < 0 ? '↓' : '→');

                $dangerClass = $dangerChange > 0 ? 'text-rose-600' : ($dangerChange < 0 ? 'text-emerald-600' : 'text-slate-600');
                $spiClass = $spiChange > 0 ? 'text-emerald-600' : ($spiChange < 0 ? 'text-rose-600' : 'text-slate-600');
                $progressClass = $progressChange > 0 ? 'text-emerald-600' : ($progressChange < 0 ? 'text-rose-600' : 'text-slate-600');
            @endphp

            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Danger Projects</div>
                    <div class="mt-1 text-xl font-semibold {{ $dangerClass }}">{{ $dangerArrow }} {{ number_format((float) $dangerChange, 0, ',', '.') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Average SPI</div>
                    <div class="mt-1 text-xl font-semibold {{ $spiClass }}">{{ $spiArrow }} {{ number_format($spiChange, 4, ',', '.') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Average Progress</div>
                    <div class="mt-1 text-xl font-semibold {{ $progressClass }}">{{ $progressArrow }} {{ number_format($progressChange, 2, ',', '.') }}%</div>
                </div>
            </div>

            <div class="mt-3 text-sm text-slate-600">
                Insight: <span class="font-semibold uppercase tracking-wide text-slate-800">{{ $trendInsight }}</span>
            </div>
        </section>

        <section class="mb-6">
            <h2 class="text-lg font-semibold">Health Summary</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach (['not_started' => 'Not Started', 'excellent' => 'Excellent', 'warning' => 'Warning', 'danger' => 'Danger'] as $key => $label)
                    <div class="rounded-2xl p-5 ring-1 {{ $healthColors[$key] }}">
                        <div class="text-sm font-medium">{{ $label }}</div>
                        <div class="mt-2 text-2xl font-semibold">{{ number_format((float) ($health[$key] ?? 0), 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Project Status</h2>
            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-sm font-semibold text-slate-700">Status Distribution</div>
                    <div class="mt-3">
                        <canvas id="project-status-chart" height="160"></canvas>
                    </div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-sm font-semibold text-slate-700">Resource Utilization</div>
                    <div class="mt-3">
                        <canvas id="resource-utilization-chart" height="160"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Top Risk Projects</h2>
            <div class="mt-3 space-y-2">
                @forelse ($topRiskProjects as $riskProject)
                    @php
                        $riskLevel = strtolower((string) ($riskProject['risk_level'] ?? 'low'));
                        $riskLevelClass = match ($riskLevel) {
                            'critical' => 'bg-rose-100 text-rose-700 ring-rose-200',
                            'high' => 'bg-orange-100 text-orange-700 ring-orange-200',
                            'moderate' => 'bg-amber-100 text-amber-700 ring-amber-200',
                            default => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                        };
                    @endphp
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <a class="font-medium text-sky-700 hover:underline" href="{{ route('admin.projects.dashboard', ['project' => $riskProject['project_id']]) }}">{{ $riskProject['project_name'] ?? 'Unnamed Project' }}</a>
                                <div class="text-xs text-slate-500">SPI {{ number_format((float) ($riskProject['spi'] ?? 0), 4, ',', '.') }} · {{ strtoupper((string) ($riskProject['status'] ?? 'in_progress')) }}</div>
                                @if (!empty($riskProject['recommendations'][0] ?? null))
                                    <div class="mt-1 text-xs text-slate-600">Recommendation: {{ $riskProject['recommendations'][0] }}</div>
                                @endif
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-semibold text-slate-700">Risk Score {{ (int) ($riskProject['risk_score'] ?? 0) }}</div>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide ring-1 {{ $riskLevelClass }}">{{ $riskLevel }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">No risk projects available.</div>
                @endforelse
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Priority Actions</h2>
            <div class="mt-3 space-y-2">
                @forelse ($priorityActions as $priorityProject)
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <a class="font-medium text-sky-700 hover:underline" href="{{ route('admin.projects.dashboard', ['project' => $priorityProject['project_id']]) }}">{{ $priorityProject['project_name'] ?? 'Unnamed Project' }}</a>
                                <div class="text-xs text-slate-500">Risk Score {{ (int) ($priorityProject['risk_score'] ?? 0) }}</div>
                                <div class="mt-1 text-xs text-slate-600">{{ (string) ($priorityProject['top_recommendation'] ?? 'No recommendation available.') }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-semibold text-slate-700">Priority {{ number_format((float) ($priorityProject['priority_score'] ?? 0), 2, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">No priority actions available.</div>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-semibold">Projects</h2>
            <p class="mt-1 text-sm text-slate-500">SPI/CPI and delivery status for each project.</p>

            <div class="mt-4 flex flex-wrap gap-2">
                @foreach (['all' => 'All', 'danger' => 'Danger', 'in_progress' => 'In Progress', 'not_started' => 'Not Started'] as $filterKey => $label)
                    @php
                        $active = $selectedFilter === $filterKey;
                        $count = (int) ($filterCounts[$filterKey] ?? 0);
                    @endphp
                    <a
                        href="{{ route('admin.dashboard', ['filter' => $filterKey]) }}"
                        class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wide {{ $active ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                    >
                        <span>{{ $label }}</span>
                        <span>{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Name</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Progress</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">SPI</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">CPI</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Health</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Risk Score</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Risk Level</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Action Plan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($projects as $project)
                            @php
                                $projectId = (string) ($project['project_id'] ?? '');
                                $projectName = (string) ($project['project_name'] ?? 'Unnamed Project');
                                $projectHealth = (string) ($project['health'] ?? 'warning');
                                $healthClass = $healthColors[$projectHealth] ?? $healthColors['warning'];
                                $riskLevel = strtolower((string) ($project['risk_level'] ?? 'low'));
                                $riskLevelClass = match ($riskLevel) {
                                    'critical' => 'bg-rose-100 text-rose-700 ring-rose-200',
                                    'high' => 'bg-orange-100 text-orange-700 ring-orange-200',
                                    'moderate' => 'bg-amber-100 text-amber-700 ring-amber-200',
                                    default => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                                };
                                $actionPlan = is_array($project['action_plan'] ?? null) ? $project['action_plan'] : [];
                                $week1Plan = is_array($actionPlan['week_1'] ?? null) ? $actionPlan['week_1'] : [];
                                $week2Plan = is_array($actionPlan['week_2'] ?? null) ? $actionPlan['week_2'] : [];
                                $week3Plan = is_array($actionPlan['week_3'] ?? null) ? $actionPlan['week_3'] : [];
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <a
                                        class="font-medium text-sky-700 hover:text-sky-900 hover:underline"
                                        href="{{ route('admin.projects.dashboard', ['project' => $projectId]) }}"
                                    >
                                        {{ $projectName }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ number_format((float) ($project['progress_percent'] ?? 0), 2, ',', '.') }}%</td>
                                <td class="px-4 py-3 text-slate-700">{{ number_format((float) ($project['spi'] ?? 0), 4, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    @if (($project['cpi'] ?? null) === null)
                                        <span class="text-slate-500">{{ $project['cpi_label'] ?? 'No cost data' }}</span>
                                    @else
                                        {{ number_format((float) $project['cpi'], 4, ',', '.') }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ strtoupper((string) ($project['status'] ?? 'active')) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide ring-1 {{ $healthClass }}">
                                        {{ $projectHealth }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ (int) ($project['risk_score'] ?? 0) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide ring-1 {{ $riskLevelClass }}">
                                        {{ $riskLevel }}
                                    </span>
                                    @if (!empty($project['recommendations'][0] ?? null))
                                        <div class="mt-1 text-[11px] text-slate-500">{{ $project['recommendations'][0] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <details class="group">
                                        <summary class="list-none">
                                            <span class="inline-flex cursor-pointer items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                                                Generate Plan
                                            </span>
                                        </summary>
                                        <div class="mt-3 space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                                            @foreach ([
                                                'Week 1' => $week1Plan,
                                                'Week 2' => $week2Plan,
                                                'Week 3' => $week3Plan,
                                            ] as $weekLabel => $weekTasks)
                                                <div>
                                                    <div class="font-semibold text-slate-800">{{ $weekLabel }}</div>
                                                    @if ($weekTasks !== [])
                                                        <ul class="mt-1 list-disc space-y-1 pl-4">
                                                            @foreach ($weekTasks as $task)
                                                                <li>{{ $task }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @else
                                                        <div class="mt-1 text-slate-500">No action defined.</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-6 text-center text-slate-500">No project data available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const status = @json($statusDistribution);
                const resources = @json($resourceUtilization);

                const statusCanvas = document.getElementById('project-status-chart');
                if (statusCanvas && window.Chart) {
                    const labels = Array.isArray(status?.labels) && status.labels.length > 0
                        ? status.labels
                        : ['Aktif', 'Selesai', 'On Hold'];

                    const values = [
                        Number(status?.data?.active ?? 0),
                        Number(status?.data?.completed ?? 0),
                        Number(status?.data?.on_hold ?? 0),
                    ];

                    new Chart(statusCanvas.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels,
                            datasets: [
                                {
                                    data: values,
                                    backgroundColor: ['#0ea5e9', '#22c55e', '#f59e0b'],
                                    borderWidth: 0,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                },
                            },
                        },
                    });
                }

                const resourceCanvas = document.getElementById('resource-utilization-chart');
                if (resourceCanvas && window.Chart) {
                    const resourceLabels = ['Labor', 'Equipment', 'Material'];
                    const resourceValues = [
                        Number(resources?.labor_quantity ?? 0),
                        Number(resources?.equipment_hm_used ?? 0),
                        Number(resources?.material_quantity ?? 0),
                    ];

                    new Chart(resourceCanvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: resourceLabels,
                            datasets: [
                                {
                                    label: `Last ${Number(resources?.period_days ?? 30)} days`,
                                    data: resourceValues,
                                    backgroundColor: ['#38bdf8', '#a78bfa', '#34d399'],
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                },
                            },
                            plugins: {
                                legend: {
                                    display: false,
                                },
                            },
                        },
                    });
                }
            });
        </script>
    </div>
@endsection
