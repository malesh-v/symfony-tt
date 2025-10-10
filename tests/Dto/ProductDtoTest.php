<?php

declare(strict_types=1);

namespace App\Tests\Dto;

use App\Dto\ProductDto;
use PHPUnit\Framework\TestCase;

class ProductDtoTest extends TestCase
{
    public function testConstructorAndProperties(): void
    {
        $dto = new ProductDto(
            'Test Product',
            'Test Description',
            'TEST001',
            '10.00',
            '5',
            ''
        );

        $this->assertEquals('Test Product', $dto->productName);
        $this->assertEquals('Test Description', $dto->description);
        $this->assertEquals('TEST001', $dto->productCode);
        $this->assertEquals('10.00', $dto->price);
        $this->assertEquals('5', $dto->stock);
        $this->assertEquals('', $dto->discontinued);
    }

    public function testDiscontinuedProduct(): void
    {
        $dto = new ProductDto(
            'Discontinued Product',
            'A discontinued product',
            'DISC001',
            '15.50',
            '0',
            'yes'
        );

        $this->assertEquals('Discontinued Product', $dto->productName);
        $this->assertEquals('A discontinued product', $dto->description);
        $this->assertEquals('DISC001', $dto->productCode);
        $this->assertEquals('15.50', $dto->price);
        $this->assertEquals('0', $dto->stock);
        $this->assertEquals('yes', $dto->discontinued);
    }

    public function testEmptyStrings(): void
    {
        $dto = new ProductDto('', '', '', '', '', '');

        $this->assertEquals('', $dto->productName);
        $this->assertEquals('', $dto->description);
        $this->assertEquals('', $dto->productCode);
        $this->assertEquals('', $dto->price);
        $this->assertEquals('', $dto->stock);
        $this->assertEquals('', $dto->discontinued);
    }

    public function testSpecialCharacters(): void
    {
        $dto = new ProductDto(
            'Product & Co.',
            'Description with "quotes" and <tags>',
            'SPEC-001',
            '99.99',
            '100',
            'no'
        );

        $this->assertEquals('Product & Co.', $dto->productName);
        $this->assertEquals('Description with "quotes" and <tags>', $dto->description);
        $this->assertEquals('SPEC-001', $dto->productCode);
        $this->assertEquals('99.99', $dto->price);
        $this->assertEquals('100', $dto->stock);
        $this->assertEquals('no', $dto->discontinued);
    }

    public function testUnicodeCharacters(): void
    {
        $dto = new ProductDto(
            'Produit Français',
            'Description en français avec accents éèàç',
            'UNIC-001',
            '25.50',
            '50',
            ''
        );

        $this->assertEquals('Produit Français', $dto->productName);
        $this->assertEquals('Description en français avec accents éèàç', $dto->description);
        $this->assertEquals('UNIC-001', $dto->productCode);
        $this->assertEquals('25.50', $dto->price);
        $this->assertEquals('50', $dto->stock);
        $this->assertEquals('', $dto->discontinued);
    }

    public function testLongStrings(): void
    {
        $longName = str_repeat('Very long product name ', 10);
        $longDescription = str_repeat('Very long description ', 20);
        $longCode = str_repeat('A', 100);

        $dto = new ProductDto(
            $longName,
            $longDescription,
            $longCode,
            '1.00',
            '1',
            ''
        );

        $this->assertEquals($longName, $dto->productName);
        $this->assertEquals($longDescription, $dto->description);
        $this->assertEquals($longCode, $dto->productCode);
        $this->assertEquals('1.00', $dto->price);
        $this->assertEquals('1', $dto->stock);
        $this->assertEquals('', $dto->discontinued);
    }

    public function testNumericStrings(): void
    {
        $dto = new ProductDto(
            '123',
            '456',
            '789',
            '0.01',
            '999999',
            '1'
        );

        $this->assertEquals('123', $dto->productName);
        $this->assertEquals('456', $dto->description);
        $this->assertEquals('789', $dto->productCode);
        $this->assertEquals('0.01', $dto->price);
        $this->assertEquals('999999', $dto->stock);
        $this->assertEquals('1', $dto->discontinued);
    }

    public function testClassIsReadonly(): void
    {
        $reflection = new \ReflectionClass(ProductDto::class);
        $this->assertTrue($reflection->isReadOnly());
    }

    public function testPropertiesArePublic(): void
    {
        $reflection = new \ReflectionClass(ProductDto::class);
        
        $properties = $reflection->getProperties();
        foreach ($properties as $property) {
            $this->assertTrue($property->isPublic());
        }
    }
}
