<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>{{ $project->name }} Dashboard PDF</title>
    <style>
        @page {
            margin: 26mm 14mm 24mm 14mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0f172a;
            line-height: 1.55;
        }

        h1,
        h2,
        h3,
        p {
            margin: 0;
        }

        .cover-page,
        .content-page {
            page-break-after: always;
        }

        .content-page.last-page {
            page-break-after: auto;
        }

        .content {
            margin-top: 10mm;
        }

        .content-page {
            position: relative;
            min-height: 236mm;
            padding-top: 14mm;
            padding-bottom: 18mm;
            box-sizing: border-box;
        }

        .brand-primary {
            color: #0f4fa8;
        }

        .brand-accent {
            color: #0b7fab;
        }

        .brand-muted {
            color: #64748b;
        }

        .brand-success {
            color: #166534;
        }

        .brand-danger {
            color: #991b1b;
        }

        .cover-page {
            text-align: center;
            padding-top: 72px;
        }

        .cover-logo {
            margin-bottom: 24px;
        }

        .cover-logo img {
            width: 104px;
            height: 104px;
            object-fit: contain;
        }

        .cover-logo-fallback {
            display: inline-block;
            border: 1px solid #93c5fd;
            background: #e0f2fe;
            border-radius: 999px;
            padding: 16px 20px;
            font-size: 16px;
            font-weight: 700;
            color: #0f4fa8;
        }

        .cover-title {
            font-size: 30px;
            font-weight: 800;
            color: #0f4fa8;
            letter-spacing: 0.02em;
        }

        .cover-kicker {
            margin-top: 10px;
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #0b7fab;
            font-weight: 700;
        }

        .cover-subtitle {
            margin-top: 10px;
            font-size: 16px;
            color: #334155;
        }

        .accent-line {
            margin: 24px auto 16px;
            width: 140px;
            height: 4px;
            background: #0b7fab;
            border-radius: 4px;
        }

        .cover-accent-band {
            width: 88%;
            margin: 0 auto 18px;
            height: 8px;
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            border-radius: 999px;
        }

        .meta-box {
            display: inline-block;
            width: 88%;
            text-align: left;
            border: 1px solid #bfdbfe;
            background: #f8fbff;
            border-radius: 8px;
            padding: 16px;
            box-sizing: border-box;
        }

        .meta-row {
            margin-bottom: 8px;
        }

        .meta-row:last-child {
            margin-bottom: 0;
        }

        .meta-label {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .meta-value {
            color: #0f172a;
            font-weight: 700;
            font-size: 13px;
        }

        .compact-header {
            border-bottom: 1.5px solid #cbd5f5;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .compact-header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .compact-header-table td {
            vertical-align: middle;
        }

        .compact-header-left {
            width: 30%;
            text-align: left;
        }

        .compact-header-center {
            width: 40%;
            text-align: center;
            font-size: 13px;
            font-weight: 800;
            color: #0f4fa8;
        }

        .compact-header-right {
            width: 30%;
            text-align: right;
            font-size: 11px;
            color: #64748b;
            font-weight: 700;
        }

        .header-logo {
            width: 30px;
            height: 30px;
            object-fit: contain;
            vertical-align: middle;
            margin-right: 6px;
        }

        .header-fallback {
            display: inline-block;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0f4fa8;
            font-size: 10px;
            font-weight: 800;
            padding: 6px 9px;
            vertical-align: middle;
        }

        .page-title {
            font-size: 18px;
            color: #0f4fa8;
            font-weight: 800;
        }

        .page-subtitle {
            margin-top: 2px;
            font-size: 11px;
            color: #64748b;
        }

        .section {
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 13px;
            font-weight: 800;
            color: #0f4fa8;
            border-left: 4px solid #0b7fab;
            padding: 2px 0 2px 8px;
            margin-bottom: 10px;
        }

        .executive-summary-highlight {
            margin-top: 12px;
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            border-radius: 8px;
            padding: 12px;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.6;
            white-space: pre-line;
        }

        .cards {
            margin-top: 6px;
        }

        .card {
            display: inline-block;
            width: 18.8%;
            margin-right: 1.2%;
            vertical-align: top;
            border: 1px solid #bfdbfe;
            background: #ffffff;
            border-radius: 8px;
            padding: 8px;
            box-sizing: border-box;
            min-height: 72px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .card-last {
            margin-right: 0;
        }

        .card-label {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .card-value {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }

        .pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .pill-good {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .pill-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }

        .pill-high {
            background: #ffedd5;
            color: #9a3412;
            border: 1px solid #fdba74;
        }

        .pill-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .pill-neutral {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .insight-box {
            border: 1px solid #bfdbfe;
            background: #eff6ff;
            border-radius: 8px;
            padding: 10px;
        }

        .compact-note {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
        }

        .bullet-list {
            margin: 0 0 0 18px;
            padding: 0;
        }

        .bullet-list li {
            margin-bottom: 7px;
        }

        .grid {
            width: 100%;
            border-collapse: collapse;
        }

        .grid th,
        .grid td {
            border: 1px solid #dbe2ea;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        .grid th {
            background: #e6f1ff;
            color: #0f4fa8;
            font-weight: 800;
        }

        .forecast-box {
            border: 1px solid #a7f3d0;
            background: #ecfdf5;
            border-radius: 8px;
            padding: 10px;
        }

        .chart-box {
            border: 1px solid #dbeafe;
            background: #ffffff;
            border-radius: 8px;
            padding: 8px;
            min-height: 220px;
            text-align: center;
            page-break-inside: avoid;
        }

        .chart-box img {
            width: 100%;
            max-height: 250px;
            object-fit: contain;
        }

        .two-col {
            width: 100%;
        }

        .two-col td {
            width: 50%;
            vertical-align: top;
            padding-right: 8px;
        }

        .two-col td:last-child {
            padding-right: 0;
        }

        .footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            border-top: 1px solid #dbe2ea;
            padding-top: 7px;
            font-size: 9.5px;
            color: #64748b;
        }

        .footer-row {
            width: 100%;
            border-collapse: collapse;
        }

        .footer-row td {
            width: 33.33%;
            vertical-align: middle;
        }

        .footer-left {
            text-align: left;
        }

        .footer-center {
            text-align: center;
        }

        .footer-right {
            text-align: right;
        }

        .page-number:before {
            content: counter(page);
        }

        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
        }
    </style>
</head>

<body>
    @php
        $dashboardAlerts = is_array($dashboard['alerts'] ?? null) ? $dashboard['alerts'] : [];
        $forecast = is_array($progressCurve['forecast'] ?? null) ? $progressCurve['forecast'] : [];
        $forecastVariance = $forecast['variance'] ?? null;
        $forecastLabel =
            $forecastVariance === null
                ? 'On Budget'
                : ((float) $forecastVariance > 0
                    ? 'Under Budget'
                    : ((float) $forecastVariance < 0
                        ? 'Over Budget'
                        : 'On Budget'));
        $rapRows = is_array($rapItems) ? $rapItems : [];
        $prediction = is_array($dashboard['prediction'] ?? null) ? $dashboard['prediction'] : [];
        $costBreakdown = is_array($dashboard['cost_breakdown'] ?? null) ? $dashboard['cost_breakdown'] : [];
        $recommendations = is_array($dashboard['recommendations'] ?? null) ? $dashboard['recommendations'] : [];
        $projectHealth = is_array($dashboard['project_health'] ?? null) ? $dashboard['project_health'] : [];
        $riskTrendData = is_array($riskTrend ?? null) ? $riskTrend : [];
        $riskTrendRows = is_array($riskTrendPoints ?? null) ? $riskTrendPoints : [];
        $riskTrendHasEnoughHistory = count($riskTrendRows) >= 2;
        $riskTrendHasData = $riskTrendRows !== [];
        $latestRiskPoint = $riskTrendHasData ? $riskTrendRows[count($riskTrendRows) - 1] : null;
        $riskScoreCurrent = $latestRiskPoint !== null ? (int) ($latestRiskPoint['risk_score'] ?? 0) : null;
        $riskLevelCurrent = strtolower((string) ($latestRiskPoint['risk_level'] ?? ''));
        $riskLevelLabel = $latestRiskPoint !== null ? ucwords(str_replace('_', ' ', $riskLevelCurrent)) : '-';
        $riskChange = $riskTrendData['change'] ?? null;
        $riskInsight = (string) ($riskTrendData['insight'] ?? 'No risk insight available yet.');
        $riskLevelPillClass = match ($riskLevelCurrent) {
            'low' => 'pill-good',
            'moderate', 'medium' => 'pill-warning',
            'high' => 'pill-high',
            'critical' => 'pill-danger',
            default => 'pill-neutral',
        };
        $riskChangePillClass = $riskChange === null
            ? 'pill-neutral'
            : ((float) $riskChange > 0 ? 'pill-danger' : ((float) $riskChange < 0 ? 'pill-good' : 'pill-neutral'));
        $riskChangeLabel = $riskChange === null
            ? '-'
            : sprintf('%s%s', (float) $riskChange > 0 ? '+' : '', number_format((float) $riskChange, 2, '.', ','));
        $projectStatus = (float) ($dashboard['progress_percent'] ?? 0) >= 100 ? 'COMPLETED' : 'ACTIVE';
        $savingsPercent =
            (float) ($dashboard['rap_total'] ?? 0) > 0
                ? (((float) ($dashboard['rap_total'] ?? 0) - (float) ($dashboard['actual_cost'] ?? 0)) /
                        (float) ($dashboard['rap_total'] ?? 0)) *
                    100
                : null;

        $forecastPillClass =
            $forecastLabel === 'Under Budget'
                ? 'pill-good'
                : ($forecastLabel === 'Over Budget'
                    ? 'pill-danger'
                    : 'pill-neutral');

        $companyName = config('app.company_name', 'SBP ERP');
        $reportTitle = $reportLabel ?? 'Project Dashboard Report';
    @endphp

    <div class="cover-page">
        <div class="cover-logo">
            @if (!empty($logoImage))
                <img src="{{ $logoImage }}" alt="Company Logo">
            @else
                <div class="cover-logo-fallback">{{ $companyName }}</div>
            @endif
        </div>

        <div class="cover-title">{{ $reportTitle }}</div>
        <div class="cover-kicker">Performance &amp; Cost Intelligence</div>
        <div class="cover-subtitle">{{ $project->name }}</div>
        <div class="accent-line"></div>
        <div class="cover-accent-band"></div>

        <div class="meta-box">
            <div class="meta-row"><span class="meta-label">Project Name:</span> <span
                    class="meta-value">{{ $project->name }}</span></div>
            <div class="meta-row"><span class="meta-label">Project ID:</span> <span
                    class="meta-value">{{ $project->getKey() }}</span></div>
            <div class="meta-row"><span class="meta-label">Generated:</span> <span
                    class="meta-value">{{ $generatedAt ?? now()->format('Y-m-d H:i:s') }}</span></div>
            <div class="meta-row"><span class="meta-label">Project Status:</span> <span
                    class="meta-value">{{ $projectStatus }}</span></div>
            <div class="meta-row"><span class="meta-label">Project Health:</span> <span
                    class="meta-value">{{ $projectHealth['status'] ?? 'Unknown' }}</span></div>
        </div>
    </div>

    <div class="content-page">
        <div class="compact-header">
            <table class="compact-header-table">
                <tr>
                    <td class="compact-header-left">
                        @if (!empty($logoImage))
                            <img src="{{ $logoImage }}" alt="Company Logo" class="header-logo">
                        @else
                            <span class="header-fallback">{{ strtoupper(substr($companyName, 0, 2)) }}</span>
                        @endif
                    </td>
                    <td class="compact-header-center">{{ $reportTitle }}</td>
                    <td class="compact-header-right">{{ $project->name }}</td>
                </tr>
            </table>
        </div>

        <div class="page-title">Executive Summary</div>
        <div class="page-subtitle">Key KPIs, health indicators, risk, and recommended actions.</div>

        <div class="executive-summary-highlight">{{ $executiveSummaryText ?? 'Executive summary is not available for this report.' }}</div>

        <div class="section">
            <div class="section-title">KPI Summary</div>
            <div class="cards">
                <div class="card">
                    <div class="card-label">RAP Total</div>
                    <div class="card-value">{{ number_format((float) ($dashboard['rap_total'] ?? 0), 2, '.', ',') }}
                    </div>
                </div>
                <div class="card">
                    <div class="card-label">Actual Cost</div>
                    <div class="card-value">{{ number_format((float) ($dashboard['actual_cost'] ?? 0), 2, '.', ',') }}
                    </div>
                </div>
                <div class="card">
                    <div class="card-label">Progress</div>
                    <div class="card-value">
                        {{ number_format((float) ($dashboard['progress_percent'] ?? 0), 2, '.', ',') }}%</div>
                </div>
                <div class="card">
                    <div class="card-label">SPI</div>
                    <div class="card-value">{{ number_format((float) ($dashboard['spi'] ?? 0), 4, '.', ',') }}</div>
                    <div class="brand-muted" style="font-size:10px;">{{ $dashboard['spi_label'] ?? '-' }}</div>
                </div>
                <div class="card card-last">
                    <div class="card-label">CPI</div>
                    <div class="card-value">{{ number_format((float) ($dashboard['cpi'] ?? 0), 4, '.', ',') }}</div>
                    <div class="brand-muted" style="font-size:10px;">{{ $dashboard['cpi_label'] ?? '-' }}</div>
                </div>
            </div>
        </div>

        <table class="two-col" cellspacing="0" cellpadding="0" style="margin-top:14px;">
            <tr>
                <td>
                    <div class="section" style="margin-top:0;">
                        <div class="section-title">Alerts</div>
                        @if ($dashboardAlerts === [])
                            <p class="brand-muted">No alerts.</p>
                        @else
                            <ul class="bullet-list">
                                @foreach ($dashboardAlerts as $alert)
                                    @php
                                        $level = strtolower((string) ($alert['level'] ?? 'normal'));
                                        $levelClass =
                                            $level === 'danger'
                                                ? 'pill-danger'
                                                : ($level === 'warning'
                                                    ? 'pill-warning'
                                                    : ($level === 'good'
                                                        ? 'pill-good'
                                                        : 'pill-neutral'));
                                    @endphp
                                    <li><span
                                            class="pill {{ $levelClass }}">{{ strtoupper((string) ($alert['level'] ?? 'normal')) }}</span>
                                        {{ $alert['message'] ?? '-' }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </td>
                <td>
                    <div class="section" style="margin-top:0;">
                        <div class="section-title">Predictive Insight</div>
                        <p><strong>Delay Risk:</strong> {{ strtoupper((string) ($prediction['delay_risk'] ?? '-')) }}
                        </p>
                        <p><strong>Delay Gap:</strong>
                            {{ number_format((float) ($prediction['delay_gap'] ?? 0), 2, '.', ',') }}</p>
                        <p><strong>Message:</strong> {{ $prediction['message'] ?? '-' }}</p>
                    </div>

                    <div class="section">
                        <div class="section-title">Recommendations</div>
                        @if ($recommendations === [])
                            <p class="brand-muted">No recommendations.</p>
                        @else
                            <ul class="bullet-list">
                                @foreach ($recommendations as $recommendation)
                                    <li><strong>Action:</strong> {{ (string) $recommendation }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer">
            <table class="footer-row">
                <tr>
                    <td class="footer-left">Confidential</td>
                    <td class="footer-center">{{ $companyName }} · {{ $reportTitle }}</td>
                    <td class="footer-right">Generated {{ $generatedAt ?? now()->format('Y-m-d H:i:s') }} · Page <span
                            class="page-number"></span></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="content-page">
        <div class="compact-header">
            <table class="compact-header-table">
                <tr>
                    <td class="compact-header-left">
                        @if (!empty($logoImage))
                            <img src="{{ $logoImage }}" alt="Company Logo" class="header-logo">
                        @else
                            <span class="header-fallback">{{ strtoupper(substr($companyName, 0, 2)) }}</span>
                        @endif
                    </td>
                    <td class="compact-header-center">{{ $reportTitle }}</td>
                    <td class="compact-header-right">{{ $project->name }}</td>
                </tr>
            </table>
        </div>

        <div class="page-title">Analytics & Forecast</div>
        <div class="page-subtitle">Cost composition, projection, and trend visuals.</div>

        <div class="section">
            <div class="section-title">Cost Breakdown</div>
            <table class="grid">
                <tr>
                    <th>Material</th>
                    <th>Labor</th>
                    <th>Equipment</th>
                </tr>
                <tr>
                    <td>{{ number_format((float) ($costBreakdown['material'] ?? 0), 2, '.', ',') }}</td>
                    <td>{{ number_format((float) ($costBreakdown['labor'] ?? 0), 2, '.', ',') }}</td>
                    <td>{{ number_format((float) ($costBreakdown['equipment'] ?? 0), 2, '.', ',') }}</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Forecast</div>
            <div class="forecast-box">
                <div class="cards" style="margin-top:0;">
                    <div class="card">
                        <div class="card-label">EAC</div>
                        <div class="card-value">
                            {{ isset($forecast['eac']) && $forecast['eac'] !== null ? number_format((float) $forecast['eac'], 2, '.', ',') : '-' }}
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-label">ETC</div>
                        <div class="card-value">
                            {{ isset($forecast['etc']) && $forecast['etc'] !== null ? number_format((float) $forecast['etc'], 2, '.', ',') : '-' }}
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-label">Savings %</div>
                        <div
                            class="card-value {{ $savingsPercent !== null && $savingsPercent > 0 ? 'brand-success' : '' }}">
                            {{ $savingsPercent !== null ? number_format((float) $savingsPercent, 2, '.', ',') . '%' : '-' }}
                        </div>
                    </div>
                    <div class="card card-last">
                        <div class="card-label">Variance</div>
                        <div
                            class="card-value {{ isset($forecast['variance']) && $forecast['variance'] !== null && (float) $forecast['variance'] > 0 ? 'brand-success' : (isset($forecast['variance']) && $forecast['variance'] !== null && (float) $forecast['variance'] < 0 ? 'brand-danger' : '') }}">
                            {{ isset($forecast['variance']) && $forecast['variance'] !== null ? number_format((float) $forecast['variance'], 2, '.', ',') : '-' }}
                        </div><span class="pill {{ $forecastPillClass }}">{{ $forecastLabel }}</span>
                    </div>
                </div>
            </div>
        </div>

        <table class="two-col" cellspacing="0" cellpadding="0" style="margin-top:14px;">
            <tr>
                <td>
                    <div class="section" style="margin-top:0;">
                        <div class="section-title">Progress Chart</div>
                        <div class="chart-box">
                            @if (!empty($progressChartImage))
                                <img src="{{ $progressChartImage }}" alt="Progress Chart">
                            @endif
                        </div>
                    </div>
                </td>
                <td>
                    <div class="section" style="margin-top:0;">
                        <div class="section-title">Cost Chart</div>
                        <div class="chart-box">
                            @if (!empty($costChartImage))
                                <img src="{{ $costChartImage }}" alt="Cost Chart">
                            @endif
                        </div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="section">
            <div class="section-title">Risk Trend</div>
            <div class="compact-note">How project risk has changed over time</div>

            @if (! $riskTrendHasData)
                <div class="insight-box" style="margin-top:10px;">
                    Not enough historical data to determine project risk trend.
                </div>
            @else
                <div class="cards" style="margin-top:10px;">
                    <div class="card">
                        <div class="card-label">Current Risk Score</div>
                        <div class="card-value">{{ $riskScoreCurrent !== null ? number_format((float) $riskScoreCurrent, 0, '.', ',') : '-' }}</div>
                    </div>
                    <div class="card">
                        <div class="card-label">Current Risk Level</div>
                        <div style="margin-top:8px;"><span class="pill {{ $riskLevelPillClass }}">{{ strtoupper($riskLevelLabel) }}</span></div>
                    </div>
                    <div class="card">
                        <div class="card-label">Change</div>
                        <div class="card-value">{{ $riskChangeLabel }}</div>
                    </div>
                    <div class="card card-last">
                        <div class="card-label">Trend Insight</div>
                        <div style="font-size:11px; font-weight:700; color:#0f172a; margin-top:6px;">{{ $riskInsight }}</div>
                    </div>
                </div>

                @if (!empty($riskChartImage))
                    <div class="section" style="margin-top:14px;">
                        <div class="section-title">Risk Trend Chart</div>
                        <div class="chart-box">
                            <img src="{{ $riskChartImage }}" alt="Risk Trend Chart">
                        </div>
                    </div>
                @else
                    <div class="compact-note" style="margin-top:10px;">Chart image is not available in this export. Showing table and insight instead.</div>
                @endif

                @if (! $riskTrendHasEnoughHistory)
                    <div class="insight-box" style="margin-top:10px;">
                        Not enough historical data to determine project risk trend.
                    </div>
                @endif

                <div class="section" style="margin-top:14px;">
                    <div class="section-title">Risk Insight</div>
                    <div class="insight-box">{{ $riskInsight }}</div>
                </div>

                <div class="section" style="margin-top:14px;">
                    <div class="section-title">Risk History</div>
                    <table class="grid">
                        <tr>
                            <th>Date</th>
                            <th>Risk Score</th>
                            <th>Risk Level</th>
                            <th>SPI</th>
                            <th>CPI</th>
                            <th>Progress %</th>
                        </tr>
                        @foreach ($riskTrendRows as $row)
                            <tr>
                                <td>{{ (string) ($row['snapshot_date'] ?? '-') }}</td>
                                <td>{{ number_format((float) ($row['risk_score'] ?? 0), 0, '.', ',') }}</td>
                                <td>{{ ucwords(str_replace('_', ' ', (string) ($row['risk_level'] ?? '-'))) }}</td>
                                <td>{{ array_key_exists('spi', $row) && $row['spi'] !== null ? number_format((float) $row['spi'], 4, '.', ',') : '-' }}</td>
                                <td>{{ array_key_exists('cpi', $row) && $row['cpi'] !== null ? number_format((float) $row['cpi'], 4, '.', ',') : '-' }}</td>
                                <td>{{ number_format((float) ($row['progress_percent'] ?? 0), 2, '.', ',') }}%</td>
                            </tr>
                        @endforeach
                    </table>
                </div>

                <div class="section" style="margin-top:14px;">
                    <div class="section-title">Risk Trend Conclusion</div>
                    @if ($riskTrendHasEnoughHistory)
                        @php
                            $latestSpi = (float) ($latestRiskPoint['spi'] ?? 0);
                            $latestCpi = (float) ($latestRiskPoint['cpi'] ?? 0);
                            $latestProgress = (float) ($latestRiskPoint['progress_percent'] ?? 0);
                            $riskChangeValue = (float) ($riskChange ?? 0);
                            $riskLevelSummary = strtolower((string) ($latestRiskPoint['risk_level'] ?? 'unknown'));
                            $riskScoreSummary = (int) ($latestRiskPoint['risk_score'] ?? 0);
                            $riskInsightSummary = (string) $riskInsight;

                            if ($riskChangeValue >= 15) {
                                $sentenceOne = sprintf(
                                    'Project risk has increased sharply by %s points to %s (%s), indicating deteriorating project condition and requiring immediate attention.',
                                    number_format($riskChangeValue, 2, '.', ','),
                                    number_format((float) $riskScoreSummary, 0, '.', ','),
                                    ucwords(str_replace('_', ' ', $riskLevelSummary)),
                                );
                            } elseif ($riskChangeValue >= 8) {
                                $sentenceOne = sprintf(
                                    'Project risk has increased by %s points to %s (%s), indicating rising exposure that should be monitored closely.',
                                    number_format($riskChangeValue, 2, '.', ','),
                                    number_format((float) $riskScoreSummary, 0, '.', ','),
                                    ucwords(str_replace('_', ' ', $riskLevelSummary)),
                                );
                            } elseif ($riskChangeValue < 0) {
                                $sentenceOne = sprintf(
                                    'Project risk has improved by %s points to %s (%s), suggesting current recovery actions are improving overall project condition.',
                                    number_format(abs($riskChangeValue), 2, '.', ','),
                                    number_format((float) $riskScoreSummary, 0, '.', ','),
                                    ucwords(str_replace('_', ' ', $riskLevelSummary)),
                                );
                            } else {
                                $sentenceOne = sprintf(
                                    'Project risk remains stable at %s (%s), indicating the current risk condition is steady over the latest period.',
                                    number_format((float) $riskScoreSummary, 0, '.', ','),
                                    ucwords(str_replace('_', ' ', $riskLevelSummary)),
                                );
                            }

                            $drivers = [];
                            if ($latestSpi < 0.90) {
                                $drivers[] = 'schedule pressure';
                            }
                            if ($latestCpi > 0 && $latestCpi < 0.90) {
                                $drivers[] = 'cost inefficiency';
                            }
                            if ($latestCpi > 1.30) {
                                $drivers[] = 'potentially incomplete cost data';
                            }
                            if ($latestProgress < 30) {
                                $drivers[] = 'early-stage execution weakness';
                            }

                            $sentenceTwo = $drivers !== []
                                ? 'Likely pressure drivers include '.implode(', ', $drivers).'.'
                                : sprintf('Latest indicators show SPI %s, CPI %s, and progress %s%%.', number_format($latestSpi, 4, '.', ','), number_format($latestCpi, 4, '.', ','), number_format($latestProgress, 2, '.', ','));

                            $sentenceThree = (float) $riskChangeValue > 0
                                ? 'Immediate monitoring and targeted corrective action are recommended.'
                                : ((float) $riskChangeValue < 0
                                    ? 'Continue the current mitigation approach while maintaining close control.'
                                    : 'Maintain current controls and monitor the trend for any new movement.');

                            $riskConclusion = implode(' ', [
                                $sentenceOne,
                                $sentenceTwo,
                                'Trend insight: '.ucfirst($riskInsightSummary).'.',
                                $sentenceThree,
                            ]);
                        @endphp
                        <div class="executive-summary-highlight">{{ $riskConclusion }}</div>
                    @else
                        <div class="executive-summary-highlight brand-muted">
                            Not enough historical data to generate a risk trend conclusion.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="footer">
            <table class="footer-row">
                <tr>
                    <td class="footer-left">Confidential</td>
                    <td class="footer-center">{{ $companyName }} · {{ $reportTitle }}</td>
                    <td class="footer-right">Generated {{ $generatedAt ?? now()->format('Y-m-d H:i:s') }} · Page <span
                            class="page-number"></span></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="content-page last-page">
        <div class="compact-header">
            <table class="compact-header-table">
                <tr>
                    <td class="compact-header-left">
                        @if (!empty($logoImage))
                            <img src="{{ $logoImage }}" alt="Company Logo" class="header-logo">
                        @else
                            <span class="header-fallback">{{ strtoupper(substr($companyName, 0, 2)) }}</span>
                        @endif
                    </td>
                    <td class="compact-header-center">{{ $reportTitle }}</td>
                    <td class="compact-header-right">{{ $project->name }}</td>
                </tr>
            </table>
        </div>

        <div class="page-title">RAP Item Drilldown</div>
        <div class="page-subtitle">Detailed cost and ratio view for RAP line items.</div>

        <div class="section" style="margin-top:0;">
            <table class="grid">
                <tr>
                    <th>Code</th>
                    <th>Description</th>
                    <th>Planned Cost</th>
                    <th>Actual Cost</th>
                    <th>Cost Ratio</th>
                </tr>
                @forelse ($rapRows as $row)
                    <tr>
                        <td>{{ $row['code'] ?? '-' }}</td>
                        <td>{{ $row['description'] ?? '-' }}</td>
                        <td>{{ number_format((float) ($row['planned_cost'] ?? 0), 2, '.', ',') }}</td>
                        <td>{{ number_format((float) ($row['actual_cost'] ?? 0), 2, '.', ',') }}</td>
                        <td>{{ number_format((float) ($row['cost_ratio'] ?? 0), 4, '.', ',') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No RAP items available.</td>
                    </tr>
                @endforelse
            </table>
        </div>

        <div class="footer">
            <table class="footer-row">
                <tr>
                    <td class="footer-left">Confidential</td>
                    <td class="footer-center">{{ $companyName }} · {{ $reportTitle }}</td>
                    <td class="footer-right">Generated {{ $generatedAt ?? now()->format('Y-m-d H:i:s') }} · Page <span
                            class="page-number"></span></td>
                </tr>
            </table>
        </div>
    </div>
</body>

</html>
