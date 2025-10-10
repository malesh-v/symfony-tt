<?php

declare(strict_types=1);

namespace App\Tests\Dto;

use App\Dto\ImportReportDto;
use PHPUnit\Framework\TestCase;

class ImportReportDtoTest extends TestCase
{
    private ImportReportDto $report;

    protected function setUp(): void
    {
        $this->report = new ImportReportDto();
    }

    public function testInitialState(): void
    {
        $this->assertEquals(0, $this->report->totalProcessed);
        $this->assertEquals(0, $this->report->insertedItems);
        $this->assertEquals(0, $this->report->updatedItems);
        $this->assertEquals(0, $this->report->skippedItemsCount);
        $this->assertEquals(0, $this->report->failedItemsCount);
        $this->assertEmpty($this->report->skippedItemToReasonMap);
        $this->assertEmpty($this->report->failedItemToReasonMap);
    }

    public function testAddSkip(): void
    {
        $this->report->addSkip('PROD001', 'Price too low');
        
        $this->assertEquals(1, $this->report->skippedItemsCount);
        $this->assertArrayHasKey('PROD001', $this->report->skippedItemToReasonMap);
        $this->assertEquals('Price too low', $this->report->skippedItemToReasonMap['PROD001']);
    }

    public function testAddFail(): void
    {
        $this->report->addFail('PROD002', 'Invalid data format');
        
        $this->assertEquals(1, $this->report->failedItemsCount);
        $this->assertArrayHasKey('PROD002', $this->report->failedItemToReasonMap);
        $this->assertEquals('Invalid data format', $this->report->failedItemToReasonMap['PROD002']);
    }

    public function testMultipleSkips(): void
    {
        $this->report->addSkip('PROD001', 'Price too low');
        $this->report->addSkip('PROD002', 'Stock insufficient');
        $this->report->addSkip('PROD003', 'Invalid description');
        
        $this->assertEquals(3, $this->report->skippedItemsCount);
        $this->assertCount(3, $this->report->skippedItemToReasonMap);
        $this->assertEquals('Price too low', $this->report->skippedItemToReasonMap['PROD001']);
        $this->assertEquals('Stock insufficient', $this->report->skippedItemToReasonMap['PROD002']);
        $this->assertEquals('Invalid description', $this->report->skippedItemToReasonMap['PROD003']);
    }

    public function testMultipleFails(): void
    {
        $this->report->addFail('PROD001', 'Database error');
        $this->report->addFail('PROD002', 'Validation failed');
        
        $this->assertEquals(2, $this->report->failedItemsCount);
        $this->assertCount(2, $this->report->failedItemToReasonMap);
        $this->assertEquals('Database error', $this->report->failedItemToReasonMap['PROD001']);
        $this->assertEquals('Validation failed', $this->report->failedItemToReasonMap['PROD002']);
    }

    public function testMixedOperations(): void
    {
        $this->report->addSkip('PROD001', 'Price too low');
        $this->report->addFail('PROD002', 'Database error');
        $this->report->addSkip('PROD003', 'Stock insufficient');
        $this->report->addFail('PROD004', 'Invalid format');
        
        $this->assertEquals(2, $this->report->skippedItemsCount);
        $this->assertEquals(2, $this->report->failedItemsCount);
        $this->assertCount(2, $this->report->skippedItemToReasonMap);
        $this->assertCount(2, $this->report->failedItemToReasonMap);
        
        $this->assertEquals('Price too low', $this->report->skippedItemToReasonMap['PROD001']);
        $this->assertEquals('Stock insufficient', $this->report->skippedItemToReasonMap['PROD003']);
        $this->assertEquals('Database error', $this->report->failedItemToReasonMap['PROD002']);
        $this->assertEquals('Invalid format', $this->report->failedItemToReasonMap['PROD004']);
    }

    public function testOverwriteSkipReason(): void
    {
        $this->report->addSkip('PROD001', 'Initial reason');
        $this->report->addSkip('PROD001', 'Updated reason');
        
        $this->assertEquals(2, $this->report->skippedItemsCount);
        $this->assertCount(1, $this->report->skippedItemToReasonMap);
        $this->assertEquals('Updated reason', $this->report->skippedItemToReasonMap['PROD001']);
    }

    public function testOverwriteFailReason(): void
    {
        $this->report->addFail('PROD001', 'Initial error');
        $this->report->addFail('PROD001', 'Updated error');
        
        $this->assertEquals(2, $this->report->failedItemsCount);
        $this->assertCount(1, $this->report->failedItemToReasonMap);
        $this->assertEquals('Updated error', $this->report->failedItemToReasonMap['PROD001']);
    }

    public function testEmptyStringReasons(): void
    {
        $this->report->addSkip('PROD001', '');
        $this->report->addFail('PROD002', '');
        
        $this->assertEquals(1, $this->report->skippedItemsCount);
        $this->assertEquals(1, $this->report->failedItemsCount);
        $this->assertEquals('', $this->report->skippedItemToReasonMap['PROD001']);
        $this->assertEquals('', $this->report->failedItemToReasonMap['PROD002']);
    }

    public function testSpecialCharactersInReasons(): void
    {
        $this->report->addSkip('PROD001', 'Price < 5 and stock < 10');
        $this->report->addFail('PROD002', 'Error: "Invalid data"');
        
        $this->assertEquals('Price < 5 and stock < 10', $this->report->skippedItemToReasonMap['PROD001']);
        $this->assertEquals('Error: "Invalid data"', $this->report->failedItemToReasonMap['PROD002']);
    }

    public function testLongReasons(): void
    {
        $longReason = str_repeat('A very long reason that exceeds normal length expectations ', 10);
        $this->report->addSkip('PROD001', $longReason);
        
        $this->assertEquals($longReason, $this->report->skippedItemToReasonMap['PROD001']);
        $this->assertEquals(1, $this->report->skippedItemsCount);
    }

    public function testUnicodeCharacters(): void
    {
        $this->report->addSkip('PROD001', 'Prix trop bas');
        $this->report->addFail('PROD002', 'Erro de validação');
        
        $this->assertEquals('Prix trop bas', $this->report->skippedItemToReasonMap['PROD001']);
        $this->assertEquals('Erro de validação', $this->report->failedItemToReasonMap['PROD002']);
    }
}
