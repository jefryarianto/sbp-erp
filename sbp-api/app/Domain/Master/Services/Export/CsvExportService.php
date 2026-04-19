<?php

namespace App\Domain\Master\Services\Export;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportService extends ExportService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    public function export(array $data, array $headers, string $filename = 'export'): StreamedResponse
    {
        $mappedData = $this->mapData($data, $headers);

        return $this->downloadStreamedResponse(
            $filename.'_'.date('Ymd_His').'.csv',
            function () use ($headers, $mappedData) {
                $output = fopen('php://output', 'w');

                // Write BOM for UTF-8 Excel compatibility
                fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

                // Write headers
                fputcsv($output, array_values($headers), ';');

                // Write data rows
                foreach ($mappedData as $row) {
                    fputcsv($output, $row, ';');
                }

                fclose($output);
            }
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    protected function mapData(array $data, array $headers): array
    {
        $result = [];

        foreach ($data as $item) {
            $row = [];

            foreach (array_keys($headers) as $key) {
                $row[] = $this->formatValue($item[$key] ?? null);
            }

            $result[] = $row;
        }

        return $result;
    }

    /**
     * @param  mixed  $value
     */
    protected function formatValue($value): string
    {
        if (is_null($value)) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d-m-Y');
        }

        // Escape double quotes and wrap in quotes if contains special chars
        $stringValue = (string) $value;

        if (preg_match('/[;"\n\r]/', $stringValue)) {
            return '"'.str_replace('"', '""', $stringValue).'"';
        }

        return $stringValue;
    }
}
