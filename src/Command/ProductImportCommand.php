<?php

declare(strict_types=1);

namespace App\Command;

use App\Contract\ProductImporterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

#[AsCommand(
    name: 'product:import',
    description: 'Import products from the source.'
)]
final class ProductImportCommand extends Command
{
    public function __construct(
        private readonly ProductImporterInterface $productImporter,
        private readonly LoggerInterface $logger,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->addOption(
            'dry-run',
            null,
            InputOption::VALUE_NONE,
            'Simulate import without inserting into DB'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool)$input->getOption('dry-run');

        $output->writeln("<info>🚀 Import started...</info>");
        try {
            $report = $this->productImporter->import($dryRun);

            $output->writeln("\nDetails:");
            $output->writeln("- Processed: {$report->totalProcessed}");
            $output->writeln("- Inserted: {$report->insertedItems}");
            $output->writeln("- Updated: {$report->updatedItems}");
            $output->writeln("- Skipped: {$report->skippedItemsCount}");
            $output->writeln("- Failed: {$report->failedItemsCount}");

            if ($report->skippedItemsCount > 0) {
                $output->writeln("\n<comment>Skipped items:</comment>");
                foreach ($report->skippedItemToReasonMap as $code => $reason) {
                    $output->writeln(" - $code: $reason");
                }
            }

            if ($report->failedItemsCount > 0) {
                $output->writeln("\n<error>Failed items:</error>");
                foreach ($report->failedItemToReasonMap as $code => $reason) {
                    $output->writeln(" - $code: $reason");
                }
            }
        } catch (Throwable $e) {
            $this->logger->critical('Critical error during import', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            $output->writeln("<error>❌ Import failed: {$e->getMessage()}</error>");

            return Command::FAILURE;
        }

        $output->writeln("\n<info>✅ Import finished.</info>");

        return Command::SUCCESS;
    }
}
