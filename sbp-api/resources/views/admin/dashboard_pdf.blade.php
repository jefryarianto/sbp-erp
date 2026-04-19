<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Portfolio Dashboard PDF</title>
    <style>
        @page {
            margin: 24mm 14mm 20mm 14mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.5;
        }

        h1,
        h2,
        p {
            margin: 0;
        }

        .page {
            min-height: 250mm;
            position: relative;
            padding-bottom: 14mm;
        }

        .header {
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .title {
            font-size: 20px;
            color: #0f4fa8;
            font-weight: 800;
        }

        .subtitle {
            color: #64748b;
            font-size: 11px;
            margin-top: 2px;
        }

        .executive-box {
            margin-top: 10px;
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            border-radius: 8px;
            padding: 11px;
            color: #1e293b;
            line-height: 1.65;
        }

        .section {
            margin-top: 16px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 12px;
            font-weight: 800;
            color: #0f4fa8;
            border-left: 4px solid #0b7fab;
            padding-left: 8px;
            margin-bottom: 8px;
        }

        .cards {
            width: 100%;
            border-collapse: collapse;
        }

        .cards td {
            width: 25%;
            padding: 6px;
            vertical-align: top;
        }

        .card {
            border: 1px solid #dbeafe;
            border-radius: 8px;
            padding: 8px;
            background: #fff;
        }

        .card-label {
            font-size: 9px;
            color: #64748b;
            margin-bottom: 3px;
        }

        .card-value {
            font-size: 15px;
            font-weight: 800;
        }

        .grid {
            width: 100%;
            border-collapse: collapse;
        }

        .grid th,
        .grid td {
            border: 1px solid #dbe2ea;
            padding: 6px 7px;
            text-align: left;
        }

        .grid th {
            background: #e6f1ff;
            color: #0f4fa8;
            font-weight: 800;
        }

        .plan-box {
            border: 1px solid #dbe2ea;
            border-radius: 8px;
            padding: 8px;
            margin-bottom: 8px;
            background: #ffffff;
        }

        .plan-project-title {
            font-weight: 800;
            color: #0f4fa8;
            margin-bottom: 5px;
        }

        .plan-week-title {
            font-weight: 700;
            margin-top: 4px;
        }

        .plan-list {
            margin: 2px 0 0 16px;
            padding: 0;
        }

        .plan-list li {
            margin-bottom: 2px;
        }

        .footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            border-top: 1px solid #dbe2ea;
            padding-top: 6px;
            color: #64748b;
            font-size: 9.5px;
            text-align: right;
        }

        .page-number:before {
            content: counter(page);
        }
    </style>
</head>

