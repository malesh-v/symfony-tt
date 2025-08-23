<?php

declare(strict_types=1);

namespace App\Tests;

use App\Dto\ProductDto;
use App\Service\Checker\ProductDtoRulesChecker;
use PHPUnit\Framework\TestCase;

class ProductDtoRulesCheckerTest extends TestCase
{
    /**
     * @dataProvider ruleProvider
     */
    public function testCheckBusinessRules(ProductDto $dto, ?string $expected): void
    {
        $checker = new ProductDtoRulesChecker();
        $result = $checker->check($dto);
        $this->assertSame($expected, $result);
    }

    public static function ruleProvider(): array
    {
        return [
            'price and stock too low' => [
                new ProductDto('n', 'd', 'c', '4.99', '9', ''),
                'Price < 5 and stock < 10'
            ],
            'price too high' => [
                new ProductDto('n', 'd', 'c', '1001', '20', ''),
                'Price > 1000'
            ],
            'discontinued' => [
                new ProductDto('n', 'd', 'c', '10', '20', 'yes'),
                null
            ],
            'valid' => [
                new ProductDto('n', 'd', 'c', '10', '20', ''),
                null
            ],
            'price at lower bound' => [
                new ProductDto('n', 'd', 'c', '5', '10', ''),
                null
            ],
            'price at upper bound' => [
                new ProductDto('n', 'd', 'c', '1000', '20', ''),
                null
            ],
            'stock at lower bound' => [
                new ProductDto('n', 'd', 'c', '10', '10', ''),
                null
            ],
        ];
    }
}
