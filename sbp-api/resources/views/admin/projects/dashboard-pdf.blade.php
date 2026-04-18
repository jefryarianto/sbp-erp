<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $project->name }} Dashboard PDF</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1, h2 { margin: 0 0 8px 0; }
        h1 { font-size: 20px; }
        h2 { font-size: 14px; margin-top: 18px; }
        .muted { color: #6b7280; }
        .grid { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .grid th, .grid td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        .grid th { background: #f3f4f6; }
        .kpi td { width: 50%; }
        .section { margin-top: 16px; }
        .small { font-size: 11px; }
    </style>
</head>
<body>
    @php
        $dashboardAlerts = is_array($dashboard['alerts'] ?? null) ? $dashboard['alerts'] : [];
        $forecast = is_array($progressCurve['forecast'] ?? null) ? $progressCurve['forecast'] : [];
        $forecastVariance = $forecast['variance'] ?? null;
        $forecastLabel = $forecastVariance === null ? '-' : ((float) $forecastVariance > 0 ? 'Under Budget' : ((float) $forecastVariance < 0 ? 'Over Budget' : 'On Budget'));
        $rapRows = is_array($rapItems) ? $rapItems : [];
    @endphp

    <h1>{{ $project->name }} Dashboard</h1>
    <div class="muted small">Project ID: {{ $project->getKey() }}</div>

    <div class="section">
        <h2>KPI</h2>
        <table class="grid kpi">
            <tr><th>Metric</th><th>Value</th></tr>
            <tr><td>RAP Total</td><td>{{ number_format((float) ($dashboard['rap_total'] ?? 0), 2, '.', ',') }}</td></tr>
            <tr><td>Actual Cost</td><td>{{ number_format((float) ($dashboard['actual_cost'] ?? 0), 2, '.', ',') }}</td></tr>
            <tr><td>Progress</td><td>{{ number_format((float) ($dashboard['progress_percent'] ?? 0), 2, '.', ',') }}%</td></tr>
            <tr><td>SPI</td><td>{{ number_format((float) ($dashboard['spi'] ?? 0), 4, '.', ',') }} ({{ $dashboard['spi_label'] ?? '-' }})</td></tr>
            <tr><td>CPI</td><td>{{ number_format((float) ($dashboard['cpi'] ?? 0), 4, '.', ',') }} ({{ $dashboard['cpi_label'] ?? '-' }})</td></tr>
        </table>
    </div>

    <div class="section">
        <h2>Forecast</h2>
        <table class="grid">
            <tr><th>EAC</th><th>ETC</th><th>Variance</th><th>Variance Label</th></tr>
            <tr>
                <td>{{ isset($forecast['eac']) && $forecast['eac'] !== null ? number_format((float) $forecast['eac'], 2, '.', ',') : '-' }}</td>
                <td>{{ isset($forecast['etc']) && $forecast['etc'] !== null ? number_format((float) $forecast['etc'], 2, '.', ',') : '-' }}</td>
                <td>{{ isset($forecast['variance']) && $forecast['variance'] !== null ? number_format((float) $forecast['variance'], 2, '.', ',') : '-' }}</td>
                <td>{{ $forecastLabel }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h2>Alerts</h2>
        <table class="grid">
            <tr><th>Type</th><th>Level</th><th>Message</th></tr>
            @forelse ($dashboardAlerts as $alert)
                <tr>
                    <td>{{ $alert['type'] ?? '-' }}</td>
                    <td>{{ $alert['level'] ?? '-' }}</td>
                    <td>{{ $alert['message'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No alerts.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="section">
        <h2>RAP Table</h2>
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
                <tr><td colspan="5">No RAP items available.</td></tr>
            @endforelse
        </table>
    </div>
</body>
</html>