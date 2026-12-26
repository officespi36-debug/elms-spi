<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** A CSV file that Excel opens with Khmer text intact. */
final class Csv
{
    /**
     * @param  list<string>  $head
     * @param  iterable<list<mixed>>  $rows
     */
    public static function download(string $name, array $head, iterable $rows): StreamedResponse
    {
        // A cell that starts like a formula would run in Excel.
        $safe = fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;

        return response()->streamDownload(function () use ($head, $rows, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel needs it to read Khmer
            fputcsv($out, $head, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map($safe, $row), escape: '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
