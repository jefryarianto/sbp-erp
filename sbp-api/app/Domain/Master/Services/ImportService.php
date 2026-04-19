<?php

namespace App\Domain\Master\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * Base import service for CSV files.
 * Provides validation and parsing utilities.
 */
abstract class ImportService
{
    /**
     * Required columns for CSV.
     */
    abstract protected function getRequiredColumns(): array;

    /**
     * Validation rules per row.
     */
    abstract protected function getValidationRules(): array;

    /**
     * Column mapping (CSV header => DB field).
     */
    protected function getColumnMapping(): array
    {
        return [];
    }

    /**
     * Parse and validate CSV file.
     */
    public function parseCsv(UploadedFile $file): ImportResult
    {
        $result = new ImportResult;
        $path = $file->getRealPath();

        if (! file_exists($path)) {
            $result->addError(0, 'File not found: '.$file->getClientOriginalName());

            return $result;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $result->addError(0, 'Cannot open file: '.$file->getClientOriginalName());

            return $result;
        }

        // Read header row
        $headers = fgetcsv($handle, 0, ',', '"', '"');
        if ($headers === false) {
            fclose($handle);
            $result->addError(0, 'Empty CSV file');

            return $result;
        }

        // Normalize headers
        $headers = array_map('trim', $headers);
        $headers = array_map(fn ($h) => strtolower($h), $headers);

        // Verify required columns
        $requiredColumns = $this->getRequiredColumns();
        $missingColumns = array_diff($requiredColumns, $headers);

        if (! empty($missingColumns)) {
            fclose($handle);
            $result->addError(0, 'Missing required columns: '.implode(', ', $missingColumns));

            return $result;
        }

        // Create column index mapping
        $columnIndex = array_flip($headers);

        // Read data rows
        $rowNumber = 1;
        while (($row = fgetcsv($handle, 0, ',', '"', '"')) !== false) {
            $rowNumber++;
            $result->totalRows++;

            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            // Map row data to associative array
            $rowData = $this->mapRowToData($row, $headers, $columnIndex);

            // Validate row
            $validation = $this->validateRow($rowNumber, $rowData);

            if ($validation->fails()) {
                $errors = $validation->errors()->all();
                $result->addError($rowNumber, implode('; ', $errors));

                continue;
            }

            // Add to valid rows (only if passes validation)
            $result->addValidRow($rowNumber, $rowData);
        }

        fclose($handle);

        return $result;
    }

    /**
     * Map CSV row to data array using column mapping.
     *
     * @param  array<string>  $row
     * @param  array<string>  $headers
     * @param  array<int, int>  $columnIndex
     * @return array<mixed>
     */
    protected function mapRowToData(array $row, array $headers, array $columnIndex): array
    {
        $data = [];
        $mapping = $this->getColumnMapping();

        foreach ($headers as $index => $header) {
            $value = $row[$index] ?? null;

            // Apply column mapping if exists
            $fieldName = $mapping[$header] ?? $header;
            $data[$fieldName] = trim($value ?? '');
        }

        return $data;
    }

    /**
     * Validate a single row.
     *
     * @return \Illuminate\Validation\Validator
     */
    protected function validateRow(int $rowNumber, array $data)
    {
        $rules = [];

        foreach ($this->getValidationRules() as $field => $rule) {
            $rules[$field] = $rule;
        }

        $messages = [];
        foreach ($rules as $field => $rule) {
            $messages["{$field}.required"] = "Field {$field} is required";
            $messages["{$field}.string"] = "Field {$field} must be a string";
            $messages["{$field}.max"] = "Field {$field} exceeds maximum length";
            $messages["{$field}.numeric"] = "Field {$field} must be a number";
            $messages["{$field}.date"] = "Field {$field} must be a valid date";
        }

        return Validator::make($data, $rules, $messages);
    }

    /**
     * Execute import with result from parseCsv.
     * Must be implemented by concrete services.
     */
    abstract public function execute(ImportResult $result): ImportResult;
}
