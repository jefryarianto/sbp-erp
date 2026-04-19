<?php

namespace App\Livewire;

use App\Domain\Master\Services\ImportResult;
use App\Domain\Master\Services\MaterialImportService;
use App\Domain\Master\Services\ProjectImportService;
use App\Domain\Master\Services\VendorImportService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Livewire component for import preview page.
 * Shows validation results before committing import.
 */
class ImportPreview extends Component
{
    public string $entity = '';

    public array $validRows = [];

    public array $errorRows = [];

    public array $warnings = [];

    public int $errorCount = 0;

    public int $warningCount = 0;

    public int $totalRows = 0;

    public int $validCount = 0;

    public string $importMode = 'valid_only'; // valid_only | all

    public ?TemporaryUploadedFile $file = null;

    public ?ImportResult $result = null;

    /**
     * Mount with entity and result data.
     */
    public function mount(string $entity, ?ImportResult $result = null)
    {
        $this->entity = $entity;

        if ($result) {
            $this->result = $result;
            $this->totalRows = $result->totalRows;
            $this->validRows = array_map(
                fn ($data, $rowNum) => ['row_number' => $rowNum, 'data' => $data],
                $result->validRows,
                array_keys($result->validRows)
            );
            $this->errorRows = array_map(
                fn ($message, $rowNum) => ['row_number' => $rowNum, 'message' => $message],
                $result->errors,
                array_keys($result->errors)
            );
            $this->warnings = array_map(
                fn ($message, $rowNum) => ['row_number' => $rowNum, 'message' => $message],
                $result->warnings,
                array_keys($result->warnings)
            );
            $this->errorCount = count($result->errors);
            $this->warningCount = count($result->warnings);
            $this->validCount = $result->validCount();
        }
    }

    /**
     * Import only valid rows (skip errors).
     */
    public function importValidOnly()
    {
        $this->importMode = 'valid_only';
        $this->executeImport();
    }

    /**
     * Import all rows (may have partial errors).
     */
    public function importAll()
    {
        $this->importMode = 'all';
        $this->executeImport();
    }

    /**
     * Cancel and redirect to entity list.
     */
    public function cancel()
    {
        $entityRoute = $this->getEntityRoute();

        return redirect($entityRoute);
    }

    /**
     * Execute the import based on current mode.
     */
    protected function executeImport(): void
    {
        if (! $this->result) {
            session()->flash('error', 'No import data available');

            return;
        }

        try {
            $service = $this->getImportService();

            if (! $service) {
                session()->flash('error', 'Invalid entity: '.$this->entity);

                return;
            }

            // Filter rows based on import mode
            $rowsToImport = $this->importMode === 'valid_only'
                ? $this->result->validRows
                : array_merge($this->result->validRows, $this->result->warnings);

            if (empty($rowsToImport)) {
                session()->flash('warning', 'No rows to import');

                return;
            }

            // Create a filtered result
            $filteredResult = new ImportResult;
            $filteredResult->totalRows = count($rowsToImport);

            foreach ($rowsToImport as $rowNumber => $data) {
                $filteredResult->addValidRow($rowNumber, $data);
            }

            // Execute the import
            $result = $service->execute($filteredResult);

            if ($result->hasErrors()) {
                session()->flash('error', 'Import failed: '.implode('; ', $result->errors));

                return;
            }

            $importedCount = $result->importedCount();
            session()->flash('message', "Successfully imported {$importedCount} records");

            // Redirect to entity list after success
            $this->cancel();

        } catch (\Throwable $e) {
            Log::error('Import execution failed', [
                'entity' => $this->entity,
                'mode' => $this->importMode,
                'error' => $e->getMessage(),
            ]);
            session()->flash('error', 'Import failed: '.$e->getMessage());
        }
    }

    /**
     * Get the import service for the entity.
     */
    protected function getImportService(): ?object
    {
        $services = [
            'project' => ProjectImportService::class,
            'material' => MaterialImportService::class,
            'vendor' => VendorImportService::class,
        ];

        $serviceClass = $services[$this->entity] ?? null;

        if (! $serviceClass || ! class_exists($serviceClass)) {
            return null;
        }

        return new $serviceClass;
    }

    /**
     * Get the route for the entity list.
     */
    protected function getEntityRoute(): string
    {
        $routes = [
            'project' => '/admin/projects',
            'material' => '/admin/materials',
            'vendor' => '/admin/vendors',
        ];

        return $routes[$this->entity] ?? '/admin';
    }

    /**
     * Render the component.
     */
    public function render()
    {
        return view('livewire.import-preview');
    }
}
