<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Command;

use App\ProductImportBundle\Service\ProductImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'product:import',
    description: 'Import products'
)]
final class ProductImportCommand extends Command
{
    public function __construct(
        private readonly ProductImporter $productImporter,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $filePath = $input->getArgument('file');

        try {
            $report = $this->productImporter->import($filePath);

            // TODO print result from $report to console

            $output->writeln("<info>✅ Imported products successfully.</info>");
        } catch (\Throwable $e) {
            $output->writeln("<error>❌ Import failed: {$e->getMessage()}</error>");
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
