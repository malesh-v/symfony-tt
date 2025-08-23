<?php

declare(strict_types=1);

namespace App\Tests\Reader;

use App\Reader\CsvProductReader;
use App\Exception\ProductReaderException;
use League\Csv\Writer;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

class CsvProductReaderTest extends TestCase
{
    private string $projectDir;
    private string $csvPath;

    protected function setUp(): void
    {
        $root = vfsStream::setup();
        $this->projectDir = $root->url();
        $this->csvPath = 'test.csv';
    }

    /**
     * @dataProvider validCsvProvider
     */
    public function testReadValidCsv(array $headers, array $rows): void
    {
        $csv = Writer::createFromString('');
        $csv->insertOne($headers);
        foreach ($rows as $row) {
            $csv->insertOne($row);
        }

        file_put_contents($this->projectDir . '/' . $this->csvPath, $csv->toString());
        $reader = new CsvProductReader($this->projectDir, ',', $this->csvPath);
        $result = iterator_to_array($reader->read());

        $this->assertCount(count($rows), $result);
    }

    public static function validCsvProvider(): array
    {
        $headers = ['Product Code', 'Product Name', 'Product Description', 'Stock', 'Cost in GBP', 'Discontinued'];

        return [
            'one row' => [
                $headers,
                [['P1', 'Name', 'Desc', '10', '20.00', '']]
            ],
            'multiple rows' => [$headers, [
                ['P1', 'Name', 'Desc', '10', '20.00', ''],
                ['P2', 'Name2', 'Desc2', '5', '5.00', 'yes'],
            ]],
        ];
    }

    /**
     * @dataProvider invalidCsvProvider
     */
    public function testReadInvalidCsvThrows(array $headers, array $rows): void
    {
        $csv = Writer::createFromString('');
        $csv->insertOne($headers);
        foreach ($rows as $row) {
            $csv->insertOne($row);
        }
        file_put_contents($this->projectDir . '/' . $this->csvPath, $csv->toString());
        $reader = new CsvProductReader($this->projectDir, ',', $this->csvPath);

        $this->expectException(ProductReaderException::class);
        iterator_to_array($reader->read());
    }

    public static function invalidCsvProvider(): array
    {
        return [
            'missing header' => [['Wrong Header'], [['val']]],
            'empty file' => [[], []],
        ];
    }

    public function testReadWithEncoding(): void
    {
        $headers = ['Product Code', 'Product Name', 'Product Description', 'Stock', 'Cost in GBP', 'Discontinued'];
        $rows = [['P1', 'Name', 'Desc', '10', '20.00', '']];
        $csv = Writer::createFromString('');
        $csv->insertOne($headers);
        $csv->insertOne($rows[0]);
        $content = mb_convert_encoding($csv->toString(), 'Windows-1251', 'UTF-8');
        file_put_contents($this->projectDir . '/' . $this->csvPath, $content);
        $reader = new CsvProductReader($this->projectDir, ',', $this->csvPath);
        $result = iterator_to_array($reader->read());

        $this->assertCount(1, $result);
    }
}
