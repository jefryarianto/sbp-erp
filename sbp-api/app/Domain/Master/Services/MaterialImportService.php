<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\Material;
use App\Domain\Master\Models\MaterialCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Import service for Material entities from CSV.
 */
class MaterialImportService extends ImportService
{
    /**
     * Get required columns for Material CSV.
     */
    protected function getRequiredColumns(): array
    {
        return ['code', 'name', 'unit'];
    }

    /**
     * Get validation rules for Material import.
     */
    protected function getValidationRules(): array
    {
        return [
            'code' => 'required|string|max:50|unique:materials,code',
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:20',
            'category_code' => 'nullable|string|exists:material_categories,code',
            'cost_method' => 'nullable|string|in:fifo,weighted_average,lifo',
            'is_active' => 'nullable|boolean',
        ];
    }

    /**
     * Get column mapping for Material CSV.
     */
    protected function getColumnMapping(): array
    {
        return [
            'code' => 'code',
            'name' => 'name',
            'unit' => 'unit',
            'category_code' => 'category_code',
            'cost_method' => 'cost_method',
            'is_active' => 'is_active',
        ];
    }

    /**
     * Import Materials from uploaded CSV file.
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
                // Resolve category_id from category_code
                $categoryId = null;
                if (! empty($rowData['category_code'])) {
                    $category = MaterialCategory::where('code', $rowData['category_code'])->first();
                    if ($category) {
                        $categoryId = $category->id;
                    } else {
                        $result->addWarning($rowNumber, 'Category not found: '.$rowData['category_code']);
                    }
                }

                $data = array_merge($rowData, [
                    'id' => Str::uuid()->toString(),
                    'category_id' => $categoryId,
                ]);
                unset($data['category_code']);

                $material = Material::create($data);
                $result->addImported($material);
            } catch (QueryException $e) {
                $result->addError($rowNumber, 'Database error: '.$e->getMessage());
            } catch (\Exception $e) {
                $result->addError($rowNumber, 'Error: '.$e->getMessage());
            }
        }

        return $result;
    }
}
