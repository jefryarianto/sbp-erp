<?php

namespace App\Domain\Master\Services\Export;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService extends ExportService
{
    protected Spreadsheet $spreadsheet;

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    public function export(array $data, array $headers, string $sheetTitle = 'Data'): StreamedResponse
    {
        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        $this->writeHeaders($sheet, $headers);
        $this->writeData($sheet, $data, $headers);

        $writer = new Xlsx($this->spreadsheet);

        return $this->downloadStreamedResponse(
            $sheetTitle.'_'.date('Ymd_His').'.xlsx',
            function () use ($writer) {
                $writer->save('php://output');
            }
        );
    }

    /**
     * @param  array<string, string>  $headers
     */
    protected function writeHeaders($sheet, array $headers): void
    {
        $colIndex = 1;
        foreach ($headers as $header) {
            $cell = Coordinate::stringFromColumnIndex($colIndex).'1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E5E7EB'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                ],
            ]);
            $colIndex++;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    protected function writeData($sheet, array $data, array $headers): void
    {
        $mappedData = $this->mapData($data, $headers);
        $rowNumber = 2;

        foreach ($mappedData as $row) {
            $colIndex = 1;
            foreach ($row as $value) {
                $cell = Coordinate::stringFromColumnIndex($colIndex).$rowNumber;
                $sheet->setCellValue($cell, $value);
                $colIndex++;
            }
            $rowNumber++;
        }

        // Auto-size columns
        foreach (range(1, count($headers)) as $colIndex) {
            $columnLetter = Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    protected function mapData(array $data, array $headers): array
    {
        return parent::mapData($data, $headers);
    }
}
