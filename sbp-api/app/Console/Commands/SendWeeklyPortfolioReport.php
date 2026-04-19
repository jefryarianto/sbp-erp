<?php

namespace App\Console\Commands;

use App\Domain\Master\Services\PortfolioDashboardService;
use App\Domain\Master\Services\PortfolioSummaryService;
use App\Mail\WeeklyPortfolioReportMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendWeeklyPortfolioReport extends Command
{
    protected $signature = 'portfolio:send-weekly-report';

    protected $description = 'Send weekly portfolio report email with PDF attachment';

    public function handle(
        PortfolioDashboardService $portfolioDashboardService,
        PortfolioSummaryService $portfolioSummaryService,
    ): int {
        $this->info('Generating weekly portfolio report...');

        $portfolio = $portfolioDashboardService->getPortfolioDashboard();
        $projects = is_array($portfolio['projects'] ?? null) ? $portfolio['projects'] : [];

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
            is_array($portfolio['top_risk_projects'] ?? null) ? $portfolio['top_risk_projects'] : []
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
            is_array($portfolio['priority_actions'] ?? null) ? $portfolio['priority_actions'] : []
        );

        $summary = is_array($portfolio['summary'] ?? null) ? $portfolio['summary'] : [];
        $health = is_array($portfolio['health'] ?? null) ? $portfolio['health'] : [];
        $portfolioHealth = is_array($portfolio['portfolio_health'] ?? null) ? $portfolio['portfolio_health'] : [];

        $executiveSummary = $portfolioSummaryService->generate([
            'total_projects' => $summary['total_projects'] ?? 0,
            'danger_projects' => $health['danger'] ?? 0,
            'excellent_projects' => $health['excellent'] ?? 0,
            'avg_spi' => $summary['average_spi'] ?? 0,
            'avg_cpi' => $summary['average_cpi'] ?? 0,
        ]);

        $this->info('Generating PDF...');

        $pdf = Pdf::loadView('admin.dashboard_pdf', [
            'summary' => $summary,
            'health' => $health,
            'projects' => $projects,
            'portfolioHealth' => $portfolioHealth,
            'portfolioTrend' => is_array($portfolio['portfolio_trend'] ?? null) ? $portfolio['portfolio_trend'] : [],
            'portfolioExecutiveSummary' => $executiveSummary,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'reportLabel' => 'Weekly Portfolio Report',
        ])->setPaper('a4', 'portrait');

        $pdfContent = $pdf->output();

        $this->info('Sending email...');

        $recipientEmails = config('mail.portfolio_report_recipients', [
            config('mail.from.address'),
        ]);

        Mail::to($recipientEmails)->send(new WeeklyPortfolioReportMail(
            summary: $summary,
            health: $health,
            portfolioHealth: $portfolioHealth,
            topRiskProjects: array_slice($topRiskProjects, 0, 5),
            priorityActions: array_slice($priorityActions, 0, 5),
            executiveSummary: $executiveSummary,
            pdfContent: $pdfContent,
        ));

        $this->info('Weekly portfolio report sent successfully!');

        return Command::SUCCESS;
    }
}
