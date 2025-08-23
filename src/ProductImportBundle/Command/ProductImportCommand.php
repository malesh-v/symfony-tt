<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Command;

use App\ProductImportBundle\Service\ProductImporter;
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
        private readonly ProductImporter $productImporter,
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

            $output->writeln("<info>✅ Import finished.</info>");
            $output->writeln("Processed: {$report->totalProcessed}");
            $output->writeln("Inserted: {$report->insertedItems}");
            $output->writeln("Updated: {$report->updatedItems}");
            $output->writeln("Skipped: {$report->skippedItemsCount}");
            $output->writeln("Failed: {$report->failedItemsCount}");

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
            $output->writeln("<error>❌ Import failed: {$e->getMessage()}</error>");
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
