<?php

namespace App\Services\Export;

/**
 * Dependency-free, streaming PDF writer for complaint reports.
 *
 * Uses standard PDF 1.4 Helvetica fonts and FlateDecode content streams so
 * even tens of thousands of rows render as paginated, consistently formatted
 * A4 landscape pages with flat memory usage and no browser print popups.
 */
class ComplaintPdfExporter
{
    private const PAGE_WIDTH = 842.0;
    private const PAGE_HEIGHT = 595.28;
    private const MARGIN = 22.0;
    private const LINE_HEIGHT = 9.2;
    private const FONT_SIZE = 7.2;

    /** @var array<int, array{0:string,1:float}> */
    private array $columns = [];
    /** @var array<int, string> */
    private array $compressedPages = [];
    private string $currentPage = '';
    private float $y = 0.0;
    private string $title = 'Complaints Report';
    private string $printedAt = '';
    private int $totalRows = 0;

    public function __construct()
    {
        $this->columns = [
            ['CMP-ID', 56.0],
            ['Register Date', 86.0],
            ['House No', 48.0],
            ['Category', 70.0],
            ['Sub Category', 66.0],
            ['Type', 92.0],
            ['Priority', 48.0],
            ['Description', 332.0],
        ];
    }

    /**
     * @param iterable<int, array<string, mixed>> $rows
     */
    public function writeToFile(string $path, string $title, iterable $rows, ?callable $onProgress = null): int
    {
        $this->title = $title !== '' ? $title : 'Complaints Report';
        $this->printedAt = now()->timezone('Asia/Karachi')->format('M d, Y H:i:s');
        $this->compressedPages = [];
        $this->currentPage = '';
        $this->totalRows = 0;
        $this->startPage();

        foreach ($rows as $row) {
            $cells = [
                (string) ($row['cmp_id'] ?? 'N/A'),
                (string) ($row['created_at'] ?? '-'),
                (string) ($row['house_no'] ?? 'N/A'),
                (string) ($row['category'] ?? 'N/A'),
                (string) ($row['sub_category'] ?? '-'),
                (string) ($row['type'] ?? 'N/A'),
                (string) ($row['priority'] ?? 'Normal'),
                (string) ($row['description'] ?? 'N/A'),
            ];

            $wrapped = [];
            $maxLines = 1;
            foreach ($cells as $i => $text) {
                $lines = $this->wrap($text, $this->columns[$i][1] - 6.0);
                $wrapped[] = $lines;
                $maxLines = max($maxLines, count($lines));
            }

            $rowHeight = max(15.0, ($maxLines * self::LINE_HEIGHT) + 5.0);
            if ($this->y - $rowHeight < self::MARGIN + 14.0) {
                $this->startPage();
            }

            $this->drawRow($wrapped, $rowHeight, $this->totalRows % 2 === 1);
            $this->totalRows++;

            if ($onProgress !== null && $this->totalRows % 1000 === 0) {
                $onProgress($this->totalRows);
            }
        }

        $this->finishPages();
        $this->save($path);

        return $this->totalRows;
    }

    private function startPage(): void
    {
        $this->flushPage();

        $x = self::MARGIN;
        $tableWidth = self::PAGE_WIDTH - (2 * self::MARGIN);
        $top = self::PAGE_HEIGHT - self::MARGIN;

        $bannerHeight = 34.0;
        $this->rect($x, $top - $bannerHeight, $tableWidth, $bannerHeight, '0.059 0.090 0.220 rg');
        $this->text('CMS COMPLAINT MANAGEMENT SYSTEM', $x + 8, $top - 15, 12.0, true, '1 1 1 rg');
        $this->text($this->title, $x + 8, $top - 27, 8.0, false, '0.86 0.91 1 rg');
        $meta = 'Printed: ' . $this->printedAt . '   |   Records: ' . number_format($this->totalRows);
        $this->textRight($meta, $x + $tableWidth - 8, $top - 15, 7.5, false, '1 1 1 rg');

        $headerY = $top - $bannerHeight - 19.0;
        $this->rect($x, $headerY, $tableWidth, 19.0, '0.145 0.196 0.286 rg');
        $cx = $x;
        foreach ($this->columns as [$label, $width]) {
            $this->text(strtoupper($label), $cx + 3, $headerY + 6.5, 7.2, true, '1 1 1 rg');
            $cx += $width;
        }

        $this->y = $headerY;
    }

    private function flushPage(): void
    {
        if ($this->currentPage === '') {
            return;
        }

        $total = count($this->compressedPages) + 1;
        $tableWidth = self::PAGE_WIDTH - (2 * self::MARGIN);
        $x = self::MARGIN;

        $this->text('CMS Portal | Confidential', $x, 11.0, 7.5, false, '0.55 0.60 0.68 rg');
        $pageLabel = 'Page ' . $total . '   |   Records: ' . number_format($this->totalRows);
        $this->textRight($pageLabel, $x + $tableWidth - 2.0, 11.0, 7.5, false, '0.55 0.60 0.68 rg');

        $content = $this->currentPage;
        $this->currentPage = '';
        $this->compressedPages[] = function_exists('gzcompress') ? gzcompress($content, 6) : $content;
    }

