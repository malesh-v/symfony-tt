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
use Throwable;

final readonly class ProductImporter
{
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

        foreach ($this->productReader->read() as $dto) {
            $report->totalProcessed++;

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

            try {
                $this->persistProduct($product, $testMode, $existing);
                $this->incrementReportCounters($report, !$existing);
            } catch (Throwable $e) {
                $report->addFail($dto->productCode, $e->getMessage());
                $this->entityManager->clear();
                continue;
            }
        }

        return $report;
    }

    private function persistProduct(object $product, bool $testMode, ?object $existing): void
    {
        if ($testMode) {
            return;
        }

        if (!$existing) {
            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    private function incrementReportCounters(ImportReportDto $report, bool $isNewProduct): void
    {
        if ($isNewProduct) {
            $report->insertedItems++;
            return;
        }

        $report->updatedItems++;
    }
}
