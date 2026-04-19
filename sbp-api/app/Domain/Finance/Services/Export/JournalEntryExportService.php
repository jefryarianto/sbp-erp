<?php

namespace App\Domain\Finance\Services\Export;

use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Master\Services\Export\CsvExportService;
use App\Domain\Master\Services\Export\ExcelExportService;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalEntryExportService
{
    protected ExcelExportService $excelExport;

    protected CsvExportService $csvExport;

    public function __construct()
    {
        $this->excelExport = new ExcelExportService;
        $this->csvExport = new CsvExportService;
    }

    /**
     * @param  Collection<int, JournalEntry>  $entries
     */
    public function toExcel(Collection $entries): StreamedResponse
    {
        $data = $this->prepareData($entries);
        $headers = $this->getHeaders();

        $exportService = new class($this->excelExport) extends ExcelExportService
        {
            public function __construct(ExcelExportService $excel)
            {
                $this->spreadsheet = $excel->spreadsheet;
            }

            protected function mapData(array $data, array $headers): array
            {
                return array_map(function ($item) {
                    return [
                        'journal_code' => $item['journal_code'] ?? '',
                        'journal_date' => $item['journal_date'] ?? '',
                        'description' => $item['description'] ?? '',
                        'source' => $item['source'] ?? '',
                        'reference_type' => $item['reference_type'] ?? '',
                        'reference_id' => $item['reference_id'] ?? '',
                        'debit_total' => $item['debit_total'] ?? 0,
                        'credit_total' => $item['credit_total'] ?? 0,
                        'posted' => $item['posted'] ?? '',
                        'fiscal_month' => $item['fiscal_month'] ?? '',
                        'fiscal_year' => $item['fiscal_year'] ?? '',
                    ];
                }, $data);
            }
        };

        return $exportService->export($data, $headers, 'JournalEntries');
    }

    /**
     * @param  Collection<int, JournalEntry>  $entries
     */
    public function toCsv(Collection $entries): StreamedResponse
    {
        $data = $this->prepareData($entries);
        $headers = $this->getHeaders();

        return $this->csvExport->export($data, $headers, 'JournalEntries');
    }

    /**
     * @param  Collection<int, JournalEntry>  $entries
     * @return array<int, array<string, mixed>>
     */
    protected function prepareData(Collection $entries): array
    {
        return $entries->map(function (JournalEntry $entry) {
            $debitTotal = $entry->lines()->sum('dr_amount');
            $creditTotal = $entry->lines()->sum('cr_amount');

            return [
                'journal_code' => $entry->journal_code,
                'journal_date' => $entry->journal_date?->format('d-m-Y'),
                'description' => $entry->description,
                'source' => $entry->source,
                'reference_type' => $entry->reference_type,
                'reference_id' => $entry->reference_id,
                'debit_total' => $debitTotal,
                'credit_total' => $creditTotal,
                'posted' => $entry->posted ? 'Sudah Posting' : 'Belum Posting',
                'fiscal_month' => $entry->fiscal_month,
                'fiscal_year' => $entry->fiscal_year,
            ];
        })->toArray();
    }

    /**
     * @return array<string, string>
     */
    protected function getHeaders(): array
    {
        return [
            'journal_code' => 'Kode Jurnal',
            'journal_date' => 'Tanggal Jurnal',
            'description' => 'Deskripsi',
            'source' => 'Sumber',
            'reference_type' => 'Tipe Referensi',
            'reference_id' => 'ID Referensi',
            'debit_total' => 'Total Debit',
            'credit_total' => 'Total Kredit',
            'posted' => 'Status Posting',
            'fiscal_month' => 'Bulan Fiskal',
            'fiscal_year' => 'Tahun Fiskal',
        ];
    }
}
