<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Dto;

final class ImportReportDto
{
    public int $totalProcessed = 0;
    public int $insertedItems  = 0;
    public int $updatedItems   = 0;
    public int $skippedItemsCount = 0;
    public int $failedItemsCount  = 0;

    /** @var array<string> */
    public array $skippedItemToReasonMap = [];

    /** @var array<string> */
    public array $failedItemToReasonMap = [];

    public function addSkip(string $productCode, string $reason): void
    {
        $this->skippedItemToReasonMap[$productCode] = $reason;
        $this->skippedItemsCount++;
    }

    public function addFail(string $productCode, string $reason): void
    {
        $this->failedItemToReasonMap[$productCode] = $reason;
        $this->failedItemsCount++;
    }
}
