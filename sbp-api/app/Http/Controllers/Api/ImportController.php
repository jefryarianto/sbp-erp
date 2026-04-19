<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Services\ImportResult;
use App\Domain\Master\Services\MaterialImportService;
use App\Domain\Master\Services\ProjectImportService;
use App\Domain\Master\Services\VendorImportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * API controller for CSV import operations.
 * Provides validate and commit endpoints.
 */
class ImportController extends Controller
{
    /**
     * Allowed entities for import.
     */
    protected array $allowedEntities = ['project', 'material', 'vendor'];

    /**
     * Validate CSV file and return preview data.
     * POST /api/v1/import/{entity}
     */
    public function validate(Request $request, string $entity): JsonResponse
    {
        // Validate entity
        if (! in_array($entity, $this->allowedEntities)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid entity. Allowed: '.implode(', ', $this->allowedEntities),
                'data' => null,
            ], 422);
        }

        // Validate file upload
        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120', // max 5MB
        ]);

        $file = $request->file('file');

        try {
            $service = $this->getImportService($entity);

            if (! $service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Import service not found for entity: '.$entity,
                    'data' => null,
                ], 500);
            }

            // Parse and validate CSV
            $result = $service->parseCsv($file);

            // Build response data
            $responseData = [
                'total_rows' => $result->totalRows,
                'valid_rows' => $result->validCount(),
                'error_count' => count($result->errors),
                'warning_count' => count($result->warnings),
                'errors' => array_map(
                    fn ($message, $rowNum) => ['row' => $rowNum, 'message' => $message],
                    $result->errors,
                    array_keys($result->errors)
                ),
                'warnings' => array_map(
                    fn ($message, $rowNum) => ['row' => $rowNum, 'message' => $message],
                    $result->warnings,
                    array_keys($result->warnings)
                ),
                'preview' => array_map(
                    fn ($data, $rowNum) => [
                        'row' => $rowNum,
                        'data' => $data,
                        'status' => 'valid',
                    ],
                    $result->validRows,
                    array_keys($result->validRows)
                ),
                'success_rate' => $result->successRate(),
            ];

            // Store result in session for commit phase
            session()->put("import_result_{$entity}", serialize($result));

            return response()->json([
                'success' => true,
                'message' => 'Validation complete',
                'data' => $responseData,
            ]);

        } catch (\Throwable $e) {
            Log::error('Import validation failed', [
                'entity' => $entity,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Validation failed: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Commit validated import data.
     * POST /api/v1/import/{entity}/commit
     */
    public function commit(Request $request, string $entity): JsonResponse
    {
        // Validate entity
        if (! in_array($entity, $this->allowedEntities)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid entity. Allowed: '.implode(', ', $this->allowedEntities),
                'data' => null,
            ], 422);
        }

        // Validate mode parameter
        $validated = $request->validate([
            'mode' => 'sometimes|in:valid_only,all',
        ]);

        $mode = $request->input('mode', 'valid_only');

        // Retrieve result from session
        $storedResult = session()->get("import_result_{$entity}");

        if (! $storedResult) {
            return response()->json([
                'success' => false,
                'message' => 'No validation result found. Please validate first.',
                'data' => null,
            ], 400);
        }

        $result = unserialize($storedResult);

        try {
            $service = $this->getImportService($entity);

            if (! $service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Import service not found for entity: '.$entity,
                    'data' => null,
                ], 500);
            }

            // Filter rows based on mode
            $rowsToImport = $mode === 'all'
                ? array_merge($result->validRows, $result->warnings)
                : $result->validRows;

            if (empty($rowsToImport)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No rows to import',
                    'data' => ['imported' => 0],
                ], 400);
            }

            // Create filtered result
            $filteredResult = new ImportResult;
            $filteredResult->totalRows = count($rowsToImport);

            foreach ($rowsToImport as $rowNumber => $data) {
                $filteredResult->addValidRow($rowNumber, $data);
            }

            // Execute import
            $importResult = $service->execute($filteredResult);

            // Clear session
            session()->forget("import_result_{$entity}");

            if ($importResult->hasErrors()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Import failed',
                    'data' => [
                        'imported' => $importResult->importedCount(),
                        'errors' => $importResult->errors,
                    ],
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Import completed successfully',
                'data' => [
                    'imported' => $importResult->importedCount(),
                    'mode' => $mode,
                ],
            ]);

        } catch (\Throwable $e) {
            Log::error('Import commit failed', [
                'entity' => $entity,
                'mode' => $mode,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Import failed: '.$e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get import service for entity.
     */
    protected function getImportService(string $entity): ?object
    {
        $services = [
            'project' => ProjectImportService::class,
            'material' => MaterialImportService::class,
            'vendor' => VendorImportService::class,
        ];

        $serviceClass = $services[$entity] ?? null;

        if (! $serviceClass || ! class_exists($serviceClass)) {
            return null;
        }

        return new $serviceClass;
    }
}
