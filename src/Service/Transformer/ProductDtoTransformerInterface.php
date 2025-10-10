<?php

declare(strict_types=1);

namespace App\Service\Transformer;

use App\Dto\ProductDto;
use App\Entity\Product;
use InvalidArgumentException;

interface ProductDtoTransformerInterface
{
    /**
     * @throws InvalidArgumentException
     */
    public function transform(ProductDto $dto, ?Product $existing = null): Product;
}
