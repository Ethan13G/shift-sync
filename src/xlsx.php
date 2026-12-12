<?php
// Writes .xlsx files with no libraries and no PHP extensions.
//
// An .xlsx file is a zip archive of a few XML files. PhpSpreadsheet needs Composer,
// and PHP's ZipArchive needs the zip extension, which is turned off in many Windows
// installs. So this file builds the XML itself and packs it in a plain, uncompressed zip.

declare(strict_types=1);

final class XlsxWriter
{
    // Cell styles defined in styles.xml (the order of <xf> in cellXfs).
    private const STYLE_DATE = 1;   // built-in format 14: short date in the computer's region
    private const STYLE_TIME = 2;   // built-in format 20: h:mm
    private const STYLE_HEADER = 3; // bold

    /** @var array<int, array{name: string, rows: array}> */
    private array $sheets = [];

    /**
     * Adds a sheet. The first row is the header row (bold).
     * Cell values: string, int, ['date' => DateTimeInterface], ['time' => 'HH:MM'], or null for an empty cell.
     */
    public function addSheet(string $name, array $rows): void
    {
        $this->sheets[] = ['name' => $name, 'rows' => $rows];
    }

    /** The finished file, ready to send to the browser. */
    public function build(): string
    {
        $zip = new StoredZip();
        $zip->add('[Content_Types].xml', $this->contentTypes());
        $zip->add('_rels/.rels', $this->rootRels());
        $zip->add('xl/workbook.xml', $this->workbook());
        $zip->add('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->add('xl/styles.xml', $this->styles());
        foreach ($this->sheets as $i => $sheet) {
            $zip->add('xl/worksheets/sheet' . ($i + 1) . '.xml', $this->worksheet($sheet['rows']));
        }
        return $zip->finish();
    }

    private function worksheet(array $rows): string
    {
        $xml = '<cols><col min="1" max="12" width="18" customWidth="1"/></cols><sheetData>';
        foreach (array_values($rows) as $r => $row) {
            $rowNumber = $r + 1;
            $xml .= '<row r="' . $rowNumber . '">';
            foreach (array_values($row) as $c => $value) {
                $ref = chr(ord('A') + $c) . $rowNumber;
                $xml .= $this->cell($ref, $value, $r === 0);
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        return $this->xmlHeader()
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $xml . '</worksheet>';
    }

    private function cell(string $ref, $value, bool $isHeader): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_int($value)) {
            return '<c r="' . $ref . '"><v>' . $value . '</v></c>';
        }
        if (is_array($value) && isset($value['date'])) {
            // Excel stores a date as the number of days since 30 December 1899.
            $days = (int) (new DateTimeImmutable('1899-12-30'))->diff(
                new DateTimeImmutable($value['date']->format('Y-m-d'))
            )->format('%a');
            return '<c r="' . $ref . '" s="' . self::STYLE_DATE . '"><v>' . $days . '</v></c>';
        }
        if (is_array($value) && isset($value['time'])) {
            // Excel stores a time as a fraction of a day.
            [$hours, $minutes] = array_map('intval', explode(':', $value['time']));
            $fraction = ($hours * 60 + $minutes) / 1440;
            return '<c r="' . $ref . '" s="' . self::STYLE_TIME . '"><v>' . $fraction . '</v></c>';
        }
        $style = $isHeader ? ' s="' . self::STYLE_HEADER . '"' : '';
        return '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t>'
            . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</t></is></c>';
    }

    private function workbook(): string
    {
        $sheets = '';
        foreach ($this->sheets as $i => $sheet) {
            $id = $i + 1;
            $sheets .= '<sheet name="' . htmlspecialchars($sheet['name'], ENT_XML1 | ENT_QUOTES) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }
        return $this->xmlHeader()
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets></workbook>';
    }

    private function workbookRels(): string
    {
        $rels = '';
        foreach ($this->sheets as $i => $sheet) {
            $id = $i + 1;
            $rels .= '<Relationship Id="rId' . $id . '" '
                . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" '
                . 'Target="worksheets/sheet' . $id . '.xml"/>';
        }
        $stylesId = count($this->sheets) + 1;
        $rels .= '<Relationship Id="rId' . $stylesId . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return $this->xmlHeader()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels . '</Relationships>';
    }

    private function rootRels(): string
    {
        return $this->xmlHeader()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" '
            . 'Target="xl/workbook.xml"/></Relationships>';
    }

    private function contentTypes(): string
    {
        $overrides = '';
        foreach ($this->sheets as $i => $sheet) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" '
                . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return $this->xmlHeader()
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" '
            . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" '
            . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides . '</Types>';
    }

    private function styles(): string
    {
        return $this->xmlHeader()
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="14" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="20" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function xmlHeader(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    }
}

/**
 * A minimal zip writer that stores files without compression.
 * Follows the ZIP format: a local header before each file, then a central directory at the end.
 */
final class StoredZip
{
    private string $data = '';
    private string $centralDirectory = '';
    private int $count = 0;

    public function add(string $name, string $contents): void
    {
        $crc = crc32($contents);
        $size = strlen($contents);
        [$dosTime, $dosDate] = $this->dosDateTime();
        $offset = strlen($this->data);

        // Local file header
        $this->data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0)
            . $name . $contents;

        // Central directory entry for the same file
        $this->centralDirectory .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dosTime, $dosDate,
            $crc, $size, $size, strlen($name), 0, 0, 0, 0, 0, $offset) . $name;

        $this->count++;
    }

    public function finish(): string
    {
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $this->count, $this->count,
            strlen($this->centralDirectory), strlen($this->data), 0);
        return $this->data . $this->centralDirectory . $end;
    }

    /** The current time in the old MS-DOS format that zip files use. */
    private function dosDateTime(): array
    {
        $now = getdate();
        $time = ($now['hours'] << 11) | ($now['minutes'] << 5) | intdiv($now['seconds'], 2);
        $date = (($now['year'] - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];
        return [$time, $date];
    }
}
