<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Application\CommandHandler;

use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorCommand;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentEntry;
use Acme\StockIndicatorExport\Domain\Repository\ProductRepository;
use Acme\StockIndicatorExport\Domain\Repository\StockIndicatorExportDocumentRepository;

final class ExportStockIndicatorCommandHandler
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly StockIndicatorExportDocumentRepository $documentRepository,
    ) {
    }

    public function handle(ExportStockIndicatorCommand $command): void
    {
        $product = $this->productRepository->findBySku($command->productSku());

        $document = StockIndicatorExportDocument::fromDocumentIdAndEntries(
            $command->documentId(),
            [StockIndicatorExportDocumentEntry::fromProduct($product)]
        );

        $this->documentRepository->save($document);
    }
}
