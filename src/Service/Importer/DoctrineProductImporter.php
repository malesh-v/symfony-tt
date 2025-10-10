<?php

declare(strict_types=1);

namespace App\Service\Importer;

use App\Contract\ProductImporterInterface;
use App\Contract\ProductReaderInterface;
use App\Dto\ImportReportDto;
use App\Repository\ProductRepository;
use App\Service\Checker\ProductDtoRulesCheckerInterface;
use App\Service\Transformer\ProductDtoTransformerInterface;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Throwable;

final readonly class DoctrineProductImporter implements ProductImporterInterface
{
    public function __construct(
        private ProductReaderInterface          $productReader,
        private ProductDtoRulesCheckerInterface $productDtoRulesChecker,
        private ProductRepository               $repository,
        private ProductDtoTransformerInterface  $transformer,
        private EntityManagerInterface          $entityManager,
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
