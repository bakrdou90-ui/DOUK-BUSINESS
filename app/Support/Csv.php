<?php

namespace App\Support;

use App\Exceptions\BusinessRuleException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lecture et écriture CSV compatibles Excel en français :
 * séparateur « ; », encodage UTF-8 avec BOM, décimales avec virgule.
 */
class Csv
{
    public const DELIMITER = ';';

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM : Excel lit correctement les accents
            fputcsv($out, $headers, self::DELIMITER, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), self::DELIMITER, escape: '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Lit un fichier CSV (séparateur « ; » ou « , » détecté) et renvoie les lignes indexées par en-tête normalisé.
     *
     * @return list<array<string, string>>
     */
    public static function read(string $path, int $maxRows = 5000): array
    {
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252'); // fichiers Excel anciens
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        if ($lines === [] || $lines === ['']) {
            return [];
        }

        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $headers = array_map(self::normalizeHeader(...), str_getcsv(array_shift($lines), $delimiter, escape: ''));

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line, " \t".$delimiter) === '') {
                continue;
            }
            if (count($rows) >= $maxRows) {
                throw new BusinessRuleException("Le fichier dépasse {$maxRows} lignes : découpez-le en plusieurs fichiers.", 'file');
            }
            $values = str_getcsv($line, $delimiter, escape: '');
            $rows[] = array_combine($headers, array_map('trim', array_pad(array_slice($values, 0, count($headers)), count($headers), '')));
        }

        return $rows;
    }

    /** « Prix d'achat » → « prix_d_achat » ; « Désignation » → « designation » */
    public static function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = strtr($header, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'û' => 'u']);

        return trim(preg_replace('/[^a-z0-9]+/', '_', $header), '_');
    }

    private static function cell(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'oui' : 'non',
            is_float($value) => rtrim(rtrim(number_format($value, 3, ',', ''), '0'), ','),
            // Protection contre l'injection de formules dans Excel.
            is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) && ! is_numeric($value) => "'".$value,
            default => (string) $value,
        };
    }
}
