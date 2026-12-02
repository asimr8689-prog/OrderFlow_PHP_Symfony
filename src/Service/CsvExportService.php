<?php

namespace App\Service;

/**
 * Generic, dependency-free CSV writer used for every "export as CSV"
 * endpoint (sales summaries, inventory valuation, warehouse stock, etc).
 * Pure function of (headers, rows) -> CSV string, so it is directly unit
 * testable without touching the filesystem (uses a php://temp stream).
 */
class CsvExportService
{
    /**
     * @param string[]                    $headers
     * @param array<int, array<int|string, mixed>> $rows
     */
    public function toCsv(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Could not open temporary stream for CSV export.');
        }

        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? '' : $csv;
    }
}
