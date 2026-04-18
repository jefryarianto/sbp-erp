<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>{{ $reportLabel ?? 'Weekly Portfolio Report' }}</title>
    <style>
        @page { margin: 24mm 14mm 20mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.5; }
        .section { margin-top: 14px; page-break-inside: avoid; }
        .title { font-size: 20px; color: #0f4fa8; font-weight: 800; }
        .subtitle { color: #64748b; font-size: 11px; margin-top: 2px; }
        .section-title { font-size: 12px; font-weight: 800; color: #0f4fa8; border-left: 4px solid #0b7fab; padding-left: 8px; margin-bottom: 8px; }
        .box { border: 1px solid #dbe2ea; border-radius: 8px; padding: 10px; background: #fff; }
        .highlight { border: 1px solid #bfdbfe; background: #eff6ff; border-radius: 8px; padding: 10px; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid th, .grid td { border: 1px solid #dbe2ea; padding: 6px 7px; text-align: left; vertical-align: top; }
        .grid th { background: #e6f1ff; color: #0f4fa8; font-weight: 800; }
        .cards { width: 100%; border-collapse: collapse; }
        .cards td { width: 33.33%; padding: 6px; }
        .card { border: 1px solid #dbeafe; border-radius: 8px; padding: 8px; background: #fff; }
        .card-label { font-size: 9px; color: #64748b; margin-bottom: 3px; }
        .card-value { font-size: 15px; font-weight: 800; }
        .footer { margin-top: 16px; border-top: 1px solid #dbe2ea; padding-top: 6px; color: #64748b; font-size: 9.5px; text-align: right; }
        ul { margin: 0; padding-left: 18px; }
        li { margin-bottom: 3px; }
    </style>
</head>

<body>
    @php
        $summary = is_array($summary ?? null) ? $summary : [];
        $portfolioTrend = is_array($portfolioTrend ?? null) ? $portfolioTrend : [];
        $topRiskProjects = is_array($topRiskProjects ?? null) ? $topRiskProjects : [];
        $priorityActions = is_array($priorityActions ?? null) ? $priorityActions : [];
        $recommendationHighlights = is_array($recommendationHighlights ?? null) ? $recommendationHighlights : [];
        $weekFilter = (string) ($weekFilter ?? 'current');

        $dangerChange = (float) ($portfolioTrend['danger_change'] ?? 0);
        $spiChange = (float) ($portfolioTrend['spi_change'] ?? 0);
        $progressChange = (float) ($portfolioTrend['progress_change'] ?? 0);
        $hasTrendSnapshot = is_array($portfolioTrend['latest_snapshot'] ?? null) || is_array($portfolioTrend['previous_snapshot'] ?? null);

        $trendConclusionSentences = [];
        if (abs($dangerChange) < 0.0001 && abs($spiChange) < 0.0001 && abs($progressChange) < 0.0001) {
            $trendConclusionSentences[] = 'Portfolio performance remains stable with no significant changes observed.';
        } else {
            if ($dangerChange > 0) {
                $trendConclusionSentences[] = 'Portfolio risk has increased over the latest period, with more projects entering high-risk status.';
            }

            if ($spiChange < 0) {
                $trendConclusionSentences[] = 'Schedule performance is deteriorating across active projects.';
            } elseif ($spiChange > 0) {
                $trendConclusionSentences[] = 'Schedule performance shows signs of improvement.';
            }

            if ($trendConclusionSentences === []) {
                $trendConclusionSentences[] = 'Portfolio performance remains stable with no significant changes observed.';
            }
        }

        $trendConclusion = implode(' ', array_slice($trendConclusionSentences, 0, 3));

        $priorityFocus = array_slice($priorityActions, 0, 3);
    @endphp

    <div class="title">{{ $reportLabel ?? 'Weekly Portfolio Report' }}</div>
    <div class="subtitle">Manual weekly executive report ({{ $weekFilter === 'previous' ? 'Previous Week' : 'Current Week' }})</div>

    <div class="section">
        <div class="section-title">Executive Portfolio Summary</div>
        <div class="highlight">
            Total projects {{ number_format((float) ($summary['total_projects'] ?? 0), 0, '.', ',') }},
            active {{ number_format((float) ($summary['active_projects'] ?? 0), 0, '.', ',') }},
            average SPI {{ number_format((float) ($summary['average_spi'] ?? 0), 2, '.', ',') }},
            and average progress {{ number_format((float) ($summary['average_progress'] ?? 0), 2, '.', ',') }}%.
        </div>
    </div>

    <div class="section">
        <div class="section-title">Portfolio Trend</div>
        <table class="cards">
            <tr>
                <td>
                    <div class="card">
                        <div class="card-label">Danger Change</div>
                        <div class="card-value">{{ ((int) ($portfolioTrend['danger_change'] ?? 0)) > 0 ? '+' : '' }}{{ number_format((float) ($portfolioTrend['danger_change'] ?? 0), 0, '.', ',') }}</div>
                    </div>
                </td>
                <td>
                    <div class="card">
                        <div class="card-label">SPI Change</div>
                        <div class="card-value">{{ ((float) ($portfolioTrend['spi_change'] ?? 0)) > 0 ? '+' : '' }}{{ number_format((float) ($portfolioTrend['spi_change'] ?? 0), 2, '.', ',') }}</div>
                    </div>
                </td>
                <td>
                    <div class="card">
                        <div class="card-label">Progress Change</div>
                        <div class="card-value">{{ ((float) ($portfolioTrend['progress_change'] ?? 0)) > 0 ? '+' : '' }}{{ number_format((float) ($portfolioTrend['progress_change'] ?? 0), 2, '.', ',') }}%</div>
                    </div>
                </td>
            </tr>
        </table>
        <div class="box" style="margin-top: 8px;">Insight: {{ ucfirst((string) ($portfolioTrend['insight'] ?? 'stable')) }}</div>
    </div>

    <div class="section">
        <div class="section-title">Portfolio Trend Conclusion</div>
        @if ($hasTrendSnapshot)
            <div class="highlight">{{ $trendConclusion }}</div>
        @else
            <div class="highlight">Portfolio performance remains stable with no significant changes observed.</div>
        @endif
    </div>

    <div class="section">
        <div class="section-title">Top Risk Projects</div>
        <table class="grid">
            <tr>
                <th>Project</th>
                <th>Risk Score</th>
                <th>Risk Level</th>
                <th>SPI</th>
                <th>Status</th>
            </tr>
            @forelse ($topRiskProjects as $project)
                <tr>
                    <td>{{ $project['project_name'] ?? 'Unnamed Project' }}</td>
                    <td>{{ number_format((float) ($project['risk_score'] ?? 0), 0, '.', ',') }}</td>
                    <td>{{ strtoupper((string) ($project['risk_level'] ?? '-')) }}</td>
                    <td>{{ number_format((float) ($project['spi'] ?? 0), 4, '.', ',') }}</td>
                    <td>{{ strtoupper((string) ($project['status'] ?? '-')) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No risk projects available.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="section">
        <div class="section-title">Immediate Priority Focus</div>
        <div class="highlight">
            <ol style="margin:0; padding-left:18px;">
                @forelse ($priorityFocus as $index => $project)
                    <li style="margin-bottom:4px;">
                        <strong>{{ $project['project_name'] ?? 'Unnamed Project' }}</strong>
                        <span style="font-size:10px; color:#64748b;">(Priority {{ number_format((float) ($project['priority_score'] ?? 0), 2, '.', ',') }})</span>
                    </li>
                @empty
                    <li>-</li>
                @endforelse
            </ol>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Priority Actions</div>
        <table class="grid">
            <tr>
                <th>Project</th>
                <th>Priority Score</th>
                <th>Top Recommendation</th>
                <th>Reason</th>
            </tr>
            @forelse ($priorityActions as $project)
                @php
                    $reasons = [];
                    $spi = (float) ($project['spi'] ?? 0);
                    $progressPercent = (float) ($project['progress_percent'] ?? 0);
                    $cpi = $project['cpi'] ?? null;
                    $actualCost = (float) ($project['actual_cost'] ?? 0);
                    $status = (string) ($project['status'] ?? '');

                    if ($spi < 0.5) {
                        $reasons[] = 'Severe schedule delay';
                    } elseif ($spi < 0.8) {
                        $reasons[] = 'Schedule underperformance';
                    }

                    if ($progressPercent < 10) {
                        $reasons[] = 'Very low progress';
                    }

                    if ($cpi !== null && (float) $cpi < 0.8) {
                        $reasons[] = 'Cost overrun risk';
                    }

                    if ($cpi !== null && (float) $cpi > 3) {
                        $reasons[] = 'Cost data may be incomplete or highly efficient';
                    }

                    if ($actualCost == 0.0 && $status === 'in_progress') {
                        $reasons[] = 'Cost tracking missing';
                    }

                    $reasonText = $reasons !== [] ? implode(', ', $reasons) : '-';
                @endphp
                <tr>
                    <td>{{ $project['project_name'] ?? 'Unnamed Project' }}</td>
                    <td>{{ number_format((float) ($project['priority_score'] ?? 0), 2, '.', ',') }}</td>
                    <td>{{ (string) ($project['top_recommendation'] ?? '-') }}</td>
                    <td>{{ $reasonText }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No priority actions available.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="section">
        <div class="section-title">Recommendation Highlights</div>
        <div class="box">
            <ul>
                @forelse ($recommendationHighlights as $highlight)
                    <li>{{ $highlight }}</li>
                @empty
                    <li>No recommendation highlights available for this week.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="footer">
        Generated {{ $generatedAt ?? now()->format('Y-m-d H:i:s') }}
    </div>
</body>

</html>