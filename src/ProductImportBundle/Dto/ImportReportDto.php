<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Dto;

final class ImportReportDto
{
    public int $processed = 0;
    public int $inserted  = 0;
    public int $updated   = 0;
    public int $skipped   = 0;
    public int $failed    = 0;

    /** @var array<string> */
    public array $skipReasons = [];

    /** @var array<string> */
    public array $failReasons = [];

    public function addSkip(string $productCode, string $reason): void
    {
        $this->skipReasons[$productCode] = $reason;
        $this->skipped++;
    }

    public function addFail(string $productCode, string $reason): void
    {
        $this->failReasons[$productCode] = $reason;
        $this->failed++;
    }
}
