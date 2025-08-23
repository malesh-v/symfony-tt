<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Reader;

use App\ProductImportBundle\Contract\ProductReaderInterface;
use App\ProductImportBundle\Dto\ProductDto;
use App\ProductImportBundle\Exception\ProductReaderException;
use Generator;
use League\Csv\Reader;
use League\Csv\Statement;
use Throwable;

final readonly class CsvProductReader implements ProductReaderInterface
{
    private const DEFAULT_DELIMITER = ',';
    private const DEFAULT_PATH_TO_FILE = 'var/import/product/stock.csv';

    /**
     * Constructor uses class constants as default values.
     * Allows overriding via DI container or direct instantiation.
     */
    public function __construct(
        private string $projectDir,
        private string $delimiter = self::DEFAULT_DELIMITER,
        private string $pathToFile = self::DEFAULT_PATH_TO_FILE,
    ) {
    }

    public function read(): Generator
    {
        try {
            $path = $this->getFilePath();
            $reader = $this->createReader($path);

            $headers = array_map('trim', $reader->getHeader());
            $this->validateHeaders($headers);

            $stmt = new Statement();
            foreach ($stmt->process($reader) as $row) {
                yield $this->parseRow($row);
            }
        } catch (Throwable $e) {
            throw new ProductReaderException('Error reading CSV: ' . $e->getMessage());
        }
    }

    private function getFilePath(): string
    {
        return $this->projectDir . '/' . $this->pathToFile;
    }

    private function validateHeaders(array $headers): void
    {
        foreach (array_keys($this->getMapping()) as $required) {
            if (!in_array($required, $headers, true)) {
                throw new ProductReaderException("Missing required column: {$required}");
            }
        }
    }

    private function getMapping(): array
    {
        return [
            'Product Code'        => 'productCode',
            'Product Name'        => 'productName',
            'Product Description' => 'description',
            'Stock'               => 'stock',
            'Cost in GBP'         => 'price',
            'Discontinued'        => 'discontinued',
        ];
    }

    private function parseRow(array $row): ProductDto
    {
        $mapping = $this->getMapping();
        $data = [];

        foreach ($mapping as $csvColumn => $dtoField) {
            $value = trim((string)($row[$csvColumn] ?? ''));

            $data[$dtoField] = $value;
        }

        return new ProductDto(
            productName: $data['productName'],
            description: $data['description'],
            productCode: $data['productCode'],
            price: $data['price'],
            stock: $data['stock'],
            discontinued: $data['discontinued']
        );
    }

    private function createReader(string $path): Reader
    {
        if (!is_file($path)) {
            throw new ProductReaderException("CSV not found at path: {$path}");
        }

        $sample = file_get_contents($path, false, null, 0, 4096) ?: '';
        $encoding = mb_detect_encoding(
            $sample,
            ['UTF-8', 'UTF-16', 'Windows-1251', 'Windows-1252', 'ISO-8859-1'],
            true
        ) ?: 'UTF-8';

        $reader = Reader::createFromPath($path);

        if (strtoupper($encoding) !== 'UTF-8') {
            $reader->addStreamFilter("convert.iconv.{$encoding}/UTF-8");
        }

        $reader->setHeaderOffset(0);
        $reader->setDelimiter($this->delimiter);
        $reader->skipEmptyRecords();
        $reader->setInputBOM(Reader::BOM_UTF8);

        return $reader;
    }
}
