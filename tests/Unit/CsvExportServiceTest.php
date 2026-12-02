<?php

namespace App\Tests\Unit;

use App\Service\CsvExportService;
use PHPUnit\Framework\TestCase;

final class CsvExportServiceTest extends TestCase
{
    public function testProducesHeaderAndRows(): void
    {
        $csv = (new CsvExportService())->toCsv(['sku', 'qty'], [['ABC-001', 5], ['DEF-002', 0]]);
        $lines = explode("\n", trim($csv));
        self::assertSame('sku,qty', $lines[0]);
        self::assertSame('ABC-001,5', $lines[1]);
        self::assertSame('DEF-002,0', $lines[2]);
    }

    public function testEmptyRowsProducesHeaderOnly(): void
    {
        $csv = (new CsvExportService())->toCsv(['a', 'b'], []);
        self::assertSame('a,b', trim($csv));
    }
}
