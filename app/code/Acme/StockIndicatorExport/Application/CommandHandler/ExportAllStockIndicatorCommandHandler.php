<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Application\CommandHandler;

use Acme\StockIndicatorExport\Application\Command\ExportAllStockIndicatorCommand;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentEntry;
use Acme\StockIndicatorExport\Domain\Repository\ProductRepository;
use Acme\StockIndicatorExport\Domain\Repository\StockIndicatorExportDocumentRepository;

final class ExportAllStockIndicatorCommandHandler
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly StockIndicatorExportDocumentRepository $documentRepository,
    ) {
    }

    public function handle(ExportAllStockIndicatorCommand $command): void
    {
        $document = StockIndicatorExportDocument::fromDocumentId($command->documentId());
        foreach ($this->productRepository->findAll() as $product) {
            $document->addEntry(StockIndicatorExportDocumentEntry::fromProduct($product));
        }

        $this->documentRepository->save($document);
    }
}
