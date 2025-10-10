<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\ProductImportCommand;
use App\Contract\ProductImporterInterface;
use App\Dto\ImportReportDto;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Tester\CommandTester;
use Throwable;

class TestProductImporter implements ProductImporterInterface
{
    private ?ImportReportDto $reportToReturn = null;
    private ?Throwable $exceptionToThrow = null;
    private bool $expectedDryRunValue = false;

    public function setReportToReturn(ImportReportDto $report): void
    {
        $this->reportToReturn = $report;
    }

    public function setExceptionToThrow(Throwable $exception): void
    {
        $this->exceptionToThrow = $exception;
    }

    public function setExpectedDryRunValue(bool $value): void
    {
        $this->expectedDryRunValue = $value;
    }

    public function import(bool $testMode = false): ImportReportDto
    {
        if ($testMode !== $this->expectedDryRunValue) {
            throw new \RuntimeException(sprintf(
                'Expected dry-run value %s, got %s',
                $this->expectedDryRunValue ? 'true' : 'false',
                $testMode ? 'true' : 'false'
            ));
        }

        if ($this->exceptionToThrow !== null) {
            throw $this->exceptionToThrow;
        }

        if ($this->reportToReturn === null) {
            throw new \RuntimeException('No report set for test double');
        }

        return $this->reportToReturn;
    }
}

class TestLogger implements \Psr\Log\LoggerInterface
{
    public function emergency($message, array $context = []): void {}
    public function alert($message, array $context = []): void {}
    public function critical($message, array $context = []): void {}
    public function error($message, array $context = []): void {}
    public function warning($message, array $context = []): void {}
    public function notice($message, array $context = []): void {}
    public function info($message, array $context = []): void {}
    public function debug($message, array $context = []): void {}
    public function log($level, $message, array $context = []): void {}
}

