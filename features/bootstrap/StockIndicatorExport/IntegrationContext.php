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
use Acme\StockIndicatorExport\Infrastructure\Repository\CsvStockIndicatorExportDocumentRepository;
use Behat\Hook\BeforeScenario;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

/**
 * The integration level: the application's command handlers with the real infrastructure: Magento's catalog and
 * inventory, and CSV files
 *
 * Checks the module's Magento adapters. Needs an installed Magento, and empties its catalog before each scenario.
 */
final class IntegrationContext extends StockIndicatorExportContext
{
    private const DOCUMENT_ID = 'test';

    public function __construct(
        private readonly MagentoCatalog $magentoCatalog,
        private readonly Filesystem $filesystem,
        private readonly ExportStockIndicatorCommandHandler $exportStockIndicator,
        private readonly ExportStockIndicatorListCommandHandler $exportStockIndicatorList,
        private readonly ExportAllStockIndicatorCommandHandler $exportAllStockIndicator,
    ) {
    }

    #[BeforeScenario]
    public function startWithAnEmptyCatalogAndNoDocument(): void
    {
        $this->magentoCatalog->clear();
        @unlink($this->documentFile());
    }

    protected function addToCatalog(Product $product): void
    {
        $this->magentoCatalog->add($product);
    }

    protected function removeFromCatalog(ProductSku $sku): void
    {
        $this->magentoCatalog->remove($sku);
    }

    protected function emptyCatalog(): void
    {
        $this->magentoCatalog->clear();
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
        return CsvDocumentFile::read($this->documentFile(), StockIndicatorExportDocumentId::fromString(self::DOCUMENT_ID));
    }

    /**
     * Where the CSV repository writes the document: in Magento's var folder, which during the tests is the extension's
     * cache folder, not the project's var folder
     */
    private function documentFile(): string
    {
        return $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR)
            ->getAbsolutePath(CsvStockIndicatorExportDocumentRepository::fileName(self::DOCUMENT_ID));
    }
}
