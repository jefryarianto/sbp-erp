<?php

namespace App\Domain\Master\Services\Export;

use App\Domain\Master\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectExportService
{
    protected ExcelExportService $excelExport;

    protected CsvExportService $csvExport;

    public function __construct()
    {
        $this->excelExport = new ExcelExportService;
        $this->csvExport = new CsvExportService;
    }

    /**
     * @param  Collection<int, Project>  $projects
     */
    public function toExcel(Collection $projects): StreamedResponse
    {
        $data = $this->prepareData($projects);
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
                        'code' => $item['code'] ?? '',
                        'name' => $item['name'] ?? '',
                        'location' => $item['location'] ?? '',
                        'city' => $item['city'] ?? '',
                        'province' => $item['province'] ?? '',
                        'owner_name' => $item['owner_name'] ?? '',
                        'contract_value' => $item['contract_value'] ?? 0,
                        'start_date' => $item['start_date'] ?? '',
                        'end_date' => $item['end_date'] ?? '',
                        'status' => $item['status'] ?? '',
                        'progress_actual' => $item['progress_actual'] ?? 0,
                    ];
                }, $data);
            }
        };

        return $exportService->export($data, $headers, 'Projects');
    }

    /**
     * @param  Collection<int, Project>  $projects
     */
    public function toCsv(Collection $projects): StreamedResponse
    {
        $data = $this->prepareData($projects);
        $headers = $this->getHeaders();

        return $this->csvExport->export($data, $headers, 'Projects');
    }

    /**
     * @param  Collection<int, Project>  $projects
     * @return array<int, array<string, mixed>>
     */
    protected function prepareData(Collection $projects): array
    {
        return $projects->map(function (Project $project) {
            return [
                'code' => $project->code,
                'name' => $project->name,
                'location' => $project->location,
                'city' => $project->city,
                'province' => $project->province,
                'owner_name' => $project->owner_name,
                'contract_value' => $project->contract_value,
                'start_date' => $project->start_date?->format('d-m-Y'),
                'end_date' => $project->end_date?->format('d-m-Y'),
                'status' => $project->status,
                'progress_actual' => $project->progress_actual,
            ];
        })->toArray();
    }

    /**
     * @return array<string, string>
     */
    protected function getHeaders(): array
    {
        return [
            'code' => 'Kode Proyek',
            'name' => 'Nama Proyek',
            'location' => 'Lokasi',
            'city' => 'Kota',
            'province' => 'Provinsi',
            'owner_name' => 'Nama Pemilik',
            'contract_value' => 'Nilai Kontrak',
            'start_date' => 'Tanggal Mulai',
            'end_date' => 'Tanggal Selesai',
            'status' => 'Status',
            'progress_actual' => 'Progres (%)',
        ];
    }
}
