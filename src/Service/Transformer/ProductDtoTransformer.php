<?php

declare(strict_types=1);

namespace App\Service\Transformer;

use App\Dto\ProductDto;
use App\Entity\Product;
use InvalidArgumentException;

final class ProductDtoTransformer implements ProductDtoTransformerInterface
{
    /**
     * @throws InvalidArgumentException
     */
    public function transform(ProductDto $dto, ?Product $existing = null): Product
    {
        $this->validateDto($dto);

        $price = str_replace(',', '.', $dto->price);
        $stock = (int) $dto->stock;

        $product = $existing ?? new Product();

        $product->setProductCode($dto->productCode);
        $product->setProductName($dto->productName);
        $product->setDescription($dto->description);
        $product->setPrice($price);
        $product->setStock($stock);

        $val = strtolower(trim($dto->discontinued));
        $discontinued = in_array($val, ['1', 'yes', 'true', 'y'], true);
        if ($discontinued) {
            $product->setDiscontinuedAt(new \DateTime());
        }

        return $product;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function validateDto(ProductDto $dto): void
    {
        if ($dto->productCode === '') {
            throw new InvalidArgumentException('Product Code is required');
        }

        if ($dto->productName === '') {
            throw new InvalidArgumentException('Product Name is required');
        }

        if (!is_numeric($dto->price)) {
            throw new InvalidArgumentException('Price must be a numeric value');
        }

        if (!ctype_digit($dto->stock)) {
            throw new InvalidArgumentException('Stock must be an integer');
        }

        $val = strtolower(trim($dto->discontinued));
        if ($val !== '' && !in_array($val, ['0', '1', 'yes', 'true', 'y', 'n', 'no'], true)) {
            throw new InvalidArgumentException('Discontinued must be empty, yes, 1, or true');
        }
    }
}
