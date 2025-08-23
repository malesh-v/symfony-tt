<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Service;

use App\ProductImportBundle\Contract\ProductReaderInterface;
use App\ProductImportBundle\Dto\ImportReportDto;
use App\ProductImportBundle\Repository\ProductRepository;
use App\ProductImportBundle\Service\Checker\ProductDtoRulesChecker;
use App\ProductImportBundle\Service\Transformer\ProductDtoTransformer;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

final readonly class ProductImporter
{
    private const BATCH_SIZE = 50;

    public function __construct(
        private ProductReaderInterface $productReader,
        private ProductDtoRulesChecker $productDtoRulesChecker,
        private ProductRepository      $repository,
        private ProductDtoTransformer  $transformer,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function import(bool $testMode = false): ImportReportDto
    {
        $report = new ImportReportDto();

        $counter = 0;
        foreach ($this->productReader->read() as $dto) {
            $report->processed++;

            if ($reason = $this->productDtoRulesChecker->check($dto)) {
                $report->addSkip($dto->productCode, $reason);
                continue;
            }

            $existing = $this->repository->findOneByCode($dto->productCode);

            try {
                $product = $this->transformer->transform($dto, $existing);
            } catch (InvalidArgumentException $e) {
                $report->addFail($dto->productCode, $e->getMessage());
                continue;
            }

            if ($existing) {
                $report->updated++;
            } else {
                $this->entityManager->persist($product);
                $report->inserted++;
            }

            // Batch flush to avoid memory issues
            if (!$testMode && ++$counter % self::BATCH_SIZE === 0) {
                $this->entityManager->flush();
                $this->entityManager->clear();
            }
        }

        // Final flush for remaining products
        if (!$testMode) {
            $this->entityManager->flush();
            $this->entityManager->clear();
        }

        return $report;
    }
}
