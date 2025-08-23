<?php

declare(strict_types=1);

namespace App\Contract;

use App\Dto\ImportReportDto;

interface ProductImporterInterface
{
    public function import(bool $testMode = false): ImportReportDto;
}
