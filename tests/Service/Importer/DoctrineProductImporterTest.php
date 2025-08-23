<?php

declare(strict_types=1);

namespace App\Tests;

use App\Dto\ImportReportDto;
use App\Dto\ProductDto;
use App\Entity\Product;
use App\Service\Importer\DoctrineProductImporter;
use App\Contract\ProductReaderInterface;
use App\Service\Checker\ProductDtoRulesCheckerInterface;
use App\Repository\ProductRepository;
use App\Service\Transformer\ProductDtoTransformerInterface;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DoctrineProductImporterTest extends TestCase
{
    private MockObject|ProductReaderInterface $reader;
    private MockObject|ProductDtoRulesCheckerInterface $rulesChecker;
    private MockObject|ProductRepository $repo;
    private MockObject|ProductDtoTransformerInterface $transformer;
    private MockObject|EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->reader = $this->createMock(ProductReaderInterface::class);
        $this->rulesChecker = $this->createMock(ProductDtoRulesCheckerInterface::class);
        $this->repo = $this->createMock(ProductRepository::class);
        $this->transformer = $this->createMock(ProductDtoTransformerInterface::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
    }

    /**
     * @dataProvider importProvider
     */
    public function testImportProcess(
        array $dtos,
        array $rules,
        array $existing,
        array $transform,
        array $persist,
        array $expected,
              $shouldThrow = false
    ): void
    {
        $this->reader->method('read')->willReturnCallback(function () use ($dtos) {
            foreach ($dtos as $dto) {
                yield $dto;
            }
        });
        $this->rulesChecker->method('check')
            ->willReturnCallback(function ($dto) use ($rules) {
                return $rules[$dto->productCode] ?? null;
            });
        $this->repo->method('findOneByCode')
            ->willReturnCallback(function ($code) use ($existing) {
                return $existing[$code] ?? null;
            });

        if ($shouldThrow) {
            $this->transformer->method('transform')
                ->willThrowException(new InvalidArgumentException('Transform failed'));
        } else {
            $this->transformer->method('transform')
                ->willReturnCallback(function ($dto) use ($transform) {
                    return $transform[$dto->productCode] ?? new Product();
                });
        }

        $persistCount = 0;
        $this->em->method('persist')->willReturnCallback(function () use (&$persistCount) {
            $persistCount++;
        });
        if ($expected['persist'] > 0 || $expected['updated'] > 0) {
            $this->em->expects($this->once())->method('flush');
        } else {
            $this->em->expects($this->never())->method('flush');
        }
        $importer = new DoctrineProductImporter(
            $this->reader,
            $this->rulesChecker,
            $this->repo,
            $this->transformer,
            $this->em
        );
        $report = $importer->import();

        $this->assertInstanceOf(ImportReportDto::class, $report);
        $this->assertEquals($expected['processed'], $report->totalProcessed);
        $this->assertEquals($expected['inserted'], $report->insertedItems);
        $this->assertEquals($expected['skipped'], $report->skippedItemsCount);
        $this->assertEquals($expected['failed'], $report->failedItemsCount);
        $this->assertEquals($expected['updated'], $report->updatedItems);
        $this->assertEquals($expected['persist'], $persistCount);
    }

    public static function importProvider(): array
    {
        $dto1 = new ProductDto('Product 1', 'Desc', 'P1', '10.00', '20', '');
        $dto2 = new ProductDto('Product 2', 'Desc', 'P2', '3.00', '5', ''); // skip
        $dto3 = new ProductDto('Product 3', 'Desc', 'P3', '10.00', '20', ''); // fail
        $dto4 = new ProductDto('Product 4', 'Desc', 'P4', '10.00', '20', ''); // update

        return [
            'success and skip' => [
                [$dto1, $dto2],
                ['P2' => 'Price and stock too low'],
                [],
                ['P1' => new Product()],
                [],
                ['processed' => 2, 'inserted' => 1, 'skipped' => 1, 'failed' => 0, 'updated' => 0, 'persist' => 1],
                false,
            ],
            'fail on transform' => [
                [$dto3],
                [],
                [],
                [],
                [],
                ['processed' => 1, 'inserted' => 0, 'skipped' => 0, 'failed' => 1, 'updated' => 0, 'persist' => 0],
                true,
            ],
            'update existing' => [
                [$dto4],
                [],
                ['P4' => new Product()],
                ['P4' => new Product()],
                [],
                ['processed' => 1, 'inserted' => 0, 'skipped' => 0, 'failed' => 0, 'updated' => 1, 'persist' => 0],
                false,
            ],
        ];
    }

    public function testDryRunModeDoesNotPersist(): void
    {
        $dto = new ProductDto('Product 1', 'Desc', 'P1', '10.00', '20', '');
        $this->reader->method('read')
            ->willReturnCallback(function () use ($dto) {
                yield $dto;
            });
        $this->rulesChecker->method('check')->willReturn(null);
        $this->repo->method('findOneByCode')->willReturn(null);
        $this->transformer->method('transform')->willReturn(new Product());
        $this->em->expects($this->never())->method('persist');
        $this->em->expects($this->never())->method('flush');
        $importer = new DoctrineProductImporter(
            $this->reader,
            $this->rulesChecker,
            $this->repo,
            $this->transformer,
            $this->em
        );
        $report = $importer->import(true);

        $this->assertEquals(1, $report->totalProcessed);
        $this->assertEquals(1, $report->insertedItems);
    }
}
