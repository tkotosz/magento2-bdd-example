<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use Acme\StockIndicatorExport\Infrastructure\Repository\CsvStockIndicatorExportDocumentRepository;
use Behat\Hook\BeforeScenario;
use Magento\Framework\App\Filesystem\DirectoryList;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * The end-to-end level: the export runs as users run it, with bin/magento, then the CSV file it wrote is read
 *
 * Checks that everything is wired up. Slow (a new Magento process for each export), so a few scenarios would do; here
 * all of them run, to show that the same feature works at every level. Needs an installed Magento, and empties its
 * catalog before each scenario.
 */
final class EndToEndContext extends StockIndicatorExportContext
{
    private const DOCUMENT_ID = 'test';

    public function __construct(
        private readonly MagentoCatalog $magentoCatalog,
        private readonly DirectoryList $directoryList,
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
        return $this->export($sku->toString());
    }

    protected function exportProducts(ProductSkuList $skus): StockIndicatorExportDocument
    {
        return $this->export(...$skus->toStrings());
    }

    protected function exportCatalog(): StockIndicatorExportDocument
    {
        return $this->export('--full');
    }

    private function export(string ...$arguments): StockIndicatorExportDocument
    {
        $process = new Process(
            ['bin/magento', 'acme:stock-indicator:export', self::DOCUMENT_ID, ...$arguments],
            $this->directoryList->getRoot()
        );
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException($process->getOutput() . $process->getErrorOutput());
        }

        return CsvDocumentFile::read($this->documentFile(), StockIndicatorExportDocumentId::fromString(self::DOCUMENT_ID));
    }

    /**
     * Where bin/magento writes the document: the project's var folder
     */
    private function documentFile(): string
    {
        return $this->directoryList->getRoot() . '/var/'
            . CsvStockIndicatorExportDocumentRepository::fileName(self::DOCUMENT_ID);
    }
}
