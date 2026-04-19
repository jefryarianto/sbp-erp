<?php

namespace App\Domain\Master\Services\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class ExportService
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    abstract protected function mapData(array $data, array $headers): array;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    protected function convertToArray(array $rows): array
    {
        return array_map(function ($row) {
            return array_values($row);
        }, $rows);
    }

    protected function downloadStreamedResponse(string $filename, callable $callback): StreamedResponse
    {
        return response()->stream(function () use ($callback) {
            $callback();
        }, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    protected function getColumnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = (int) ($index / 26);
        }

        return $letter;
    }
}