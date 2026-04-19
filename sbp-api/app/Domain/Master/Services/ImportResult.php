<?php

namespace App\Domain\Master\Services;

/**
 * Result object for CSV import operations.
 * Tracks valid rows, errors, and warnings.
 */
class ImportResult
{
    /**
     * @var array<mixed>
     */
    public array $validRows = [];

    /**
     * Array of row-level errors (row number => message).
     *
     * @var array<int, string>
     */
    public array $errors = [];

    /**
     * Array of row-level warnings (row number => message).
     *
     * @var array<int, string>
     */
    public array $warnings = [];

    /**
     * Total rows processed (including invalid).
     */
    public int $totalRows = 0;

    /**
     * @var array<mixed>
     */
    public array $imported = [];

    /**
     * Add a valid row to the result.
     */
    public function addValidRow(int $rowNumber, array $data): void
    {
        $this->validRows[$rowNumber] = $data;
    }

    /**
     * Add an error for a specific row.
     */
    public function addError(int $rowNumber, string $message): void
    {
        $this->errors[$rowNumber] = $message;
    }

    /**
     * Add a warning for a specific row.
     */
    public function addWarning(int $rowNumber, string $message): void
    {
        $this->warnings[$rowNumber] = $message;
    }

    /**
     * Add successfully imported record.
     */
    public function addImported(mixed $record): void
    {
        $this->imported[] = $record;
    }

    /**
     * Check if import has any errors.
     */
    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }

    /**
     * Check if import has any warnings.
     */
    public function hasWarnings(): bool
    {
        return ! empty($this->warnings);
    }

    /**
     * Get count of valid rows.
     */
    public function validCount(): int
    {
        return count($this->validRows);
    }

    /**
     * Get count of imported records.
     */
    public function importedCount(): int
    {
        return count($this->imported);
    }

    /**
     * Get success rate as percentage.
     */
    public function successRate(): float
    {
        if ($this->totalRows === 0) {
            return 0.0;
        }

        return round(($this->validCount() / $this->totalRows) * 100, 2);
    }

    /**
     * Create a summary array.
     */
    public function toArray(): array
    {
        return [
            'total_rows' => $this->totalRows,
            'valid_rows' => $this->validCount(),
            'imported' => $this->importedCount(),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'success_rate' => $this->successRate(),
        ];
    }
}
