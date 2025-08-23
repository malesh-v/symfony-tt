<?php

declare(strict_types=1);

namespace App\Service\Checker;

use App\Dto\ProductDto;

interface ProductDtoRulesCheckerInterface
{
    public function check(ProductDto $dto): ?string;
}
