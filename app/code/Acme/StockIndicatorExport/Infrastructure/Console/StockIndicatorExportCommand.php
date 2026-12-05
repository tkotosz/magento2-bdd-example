<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Infrastructure\Console;

use Acme\StockIndicatorExport\Application\Command\ExportAllStockIndicatorCommand;
use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorCommand;
use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorListCommand;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportAllStockIndicatorCommandHandler;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportStockIndicatorCommandHandler;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportStockIndicatorListCommandHandler;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * bin/magento acme:stock-indicator:export <document id> [<sku>...] [--full]
 *
 * Not final: Magento has plugins on Symfony's Command class, so it generates a subclass (an interceptor) of every command.
 */
class StockIndicatorExportCommand extends Command
{
    public function __construct(
        private readonly ExportStockIndicatorCommandHandler $exportStockIndicator,
        private readonly ExportStockIndicatorListCommandHandler $exportStockIndicatorList,
        private readonly ExportAllStockIndicatorCommandHandler $exportAllStockIndicator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('acme:stock-indicator:export')
            ->setDescription('Exports the stock indicators of the given products, or of the whole catalog')
            ->addArgument('document_id', InputArgument::REQUIRED, 'Id of the document (part of its file name)')
            ->addArgument('skus', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'Skus of the products', [])
            ->addOption('full', 'f', InputOption::VALUE_NONE, 'Export the whole catalog');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $this->export($input);
        } catch (RuntimeException $exception) {
            $io->error('Export failed: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $io->success('Export finished');

        return self::SUCCESS;
    }

    private function export(InputInterface $input): void
    {
        $documentId = $input->getArgument('document_id');
        assert(is_string($documentId)); // a required argument
        /** @var list<string> $skus */
        $skus = $input->getArgument('skus');

        if ($input->getOption('full') === true) {
            $this->exportAllStockIndicator->handle(new ExportAllStockIndicatorCommand($documentId));

            return;
        }

        if (count($skus) === 1) {
            $this->exportStockIndicator->handle(new ExportStockIndicatorCommand($documentId, $skus[0]));

            return;
        }

        $this->exportStockIndicatorList->handle(new ExportStockIndicatorListCommand($documentId, $skus));
    }
}
