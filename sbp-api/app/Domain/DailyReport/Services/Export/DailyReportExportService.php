<?php

namespace App\Domain\DailyReport\Services\Export;

use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Master\Services\Export\CsvExportService;
use App\Domain\Master\Services\Export\ExcelExportService;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyReportExportService
{
    protected ExcelExportService $excelExport;

    protected CsvExportService $csvExport;

    public function __construct()
    {
        $this->excelExport = new ExcelExportService;
        $this->csvExport = new CsvExportService;
    }

    /**
     * @param  Collection<int, DailyReport>  $reports
     */
    public function toExcel(Collection $reports): StreamedResponse
    {
        $data = $this->prepareData($reports);
        $headers = $this->getHeaders();

        $exportService = new class($this->excelExport) extends ExcelExportService
        {
            public function __construct(ExcelExportService $excel)
            {
                $this->spreadsheet = $excel->spreadsheet;
            }

            protected function mapData(array $data, array $headers): array
            {
                return array_map(function ($item) {
                    return [
                        'report_code' => $item['report_code'] ?? '',
                        'report_date' => $item['report_date'] ?? '',
                        'project_name' => $item['project_name'] ?? '',
                        'shift' => $item['shift'] ?? '',
                        'weather' => $item['weather'] ?? '',
                        'weather_impact' => $item['weather_impact'] ?? '',
                        'work_item_count' => $item['work_item_count'] ?? 0,
                        'labor_count' => $item['labor_count'] ?? 0,
                        'equipment_count' => $item['equipment_count'] ?? 0,
                        'material_count' => $item['material_count'] ?? 0,
                        'status' => $item['status'] ?? '',
                        'created_by' => $item['created_by'] ?? '',
                    ];
                }, $data);
            }
        };

        return $exportService->export($data, $headers, 'DailyReports');
    }

    /**
     * @param  Collection<int, DailyReport>  $reports
     */
    public function toCsv(Collection $reports): StreamedResponse
    {
        $data = $this->prepareData($reports);
        $headers = $this->getHeaders();

        return $this->csvExport->export($data, $headers, 'DailyReports');
    }

    /**
     * @param  Collection<int, DailyReport>  $reports
     * @return array<int, array<string, mixed>>
     */
    protected function prepareData(Collection $reports): array
    {
        return $reports->map(function (DailyReport $report) {
            return [
                'report_code' => $report->id,
                'report_date' => $report->report_date?->format('d-m-Y'),
                'project_name' => $report->project?->name ?? '',
                'shift' => $report->shift,
                'weather' => $report->weather,
                'weather_impact' => $report->weather_impact,
                'work_item_count' => $report->workItems()->count(),
                'labor_count' => $report->laborEntries()->count(),
                'equipment_count' => $report->equipmentUsages()->count(),
                'material_count' => $report->materialUsages()->count(),
                'status' => $report->status,
                'created_by' => $report->creator?->name ?? '',
            ];
        })->toArray();
    }

    /**
     * @return array<string, string>
     */
    protected function getHeaders(): array
    {
        return [
            'report_code' => 'Kode Laporan',
            'report_date' => 'Tanggal Laporan',
            'project_name' => 'Proyek',
            'shift' => 'Shift',
            'weather' => 'Cuaca',
            'weather_impact' => 'Dampak Cuaca',
            'work_item_count' => 'Item Pekerjaan',
            'labor_count' => 'Tenaga Kerja',
            'equipment_count' => 'Peralatan',
            'material_count' => 'Material',
            'status' => 'Status',
            'created_by' => 'Dibuat Oleh',
        ];
    }
}
