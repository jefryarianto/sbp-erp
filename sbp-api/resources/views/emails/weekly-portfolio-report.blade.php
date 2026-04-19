@component('mail::message')
# Weekly Portfolio Report

{{ now()->format('d F Y') }}

## Executive Summary

{{ $executiveSummary }}

## Portfolio Summary

| Metric | Value |
|--------|-------|
| Total Projects | {{ number_format($summary['total_projects'] ?? 0, 0) }} |
| Excellent | {{ number_format($health['excellent'] ?? 0, 0) }} |
| Warning | {{ number_format($health['warning'] ?? 0, 0) }} |
| Danger | {{ number_format($health['danger'] ?? 0, 0) }} |
| Average SPI | {{ number_format($summary['average_spi'] ?? 0, 4) }} |
| Average CPI | {{ isset($summary['average_cpi']) ? number_format($summary['average_cpi'], 4) : '-' }} |

@if (!empty($topRiskProjects))
## Top Risk Projects

@foreach ($topRiskProjects as $project)
- **{{ $project['project_name'] }}**: Risk Score {{ $project['risk_score'] ?? 0 }} ({{ strtoupper($project['health'] ?? 'unknown') }})
@endforeach
@endif

@if (!empty($priorityActions))
## Priority Actions

@foreach ($priorityActions as $action)
- **{{ $action['project_name'] }}**: {{ $action['message'] ?? 'Review required' }}
@endforeach
@endif

Full portfolio dashboard report is attached as PDF.

Thanks,
{{ config('app.name') }}
@endcomponent