<body>
    @php
        $summary = is_array($summary ?? null) ? $summary : [];
        $health = is_array($health ?? null) ? $health : [];
        $projects = is_array($projects ?? null) ? $projects : [];
        $portfolioHealth = is_array($portfolioHealth ?? null) ? $portfolioHealth : [];
        $portfolioExecutiveSummary = (string) ($portfolioExecutiveSummary ?? 'Executive summary is not available for this portfolio report.');
        $reportTitle = $reportLabel ?? 'Portfolio Dashboard Report';
    @endphp

    <div class="page">
        <div class="header">
            <div class="title">{{ $reportTitle }}</div>
            <div class="subtitle">Executive portfolio view of risk, schedule, and cost performance.</div>
        </div>

        <div class="section" style="margin-top: 0;">
            <div class="section-title">Executive Summary</div>
            <div class="executive-box">{{ $portfolioExecutiveSummary }}</div>
        </div>

        <div class="section">
            <div class="section-title">KPI Snapshot</div>
            <table class="cards">
                <tr>
                    <td>
                        <div class="card">
                            <div class="card-label">Total Projects</div>
                            <div class="card-value">{{ number_format((float) ($summary['total_projects'] ?? 0), 0, '.', ',') }}</div>
                        </div>
                    </td>
                    <td>
                        <div class="card">
                            <div class="card-label">Danger Projects</div>
                            <div class="card-value">{{ number_format((float) ($health['danger'] ?? 0), 0, '.', ',') }}</div>
                        </div>
                    </td>
                    <td>
                        <div class="card">
                            <div class="card-label">Average SPI</div>
                            <div class="card-value">{{ number_format((float) ($summary['average_spi'] ?? 0), 4, '.', ',') }}</div>
                        </div>
                    </td>
                    <td>
                        <div class="card">
                            <div class="card-label">Average CPI</div>
                            <div class="card-value">
                                {{ ($summary['average_cpi'] ?? null) !== null ? number_format((float) ($summary['average_cpi'] ?? 0), 4, '.', ',') : '-' }}
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Portfolio Health</div>
            <table class="grid">
                <tr>
                    <th>Status</th>
                    <th>Message</th>
                    <th>Avg SPI</th>
                </tr>
                <tr>
                    <td>{{ $portfolioHealth['status'] ?? 'Healthy' }}</td>
                    <td>{{ $portfolioHealth['message'] ?? '-' }}</td>
                    <td>{{ number_format((float) ($portfolioHealth['avg_spi'] ?? 0), 4, '.', ',') }}</td>
                </tr>
            </table>
        </div>

        @php
            $portfolioTrend = is_array($portfolioTrend ?? null) ? $portfolioTrend : [];
            $hasTrendData = isset($portfolioTrend['danger_change'], $portfolioTrend['spi_change'], $portfolioTrend['progress_change']);
            $latestSnapshot = is_array($portfolioTrend['latest_snapshot'] ?? null) ? $portfolioTrend['latest_snapshot'] : null;
            $previousSnapshot = is_array($portfolioTrend['previous_snapshot'] ?? null) ? $portfolioTrend['previous_snapshot'] : null;
            $dangerChange = $portfolioTrend['danger_change'] ?? 0;
            $spiChange = $portfolioTrend['spi_change'] ?? 0;
            $progressChange = $portfolioTrend['progress_change'] ?? 0;
            $insight = $portfolioTrend['insight'] ?? 'stable';
            $hasEnoughHistory = $latestSnapshot !== null && $previousSnapshot !== null;
        @endphp

        <div class="section">
            <div class="section-title">Portfolio Trend</div>
            <table class="cards">
                <tr>
                    <td>
                        <div class="card">
                            <div class="card-label">Danger Change</div>
                            <div class="card-value {{ $dangerChange > 0 ? 'brand-danger' : ($dangerChange < 0 ? 'brand-success' : '') }}">
                                {{ $dangerChange > 0 ? '+' : '' }}{{ $dangerChange }}
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="card">
                            <div class="card-label">SPI Change</div>
                            <div class="card-value {{ $spiChange < 0 ? 'brand-danger' : ($spiChange > 0 ? 'brand-success' : '') }}">
                                {{ $spiChange > 0 ? '+' : '' }}{{ number_format($spiChange, 4) }}
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="card">
                            <div class="card-label">Progress Change</div>
                            <div class="card-value {{ $progressChange < 0 ? 'brand-danger' : ($progressChange > 0 ? 'brand-success' : '') }}">
                                {{ $progressChange > 0 ? '+' : '' }}{{ number_format($progressChange, 2) }}%
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="card">
                            <div class="card-label">Trend Status</div>
                            <div class="card-value">{{ ucfirst($insight) }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Portfolio Trend Conclusion</div>
            @if ($hasEnoughHistory)
                @php
                    $conclusion = [];

                    if ($dangerChange > 0) {
                        $conclusion[] = 'Portfolio risk has increased over the latest period, with more projects entering high-risk status.';
                    } elseif ($dangerChange < 0) {
                        $conclusion[] = 'Portfolio risk is showing recovery, with fewer projects in high-risk status.';
                    }

                    if ($spiChange < 0) {
                        $conclusion[] = 'Schedule performance is deteriorating, indicating growing delays across active projects.';
                    } elseif ($spiChange > 0) {
                        $conclusion[] = 'Schedule performance is improving, indicating better control over project delivery.';
                    }

                    if ($progressChange > 0) {
                        $conclusion[] = 'Execution progress is improving, suggesting recovery actions are having positive impact.';
                    }

                    if (empty($conclusion)) {
                        $conclusion[] = 'Portfolio performance remains relatively stable over the latest period.';
                    }

                    if ($insight === 'risk increasing') {
                        $conclusion[] = 'Immediate intervention is recommended to stabilize execution.';
                    } elseif ($insight === 'performance improving') {
                        $conclusion[] = 'Continue current recovery actions to maintain the positive direction.';
                    } else {
                        $conclusion[] = 'Continued monitoring is recommended to maintain current performance levels.';
                    }

                    $conclusion = array_slice($conclusion, 0, 4);
                @endphp
                <div class="executive-box">
                    {{ implode(' ', $conclusion) }}
                </div>
            @else
                <div class="executive-box brand-muted">
                    Not enough historical data to determine portfolio trend.
                </div>
            @endif
        </div>

        <div class="section">
            <div class="section-title">Project List</div>
            <table class="grid">
                <tr>
                    <th>Project</th>
                    <th>Progress</th>
                    <th>SPI</th>
                    <th>CPI</th>
                    <th>Health</th>
                    <th>Risk</th>
                    <th>Recommendation</th>
                </tr>
                @forelse ($projects as $project)
                    <tr>
                        <td>{{ $project['project_name'] ?? 'Unnamed Project' }}</td>
                        <td>{{ number_format((float) ($project['progress_percent'] ?? 0), 2, '.', ',') }}%</td>
                        <td>{{ number_format((float) ($project['spi'] ?? 0), 4, '.', ',') }}</td>
                        <td>
                            @if (($project['cpi'] ?? null) === null)
                                {{ $project['cpi_label'] ?? 'No cost data' }}
                            @else
                                {{ number_format((float) ($project['cpi'] ?? 0), 4, '.', ',') }}
                            @endif
                        </td>
                        <td>{{ strtoupper((string) ($project['health'] ?? 'warning')) }}</td>
                        <td>{{ (int) ($project['risk_score'] ?? 0) }}</td>
                        <td>{{ (string) ($project['recommendations'][0] ?? '-') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">No project data available.</td>
                    </tr>
                @endforelse
            </table>
        </div>

        <div class="section">
            <div class="section-title">Action Plan (Weekly Execution)</div>
            @forelse ($projects as $project)
                @php
                    $actionPlan = is_array($project['action_plan'] ?? null) ? $project['action_plan'] : [];
                    $week1Plan = is_array($actionPlan['week_1'] ?? null) ? $actionPlan['week_1'] : [];
                    $week2Plan = is_array($actionPlan['week_2'] ?? null) ? $actionPlan['week_2'] : [];
                    $week3Plan = is_array($actionPlan['week_3'] ?? null) ? $actionPlan['week_3'] : [];
                @endphp
                <div class="plan-box">
                    <div class="plan-project-title">{{ $project['project_name'] ?? 'Unnamed Project' }}</div>

                    @foreach (['Week 1' => $week1Plan, 'Week 2' => $week2Plan, 'Week 3' => $week3Plan] as $weekLabel => $weekTasks)
                        <div class="plan-week-title">{{ $weekLabel }}</div>
                        @if ($weekTasks !== [])
                            <ul class="plan-list">
                                @foreach ($weekTasks as $task)
                                    <li>{{ $task }}</li>
                                @endforeach
                            </ul>
                        @else
                            <div>-</div>
                        @endif
                    @endforeach
                </div>
            @empty
                <div>No project data available.</div>
            @endforelse
        </div>

        <div class="footer">
            Generated {{ $generatedAt ?? now()->format('Y-m-d H:i:s') }} · Page <span class="page-number"></span>
        </div>
    </div>
</body>

</html>