    /**
     * @param array<int, array<int, string>> $wrapped
     */
    private function drawRow(array $wrapped, float $height, bool $shaded): void
    {
        $x = self::MARGIN;
        $top = $this->y;
        $bottom = $top - $height;
        $tableWidth = self::PAGE_WIDTH - (2 * self::MARGIN);

        if ($shaded) {
            $this->rect($x, $bottom, $tableWidth, $height, '0.965 0.976 0.992 rg');
        }

        $this->currentPage .= sprintf(
            "0.78 0.82 0.87 RG 0.4 w %.2f %.2f m %.2f %.2f l S\n",
            $x, $bottom, $x + $tableWidth, $bottom
        );
        $cx = $x;
        foreach ($this->columns as [$label, $width]) {
            $this->currentPage .= sprintf(
                "0.86 0.89 0.93 RG 0.3 w %.2f %.2f m %.2f %.2f l S\n",
                $cx, $top, $cx, $bottom
            );
            $cx += $width;
        }

        $cx = $x;
        foreach ($this->columns as $i => [$label, $width]) {
            $startY = $top - 10.5;
            foreach ($wrapped[$i] as $lineIndex => $line) {
                $this->text($line, $cx + 3, $startY - ($lineIndex * self::LINE_HEIGHT), self::FONT_SIZE, false, '0.12 0.16 0.23 rg');
            }
            $cx += $width;
        }

        $this->y = $bottom;
    }

    private function finishPages(): void
    {
        $this->flushPage();
        if ($this->compressedPages === []) {
            $this->startPage();
            $this->flushPage();
        }
    }

    private function rect(float $x, float $y, float $w, float $h, string $color): void
    {
        $this->currentPage .= sprintf(
            "%s %.2f %.2f %.2f %.2f re f\n", $color, $x, $y, $w, $h
        );
    }

    private function text(string $value, float $x, float $y, float $size, bool $bold, string $color): void
    {
        $font = $bold ? '/F2' : '/F1';
        $this->currentPage .= sprintf(
            "%s BT %s %.1f Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $color, $font, $size, $x, $y, $this->escape($value)
        );
    }

    private function textRight(string $value, float $rightX, float $y, float $size, bool $bold, string $color): void
    {
        $this->text($value, $rightX - $this->textWidth($value, $size, $bold), $y, $size, $bold, $color);
    }

    private function textWidth(string $value, float $size, bool $bold): float
    {
        $factor = $bold ? 0.56 : 0.51;

        return mb_strlen($value, 'UTF-8') * $size * $factor;
    }

    /**
     * @return array<int, string>
     */
    private function wrap(string $text, float $maxWidth): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if ($text === '') {
            return ['-'];
        }

        $lines = [];
        $current = '';
        $words = preg_split('/\s+/u', $text) ?: [$text];

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : ($current . ' ' . $word);
            if ($this->textWidth($candidate, self::FONT_SIZE, false) <= $maxWidth) {
                $current = $candidate;
                continue;
            }
            if ($current !== '') {
                $lines[] = $current;
                $current = '';
            }
            if ($this->textWidth($word, self::FONT_SIZE, false) > $maxWidth) {
                $chunk = '';
                foreach (preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
                    if ($this->textWidth($chunk . $char, self::FONT_SIZE, false) > $maxWidth && $chunk !== '') {
                        $lines[] = $chunk;
                        $chunk = $char;
                    } else {
                        $chunk .= $char;
                    }
                }
                $current = $chunk;
            } else {
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: ['-'];
    }

    private function sanitize(string $value): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $value);
        if ($converted === false) {
            $converted = mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8');
        }

        return preg_replace('/[\x00-\x1F\x7F]/', ' ', $converted) ?? '';
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->sanitize($value));
    }

    private function save(string $path): void
    {
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $pageCount = count($this->compressedPages);
        $objectCount = 5 + (2 * $pageCount);
        $pageIds = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $pageIds[] = (7 + (2 * $i)) . ' 0 R';
        }
        $filter = function_exists('gzcompress') ? '/Filter /FlateDecode ' : '';

        $fp = fopen($path, 'wb');
        if ($fp === false) {
            throw new \RuntimeException('Unable to open PDF output path: ' . $path);
        }

        $offsets = [];
        $writeObject = function (int $id, string $body) use ($fp, &$offsets): void {
            $offsets[$id] = ftell($fp);
            fwrite($fp, $id . " 0 obj\n" . $body . "\nendobj\n");
        };

        fwrite($fp, "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n");
        $writeObject(1, '<< /Type /Catalog /Pages 2 0 R >>');
        $writeObject(2, '<< /Type /Pages /Kids [' . implode(' ', $pageIds) . '] /Count ' . $pageCount . ' >>');
        $writeObject(3, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $writeObject(4, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        $writeObject(5, '<< /Title (' . $this->escape($this->title) . ') /Producer (CMS Complaint Export) >>');

        foreach ($this->compressedPages as $i => $compressed) {
            $streamId = 6 + (2 * $i);
            $pageId = 7 + (2 * $i);
            $writeObject($streamId, '<< /Length ' . strlen($compressed) . ' ' . $filter . ">>\nstream\n" . $compressed . "\nendstream");
            $writeObject($pageId, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::PAGE_WIDTH . ' ' . self::PAGE_HEIGHT . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $streamId . ' 0 R >>');
        }

        $xrefOffset = ftell($fp);
        fwrite($fp, "xref\n0 " . $objectCount . "\n0000000000 65535 f \n");
        for ($id = 1; $id < $objectCount; $id++) {
            fwrite($fp, sprintf("%010d 00000 n \n", $offsets[$id]));
        }
        fwrite($fp, "trailer\n<< /Size " . $objectCount . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n");
        fclose($fp);
    }
}
