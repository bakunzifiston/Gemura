<?php

namespace App\Services\Import;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads a CSV or XLSX upload into rows keyed by a normalised header (lower case, non-alphanumerics -> "_").
 * Dependency-free; bounded in size and rows; a row whose first cell starts with "#" is a comment and is skipped.
 */
class ImportFileReader
{
    public const MAX_ROWS = 300;

    private const MAX_SHEET_BYTES = 5_000_000;

    /**
     * @return array{header: list<string>, rows: list<array{line: int, cells: array<string, string>}>}
     *
     * @throws ValidationException
     */
    public function read(UploadedFile $file): array
    {
        $path = (string) $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());
        $grid = $extension === 'xlsx' ? $this->xlsx($path) : $this->csv($path);

        if ($grid === []) {
            $this->fail('file_empty');
        }

        $header = array_map(fn ($h) => $this->key((string) $h), array_shift($grid));
        $rows = [];

        foreach ($grid as $i => $cells) {
            $cells = array_map(fn ($c) => trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $c)), $cells);

            if (implode('', $cells) === '' || str_starts_with($cells[0] ?? '', '#')) {
                continue;
            }

            $rows[] = ['line' => $i + 2, 'cells' => $this->assoc($header, $cells)];
        }

        if (count($rows) > self::MAX_ROWS) {
            $this->fail('file_too_many_rows');
        }

        return ['header' => $header, 'rows' => $rows];
    }

    /** @return list<list<string>> */
    private function csv(string $path): array
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        rewind($handle);
        $first = ltrim($first, "\xEF\xBB\xBF");
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
        $grid = [];
        $bom = true;

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if ($bom && isset($row[0])) {
                $row[0] = ltrim($row[0], "\xEF\xBB\xBF");
            }

            $bom = false;
            $grid[] = array_map(fn ($c) => (string) $c, $row);

            if (count($grid) > self::MAX_ROWS + 50) {
                break;
            }
        }

        fclose($handle);

        return $grid;
    }

    /** @return list<list<string>> */
    private function xlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            $this->fail('file_unreadable');
        }

        $sheet = $zip->statName('xl/worksheets/sheet1.xml');

        if ($sheet === false || $sheet['size'] > self::MAX_SHEET_BYTES) {
            $zip->close();
            $this->fail('file_unreadable');
        }

        $shared = [];

        if (($stat = $zip->statName('xl/sharedStrings.xml')) !== false && $stat['size'] <= self::MAX_SHEET_BYTES) {
            $xml = $this->xml((string) $zip->getFromName('xl/sharedStrings.xml'));

            foreach ($xml->si ?? [] as $si) {
                $shared[] = $this->text($si);
            }
        }

        $sheetXml = $this->xml((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
        $grid = [];

        foreach ($sheetXml->sheetData->row ?? [] as $row) {
            $cells = [];

            foreach ($row->c as $c) {
                $column = $this->columnIndex((string) $c['r']);
                $type = (string) $c['t'];
                $value = match ($type) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => $this->text($c->is),
                    'b' => ((string) $c->v) === '1' ? '1' : '0',
                    default => $this->number((string) $c->v),
                };
                $cells[$column] = $value;
            }

            $grid[] = $cells === [] ? [] : array_map(fn ($i) => $cells[$i] ?? '', range(0, max(array_keys($cells))));

            if (count($grid) > self::MAX_ROWS + 50) {
                break;
            }
        }

        return $grid;
    }

    private function xml(string $source): SimpleXMLElement
    {
        $xml = simplexml_load_string($source, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR);

        return $xml ?: $this->fail('file_unreadable');
    }

    private function text(?SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }

        $out = isset($node->t) ? (string) $node->t : '';

        foreach ($node->r ?? [] as $run) {
            $out .= (string) $run->t;
        }

        return $out;
    }

    /** Whole numbers lose no digits and never become "2.50788123456E+11". */
    private function number(string $value): string
    {
        if ($value !== '' && is_numeric($value) && ! str_contains($value, 'E') && ! str_contains($value, 'e')) {
            return $value;
        }

        return is_numeric($value) ? rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.') : $value;
    }

    private function columnIndex(string $reference): int
    {
        preg_match('/^[A-Z]+/', $reference, $m);
        $n = 0;

        foreach (str_split($m[0] ?? 'A') as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }

    public function key(string $header): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim($header))), '_');
    }

    /**
     * @param  list<string>  $header
     * @param  list<string>  $cells
     * @return array<string, string>
     */
    private function assoc(array $header, array $cells): array
    {
        $out = [];

        foreach ($header as $i => $name) {
            if ($name !== '') {
                $out[$name] = $cells[$i] ?? '';
            }
        }

        return $out;
    }

    private function fail(string $key): never
    {
        throw ValidationException::withMessages(['file' => __("dairy.import.errors.{$key}")]);
    }
}