class ProductImportCommandTest extends TestCase
{
    private TestProductImporter $productImporter;
    private TestLogger $logger;
    private ProductImportCommand $command;
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $this->productImporter = new TestProductImporter();
        $this->logger = new TestLogger();
        $this->command = new ProductImportCommand($this->productImporter, $this->logger);
        $this->commandTester = new CommandTester($this->command);
    }

    public function testCommandConfiguration(): void
    {
        $this->assertEquals('product:import', $this->command->getName());
        $this->assertEquals('Import products from the source.', $this->command->getDescription());
        
        $definition = $this->command->getDefinition();
        $this->assertTrue($definition->hasOption('dry-run'));
        
        $dryRunOption = $definition->getOption('dry-run');
        $this->assertFalse($dryRunOption->isValueRequired());
        $this->assertFalse($dryRunOption->isValueOptional());
        $this->assertEquals('Simulate import without inserting into DB', $dryRunOption->getDescription());
    }

    public function testSuccessfulImportWithNoIssues(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 5;
        $report->insertedItems = 3;
        $report->updatedItems = 2;
        $report->skippedItemsCount = 0;
        $report->failedItemsCount = 0;

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('🚀 Import started...', $output);
        $this->assertStringContainsString('✅ Import finished.', $output);
        $this->assertStringContainsString('- Processed: 5', $output);
        $this->assertStringContainsString('- Inserted: 3', $output);
        $this->assertStringContainsString('- Updated: 2', $output);
        $this->assertStringContainsString('- Skipped: 0', $output);
        $this->assertStringContainsString('- Failed: 0', $output);
        $this->assertStringNotContainsString('Skipped items:', $output);
        $this->assertStringNotContainsString('Failed items:', $output);
    }

    public function testSuccessfulImportWithSkippedItems(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 3;
        $report->insertedItems = 1;
        $report->updatedItems = 1;
        $report->skippedItemsCount = 1;
        $report->failedItemsCount = 0;
        $report->addSkip('PROD001', 'Price too low');
        $report->addSkip('PROD002', 'Stock insufficient');

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('Skipped items:', $output);
        $this->assertStringContainsString('- PROD001: Price too low', $output);
        $this->assertStringContainsString('- PROD002: Stock insufficient', $output);
        $this->assertStringNotContainsString('Failed items:', $output);
    }

    public function testSuccessfulImportWithFailedItems(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 2;
        $report->insertedItems = 1;
        $report->updatedItems = 0;
        $report->skippedItemsCount = 0;
        $report->failedItemsCount = 1;
        $report->addFail('PROD003', 'Invalid data format');

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('Failed items:', $output);
        $this->assertStringContainsString('- PROD003: Invalid data format', $output);
        $this->assertStringNotContainsString('Skipped items:', $output);
    }

    public function testSuccessfulImportWithBothSkippedAndFailedItems(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 4;
        $report->insertedItems = 1;
        $report->updatedItems = 1;
        $report->skippedItemsCount = 1;
        $report->failedItemsCount = 1;
        $report->addSkip('PROD001', 'Price too low');
        $report->addFail('PROD002', 'Invalid data format');

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('Skipped items:', $output);
        $this->assertStringContainsString('- PROD001: Price too low', $output);
        $this->assertStringContainsString('Failed items:', $output);
        $this->assertStringContainsString('- PROD002: Invalid data format', $output);
    }

    public function testDryRunMode(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 2;
        $report->insertedItems = 2;
        $report->updatedItems = 0;
        $report->skippedItemsCount = 0;
        $report->failedItemsCount = 0;

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(true);

        $exitCode = $this->commandTester->execute(['--dry-run' => true]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('🚀 Import started...', $output);
        $this->assertStringContainsString('✅ Import finished.', $output);
    }

    public function testImportFailure(): void
    {
        $exception = new \RuntimeException('Database connection failed');

        $this->productImporter->setExceptionToThrow($exception);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::FAILURE, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('🚀 Import started...', $output);
        $this->assertStringContainsString('❌ Import failed: Database connection failed', $output);
        $this->assertStringNotContainsString('✅ Import finished.', $output);
    }

    public function testImportFailureWithCustomException(): void
    {
        $exception = new \InvalidArgumentException('Invalid CSV format');

        $this->productImporter->setExceptionToThrow($exception);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::FAILURE, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('❌ Import failed: Invalid CSV format', $output);
    }

    public function testEmptyImportReport(): void
    {
        $report = new ImportReportDto();
        // All values remain at defaults (0)

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('- Processed: 0', $output);
        $this->assertStringContainsString('- Inserted: 0', $output);
        $this->assertStringContainsString('- Updated: 0', $output);
        $this->assertStringContainsString('- Skipped: 0', $output);
        $this->assertStringContainsString('- Failed: 0', $output);
    }

    public function testLargeImportReport(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 10000;
        $report->insertedItems = 8000;
        $report->updatedItems = 1500;
        
        // Add multiple skipped items
        for ($i = 1; $i <= 5; $i++) {
            $report->addSkip("PROD{$i}", "Reason {$i}");
        }
        
        // Add multiple failed items
        for ($i = 1; $i <= 3; $i++) {
            $report->addFail("FAIL{$i}", "Error {$i}");
        }
        
        // Verify the counts are correct after adding items
        $this->assertEquals(5, $report->skippedItemsCount);
        $this->assertEquals(3, $report->failedItemsCount);

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->commandTester->execute([]);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $output = $this->commandTester->getDisplay();
        $this->assertStringContainsString('- Processed: 10000', $output);
        $this->assertStringContainsString('- Inserted: 8000', $output);
        $this->assertStringContainsString('- Updated: 1500', $output);
        $this->assertStringContainsString('- Skipped: 5', $output);
        $this->assertStringContainsString('- Failed: 3', $output);
        
        // Verify some skipped items are displayed
        $this->assertStringContainsString('- PROD1: Reason 1', $output);
        $this->assertStringContainsString('- PROD5: Reason 5', $output);
        
        // Verify some failed items are displayed
        $this->assertStringContainsString('- FAIL1: Error 1', $output);
        $this->assertStringContainsString('- FAIL3: Error 3', $output);
    }

    public function testCommandIntegrationWithApplication(): void
    {
        $application = new Application();
        $application->add($this->command);
        
        $input = new ArrayInput(['command' => 'product:import']);
        $output = new BufferedOutput();
        
        $report = new ImportReportDto();
        $report->totalProcessed = 1;
        $report->insertedItems = 1;
        
        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $exitCode = $this->command->run($input, $output);

        $this->assertEquals(Command::SUCCESS, $exitCode);
        
        $display = $output->fetch();
        $this->assertStringContainsString('🚀 Import started...', $display);
        $this->assertStringContainsString('✅ Import finished.', $display);
    }

    public function testDryRunOptionWithoutValue(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 1;
        $report->insertedItems = 1;

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(true);

        // Test both ways of specifying dry-run
        $exitCode1 = $this->commandTester->execute(['--dry-run' => true]);
        $this->assertEquals(Command::SUCCESS, $exitCode1);

        $exitCode2 = $this->commandTester->execute(['--dry-run' => null]);
        $this->assertEquals(Command::SUCCESS, $exitCode2);
    }

    public function testCommandOutputFormatting(): void
    {
        $report = new ImportReportDto();
        $report->totalProcessed = 1;
        $report->insertedItems = 1;
        $report->updatedItems = 0;
        $report->skippedItemsCount = 0;
        $report->failedItemsCount = 0;

        $this->productImporter->setReportToReturn($report);
        $this->productImporter->setExpectedDryRunValue(false);

        $this->commandTester->execute([]);
        
        $output = $this->commandTester->getDisplay();
        
        // Verify proper formatting and spacing
        $this->assertStringContainsString("\nDetails:\n", $output);
        $this->assertStringContainsString("✅ Import finished.", $output);
        
        // Verify all metrics are displayed
        $expectedLines = [
            '- Processed: 1',
            '- Inserted: 1',
            '- Updated: 0',
            '- Skipped: 0',
            '- Failed: 0'
        ];
        
        foreach ($expectedLines as $line) {
            $this->assertStringContainsString($line, $output);
        }
    }
}
