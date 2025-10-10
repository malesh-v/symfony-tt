<?php

declare(strict_types=1);

namespace App\Tests;

use App\Dto\ProductDto;
use App\Entity\Product;
use App\Service\Transformer\ProductDtoTransformer;
use PHPUnit\Framework\TestCase;

class ProductDtoTransformerTest extends TestCase
{
    /**
     * @dataProvider discontinuedProvider
     */
    public function testTransformSetsDiscontinuedDate(ProductDto $dto, bool $shouldHaveDate): void
    {
        $transformer = new ProductDtoTransformer();
        $product = $transformer->transform($dto);
        $this->assertInstanceOf(Product::class, $product);
        if ($shouldHaveDate) {
            $this->assertNotNull($product->getDiscontinuedAt());
        } else {
            $this->assertNull($product->getDiscontinuedAt());
        }
        $this->assertEquals($dto->productCode, $product->getProductCode());
        $this->assertEquals($dto->productName, $product->getProductName());
        $this->assertEquals($dto->description, $product->getDescription());
        $this->assertEquals($dto->price, $product->getPrice());
        $this->assertEquals($dto->stock, $product->getStock());
    }

    public static function discontinuedProvider(): array
    {
        return [
            'discontinued' => [new ProductDto('Name', 'Desc', 'Code', '10.00', '5', 'yes'), true],
            'not discontinued' => [new ProductDto('Name', 'Desc', 'Code', '10.00', '5', ''), false],
        ];
    }
}
