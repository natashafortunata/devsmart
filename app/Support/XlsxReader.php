<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca berkas .xlsx sederhana tanpa dependensi tambahan: mengambil nilai sel lembar pertama
 * sebagai teks (angka tetap dalam bentuk mentah, mis. "490000").
 */
class XlsxReader
{
    private const RELATIONSHIP_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * Baris lembar pertama, berkunci nomor baris Excel (mulai 1); setiap baris berisi nilai sel berindeks kolom (A = 0), sel kosong menjadi string kosong.
     *
     * @return array<int, array<int, string>>
     *
     * @throws RuntimeException
     */
    public static function rows(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas bukan Excel (.xlsx) yang valid.');
        }

        try {
            $sharedStrings = self::sharedStrings($zip);
            $sheet = self::load($zip, self::firstSheetPath($zip));
            $rows = [];

            foreach ($sheet->sheetData->row ?? [] as $row) {
                $rowNumber = (int) $row['r'] ?: count($rows) + 1;
                $values = [];
                $position = 0;

                foreach ($row->c as $cell) {
                    $reference = (string) $cell['r'];
                    $column = $reference !== '' ? self::columnIndex($reference) : $position;
                    $values[$column] = self::cellValue($cell, $sharedStrings);
                    $position = $column + 1;
                }

                if ($values === []) {
                    continue;
                }

                $filled = array_fill(0, max(array_keys($values)) + 1, '');
                $rows[$rowNumber] = array_replace($filled, $values);
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $strings = [];
        foreach (self::parse($xml)->si as $item) {
            $strings[] = isset($item->t) ? (string) $item->t : implode('', array_map(fn (SimpleXMLElement $run) => (string) $run->t, iterator_to_array($item->r, false)));
        }

        return $strings;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = self::load($zip, 'xl/workbook.xml');
        $relations = self::load($zip, 'xl/_rels/workbook.xml.rels');
        $sheet = $workbook->sheets->sheet[0] ?? throw new RuntimeException('Berkas Excel tidak memiliki lembar kerja.');
        $relationId = (string) $sheet->attributes(self::RELATIONSHIP_NS)['id'];

        foreach ($relations->Relationship as $relation) {
            if ((string) $relation['Id'] === $relationId) {
                $target = ltrim((string) $relation['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        throw new RuntimeException('Lembar kerja pertama tidak ditemukan.');
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private static function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        return trim(match ((string) $cell['t']) {
            's' => $sharedStrings[(int) $cell->v] ?? '',
            'inlineStr' => (string) $cell->is->t,
            'b' => (string) $cell->v === '1' ? 'TRUE' : 'FALSE',
            default => (string) $cell->v,
        });
    }

    /**
     * Indeks kolom dari referensi sel, mis. "A1" = 0, "K12" = 10, "AA3" = 26.
     */
    private static function columnIndex(string $reference): int
    {
        $letters = strtoupper((string) preg_replace('/\d+/', '', $reference));
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private static function load(ZipArchive $zip, string $name): SimpleXMLElement
    {
        $xml = $zip->getFromName($name);

        if ($xml === false) {
            throw new RuntimeException('Berkas Excel tidak lengkap ('.$name.').');
        }

        return self::parse($xml);
    }

    private static function parse(string $xml): SimpleXMLElement
    {
        $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);

        if ($document === false) {
            throw new RuntimeException('Isi berkas Excel tidak dapat dibaca.');
        }

        return $document;
    }
}
