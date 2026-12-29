<?php

namespace App\Services\Export;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Illuminate\Support\Str;

/**
 * Thin wrapper around OpenSpout's XLSX writer.
 *
 * OpenSpout writes a real Office Open XML workbook (a genuine .xlsx file),
 * unlike the previous fputcsv() based "Excel" exports which produced CSV
 * content with an .xlsx-friendly name.
 */
class XlsxExporter
{
    /**
     * Stream a workbook straight to the browser as an .xlsx download.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function download(string $filename, array $headers, iterable $rows, ?string $sheetName = null): void
    {
        $writer = $this->makeWriter();

        $writer->openToBrowser($filename);
        $this->nameSheet($writer, $sheetName);
        $writer->addRow($this->headerRow($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($this->normalizeRow($row)));
        }

        $writer->close();
    }

    /**
     * Write a workbook to disk. Returns the number of written data rows
     * (the header row is not counted).
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function writeToFile(string $path, array $headers, iterable $rows, ?string $sheetName = null, ?callable $onProgress = null): int
    {
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $writer = $this->makeWriter();

        $writer->openToFile($path);
        $this->nameSheet($writer, $sheetName);
        $writer->addRow($this->headerRow($headers));

        $count = 0;
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($this->normalizeRow($row)));
            $count++;
            if ($onProgress !== null && ($count % 1000 === 0)) {
                $onProgress($count);
            }
        }

        $writer->close();

        return $count;
    }

    /**
     * Write a temporary workbook and return a download response that removes
     * the file once it has been sent.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function downloadResponse(string $filename, array $headers, iterable $rows, ?string $sheetName = null): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $path = storage_path('app/exports/' . Str::random(24) . '.xlsx');
        $this->writeToFile($path, $headers, $rows, $sheetName);

        return response()
            ->download($path, $filename)
            ->deleteFileAfterSend(true);
    }

    /**
     * Number of data rows that can be generated without breaking a request.
     */
    public static function synchronousRowLimit(): int
    {
        return (int) config('exports.complaints.sync_limit', 20000);
    }

    /**
     * Capacity shared by both PDF and Excel export buttons: average
     * complaints per active year + 5,000 rows (10,000 minimum).
     */
    public static function pdfRowLimit(): int
    {
        if (env('COMPLAINT_EXPORT_PDF_LIMIT') !== null) {
            return (int) env('COMPLAINT_EXPORT_PDF_LIMIT');
        }

        return ComplaintExportLimit::rowLimit();
    }

    private function makeWriter(): Writer
    {
        return new Writer(new Options());
    }

    /**
     * Rename the first worksheet. OpenSpout only exposes the sheet object
     * after the writer has been opened, so this must run after openToFile()
     * or openToBrowser().
     */
    private function nameSheet(Writer $writer, ?string $sheetName): void
    {
        if ($sheetName === null || $sheetName === '') {
            return;
        }

        // Excel sheet names are limited to 31 characters and may not
        // contain : \ / ? * [ ]
        $safe = preg_replace('/[:\\\\\\/\\?\\*\\[\\]]/', ' ', $sheetName) ?? 'Sheet1';
        $name = mb_substr(trim($safe) ?: 'Sheet1', 0, 31);

        $writer->getCurrentSheet()->setName($name);
    }

    private function headerRow(array $headers): Row
    {
        $style = (new Style())
            ->setFontBold()
            ->setBackgroundColor('DCE6F1')
            ->setShouldWrapText(false);

        return Row::fromValuesWithStyles(
            array_map(static fn ($value) => (string) $value, array_values($headers)),
            $style
        );
    }

    private function normalizeRow(array $row): array
    {
        return array_map(static function ($value) {
            if ($value === null) {
                return '';
            }

            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }

            if (is_int($value) || is_float($value)) {
                return $value;
            }

            return (string) $value;
        }, array_values($row));
    }
}
