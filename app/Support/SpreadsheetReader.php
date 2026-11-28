<?php

namespace App\Support;

use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads the first sheet of an .xlsx file, or a .csv file, without any
 * extra Composer package. Returns rows as arrays of strings.
 */
class SpreadsheetReader
{
    public static function rows(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'xlsx'        => self::xlsx($path),
            'csv', 'txt'  => self::csv($path),
            default       => throw new RuntimeException('Unsupported file type: ' . $extension),
        };
    }

    public static function csv(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');
        $first = fgets($handle);
        // Excel "CSV UTF-8" adds a BOM; detect ; separated files from European Excel
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) $first);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }
        fclose($handle);

        if ($rows) {
            $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
        }

        return $rows;
    }

    public static function xlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The file is not a valid .xlsx workbook.');
        }

        $shared = self::sharedStrings($zip);
        $sheetPath = self::firstSheetPath($zip);
        $xml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($xml === false) {
            throw new RuntimeException('The workbook has no worksheet.');
        }

        $reader = new XMLReader;
        $reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT);

        $rows = [];
        $row = null;
        $col = 0;
        $type = null;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT) {
                switch ($reader->localName) {
                    case 'row':
                        $row = [];
                        if ($reader->isEmptyElement) {
                            $rows[] = [];
                            $row = null;
                        }
                        break;
                    case 'c':
                        $ref = $reader->getAttribute('r');
                        $col = $ref ? self::columnIndex($ref) : count($row ?? []);
                        $type = $reader->getAttribute('t');
                        if ($row !== null) {
                            $row[$col] = '';
                        }
                        break;
                    case 'v':
                    case 't':
                        if ($row === null) {
                            break;
                        }
                        $value = $reader->readString();
                        if ($reader->localName === 'v' && $type === 's') {
                            $value = $shared[(int) $value] ?? '';
                        } elseif ($reader->localName === 'v' && $type === 'b') {
                            $value = $value ? 'TRUE' : 'FALSE';
                        }
                        $row[$col] = ($row[$col] ?? '') . $value;
                        break;
                }
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row' && $row !== null) {
                $filled = [];
                if ($row) {
                    for ($i = 0, $max = max(array_keys($row)); $i <= $max; $i++) {
                        $filled[] = trim((string) ($row[$i] ?? ''));
                    }
                }
                $rows[] = $filled;
                $row = null;
            }
        }
        $reader->close();

        return $rows;
    }

    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;
        $reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT);
        $current = null;
        $depthRph = false;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT) {
                if ($reader->localName === 'si') {
                    $current = '';
                } elseif ($reader->localName === 'rPh') {
                    $depthRph = true; // phonetic hints, ignore
                } elseif ($reader->localName === 't' && $current !== null && ! $depthRph) {
                    $current .= $reader->readString();
                }
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
                if ($reader->localName === 'rPh') {
                    $depthRph = false;
                } elseif ($reader->localName === 'si') {
                    $strings[] = $current;
                    $current = null;
                }
            }
        }
        $reader->close();

        return $strings;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = (string) $zip->getFromName('xl/workbook.xml');
        $rels = (string) $zip->getFromName('xl/_rels/workbook.xml.rels');

        if (preg_match('/<(?:\w+:)?sheet\b[^>]*\br:id="([^"]+)"/', $workbook, $m)
            && preg_match_all('/<Relationship\b[^>]*>/', $rels, $all)) {
            foreach ($all[0] as $tag) {
                if (str_contains($tag, 'Id="' . $m[1] . '"') && preg_match('/Target="([^"]+)"/', $tag, $t)) {
                    $target = ltrim($t[1], '/');

                    return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** "C12" -> 2 */
    private static function columnIndex(string $ref): int
    {
        $letters = preg_replace('/\d/', '', strtoupper($ref));
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
