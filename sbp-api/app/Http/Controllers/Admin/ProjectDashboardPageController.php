<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Services\PortfolioDashboardService;
use App\Domain\Master\Services\PortfolioSummaryService;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ProjectDashboardPageController extends Controller
{
    public function index(
        Request $request,
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
    ): View
    {
        $viewData = $this->buildPortfolioViewData(
            request: $request,
            portfolioDashboardService: $portfolioDashboardService,
            portfolioSummaryService: $portfolioSummaryService,
        );

        return view('admin.dashboard', $viewData);
    }

    public function exportPdf(
        Request $request,
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
    ): Response {
        $viewData = $this->buildPortfolioViewData(
            request: $request,
            portfolioDashboardService: $portfolioDashboardService,
            portfolioSummaryService: $portfolioSummaryService,
        );

        $pdf = Pdf::loadView('admin.dashboard_pdf', [
            ...$viewData,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'reportLabel' => 'Portfolio Dashboard Report',
        ])->setPaper('a4', 'portrait');

        return $pdf->download('portfolio-dashboard.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPortfolioViewData(
        Request $request,
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
    ): array {
        $portfolio = $portfolioDashboardService->getPortfolioDashboard();
        $projects = is_array($portfolio['projects'] ?? null) ? $portfolio['projects'] : [];
        $selectedFilter = (string) $request->query('filter', 'all');

        $projectNamesById = DB::table('projects')
            ->select(['id', 'name'])
            ->pluck('name', 'id')
            ->all();

        $projects = array_map(
            static function ($project) use ($projectNamesById): array {
                $projectData = is_array($project) ? $project : [];
                $projectId = (string) ($projectData['project_id'] ?? '');

                $projectData['project_name'] = $projectId !== ''
                    ? (string) ($projectNamesById[$projectId] ?? 'Unnamed Project')
                    : 'Unnamed Project';

                return $projectData;
            },
            $projects,
        );

        $filterCounts = [
            'all' => count($projects),
            'danger' => count(array_filter($projects, static fn (array $project): bool => ($project['health'] ?? null) === 'danger')),
            'in_progress' => count(array_filter($projects, static fn (array $project): bool => ($project['status'] ?? null) === 'in_progress')),
            'not_started' => count(array_filter($projects, static fn (array $project): bool => ($project['status'] ?? null) === 'not_started')),
        ];

        $projects = match ($selectedFilter) {
            'danger' => array_values(array_filter($projects, static fn (array $project): bool => ($project['health'] ?? null) === 'danger')),
            'in_progress' => array_values(array_filter($projects, static fn (array $project): bool => ($project['status'] ?? null) === 'in_progress')),
            'not_started' => array_values(array_filter($projects, static fn (array $project): bool => ($project['status'] ?? null) === 'not_started')),
            default => $projects,
        };

        $mostCriticalProject = is_array($portfolio['most_critical_project'] ?? null)
            ? $portfolio['most_critical_project']
            : null;

        $topRiskProjects = is_array($portfolio['top_risk_projects'] ?? null)
            ? $portfolio['top_risk_projects']
            : [];

        $topRiskProjects = array_map(
            static function ($project) use ($projectNamesById): array {
                $projectData = is_array($project) ? $project : [];
                $projectId = (string) ($projectData['project_id'] ?? '');

                $projectData['project_name'] = $projectId !== ''
                    ? (string) ($projectNamesById[$projectId] ?? 'Unnamed Project')
                    : 'Unnamed Project';

                return $projectData;
            },
            $topRiskProjects,
        );

        $priorityActions = is_array($portfolio['priority_actions'] ?? null)
            ? $portfolio['priority_actions']
            : [];

        $priorityActions = array_map(
            static function ($project) use ($projectNamesById): array {
                $projectData = is_array($project) ? $project : [];
                $projectId = (string) ($projectData['project_id'] ?? '');

                $projectData['project_name'] = $projectId !== ''
                    ? (string) ($projectNamesById[$projectId] ?? 'Unnamed Project')
                    : 'Unnamed Project';

                return $projectData;
            },
            $priorityActions,
        );

        if ($mostCriticalProject !== null) {
            $criticalProjectId = (string) ($mostCriticalProject['project_id'] ?? '');
            $mostCriticalProject['project_name'] = $criticalProjectId !== ''
                ? (string) ($projectNamesById[$criticalProjectId] ?? 'Unnamed Project')
                : 'Unnamed Project';
        }

        $summary = is_array($portfolio['summary'] ?? null) ? $portfolio['summary'] : [];
        $health = is_array($portfolio['health'] ?? null) ? $portfolio['health'] : [];

        $portfolioExecutiveSummary = $portfolioSummaryService->generate([
            'total_projects' => $summary['total_projects'] ?? 0,
            'danger_projects' => $health['danger'] ?? 0,
            'excellent_projects' => $health['excellent'] ?? 0,
            'avg_spi' => $summary['average_spi'] ?? 0,
            'avg_cpi' => $summary['average_cpi'] ?? 0,
        ]);

        $alerts = \App\Domain\Master\Models\Alert::query()
            ->orderByDesc('detected_at')
            ->limit(10)
            ->get()
            ->map(static fn (\App\Domain\Master\Models\Alert $alert) => [
                'id' => (string) $alert->getKey(),
                'scope' => (string) $alert->scope,
                'project_id' => $alert->project_id,
                'alert_type' => (string) $alert->alert_type,
                'alert_level' => (string) $alert->alert_level,
                'title' => (string) $alert->title,
                'message' => (string) $alert->message,
                'metadata' => $alert->metadata,
                'detected_at' => $alert->detected_at?->format('d mmmm Y H:i'),
                'is_read' => (bool) $alert->is_read,
            ])
            ->all();

        $unreadAlertCount = \App\Domain\Master\Models\Alert::query()
            ->where('is_read', false)
            ->count();

        return [
            'summary' => $summary,
            'health' => is_array($portfolio['health'] ?? null) ? $portfolio['health'] : [],
            'projects' => $projects,
            'priorityActions' => $priorityActions,
            'selectedFilter' => $selectedFilter,
            'filterCounts' => $filterCounts,
            'mostCriticalProject' => $mostCriticalProject,
            'portfolioHealth' => is_array($portfolio['portfolio_health'] ?? null) ? $portfolio['portfolio_health'] : [],
            'portfolioTrend' => is_array($portfolio['portfolio_trend'] ?? null) ? $portfolio['portfolio_trend'] : [],
            'topRiskProjects' => $topRiskProjects,
            'portfolioExecutiveSummary' => $portfolioExecutiveSummary,
            'alerts' => $alerts,
            'unreadAlertCount' => $unreadAlertCount,
        ];
    }
}
