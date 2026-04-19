<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $project->name }} - Project Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    @php
        $dashboardAlerts = is_array($dashboard['alerts'] ?? null) ? $dashboard['alerts'] : [];
        $costBreakdown = is_array($dashboard['cost_breakdown'] ?? null) ? $dashboard['cost_breakdown'] : [];
        $curvePoints = is_array($progressCurve['curve'] ?? null) ? $progressCurve['curve'] : [];
        $forecast = is_array($progressCurve['forecast'] ?? null) ? $progressCurve['forecast'] : [];
        $projectHealth = is_array($dashboard['project_health'] ?? null) ? $dashboard['project_health'] : [];
        $totalBreakdown = (float) ($costBreakdown['material'] ?? 0) + (float) ($costBreakdown['labor'] ?? 0) + (float) ($costBreakdown['equipment'] ?? 0);
        $alertColors = [
            'danger' => 'border-rose-200 bg-rose-50 text-rose-700',
            'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
            'good' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'info' => 'border-sky-200 bg-sky-50 text-sky-700',
            'normal' => 'border-slate-200 bg-slate-50 text-slate-700',
        ];
        $healthTone = $projectHealth['tone'] ?? 'normal';
        $chartLabels = array_map(static fn ($point) => $point['date'] ?? '-', $curvePoints);
        $plannedProgress = array_map(static fn ($point) => (float) ($point['planned_progress'] ?? 0), $curvePoints);
        $actualProgress = array_map(static fn ($point) => (float) ($point['actual_progress'] ?? 0), $curvePoints);
        $plannedCost = array_map(static fn ($point) => (float) ($point['planned_cost'] ?? 0), $curvePoints);
        $actualCost = array_map(static fn ($point) => (float) ($point['actual_cost'] ?? 0), $curvePoints);
        $forecastVariance = $forecast['variance'] ?? null;
        $forecastLabel = $forecastVariance === null ? null : ((float) $forecastVariance > 0 ? 'Under Budget' : ((float) $forecastVariance < 0 ? 'Over Budget' : 'On Budget'));
        $prediction = is_array($dashboard['prediction'] ?? null) ? $dashboard['prediction'] : [];
        $recommendations = is_array($dashboard['recommendations'] ?? null) ? $dashboard['recommendations'] : [];
        $riskTrend = is_array($riskTrend ?? null) ? $riskTrend : [];
        $riskTrendPoints = is_array($riskTrend['trend'] ?? null) ? $riskTrend['trend'] : [];
        $riskTrendLabels = array_map(static fn ($point) => $point['snapshot_date'] ?? '-', $riskTrendPoints);
        $riskTrendScores = array_map(static fn ($point) => (float) ($point['risk_score'] ?? 0), $riskTrendPoints);
        $riskHasTrendData = $riskTrendPoints !== [];
        $latestRiskPoint = $riskHasTrendData ? $riskTrendPoints[count($riskTrendPoints) - 1] : null;
        $riskScoreCurrent = $riskTrendPoints !== []
            ? (int) (($riskTrendPoints[count($riskTrendPoints) - 1]['risk_score'] ?? 0))
            : 0;
        $riskLevelCurrent = strtolower((string) ($latestRiskPoint['risk_level'] ?? 'unknown'));
        $riskLevelLabel = $latestRiskPoint === null ? 'No Data' : ucwords(str_replace('_', ' ', $riskLevelCurrent));
        $riskLevelClass = match ($riskLevelCurrent) {
            'critical', 'high' => 'border-rose-200 bg-rose-50 text-rose-700',
            'moderate', 'medium' => 'border-amber-200 bg-amber-50 text-amber-700',
            'low' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
        $riskSpiCurrent = $latestRiskPoint !== null ? ($latestRiskPoint['spi'] ?? null) : null;
        $riskCpiCurrent = $latestRiskPoint !== null ? ($latestRiskPoint['cpi'] ?? null) : null;
        $riskChange = $riskTrend['change'] ?? null;
        $riskInsight = (string) ($riskTrend['insight'] ?? 'No risk insight available yet.');
        $riskAlertLevel = $riskTrend['risk_alert_level'] ?? null;
        $riskAlertMessage = $riskTrend['risk_alert_message'] ?? null;
        $riskCanShowAlert = count($riskTrendPoints) >= 2 && is_string($riskAlertLevel) && is_string($riskAlertMessage);
        $riskAlertClass = match ((string) $riskAlertLevel) {
            'danger' => 'border-rose-200 bg-rose-50 text-rose-700',
            'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
            'good' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
        $riskArrow = $riskChange === null ? '→' : ((float) $riskChange > 0 ? '↑' : ((float) $riskChange < 0 ? '↓' : '→'));
        $riskDirection = $riskChange === null ? 'zero' : ((float) $riskChange > 0 ? 'up' : ((float) $riskChange < 0 ? 'down' : 'zero'));
        $riskDirectionLabel = match ($riskDirection) {
            'up' => 'Increasing',
            'down' => 'Improving',
            default => 'Stable',
        };
        $riskChangeDisplay = $riskChange === null
            ? '—'
            : sprintf('%s%s', (float) $riskChange > 0 ? '+' : '', number_format((float) $riskChange, 2, '.', ','));
        $riskChangeClass = $riskChange === null
            ? 'text-slate-600'
            : ((float) $riskChange > 0 ? 'text-rose-600' : ((float) $riskChange < 0 ? 'text-emerald-600' : 'text-slate-600'));
        $delayRisk = strtolower((string) ($prediction['delay_risk'] ?? 'low'));
        $riskToneClass = match ($delayRisk) {
            'high' => 'border-rose-200 bg-rose-50 text-rose-700',
            'medium' => 'border-amber-200 bg-amber-50 text-amber-700',
            default => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        };
        $projectStatus = (float) ($dashboard['progress_percent'] ?? 0) >= 100 ? 'COMPLETED' : 'ACTIVE';
        $plannedCostBaseline = (float) ($dashboard['rap_total'] ?? 0);
        $actualCostCurrent = (float) ($dashboard['actual_cost'] ?? 0);
        $savingsPercentage = $plannedCostBaseline > 0
            ? (($plannedCostBaseline - $actualCostCurrent) / $plannedCostBaseline) * 100
            : null;
        $savingsValueClass = $savingsPercentage !== null && $savingsPercentage > 0
            ? 'text-emerald-600'
            : 'text-slate-900';
        $varianceValue = array_key_exists('variance', $forecast) ? $forecast['variance'] : null;
        $varianceValueClass = $varianceValue === null
            ? 'text-slate-900'
            : ((float) $varianceValue > 0
                ? 'text-emerald-600'
                : ((float) $varianceValue < 0 ? 'text-rose-600' : 'text-slate-900'));
        $varianceSubtext = $varianceValue === null
            ? '—'
            : ((float) $varianceValue > 0
                ? 'Under budget'
                : ((float) $varianceValue < 0 ? 'Over budget' : 'On budget'));
        $varianceBadgeClass = $varianceValue === null
            ? 'border-slate-200 bg-slate-100 text-slate-600'
            : ((float) $varianceValue > 0
                ? 'border-emerald-200 bg-emerald-100 text-emerald-700'
                : ((float) $varianceValue < 0
                    ? 'border-rose-200 bg-rose-100 text-rose-700'
                    : 'border-slate-200 bg-slate-100 text-slate-600'));
    @endphp

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header class="mb-6 flex flex-col gap-3 border-b border-slate-200 pb-5 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.2em] text-slate-500">Admin / Projects</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">{{ $project->name }} Dashboard</h1>
                <p class="mt-2 text-sm text-slate-600">Project analytics powered by existing ERP dashboard APIs.</p>
            </div>

            <div class="flex flex-col items-stretch gap-3 md:items-end">
                <form
                    id="export-dashboard-pdf-form"
                    method="POST"
                    action="{{ route('admin.projects.dashboard.pdf', ['project' => $project->getKey()]) }}"
                    class="m-0"
                >
                    @csrf
                    <input type="hidden" name="logo_path" value="images/company-logo.png">
                    <input type="hidden" name="progress_chart_image" id="progress-chart-image-input" value="">
                    <input type="hidden" name="cost_chart_image" id="cost-chart-image-input" value="">
                    <input type="hidden" name="risk_chart_image" id="risk-chart-image-input" value="">
                    <button
                        id="export-dashboard-pdf"
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-100"
                    >
                        Export PDF Report
                    </button>
                </form>

                <div class="rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-slate-200">
                    <div class="text-xs uppercase tracking-wide text-slate-500">Project ID</div>
                    <div class="mt-1 break-all font-mono text-sm text-slate-700">{{ $project->getKey() }}</div>
                </div>
            </div>

            <div class="rounded-xl border px-4 py-3 shadow-sm ring-1 ring-slate-200 {{ $projectStatus === 'COMPLETED' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-sky-200 bg-sky-50 text-sky-700' }}">
                <div class="text-xs uppercase tracking-wide">Project Status</div>
                <div class="mt-1 text-sm font-semibold">{{ $projectStatus }}</div>
            </div>
        </header>

        @if (! empty($dashboard['warning']))
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                {{ $dashboard['warning'] }}
            </div>
        @endif

        <section class="mb-6">
            <div class="mb-4">
                <h2 class="text-lg font-semibold">KPI Summary</h2>
                <p class="text-sm text-slate-500">Core project dashboard metrics.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm font-medium text-slate-500">RAP Total</div>
                    <div class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format((float) ($dashboard['rap_total'] ?? 0), 2, '.', ',') }}</div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm font-medium text-slate-500">Actual Cost</div>
                    <div class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format((float) ($dashboard['actual_cost'] ?? 0), 2, '.', ',') }}</div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="text-sm font-medium text-slate-500">Progress %</div>
                    <div class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format((float) ($dashboard['progress_percent'] ?? 0), 2, '.', ',') }}%</div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="flex items-center gap-2 text-sm font-medium text-slate-500">
                        <span>SPI</span>
                        <span class="inline-flex h-4 w-4 cursor-help items-center justify-center rounded-full border border-slate-300 text-[10px] font-semibold text-slate-500" title="Schedule Performance Index">i</span>
                    </div>
                    <div class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format((float) ($dashboard['spi'] ?? 0), 4, '.', ',') }}</div>
                    <div class="mt-2 text-xs font-medium uppercase tracking-wide text-slate-500">{{ $dashboard['spi_label'] ?? '—' }}</div>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="flex items-center gap-2 text-sm font-medium text-slate-500">
                        <span>CPI</span>
                        <span class="inline-flex h-4 w-4 cursor-help items-center justify-center rounded-full border border-slate-300 text-[10px] font-semibold text-slate-500" title="Cost Performance Index">i</span>
                    </div>
                    <div class="mt-3 text-2xl font-semibold text-slate-900">{{ number_format((float) ($dashboard['cpi'] ?? 0), 4, '.', ',') }}</div>
                    <div class="mt-2 text-xs font-medium uppercase tracking-wide text-slate-500">{{ $dashboard['cpi_label'] ?? '—' }}</div>
                    @if (! empty($dashboard['cpi_note']))
                        <div class="mt-1 text-[11px] font-medium text-amber-600">{{ $dashboard['cpi_note'] }}</div>
                    @endif
                </div>

                <div class="rounded-2xl border p-5 shadow-sm ring-1 ring-slate-200 {{ $alertColors[$healthTone] ?? $alertColors['normal'] }}">
                    <div class="text-sm font-medium">Project Health</div>
                    <div class="mt-3 text-2xl font-semibold">{{ $projectHealth['status'] ?? 'Unknown' }}</div>
                    <div class="mt-2 text-sm">{{ $projectHealth['message'] ?? 'No health summary available.' }}</div>
                </div>
            </div>
        </section>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-semibold">Cross Project Benchmark</h2>
            <div class="mt-3">
                <div class="mb-4 rounded-xl border p-4 {{ $benchmark['status'] === 'danger' ? 'border-rose-200 bg-rose-50 text-rose-700' : ($benchmark['status'] === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-700' : ($benchmark['status'] === 'good' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-50 text-slate-700')) }}">
                    <div class="text-xs font-semibold uppercase tracking-wide">Benchmark Summary</div>
                    <div class="mt-1 text-sm font-semibold">{{ $benchmark['summary_text'] }}</div>
                </div>

                <div class="grid gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Risk Rank</div>
                        <div class="mt-1 text-xl font-semibold text-slate-900">
                            #{{ $benchmark['risk_rank'] ?? '-' }} / {{ $benchmark['total_projects_in_comparison'] }}
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">SPI Rank</div>
                        <div class="mt-1 text-xl font-semibold text-slate-900">
                            #{{ $benchmark['spi_rank'] ?? '-' }} / {{ $benchmark['total_projects_in_comparison'] }}
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">CPI Rank</div>
                        <div class="mt-1 text-xl font-semibold text-slate-900">
                            #{{ $benchmark['cpi_rank'] ?? '-' }} / {{ $benchmark['total_projects_in_comparison'] }}
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Progress Rank</div>
                        <div class="mt-1 text-xl font-semibold text-slate-900">
                            #{{ $benchmark['progress_rank'] ?? '-' }} / {{ $benchmark['total_projects_in_comparison'] }}
                        </div>
                    </div>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">vs Avg SPI</div>
                        <div class="mt-1 text-sm font-semibold {{ $benchmark['vs_avg_spi'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $benchmark['vs_avg_spi'] >= 0 ? '+' : '' }}{{ number_format($benchmark['vs_avg_spi'], 4) }}
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">vs Avg CPI</div>
                        <div class="mt-1 text-sm font-semibold {{ $benchmark['vs_avg_cpi'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $benchmark['vs_avg_cpi'] >= 0 ? '+' : '' }}{{ number_format($benchmark['vs_avg_cpi'], 4) }}
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">vs Avg Progress</div>
                        <div class="mt-1 text-sm font-semibold {{ $benchmark['vs_avg_progress'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $benchmark['vs_avg_progress'] >= 0 ? '+' : '' }}{{ number_format($benchmark['vs_avg_progress'], 2) }}%
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="mb-6 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Alerts</h2>
                    <p class="text-sm text-slate-500">Alert messages grouped by current level.</p>
                </div>

                <div class="space-y-3">
                    @forelse ($dashboardAlerts as $alert)
                        @php $level = $alert['level'] ?? 'normal'; @endphp
                        <div class="rounded-xl border px-4 py-3 {{ $alertColors[$level] ?? $alertColors['normal'] }}">
                            <div class="text-xs font-semibold uppercase tracking-wide">
                                {{ str_replace('_', ' ', $alert['type'] ?? '-') }} · {{ str_replace('_', ' ', $level) }}
                            </div>
                            <div class="mt-2 text-sm">{{ $alert['message'] ?? '-' }}</div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">No alerts.</div>
                    @endforelse
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Cost Breakdown</h2>
                    <p class="text-sm text-slate-500">Material, labor, and equipment totals.</p>
                </div>

                <div class="space-y-4">
                    @foreach (['material' => 'Material', 'labor' => 'Labor', 'equipment' => 'Equipment'] as $key => $label)
                        @php
                            $value = (float) ($costBreakdown[$key] ?? 0);
                            $percentage = $totalBreakdown > 0 ? ($value / $totalBreakdown) * 100 : 0;
                            $barColor = match ($key) {
                                'material' => 'bg-sky-500',
                                'labor' => 'bg-emerald-500',
                                default => 'bg-amber-500',
                            };
                        @endphp
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <div class="text-sm font-medium text-slate-700">{{ $label }}</div>
                                <div class="text-sm text-slate-600">{{ number_format($value, 2, '.', ',') }} · {{ number_format($percentage, 2, '.', ',') }}%</div>
                            </div>
                            <div class="h-3 rounded-full bg-slate-100">
                                <div class="h-3 rounded-full {{ $barColor }}" style="width: {{ $percentage > 0 ? max($percentage, 6) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="mb-6 grid gap-6 xl:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Predictive Risk</h2>
                    <p class="text-sm text-slate-500">Prediksi skor risiko periode berikutnya berdasarkan tren historis</p>
                </div>

                @if ($predictiveRisk['predicted_next_risk_score'] !== null)
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-xs uppercase tracking-wide text-slate-500">Predicted Risk Score</div>
                            <div class="mt-1 text-xl font-semibold text-slate-900">{{ $predictiveRisk['predicted_next_risk_score'] }}</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-xs uppercase tracking-wide text-slate-500">Trend Direction</div>
                            <div class="mt-1 text-sm font-semibold {{ $predictiveRisk['trend_direction'] === 'up' ? 'text-rose-700' : ($predictiveRisk['trend_direction'] === 'down' ? 'text-emerald-700' : 'text-slate-700') }}">
                                {{ strtoupper($predictiveRisk['trend_direction']) }}
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-xs uppercase tracking-wide text-slate-500">Predicted Level</div>
                            <div class="mt-1 text-sm font-semibold">
                                {{ strtoupper($predictiveRisk['predicted_next_risk_level']) }}
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="text-xs uppercase tracking-wide text-slate-500">Confidence</div>
                            <div class="mt-1 text-sm font-semibold">
                                {{ strtoupper($predictiveRisk['confidence']) }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 rounded-xl border p-4 {{ $predictiveRisk['trend_direction'] === 'up' ? 'border-rose-200 bg-rose-50 text-rose-700' : ($predictiveRisk['trend_direction'] === 'down' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-50 text-slate-700') }}">
                        <div class="text-xs font-semibold uppercase tracking-wide">Forecast Message</div>
                        <div class="mt-1 text-sm font-semibold">{{ $predictiveRisk['message'] }}</div>
                    </div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        {{ $predictiveRisk['message'] }}
                    </div>
                @endif
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Risk Trend</h2>
                    <p class="text-sm text-slate-500">Track how project risk changes over time</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Current Risk</div>
                        <div class="mt-1 text-[11px] font-medium uppercase tracking-wide text-slate-400">Current Risk Score</div>
                        <div class="mt-1 text-2xl font-semibold text-slate-900">{{ $riskHasTrendData ? number_format((float) $riskScoreCurrent, 0, '.', ',') : '—' }}</div>
                        <div class="mt-2 inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide {{ $riskLevelClass }}">{{ $riskLevelLabel }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Change</div>
                        <div class="mt-1 text-2xl font-semibold {{ $riskChangeClass }}">
                            {{ $riskArrow }}
                            {{ $riskChangeDisplay }}
                        </div>
                        <div class="mt-2 text-xs font-semibold uppercase tracking-wide {{ $riskChangeClass }}">{{ $riskDirectionLabel }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs uppercase tracking-wide text-slate-500">Performance</div>
                        <div class="mt-1 text-sm font-semibold text-slate-900">SPI: {{ $riskSpiCurrent !== null ? number_format((float) $riskSpiCurrent, 4, '.', ',') : '—' }}</div>
                        <div class="mt-1 text-sm font-semibold text-slate-900">CPI: {{ $riskCpiCurrent !== null ? number_format((float) $riskCpiCurrent, 4, '.', ',') : '—' }}</div>
                    </div>
                </div>

                @if ($riskCanShowAlert)
                    <div class="mt-4 rounded-xl border px-4 py-3 {{ $riskAlertClass }}">
                        <div class="text-xs font-semibold uppercase tracking-wide">Risk Spike Alert</div>
                        <div class="mt-1 text-sm font-medium">{{ $riskAlertMessage }}</div>
                    </div>
                @endif

                <div class="mt-4 rounded-xl bg-slate-50 p-4">
                    @if ($riskHasTrendData)
                        <canvas id="project-risk-trend-chart" height="120"></canvas>
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[11px] font-medium text-slate-600">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-300"></span>Low (0–24)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-300"></span>Moderate (25–49)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-orange-300"></span>High (50–74)</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-300"></span>Critical (75–100)</span>
                        </div>
                    @else
                        <div class="rounded-lg border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-500">
                            Not enough historical data to display risk trend.
                        </div>
                    @endif
                </div>

                <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Risk Insight</div>
                    <div class="mt-2 text-sm text-indigo-900">{{ $riskInsight }}</div>
                </div>

                @if ($riskHasTrendData)
                    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left text-slate-600">
                                <tr>
                                    <th class="px-3 py-2 font-semibold">Date</th>
                                    <th class="px-3 py-2 font-semibold">Risk Score</th>
                                    <th class="px-3 py-2 font-semibold">Risk Level</th>
                                    <th class="px-3 py-2 font-semibold">SPI</th>
                                    <th class="px-3 py-2 font-semibold">CPI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white text-slate-700">
                                @foreach ($riskTrendPoints as $point)
                                    <tr>
                                        <td class="px-3 py-2">{{ (string) ($point['snapshot_date'] ?? '-') }}</td>
                                        <td class="px-3 py-2 font-medium">{{ number_format((float) ($point['risk_score'] ?? 0), 0, '.', ',') }}</td>
                                        <td class="px-3 py-2">{{ ucwords(str_replace('_', ' ', (string) ($point['risk_level'] ?? '-'))) }}</td>
                                        <td class="px-3 py-2">{{ array_key_exists('spi', $point) && $point['spi'] !== null ? number_format((float) $point['spi'], 4, '.', ',') : '—' }}</td>
                                        <td class="px-3 py-2">{{ array_key_exists('cpi', $point) && $point['cpi'] !== null ? number_format((float) $point['cpi'], 4, '.', ',') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Predictive Insight</h2>
                    <p class="text-sm text-slate-500">Early indication of schedule delay risk.</p>
                </div>

                <div class="rounded-xl border p-4 {{ $riskToneClass }}">
                    <div class="text-xs font-semibold uppercase tracking-wide">Delay Risk</div>
                    <div class="mt-1 text-lg font-semibold">{{ strtoupper($delayRisk) }}</div>
                    <div class="mt-3 text-sm">
                        <span class="font-medium">Delay Gap:</span>
                        {{ number_format((float) ($prediction['delay_gap'] ?? 0), 2, '.', ',') }}
                    </div>
                    <div class="mt-2 text-sm">{{ $prediction['message'] ?? 'No predictive message available.' }}</div>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Recommendations</h2>
                    <p class="text-sm text-slate-500">Actionable suggestions based on current dashboard metrics.</p>
                </div>

                <div class="space-y-3">
                    @forelse ($recommendations as $recommendation)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                            • {{ (string) $recommendation }}
                        </div>
                    @empty
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            No recommendations right now. Project is performing within expected range.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="mb-6 grid gap-6 xl:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Progress Chart</h2>
                    <p class="text-sm text-slate-500">Planned versus actual progress trend.</p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <canvas id="project-progress-chart" height="120"></canvas>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Cost Chart</h2>
                    <p class="text-sm text-slate-500">Planned versus actual cost trend.</p>
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <canvas id="project-cost-chart" height="120"></canvas>
                </div>
            </section>

        </div>

        <section class="mb-6 mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="mb-4">
                <h2 class="text-lg font-semibold">Forecast</h2>
                <p class="text-sm text-slate-500">Estimate at completion and remaining cost.</p>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
                <div class="min-h-[160px] rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <div class="flex min-h-full flex-col justify-between">
                        <div>
                            <div class="mb-2 text-xs font-medium tracking-wide text-slate-400">EAC</div>
                            <div class="mb-4 text-3xl font-extrabold tracking-tight text-slate-900">{{ isset($forecast['eac']) && $forecast['eac'] !== null ? number_format((float) $forecast['eac'], 2, '.', ',') : '—' }}</div>
                        </div>
                        <div class="text-xs font-medium text-slate-400">Estimate at Completion</div>
                    </div>
                </div>

                <div class="min-h-[160px] rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <div class="flex min-h-full flex-col justify-between">
                        <div>
                            <div class="mb-2 text-xs font-medium tracking-wide text-slate-400">ETC</div>
                            <div class="mb-4 text-3xl font-extrabold tracking-tight text-slate-900">{{ isset($forecast['etc']) && $forecast['etc'] !== null ? number_format((float) $forecast['etc'], 2, '.', ',') : '—' }}</div>
                        </div>
                        <div class="text-xs font-medium text-slate-400">Estimate to Complete</div>
                    </div>
                </div>

                <div class="min-h-[160px] rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <div class="flex min-h-full flex-col justify-between">
                        <div>
                            <div class="mb-2 text-xs font-medium tracking-wide text-slate-400">Savings %</div>
                            <div class="mb-4 text-3xl font-extrabold tracking-tight {{ $savingsPercentage !== null && $savingsPercentage > 0 ? 'font-semibold text-green-600' : 'text-slate-900' }}">{{ $savingsPercentage !== null ? number_format((float) $savingsPercentage, 2, '.', ',').'%' : '—' }}</div>
                        </div>
                        <div class="text-xs font-medium text-slate-400">Budget efficiency indicator</div>
                    </div>
                </div>

                <div class="min-h-[160px] rounded-2xl border border-emerald-200 bg-emerald-50/40 p-6 shadow-sm">
                    <div class="flex min-h-full flex-col justify-between">
                        <div>
                            <div class="mb-2 text-xs font-medium tracking-wide text-slate-400">Variance</div>
                            <div class="mb-4 text-3xl font-extrabold tracking-tight {{ $varianceValue !== null && (float) $varianceValue > 0 ? 'text-green-600' : ($varianceValue !== null && (float) $varianceValue < 0 ? 'text-rose-600' : 'text-slate-900') }}">{{ $varianceValue !== null ? number_format((float) $varianceValue, 2, '.', ',') : '—' }}</div>
                        </div>
                        <div>
                            <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold uppercase tracking-wide {{ $varianceBadgeClass }}">
                                {{ strtoupper($varianceSubtext) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="mb-4">
                <h2 class="text-lg font-semibold">RAP Item Drilldown</h2>
                <p class="text-sm text-slate-500">Detailed RAP item performance.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-3 py-3 font-medium">Code</th>
                            <th class="px-3 py-3 font-medium">Description</th>
                            <th class="px-3 py-3 font-medium">Planned Volume</th>
                            <th class="px-3 py-3 font-medium">Actual Volume</th>
                            <th class="px-3 py-3 font-medium">Progress %</th>
                            <th class="px-3 py-3 font-medium">Planned Cost</th>
                            <th class="px-3 py-3 font-medium">Actual Cost</th>
                            <th class="px-3 py-3 font-medium">Variance Cost</th>
                            <th class="px-3 py-3 font-medium">Status</th>
                            <th class="px-3 py-3 font-medium">Cost Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($rapItems as $item)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-3 py-3 font-medium text-slate-900">{{ $item['code'] ?? '-' }}</td>
                                <td class="px-3 py-3 text-slate-700">{{ $item['description'] ?? '-' }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format((float) ($item['planned_volume'] ?? 0), 4, '.', ',') }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format((float) ($item['actual_volume'] ?? 0), 4, '.', ',') }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format((float) ($item['progress_percent'] ?? 0), 2, '.', ',') }}%</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format((float) ($item['planned_cost'] ?? 0), 2, '.', ',') }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format((float) ($item['actual_cost'] ?? 0), 2, '.', ',') }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ number_format((float) ($item['variance_cost'] ?? 0), 2, '.', ',') }}</td>
                                @php
                                    $statusText = (string) ($item['status'] ?? '-');
                                    $statusColor = match ($statusText) {
                                        'completed' => 'bg-emerald-100 text-emerald-700',
                                        'near_complete', 'in_progress' => 'bg-amber-100 text-amber-700',
                                        default => 'bg-rose-100 text-rose-700',
                                    };
                                @endphp
                                <td class="px-3 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusColor }}">{{ str_replace('_', ' ', $statusText) }}</span></td>
                                <td class="px-3 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ ($item['cost_status'] ?? '') === 'over_budget' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">{{ str_replace('_', ' ', $item['cost_status'] ?? '-') }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-3 py-8 text-center text-slate-500">No RAP items found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        const progressChartCanvas = document.getElementById('project-progress-chart');
        const costChartCanvas = document.getElementById('project-cost-chart');
        const riskTrendChartCanvas = document.getElementById('project-risk-trend-chart');
        const exportPdfButton = document.getElementById('export-dashboard-pdf');
        const exportPdfForm = document.getElementById('export-dashboard-pdf-form');
        const progressChartImageInput = document.getElementById('progress-chart-image-input');
        const costChartImageInput = document.getElementById('cost-chart-image-input');

        if (progressChartCanvas) {
            new Chart(progressChartCanvas, {
                type: 'line',
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        {
                            label: 'Planned Progress',
                            data: @json($plannedProgress),
                            borderColor: '#0ea5e9',
                            backgroundColor: 'rgba(14, 165, 233, 0.15)',
                            tension: 0.3,
                            fill: true,
                        },
                        {
                            label: 'Actual Progress',
                            data: @json($actualProgress),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.15)',
                            tension: 0.3,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                    },
                    scales: {
                        y: {
                            min: 0,
                            max: 100,
                            ticks: {
                                callback: (value) => `${value}%`,
                            },
                        },
                    },
                },
            });
        }

        if (costChartCanvas) {
            new Chart(costChartCanvas, {
                type: 'line',
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        {
                            label: 'Planned Cost',
                            data: @json($plannedCost),
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.15)',
                            tension: 0.3,
                            borderDash: [6, 6],
                            fill: true,
                        },
                        {
                            label: 'Actual Cost',
                            data: @json($actualCost),
                            borderColor: '#f43f5e',
                            backgroundColor: 'rgba(244, 63, 94, 0.15)',
                            tension: 0.3,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                    },
                },
            });
        }

        if (riskTrendChartCanvas) {
            const riskZoneBackgroundPlugin = {
                id: 'riskZoneBackgroundPlugin',
                beforeDraw(chart) {
                    const { ctx, chartArea, scales } = chart;

                    if (!chartArea || !scales?.y) {
                        return;
                    }

                    const zones = [
                        { min: 0, max: 24, color: 'rgba(16, 185, 129, 0.08)' },
                        { min: 25, max: 49, color: 'rgba(245, 158, 11, 0.08)' },
                        { min: 50, max: 74, color: 'rgba(249, 115, 22, 0.08)' },
                        { min: 75, max: 100, color: 'rgba(244, 63, 94, 0.08)' },
                    ];

                    ctx.save();

                    for (const zone of zones) {
                        const yStart = scales.y.getPixelForValue(zone.max);
                        const yEnd = scales.y.getPixelForValue(zone.min);
                        const top = Math.min(yStart, yEnd);
                        const height = Math.abs(yEnd - yStart);

                        ctx.fillStyle = zone.color;
                        ctx.fillRect(chartArea.left, top, chartArea.right - chartArea.left, height);
                    }

                    ctx.restore();
                },
            };

            new Chart(riskTrendChartCanvas, {
                type: 'line',
                plugins: [riskZoneBackgroundPlugin],
                data: {
                    labels: @json($riskTrendLabels),
                    datasets: [
                        {
                            label: 'Risk Score',
                            data: @json($riskTrendScores),
                            borderColor: '#dc2626',
                            backgroundColor: 'rgba(220, 38, 38, 0.12)',
                            tension: 0.35,
                            pointRadius: 3,
                            pointHoverRadius: 4,
                            fill: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                    },
                    scales: {
                        x: {
                            grid: {
                                color: 'rgba(148, 163, 184, 0.12)',
                            },
                        },
                        y: {
                            min: 0,
                            max: 100,
                            grid: {
                                color: 'rgba(148, 163, 184, 0.12)',
                            },
                            ticks: {
                                stepSize: 20,
                            },
                        },
                    },
                },
            });
        }

        if (exportPdfForm && exportPdfButton) {
            exportPdfForm.addEventListener('submit', function () {
                if (progressChartImageInput && progressChartCanvas && typeof progressChartCanvas.toDataURL === 'function') {
                    progressChartImageInput.value = progressChartCanvas.toDataURL('image/png');
                }

                if (costChartImageInput && costChartCanvas && typeof costChartCanvas.toDataURL === 'function') {
                    costChartImageInput.value = costChartCanvas.toDataURL('image/png');
                }

                const riskChartImageInput = document.getElementById('risk-chart-image-input');
                if (riskChartImageInput && riskTrendChartCanvas && typeof riskTrendChartCanvas.toDataURL === 'function') {
                    riskChartImageInput.value = riskTrendChartCanvas.toDataURL('image/png');
                }
            });
        }
    </script>
</body>
</html>