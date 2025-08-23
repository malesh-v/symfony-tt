<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Dto;

final readonly class ProductDto
{
    public function __construct(
        public string $productName,
        public string $description,
        public string $productCode,
        public string $price,
        public string $stock,
        public string $discontinued,
    ){
    }
}
