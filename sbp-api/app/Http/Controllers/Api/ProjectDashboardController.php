<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Project;
use App\Domain\Master\Services\DashboardRapItemService;
use App\Domain\Master\Services\DashboardService;
use App\Domain\Master\Services\PortfolioDashboardService;
use App\Domain\Master\Services\ProjectProgressCurveService;
use App\Domain\Master\Services\ProjectRiskTrendService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ProjectDashboardController extends Controller
{
    public function portfolio(PortfolioDashboardService $portfolioDashboardService): JsonResponse
    {
        return response()->json(
            $portfolioDashboardService->getPortfolioDashboard(),
            200,
            [],
            JSON_PRESERVE_ZERO_FRACTION,
        );
    }

    public function show(Project $project, DashboardService $dashboardService): JsonResponse
    {
        try {
            $dashboard = $dashboardService->getProjectDashboard((string) $project->getKey());
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'error' => 'Gagal memuat data dashboard',
                'message' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan pada server',
            ], 500);
        }

        return response()->json($dashboard);
    }

    public function rapItems(Project $project, DashboardRapItemService $dashboardRapItemService): JsonResponse
    {
        return response()->json(
            $dashboardRapItemService->getProjectRapItems((string) $project->getKey()),
            200,
            [],
            JSON_PRESERVE_ZERO_FRACTION,
        );
    }

    public function progressCurve(Project $project, ProjectProgressCurveService $projectProgressCurveService): JsonResponse
    {
        return response()->json(
            $projectProgressCurveService->getProjectProgressCurve((string) $project->getKey()),
            200,
            [],
            JSON_PRESERVE_ZERO_FRACTION,
        );
    }

    public function riskTrend(Project $project, ProjectRiskTrendService $projectRiskTrendService): JsonResponse
    {
        return response()->json(
            $projectRiskTrendService->getProjectRiskTrend((string) $project->getKey()),
            200,
            [],
            JSON_PRESERVE_ZERO_FRACTION,
        );
    }
}
