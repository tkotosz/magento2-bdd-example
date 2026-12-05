<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Application\Command\ExportAllStockIndicatorCommand;
use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorCommand;
use Acme\StockIndicatorExport\Application\Command\ExportStockIndicatorListCommand;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportAllStockIndicatorCommandHandler;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportStockIndicatorCommandHandler;
use Acme\StockIndicatorExport\Application\CommandHandler\ExportStockIndicatorListCommandHandler;
use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductStock;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicator;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Webmozart\Assert\Assert;

/**
 * The application level: the export runs through the application's command handlers, which Magento's object manager
 * creates with their real configuration, except for the catalog and the documents: the suite's DI file
 * (features/bootstrap/di/in-memory.xml) replaces those with in-memory test doubles
 *
 * Needs no database, so it's fast, and it checks how the module is put together in Magento.
 */
final class ApplicationContext implements Context
{
    private const DOCUMENT_ID = 'test';

    /** @var array<string, Product> the products this scenario put in the catalog, by sku */
    private array $catalog = [];

    private ?Product $product = null;

    private ?StockIndicatorExportDocument $document = null;

    private ?string $exportError = null;

    private ?StockIndicator $inspectedStockIndicator = null;

    private int $checkedEntries = 0;

    /**
     * The test doubles are the same objects the command handlers get: one instance per scenario
     */
    public function __construct(
        private readonly InMemoryProductRepository $productRepository,
        private readonly InMemoryStockIndicatorExportDocumentRepository $documentRepository,
        private readonly ExportStockIndicatorCommandHandler $exportStockIndicator,
        private readonly ExportStockIndicatorListCommandHandler $exportStockIndicatorList,
        private readonly ExportAllStockIndicatorCommandHandler $exportAllStockIndicator,
    ) {
    }

    #[Given('the catalog contains a product with sku :sku')]
    public function theCatalogContainsAProductWithSku(ProductSku $sku): void
    {
        $this->addToCatalog(Product::fromSku($sku));
    }

    #[Given('the catalog contains a product that has a stock level of :stock')]
    public function theCatalogContainsAProductThatHasAStockLevelOf(ProductStock $stock): void
    {
        $this->addToCatalog(Product::fromSkuAndStock(ProductSku::fromString('ACME-001'), $stock));
    }

    #[Given('the catalog contains these products:')]
    public function theCatalogContainsTheseProducts(ProductSkuList $skus): void
    {
        foreach ($skus as $sku) {
            $this->addToCatalog(Product::fromSku($sku));
        }
    }

    #[Given('the catalog contains only these products:')]
    public function theCatalogContainsOnlyTheseProducts(ProductSkuList $skus): void
    {
        $this->productRepository->clear();
        $this->catalog = [];
        $this->theCatalogContainsTheseProducts($skus);
    }

    #[Given('the catalog does not contain a product with sku :sku')]
    public function theCatalogDoesNotContainAProductWithSku(ProductSku $sku): void
    {
        $this->productRepository->remove($sku);
        unset($this->catalog[$sku->toString()]);
    }

    #[Given('the stock indicator export document has been generated for this product')]
    #[When('the user runs the stock indicator export for this product')]
    public function theUserRunsTheStockIndicatorExportForThisProduct(): void
    {
        Assert::notNull($this->product, 'No product in the catalog yet');
        $this->theUserRunsTheStockIndicatorExportFor($this->product->sku());
    }

    #[When('the user runs the stock indicator export for :sku')]
    public function theUserRunsTheStockIndicatorExportFor(ProductSku $sku): void
    {
        try {
            $this->exportStockIndicator->handle(new ExportStockIndicatorCommand(self::DOCUMENT_ID, $sku->toString()));
            $this->document = $this->savedDocument();
        } catch (ProductNotFoundException $exception) {
            $this->exportError = $exception->getMessage();
        }
    }

    #[When('the user runs the stock indicator export for these products:')]
    public function theUserRunsTheStockIndicatorExportForTheseProducts(ProductSkuList $skus): void
    {
        try {
            $this->exportStockIndicatorList->handle(
                new ExportStockIndicatorListCommand(self::DOCUMENT_ID, $skus->toStrings())
            );
            $this->document = $this->savedDocument();
        } catch (ProductNotFoundException $exception) {
            $this->exportError = $exception->getMessage();
        }
    }

    #[When('the user runs the stock indicator export for the complete catalog')]
    public function theUserRunsTheStockIndicatorExportForTheCompleteCatalog(): void
    {
        $this->exportAllStockIndicator->handle(new ExportAllStockIndicatorCommand(self::DOCUMENT_ID));
        $this->document = $this->savedDocument();
    }

    #[When('the user checks the stock indicator for this product in the document')]
    public function theUserChecksTheStockIndicatorForThisProductInTheDocument(): void
    {
        Assert::notNull($this->product, 'No product in the catalog yet');
        Assert::notNull($this->document, 'No document was generated');
        $this->inspectedStockIndicator = $this->document->entryFor($this->product->sku())?->stockIndicator();
    }

    #[Then('a stock indicator export document is generated')]
    public function aStockIndicatorExportDocumentIsGenerated(): void
    {
        Assert::null($this->exportError, 'The export failed: %s');
        Assert::notNull($this->document, 'No document was generated');
    }

    #[Then('a stock indicator export document is not generated')]
    public function aStockIndicatorExportDocumentIsNotGenerated(): void
    {
        Assert::null($this->document, 'A document was generated');
    }

    #[Then('a product not found error for :sku is shown')]
    public function aProductNotFoundErrorForIsShown(ProductSku $sku): void
    {
        Assert::same($this->exportError, ProductNotFoundException::fromSku($sku)->getMessage());
    }

    #[Then('the document contains an entry for :sku')]
    public function theDocumentContainsAnEntryFor(ProductSku $sku): void
    {
        Assert::notNull($this->document, 'No document was generated');
        Assert::notNull($this->document->entryFor($sku), sprintf('No entry for %s', $sku->toString()));
        $this->checkedEntries++;
    }

    #[Then('the document contains exactly one entry for each product in the catalog')]
    public function theDocumentContainsExactlyOneEntryForEachProductInTheCatalog(): void
    {
        foreach ($this->catalog as $product) {
            $this->theDocumentContainsAnEntryFor($product->sku());
        }
    }

    #[Then('the document does not have any further entries')]
    public function theDocumentDoesNotHaveAnyFurtherEntries(): void
    {
        Assert::notNull($this->document, 'No document was generated');
        Assert::count($this->document, $this->checkedEntries, 'The document has %2$d entries, not %d');
    }

    #[Then('the user sees a :indicator stock indicator')]
    public function theUserSeesAStockIndicator(StockIndicator $indicator): void
    {
        Assert::same($this->inspectedStockIndicator, $indicator);
    }

    private function addToCatalog(Product $product): void
    {
        $this->productRepository->add($product);
        $this->catalog[$product->sku()->toString()] = $product;
        $this->product = $product;
    }

    private function savedDocument(): ?StockIndicatorExportDocument
    {
        return $this->documentRepository->find(StockIndicatorExportDocumentId::fromString(self::DOCUMENT_ID));
    }
}
