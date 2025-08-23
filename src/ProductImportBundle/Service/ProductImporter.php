<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Service;

use App\ProductImportBundle\Dto\ImportReportDto;

final class ProductImporter
{
    public function import(bool $testMode = false): ImportReportDto
    {
        $report = new ImportReportDto();
        // TODO loop product DTOs and persist

        if (!$testMode) {
            // TODO do not flush EM
        }

        return $report;
    }
}
