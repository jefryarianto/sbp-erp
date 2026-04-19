<?php

namespace App\Http\Controllers\Api;

use App\Domain\Approval\Services\DailyReportApprovalService;
use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Finance\Services\AutoJournalFromDailyReportService;
use App\Domain\Inventory\Services\ApplyDailyReportMaterialUsageToStockService;
use App\Domain\Master\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDailyReportEquipmentRequest;
use App\Http\Requests\Api\StoreDailyReportLaborRequest;
use App\Http\Requests\Api\StoreDailyReportMaterialUsageRequest;
use App\Http\Requests\Api\StoreDailyReportRequest;
use App\Http\Requests\Api\StoreDailyReportWorkItemRequest;
use App\Http\Requests\Api\SubmitDailyReportRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyReportController extends Controller
{
    public function store(StoreDailyReportRequest $request, Project $project): JsonResponse
    {
        $dailyReport = DB::transaction(function () use ($request, $project): DailyReport {
            return DailyReport::query()->create([
                'project_id' => $project->getKey(),
                'report_date' => $request->validated('report_date'),
                'shift' => $request->validated('shift', 'day'),
                'weather' => $request->validated('weather'),
                'weather_impact' => $request->validated('weather_impact', 'none'),
                'created_by' => $request->validated('created_by'),
                'status' => 'draft',
                'approval_level' => $request->validated('approval_level', 0),
            ]);
        });

        return response()->json($this->loadDailyReport($dailyReport), 201);
    }

    public function index(Project $project): JsonResponse
    {
        $reports = DailyReport::query()
            ->with([
                'creator',
                'workItems.rapItem',
                'equipmentUsages.equipment',
                'laborEntries.laborType',
                'materialUsages.material',
            ])
            ->where('project_id', $project->getKey())
            ->orderByDesc('report_date')
            ->get();

        return response()->json($reports);
    }

    public function storeWorkItem(
        StoreDailyReportWorkItemRequest $request,
        Project $project,
        DailyReport $dailyReport,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $rapItemId = $request->validated('rap_item_id');
        $rapPlannedVolume = DB::table('rap_items as rap')
            ->join('rap_headers as headers', 'headers.id', '=', 'rap.rap_header_id')
            ->where('rap.id', $rapItemId)
            ->where('headers.project_id', $project->getKey())
            ->value('rap.volume_planned');

        if ($rapPlannedVolume === null) {
            throw ValidationException::withMessages([
                'rap_item_id' => ['RAP item does not belong to the selected project.'],
            ]);
        }

        $cumulativeVolume = (float) $request->validated('cumulative_volume', 0);
        $plannedVolume = (float) $rapPlannedVolume;

        if ($cumulativeVolume > $plannedVolume) {
            throw ValidationException::withMessages([
                'cumulative_volume' => ['Cumulative actual exceeds RAP planned volume for this item.'],
            ]);
        }

        $incomingVolumeActual = (float) $request->validated('volume_actual', 0);
        $cumulativeActual = (float) DB::table('daily_report_work_items as work_items')
            ->join('daily_reports as reports', 'reports.id', '=', 'work_items.daily_report_id')
            ->where('reports.project_id', $project->getKey())
            ->where('work_items.rap_item_id', $rapItemId)
            ->sum('work_items.volume_actual');

        if (($cumulativeActual + $incomingVolumeActual) > $plannedVolume) {
            throw ValidationException::withMessages([
                'volume_actual' => ['Cumulative actual exceeds RAP planned volume for this item.'],
            ]);
        }

        $workItem = DB::transaction(function () use ($request, $dailyReport) {
            return $dailyReport->workItems()->create([
                'rap_item_id' => $request->validated('rap_item_id'),
                'volume_planned' => $request->validated('volume_planned', 0),
                'volume_actual' => $request->validated('volume_actual', 0),
                'deviation' => $request->validated('deviation', 0),
                'cumulative_volume' => $request->validated('cumulative_volume', 0),
                'labor_count' => $request->validated('labor_count'),
                'calculation_result' => $request->validated('calculation_result'),
            ]);
        });

        return response()->json($workItem->load('rapItem'), 201);
    }

    public function storeEquipment(
        StoreDailyReportEquipmentRequest $request,
        Project $project,
        DailyReport $dailyReport,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $hmStart = (float) $request->validated('hm_start');
        $hmEnd = (float) $request->validated('hm_end');
        $hmUsed = $hmEnd - $hmStart;

        if ($hmUsed > 24) {
            throw ValidationException::withMessages([
                'hm_used' => ['HM used must not exceed 24 hours.'],
            ]);
        }

        $equipmentUsage = DB::transaction(function () use ($request, $dailyReport, $hmUsed) {
            return $dailyReport->equipmentUsages()->create([
                'equipment_id' => $request->validated('equipment_id'),
                'hm_start' => $request->validated('hm_start'),
                'hm_end' => $request->validated('hm_end'),
                'hm_used' => $hmUsed,
                'condition' => $request->validated('condition', 'normal'),
                'operator_name' => $request->validated('operator_name'),
                'fuel_filled' => $request->validated('fuel_filled', 0),
            ]);
        });

        return response()->json($equipmentUsage->load('equipment'), 201);
    }

    public function submit(
        SubmitDailyReportRequest $request,
        Project $project,
        DailyReport $dailyReport,
        DailyReportApprovalService $approvalService,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $approvalService->initializeOnSubmit($dailyReport);

        return response()->json($this->loadDailyReport($dailyReport->fresh()));
    }

    public function approve(
        Request $request,
        Project $project,
        DailyReport $dailyReport,
        DailyReportApprovalService $approvalService,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        $data = $request->validate([
            'comments' => ['nullable', 'string'],
        ]);

        $approverUserId = $request->user()?->getAuthIdentifier();

        if (! is_string($approverUserId)) {
            abort(401);
        }

        $approval = $approvalService->approve($dailyReport, $approverUserId, $data['comments'] ?? null);

        return response()->json($approval);
    }

    public function reject(
        Request $request,
        Project $project,
        DailyReport $dailyReport,
        DailyReportApprovalService $approvalService,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        $data = $request->validate([
            'comments' => ['nullable', 'string'],
        ]);

        $approverUserId = $request->user()?->getAuthIdentifier();

        if (! is_string($approverUserId)) {
            abort(401);
        }

        $approval = $approvalService->reject($dailyReport, $approverUserId, $data['comments'] ?? null);

        return response()->json($approval);
    }

    public function storeLabor(
        StoreDailyReportLaborRequest $request,
        Project $project,
        DailyReport $dailyReport,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $labor = DB::transaction(function () use ($request, $dailyReport) {
            return $dailyReport->laborEntries()->updateOrCreate(
                ['labor_type_id' => $request->validated('labor_type_id')],
                ['quantity' => $request->validated('quantity')],
            );
        });

        return response()->json($labor->load('laborType'), 201);
    }

    public function storeMaterialUsage(
        StoreDailyReportMaterialUsageRequest $request,
        Project $project,
        DailyReport $dailyReport,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $materialUsage = DB::transaction(function () use ($request, $dailyReport) {
            return $dailyReport->materialUsages()->updateOrCreate(
                ['material_id' => $request->validated('material_id')],
                ['quantity' => $request->validated('quantity')],
            );
        });

        return response()->json($materialUsage->load('material'), 201);
    }

    public function autoJournal(
        Project $project,
        DailyReport $dailyReport,
        AutoJournalFromDailyReportService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $journalEntry = $service->execute((string) $dailyReport->getKey());

        return response()->json($journalEntry, 201);
    }

    public function applyStock(
        Request $request,
        Project $project,
        DailyReport $dailyReport,
        ApplyDailyReportMaterialUsageToStockService $service,
    ): JsonResponse {
        $this->ensureProjectScope($project, $dailyReport);

        if ($dailyReport->isLocked()) {
            return $this->lockedResponse();
        }

        $actorUserId = $request->user()?->getAuthIdentifier();

        $service->execute((string) $dailyReport->getKey(), is_string($actorUserId) ? $actorUserId : null);

        return response()->json([
            'message' => 'Stock mutation from daily report material usage has been applied.',
            'daily_report_id' => (string) $dailyReport->getKey(),
        ], 201);
    }

    private function loadDailyReport(DailyReport $dailyReport): DailyReport
    {
        return $dailyReport->load([
            'project',
            'creator',
            'workItems.rapItem',
            'equipmentUsages.equipment',
            'laborEntries.laborType',
            'materialUsages.material',
            'approval.flow',
            'approval.histories.approver',
        ]);
    }

    private function ensureProjectScope(Project $project, DailyReport $dailyReport): void
    {
        if ($dailyReport->project_id !== $project->getKey()) {
            abort(404);
        }
    }

    private function lockedResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Daily report is locked and cannot be modified',
        ], 422);
    }
}
