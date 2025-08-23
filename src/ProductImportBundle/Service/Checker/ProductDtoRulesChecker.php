<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Service\Checker;

use App\ProductImportBundle\Dto\ProductDto;

final class ProductDtoRulesChecker
{
    public function __construct()
    {
    }

    public function check(ProductDto $dto): ?string
    {
        $price = (float) str_replace(',', '.', $dto->price);
        $stock = (int) $dto->stock;

        if ($price < 5.0 && $stock < 10) {
            return 'Price < 5 and stock < 10, skipped';
        }

        if ($price > 1000.0) {
            return 'Price > 1000, skipped';
        }

        return null;
    }
}
