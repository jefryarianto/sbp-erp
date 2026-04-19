<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Services\DashboardRapItemService;
use App\Domain\Master\Services\DashboardService;
use App\Domain\Master\Services\ExecutiveSummaryService;
use App\Domain\Master\Services\ProjectProgressCurveService;
use App\Domain\Master\Services\ProjectRiskTrendService;
use App\Http\Controllers\Controller;
use App\Services\ProjectBenchmarkService;
use App\Services\ProjectPredictiveRiskService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProjectDashboardController extends Controller
{
    public function show(
        Project $project,
        DashboardService $dashboardService,
        DashboardRapItemService $dashboardRapItemService,
        ProjectProgressCurveService $projectProgressCurveService,
        ProjectRiskTrendService $projectRiskTrendService,
        ProjectBenchmarkService $projectBenchmarkService,
        ProjectPredictiveRiskService $projectPredictiveRiskService,
    ): View {
        $projectId = (string) $project->getKey();

        try {
            $dashboard = $dashboardService->getProjectDashboard($projectId);
        } catch (\Exception $e) {
            report($e);
            $dashboard = ['error' => 'Gagal memuat data dashboard'];
        }

        try {
            $rapItems = $dashboardRapItemService->getProjectRapItems($projectId);
        } catch (\Exception $e) {
            report($e);
            $rapItems = [];
        }

        try {
            $progressCurve = $projectProgressCurveService->getProjectProgressCurve($projectId);
        } catch (\Exception $e) {
            report($e);
            $progressCurve = [];
        }

        try {
            $riskTrend = $projectRiskTrendService->getProjectRiskTrend($projectId);
        } catch (\Exception $e) {
            report($e);
            $riskTrend = [];
        }

        try {
            $benchmark = $projectBenchmarkService->calculate($projectId);
        } catch (\Exception $e) {
            report($e);
            $benchmark = null;
        }

        try {
            $predictiveRisk = $projectPredictiveRiskService->forecast($projectId);
        } catch (\Exception $e) {
            report($e);
            $predictiveRisk = null;
        }

        return view('admin.projects.dashboard', [
            'project' => $project,
            'dashboard' => is_array($dashboard) ? $dashboard : [],
            'rapItems' => is_array($rapItems) ? $rapItems : [],
            'progressCurve' => is_array($progressCurve) ? $progressCurve : [],
            'riskTrend' => is_array($riskTrend) ? $riskTrend : [],
            'benchmark' => $benchmark,
            'predictiveRisk' => $predictiveRisk,
        ]);
    }

    public function exportPdf(
        Request $request,
        Project $project,
        DashboardService $dashboardService,
        DashboardRapItemService $dashboardRapItemService,
        ProjectProgressCurveService $projectProgressCurveService,
        ProjectRiskTrendService $projectRiskTrendService,
        ExecutiveSummaryService $executiveSummaryService,
    ): Response {
        $projectId = (string) $project->getKey();

        $dashboard = $dashboardService->getProjectDashboard($projectId);
        $rapItems = $dashboardRapItemService->getProjectRapItems($projectId);
        $progressCurve = $projectProgressCurveService->getProjectProgressCurve($projectId);
        $riskTrend = $projectRiskTrendService->getProjectRiskTrend($projectId);

        $logoImage = $this->resolveImageInput(
            dataUri: (string) $request->input('logo_image', ''),
            relativePath: (string) $request->input('logo_path', ''),
        );

        $progressChartImage = $this->resolveImageInput(
            dataUri: (string) $request->input('progress_chart_image', ''),
            relativePath: (string) $request->input('progress_chart_path', ''),
        );

        $costChartImage = $this->resolveImageInput(
            dataUri: (string) $request->input('cost_chart_image', ''),
            relativePath: (string) $request->input('cost_chart_path', ''),
        );

        $riskChartImage = $this->resolveImageInput(
            dataUri: (string) $request->input('risk_chart_image', ''),
            relativePath: (string) $request->input('risk_chart_path', ''),
        );

        $dashboardData = is_array($dashboard) ? $dashboard : [];
        $progressCurveData = is_array($progressCurve) ? $progressCurve : [];
        $forecast = is_array($progressCurveData['forecast'] ?? null) ? $progressCurveData['forecast'] : [];
        $prediction = is_array($dashboardData['prediction'] ?? null) ? $dashboardData['prediction'] : [];
        $riskTrendData = is_array($riskTrend) ? $riskTrend : [];
        $riskTrendPoints = is_array($riskTrendData['trend'] ?? null) ? $riskTrendData['trend'] : [];

        $executiveSummaryText = $executiveSummaryService->generate([
            'progress_percent' => $dashboardData['progress_percent'] ?? 0,
            'spi' => $dashboardData['spi'] ?? 0,
            'cpi' => $dashboardData['cpi'] ?? 0,
            'variance' => $forecast['variance'] ?? 0,
            'delay_risk' => $prediction['delay_risk'] ?? 'low',
        ]);

        $pdf = Pdf::loadView('admin.projects.dashboard_pdf', [
            'project' => $project,
            'dashboard' => $dashboardData,
            'rapItems' => is_array($rapItems) ? $rapItems : [],
            'progressCurve' => $progressCurveData,
            'riskTrend' => $riskTrendData,
            'riskTrendPoints' => $riskTrendPoints,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'logoImage' => $logoImage,
            'progressChartImage' => $progressChartImage,
            'costChartImage' => $costChartImage,
            'riskChartImage' => $riskChartImage,
            'reportLabel' => 'Project Dashboard Report',
            'executiveSummaryText' => $executiveSummaryText,
        ])->setPaper('a4', 'portrait');

        return $pdf->download(sprintf('project-dashboard-%s.pdf', $projectId));
    }

    private function resolveImageInput(string $dataUri = '', string $relativePath = ''): ?string
    {
        $trimmedDataUri = trim($dataUri);
        if (strlen($trimmedDataUri) > 5_000_000) {
            return null;
        }

        if ($trimmedDataUri !== '' && preg_match('/^data:image\/(png|jpg|jpeg|webp);base64,[A-Za-z0-9+\/=\r\n]+$/', $trimmedDataUri) === 1) {
            return preg_replace('/\s+/', '', $trimmedDataUri);
        }

        $safeRelativePath = trim($relativePath);
        if ($safeRelativePath === '') {
            return null;
        }

        $safeRelativePath = ltrim(str_replace('..', '', $safeRelativePath), '/\\');
        $absolutePath = public_path($safeRelativePath);

        if (! is_file($absolutePath)) {
            return null;
        }

        return 'file://'.str_replace('\\', '/', $absolutePath);
    }
}
