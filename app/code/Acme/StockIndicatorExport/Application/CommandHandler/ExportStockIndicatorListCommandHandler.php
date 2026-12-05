<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Application\CommandHandler;

use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorListCommand;
use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentEntry;
use Acme\StockIndicatorExport\Domain\Repository\ProductRepository;
use Acme\StockIndicatorExport\Domain\Repository\StockIndicatorExportDocumentRepository;

final class ExportStockIndicatorListCommandHandler
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly StockIndicatorExportDocumentRepository $documentRepository,
    ) {
    }

    /**
     * @throws ProductNotFoundException when one of the products is not in the catalog: nothing is exported then
     */
    public function handle(ExportStockIndicatorListCommand $command): void
    {
        $skus = $command->productSkuList();
        $products = $this->productRepository->findBySkuList($skus);

        foreach ($skus as $sku) {
            if (!$products->has($sku)) {
                throw ProductNotFoundException::fromSku($sku);
            }
        }

        $document = StockIndicatorExportDocument::fromDocumentId($command->documentId());
        foreach ($products as $product) {
            $document->addEntry(StockIndicatorExportDocumentEntry::fromProduct($product));
        }

        $this->documentRepository->save($document);
    }
}
