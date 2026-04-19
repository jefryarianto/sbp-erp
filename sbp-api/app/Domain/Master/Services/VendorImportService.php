<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Import service for Vendor entities from CSV.
 */
class VendorImportService extends ImportService
{
    /**
     * Get required columns for Vendor CSV.
     */
    protected function getRequiredColumns(): array
    {
        return ['code', 'name'];
    }

    /**
     * Get validation rules for Vendor import.
     */
    protected function getValidationRules(): array
    {
        return [
            'code' => 'required|string|max:50|unique:vendors,code',
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|in:material,service,equipment',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'contact_person' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ];
    }

    /**
     * Get column mapping for Vendor CSV.
     */
    protected function getColumnMapping(): array
    {
        return [
            'code' => 'code',
            'name' => 'name',
            'type' => 'type',
            'phone' => 'phone',
            'address' => 'address',
            'contact_person' => 'contact_person',
            'is_active' => 'is_active',
        ];
    }

    /**
     * Import Vendors from uploaded CSV file.
     */
    public function import(UploadedFile $file): ImportResult
    {
        $result = $this->parseCsv($file);

        return $this->execute($result);
    }

    /**
     * Execute import with parsed result.
     */
    public function execute(ImportResult $result): ImportResult
    {
        foreach ($result->validRows as $rowNumber => $rowData) {
            try {
                $data = array_merge($rowData, [
                    'id' => Str::uuid()->toString(),
                ]);

                $vendor = Vendor::create($data);
                $result->addImported($vendor);
            } catch (QueryException $e) {
                $result->addError($rowNumber, 'Database error: '.$e->getMessage());
            } catch (\Exception $e) {
                $result->addError($rowNumber, 'Error: '.$e->getMessage());
            }
        }

        return $result;
    }
}
