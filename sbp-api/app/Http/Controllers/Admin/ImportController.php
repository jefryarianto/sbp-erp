<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Master\Services\ImportService;
use App\Domain\Master\Services\ImportResult;
use App\Domain\Master\Services\ProjectImportService;
use App\Domain\Master\Services\MaterialImportService;
use App\Domain\Master\Services\VendorImportService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class ImportController extends Controller
{
    /**
     * Show import upload form.
     */
    public function upload(string $entity)
    {
        $validEntities = ['project', 'material', 'vendor'];
        
        if (!in_array($entity, $validEntities)) {
            abort(404, 'Entity tidak valid. Gunakan: project, material, atau vendor.');
        }

        $csvTemplate = $this->getCsvTemplate($entity);

        return view('admin.import.upload', [
            'entity' => $entity,
            'entityLabel' => $this->getEntityLabel($entity),
            'csvTemplate' => $csvTemplate,
        ]);
    }

    /**
     * Process import upload and redirect to preview.
     */
    public function process(Request $request, string $entity)
    {
        $validEntities = ['project', 'material', 'vendor'];
        
        if (!in_array($entity, $validEntities)) {
            abort(404, 'Entity tidak valid.');
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        try {
            $file = $request->file('file');
            
            // Use entity-specific import service for parseCsv
            $service = $this->getImportService($entity);
            $result = $service->parseCsv($file);

            // Store result in session for preview
            session()->put('import_result_' . $entity, serialize($result));
            session()->put('import_entity', $entity);

            // Redirect to preview page
            return redirect()->route('admin.import.preview', [
                'entity' => $entity,
                'session' => $entity,
            ]);

        } catch (\Throwable $e) {
            Log::error('Import upload failed', [
                'entity' => $entity,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->withErrors(['file' => 'Gagal memproses CSV: ' . $e->getMessage()]);
        }
    }

    /**
     * Show import preview page.
     */
    public function preview(string $entity, ?string $session = null)
    {
        $validEntities = ['project', 'material', 'vendor'];
        
        if (!in_array($entity, $validEntities)) {
            abort(404, 'Entity tidak valid.');
        }

        $resultSerialized = session()->get('import_result_' . $entity);
        
        if (!$resultSerialized) {
            return redirect()->route('admin.import.upload', ['entity' => $entity])
                ->withErrors(['file' => 'Sesi import telah expired. Silakan upload ulang.']);
        }

        $result = unserialize($resultSerialized);

        // Render Livewire component inline
        return view('livewire.import-preview', [
            'entity' => $entity,
            'result' => $result,
        ]);
    }

    /**
     * Get entity label for display.
     */
    protected function getEntityLabel(string $entity): string
    {
        $labels = [
            'project' => 'Proyek',
            'material' => 'Material',
            'vendor' => 'Vendor',
        ];
        return $labels[$entity] ?? $entity;
    }

    /**
     * Get CSV template for entity.
     */
    protected function getCsvTemplate(string $entity): string
    {
        $templates = [
            'project' => "code,name,location,city,province,start_date,end_date,contract_value,owner_name,status\nPROJ-001,Proyek Contoh ,Jakarta,Indonesia,2026-01-01,2026-12-31,500000000,PT Contoh,planning",
            'material' => "code,name,category,unit,cost_method,is_active\nMAT-001,Besi Beton 10mm,Semen, Batang,avg,true",
            'vendor' => "code,name,type,phone,is_active\nVND-001,Supplier Contoh,Toko ,081234567890,true",
        ];
        return $templates[$entity] ?? '';
    }

    /**
     * Get import service for entity.
     */
    protected function getImportService(string $entity)
    {
        $services = [
            'project' => ProjectImportService::class,
            'material' => MaterialImportService::class,
            'vendor' => VendorImportService::class,
        ];

        $serviceClass = $services[$entity] ?? null;
        
        if (!$serviceClass) {
            throw new \InvalidArgumentException("Invalid entity: {$entity}");
        }

        return new $serviceClass();
    }
}