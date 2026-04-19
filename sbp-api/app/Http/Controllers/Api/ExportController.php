<?php

namespace App\Http\Controllers\Api;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Master\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportController extends Controller
{
    private const SUPPORTED_FORMATS = ['csv', 'xlsx'];

    private const SUPPORTED_ENTITIES = [
        'projects' => Project::class,
        'daily-reports' => DailyReport::class,
        'journals' => JournalEntry::class,
    ];

    public function export(Request $request, string $entity)
    {
        $format = strtolower($request->query('format', 'csv'));

        if (! in_array($format, self::SUPPORTED_FORMATS)) {
            return response()->json([
                'error' => 'Format tidak didukung. Gunakan: csv atau xlsx',
            ], 422);
        }

        if (! isset(self::SUPPORTED_ENTITIES[$entity])) {
            return response()->json([
                'error' => 'Entitas tidak ditemukan. Available: '.implode(', ', array_keys(self::SUPPORTED_ENTITIES)),
            ], 404);
        }

        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $modelClass = self::SUPPORTED_ENTITIES[$entity];
        $query = $modelClass::query();

        // Apply date filtering if applicable
        $query = $this->applyDateFilter($query, $entity, $dateFrom, $dateTo);

        // Apply additional filters based on entity
        $query = $this->applyFilters($query, $entity, $request);

        $data = $query->get();

        $filename = $entity.'_export_'.now()->format('Y-m-d_His');

        return $this->exportData($data, $entity, $format, $filename);
    }

    private function applyDateFilter($query, string $entity, ?string $dateFrom, ?string $dateTo)
    {
        $dateColumn = match ($entity) {
            'projects' => 'start_date',
            'daily-reports' => 'report_date',
            'journals' => 'journal_date',
            default => 'created_at',
        };

        return $query->when($dateFrom, function ($q) use ($dateColumn, $dateFrom) {
            $q->whereDate($dateColumn, '>=', $dateFrom);
        })->when($dateTo, function ($q) use ($dateColumn, $dateTo) {
            $q->whereDate($dateColumn, '<=', $dateTo);
        });
    }

    private function applyFilters($query, string $entity, Request $request)
    {
        return match ($entity) {
            'projects' => $this->filterProjects($query, $request),
            'daily-reports' => $this->filterDailyReports($query, $request),
            'journals' => $this->filterJournals($query, $request),
            default => $query,
        };
    }

    private function filterProjects($query, Request $request)
    {
        return $query->when($request->filled('status'), function ($q) use ($request) {
            $q->where('status', $request->query('status'));
        })->when($request->filled('search'), function ($q) use ($request) {
            $q->where(function ($sub) use ($request) {
                $search = mb_strtolower((string) $request->query('search'));
                $sub->whereRaw('LOWER(name) LIKE ?', ['%'.$search.'%'])
                    ->orWhereRaw('LOWER(code) LIKE ?', ['%'.$search.'%']);
            });
        });
    }

    private function filterDailyReports($query, Request $request)
    {
        return $query->when($request->filled('project_id'), function ($q) use ($request) {
            $q->where('project_id', $request->query('project_id'));
        })->when($request->filled('status'), function ($q) use ($request) {
            $q->where('status', $request->query('status'));
        });
    }

    private function filterJournals($query, Request $request)
    {
        return $query->when($request->filled('posted'), function ($q) use ($request) {
            $q->where('posted', filter_var($request->query('posted'), FILTER_VALIDATE_BOOLEAN));
        })->when($request->filled('source'), function ($q) use ($request) {
            $q->where('source', $request->query('source'));
        });
    }

    private function exportData($data, string $entity, string $format, string $filename)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(ucfirst($entity));

        $headers = $this->getHeaders($entity);
        $sheet->fromArray($headers, null, 'A1');

        $rows = $this->formatRows($data, $entity);
        $sheet->fromArray($rows, null, 'A2');

        foreach (range('A', chr(65 + count($headers) - 1)) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $response = response()->stream(function () use ($spreadsheet, $format) {
            if ($format === 'csv') {
                $writer = new Csv($spreadsheet);
            } else {
                $writer = new Xlsx($spreadsheet);
            }

            $writer->save('php://output');
        });

        $contentType = $format === 'csv' ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return $response->header('Content-Type', $contentType)
            ->header('Content-Disposition', "attachment; filename={$filename}.{$format}");
    }

    private function getHeaders(string $entity): array
    {
        return match ($entity) {
            'projects' => ['ID', 'Kode', 'Nama Proyek', 'Lokasi', 'Status', 'Nilai Kontrak', 'Tanggal Mulai', 'Tanggal Selesai', 'Tanggal Dibuat'],
            'daily-reports' => ['ID', 'Project ID', 'Tanggal Laporan', 'Shift', 'Cuaca', 'Status', 'Approval Level', 'Dibuat Oleh', 'Tanggal Dibuat'],
            'journals' => ['ID', 'Kode Jurnal', 'Tanggal', 'Deskripsi', 'Sumber', 'Posted', 'Bulan Fiscal', 'Tahun Fiscal', 'Total Debit', 'Total Credit', 'Tanggal Dibuat'],
            default => ['ID', 'Created At'],
        };
    }

    private function formatRows($data, string $entity): array
    {
        return $data->map(function ($item) use ($entity) {
            return match ($entity) {
                'projects' => [
                    $item->id,
                    $item->code ?? '',
                    $item->name ?? '',
                    $item->location ?? '',
                    $item->status ?? '',
                    $item->contract_value ?? 0,
                    $item->start_date?->format('Y-m-d') ?? '',
                    $item->end_date?->format('Y-m-d') ?? '',
                    $item->created_at?->format('Y-m-d H:i:s') ?? '',
                ],
                'daily-reports' => [
                    $item->id,
                    $item->project_id,
                    $item->report_date?->format('Y-m-d') ?? '',
                    $item->shift ?? '',
                    $item->weather ?? '',
                    $item->status ?? '',
                    $item->approval_level ?? 0,
                    $item->created_by ?? '',
                    $item->created_at?->format('Y-m-d H:i:s') ?? '',
                ],
                'journals' => [
                    $item->id,
                    $item->journal_code ?? '',
                    $item->journal_date?->format('Y-m-d') ?? '',
                    $item->description ?? '',
                    $item->source ?? '',
                    $item->posted ? 'Ya' : 'Tidak',
                    $item->fiscal_month ?? '',
                    $item->fiscal_year ?? '',
                    $item->total_debit ?? 0,
                    $item->total_credit ?? 0,
                    $item->created_at?->format('Y-m-d H:i:s') ?? '',
                ],
                default => [$item->id, $item->created_at?->format('Y-m-d H:i:s') ?? ''],
            };
        })->toArray();
    }
}
