<?php

namespace App\Services\Export;

use Illuminate\Support\Str;
use OpenSpout\Common\Helper\Escaper\XLSX as XlsxEscaper;

/**
 * Fast streaming Office Open XML (.xlsx) writer.
 *
 * The worksheet XML is appended directly to a temporary file and then
 * compressed into a genuine .xlsx ZIP archive with ZipArchive. Unlike a
 * per-cell object writer this keeps memory flat and avoids millions of
 * Row/Cell/Style allocations on multi-hundred-thousand-row exports.
 */
class XlsxExporter
{
    /** @var XlsxEscaper|null */
    private ?XlsxEscaper $escaper = null;

    /** @var array<int, string>|null */
    private static ?array $columnLetters = null;

    /**
     * Stream a workbook straight to the browser as an .xlsx download.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function download(string $filename, array $headers, iterable $rows, ?string $sheetName = null): void
    {
        $this->downloadResponse($filename, $headers, $rows, $sheetName)->send();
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

        $sheetTmp = $directory . DIRECTORY_SEPARATOR . 'sheet-' . Str::random(20) . '.xml';
        $escaper = $this->escapedValues();
        $columns = self::columns();

        try {
            $sheet = fopen($sheetTmp, 'wb');
            if ($sheet === false) {
                throw new \RuntimeException('Unable to open temporary worksheet file.');
            }

            fwrite($sheet, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<sheetData>');

            $headerValues = array_values($headers);
            fwrite($sheet, $this->rowXml(1, $headerValues, $columns, ' s="1"', $escaper));

            $count = 0;
            $buffer = '';
            foreach ($rows as $row) {
                $count++;
                $buffer .= $this->rowXml($count + 1, $this->normalizeRow($row), $columns, '', $escaper);

                if ($count % 200 === 0) {
                    fwrite($sheet, $buffer);
                    $buffer = '';
                }

                if ($onProgress !== null && ($count % 5000 === 0)) {
                    $onProgress($count);
                }
            }

            if ($buffer !== '') {
                fwrite($sheet, $buffer);
            }

            fwrite($sheet, '</sheetData></worksheet>');
            fclose($sheet);

            $this->packWorkbook($path, $sheetTmp, $sheetName);
        } finally {
            @unlink($sheetTmp);
        }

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
        $path = storage_path('app/exports/sync-' . Str::random(24) . '.xlsx');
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
     * Capacity shared by both PDF and Excel export buttons: the full current
     * complaint history (or the annual average + 5,000-row buffer), up to the
     * configured hard ceiling.
     */
    public static function pdfRowLimit(): int
    {
        if (env('COMPLAINT_EXPORT_PDF_LIMIT') !== null) {
            return (int) env('COMPLAINT_EXPORT_PDF_LIMIT');
        }

        return ComplaintExportLimit::rowLimit();
    }

    /**
     * @param  array<int, mixed>  $values
     * @param  array<int, string>  $columns
     */
    private function rowXml(int $rowIndex, array $values, array $columns, string $styleAttr, XlsxEscaper $escaper): string
    {
        $count = count($values);
        $xml = '<row r="' . $rowIndex . '" spans="1:' . $count . '">';

        for ($i = 0; $i < $count; $i++) {
            $value = (string) ($values[$i] ?? '');
            if ($value === '') {
                continue;
            }

            $xml .= '<c r="' . ($columns[$i] ?? self::columnLetter($i)) . $rowIndex . '"' . $styleAttr
                . ' t="inlineStr"><is><t>' . $escaper->escape($value) . '</t></is></c>';
        }

        return $xml . '</row>';
    }

    private function packWorkbook(string $path, string $sheetTmp, ?string $sheetName): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create the .xlsx archive.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>');

            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>');

            $safeName = $this->safeSheetName($sheetName);
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8')
                . '" sheetId="1" r:id="rId1"/></sheets></workbook>');

            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>');

            $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill>'
                . '<fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCE6F1"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="2">'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
                . '</cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
                . '</styleSheet>');

            $zip->addFile($sheetTmp, 'xl/worksheets/sheet1.xml');
            $zip->setCompressionName('xl/worksheets/sheet1.xml', \ZipArchive::CM_DEFLATE);
        } finally {
            $zip->close();
        }
    }

    private function escapedValues(): XlsxEscaper
    {
        if ($this->escaper === null) {
            $this->escaper = new XlsxEscaper();
        }

        return $this->escaper;
    }

    private function safeSheetName(?string $sheetName): string
    {
        if ($sheetName === null || trim($sheetName) === '') {
            return 'Sheet1';
        }

        $safe = preg_replace('/[:\\\\\\/\\?\\*\\[\\]]/', ' ', $sheetName) ?? 'Sheet1';

        return mb_substr(trim($safe) ?: 'Sheet1', 0, 31);
    }

    /**
     * @return array<int, string>
     */
    private static function columns(): array
    {
        if (self::$columnLetters === null) {
            self::$columnLetters = [];
            for ($i = 0; $i < 128; $i++) {
                self::$columnLetters[] = self::columnLetter($i);
            }
        }

        return self::$columnLetters;
    }

    private static function columnLetter(int $index): string
    {
        $letters = '';
        $number = $index + 1;
        while ($number > 0) {
            $number--;
            $letters = chr(65 + ($number % 26)) . $letters;
            $number = intdiv($number, 26);
        }

        return $letters;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, mixed>
     */
    private function normalizeRow(array $row): array
    {
        return array_map(static function ($value) {
            if ($value === null) {
                return '';
            }

            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }

            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i:s');
            }

            if (is_int($value) || is_float($value)) {
                return $value;
            }

            return (string) $value;
        }, array_values($row));
    }
}
