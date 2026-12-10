<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;

class SimpleSpreadsheet
{
    /**
     * @return list<list<string>>
     */
    public static function read(string $path, string $extension): array
    {
        $extension = strtolower($extension);

        if (in_array($extension, ['xlsx', 'xlsm'], true)) {
            return self::readXlsx($path);
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            return self::readCsv($path);
        }

        throw new RuntimeException('Upload a CSV or Excel .xlsx file.');
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    public static function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($value): string => (string) ($value ?? ''), $row));
        }
        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        return $contents === false ? '' : $contents;
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    public static function xlsx(array $rows, bool $deflate = false): string
    {
        $files = [
            '[Content_Types].xml' => <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML,
            '_rels/.rels' => <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML,
            'xl/workbook.xml' => <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="Properties" sheetId="1" r:id="rId1"/></sheets>
</workbook>
XML,
            'xl/_rels/workbook.xml.rels' => <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>
XML,
            'xl/worksheets/sheet1.xml' => self::worksheetXml($rows),
        ];

        return self::zip($files, $deflate);
    }

    /**
     * @return list<list<string>>
     */
    private static function readCsv(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false || $contents === '') {
            throw new RuntimeException('The file is empty.');
        }

        if (str_starts_with($contents, "\xFF\xFE") || str_starts_with($contents, "\xFE\xFF")) {
            $contents = mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16');
        }
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);

        $headerLine = fgets($handle);
        if ($headerLine === false) {
            fclose($handle);
            throw new RuntimeException('The file is empty.');
        }
        $delimiter = self::delimiter($headerLine);
        rewind($handle);

        $rows = [];
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($cells === [null] || (count($cells) === 1 && trim((string) $cells[0]) === '')) {
                continue;
            }
            $rows[] = array_map(fn ($cell): string => trim((string) $cell), $cells);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private static function readXlsx(string $path): array
    {
        $binary = file_get_contents($path);
        if ($binary === false || $binary === '') {
            throw new RuntimeException('The Excel file is empty.');
        }
        if (str_starts_with($binary, "\xD0\xCF\x11\xE0")) {
            throw new RuntimeException('Save the Excel file as .xlsx. The older .xls format is not supported.');
        }

        $files = self::unzip($binary);
        $sheet = self::worksheet($files);
        $strings = self::sharedStrings($files['xl/sharedStrings.xml'] ?? '');
        $xml = simplexml_load_string($sheet);
        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException('The Excel worksheet could not be read.');
        }

        $namespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rows = [];
        foreach ($xml->children($namespace)->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                $attributes = $cell->attributes();
                $index = self::columnIndex((string) $attributes['r']);
                $type = (string) $attributes['t'];
                $value = match ($type) {
                    's' => $strings[(int) $cell->v] ?? '',
                    'inlineStr' => self::inlineString($cell->is, $namespace),
                    default => (string) $cell->v,
                };
                $cells[$index] = trim($value);
            }
            if ($cells === []) {
                continue;
            }
            $width = max(array_keys($cells)) + 1;
            $line = array_fill(0, $width, '');
            foreach ($cells as $index => $value) {
                $line[$index] = $value;
            }
            $rows[] = $line;
        }

        return $rows;
    }

    private static function delimiter(string $line): string
    {
        $counts = [
            ',' => substr_count($line, ','),
            ';' => substr_count($line, ';'),
            "\t" => substr_count($line, "\t"),
        ];
        arsort($counts);

        return (string) array_key_first($counts);
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    private static function worksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $number = $rowIndex + 1;
            $xml .= '<row r="'.$number.'">';
            foreach (array_values($row) as $column => $value) {
                $reference = self::columnLetter($column).$number;
                $text = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml .= '<c r="'.$reference.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    /**
     * @param  array<string, string>  $files
     */
    private static function zip(array $files, bool $deflate): string
    {
        $local = '';
        $central = '';
        $offset = 0;

        foreach ($files as $name => $contents) {
            $crc = crc32($contents);
            $size = strlen($contents);
            $stored = $deflate ? gzdeflate($contents) : $contents;
            $method = $deflate ? 8 : 0;
            $compressedSize = strlen($stored);
            $nameLength = strlen($name);

            $header = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedSize,
                $size,
                $nameLength,
                0,
            ).$name.$stored;
            $local .= $header;

            $central .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedSize,
                $size,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset,
            ).$name;

            $offset += strlen($header);
        }

        return $local.$central.pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            count($files),
            count($files),
            strlen($central),
            strlen($local),
            0,
        );
    }

    /**
     * @return array<string, string>
     */
    private static function unzip(string $binary): array
    {
        $eocd = strrpos($binary, "PK\x05\x06");
        if ($eocd === false) {
            throw new RuntimeException('This Excel file could not be read. Save it as .xlsx.');
        }

        $info = unpack('vdisk/vdiskStart/vdiskEntries/ventries/Vsize/Voffset', substr($binary, $eocd + 4, 16));
        $cursor = $info['offset'];
        $files = [];

        for ($index = 0; $index < $info['entries']; $index++) {
            $signature = unpack('V', substr($binary, $cursor, 4))[1] ?? 0;
            if ($signature !== 0x02014B50) {
                break;
            }

            $header = unpack(
                'vmade/vneed/vflag/vmethod/vtime/vdate/Vcrc/Vcomp/Vuncomp/vnameLen/vextraLen/vcommentLen/vdisk/vinternal/Vexternal/Vlocal',
                substr($binary, $cursor + 4, 42),
            );
            $name = substr($binary, $cursor + 46, $header['nameLen']);
            $localName = unpack('vnameLen/vextraLen', substr($binary, $header['local'] + 26, 4));
            $dataStart = $header['local'] + 30 + $localName['nameLen'] + $localName['extraLen'];
            $compressed = substr($binary, $dataStart, $header['comp']);
            $files[$name] = match ((int) $header['method']) {
                0 => $compressed,
                8 => self::inflate($compressed),
                default => throw new RuntimeException('This Excel file uses a compression method that cannot be read.'),
            };
            $cursor += 46 + $header['nameLen'] + $header['extraLen'] + $header['commentLen'];
        }

        return $files;
    }

    private static function inflate(string $compressed): string
    {
        $inflated = gzinflate($compressed);
        if ($inflated === false) {
            throw new RuntimeException('This Excel file could not be uncompressed.');
        }

        return $inflated;
    }

    /**
     * @param  array<string, string>  $files
     */
    private static function worksheet(array $files): string
    {
        $rels = $files['xl/_rels/workbook.xml.rels'] ?? '';
        if ($rels !== '' && preg_match('/Target="([^"]*worksheets\/[^"]+\.xml)"/', $rels, $match)) {
            $target = str_replace('\\', '/', $match[1]);
            $target = ltrim($target, '/');
            if (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.ltrim($target, '/');
            }
            if (isset($files[$target])) {
                return $files[$target];
            }
        }

        foreach ($files as $name => $contents) {
            if (str_starts_with($name, 'xl/worksheets/') && str_ends_with($name, '.xml')) {
                return $contents;
            }
        }

        throw new RuntimeException('This Excel file has no worksheet.');
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(string $xml): array
    {
        if ($xml === '') {
            return [];
        }

        $document = simplexml_load_string($xml);
        if (! $document instanceof SimpleXMLElement) {
            return [];
        }

        $namespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $strings = [];
        foreach ($document->children($namespace)->si as $item) {
            $strings[] = self::inlineString($item, $namespace);
        }

        return $strings;
    }

    private static function inlineString(?SimpleXMLElement $node, string $namespace): string
    {
        if (! $node instanceof SimpleXMLElement) {
            return '';
        }

        $children = $node->children($namespace);
        if (isset($children->t)) {
            return (string) $children->t;
        }

        $text = '';
        foreach ($children->r as $run) {
            $text .= (string) $run->children($namespace)->t;
        }

        return $text;
    }

    private static function columnIndex(string $reference): int
    {
        preg_match('/^[A-Z]+/', strtoupper($reference), $match);
        $letters = $match[0] ?? 'A';
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $index--;
            $letter = chr(65 + ($index % 26)).$letter;
            $index = intdiv($index, 26);
        }

        return $letter;
    }
}
