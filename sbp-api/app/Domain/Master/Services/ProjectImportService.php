<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Import service for Project entities from CSV.
 */
class ProjectImportService extends ImportService
{
    /**
     * Get required columns for Project CSV.
     */
    protected function getRequiredColumns(): array
    {
        return ['code', 'name'];
    }

    /**
     * Get validation rules for Project import.
     */
    protected function getValidationRules(): array
    {
        return [
            'code' => 'required|string|max:50|unique:projects,code',
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'contract_value' => 'nullable|numeric|min:0',
            'owner_name' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:planning,active,completed,on_hold',
            'progress_planned' => 'nullable|numeric|min:0|max:100',
            'progress_actual' => 'nullable|numeric|min:0|max:100',
        ];
    }

    /**
     * Get column mapping for Project CSV.
     */
    protected function getColumnMapping(): array
    {
        return [
            'code' => 'code',
            'name' => 'name',
            'location' => 'location',
            'city' => 'city',
            'province' => 'province',
            'start_date' => 'start_date',
            'end_date' => 'end_date',
            'contract_value' => 'contract_value',
            'owner_name' => 'owner_name',
            'description' => 'description',
            'status' => 'status',
            'progress_planned' => 'progress_planned',
            'progress_actual' => 'progress_actual',
        ];
    }

    /**
     * Import Projects from uploaded CSV file.
     */
    public function import(UploadedFile $file, ?string $createdBy = null): ImportResult
    {
        $result = $this->parseCsv($file);

        return $this->execute($result, $createdBy);
    }

    /**
     * Execute import with parsed result.
     */
    public function execute(ImportResult $result, ?string $createdBy = null): ImportResult
    {
        foreach ($result->validRows as $rowNumber => $rowData) {
            try {
                // Generate UUID if not provided
                $data = array_merge($rowData, [
                    'id' => Str::uuid()->toString(),
                    'created_by' => $createdBy ?? auth()->id(),
                ]);

                $project = Project::create($data);
                $result->addImported($project);
            } catch (QueryException $e) {
                $result->addError($rowNumber, 'Database error: '.$e->getMessage());
            } catch (\Exception $e) {
                $result->addError($rowNumber, 'Error: '.$e->getMessage());
            }
        }

        return $result;
    }
}
