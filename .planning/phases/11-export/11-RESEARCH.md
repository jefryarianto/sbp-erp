# Phase 11: Export — Catatan Riset Singkat

## Kebutuhan
- EXP-01 mengunci penggunaan **PhpSpreadsheet** untuk ekspor Excel.
- Ekspor harus mendukung CSV (untuk data sederhana) dan Excel (untuk data lebih kompleks/multi-sheet).

## Referensi library (PhpSpreadsheet)
- Writer XLSX:
  - `new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet)`
  - `->save('php://output')` untuk streaming ke browser.
- Catatan penting (recipes): jangan ada output lain (echo/whitespace/BOM) sebelum mengirim file karena akan merusak XLSX/headers.

## Pola implementasi yang disarankan di Laravel
- Gunakan `response()->streamDownload(function () { ... }, $filename, $headers)` untuk CSV/XLSX.
- Untuk XLSX, di callback: build spreadsheet + writer + `save('php://output')`.
- Untuk CSV, di callback: gunakan `fputcsv` ke output (opsional: tulis UTF-8 BOM untuk kompatibilitas Excel).

## Format output (instruksi proyek)
- Tanggal: `dd mmmm yyyy` (contoh: `18 April 2026`).
- Angka: 2 desimal.
