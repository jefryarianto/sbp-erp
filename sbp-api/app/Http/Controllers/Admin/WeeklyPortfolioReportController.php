<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Services\PortfolioDashboardService;
use App\Domain\Master\Services\PortfolioSummaryService;
use App\Domain\Master\Services\PortfolioTrendService;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class WeeklyPortfolioReportController extends Controller
{
    public function index(
        Request $request,
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
        PortfolioTrendService $portfolioTrendService,
    ): View {
        return view('admin.reports.weekly_portfolio', $this->buildWeeklyReportData(
            request: $request,
            portfolioDashboardService: $portfolioDashboardService,
            portfolioSummaryService: $portfolioSummaryService,
            portfolioTrendService: $portfolioTrendService,
        ));
    }

    public function exportPdf(
        Request $request,
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
        PortfolioTrendService $portfolioTrendService,
    ): Response {
        $viewData = $this->buildWeeklyReportData(
            request: $request,
            portfolioDashboardService: $portfolioDashboardService,
            portfolioSummaryService: $portfolioSummaryService,
            portfolioTrendService: $portfolioTrendService,
        );

        $pdf = Pdf::loadView('admin.reports.weekly_portfolio_pdf', [
            ...$viewData,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'reportLabel' => 'Weekly Portfolio Report',
        ])->setPaper('a4', 'portrait');

        return $pdf->download('weekly-portfolio-report.pdf');
    }

    /**
     * @return array<string,mixed>
     */
    private function buildWeeklyReportData(
        Request $request,
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
        PortfolioTrendService $portfolioTrendService,
    ): array {
        $weekFilter = (string) $request->query('week', 'current');
        $weekFilter = in_array($weekFilter, ['current', 'previous'], true) ? $weekFilter : 'current';

        $portfolio = $portfolioDashboardService->getPortfolioDashboard();
        $summary = is_array($portfolio['summary'] ?? null) ? $portfolio['summary'] : [];
        $health = is_array($portfolio['health'] ?? null) ? $portfolio['health'] : [];

        $projectNamesById = DB::table('projects')
            ->select(['id', 'name'])
            ->pluck('name', 'id')
            ->all();

        $topRiskProjects = array_map(
            static function ($project) use ($projectNamesById): array {
                $projectData = is_array($project) ? $project : [];
                $projectId = (string) ($projectData['project_id'] ?? '');
                $projectData['project_name'] = $projectId !== ''
                    ? (string) ($projectNamesById[$projectId] ?? 'Unnamed Project')
                    : 'Unnamed Project';

                return $projectData;
            },
            array_slice(is_array($portfolio['top_risk_projects'] ?? null) ? $portfolio['top_risk_projects'] : [], 0, 5),
        );

        $priorityActions = array_map(
            static function ($project) use ($projectNamesById): array {
                $projectData = is_array($project) ? $project : [];
                $projectId = (string) ($projectData['project_id'] ?? '');
                $projectData['project_name'] = $projectId !== ''
                    ? (string) ($projectNamesById[$projectId] ?? 'Unnamed Project')
                    : 'Unnamed Project';

                return $projectData;
            },
            array_slice(is_array($portfolio['priority_actions'] ?? null) ? $portfolio['priority_actions'] : [], 0, 3),
        );

        $portfolioExecutiveSummary = $portfolioSummaryService->generate([
            'total_projects' => $summary['total_projects'] ?? 0,
            'danger_projects' => $health['danger'] ?? 0,
            'excellent_projects' => $health['excellent'] ?? 0,
            'avg_spi' => $summary['average_spi'] ?? 0,
            'avg_cpi' => $summary['average_cpi'] ?? 0,
        ]);

        $recommendationHighlights = array_values(array_filter(array_unique(array_map(
            static fn (array $project): string => (string) ($project['top_recommendation'] ?? ''),
            $priorityActions,
        ))));

        return [
            'weekFilter' => $weekFilter,
            'summary' => $summary,
            'portfolioTrend' => $portfolioTrendService->compareForWeek($weekFilter),
            'portfolioExecutiveSummary' => $portfolioExecutiveSummary,
            'topRiskProjects' => $topRiskProjects,
            'priorityActions' => $priorityActions,
            'recommendationHighlights' => $recommendationHighlights,
        ];
    }
}
