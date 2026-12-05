<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Application\Command\ExportAllStockIndicatorCommand;
use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorCommand;
use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorListCommand;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportAllStockIndicatorCommandHandler;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportStockIndicatorCommandHandler;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportStockIndicatorListCommandHandler;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use RuntimeException;

/**
 * The application level: the export runs through the application's command handlers, which Magento's object manager
 * creates with their real configuration, except for the catalog and the documents: the suite's DI file
 * (features/bootstrap/di/in-memory.xml) replaces those with in-memory test doubles
 *
 * Needs no database, so it's fast, and it checks how the module is put together in Magento.
 */
final class ApplicationContext extends StockIndicatorExportContext
{
    private const DOCUMENT_ID = 'test';

    /**
     * The test doubles are the same objects the command handlers get: one instance per scenario
     */
    public function __construct(
        private readonly InMemoryProductRepository $catalog,
        private readonly InMemoryStockIndicatorExportDocumentRepository $documents,
        private readonly ExportStockIndicatorCommandHandler $exportStockIndicator,
        private readonly ExportStockIndicatorListCommandHandler $exportStockIndicatorList,
        private readonly ExportAllStockIndicatorCommandHandler $exportAllStockIndicator,
    ) {
    }

    protected function addToCatalog(Product $product): void
    {
        $this->catalog->add($product);
    }

    protected function removeFromCatalog(ProductSku $sku): void
    {
        $this->catalog->remove($sku);
    }

    protected function emptyCatalog(): void
    {
        $this->catalog->clear();
    }

    protected function exportProduct(ProductSku $sku): StockIndicatorExportDocument
    {
        $this->exportStockIndicator->handle(new ExportStockIndicatorCommand(self::DOCUMENT_ID, $sku->toString()));

        return $this->savedDocument();
    }

    protected function exportProducts(ProductSkuList $skus): StockIndicatorExportDocument
    {
        $this->exportStockIndicatorList->handle(new ExportStockIndicatorListCommand(self::DOCUMENT_ID, $skus->toStrings()));

        return $this->savedDocument();
    }

    protected function exportCatalog(): StockIndicatorExportDocument
    {
        $this->exportAllStockIndicator->handle(new ExportAllStockIndicatorCommand(self::DOCUMENT_ID));

        return $this->savedDocument();
    }

    private function savedDocument(): StockIndicatorExportDocument
    {
        return $this->documents->find(StockIndicatorExportDocumentId::fromString(self::DOCUMENT_ID))
            ?? throw new RuntimeException('The export did not save a document');
    }
}
